<?php
/**
 * Guarded, non-destructive uninstall for Duplicate Media Finder.
 *
 * This plugin never writes persistent options or custom tables. Its only
 * stored data is short-lived per-user transients holding the results of the
 * last scan (`dmf_results_{user_id}`), which WordPress already expires on
 * its own after an hour. On uninstall we proactively clear those transients
 * so no stale data lingers, and nothing else. Media files and attachment
 * posts are never touched.
 *
 * @package Duplicate_Media_Finder
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! current_user_can( 'activate_plugins' ) ) {
	return;
}

global $wpdb;

// Only ever deletes our own transient rows (and their timeout siblings),
// never any other option, table, post, or file.
$like = $wpdb->esc_like( '_transient_dmf_results_' ) . '%';
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

$timeout_like = $wpdb->esc_like( '_transient_timeout_dmf_results_' ) . '%';
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $timeout_like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
