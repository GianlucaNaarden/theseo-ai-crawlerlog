<?php
/**
 * The catalogue of AI crawlers and the matching that turns a user agent
 * string into a crawler name.
 *
 * @package TheSEO_Crawlerlog
 */

defined( 'ABSPATH' ) || exit;

/**
 * A fixed list that ships with the plugin, plus whatever the site owner adds.
 *
 * Two things are deliberately separated here.
 *
 * A token that a crawler really sends in its user agent header can be seen in
 * the log. A token that only exists as a robots.txt group, such as
 * Google-Extended and Applebot-Extended, never appears in any request and can
 * therefore never show up in the log. Calling those two "crawlers we detect"
 * would be a promise the code cannot keep, so they are marked robots only and
 * the log never claims to see them.
 */
class TheSEO_Crawlerlog_Agents {

	/**
	 * Longest user agent header this class will look at. Anything beyond is
	 * cut off before matching, so a huge header cannot cost real work.
	 */
	const MAX_AGENT_LENGTH = 512;

	/**
	 * The bundled catalogue.
	 *
	 * Fields per entry:
	 * token   the literal string that is looked for in the user agent, and
	 *         also the User-agent group name in robots.txt
	 * label   what the plugin calls it on screen
	 * vendor  who runs it
	 * purpose one of train, search, user, ads, dataset
	 * detect  true when the token really appears in a user agent header
	 *
	 * @return array[]
	 */
	public static function catalogue() {
		return array(
			array(
				'token'   => 'GPTBot',
				'label'   => 'GPTBot',
				'vendor'  => 'OpenAI',
				'purpose' => 'train',
				'detect'  => true,
			),
			array(
				'token'   => 'OAI-SearchBot',
				'label'   => 'OAI-SearchBot',
				'vendor'  => 'OpenAI',
				'purpose' => 'search',
				'detect'  => true,
			),
			array(
				'token'   => 'ChatGPT-User',
				'label'   => 'ChatGPT-User',
				'vendor'  => 'OpenAI',
				'purpose' => 'user',
				'detect'  => true,
			),
			array(
				'token'   => 'OAI-AdsBot',
				'label'   => 'OAI-AdsBot',
				'vendor'  => 'OpenAI',
				'purpose' => 'ads',
				'detect'  => true,
			),
			array(
				'token'   => 'ClaudeBot',
				'label'   => 'ClaudeBot',
				'vendor'  => 'Anthropic',
				'purpose' => 'train',
				'detect'  => true,
			),
			array(
				'token'   => 'Claude-SearchBot',
				'label'   => 'Claude-SearchBot',
				'vendor'  => 'Anthropic',
				'purpose' => 'search',
				'detect'  => true,
			),
			array(
				'token'   => 'Claude-User',
				'label'   => 'Claude-User',
				'vendor'  => 'Anthropic',
				'purpose' => 'user',
				'detect'  => true,
			),
			array(
				'token'   => 'anthropic-ai',
				'label'   => 'anthropic-ai',
				'vendor'  => 'Anthropic',
				'purpose' => 'train',
				'detect'  => true,
			),
			array(
				'token'   => 'Google-Extended',
				'label'   => 'Google-Extended',
				'vendor'  => 'Google',
				'purpose' => 'train',
				'detect'  => false,
			),
			array(
				'token'   => 'GoogleOther',
				'label'   => 'GoogleOther',
				'vendor'  => 'Google',
				'purpose' => 'dataset',
				'detect'  => true,
			),
			array(
				'token'   => 'Google-CloudVertexBot',
				'label'   => 'Google-CloudVertexBot',
				'vendor'  => 'Google',
				'purpose' => 'user',
				'detect'  => true,
			),
			array(
				'token'   => 'Applebot-Extended',
				'label'   => 'Applebot-Extended',
				'vendor'  => 'Apple',
				'purpose' => 'train',
				'detect'  => false,
			),
			array(
				'token'   => 'Applebot',
				'label'   => 'Applebot',
				'vendor'  => 'Apple',
				'purpose' => 'search',
				'detect'  => true,
			),
			array(
				'token'   => 'PerplexityBot',
				'label'   => 'PerplexityBot',
				'vendor'  => 'Perplexity',
				'purpose' => 'search',
				'detect'  => true,
			),
			array(
				'token'   => 'Perplexity-User',
				'label'   => 'Perplexity-User',
				'vendor'  => 'Perplexity',
				'purpose' => 'user',
				'detect'  => true,
			),
			array(
				'token'   => 'Meta-ExternalAgent',
				'label'   => 'Meta-ExternalAgent',
				'vendor'  => 'Meta',
				'purpose' => 'train',
				'detect'  => true,
			),
			array(
				'token'   => 'Meta-ExternalFetcher',
				'label'   => 'Meta-ExternalFetcher',
				'vendor'  => 'Meta',
				'purpose' => 'user',
				'detect'  => true,
			),
			array(
				'token'   => 'FacebookBot',
				'label'   => 'FacebookBot',
				'vendor'  => 'Meta',
				'purpose' => 'train',
				'detect'  => true,
			),
			array(
				'token'   => 'Bytespider',
				'label'   => 'Bytespider',
				'vendor'  => 'ByteDance',
				'purpose' => 'train',
				'detect'  => true,
			),
			array(
				'token'   => 'CCBot',
				'label'   => 'CCBot',
				'vendor'  => 'Common Crawl',
				'purpose' => 'dataset',
				'detect'  => true,
			),
			array(
				'token'   => 'Amazonbot',
				'label'   => 'Amazonbot',
				'vendor'  => 'Amazon',
				'purpose' => 'search',
				'detect'  => true,
			),
			array(
				'token'   => 'cohere-training-data-crawler',
				'label'   => 'cohere-training-data-crawler',
				'vendor'  => 'Cohere',
				'purpose' => 'train',
				'detect'  => true,
			),
			array(
				'token'   => 'cohere-ai',
				'label'   => 'cohere-ai',
				'vendor'  => 'Cohere',
				'purpose' => 'user',
				'detect'  => true,
			),
			array(
				'token'   => 'MistralAI-User',
				'label'   => 'MistralAI-User',
				'vendor'  => 'Mistral AI',
				'purpose' => 'user',
				'detect'  => true,
			),
			array(
				'token'   => 'AI2Bot',
				'label'   => 'AI2Bot',
				'vendor'  => 'Allen Institute for AI',
				'purpose' => 'train',
				'detect'  => true,
			),
			array(
				'token'   => 'DuckAssistBot',
				'label'   => 'DuckAssistBot',
				'vendor'  => 'DuckDuckGo',
				'purpose' => 'user',
				'detect'  => true,
			),
			array(
				'token'   => 'YouBot',
				'label'   => 'YouBot',
				'vendor'  => 'You.com',
				'purpose' => 'search',
				'detect'  => true,
			),
			array(
				'token'   => 'Diffbot',
				'label'   => 'Diffbot',
				'vendor'  => 'Diffbot',
				'purpose' => 'dataset',
				'detect'  => true,
			),
			array(
				'token'   => 'ImagesiftBot',
				'label'   => 'ImagesiftBot',
				'vendor'  => 'ImageSift',
				'purpose' => 'dataset',
				'detect'  => true,
			),
			array(
				'token'   => 'Webzio-Extended',
				'label'   => 'Webzio-Extended',
				'vendor'  => 'Webz.io',
				'purpose' => 'train',
				'detect'  => true,
			),
			array(
				'token'   => 'omgilibot',
				'label'   => 'omgilibot',
				'vendor'  => 'Webz.io',
				'purpose' => 'dataset',
				'detect'  => true,
			),
			array(
				'token'   => 'Timpibot',
				'label'   => 'Timpibot',
				'vendor'  => 'Timpi',
				'purpose' => 'search',
				'detect'  => true,
			),
			array(
				'token'   => 'PanguBot',
				'label'   => 'PanguBot',
				'vendor'  => 'Huawei',
				'purpose' => 'train',
				'detect'  => true,
			),
			array(
				'token'   => 'FirecrawlAgent',
				'label'   => 'FirecrawlAgent',
				'vendor'  => 'Firecrawl',
				'purpose' => 'user',
				'detect'  => true,
			),
		);
	}

	/**
	 * The bundled catalogue plus the tokens the site owner added, with the
	 * tokens that were switched off removed.
	 *
	 * @return array[]
	 */
	public static function active() {
		$disabled = TheSEO_Crawlerlog_Settings::get( 'disabled_tokens' );
		$disabled = is_array( $disabled ) ? array_map( 'strtolower', $disabled ) : array();
		$list     = array();

		foreach ( self::catalogue() as $entry ) {
			if ( in_array( strtolower( $entry['token'] ), $disabled, true ) ) {
				continue;
			}

			$entry['custom'] = false;
			$list[]          = $entry;
		}

		foreach ( self::custom_tokens() as $token ) {
			$list[] = array(
				'token'   => $token,
				'label'   => $token,
				'vendor'  => '',
				'purpose' => 'other',
				'detect'  => true,
				'custom'  => true,
			);
		}

		// Longest token first, so a short token can never swallow a longer one
		// that happens to contain it.
		usort(
			$list,
			static function ( $a, $b ) {
				return strlen( $b['token'] ) - strlen( $a['token'] );
			}
		);

		return $list;
	}

	/**
	 * Only the entries that can really be seen in a request.
	 *
	 * @return array[]
	 */
	public static function detectable() {
		return array_values(
			array_filter(
				self::active(),
				static function ( $entry ) {
					return ! empty( $entry['detect'] );
				}
			)
		);
	}

	/**
	 * The extra tokens the site owner typed in.
	 *
	 * @return string[]
	 */
	public static function custom_tokens() {
		$stored = TheSEO_Crawlerlog_Settings::get( 'custom_tokens' );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Turns a raw user agent header into a crawler name from the list.
	 *
	 * Only the name is returned. The user agent header itself is never stored,
	 * never logged and never passed on.
	 *
	 * @param string $user_agent Raw user agent header.
	 * @return string Empty string when it is not a crawler we know.
	 */
	public static function match( $user_agent ) {
		if ( ! is_string( $user_agent ) || '' === trim( $user_agent ) ) {
			return '';
		}

		$haystack = strtolower( substr( $user_agent, 0, self::MAX_AGENT_LENGTH ) );

		foreach ( self::detectable() as $entry ) {
			if ( false !== strpos( $haystack, strtolower( $entry['token'] ) ) ) {
				return $entry['token'];
			}
		}

		return '';
	}

	/**
	 * Human readable purpose.
	 *
	 * @param string $purpose Purpose key.
	 * @return string
	 */
	public static function purpose_label( $purpose ) {
		$labels = array(
			'train'   => __( 'Training data', 'theseo-ai-crawlerlog' ),
			'search'  => __( 'Search index', 'theseo-ai-crawlerlog' ),
			'user'    => __( 'Fetched because a person asked', 'theseo-ai-crawlerlog' ),
			'ads'     => __( 'Advertisement checks', 'theseo-ai-crawlerlog' ),
			'dataset' => __( 'Public dataset', 'theseo-ai-crawlerlog' ),
			'other'   => __( 'Added by you', 'theseo-ai-crawlerlog' ),
		);

		return isset( $labels[ $purpose ] ) ? $labels[ $purpose ] : $labels['other'];
	}

	/**
	 * Everything that may be typed into the extra tokens box, cleaned up.
	 *
	 * @param mixed $raw Raw textarea value or array.
	 * @return string[]
	 */
	public static function sanitize_custom_tokens( $raw ) {
		if ( is_string( $raw ) ) {
			$raw = preg_split( '/[\r\n,]+/', $raw );
		}

		if ( ! is_array( $raw ) ) {
			return array();
		}

		$clean = array();

		foreach ( $raw as $candidate ) {
			if ( ! is_scalar( $candidate ) ) {
				continue;
			}

			$token = trim( sanitize_text_field( (string) $candidate ) );

			// A token is part of a user agent string, so only the characters
			// that legitimately occur there are allowed through.
			if ( '' === $token || ! preg_match( '/^[A-Za-z0-9._\- ]{2,60}$/', $token ) ) {
				continue;
			}

			$clean[ strtolower( $token ) ] = $token;

			if ( count( $clean ) >= 25 ) {
				break;
			}
		}

		return array_values( $clean );
	}
}
