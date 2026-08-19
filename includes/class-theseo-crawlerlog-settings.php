<?php
/**
 * One option row, validated on the way in and on the way out.
 *
 * @package TheSEO_Crawlerlog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Storage and validation of every setting this plugin has.
 */
class TheSEO_Crawlerlog_Settings {

	/**
	 * Option name.
	 */
	const OPTION = 'theseo_crawlerlog_settings';

	/**
	 * The three signals of the Content Signals Policy, in the order they are
	 * written to robots.txt.
	 *
	 * @return string[]
	 */
	public static function signal_keys() {
		return array( 'search', 'ai-input', 'ai-train' );
	}

	/**
	 * The three states a signal can be in. An empty string means the site
	 * makes no statement, which is expressed by leaving the signal out of the
	 * line entirely.
	 *
	 * @return string[]
	 */
	public static function signal_states() {
		return array( '', 'yes', 'no' );
	}

	/**
	 * Defaults.
	 *
	 * Logging is on, because logging is what the plugin is for and it stores
	 * nothing about a person. Every signal starts at "no statement" and the
	 * robots.txt addition starts switched off, so installing the plugin never
	 * changes what crawlers are told.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'logging_enabled' => 1,
			'skip_logged_in'  => 1,
			'retention_days'  => 90,
			'default_range'   => '30',
			'robots_enabled'  => 0,
			'signals'         => array(
				'*' => array(
					'search'   => '',
					'ai-input' => '',
					'ai-train' => '',
					'disallow' => 0,
				),
			),
			'disabled_tokens' => array(),
			'custom_tokens'   => array(),
		);
	}

	/**
	 * Allowed values for the date range filter.
	 *
	 * @return string[]
	 */
	public static function ranges() {
		return array( '7', '30', '90', 'all' );
	}

	/**
	 * Allowed retention values in days. Zero keeps everything.
	 *
	 * @return int[]
	 */
	public static function retention_choices() {
		return array( 30, 90, 365, 0 );
	}

	/**
	 * All settings, defaults filled in and validated.
	 *
	 * @return array
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return self::sanitize( $stored );
	}

	/**
	 * One setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed|null
	 */
	public static function get( $key ) {
		$all = self::all();

		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Writes a validated set of settings.
	 *
	 * @param array $input Raw settings.
	 * @return void
	 */
	public static function save( $input ) {
		update_option( self::OPTION, self::sanitize( $input ) );
	}

	/**
	 * Merges a partial change into the stored settings and writes the result.
	 *
	 * @param array $changes Partial settings.
	 * @return void
	 */
	public static function update( array $changes ) {
		self::save( array_merge( self::all(), $changes ) );
	}

	/**
	 * A range string that is guaranteed to be in the allow list.
	 *
	 * @param mixed $candidate Raw value.
	 * @return string
	 */
	public static function normalise_range( $candidate ) {
		$candidate = is_scalar( $candidate ) ? (string) $candidate : '';

		if ( in_array( $candidate, self::ranges(), true ) ) {
			return $candidate;
		}

		$stored = self::get( 'default_range' );

		return in_array( (string) $stored, self::ranges(), true ) ? (string) $stored : '30';
	}

	/**
	 * Turns a range string into a number of days. Zero means no limit.
	 *
	 * @param string $range Range string.
	 * @return int
	 */
	public static function range_to_days( $range ) {
		return ( 'all' === $range ) ? 0 : (int) $range;
	}

	/**
	 * Validates everything that comes out of a form or out of the database.
	 *
	 * @param mixed $input Raw settings.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();

		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$output = wp_parse_args( $input, $defaults );

		foreach ( array( 'logging_enabled', 'skip_logged_in', 'robots_enabled' ) as $flag ) {
			$output[ $flag ] = empty( $output[ $flag ] ) ? 0 : 1;
		}

		$retention                = isset( $output['retention_days'] ) ? (int) $output['retention_days'] : $defaults['retention_days'];
		$output['retention_days'] = in_array( $retention, self::retention_choices(), true ) ? $retention : $defaults['retention_days'];

		$output['default_range'] = in_array( (string) $output['default_range'], self::ranges(), true )
			? (string) $output['default_range']
			: $defaults['default_range'];

		$output['signals']         = self::sanitize_signals( $output['signals'] );
		$output['custom_tokens']   = TheSEO_Crawlerlog_Agents::sanitize_custom_tokens( $output['custom_tokens'] );
		$output['disabled_tokens'] = self::sanitize_disabled_tokens( $output['disabled_tokens'] );

		return array_intersect_key( $output, $defaults );
	}

	/**
	 * Validates the signal matrix.
	 *
	 * A group name is either the wildcard or a token from the bundled
	 * catalogue. Anything else is dropped, so nothing a form posts can end up
	 * as a line in robots.txt unchecked.
	 *
	 * @param mixed $raw Raw matrix.
	 * @return array
	 */
	public static function sanitize_signals( $raw ) {
		$allowed_groups = array( '*' );

		foreach ( TheSEO_Crawlerlog_Agents::catalogue() as $entry ) {
			$allowed_groups[] = $entry['token'];
		}

		$clean = array(
			'*' => array(
				'search'   => '',
				'ai-input' => '',
				'ai-train' => '',
				'disallow' => 0,
			),
		);

		if ( ! is_array( $raw ) ) {
			return $clean;
		}

		foreach ( $raw as $group => $values ) {
			if ( ! is_string( $group ) || ! is_array( $values ) ) {
				continue;
			}

			$match = '';

			foreach ( $allowed_groups as $allowed ) {
				if ( strtolower( $group ) === strtolower( $allowed ) ) {
					$match = $allowed;
					break;
				}
			}

			if ( '' === $match ) {
				continue;
			}

			$row = array(
				'search'   => '',
				'ai-input' => '',
				'ai-train' => '',
				'disallow' => 0,
			);

			foreach ( self::signal_keys() as $key ) {
				$value = isset( $values[ $key ] ) && is_scalar( $values[ $key ] ) ? (string) $values[ $key ] : '';
				$row[ $key ] = in_array( $value, self::signal_states(), true ) ? $value : '';
			}

			$row['disallow'] = empty( $values['disallow'] ) ? 0 : 1;

			$clean[ $match ] = $row;
		}

		return $clean;
	}

	/**
	 * Validates the list of switched off catalogue tokens.
	 *
	 * @param mixed $raw Raw list.
	 * @return string[]
	 */
	public static function sanitize_disabled_tokens( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$known = array();

		foreach ( TheSEO_Crawlerlog_Agents::catalogue() as $entry ) {
			$known[ strtolower( $entry['token'] ) ] = $entry['token'];
		}

		$clean = array();

		foreach ( $raw as $candidate ) {
			if ( ! is_scalar( $candidate ) ) {
				continue;
			}

			$key = strtolower( trim( (string) $candidate ) );

			if ( isset( $known[ $key ] ) ) {
				$clean[ $key ] = $known[ $key ];
			}
		}

		return array_values( $clean );
	}

	/**
	 * The signal row for one group, defaults filled in.
	 *
	 * @param string $group Group name.
	 * @return array
	 */
	public static function signals_for( $group ) {
		$signals = self::get( 'signals' );

		if ( isset( $signals[ $group ] ) ) {
			return $signals[ $group ];
		}

		return array(
			'search'   => '',
			'ai-input' => '',
			'ai-train' => '',
			'disallow' => 0,
		);
	}
}
