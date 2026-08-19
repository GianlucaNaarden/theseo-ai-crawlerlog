<?php
/**
 * Plugin Name:       AI Crawler Log and Content Signals by TheSEO
 * Plugin URI:        https://theseo.nl/tools-en-plugins/ai-crawler-log/
 * Description:       Logs which AI crawlers fetch your pages and lets you state, in robots.txt, what they may do with the content. Self hosted, no outgoing request, no IP address stored.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Tested up to:      7.0
 * Requires PHP:      7.4
 * Author:            TheSEO
 * Author URI:        https://theseo.nl
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       theseo-ai-crawlerlog
 * Domain Path:       /languages
 *
 * @package TheSEO_Crawlerlog
 */

defined( 'ABSPATH' ) || exit;

define( 'THESEO_CRAWLERLOG_VERSION', '1.0.0' );
define( 'THESEO_CRAWLERLOG_DB_VERSION', '1' );
define( 'THESEO_CRAWLERLOG_FILE', __FILE__ );
define( 'THESEO_CRAWLERLOG_DIR', plugin_dir_path( __FILE__ ) );
define( 'THESEO_CRAWLERLOG_URL', plugin_dir_url( __FILE__ ) );

/**
 * The Requires PHP header already stops activation on an older stack. This
 * guard covers the case where a server is downgraded while the plugin is
 * active, so the site shows a notice instead of a fatal error.
 */
if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {

	/**
	 * One admin notice instead of a white screen.
	 *
	 * @return void
	 */
	function theseo_crawlerlog_php_version_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html(
			sprintf(
				/* translators: %s: the PHP version running on this server. */
				__( 'AI Crawler Log needs PHP 7.4 or newer. This server runs PHP %s, so the plugin stays inactive.', 'theseo-ai-crawlerlog' ),
				PHP_VERSION
			)
		);
		echo '</p></div>';
	}

	add_action( 'admin_notices', 'theseo_crawlerlog_php_version_notice' );

	return;
}

require_once THESEO_CRAWLERLOG_DIR . 'includes/class-theseo-crawlerlog-agents.php';
require_once THESEO_CRAWLERLOG_DIR . 'includes/class-theseo-crawlerlog-install.php';
require_once THESEO_CRAWLERLOG_DIR . 'includes/class-theseo-crawlerlog-settings.php';
require_once THESEO_CRAWLERLOG_DIR . 'includes/class-theseo-crawlerlog-repository.php';
require_once THESEO_CRAWLERLOG_DIR . 'includes/class-theseo-crawlerlog-logger.php';
require_once THESEO_CRAWLERLOG_DIR . 'includes/class-theseo-crawlerlog-signals.php';
require_once THESEO_CRAWLERLOG_DIR . 'includes/class-theseo-crawlerlog-admin.php';
require_once THESEO_CRAWLERLOG_DIR . 'includes/class-theseo-crawlerlog-plugin.php';

register_activation_hook( __FILE__, array( 'TheSEO_Crawlerlog_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'TheSEO_Crawlerlog_Install', 'deactivate' ) );

TheSEO_Crawlerlog_Plugin::boot();
