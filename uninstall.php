<?php
/**
 * Remove everything A2Z Alphabetical Archive Links stored when the plugin is deleted.
 *
 * The plugin itself is not loaded during uninstall, so option names are spelled out here.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$a2zaal_active_post_types = get_option( 'a2zaal_post_types', [] );

if ( is_array( $a2zaal_active_post_types ) ) {
	foreach ( $a2zaal_active_post_types as $a2zaal_post_type ) {
		if ( ! is_string( $a2zaal_post_type ) ) {
			continue;
		}

		delete_option( sanitize_key( $a2zaal_post_type ) . '_a2zaal' );
	}
}

foreach (
	[
		'a2zaal_post_types',
		'a2zaal_index_version',
		'a2zaal_processing_counts',
		'a2zaal_processing_objects',
		'a2zaal_background_processing',
	] as $a2zaal_option
) {
	delete_option( $a2zaal_option );
}

// Queued background processing batches are stored as site options named a2zaal_post_type_activation_batch_*.
$a2zaal_batch_table  = is_multisite() ? $wpdb->sitemeta : $wpdb->options;
$a2zaal_batch_column = is_multisite() ? 'meta_key' : 'option_name';
$a2zaal_batch_like   = $wpdb->esc_like( 'a2zaal_post_type_activation_batch_' ) . '%';

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table and column names are not user input; uninstall clean up only.
$wpdb->query(
	$wpdb->prepare( "DELETE FROM {$a2zaal_batch_table} WHERE {$a2zaal_batch_column} LIKE %s", $a2zaal_batch_like )
);
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

delete_site_transient( 'a2zaal_post_type_activation_process_lock' );
wp_clear_scheduled_hook( 'a2zaal_post_type_activation_cron' );
