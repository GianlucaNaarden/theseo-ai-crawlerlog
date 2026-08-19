<?php
/**
 * Table, schema upgrades and the daily cleanup job.
 *
 * @package TheSEO_Crawlerlog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Everything that touches the schema or the lifecycle of the plugin.
 */
class TheSEO_Crawlerlog_Install {

	/**
	 * Cron hook that deletes rows older than the retention setting.
	 */
	const CRON_HOOK = 'theseo_crawlerlog_prune';

	/**
	 * Option that holds the installed schema version.
	 */
	const DB_VERSION_OPTION = 'theseo_crawlerlog_db_version';

	/**
	 * Full name of the log table.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;

		return $wpdb->prefix . 'theseo_crawlerlog';
	}

	/**
	 * Runs on activation.
	 *
	 * @return void
	 */
	public static function activate() {
		self::create_table();
		self::schedule_prune();

		update_option( self::DB_VERSION_OPTION, THESEO_CRAWLERLOG_DB_VERSION );
	}

	/**
	 * Runs on deactivation. Stops the cron job and leaves the data alone, so
	 * deactivating for a minute never costs anybody their log.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Brings an older install up to the current schema. Runs on admin_init,
	 * so the front end pays for one autoloaded option read and nothing else.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( (string) get_option( self::DB_VERSION_OPTION, '0' ) === (string) THESEO_CRAWLERLOG_DB_VERSION ) {
			self::schedule_prune();
			return;
		}

		self::activate();
	}

	/**
	 * Creates or updates the log table.
	 *
	 * There is no column for an IP address and no column for a user agent, on
	 * purpose. A crawler log needs to know which crawler and which page, and
	 * neither of those is personal data.
	 *
	 * @return void
	 */
	public static function create_table() {
		global $wpdb;

		$table           = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			crawler VARCHAR(60) NOT NULL,
			page_url VARCHAR(300) NOT NULL,
			status_code SMALLINT(5) UNSIGNED NOT NULL DEFAULT 200,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY crawler_index (crawler),
			KEY page_url_index (page_url(191)),
			KEY created_at_index (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Whether the log table is present.
	 *
	 * @return bool
	 */
	public static function table_exists() {
		global $wpdb;

		$table = self::table_name();

		// esc_like matters here: a table name contains underscores and an
		// underscore is a single character wildcard in LIKE, so without it the
		// pattern could match a different table and the answer would be wrong.
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

		return ( $found === $table );
	}

	/**
	 * Makes sure the daily cleanup job is scheduled.
	 *
	 * @return void
	 */
	public static function schedule_prune() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Deletes rows older than the retention setting.
	 *
	 * @return int Number of deleted rows.
	 */
	public static function prune() {
		$days = (int) TheSEO_Crawlerlog_Settings::get( 'retention_days' );

		if ( $days <= 0 || ! self::table_exists() ) {
			return 0;
		}

		return TheSEO_Crawlerlog_Repository::delete_before(
			TheSEO_Crawlerlog_Repository::sql_time_ago( $days * DAY_IN_SECONDS )
		);
	}
}
