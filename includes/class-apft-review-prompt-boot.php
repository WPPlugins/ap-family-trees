<?php
/**
 * AP Family Trees wiring for the vendored BWD Review Prompt.
 *
 * ALL AP Family Trees-specific configuration for the WordPress.org review ask lives
 * here: the module in includes/review-prompt/ is host-agnostic and vendored
 * VERBATIM from its canonical home (01-Plugin-Repos/70-Shared-Modules/
 * bwd-review-prompt) - never edit the vendored copy in place.
 *
 * It behaves identically for every user and every edition: it offers nothing
 * in return for a review and sends nothing anywhere.
 * Everyone who is asked gets the same ask and the same link to help.
 *
 * SUCCESS MOMENT: a family tree holding at least 10 people. People rows carry the
 * tree's gedcom key in the shared core people table; ten people in one tree
 * is a tree that has been imported or built, not a first experiment. The
 * core table is shared with AP Family Archive, so Archive data satisfies this
 * too: either way the user has a tree.
 *
 * The ask also waits for 7 days after first use, for the user's own screens of
 * this plugin, and for any Freemius opt-in to be finished; the AncestorPress
 * plugins share one cooldown ('family' => 'ancestorpress'), so someone running
 * several of them is asked by one at a time.
 *
 * @package APFT_Family_Trees
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class APFT_Review_Prompt_Boot
 */
class APFT_Review_Prompt_Boot {

	/**
	 * WordPress.org slug: keys the stored answers and builds the review link.
	 *
	 * @var string
	 */
	const SLUG = 'ap-family-trees';

	/**
	 * Register this plugin's vendored module copy with the newest-wins loader
	 * and schedule the config queue. Registration only: the config carries
	 * translated strings, so it is queued on `init`.
	 *
	 * @return void
	 */
	public static function register() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;

		require_once APFT_PATH . 'includes/review-prompt/review-prompt.php';
		add_action( 'init', array( __CLASS__, 'init' ), 5 );
	}

	/**
	 * Queue AP Family Trees's config.
	 *
	 * @return void
	 */
	public static function init() {
		static $queued = false;
		if ( $queued || ! class_exists( '\BlackWhiteDigital\ReviewPrompt\Loader' ) ) {
			return;
		}
		$queued = true;

		\BlackWhiteDigital\ReviewPrompt\Loader::queue(
			array(
				'slug'             => self::SLUG,
				'name'             => __( 'AP Family Trees', 'ap-family-trees' ),
				'family'           => 'ancestorpress',
				'screen_check'     => array( 'APFT_Support_Copilot_Boot', 'is_apft_screen' ),
				'capability'       => self::capability(),
				'capability_check' => array( __CLASS__, 'user_can' ),
				'success'          => array( __CLASS__, 'has_succeeded' ),
				'suppress'         => array( __CLASS__, 'opt_in_pending' ),
				'enabled'          => array( __CLASS__, 'enabled' ),
				'help_url'         => admin_url( 'admin.php?page=apft-support' ),
				'strings'          => self::strings(),
			)
		);
	}

	/**
	 * The capability that may be asked: the one this plugin's own screens use.
	 *
	 * @return string
	 */
	public static function capability() {
		return 'manage_options';
	}

	/**
	 * Capability check for the module, resolved at check time.
	 *
	 * @param string $capability Ignored: the plugin's own capability applies.
	 * @return bool
	 */
	public static function user_can( $capability = '' ) {
		unset( $capability );
		return current_user_can( self::capability() );
	}

	/**
	 * Pre-translated strings for the notice.
	 *
	 * @return array<string,string>
	 */
	public static function strings() {
		return array(
			'message'   => sprintf(
				/* translators: %s: plugin name. */
				__( 'Has %s been useful? A short review on WordPress.org helps other family historians find it.', 'ap-family-trees' ),
				__( 'AP Family Trees', 'ap-family-trees' )
			),
			'review'    => __( 'Leave a review', 'ap-family-trees' ),
			'later'     => __( 'Maybe later', 'ap-family-trees' ),
			'never'     => __( 'Don\'t ask again', 'ap-family-trees' ),
			'dismiss'   => __( 'Dismiss this notice.', 'ap-family-trees' ),
			'new_tab'   => __( '(opens in a new tab)', 'ap-family-trees' ),
			'help_lead' => __( 'Something not working?', 'ap-family-trees' ),
			'help'      => __( 'Get help', 'ap-family-trees' ),
		);
	}

	/**
	 * The success moment (see the file docblock). One cheap query; the module
	 * caches the answer for a day and only asks on this plugin's own screens.
	 *
	 * @return bool
	 */
	public static function has_succeeded() {
		global $wpdb;
		if ( ! class_exists( '\AncestorPress\Core\Table_Map' ) ) {
			return false;
		}
		$people = \AncestorPress\Core\Table_Map::name( 'people' );
		if ( ! self::table_exists( $people ) ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one query, cached for a day by the module; identifier via %i.
		$tree = $wpdb->get_var( $wpdb->prepare( 'SELECT gedcom FROM %i GROUP BY gedcom HAVING COUNT(*) >= %d LIMIT 1', $people, 10 ) );
		return null !== $tree;
	}

	/**
	 * Whether to ask at all. Return false from the filter below to switch the
	 * review prompt off for this plugin; define BWDRP_DISABLE as true in
	 * wp-config.php to switch it off for every plugin that carries the module.
	 *
	 * @return bool
	 */
	public static function enabled() {
		/**
		 * Filters whether this plugin may ask for a WordPress.org review.
		 *
		 * @param bool $enabled Default true.
		 */
		return (bool) apply_filters( 'apft_review_prompt_enabled', true );
	}

	/**
	 * Skip the ask on the Freemius opt-in (connect) screen. It takes over this
	 * plugin's own top-level page, so no screen id can exclude it. Only that
	 * screen: a site that never finished the opt-in is still asked on every
	 * other screen of the plugin, or it would never be asked at all.
	 *
	 * @return bool
	 */
	public static function opt_in_pending() {
		if ( ! function_exists( 'apft_fs' ) ) {
			return false;
		}
		$fs = apft_fs();
		return is_object( $fs ) && method_exists( $fs, 'is_activation_page' ) && $fs->is_activation_page();
	}

	/**
	 * Does a table exist? The success query must not run against a table a
	 * blocked or failed setup never created.
	 *
	 * @param string $table Fully qualified table name.
	 * @return bool
	 */
	private static function table_exists( $table ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema probe; the result is cached for a day by the module.
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	}

	/**
	 * Uninstall: remove this plugin's first-seen record and only its own key
	 * from each user's stored answers - the rest belongs to the other plugins
	 * that ask.
	 *
	 * @return void
	 */
	public static function uninstall() {
		require_once APFT_PATH . 'includes/review-prompt/review-prompt.php';
		\BlackWhiteDigital\ReviewPrompt\Loader::boot();
		if ( class_exists( '\BlackWhiteDigital\ReviewPrompt\Prompt' ) ) {
			\BlackWhiteDigital\ReviewPrompt\Prompt::forget( self::SLUG );
		}
	}
}
