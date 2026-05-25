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
 * Plugin URI:        https://ancestorpress.com/family-trees/
 * Description:       Display beautiful, interactive family trees on your WordPress site. Import a GEDCOM file and embed your tree anywhere with a simple shortcode.
 * Version:           1.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            AncestorPress
 * Author URI:        https://ancestorpress.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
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
define( 'APFT_VERSION', '1.0' );
/**
 * Plugin directory path and URL constants.
 */
define( 'APFT_PATH', plugin_dir_path( __FILE__ ) );
define( 'APFT_DIR', plugin_dir_path( __FILE__ ) );
define( 'APFT_FILE', __FILE__ );
define( 'APFT_URL', plugin_dir_url( __FILE__ ) );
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
                        'support'        => false,
                    ),
                    'is_live'          => true,
                ) );
            }
            return $apft_fs;
        }

        apft_fs();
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
        // Use is__premium_only() rather than plan-slug matching.
        // Any user with the premium version validly installed is a Pro customer,
        // regardless of whether the Freemius plan slug matches exactly.
        return apft_fs()->can_use_premium_code__premium_only();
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
        // Try both common slug formats: underscore and hyphen.
        if ( apft_fs()->is_plan( 'pro_plus' ) || apft_fs()->is_plan( 'pro-plus' ) ) {
            return true;
        }
        // Slug fallback: if user can use premium code AND is NOT on the lowest paid plan
        // (slug 'pro'), treat as Pro Plus. Handles non-standard slug configurations.
        if ( apft_fs()->can_use_premium_code__premium_only() && !apft_fs()->is_plan( 'pro', true ) ) {
            return true;
        }
        return false;
    }

}
// Cleanup on uninstall via Freemius hook.
function apft_fs_uninstall_cleanup() {
    delete_option( 'apft_ft_version' );
    delete_option( 'apft_ft_db_version' );
    delete_option( 'apft_ft_activation_time' );
    delete_option( 'apft_ft_show_thumbnail' );
    delete_option( 'apft_ft_thumbnail_size' );
    delete_option( 'apft_ft_living_year_cutoff' );
    delete_option( 'apft_ft_private_default' );
}

if ( function_exists( 'apft_fs' ) ) {
    apft_fs()->add_action( 'after_uninstall', 'apft_fs_uninstall_cleanup' );
}
// ── Activation / deactivation hooks ──────────────────────────────────────────
function apft_ft_activate() {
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
require_once APFT_PATH . 'includes/class-apft.php';
require_once APFT_PATH . 'includes/class-apft-activator.php';
require_once APFT_PATH . 'includes/class-apft-search-widget.php';
require_once APFT_PATH . 'includes/db/class-anft-people-table-search.php';
/**
 * Run database table creation/update check on every load.
 *
 * The activation hook only fires on first activation. When the plugin is
 * updated via FTP or dashboard upload without deactivation, the hook does
 * not re-fire. This function ensures tables are created or updated whenever
 * the stored DB version does not match the current plugin version.
 *
 * Only create_tables() is called here - not the full activate() - because
 * ANFT_* table classes load inside the APFT constructor which has not run
 * yet at plugins_loaded priority 10. Full seeding only runs on first
 * activation via register_activation_hook.
 *
 * @return void
 */
function apft_ft_check_db_version() {
    global $wpdb;
    $stored_version = get_option( 'apft_ft_db_version' );
    // Run create_tables() if the version has changed OR if the newest table
    // is missing (catches cases where a previous upgrade silently failed).
    $needs_tables = $stored_version !== APFT_VERSION || !$wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'apft_field_defs' ) );
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema existence check; caching would prevent detection of missing tables on fresh install or failed upgrade.
    if ( $needs_tables ) {
        APFT_Activator::create_tables();
        // Hardcoded option name avoids ANFT_DB class dependency at this point.
        update_option( 'apft_ft_db_version', APFT_VERSION );
    }
}

add_action( 'plugins_loaded', 'apft_ft_check_db_version' );
function apft_ft_run() {
    $plugin = new APFT();
    $plugin->run();
}

apft_ft_run();