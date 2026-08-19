<?php
/**
 * The robots.txt side: builds the content signal block and appends it.
 *
 * @package TheSEO_Crawlerlog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Content signals as described by the Content Signals Policy.
 *
 * A content signal is a statement of preference about what may be done with
 * the content after it has been fetched. It is not a technical block and it
 * does not stop anybody by itself. The standardisation of these signals is
 * still in progress in the AIPREF working group of the IETF, so this plugin
 * writes them as they are published today and says so on screen.
 */
class TheSEO_Crawlerlog_Signals {

	/**
	 * Where the policy text lives.
	 */
	const POLICY_URL = 'https://contentsignals.org/';

	/**
	 * Builds the block that is appended to robots.txt.
	 *
	 * Groups without a single statement are left out entirely, so a site that
	 * has decided nothing gets no lines at all.
	 *
	 * @return string Empty string when there is nothing to say.
	 */
	public static function block() {
		$settings = TheSEO_Crawlerlog_Settings::all();
		$groups   = is_array( $settings['signals'] ) ? $settings['signals'] : array();
		$blocks   = array();

		foreach ( $groups as $group => $row ) {
			$pairs = array();

			foreach ( TheSEO_Crawlerlog_Settings::signal_keys() as $key ) {
				$value = isset( $row[ $key ] ) ? (string) $row[ $key ] : '';

				if ( 'yes' === $value || 'no' === $value ) {
					$pairs[] = $key . '=' . $value;
				}
			}

			$disallow = ! empty( $row['disallow'] );

			if ( empty( $pairs ) && ! $disallow ) {
				continue;
			}

			$lines = array( 'User-agent: ' . $group );

			if ( ! empty( $pairs ) ) {
				$lines[] = 'Content-Signal: ' . implode( ', ', $pairs );
			}

			if ( $disallow ) {
				$lines[] = 'Disallow: /';
			}

			$blocks[] = implode( "\n", $lines );
		}

		if ( empty( $blocks ) ) {
			return '';
		}

		$header = "# Content signals, added by the AI Crawler Log plugin.\n"
			. "# A content signal states how this site prefers its content to be used\n"
			. "# after it has been fetched. It is a statement of preference, not a\n"
			. "# technical block. Full text of the policy: " . self::POLICY_URL . "\n";

		return $header . implode( "\n\n", $blocks ) . "\n";
	}

	/**
	 * Appends the block to the robots.txt WordPress generates.
	 *
	 * @param string $output Robots.txt built so far.
	 * @return string
	 */
	public static function filter_robots_txt( $output ) {
		if ( empty( TheSEO_Crawlerlog_Settings::get( 'robots_enabled' ) ) ) {
			return $output;
		}

		$block = self::block();

		if ( '' === $block ) {
			return $output;
		}

		return rtrim( (string) $output, "\n" ) . "\n\n" . $block;
	}

	/**
	 * Whether a real robots.txt file sits in the web root.
	 *
	 * When it does, WordPress never runs the filter above and the block is
	 * simply not served. The settings screen says so instead of pretending the
	 * switch worked.
	 *
	 * @return bool
	 */
	public static function physical_file_exists() {
		return file_exists( ABSPATH . 'robots.txt' );
	}

	/**
	 * Whether the site is set to discourage search engines, in which case
	 * WordPress writes Disallow: / for everybody and the signals sit under a
	 * closed door.
	 *
	 * @return bool
	 */
	public static function site_is_private() {
		return ( '0' === (string) get_option( 'blog_public' ) );
	}
}
