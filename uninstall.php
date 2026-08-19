<?php
/**
 * Removes every trace of the plugin when it is deleted from WordPress.
 *
 * Deactivating keeps the log. Deleting the plugin removes it, which is what a
 * site owner expects and what the storage limitation principle asks for.
 *
 * @package TheSEO_Crawlerlog
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$theseo_crawlerlog_options = array( 'theseo_crawlerlog_settings', 'theseo_crawlerlog_db_version' );

/**
 * Drops the table, the options and the cron job for one site.
 *
 * @param wpdb  $db      Database handle.
 * @param array $options Option names to remove.
 * @return void
 */
function theseo_crawlerlog_uninstall_site( $db, $options ) {
	$table = $db->prefix . 'theseo_crawlerlog';

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- table name comes from $wpdb->prefix.
	$db->query( "DROP TABLE IF EXISTS `{$table}`" );

	foreach ( $options as $option ) {
		delete_option( $option );
	}

	wp_clear_scheduled_hook( 'theseo_crawlerlog_prune' );
}

if ( is_multisite() ) {
	$theseo_crawlerlog_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $theseo_crawlerlog_sites as $theseo_crawlerlog_site_id ) {
		switch_to_blog( $theseo_crawlerlog_site_id );
		theseo_crawlerlog_uninstall_site( $wpdb, $theseo_crawlerlog_options );
		restore_current_blog();
	}
} else {
	theseo_crawlerlog_uninstall_site( $wpdb, $theseo_crawlerlog_options );
}
