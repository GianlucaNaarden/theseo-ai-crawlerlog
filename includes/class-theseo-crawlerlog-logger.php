<?php
/**
 * Recognises an AI crawler on the front end and writes one row for the visit.
 *
 * @package TheSEO_Crawlerlog
 */

defined( 'ABSPATH' ) || exit;

/**
 * The whole measuring side of the plugin.
 *
 * The decision is taken on the wp action, when WordPress knows what it is
 * about to serve, and the row is written on shutdown, when the HTTP status is
 * final. Nothing is sent anywhere, no script is added to the page and the
 * visitor sees no difference.
 */
class TheSEO_Crawlerlog_Logger {

	/**
	 * Longest page url that is stored.
	 */
	const MAX_URL_LENGTH = 300;

	/**
	 * Visits from one address that are logged in a minute. Above this the rest
	 * is dropped, so a spoofed user agent cannot fill the table.
	 */
	const RATE_LIMIT_PER_MINUTE = 120;

	/**
	 * The visit that is waiting to be written, or null.
	 *
	 * @var array|null
	 */
	private static $pending = null;

	/**
	 * Looks at the current request and remembers it when it is a crawler.
	 *
	 * @return void
	 */
	public static function inspect_request() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || is_preview() || is_customize_preview() ) {
			return;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}

		$settings = TheSEO_Crawlerlog_Settings::all();

		if ( empty( $settings['logging_enabled'] ) ) {
			return;
		}

		if ( is_user_logged_in() && ! empty( $settings['skip_logged_in'] ) ) {
			return;
		}

		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] )
			? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) )
			: '';

		$crawler = TheSEO_Crawlerlog_Agents::match( $user_agent );

		if ( '' === $crawler ) {
			return;
		}

		$page_url = self::current_page_url();

		if ( '' === $page_url ) {
			return;
		}

		if ( ! self::within_rate_limit() ) {
			return;
		}

		self::$pending = array(
			'crawler'  => $crawler,
			'page_url' => $page_url,
		);

		add_action( 'shutdown', array( __CLASS__, 'write_pending' ), 0 );
	}

	/**
	 * Writes the remembered visit with the status code the server ended up
	 * sending, so a crawler that runs into a 404 or a 410 is visible as such.
	 *
	 * @return void
	 */
	public static function write_pending() {
		if ( null === self::$pending ) {
			return;
		}

		$visit         = self::$pending;
		self::$pending = null;

		if ( ! TheSEO_Crawlerlog_Install::table_exists() ) {
			return;
		}

		$status = function_exists( 'http_response_code' ) ? http_response_code() : 200;
		$status = is_int( $status ) ? $status : 200;
		$status = max( 100, min( 599, $status ) );

		TheSEO_Crawlerlog_Repository::insert( $visit['crawler'], $visit['page_url'], $status );
	}

	/**
	 * The address that was actually requested, reduced to scheme, host and
	 * path.
	 *
	 * The query string and the fragment are dropped on purpose: they are the
	 * one part of a url that regularly carries a name, an e-mail address or a
	 * token, and a crawler log does not need them.
	 *
	 * @return string Empty string when the url is not usable.
	 */
	public static function current_page_url() {
		if ( empty( $_SERVER['REQUEST_URI'] ) ) {
			return '';
		}

		$raw  = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		$path = wp_parse_url( $raw, PHP_URL_PATH );

		if ( ! is_string( $path ) || '' === $path ) {
			$path = '/';
		}

		$home = wp_parse_url( home_url( '/' ) );

		if ( empty( $home['host'] ) ) {
			return '';
		}

		$scheme = ( isset( $home['scheme'] ) && 'https' === strtolower( $home['scheme'] ) ) ? 'https' : 'http';
		$port   = isset( $home['port'] ) ? ':' . (int) $home['port'] : '';
		$url    = $scheme . '://' . strtolower( $home['host'] ) . $port . '/' . ltrim( $path, '/' );

		if ( strlen( $url ) > self::MAX_URL_LENGTH ) {
			$url = substr( $url, 0, self::MAX_URL_LENGTH );
		}

		return $url;
	}

	/**
	 * Counts logged visits per address per minute.
	 *
	 * The address itself is never stored. It becomes a keyed hash that is used
	 * as the name of a transient, and that transient disappears after a
	 * minute. Nothing about it reaches the log table.
	 *
	 * @return bool True when the visit may be logged.
	 */
	public static function within_rate_limit() {
		$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		if ( '' === $address ) {
			return true;
		}

		$key   = 'theseo_cl_rl_' . substr( hash_hmac( 'sha256', $address, wp_salt( 'theseo_crawlerlog_rate_limit' ) ), 0, 24 );
		$count = (int) get_transient( $key );

		if ( $count >= self::RATE_LIMIT_PER_MINUTE ) {
			return false;
		}

		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );

		return true;
	}
}
