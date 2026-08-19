<?php
/**
 * Every hook this plugin registers, in one place.
 *
 * @package TheSEO_Crawlerlog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bootstrap.
 */
class TheSEO_Crawlerlog_Plugin {

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );

		add_action( 'wp', array( 'TheSEO_Crawlerlog_Logger', 'inspect_request' ) );
		add_filter( 'robots_txt', array( 'TheSEO_Crawlerlog_Signals', 'filter_robots_txt' ), 20 );

		add_action( TheSEO_Crawlerlog_Install::CRON_HOOK, array( 'TheSEO_Crawlerlog_Install', 'prune' ) );

		if ( is_admin() ) {
			add_action( 'admin_init', array( 'TheSEO_Crawlerlog_Install', 'maybe_upgrade' ) );
			add_action( 'admin_menu', array( 'TheSEO_Crawlerlog_Admin', 'register_menu' ) );
			add_action( 'admin_enqueue_scripts', array( 'TheSEO_Crawlerlog_Admin', 'enqueue_assets' ) );
			add_action( 'admin_post_theseo_crawlerlog_save', array( 'TheSEO_Crawlerlog_Admin', 'handle_save' ) );
			add_action( 'admin_post_theseo_crawlerlog_export', array( 'TheSEO_Crawlerlog_Admin', 'handle_export' ) );

			add_filter(
				'plugin_action_links_' . plugin_basename( THESEO_CRAWLERLOG_FILE ),
				array( 'TheSEO_Crawlerlog_Admin', 'action_links' )
			);
		}
	}

	/**
	 * Loads the bundled translations. On init, because translating earlier
	 * makes WordPress 6.7 and newer complain, and rightly so.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain(
			'theseo-ai-crawlerlog',
			false,
			dirname( plugin_basename( THESEO_CRAWLERLOG_FILE ) ) . '/languages'
		);
	}
}
