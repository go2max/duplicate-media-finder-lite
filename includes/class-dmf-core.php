<?php
/**
 * The scan / export / render engine.
 *
 * What it does, in plain words:
 *  1. Adds a "Duplicate Media" page under Tools.
 *  2. On "Scan", looks at your attachments, groups them by file size, and
 *     only hashes files that share a size with another file (cheap first,
 *     expensive second).
 *  3. Keeps the results for an hour in a per-user transient.
 *  4. Shows the groups, and can export a review-only CSV.
 *
 * It only ever READS files. It never deletes, moves, or edits anything.
 *
 * @package Duplicate_Media_Finder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Duplicate_Media_Finder {
	// Menu slug of the main page (Tools > Duplicate Media).
	const PAGE = 'duplicate-media-finder';

	/** Hooks the plugin into WordPress. Called once from the main plugin file. */
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		// admin-post.php routes form submissions to these handlers (logged-in users only).
		add_action( 'admin_post_dmf_scan', array( __CLASS__, 'scan' ) );
		add_action( 'admin_post_dmf_export', array( __CLASS__, 'export' ) );
	}

	/** How many attachments one scan may look at (see DMF_SCAN_LIMIT). */
	private static function limit() {
		return defined( 'DMF_SCAN_LIMIT' ) ? (int) DMF_SCAN_LIMIT : 500;
	}

	/** Registers the page at Tools > Duplicate Media. */
	public static function menu() {
		add_management_page(
			__( 'Duplicate Media Finder', 'duplicate-media-finder' ),
			__( 'Duplicate Media', 'duplicate-media-finder' ),
			'upload_files',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/** Loads our small stylesheet, but only on our own admin page. */
	public static function assets( $hook ) {
		if ( 'tools_page_' . self::PAGE === $hook ) {
			wp_enqueue_style( 'dmf-admin', DMF_URL . 'assets/admin.css', array(), DMF_VERSION );
		}
	}

	/** Transient name for the current user's last scan, so users never see each other's results. */
	private static function key() {
		return 'dmf_results_' . get_current_user_id();
	}

	/**
	 * Gate for both form handlers: the user must be allowed to upload files,
	 * and the request must carry a valid nonce (protects against forged requests).
	 */
	private static function authorize( $action ) {
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'You are not allowed to audit media.', 'duplicate-media-finder' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Roughly how many posts/pages mention this attachment's URL in their content.
	 * Used to suggest which copy to keep (the one most used). This is a plain
	 * text search, so it will not see usage in page-builder data, widgets,
	 * theme settings, or featured images.
	 */
	private static function usage( $id ) {
		global $wpdb;
		$url = wp_get_attachment_url( $id );
		if ( ! $url ) {
			return 0;
		}
		// Revisions, autosaves (both 'inherit'), trashed posts and auto-drafts
		// are not real uses: counting them would inflate the score of a copy
		// that only ever appeared in an old draft.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type NOT IN ('revision', 'attachment') AND post_status NOT IN ('inherit', 'trash', 'auto-draft') AND post_content LIKE %s",
				'%' . $wpdb->esc_like( $url ) . '%'
			)
		);
	}

	/**
	 * Handles the Scan button: finds exact-duplicate groups and caches them.
	 */
	public static function scan() {
		self::authorize( 'dmf_scan' );
		$upload = wp_get_upload_dir();
		$base   = $upload['basedir'];
		$items  = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'numberposts' => self::limit(),
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
		$by_size = array(); // size in bytes => list of candidate files.
		$errors  = array(); // files we could not safely read; shown for manual review.

		// Pass 1: check each file is safe to read and bucket it by size.
		// Files of different sizes cannot be identical, so this is a cheap filter.
		foreach ( $items as $item ) {
			$path = get_attached_file( $item->ID );
			if ( ! DMF_Files::within( $path, $base ) || ! is_file( $path ) || ! is_readable( $path ) ) {
				$errors[] = array(
					'id'     => (int) $item->ID,
					'file'   => basename( (string) $path ),
					'reason' => 'missing, unreadable, linked, or outside uploads',
				);
				continue;
			}
			$size = filesize( $path );
			if ( false === $size ) {
				continue;
			}
			$by_size[ (string) $size ][] = array( 'post' => $item, 'path' => $path );
		}

		// Pass 2: only same-size buckets with 2+ files are hashed. Same SHA-256 = same bytes.
		$groups = array();
		foreach ( $by_size as $size => $candidates ) {
			if ( count( $candidates ) < 2 ) {
				continue;
			}
			$by_hash = array();
			foreach ( $candidates as $candidate ) {
				$fingerprint = DMF_Files::fingerprint( $candidate['path'], $base );
				if ( $fingerprint ) {
					$by_hash[ $fingerprint['sha256'] ][] = $candidate;
				}
			}
			foreach ( $by_hash as $hash => $duplicates ) {
				if ( count( $duplicates ) < 2 ) {
					continue;
				}
				$rows = array();
				foreach ( $duplicates as $duplicate ) {
					$post   = $duplicate['post'];
					$rows[] = array(
						'id'       => (int) $post->ID,
						'title'    => $post->post_title,
						'file'     => basename( $duplicate['path'] ),
						'size'     => (int) $size,
						'uploaded' => $post->post_date_gmt,
						'usage'    => self::usage( $post->ID ),
					);
				}
				// Most-used copy first (ties: oldest ID); that one is the suggested "canonical" copy.
				$rows     = DMF_Report::rank( $rows );
				$groups[] = array( 'hash' => $hash, 'canonical' => $rows[0]['id'], 'rows' => $rows );
			}
		}

		// Cache for one hour, then send the browser back to the page.
		set_transient( self::key(), array( 'created' => time(), 'scanned' => count( $items ), 'groups' => $groups, 'errors' => $errors ), HOUR_IN_SECONDS );
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'dmf_notice' => 'scanned' ), admin_url( 'tools.php' ) ) );
		exit;
	}

	/**
	 * Handles "Export review plan": streams the cached results as a CSV.
	 * Every row is labelled REVIEW ONLY; nothing is changed on your site.
	 */
	public static function export() {
		self::authorize( 'dmf_export' );
		$data = get_transient( self::key() );
		if ( ! is_array( $data ) || empty( $data['groups'] ) ) {
			wp_die( esc_html__( 'Run a fresh scan with duplicate findings before exporting.', 'duplicate-media-finder' ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=duplicate-media-plan-' . gmdate( 'Y-m-d-His' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'SHA-256', 'Recommended Canonical ID', 'Attachment ID', 'Title', 'File', 'Bytes', 'Uploaded GMT', 'Detected Uses', 'Action' ) );
		foreach ( $data['groups'] as $group ) {
			foreach ( $group['rows'] as $row ) {
				fputcsv( $out, array_map( array( 'DMF_Report', 'csv_cell' ), array( $group['hash'], $group['canonical'], $row['id'], $row['title'], $row['file'], $row['size'], $row['uploaded'], $row['usage'], 'REVIEW ONLY' ) ) );
			}
		}
		fclose( $out );
		exit;
	}

	/** Prints the main admin page: scan form, results tables, and files needing manual review. */
	public static function render() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}
		$data   = get_transient( self::key() );
		$groups = is_array( $data ) ? $data['groups'] : array();
		$errors = is_array( $data ) ? $data['errors'] : array();

		echo '<div class="wrap mts-audit"><h1>' . esc_html__( 'Duplicate Media Finder', 'duplicate-media-finder' ) . '</h1>';

		echo '<p>' . esc_html(
			sprintf(
				/* translators: %d: number of media items scanned per run. */
				__( 'Exact-byte duplicate audit using file size and streamed SHA-256, up to %d items per scan. This version never deletes files or rewrites content.', 'duplicate-media-finder' ),
				self::limit()
			)
		) . '</p><form class="mts-panel" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dmf_scan">';
		wp_nonce_field( 'dmf_scan' );
		/* translators: %d: number of media items scanned per run. */
		submit_button( sprintf( __( 'Scan up to %d media items', 'duplicate-media-finder' ), self::limit() ), 'primary', 'submit', false );
		echo '</form>';

		// After a scan, always say what happened, including "nothing found".
		if ( is_array( $data ) && isset( $_GET['dmf_notice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
			$stats = DMF_Report::summary( $groups );
			if ( $stats['groups'] ) {
				$message = sprintf(
					/* translators: 1: items scanned, 2: duplicate groups, 3: redundant copies, 4: human-readable size. */
					__( 'Scanned %1$d media items: found %2$d duplicate groups with %3$d redundant copies (%4$s that could be reclaimed after review).', 'duplicate-media-finder' ),
					isset( $data['scanned'] ) ? (int) $data['scanned'] : 0,
					$stats['groups'],
					$stats['extra_copies'],
					size_format( $stats['extra_bytes'] )
				);
			} else {
				$message = sprintf(
					/* translators: %d: items scanned. */
					__( 'Scanned %d media items: no exact duplicates found.', 'duplicate-media-finder' ),
					isset( $data['scanned'] ) ? (int) $data['scanned'] : 0
				);
			}
			echo '<div class="notice notice-success inline"><p>' . esc_html( $message ) . '</p></div>';
		}

		if ( $groups ) {
			echo '<section class="mts-panel"><div class="mts-heading"><h2>Exact duplicate groups</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dmf_export">';
			wp_nonce_field( 'dmf_export' );
			submit_button( 'Export review plan', 'secondary', 'submit', false );
			echo '</form></div>';
			foreach ( $groups as $index => $group ) {
				echo '<h3>Group ' . esc_html( $index + 1 ) . ' <code>' . esc_html( substr( $group['hash'], 0, 12 ) ) . '</code></h3><div class="mts-table"><table class="widefat striped"><thead><tr><th class="dmf-col-file">Attachment</th><th>Bytes</th><th>Uses</th><th>Plan</th></tr></thead><tbody>';
				foreach ( $group['rows'] as $row ) {
					echo '<tr><td><a href="' . esc_url( get_edit_post_link( $row['id'] ) ) . '">' . esc_html( $row['title'] ?: $row['file'] ) . '</a><br><code>' . esc_html( $row['file'] ) . '</code></td><td>' . esc_html( $row['size'] ) . '</td><td>' . esc_html( $row['usage'] ) . '</td><td>' . ( $row['id'] === $group['canonical'] ? '<strong>Suggested canonical</strong>' : 'Review replacement' ) . '</td></tr>';
				}
				echo '</tbody></table></div>';
			}
			echo '</section>';
		}

		if ( $errors ) {
			echo '<details class="mts-panel"><summary>' . esc_html( sprintf( /* translators: %d: number of files. */ _n( '%d file needs manual review', '%d files need manual review', count( $errors ), 'duplicate-media-finder' ), count( $errors ) ) ) . '</summary><ul>';
			foreach ( $errors as $error ) {
				echo '<li>#' . esc_html( $error['id'] ) . ' ' . esc_html( $error['file'] ) . ': ' . esc_html( $error['reason'] ) . '</li>';
			}
			echo '</ul></details>';
		}
		echo '</div>';
	}
}
