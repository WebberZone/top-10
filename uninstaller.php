<?php
/**
 * Update counts to database.
 *
 * @package   Top_Ten
 */

defined( 'ABSPATH' ) || exit;

if ( ! ( defined( 'WP_UNINSTALL_PLUGIN' ) || defined( 'WP_FS__UNINSTALL_MODE' ) ) ) {
	exit;
}

if ( is_plugin_active( 'top-10-pro/top-10.php' ) ) {
	return;
}

global $wpdb;

$tptn_settings = get_option( 'tptn_settings' );

wp_clear_scheduled_hook( 'tptn_aggregation_cron_hook' );
wp_clear_scheduled_hook( 'tptn_feed_backfill_hook' );

if ( ! empty( $tptn_settings['uninstall_clean_options'] ) ) {
	delete_site_option( 'tptn_cache_generation' );
}

if ( ! empty( $tptn_settings['uninstall_clean_tables'] ) ) {

	$table_names = array(
		$wpdb->base_prefix . 'top_ten',
		$wpdb->base_prefix . 'top_ten_daily',
		$wpdb->base_prefix . 'top_ten_visits_log',
		$wpdb->base_prefix . 'top_ten_visits_funnel',
	);

	foreach ( $table_names as $table_name ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->query( "DROP TABLE $table_name" );
	}

	// Pro visitor and referrer tables exist only on sites that used those features.
	$optional_tables = array(
		$wpdb->base_prefix . 'top_ten_unique_visitors',
		$wpdb->base_prefix . 'top_ten_unique_visitor_quotas',
		$wpdb->base_prefix . 'top_ten_unique_visitor_coverage',
		$wpdb->base_prefix . 'top_ten_unique_visitor_salts',
		$wpdb->base_prefix . 'top_ten_referrer_sources',
		$wpdb->base_prefix . 'top_ten_referrer_daily',
		$wpdb->base_prefix . 'top_ten_read_depth_receipts',
		$wpdb->base_prefix . 'top_ten_read_depth_daily',
	);
	foreach ( $optional_tables as $table_name ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->query( "DROP TABLE IF EXISTS $table_name" );
	}
	delete_site_option( 'tptn_db_version' );
	delete_site_option( 'tptn_feed_counts' );
	delete_option( 'tptn_feed_counts' );
}

// Delete data across multisite or single site.
if ( is_multisite() ) {
	$offset = 0;
	do {
		$site_ids   = get_sites(
			array(
				'archived' => 0,
				'spam'     => 0,
				'deleted'  => 0,
				'fields'   => 'ids',
				'number'   => 100,
				'offset'   => $offset,
			)
		);
		$site_count = count( $site_ids );
		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			tptn_delete_data();
			restore_current_blog();
		}
		$offset += $site_count;
	} while ( 100 === $site_count );
} else {
	tptn_delete_data();
}

/**
 * Function to delete data when the plugin is uninstalled.
 *
 * @since 4.0.0
 */
function tptn_delete_data() {
	global $wpdb;
	wp_clear_scheduled_hook( 'tptn_read_depth_cleanup' );
	if ( ! empty( $GLOBALS['tptn_settings']['uninstall_clean_tables'] ) ) {
		delete_option( 'tptn_read_depth_schema' );
	}

	$settings = get_option( 'tptn_settings' );

	if ( $settings['uninstall_clean_options'] ) {

		if ( wp_next_scheduled( 'tptn_cron_hook' ) ) {
			wp_clear_scheduled_hook( 'tptn_cron_hook' );
		}
		delete_option( 'ald_tptn_settings' );
		delete_option( 'tptn_settings' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query(
			"
			DELETE FROM {$wpdb->options}
			WHERE option_name LIKE '%tptn%'
			"
		);
	}
}
