<?php

/**
 * The plugin bootstrap file
 *
 * @link              https://ancestorpress.com/
 * @since             1.0.0
 * @package           APFT_Family_Trees
 *
 * @wordpress-plugin
 * Plugin Name:       AP Family Trees
 * Plugin URI:        https://ancestorpress.com/ap-family-trees-wordpress-plugin/
 * Description:       Display beautiful, interactive family trees on your WordPress site. Import a GEDCOM file and embed your tree anywhere with a simple shortcode.
 * Version:           1.6.4
 * Requires at least: 6.2
 * Requires PHP:      8.0
 * Author:            AncestorPress
 * Author URI:        https://ancestorpress.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Copyright:         Copyright (c) 2026 Symposium Group Ltd
 * Text Domain:       ap-family-trees
 * Domain Path:       /languages
 *
 */
// If this file is called directly, abort.
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Current plugin version.
 */
define( 'APFT_VERSION', '1.6.4' );
/**
 * Plugin directory path and URL constants.
 */
define( 'APFT_PATH', plugin_dir_path( __FILE__ ) );
define( 'APFT_DIR', plugin_dir_path( __FILE__ ) );
define( 'APFT_FILE', __FILE__ );
define( 'APFT_URL', plugin_dir_url( __FILE__ ) );
// ── AncestorPress Core Library (ANCP Core) ────────────────────────────────────
// Embedded, versioned core bundled with this plugin (Freemius SDK pattern).
// Requiring the entry registers this bundle with the shared loader; the loader
// boots the newest registered version on plugins_loaded (priority 1). The core
// owns the shared schema; the activator delegates to it.
require_once APFT_PATH . 'ancp-core/ancp-core.php';
// ── Freemius SDK integration ──────────────────────────────────────────────────
// Free-to-premium auto-deactivation.
if ( function_exists( 'apft_fs' ) ) {
    apft_fs()->set_basename( false, __FILE__ );
} else {
    if ( !function_exists( 'apft_fs' ) ) {
        function apft_fs() {
            global $apft_fs;
            if ( !isset( $apft_fs ) ) {
                // Activate multisite network integration.
                if ( !defined( 'WP_FS__PRODUCT_29125_MULTISITE' ) ) {
                    define( 'WP_FS__PRODUCT_29125_MULTISITE', true );
                }
                require_once APFT_DIR . 'vendor/freemius/start.php';
                $apft_fs = fs_dynamic_init( array(
                    'id'               => '29125',
                    'slug'             => 'ap-family-trees',
                    'type'             => 'plugin',
                    'public_key'       => 'pk_5e468a638083f2f0bb186873beb19',
                    'is_premium'       => false,
                    'premium_suffix'   => 'Pro',
                    'has_addons'       => false,
                    'has_paid_plans'   => true,
                    'is_org_compliant' => true,
                    'menu'             => array(
                        'slug'           => 'apft',
                        'override_exact' => true,
                        'support'        => true,
                        'contact'        => false,
                    ),
                    'is_live'          => true,
                ) );
            }
            return $apft_fs;
        }

        apft_fs();
        // The SDK hardcodes the Support Forum link to WordPress.org and
        // never reads the plan's support fields, so route it here.
        apft_fs()->add_filter( 'support_forum_url', function ( $url ) {
            // Paying customers get the support desk; everyone else gets
            // the WordPress.org forum URL this filter is handed by default.
            return ( apft_fs()->is_paying() ? 'https://bwtlsupport.com/ancestorpress-family-trees/' : $url );
        } );
        do_action( 'apft_fs_loaded' );
    }
    // Keep Freemius screens within the plugin settings page.
    function apft_fs_settings_url() {
        return admin_url( 'admin.php?page=apft' );
    }

    apft_fs()->add_filter( 'connect_url', 'apft_fs_settings_url' );
    apft_fs()->add_filter( 'after_skip_url', 'apft_fs_settings_url' );
    apft_fs()->add_filter( 'after_connect_url', 'apft_fs_settings_url' );
    apft_fs()->add_filter( 'after_pending_connect_url', 'apft_fs_settings_url' );
}
// ── Licence tier helpers ──────────────────────────────────────────────────
// Pro (Personal) or higher - use for all Pro and Pro+ feature gates.
if ( !function_exists( 'apft_is_pro' ) ) {
    /**
     * Returns true for any paying customer (Pro or Pro Plus).
     * Explicitly checks both plans so behaviour does not depend on
     * Freemius plan-ordering configuration.
     *
     * @return bool
     */
    function apft_is_pro() {
        if ( !function_exists( 'apft_fs' ) ) {
            return false;
        }
        return false;
    }

}
// Pro Plus (Professional) only - use for Pro+ exclusive feature gates.
if ( !function_exists( 'apft_is_pro_plus' ) ) {
    /**
     * Returns true only for Pro Plus customers.
     *
     * @return bool
     */
    function apft_is_pro_plus() {
        if ( !function_exists( 'apft_fs' ) ) {
            return false;
        }
        $fs = apft_fs();
        return false;
        // Gate on the immutable Pro Plus plan ID, not a slug. Plan IDs never
        // change; a slug can be edited in the dashboard, which is what made the
        // previous slug-guess logic fail open (any non-'pro' paid plan was
        // treated as Pro Plus). IDs from the Freemius Plans page for product
        // 29125: Free 47883, Pro 48264, Pro Plus 48920.
        return (int) $fs->get_plan_id() === 48920;
    }

}
// Cleanup on uninstall via Freemius hook.
function apft_fs_uninstall_cleanup() {
    // The review prompt's first-seen record and this plugin's own stored answers.
    APFT_Review_Prompt_Boot::uninstall();
    delete_option( 'apft_ft_version' );
    delete_option( 'apft_ft_db_version' );
    delete_option( 'apft_ft_activation_time' );
    delete_option( 'apft_ft_show_thumbnail' );
    delete_option( 'apft_ft_thumbnail_size' );
    delete_option( 'apft_ft_living_year_cutoff' );
    delete_option( 'apft_ft_private_default' );
    delete_option( 'apft_profile_page_id' );
    delete_option( 'apft_show_credit' );
}

if ( function_exists( 'apft_fs' ) ) {
    apft_fs()->add_action( 'after_uninstall', 'apft_fs_uninstall_cleanup' );
}
// ── Activation / deactivation hooks ──────────────────────────────────────────
function apft_ft_activate() {
    // Boot the core explicitly: the activation hook can fire without a fresh
    // plugins_loaded for the activating plugin, so we cannot rely on the
    // plugins_loaded boot here. Idempotent - a no-op if already booted.
    if ( class_exists( 'AncestorPress\\Core\\Loader' ) ) {
        \AncestorPress\Core\Loader::boot();
    }
    require_once APFT_PATH . 'includes/class-apft-activator.php';
    APFT_Activator::activate();
}

register_activation_hook( __FILE__, 'apft_ft_activate' );
function apft_ft_deactivate() {
    require_once APFT_PATH . 'includes/class-apft-deactivator.php';
    APFT_Deactivator::deactivate();
}

register_deactivation_hook( __FILE__, 'apft_ft_deactivate' );
// ── Load and run the plugin ───────────────────────────────────────────────────
// ── Support Copilot ───────────────────────────────────────────────────────────
// Ships in BOTH builds and is registered here at file scope, deliberately above
// and outside every licence-gated block below. Freemius physically removes the
// files it is told are paid-edition-only, so a require placed inside such a block
// would be removed from the free build and fatal on every free install.
// register() only requires the bundle so this copy joins the module's
// newest-wins negotiation; the translated config is queued later, on init.
require_once APFT_PATH . 'includes/class-apft-support-copilot-boot.php';
APFT_Support_Copilot_Boot::register();
// WordPress.org review prompt (the shared BWD module, vendored in
// includes/review-prompt/), in both editions and identical in each, required here
// at file scope so it takes part in the module's newest-wins negotiation at
// plugins_loaded. It asks once the user has had a real success, and every answer
// is stored, so a dismissed ask never comes back.
require_once APFT_PATH . 'includes/class-apft-review-prompt-boot.php';
APFT_Review_Prompt_Boot::register();
require_once APFT_PATH . 'includes/class-apft.php';
require_once APFT_PATH . 'includes/class-apft-activator.php';
require_once APFT_PATH . 'includes/apft-chart-block.php';
// Note: the shared core data-access layer (incl. People_Table_Search) is loaded
// by the ANCP Core Library on boot, not required here.
/**
 * Run database table creation/update check on every load.
 *
 * The activation hook only fires on first activation. When the plugin is
 * updated via FTP or dashboard upload without deactivation, the hook does
 * not re-fire. This function ensures tables are created or updated whenever
 * the stored DB version does not match the current plugin version.
 *
 * Only create_tables() is called here - not the full activate() - because
 * core table classes load inside the APFT constructor which has not run
 * yet at plugins_loaded priority 10. Full seeding only runs on first
 * activation via register_activation_hook.
 *
 * @return void
 */
function apft_ft_check_db_version() {
    // Only run this maintenance check in the admin. Front-end page loads (the
    // vast majority of requests) previously paid for a SHOW TABLES query on
    // every load because the version comparison short-circuits false in the
    // steady state; the query only ever mattered to self-heal a broken upgrade,
    // which an admin will encounter first.
    if ( !is_admin() ) {
        return;
    }
    global $wpdb;
    $stored_version = get_option( 'apft_ft_db_version' );
    // Rebuild when the version changed. When it matches, do a cheap existence
    // probe only here (admin) to catch a previous upgrade that silently failed.
    $needs_tables = $stored_version !== APFT_VERSION;
    if ( !$needs_tables ) {
        // Resolve the probe table through the core map so it follows the
        // apft_ -> ancp_ rename; fall back to the legacy name pre-boot.
        $field_defs_table = ( class_exists( 'AncestorPress\\Core\\Table_Map' ) ? \AncestorPress\Core\Table_Map::name( 'field_defs' ) : $wpdb->prefix . 'apft_field_defs' );
        if ( !$wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $field_defs_table ) ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema existence check; caching would mask a missing table after a failed upgrade.
            $needs_tables = true;
        }
    }
    if ( $needs_tables ) {
        APFT_Activator::create_tables();
        // Hardcoded option name avoids Tables class dependency at this point.
        update_option( 'apft_ft_db_version', APFT_VERSION );
    }
}

add_action( 'plugins_loaded', 'apft_ft_check_db_version' );
function apft_ft_run() {
    $plugin = new APFT();
    $plugin->run();
}

apft_ft_run();