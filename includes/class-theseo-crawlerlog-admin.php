<?php
/**
 * Menu, the three screens, saving and the CSV export.
 *
 * @package TheSEO_Crawlerlog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Everything a logged in administrator sees or triggers.
 *
 * Every screen and every handler in this class checks the capability first
 * and, when it writes or exports, a nonce as well.
 */
class TheSEO_Crawlerlog_Admin {

	/**
	 * Capability required for every screen and every handler here.
	 */
	const CAPABILITY = 'manage_options';

	/**
	 * Menu slugs.
	 */
	const LOG_SLUG      = 'theseo-crawlerlog';
	const SIGNALS_SLUG  = 'theseo-crawlerlog-signals';
	const SETTINGS_SLUG = 'theseo-crawlerlog-settings';

	/**
	 * Nonce action used by every form in this class.
	 */
	const NONCE_ACTION = 'theseo_crawlerlog_admin';

	/**
	 * Registers the menu entries.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'AI Crawlers', 'theseo-ai-crawlerlog' ),
			__( 'AI Crawlers', 'theseo-ai-crawlerlog' ),
			self::CAPABILITY,
			self::LOG_SLUG,
			array( __CLASS__, 'render_log' ),
			'dashicons-search',
			58
		);

		add_submenu_page(
			self::LOG_SLUG,
			__( 'Log', 'theseo-ai-crawlerlog' ),
			__( 'Log', 'theseo-ai-crawlerlog' ),
			self::CAPABILITY,
			self::LOG_SLUG,
			array( __CLASS__, 'render_log' )
		);

		add_submenu_page(
			self::LOG_SLUG,
			__( 'Content signals', 'theseo-ai-crawlerlog' ),
			__( 'Content signals', 'theseo-ai-crawlerlog' ),
			self::CAPABILITY,
			self::SIGNALS_SLUG,
			array( __CLASS__, 'render_signals' )
		);

		add_submenu_page(
			self::LOG_SLUG,
			__( 'Settings', 'theseo-ai-crawlerlog' ),
			__( 'Settings', 'theseo-ai-crawlerlog' ),
			self::CAPABILITY,
			self::SETTINGS_SLUG,
			array( __CLASS__, 'render_settings' )
		);
	}

	/**
	 * Adds a settings link on the plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'admin.php?page=' . self::SETTINGS_SLUG );

		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'theseo-ai-crawlerlog' ) . '</a>'
		);

		return $links;
	}

	/**
	 * Loads the style sheet and the script on this plugin's screens only.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'theseo-crawlerlog' ) ) {
			return;
		}

		wp_enqueue_style(
			'theseo-crawlerlog-admin',
			THESEO_CRAWLERLOG_URL . 'assets/css/admin.css',
			array(),
			THESEO_CRAWLERLOG_VERSION
		);

		wp_enqueue_script(
			'theseo-crawlerlog-admin',
			THESEO_CRAWLERLOG_URL . 'assets/js/admin.js',
			array(),
			THESEO_CRAWLERLOG_VERSION,
			true
		);

		wp_localize_script(
			'theseo-crawlerlog-admin',
			'TheSEOCrawlerlog',
			array(
				'header' => "# Content signals, added by the AI Crawler Log plugin.\n"
					. "# A content signal states how this site prefers its content to be used\n"
					. "# after it has been fetched. It is a statement of preference, not a\n"
					. '# technical block. Full text of the policy: ' . TheSEO_Crawlerlog_Signals::POLICY_URL . "\n",
				'empty'  => __( 'Nothing is added to robots.txt while every group is set to no statement.', 'theseo-ai-crawlerlog' ),
				'confirmDelete' => __( 'This deletes the whole log. There is no undo. Continue?', 'theseo-ai-crawlerlog' ),
			)
		);
	}

	/**
	 * The date range asked for in the url, validated against the allow list.
	 *
	 * @return string
	 */
	private static function requested_range() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading a filter from the url, no state changes.
		$raw = isset( $_GET['range'] ) ? sanitize_text_field( wp_unslash( $_GET['range'] ) ) : '';

		return TheSEO_Crawlerlog_Settings::normalise_range( $raw );
	}

	/**
	 * Prints the range switcher.
	 *
	 * @param string $page  Page slug.
	 * @param string $range Active range.
	 * @return void
	 */
	private static function range_links( $page, $range ) {
		$labels = array(
			'7'   => __( 'Last 7 days', 'theseo-ai-crawlerlog' ),
			'30'  => __( 'Last 30 days', 'theseo-ai-crawlerlog' ),
			'90'  => __( 'Last 90 days', 'theseo-ai-crawlerlog' ),
			'all' => __( 'Everything', 'theseo-ai-crawlerlog' ),
		);

		echo '<p class="theseo-cl-ranges">';

		foreach ( $labels as $value => $label ) {
			$url   = add_query_arg(
				array(
					'page'  => $page,
					'range' => $value,
				),
				admin_url( 'admin.php' )
			);
			$class = ( (string) $value === (string) $range ) ? 'button button-primary' : 'button';

			printf(
				'<a class="%1$s" href="%2$s">%3$s</a> ',
				esc_attr( $class ),
				esc_url( $url ),
				esc_html( $label )
			);
		}

		echo '</p>';
	}

	/**
	 * Prints the message that a redirect after saving asked for.
	 *
	 * @return void
	 */
	private static function render_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading a message key from the url, no state changes.
		$key = isset( $_GET['theseo_crawlerlog_notice'] ) ? sanitize_key( wp_unslash( $_GET['theseo_crawlerlog_notice'] ) ) : '';

		$messages = array(
			'saved'   => __( 'Saved.', 'theseo-ai-crawlerlog' ),
			'deleted' => __( 'The log has been emptied.', 'theseo-ai-crawlerlog' ),
		);

		if ( ! isset( $messages[ $key ] ) ) {
			return;
		}

		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html( $messages[ $key ] )
		);
	}

	/**
	 * Formats a stored datetime in the site format, or a dash.
	 *
	 * @param string $value MySQL datetime.
	 * @return string
	 */
	private static function format_date( $value ) {
		if ( empty( $value ) ) {
			return '-';
		}

		$timestamp = strtotime( $value );

		if ( ! $timestamp ) {
			return '-';
		}

		return date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}

	/**
	 * Screen one: the log.
	 *
	 * @return void
	 */
	public static function render_log() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'theseo-ai-crawlerlog' ) );
		}

		$range    = self::requested_range();
		$days     = TheSEO_Crawlerlog_Settings::range_to_days( $range );
		$settings = TheSEO_Crawlerlog_Settings::all();
		$totals   = TheSEO_Crawlerlog_Repository::totals( $days );
		$crawlers = TheSEO_Crawlerlog_Repository::grouped( 'crawler', $days, 100 );
		$pages    = TheSEO_Crawlerlog_Repository::grouped( 'page_url', $days, 100 );
		$per_day  = TheSEO_Crawlerlog_Repository::per_day( $days );
		?>
		<div class="wrap theseo-cl">
			<h1><?php esc_html_e( 'AI crawler log', 'theseo-ai-crawlerlog' ); ?></h1>
			<?php self::render_notice(); ?>

			<?php if ( empty( $settings['logging_enabled'] ) ) : ?>
				<div class="notice notice-warning"><p>
					<?php esc_html_e( 'Logging is switched off, so nothing new is being recorded.', 'theseo-ai-crawlerlog' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ) ); ?>"><?php esc_html_e( 'Open the settings', 'theseo-ai-crawlerlog' ); ?></a>
				</p></div>
			<?php endif; ?>

			<?php if ( ! TheSEO_Crawlerlog_Install::table_exists() ) : ?>
				<div class="notice notice-error"><p>
					<?php esc_html_e( 'The log table is missing. Deactivate and activate the plugin once to create it.', 'theseo-ai-crawlerlog' ); ?>
				</p></div>
			<?php endif; ?>

			<?php self::range_links( self::LOG_SLUG, $range ); ?>

			<div class="theseo-cl-cards">
				<div class="theseo-cl-card">
					<span class="theseo-cl-card-value"><?php echo esc_html( number_format_i18n( $totals['visits'] ) ); ?></span>
					<span class="theseo-cl-card-label"><?php esc_html_e( 'Fetches by AI crawlers', 'theseo-ai-crawlerlog' ); ?></span>
				</div>
				<div class="theseo-cl-card">
					<span class="theseo-cl-card-value"><?php echo esc_html( number_format_i18n( $totals['crawlers'] ) ); ?></span>
					<span class="theseo-cl-card-label"><?php esc_html_e( 'Different crawlers', 'theseo-ai-crawlerlog' ); ?></span>
				</div>
				<div class="theseo-cl-card">
					<span class="theseo-cl-card-value"><?php echo esc_html( number_format_i18n( $totals['pages'] ) ); ?></span>
					<span class="theseo-cl-card-label"><?php esc_html_e( 'Different pages', 'theseo-ai-crawlerlog' ); ?></span>
				</div>
				<div class="theseo-cl-card">
					<span class="theseo-cl-card-value theseo-cl-card-value-small"><?php echo esc_html( self::format_date( $totals['last_at'] ) ); ?></span>
					<span class="theseo-cl-card-label"><?php esc_html_e( 'Last fetch', 'theseo-ai-crawlerlog' ); ?></span>
				</div>
			</div>

			<?php if ( ! empty( $per_day ) ) : ?>
				<?php
				$peak = 1;

				foreach ( $per_day as $day ) {
					$peak = max( $peak, (int) $day['visits'] );
				}
				?>
				<h2><?php esc_html_e( 'Fetches per day', 'theseo-ai-crawlerlog' ); ?></h2>
				<div class="theseo-cl-chart">
					<?php foreach ( $per_day as $day ) : ?>
						<?php
						$visits = (int) $day['visits'];
						$height = max( 2, (int) round( ( $visits / $peak ) * 100 ) );
						$title  = sprintf(
							/* translators: 1: date, 2: number of fetches. */
							__( '%1$s: %2$s fetches', 'theseo-ai-crawlerlog' ),
							(string) $day['day'],
							number_format_i18n( $visits )
						);
						?>
						<span class="theseo-cl-bar" title="<?php echo esc_attr( $title ); ?>">
							<span class="theseo-cl-bar-fill" style="height:<?php echo esc_attr( (string) $height ); ?>%"></span>
						</span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( 0 === $totals['visits'] ) : ?>
				<div class="notice notice-info inline"><p>
					<?php esc_html_e( 'No fetch by a known AI crawler has been recorded in this period. That can simply mean none came by. It can also mean the requests never reach PHP, which happens when a full page cache or a reverse proxy answers them. The settings screen has the list of user agents you can exclude from your cache.', 'theseo-ai-crawlerlog' ); ?>
				</p></div>
			<?php endif; ?>

			<div class="theseo-cl-columns">
				<div class="theseo-cl-column">
					<h2><?php esc_html_e( 'Per crawler', 'theseo-ai-crawlerlog' ); ?></h2>
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Crawler', 'theseo-ai-crawlerlog' ); ?></th>
								<th><?php esc_html_e( 'Fetches', 'theseo-ai-crawlerlog' ); ?></th>
								<th><?php esc_html_e( 'Pages', 'theseo-ai-crawlerlog' ); ?></th>
								<th><?php esc_html_e( 'Last seen', 'theseo-ai-crawlerlog' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php if ( empty( $crawlers ) ) : ?>
							<tr><td colspan="4"><?php esc_html_e( 'Nothing yet.', 'theseo-ai-crawlerlog' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $crawlers as $row ) : ?>
								<tr>
									<td><code><?php echo esc_html( $row['label'] ); ?></code></td>
									<td><?php echo esc_html( number_format_i18n( (int) $row['visits'] ) ); ?></td>
									<td><?php echo esc_html( number_format_i18n( (int) $row['variety'] ) ); ?></td>
									<td><?php echo esc_html( self::format_date( $row['last_at'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
						</tbody>
					</table>
				</div>

				<div class="theseo-cl-column">
					<h2><?php esc_html_e( 'Per page', 'theseo-ai-crawlerlog' ); ?></h2>
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Page', 'theseo-ai-crawlerlog' ); ?></th>
								<th><?php esc_html_e( 'Fetches', 'theseo-ai-crawlerlog' ); ?></th>
								<th><?php esc_html_e( 'Crawlers', 'theseo-ai-crawlerlog' ); ?></th>
								<th><?php esc_html_e( 'Last seen', 'theseo-ai-crawlerlog' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php if ( empty( $pages ) ) : ?>
							<tr><td colspan="4"><?php esc_html_e( 'Nothing yet.', 'theseo-ai-crawlerlog' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $pages as $row ) : ?>
								<tr>
									<td class="theseo-cl-url">
										<a href="<?php echo esc_url( $row['label'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $row['label'] ); ?></a>
									</td>
									<td><?php echo esc_html( number_format_i18n( (int) $row['visits'] ) ); ?></td>
									<td><?php echo esc_html( number_format_i18n( (int) $row['variety'] ) ); ?></td>
									<td><?php echo esc_html( self::format_date( $row['last_at'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>

			<h2><?php esc_html_e( 'Export', 'theseo-ai-crawlerlog' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( self::NONCE_ACTION ); ?>
				<input type="hidden" name="action" value="theseo_crawlerlog_export">
				<input type="hidden" name="range" value="<?php echo esc_attr( $range ); ?>">
				<p>
					<button type="submit" class="button"><?php esc_html_e( 'Download this period as CSV', 'theseo-ai-crawlerlog' ); ?></button>
					<span class="description"><?php esc_html_e( 'One line per fetch, newest first, at most 20000 lines.', 'theseo-ai-crawlerlog' ); ?></span>
				</p>
			</form>

			<h2><?php esc_html_e( 'What this screen does not say', 'theseo-ai-crawlerlog' ); ?></h2>
			<p class="description theseo-cl-honest">
				<?php esc_html_e( 'This is a log of fetches, nothing more. It does not say whether your site is quoted in ChatGPT, Perplexity or any other assistant, because that cannot be measured from your own server. A crawler is recognised by the user agent it sends, and a user agent can be claimed by anyone, so treat unusual peaks as a claim rather than as proof. Requests that never reach PHP, for example because a full page cache or a CDN answers them, are not in this log.', 'theseo-ai-crawlerlog' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Screen two: the content signals.
	 *
	 * @return void
	 */
	public static function render_signals() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'theseo-ai-crawlerlog' ) );
		}

		$settings = TheSEO_Crawlerlog_Settings::all();
		$preview  = TheSEO_Crawlerlog_Signals::block();
		$groups   = array_merge(
			array(
				array(
					'token'   => '*',
					'label'   => __( 'Every crawler', 'theseo-ai-crawlerlog' ),
					'vendor'  => '',
					'purpose' => '',
				),
			),
			TheSEO_Crawlerlog_Agents::catalogue()
		);
		?>
		<div class="wrap theseo-cl">
			<h1><?php esc_html_e( 'Content signals', 'theseo-ai-crawlerlog' ); ?></h1>
			<?php self::render_notice(); ?>

			<p class="description theseo-cl-intro">
				<?php esc_html_e( 'A content signal states what you prefer a crawler to do with your content after it has fetched it. It is a statement of preference and not a technical block, so it depends on the other party honouring it. The wording follows the Content Signals Policy, and the standardisation of these signals is still being worked out in the AIPREF working group of the IETF.', 'theseo-ai-crawlerlog' ); ?>
				<a href="<?php echo esc_url( TheSEO_Crawlerlog_Signals::POLICY_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Read the policy text', 'theseo-ai-crawlerlog' ); ?></a>
			</p>

			<?php if ( TheSEO_Crawlerlog_Signals::physical_file_exists() ) : ?>
				<div class="notice notice-error"><p>
					<?php esc_html_e( 'There is a real robots.txt file in the root of this site. WordPress serves that file as it is and never adds anything to it, so the block below will not be published. Copy it into that file by hand, or remove the file and let WordPress generate robots.txt.', 'theseo-ai-crawlerlog' ); ?>
				</p></div>
			<?php endif; ?>

			<?php if ( TheSEO_Crawlerlog_Signals::site_is_private() ) : ?>
				<div class="notice notice-warning"><p>
					<?php esc_html_e( 'This site is set to discourage search engines, so WordPress writes Disallow: / for every crawler. The signals below are still added, but they sit behind a closed door.', 'theseo-ai-crawlerlog' ); ?>
				</p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="theseo-cl-signals-form">
				<?php wp_nonce_field( self::NONCE_ACTION ); ?>
				<input type="hidden" name="action" value="theseo_crawlerlog_save">
				<input type="hidden" name="screen" value="signals">

				<p>
					<label>
						<input type="checkbox" name="theseo_crawlerlog[robots_enabled]" value="1" <?php checked( (int) $settings['robots_enabled'], 1 ); ?>>
						<?php esc_html_e( 'Add the block below to the robots.txt that WordPress generates.', 'theseo-ai-crawlerlog' ); ?>
					</label>
				</p>

				<table class="widefat striped theseo-cl-matrix">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Group', 'theseo-ai-crawlerlog' ); ?></th>
							<th><?php esc_html_e( 'search', 'theseo-ai-crawlerlog' ); ?></th>
							<th><?php esc_html_e( 'ai-input', 'theseo-ai-crawlerlog' ); ?></th>
							<th><?php esc_html_e( 'ai-train', 'theseo-ai-crawlerlog' ); ?></th>
							<th><?php esc_html_e( 'Also disallow', 'theseo-ai-crawlerlog' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $groups as $group ) : ?>
						<?php $row = TheSEO_Crawlerlog_Settings::signals_for( $group['token'] ); ?>
						<tr>
							<td>
								<code><?php echo esc_html( $group['token'] ); ?></code>
								<?php if ( ! empty( $group['vendor'] ) ) : ?>
									<span class="description"><?php echo esc_html( $group['vendor'] ); ?></span>
								<?php elseif ( '*' === $group['token'] ) : ?>
									<span class="description"><?php esc_html_e( 'Applies to every crawler that has no group of its own.', 'theseo-ai-crawlerlog' ); ?></span>
								<?php endif; ?>
							</td>
							<?php foreach ( TheSEO_Crawlerlog_Settings::signal_keys() as $key ) : ?>
								<td>
									<select name="theseo_crawlerlog[signals][<?php echo esc_attr( $group['token'] ); ?>][<?php echo esc_attr( $key ); ?>]">
										<option value="" <?php selected( $row[ $key ], '' ); ?>><?php esc_html_e( 'no statement', 'theseo-ai-crawlerlog' ); ?></option>
										<option value="yes" <?php selected( $row[ $key ], 'yes' ); ?>><?php esc_html_e( 'yes', 'theseo-ai-crawlerlog' ); ?></option>
										<option value="no" <?php selected( $row[ $key ], 'no' ); ?>><?php esc_html_e( 'no', 'theseo-ai-crawlerlog' ); ?></option>
									</select>
								</td>
							<?php endforeach; ?>
							<td>
								<label>
									<input type="checkbox" name="theseo_crawlerlog[signals][<?php echo esc_attr( $group['token'] ); ?>][disallow]" value="1" <?php checked( (int) $row['disallow'], 1 ); ?>>
									<?php esc_html_e( 'Disallow: /', 'theseo-ai-crawlerlog' ); ?>
								</label>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<p class="description">
					<?php esc_html_e( 'A signal that is left at no statement is left out of robots.txt entirely, which is how the policy expresses that you neither grant nor restrict that use. The disallow column is a real crawl block and it is a different thing from a signal, so it is off everywhere until you switch it on.', 'theseo-ai-crawlerlog' ); ?>
				</p>

				<h2><?php esc_html_e( 'This is what gets added', 'theseo-ai-crawlerlog' ); ?></h2>
				<p class="description"><?php esc_html_e( 'The preview follows the choices above while you make them. What is shown here is exactly what is appended to robots.txt after you save.', 'theseo-ai-crawlerlog' ); ?></p>
				<pre class="theseo-cl-preview" id="theseo-cl-preview"><?php echo esc_html( '' === $preview ? __( 'Nothing is added to robots.txt while every group is set to no statement.', 'theseo-ai-crawlerlog' ) : $preview ); ?></pre>

				<p>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save signals', 'theseo-ai-crawlerlog' ); ?></button>
					<a class="button" href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open robots.txt', 'theseo-ai-crawlerlog' ); ?></a>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Screen three: the settings.
	 *
	 * @return void
	 */
	public static function render_settings() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'theseo-ai-crawlerlog' ) );
		}

		$settings = TheSEO_Crawlerlog_Settings::all();
		$rows     = TheSEO_Crawlerlog_Repository::count_rows();
		$oldest   = TheSEO_Crawlerlog_Repository::oldest_row_date();
		$disabled = array_map( 'strtolower', (array) $settings['disabled_tokens'] );
		$tokens   = array();

		foreach ( TheSEO_Crawlerlog_Agents::detectable() as $entry ) {
			$tokens[] = $entry['token'];
		}

		sort( $tokens );
		?>
		<div class="wrap theseo-cl">
			<h1><?php esc_html_e( 'AI Crawler Log settings', 'theseo-ai-crawlerlog' ); ?></h1>
			<?php self::render_notice(); ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( self::NONCE_ACTION ); ?>
				<input type="hidden" name="action" value="theseo_crawlerlog_save">
				<input type="hidden" name="screen" value="settings">

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Logging', 'theseo-ai-crawlerlog' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="theseo_crawlerlog[logging_enabled]" value="1" <?php checked( (int) $settings['logging_enabled'], 1 ); ?>>
								<?php esc_html_e( 'Record a line when a known AI crawler fetches a page.', 'theseo-ai-crawlerlog' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Logged in users', 'theseo-ai-crawlerlog' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="theseo_crawlerlog[skip_logged_in]" value="1" <?php checked( (int) $settings['skip_logged_in'], 1 ); ?>>
								<?php esc_html_e( 'Never log a request from somebody who is logged in.', 'theseo-ai-crawlerlog' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'A real crawler is never logged in. This only keeps your own tests out of the log when you set a crawler user agent in your browser.', 'theseo-ai-crawlerlog' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Keep the log for', 'theseo-ai-crawlerlog' ); ?></th>
						<td>
							<?php
							$retention_labels = array(
								30  => __( '30 days', 'theseo-ai-crawlerlog' ),
								90  => __( '90 days', 'theseo-ai-crawlerlog' ),
								365 => __( '365 days', 'theseo-ai-crawlerlog' ),
								0   => __( 'Keep everything', 'theseo-ai-crawlerlog' ),
							);
							?>
							<select name="theseo_crawlerlog[retention_days]">
								<?php foreach ( $retention_labels as $value => $label ) : ?>
									<option value="<?php echo esc_attr( (string) $value ); ?>" <?php selected( (int) $settings['retention_days'], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'A daily job deletes lines that are older than this. Keeping everything is possible, but then the table grows without a limit.', 'theseo-ai-crawlerlog' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Default period', 'theseo-ai-crawlerlog' ); ?></th>
						<td>
							<?php
							$range_labels = array(
								'7'   => __( 'Last 7 days', 'theseo-ai-crawlerlog' ),
								'30'  => __( 'Last 30 days', 'theseo-ai-crawlerlog' ),
								'90'  => __( 'Last 90 days', 'theseo-ai-crawlerlog' ),
								'all' => __( 'Everything', 'theseo-ai-crawlerlog' ),
							);
							?>
							<select name="theseo_crawlerlog[default_range]">
								<?php foreach ( $range_labels as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( (string) $settings['default_range'], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Crawlers to watch', 'theseo-ai-crawlerlog' ); ?></th>
						<td>
							<fieldset class="theseo-cl-agents">
								<?php foreach ( TheSEO_Crawlerlog_Agents::catalogue() as $entry ) : ?>
									<label>
										<input type="checkbox" name="theseo_crawlerlog[enabled_tokens][]" value="<?php echo esc_attr( $entry['token'] ); ?>" <?php checked( ! in_array( strtolower( $entry['token'] ), $disabled, true ) ); ?>>
										<code><?php echo esc_html( $entry['token'] ); ?></code>
										<span class="description">
											<?php echo esc_html( $entry['vendor'] ); ?>,
											<?php echo esc_html( TheSEO_Crawlerlog_Agents::purpose_label( $entry['purpose'] ) ); ?>
											<?php if ( empty( $entry['detect'] ) ) : ?>
												<em><?php esc_html_e( 'robots.txt only, never appears in a request', 'theseo-ai-crawlerlog' ); ?></em>
											<?php endif; ?>
										</span>
									</label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description">
								<?php esc_html_e( 'Two of these exist only as a robots.txt group. Google-Extended and Applebot-Extended are never sent in a request, so they can be given a signal but can never turn up in the log.', 'theseo-ai-crawlerlog' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Your own tokens', 'theseo-ai-crawlerlog' ); ?></th>
						<td>
							<textarea name="theseo_crawlerlog[custom_tokens]" rows="4" cols="50" class="large-text code"><?php echo esc_textarea( implode( "\n", TheSEO_Crawlerlog_Agents::custom_tokens() ) ); ?></textarea>
							<p class="description"><?php esc_html_e( 'One per line. Letters, digits, a dot, an underscore, a hyphen and a space are allowed, at most 25 lines. Each line is looked for in the user agent header.', 'theseo-ai-crawlerlog' ); ?></p>
						</td>
					</tr>
				</table>

				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'theseo-ai-crawlerlog' ); ?></button></p>
			</form>

			<h2><?php esc_html_e( 'What is stored', 'theseo-ai-crawlerlog' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: 1: number of rows, 2: table name. */
					esc_html__( 'The log holds %1$s lines in the table %2$s of this WordPress installation.', 'theseo-ai-crawlerlog' ),
					esc_html( number_format_i18n( $rows ) ),
					'<code>' . esc_html( TheSEO_Crawlerlog_Install::table_name() ) . '</code>'
				);
				?>
				<?php if ( '' !== $oldest ) : ?>
					<?php
					printf(
						/* translators: %s: date of the oldest line. */
						esc_html__( 'The oldest line is from %s.', 'theseo-ai-crawlerlog' ),
						esc_html( self::format_date( $oldest ) )
					);
					?>
				<?php endif; ?>
			</p>
			<p>
				<?php esc_html_e( 'Per fetch one line: the name of the crawler from the list above, the address of the page without the query string, the HTTP status your server returned, and the moment. No IP address, no user agent string, no cookie, nothing in browser storage, and no outgoing request to anybody. The address of a visitor is used once, to count requests per minute, and only as a keyed hash in a value that expires within a minute.', 'theseo-ai-crawlerlog' ); ?>
			</p>

			<h2><?php esc_html_e( 'If your site has a full page cache', 'theseo-ai-crawlerlog' ); ?></h2>
			<p>
				<?php esc_html_e( 'A request that is answered from a cache without running PHP cannot be logged by any plugin, this one included. Most caching plugins can be told not to serve a cached page to a given user agent. These are the user agents this plugin watches, ready to paste into that exclusion list.', 'theseo-ai-crawlerlog' ); ?>
			</p>
			<textarea readonly rows="5" class="large-text code" id="theseo-cl-agentlist"><?php echo esc_textarea( implode( "\n", $tokens ) ); ?></textarea>

			<h2><?php esc_html_e( 'Delete the log', 'theseo-ai-crawlerlog' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( self::NONCE_ACTION ); ?>
				<input type="hidden" name="action" value="theseo_crawlerlog_save">
				<input type="hidden" name="screen" value="delete">
				<p>
					<button type="submit" class="button button-link-delete" id="theseo-cl-delete"><?php esc_html_e( 'Delete every logged line', 'theseo-ai-crawlerlog' ); ?></button>
					<span class="description"><?php esc_html_e( 'The settings stay. Deleting the plugin removes the table and the settings as well.', 'theseo-ai-crawlerlog' ); ?></span>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Handles every form in this class.
	 *
	 * @return void
	 */
	public static function handle_save() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'theseo-ai-crawlerlog' ) );
		}

		check_admin_referer( self::NONCE_ACTION );

		$screen = isset( $_POST['screen'] ) ? sanitize_key( wp_unslash( $_POST['screen'] ) ) : '';
		$raw    = isset( $_POST['theseo_crawlerlog'] ) && is_array( $_POST['theseo_crawlerlog'] )
			? wp_unslash( $_POST['theseo_crawlerlog'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitised -- every value is validated in TheSEO_Crawlerlog_Settings.
			: array();

		if ( 'signals' === $screen ) {
			TheSEO_Crawlerlog_Settings::update(
				array(
					'robots_enabled' => empty( $raw['robots_enabled'] ) ? 0 : 1,
					'signals'        => isset( $raw['signals'] ) ? $raw['signals'] : array(),
				)
			);

			self::redirect( self::SIGNALS_SLUG, 'saved' );
		}

		if ( 'settings' === $screen ) {
			$enabled  = isset( $raw['enabled_tokens'] ) && is_array( $raw['enabled_tokens'] ) ? $raw['enabled_tokens'] : array();
			$enabled  = array_map( 'strtolower', array_map( 'strval', $enabled ) );
			$disabled = array();

			foreach ( TheSEO_Crawlerlog_Agents::catalogue() as $entry ) {
				if ( ! in_array( strtolower( $entry['token'] ), $enabled, true ) ) {
					$disabled[] = $entry['token'];
				}
			}

			TheSEO_Crawlerlog_Settings::update(
				array(
					'logging_enabled' => empty( $raw['logging_enabled'] ) ? 0 : 1,
					'skip_logged_in'  => empty( $raw['skip_logged_in'] ) ? 0 : 1,
					'retention_days'  => isset( $raw['retention_days'] ) ? $raw['retention_days'] : 90,
					'default_range'   => isset( $raw['default_range'] ) ? $raw['default_range'] : '30',
					'disabled_tokens' => $disabled,
					'custom_tokens'   => isset( $raw['custom_tokens'] ) ? $raw['custom_tokens'] : array(),
				)
			);

			self::redirect( self::SETTINGS_SLUG, 'saved' );
		}

		if ( 'delete' === $screen ) {
			TheSEO_Crawlerlog_Repository::delete_all();

			self::redirect( self::SETTINGS_SLUG, 'deleted' );
		}

		self::redirect( self::SETTINGS_SLUG, 'saved' );
	}

	/**
	 * Sends the browser back to a screen with a short message.
	 *
	 * @param string $page    Page slug.
	 * @param string $message Message key.
	 * @return void
	 */
	private static function redirect( $page, $message ) {
		$url = add_query_arg(
			array(
				'page'                     => $page,
				'theseo_crawlerlog_notice' => $message,
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Streams the log of the chosen period as a CSV file.
	 *
	 * @return void
	 */
	public static function handle_export() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'theseo-ai-crawlerlog' ) );
		}

		check_admin_referer( self::NONCE_ACTION );

		$range = isset( $_POST['range'] ) ? sanitize_text_field( wp_unslash( $_POST['range'] ) ) : '';
		$range = TheSEO_Crawlerlog_Settings::normalise_range( $range );
		$days  = TheSEO_Crawlerlog_Settings::range_to_days( $range );
		$rows  = TheSEO_Crawlerlog_Repository::recent( $days, 20000 );
		$name  = 'ai-crawler-log-' . gmdate( 'Y-m-d' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $name );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- writing to the output stream, not to a file.
		$handle = fopen( 'php://output', 'w' );

		if ( false === $handle ) {
			wp_die( esc_html__( 'The export could not be started.', 'theseo-ai-crawlerlog' ) );
		}

		fputcsv( $handle, array( 'crawler', 'page_url', 'status_code', 'logged_at' ) );

		foreach ( $rows as $row ) {
			fputcsv(
				$handle,
				array(
					self::csv_safe( $row['crawler'] ),
					self::csv_safe( $row['page_url'] ),
					(int) $row['status_code'],
					self::csv_safe( $row['created_at'] ),
				)
			);
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- see above.
		fclose( $handle );
		exit;
	}

	/**
	 * Stops a spreadsheet from reading a cell as a formula.
	 *
	 * @param string $value Cell value.
	 * @return string
	 */
	private static function csv_safe( $value ) {
		$value = (string) $value;

		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@' ), true ) ) {
			return "'" . $value;
		}

		return $value;
	}
}
