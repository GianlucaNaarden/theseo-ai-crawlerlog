<?php
/**
 * Every query the plugin runs lives here.
 *
 * @package TheSEO_Crawlerlog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Thin data layer over the log table. Table and column names are literals or
 * come from $wpdb->prefix, every value goes through $wpdb->prepare.
 */
class TheSEO_Crawlerlog_Repository {

	/**
	 * Highest number of rows a table on screen or in an export shows.
	 */
	const LIST_LIMIT = 200;

	/**
	 * A timestamp in the same clock as the created_at column, a number of
	 * seconds in the past.
	 *
	 * created_at is written with current_time( 'mysql' ), which is site local
	 * time, so the comparison value has to be site local time as well.
	 *
	 * @param int $seconds Seconds to go back.
	 * @return string MySQL datetime.
	 */
	public static function sql_time_ago( $seconds ) {
		$offset = (float) get_option( 'gmt_offset', 0 ) * HOUR_IN_SECONDS;

		return gmdate( 'Y-m-d H:i:s', time() + (int) $offset - (int) $seconds );
	}

	/**
	 * Stores one visit.
	 *
	 * @param string $crawler     Crawler token from the catalogue.
	 * @param string $page_url    Normalised page url.
	 * @param int    $status_code HTTP status the server returned.
	 * @return bool
	 */
	public static function insert( $crawler, $page_url, $status_code ) {
		global $wpdb;

		$inserted = $wpdb->insert(
			TheSEO_Crawlerlog_Install::table_name(),
			array(
				'crawler'     => $crawler,
				'page_url'    => $page_url,
				'status_code' => $status_code,
				'created_at'  => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%d', '%s' )
		);

		return ( false !== $inserted );
	}

	/**
	 * The four numbers at the top of the log screen.
	 *
	 * @param int $range_days Days to look back, zero for everything.
	 * @return array
	 */
	public static function totals( $range_days ) {
		global $wpdb;

		$empty = array(
			'visits'   => 0,
			'crawlers' => 0,
			'pages'    => 0,
			'last_at'  => '',
		);

		if ( ! TheSEO_Crawlerlog_Install::table_exists() ) {
			return $empty;
		}

		$table  = TheSEO_Crawlerlog_Install::table_name();
		$fields = 'COUNT(*) AS visits, COUNT(DISTINCT crawler) AS crawlers, COUNT(DISTINCT page_url) AS pages, MAX(created_at) AS last_at';

		if ( $range_days > 0 ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table and field names are literals.
			$sql = $wpdb->prepare( "SELECT {$fields} FROM {$table} WHERE created_at >= %s", self::sql_time_ago( $range_days * DAY_IN_SECONDS ) );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table and field names are literals, no user input.
			$sql = "SELECT {$fields} FROM {$table}";
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- see above.
		$row = $wpdb->get_row( $sql, ARRAY_A );

		if ( ! is_array( $row ) ) {
			return $empty;
		}

		return array(
			'visits'   => (int) $row['visits'],
			'crawlers' => (int) $row['crawlers'],
			'pages'    => (int) $row['pages'],
			'last_at'  => (string) $row['last_at'],
		);
	}

	/**
	 * Fetches per crawler, or per page, how often it was seen.
	 *
	 * @param string $group_by   Either crawler or page_url.
	 * @param int    $range_days Days to look back, zero for everything.
	 * @param int    $limit      Maximum number of rows.
	 * @return array[]
	 */
	public static function grouped( $group_by, $range_days, $limit = self::LIST_LIMIT ) {
		global $wpdb;

		if ( ! in_array( $group_by, array( 'crawler', 'page_url' ), true ) || ! TheSEO_Crawlerlog_Install::table_exists() ) {
			return array();
		}

		$table = TheSEO_Crawlerlog_Install::table_name();
		$limit = max( 1, min( self::LIST_LIMIT, (int) $limit ) );

		// The second column counts how many different values of the other
		// column occur inside a group: how many pages one crawler touched, or
		// how many crawlers touched one page. Both names are literals chosen
		// here, never taken from a request.
		$other = ( 'crawler' === $group_by ) ? 'page_url' : 'crawler';

		if ( $range_days > 0 ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name comes from $wpdb->prefix, both column names are literals chosen above.
			$sql = $wpdb->prepare(
				"SELECT {$group_by} AS label,
					COUNT(*) AS visits,
					COUNT(DISTINCT {$other}) AS variety,
					MAX(created_at) AS last_at
				FROM {$table}
				WHERE created_at >= %s
				GROUP BY {$group_by}
				ORDER BY visits DESC
				LIMIT %d",
				self::sql_time_ago( $range_days * DAY_IN_SECONDS ),
				$limit
			);
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name comes from $wpdb->prefix, both column names are literals chosen above.
			$sql = $wpdb->prepare(
				"SELECT {$group_by} AS label,
					COUNT(*) AS visits,
					COUNT(DISTINCT {$other}) AS variety,
					MAX(created_at) AS last_at
				FROM {$table}
				GROUP BY {$group_by}
				ORDER BY visits DESC
				LIMIT %d",
				$limit
			);
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is the result of $wpdb->prepare.
		$rows = $wpdb->get_results( $sql, ARRAY_A );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Visits per day, for the small chart.
	 *
	 * @param int $range_days Days to look back, zero for everything.
	 * @return array[]
	 */
	public static function per_day( $range_days ) {
		global $wpdb;

		if ( ! TheSEO_Crawlerlog_Install::table_exists() ) {
			return array();
		}

		$table = TheSEO_Crawlerlog_Install::table_name();
		$days  = ( $range_days > 0 ) ? $range_days : 90;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name comes from $wpdb->prefix.
		$sql = $wpdb->prepare(
			"SELECT DATE(created_at) AS day, COUNT(*) AS visits
			FROM {$table}
			WHERE created_at >= %s
			GROUP BY DATE(created_at)
			ORDER BY day ASC
			LIMIT 400",
			self::sql_time_ago( $days * DAY_IN_SECONDS )
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is the result of $wpdb->prepare.
		$rows = $wpdb->get_results( $sql, ARRAY_A );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * The rows behind the export, newest first.
	 *
	 * @param int $range_days Days to look back, zero for everything.
	 * @param int $limit      Maximum number of rows.
	 * @return array[]
	 */
	public static function recent( $range_days, $limit ) {
		global $wpdb;

		if ( ! TheSEO_Crawlerlog_Install::table_exists() ) {
			return array();
		}

		$table = TheSEO_Crawlerlog_Install::table_name();
		$limit = max( 1, min( 20000, (int) $limit ) );

		if ( $range_days > 0 ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name comes from $wpdb->prefix.
			$sql = $wpdb->prepare(
				"SELECT crawler, page_url, status_code, created_at FROM {$table}
				WHERE created_at >= %s ORDER BY created_at DESC LIMIT %d",
				self::sql_time_ago( $range_days * DAY_IN_SECONDS ),
				$limit
			);
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name comes from $wpdb->prefix.
			$sql = $wpdb->prepare(
				"SELECT crawler, page_url, status_code, created_at FROM {$table}
				ORDER BY created_at DESC LIMIT %d",
				$limit
			);
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is the result of $wpdb->prepare.
		$rows = $wpdb->get_results( $sql, ARRAY_A );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Total number of stored rows.
	 *
	 * @return int
	 */
	public static function count_rows() {
		global $wpdb;

		if ( ! TheSEO_Crawlerlog_Install::table_exists() ) {
			return 0;
		}

		$table = TheSEO_Crawlerlog_Install::table_name();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- table name comes from $wpdb->prefix, no user input.
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * Oldest logged moment, or an empty string.
	 *
	 * @return string
	 */
	public static function oldest_row_date() {
		global $wpdb;

		if ( ! TheSEO_Crawlerlog_Install::table_exists() ) {
			return '';
		}

		$table = TheSEO_Crawlerlog_Install::table_name();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- table name comes from $wpdb->prefix, no user input.
		return (string) $wpdb->get_var( "SELECT MIN(created_at) FROM {$table}" );
	}

	/**
	 * Deletes rows older than a given moment.
	 *
	 * @param string $cutoff MySQL datetime.
	 * @return int Number of deleted rows.
	 */
	public static function delete_before( $cutoff ) {
		global $wpdb;

		$table = TheSEO_Crawlerlog_Install::table_name();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name comes from $wpdb->prefix.
		$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) );

		return (int) $deleted;
	}

	/**
	 * Empties the log table.
	 *
	 * @return void
	 */
	public static function delete_all() {
		global $wpdb;

		if ( ! TheSEO_Crawlerlog_Install::table_exists() ) {
			return;
		}

		$table = TheSEO_Crawlerlog_Install::table_name();

		// DELETE rather than TRUNCATE: TRUNCATE needs the DROP privilege, and
		// plenty of shared hosts do not grant that to the site user.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- table name comes from $wpdb->prefix, no user input.
		$wpdb->query( "DELETE FROM {$table}" );
	}
}
