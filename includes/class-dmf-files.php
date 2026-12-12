<?php
/**
 * Low-level, read-only file helpers.
 *
 * These two small functions are the safety foundation of the plugin: one
 * decides whether a file is safe to read, the other reads it and returns a
 * fingerprint. They deliberately have no WordPress dependencies so they can
 * be unit-tested with plain PHP.
 *
 * @package Duplicate_Media_Finder
 */

// DMF_TESTING lets the test suite load this file outside WordPress.
if ( ! defined( 'ABSPATH' ) && ! defined( 'DMF_TESTING' ) ) {
	exit;
}

final class DMF_Files {

	/**
	 * Is this path really inside the base folder (normally the uploads dir)?
	 *
	 * Why: attachment records are just database rows, and a row could point
	 * anywhere. We resolve both paths to their real locations, which defeats
	 * "../" tricks, and we refuse symbolic links so a link cannot smuggle in
	 * a file from elsewhere on the server.
	 *
	 * @param string $path Path to check.
	 * @param string $base Folder the path must live inside.
	 * @return bool True only if the path is a real, non-link path under $base.
	 */
	public static function within( $path, $base ) {
		// realpath( '' ) returns the current directory, so an empty path (for
		// example an attachment with no file on record) must be refused first.
		if ( ! is_string( $path ) || '' === $path || ! is_string( $base ) || '' === $base ) {
			return false;
		}
		$real = realpath( $path );
		$root = realpath( $base );
		if ( false === $real || false === $root || is_link( $path ) ) {
			return false;
		}
		// Add a trailing slash so "/uploads-evil" does not match "/uploads".
		$root = rtrim( $root, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
		return 0 === strpos( $real . ( is_dir( $real ) ? DIRECTORY_SEPARATOR : '' ), $root );
	}

	/**
	 * Compute a file's size and SHA-256 checksum, if it is safe to read.
	 *
	 * Two files with the same SHA-256 have the same bytes, for all practical
	 * purposes. hash_file() streams the file in chunks, so large files do not
	 * need to fit in memory.
	 *
	 * @param string $path File to fingerprint.
	 * @param string $base Folder the file must live inside.
	 * @return array|null array( 'size' => int, 'sha256' => string ), or null
	 *                    if the file is outside $base, missing or unreadable.
	 */
	public static function fingerprint( $path, $base ) {
		if ( ! self::within( $path, $base ) || ! is_file( $path ) || ! is_readable( $path ) ) {
			return null;
		}
		$size = filesize( $path );
		$hash = hash_file( 'sha256', $path );
		return false === $size || false === $hash ? null : array( 'size' => (int) $size, 'sha256' => $hash );
	}
}
