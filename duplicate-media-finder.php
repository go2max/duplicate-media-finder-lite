<?php
/**
 * Plugin Name:       Duplicate Media Finder
 * Description:       Conservatively identify exact duplicate WordPress media files without deleting or rewriting content.
 * Version:           1.0.0
 * Author:            Maxxed AI
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       duplicate-media-finder
 * Requires at least: 6.2
 * Requires PHP:      7.4
 *
 * Designed and written by Maxxed AI (AI-generated code, human-reviewed and directed).
 *
 * @package Duplicate_Media_Finder
 */

// Safety check: if WordPress did not load this file, stop right away.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin version. Also used as the cache-busting version for the stylesheet.
define( 'DMF_VERSION', '1.0.0' );

/*
 * The most media items a single scan will look at. This is a safety limit:
 * hashing files is disk-heavy, and a hard cap keeps one click from tying up
 * a shared server. The first N attachments (oldest first) are scanned.
 */
define( 'DMF_SCAN_LIMIT', 500 );

// Filesystem path and URL of this plugin folder (both end with a slash).
define( 'DMF_DIR', plugin_dir_path( __FILE__ ) );
define( 'DMF_URL', plugin_dir_url( __FILE__ ) );

// Used to add the "About" link on the Plugins screen.
define( 'DMF_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once DMF_DIR . 'includes/class-dmf-files.php';
require_once DMF_DIR . 'includes/class-dmf-report.php';
require_once DMF_DIR . 'includes/class-dmf-core.php';
require_once DMF_DIR . 'includes/class-dmf-settings.php';

// Hook everything into WordPress.
Duplicate_Media_Finder::boot();
DMF_Settings::boot();
