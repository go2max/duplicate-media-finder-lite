<?php
/**
 * Small admin extras: an "About" page under Tools and a link on the
 * Plugins screen.
 *
 * @package Duplicate_Media_Finder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DMF_Settings {
	// Menu slug of the About page.
	const PAGE = 'duplicate-media-finder-about';

	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_filter( 'plugin_action_links_' . DMF_PLUGIN_BASENAME, array( __CLASS__, 'action_links' ) );
	}

	/** Adds Tools > "DMF: About". Anyone who can upload files may see it. */
	public static function menu() {
		add_submenu_page(
			'tools.php',
			__( 'Duplicate Media Finder — About', 'duplicate-media-finder' ),
			__( 'DMF: About', 'duplicate-media-finder' ),
			'upload_files',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/** Adds an "About" link next to Activate/Deactivate on the Plugins screen. */
	public static function action_links( $links ) {
		$links[] = '<a href="' . esc_url( admin_url( 'tools.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'About', 'duplicate-media-finder' ) . '</a>';
		return $links;
	}

	/** Prints the About page: a short description, the version and the scan limit. */
	public static function render() {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Duplicate Media Finder — About', 'duplicate-media-finder' ) . '</h1>';
		echo '<p>' . esc_html__( 'Duplicate Media Finder groups candidates by byte size, verifies exact matches with SHA-256, and exports a review-only replacement plan. It never deletes files or rewrites content.', 'duplicate-media-finder' ) . '</p>';
		echo '<table class="widefat" style="max-width:520px"><tbody>';
		echo '<tr><th scope="row">' . esc_html__( 'Version', 'duplicate-media-finder' ) . '</th><td>' . esc_html( DMF_VERSION ) . '</td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Scan limit', 'duplicate-media-finder' ) . '</th><td>' . esc_html( DMF_SCAN_LIMIT ) . ' ' . esc_html__( 'items per scan', 'duplicate-media-finder' ) . '</td></tr>';
		echo '</tbody></table>';
		echo '</div>';
	}
}
