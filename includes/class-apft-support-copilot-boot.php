<?php
/**
 * AP Family Trees wiring for the vendored BWD Support Copilot widget.
 *
 * ALL Family Trees-specific configuration for the copilot lives here: the module
 * in includes/support-copilot/ is host-agnostic and is vendored VERBATIM from its
 * canonical home (01-Plugin-Repos/70-Shared-Modules/bwd-support-copilot, GitHub
 * blackandwhitedigital/bwd-support-copilot) - never edit the vendored copy in
 * place, and never add Family Trees knowledge to it.
 *
 * This file ships in BOTH builds. It carries no Freemius premium annotation, and
 * the bootstrap requires it at file scope rather than from inside a licence-gated
 * block: Freemius physically removes the files it is told are paid-edition-only,
 * and a removed require would fatal every free install. The assistant authorises
 * with the support hub via the site's Freemius install id or an admin-entered
 * token, so no credential ships in the zip and the hub tiers usage server-side.
 *
 * Answers come from the site's own AI wherever one is connected in WordPress
 * (the core AI Client, Settings > Connectors) - the AncestorPress standard of
 * 1 Oct 2026. Family Trees needs no AI code of its own for that; the support
 * service answers only where no AI provider is connected.
 *
 * The Support screen is registered through the admin class's submenu seam
 * (apft_admin_submenu_pages).
 *
 * @package APFT_Family_Trees
 * @since   1.3
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class APFT_Support_Copilot_Boot
 */
class APFT_Support_Copilot_Boot {

	/**
	 * Admin capability for every Support surface.
	 *
	 * Family Trees has no single CAP constant - each add_submenu_page() call
	 * passes 'manage_options' literally - so the value is centralised here for
	 * the copilot's own surfaces rather than repeated inline.
	 *
	 * @var string
	 */
	const CAP = 'manage_options';

	/**
	 * Register Family Trees' vendored module copy with the newest-wins loader and
	 * schedule the config queue.
	 *
	 * Registration only - no translated strings here. This runs early so this copy
	 * takes part in the loader's newest-wins negotiation; the config (which builds
	 * translated strings) is queued on `init` by init() below, where a text domain
	 * may safely be loaded.
	 *
	 * @return void
	 */
	public static function register() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;

		require_once APFT_PATH . 'includes/support-copilot/support-copilot.php';
		add_action( 'init', array( __CLASS__, 'init' ), 5 );
	}

	/**
	 * Queue Family Trees' widget config and attach the Support screen.
	 *
	 * Runs on `init` because the config carries translated strings, and loading a
	 * text domain before `init` is doing_it_wrong. A queue() arriving after the
	 * loader has booted is boot-ed immediately by the loader, so this is safe.
	 *
	 * @return void
	 */
	public static function init() {
		static $queued = false;
		if ( $queued ) {
			return;
		}
		$queued = true;

		\BlackWhiteDigital\SupportCopilot\Loader::queue(
			array(
				'id'                  => 'apft',
				'slug'                => 'ap-family-trees',
				'version'             => APFT_VERSION,
				// AncestorPress-branded per the estate rollout decision: the panel
				// header carries the suite name, the subtitle names the plugin.
				'display_name'        => __( 'AncestorPress Support Copilot', 'ap-family-trees' ),
				'endpoint_default'    => 'https://bwtlsupport.com/wp-json/bwsa/v1',
				'endpoint_option'     => 'apft_copilot_endpoint',
				'token_option'        => 'apft_copilot_token',
				'consent_option'      => 'apft_copilot_consent',
				'capability'          => self::CAP,
				'settings_capability' => self::CAP,
				'capability_check'    => array( __CLASS__, 'user_can' ),
				'freemius_install_id' => array( __CLASS__, 'freemius_install_id' ),
				'activation_url'      => array( __CLASS__, 'activation_url' ),
				// The AncestorPress standard: the site's own AI answers wherever one is
				// connected in WordPress (Settings > Connectors); the support service
				// answers only where none is.
				'local_ai'            => array( __CLASS__, 'local_ai' ),
				'local_ai_available'  => array( __CLASS__, 'local_ai_available' ),
				'connectors_url'      => array( __CLASS__, 'connectors_url' ),
				'is_plugin_screen'    => array( __CLASS__, 'is_apft_screen' ),
				'settings_keys'       => array(
					'apft_ft_show_thumbnail',
					'apft_ft_thumbnail_size',
					'apft_ft_living_year_cutoff',
					'apft_ft_private_default',
					'apft_show_credit',
				),
				'diagnostics'         => array( __CLASS__, 'diagnostics' ),
				'suite'               => array( __CLASS__, 'suite_manifest' ),
				'accent'              => '#C4831A',
				'strings'             => self::strings(),
			)
		);

		add_filter( 'apft_admin_submenu_pages', array( __CLASS__, 'add_submenu_page' ) );
		add_action( 'admin_post_apft_save_copilot_settings', array( __CLASS__, 'handle_save' ) );
	}

	/**
	 * The booted widget instance. Null until the loader has negotiated and booted
	 * (plugins_loaded 99 / init 0).
	 *
	 * @return \BlackWhiteDigital\SupportCopilot\Copilot|null
	 */
	public static function instance() {
		return class_exists( '\BlackWhiteDigital\SupportCopilot\Loader' )
			? \BlackWhiteDigital\SupportCopilot\Loader::instance( 'apft' )
			: null;
	}

	/**
	 * Is the given admin screen one of Family Trees'? Every screen hangs off the
	 * 'apft' menu slug, so every screen id CONTAINS "apft" - matched by substring,
	 * never by an exact screen id, which varies with the menu position and the
	 * translated menu title.
	 *
	 * @param WP_Screen $screen Current screen.
	 * @return bool
	 */
	public static function is_apft_screen( $screen ) {
		return is_object( $screen ) && false !== strpos( (string) $screen->id, 'apft' );
	}

	/**
	 * Module capability gate routed through Family Trees' access model. It stays a
	 * named host callable so the module never calls current_user_can directly and
	 * AP Access has one seam to take over.
	 *
	 * @param string $capability Capability the module is checking.
	 * @return bool
	 */
	public static function user_can( $capability ) {
		return current_user_can( $capability );
	}

	/**
	 * The site's Freemius install id for licence-based auto-authorisation. When > 0
	 * the module authorises with the support hub using the install id instead of an
	 * admin-pasted token. Returns 0 until the site is registered with Freemius, in
	 * which case the module falls back to token mode.
	 *
	 * @return int
	 */
	public static function freemius_install_id() {
		if ( ! function_exists( 'apft_fs' ) ) {
			return 0;
		}
		$fs = apft_fs();
		if ( ! is_object( $fs ) || ! method_exists( $fs, 'is_registered' ) || ! $fs->is_registered() ) {
			return 0;
		}
		$site = method_exists( $fs, 'get_site' ) ? $fs->get_site() : null;
		return ( is_object( $site ) && ! empty( $site->id ) ) ? (int) $site->id : 0;
	}

	/**
	 * Family Trees' Freemius opt-in/activation URL, linked from the unauthorised-
	 * state onboarding prompt. Empty when Freemius is unavailable, in which case
	 * the module omits the activate prompt.
	 *
	 * @return string
	 */
	public static function activation_url() {
		if ( ! function_exists( 'apft_fs' ) ) {
			return '';
		}
		$fs = apft_fs();
		if ( is_object( $fs ) && method_exists( $fs, 'get_activation_url' ) ) {
			return (string) $fs->get_activation_url();
		}
		return '';
	}

	/**
	 * Local answering on the site's own AI: one reply from the WordPress core AI
	 * Client (Settings > Connectors), at the customer's own cost. The module
	 * supplies only this plugin's documentation and the administrator's question;
	 * nothing here reads Freemius, a token, a licence or any of this plugin's
	 * data, and it uses no AI code of this plugin's own, so it is the same in
	 * every build. The AncestorPress standard (1 Oct 2026): the customer's AI
	 * answers wherever one is connected; the support service answers only where
	 * none is.
	 *
	 * @param  string $system System prompt.
	 * @param  string $user   User prompt.
	 * @param  array  $opts   max_tokens.
	 * @return string|\WP_Error
	 */
	public static function local_ai( $system, $user, array $opts = array() ) {
		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			return new \WP_Error( 'apft_copilot_unavailable', __( 'The WordPress AI Client is not available on this site.', 'ap-family-trees' ) );
		}
		$max_tokens = isset( $opts['max_tokens'] ) ? (int) $opts['max_tokens'] : 1400;
		$system     = (string) $system;
		try {
			// A combined prompt is the baseline every provider honours; a separate
			// system instruction is preferred where the client supports it. The
			// builder resolves methods via __call, so it is probed by calling inside
			// try/catch - method_exists() reports false for magic methods.
			$builder = wp_ai_client_prompt( '' === $system ? $user : $system . "\n\n" . $user )->using_max_tokens( $max_tokens );
			if ( '' !== $system ) {
				try {
					$b2 = wp_ai_client_prompt( $user )->using_max_tokens( $max_tokens )->using_system_instruction( $system );
					if ( is_object( $b2 ) ) {
						$builder = $b2;
					}
				} catch ( \Throwable $e ) {
					unset( $e );
				}
			}
			$text = $builder->generate_text();
			return is_wp_error( $text ) ? $text : (string) $text;
		} catch ( \Throwable $e ) {
			return new \WP_Error( 'apft_copilot_failed', __( 'The site AI provider could not produce a reply.', 'ap-family-trees' ) );
		}
	}

	/**
	 * Whether the WordPress core AI Client has a provider that can generate text
	 * right now. The client ships with WordPress 7.0; on older sites this is false
	 * and the support service answers.
	 *
	 * @return bool
	 */
	public static function local_ai_available() {
		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			return false;
		}
		try {
			return (bool) wp_ai_client_prompt( 'test' )->is_supported_for_text_generation();
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Where an administrator connects an AI provider: Settings > Connectors from
	 * WordPress 7.0, the general Settings screen before it.
	 *
	 * @return string
	 */
	public static function connectors_url() {
		return admin_url( function_exists( 'wp_get_connectors' ) ? 'options-connectors.php' : 'options-general.php' );
	}

	/**
	 * Read-only diagnostics extras sent with each chat message.
	 *
	 * Whitelist discipline is strict here because this plugin sits on genealogical
	 * data behind a privacy floor. ONLY counts and configuration labels are
	 * reported. NOTHING derived from a person, family, event, source or media
	 * record is sent, and neither is any tree's name or its gedcom identifier - a
	 * tree is normally named for a family, so the name itself is personal data.
	 * The per-tree counts below are summed locally; only the totals leave the site.
	 *
	 * @return array
	 */
	public static function diagnostics() {
		$out = array();

		// Scale of the install, as counts only.
		if ( class_exists( 'AncestorPress\Core\Trees_Table' ) ) {
			$out['trees'] = (int) \AncestorPress\Core\Trees_Table::count();

			$people   = 0;
			$families = 0;
			foreach ( (array) \AncestorPress\Core\Trees_Table::get_all() as $tree ) {
				$gedcom = is_object( $tree ) && isset( $tree->gedcom ) ? (string) $tree->gedcom : '';
				if ( '' === $gedcom ) {
					continue;
				}
				if ( class_exists( 'AncestorPress\Core\People_Table' ) ) {
					$people += (int) \AncestorPress\Core\People_Table::count_by_tree( $gedcom );
				}
				if ( class_exists( 'AncestorPress\Core\Families_Table' ) ) {
					$families += (int) \AncestorPress\Core\Families_Table::count_by_tree( $gedcom );
				}
			}
			$out['people']   = $people;
			$out['families'] = $families;
		}

		if ( class_exists( 'APFT_Charts_Table' ) ) {
			$out['charts'] = count( (array) APFT_Charts_Table::get_all() );
		}

		// Setup state as a yes/no, never the page title.
		$out['profile_page'] = absint( get_option( 'apft_profile_page_id', 0 ) ) > 0 ? 'yes' : 'no';

		// Configuration labels that shape what support would expect to see.
		$out['living_year_cutoff'] = absint( get_option( 'apft_ft_living_year_cutoff', 100 ) );
		$out['private_default']    = get_option( 'apft_ft_private_default', 0 ) ? 'yes' : 'no';
		$out['show_thumbnail']     = get_option( 'apft_ft_show_thumbnail', 0 ) ? 'yes' : 'no';

		if ( class_exists( 'AncestorPress\Core\Loader' ) && method_exists( 'AncestorPress\Core\Loader', 'active_version' ) ) {
			$out['ancp_core'] = (string) \AncestorPress\Core\Loader::active_version();
		}

		// Edition is not reported from here: the support hub derives it from the
		// site's licence when it authorises the request.
		return $out;
	}

	/**
	 * Suite manifest: the other active AncestorPress plugins and their versions, so
	 * support can see the whole suite a question is being asked from.
	 *
	 * @return array [ [slug, version], ... ]
	 */
	public static function suite_manifest() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$manifest = array();
		foreach ( (array) get_option( 'active_plugins', array() ) as $basename ) {
			$slug = dirname( $basename );
			if ( '.' === $slug || 'ap-family-trees' === $slug ) {
				continue;
			}
			if ( 0 !== strpos( $slug, 'ap-' ) && 0 !== strpos( $slug, 'ancp-' ) ) {
				continue;
			}
			$file = WP_PLUGIN_DIR . '/' . $basename;
			if ( ! file_exists( $file ) ) {
				continue;
			}
			$data       = get_plugin_data( $file, false, false );
			$manifest[] = array(
				'slug'    => $slug,
				'version' => (string) ( $data['Version'] ?? '' ),
			);
		}
		return $manifest;
	}

	// ---------------------------------------------------------------------------
	// Support screen (hung on the admin class's submenu seam)
	// ---------------------------------------------------------------------------

	/**
	 * Contribute the Support submenu page (apft_admin_submenu_pages).
	 *
	 * @param array $pages Submenu page definitions.
	 * @return array
	 */
	public static function add_submenu_page( $pages ) {
		if ( ! is_array( $pages ) ) {
			return $pages;
		}
		$pages[] = array(
			'page_title' => __( 'Support', 'ap-family-trees' ),
			'menu_title' => __( 'Support', 'ap-family-trees' ),
			'capability' => self::CAP,
			'menu_slug'  => 'apft-support',
			'callback'   => array( __CLASS__, 'render_page' ),
		);
		return $pages;
	}

	/**
	 * Render the Support screen: the vendored widget's settings fields wrapped in
	 * Family Trees' own page furniture, form and nonce.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$copilot = self::instance();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice flag set by our own redirect.
		$notice = isset( $_GET['apft_copilot'] ) ? sanitize_key( wp_unslash( $_GET['apft_copilot'] ) ) : '';
		?>
		<div class="wrap apft-admin">
			<?php require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php'; ?>
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Support', 'ap-family-trees' ); ?></h1>
			<hr class="wp-header-end">

			<?php if ( 'saved' === $notice ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Support settings saved.', 'ap-family-trees' ); ?></p>
				</div>
			<?php elseif ( 'error' === $notice ) : ?>
				<div class="notice notice-error is-dismissible">
					<p><?php esc_html_e( 'Support settings could not be saved. Please reload the page and try again.', 'ap-family-trees' ); ?></p>
				</div>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Support Copilot', 'ap-family-trees' ); ?></h2>
			<p><?php esc_html_e( 'The Support Copilot is the floating Help button on every Family Trees screen. It opens a popup chat that answers usage and setup questions instantly, grounded in documentation matched to your installed version. It is read-only: it can explain, but it can never change anything, and it never reads your family history data - no person, family, event, source or media record is sent, and neither is the name of any tree.', 'ap-family-trees' ); ?></p>

			<?php
			if ( ! $copilot ) {
				echo '<p>' . esc_html__( 'The Support Copilot module is not loaded.', 'ap-family-trees' ) . '</p>';
				echo '</div>';
				return;
			}

			if ( ! $copilot->is_configured() ) {
				echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The assistant has no way to answer yet. Connect an AI provider in WordPress (Settings > Connectors) and it answers on your own AI, or connect this site to the AncestorPress support service through the optional Freemius opt-in for a few free answers a month. Either way, the Help button still opens with setup guidance.', 'ap-family-trees' ) . '</p></div>';
			}
			?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php
				wp_nonce_field( 'apft_copilot_save', 'apft_copilot_nonce' );
				echo '<input type="hidden" name="action" value="apft_save_copilot_settings" />';
				$copilot->render_settings_fields();
				submit_button( __( 'Save support settings', 'ap-family-trees' ) );
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Process a Support settings save (admin_post). The host verifies its outer
	 * nonce and capability here, co-located with the input this handler reads; the
	 * module's save_settings() re-checks its own nonce and the settings capability
	 * and sanitises every field.
	 *
	 * @return void
	 */
	public static function handle_save() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to change support assistant settings.', 'ap-family-trees' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'apft_copilot_save', 'apft_copilot_nonce' );

		$copilot = self::instance();
		$result  = 'error';
		if ( $copilot ) {
			// Only the fields the settings form posts, each sanitised as it is read;
			// save_settings() also re-verifies its own nonce and the capability.
			$saved  = $copilot->save_settings( self::posted_settings() );
			$result = is_wp_error( $saved ) ? 'error' : 'saved';
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => 'apft-support',
					'apft_copilot' => $result,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * The Support settings fields from the request, each sanitised as it is read.
	 * Nothing else from the request reaches the module.
	 *
	 * @return array Field name => sanitised value.
	 */
	private static function posted_settings() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Called from handle_save() after check_admin_referer().
		$fields = array(
			'bwdsc_settings_nonce'   => isset( $_POST['bwdsc_settings_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['bwdsc_settings_nonce'] ) ) : '',
			'bwdsc_endpoint'         => isset( $_POST['bwdsc_endpoint'] ) ? esc_url_raw( wp_unslash( $_POST['bwdsc_endpoint'] ) ) : '',
			'bwdsc_token'            => isset( $_POST['bwdsc_token'] ) ? sanitize_text_field( wp_unslash( $_POST['bwdsc_token'] ) ) : '',
			'bwdsc_token_clear'      => empty( $_POST['bwdsc_token_clear'] ) ? '' : '1',
			'bwdsc_withdraw_consent' => empty( $_POST['bwdsc_withdraw_consent'] ) ? '' : '1',
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		return $fields;
	}

	/**
	 * Every widget text, translated here so the vendored module carries no text
	 * domain. Generated from the AncestorPress standard
	 * (70-Shared-Modules/bwd-support-copilot/tools/ap_standard.py) so the six
	 * AncestorPress plugins say the same thing: change it there, not here.
	 *
	 * @return array
	 */
	private static function strings() {
		return array(
			'launcher_label'                   => __( 'Help', 'ap-family-trees' ),
			'launcher_title'                   => __( 'Open the AncestorPress support assistant (answers usage and setup questions on this screen, no page change)', 'ap-family-trees' ),
			'panel_subtitle'                   => __( 'Instant answers about AP Family Trees', 'ap-family-trees' ),
			'consent_heading'                  => __( 'Before you start', 'ap-family-trees' ),
			/* translators: %host%: hostname of the support service endpoint (replaced by the widget, not by sprintf). */
			'consent_body'                     => __( 'When this site has an AI provider connected in WordPress (Settings > Connectors), the assistant tries that provider first, at your own cost: your question and chat history go to that provider, and the assistant only fetches the matching product documentation from %host%, sending your site address, the plugin and its version, the admin screen you are on and any support token or Freemius installation identifier - never your question. If that local answer fails and this site is connected to the support service, the assistant automatically falls back to the support service. When the support service answers (no AI provider is connected, or the local answer failed), it receives: your question and recent chat history; your site address and, where available, its Freemius installation identifier or support token, used to authorise the request and apply fair-use limits; the plugin version and those of the other AncestorPress plugins installed; the admin screen you are on; and a short whitelist of non-sensitive diagnostics - how many trees, people, families and charts exist, whether a profile page is set, and your thumbnail, privacy-default and living-person cutoff settings. Your family history data is never sent: no person, family, event, source or media record leaves your site, and neither does the name of any tree. Passwords and API keys are never collected, and the assistant cannot change anything on your site. Ordinary questions are not kept after they are answered; only if you choose "Send to support" is the conversation retained, with the email address you give and your WordPress first and last name, so that it can become a support ticket.', 'ap-family-trees' ),
			'consent_accept'                   => __( 'Agree and start chatting', 'ap-family-trees' ),
			'consent_accept_hint'              => __( 'Records your agreement for this whole site and enables the assistant for everyone who can use it. Only a user who can manage Family Trees settings can accept. You can withdraw consent on the Support screen.', 'ap-family-trees' ),
			'greeting'                         => __( 'Hi! Ask me anything about setting up or using AP Family Trees - importing a GEDCOM, building and embedding charts, profile pages, or privacy for living people. I answer from documentation matched to your installed version.', 'ap-family-trees' ),
			'input_placeholder'                => __( 'Type your question…', 'ap-family-trees' ),
			'send'                             => __( 'Send', 'ap-family-trees' ),
			'thinking'                         => __( 'Thinking…', 'ap-family-trees' ),
			'error_generic'                    => __( 'Sorry - the assistant could not be reached. Please try again in a moment.', 'ap-family-trees' ),
			'soft_gate'                        => __( 'Usage and setup questions are handled right here in the assistant. Support tickets are prioritised for bugs, billing and data issues.', 'ap-family-trees' ),
			'escalate_anyway'                  => __( 'Still need to raise a ticket?', 'ap-family-trees' ),
			'escalate_offer'                   => __( 'Not solved? You can send this conversation to the support team.', 'ap-family-trees' ),
			'escalate_button'                  => __( 'Send to support', 'ap-family-trees' ),
			'escalate_confirm_label'           => __( 'Your email for ticket replies', 'ap-family-trees' ),
			'escalate_confirm_hint'            => __( 'The full chat transcript, the diagnostic snapshot and your WordPress first and last name are attached to the ticket so support can see what was already tried. Your family history data is not attached.', 'ap-family-trees' ),
			'escalate_send'                    => __( 'Create ticket', 'ap-family-trees' ),
			'escalate_cancel'                  => __( 'Cancel', 'ap-family-trees' ),
			'escalated_prefix'                 => __( 'Ticket created:', 'ap-family-trees' ),
			'close_title'                      => __( 'Close the assistant (your conversation is kept until you leave this page)', 'ap-family-trees' ),
			'new_chat'                         => __( 'New chat', 'ap-family-trees' ),
			'new_chat_title'                   => __( 'Clear this conversation and start again', 'ap-family-trees' ),
			'disabled_notice'                  => __( 'The assistant cannot answer yet: connect an AI provider in WordPress (Settings > Connectors), or connect this site to the support service.', 'ap-family-trees' ),
			'local_no_answer'                  => __( 'The AI provider connected to this site could not answer this from the documentation available. Rephrasing may help, and the optional AncestorPress support service - set up on the Support screen - can also answer questions and reach human support.', 'ap-family-trees' ),
			'escalate_needs_service'           => __( 'Sending a conversation to human support uses the support service, which is not connected on this site.', 'ap-family-trees' ),
			'answered_local'                   => __( 'Answered by your site AI provider', 'ap-family-trees' ),
			'answered_local_title'             => __( 'This reply was written by the AI provider connected to this site, at your own cost, using product documentation fetched from the support service.', 'ap-family-trees' ),
			/* translators: %d: number of free hub-answered questions remaining this month (replaced by the widget, not by sprintf). */
			'allowance_left'                   => __( '%d free assistant answer(s) left this month on this site.', 'ap-family-trees' ),
			'consent_denied'                   => __( 'Only a user who can manage Family Trees settings can enable the assistant for this site.', 'ap-family-trees' ),
			'settings_error_cap'               => __( 'You are not allowed to change support assistant settings.', 'ap-family-trees' ),
			'settings_error_nonce'             => __( 'Security check failed - please reload the page and try again.', 'ap-family-trees' ),
			'settings_error_https'             => __( 'The support endpoint must be an https:// URL.', 'ap-family-trees' ),
			'settings_token_label'             => __( 'Support token', 'ap-family-trees' ),
			'settings_token_ph_set'            => __( '•••••••• (a token is set - leave blank to keep it)', 'ap-family-trees' ),
			'settings_token_ph_unset'          => __( 'Paste the support token AncestorPress gave you', 'ap-family-trees' ),
			/* translators: %state%: "enabled" or "disabled" (replaced by the widget, not by sprintf). */
			'settings_token_desc'              => __( 'Authorises this site with the AncestorPress support service, which answers when this site has no AI provider of its own and handles tickets. The service stays %state% until a valid token is entered or the site is connected through the Freemius opt-in. The token is stored in this site\'s database and sent only to the support endpoint below - never to the browser.', 'ap-family-trees' ),
			'settings_state_enabled'           => __( 'enabled', 'ap-family-trees' ),
			'settings_state_disabled'          => __( 'disabled', 'ap-family-trees' ),
			'settings_token_clear_label'       => __( 'Clear the stored token (turns off token-based access).', 'ap-family-trees' ),
			'settings_endpoint_label'          => __( 'Support endpoint', 'ap-family-trees' ),
			'settings_endpoint_desc'           => __( 'Base URL of the support service the assistant talks to (must be https://). Leave blank to use the default shown below. Only change this if AncestorPress tells you to.', 'ap-family-trees' ),
			'settings_mode_label'              => __( 'Answer mode', 'ap-family-trees' ),
			'settings_mode_local_title'        => __( 'This site\'s own AI (detected)', 'ap-family-trees' ),
			'settings_mode_local_desc'         => __( 'Questions are answered by the AI provider connected to this site, at your own cost. The support service is asked only for the matching documentation (never your question). If your AI cannot answer and this site is connected to the support service, the assistant automatically falls back to it, and your question and recent chat history are then sent to the service. Replies answered by your AI are labelled in the chat.', 'ap-family-trees' ),
			'settings_mode_hub_title'          => __( 'Support service', 'ap-family-trees' ),
			'settings_mode_hub_desc'           => __( 'Questions are answered by the AncestorPress support service, using documentation matched to your installed version - a few free answers a month. Connect an AI provider in WordPress (Settings > Connectors) and your own AI answers instead, as often as you like.', 'ap-family-trees' ),
			'settings_consent_label'           => __( 'Privacy consent', 'ap-family-trees' ),
			/* translators: %date%: the date consent was accepted, Y-m-d (replaced by the widget, not by sprintf). */
			'settings_consent_accepted'        => __( 'Accepted on this site on %date%.', 'ap-family-trees' ),
			'settings_consent_accepted_nodate' => __( 'Accepted on this site.', 'ap-family-trees' ),
			'settings_consent_withdraw'        => __( 'Withdraw consent. The assistant will show the privacy notice again before the next chat; nothing is sent until someone re-accepts.', 'ap-family-trees' ),
			'settings_consent_pending'         => __( 'Not yet accepted. Before the first chat, the assistant shows a notice explaining exactly what is sent (your question plus a read-only snapshot of counts and versions, never your family history data); a user who can manage Family Trees settings must agree before anything is sent.', 'ap-family-trees' ),
			'onboard_heading'                  => __( 'Get instant answers about AP Family Trees', 'ap-family-trees' ),
			'onboard_activate_body'            => __( 'No AI provider is connected to this site yet. You can connect it to the AncestorPress support service for a few free answers a month: it registers the site through the optional Freemius opt-in, needs no payment, and you can disconnect at any time.', 'ap-family-trees' ),
			'onboard_activate_cta'             => __( 'Connect for free answers', 'ap-family-trees' ),
			'onboard_byok_body'                => __( 'Or answer on your own AI: connect an AI provider in WordPress (Settings > Connectors) and the assistant answers on it, as often as you like, using documentation fetched from the support service.', 'ap-family-trees' ),
			'onboard_byok_cta'                 => __( 'Connect your own AI provider', 'ap-family-trees' ),
			'byok_hint'                        => __( 'Connect your own AI provider in WordPress for unlimited answers at your own cost.', 'ap-family-trees' ),
		);
	}
}
