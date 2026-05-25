<?php

/**
 * AP Family Trees - Core Plugin Class
 *
 * Orchestrates all hooks. No CPT registration - all genealogy data lives
 * in apft_ relational tables.
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes
 * @since      2.0.0
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Core plugin class.
 *
 * @since 2.0.0
 */
class APFT {
    /** @var APFT_Loader */
    protected $loader;

    /** @var string */
    protected $plugin_name;

    /** @var string */
    protected $version;

    /**
     * Constructor.
     *
     * @since 2.0.0
     */
    public function __construct() {
        $this->plugin_name = 'ap-family-trees';
        $this->version = ( defined( 'APFT_VERSION' ) ? APFT_VERSION : '2.0.0' );
        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    /**
     * Load all required files.
     *
     * @since  2.0.0
     * @return void
     */
    private function load_dependencies() {
        require_once APFT_DIR . 'includes/class-apft-loader.php';
        require_once APFT_DIR . 'includes/class-apft-chart-types.php';
        require_once APFT_DIR . 'includes/class-apft-i18n.php';
        require_once APFT_DIR . 'includes/class-apft-activator.php';
        require_once APFT_DIR . 'includes/class-apft-import.php';
        require_once APFT_DIR . 'includes/class-apft-exporter.php';
        require_once APFT_DIR . 'includes/class-apft-migrator.php';
        // Data access layer.
        require_once APFT_DIR . 'includes/db/class-anft-db.php';
        require_once APFT_DIR . 'includes/db/class-anft-trees-table.php';
        require_once APFT_DIR . 'includes/db/class-anft-people-table.php';
        require_once APFT_DIR . 'includes/db/class-anft-families-table.php';
        require_once APFT_DIR . 'includes/db/class-anft-children-table.php';
        require_once APFT_DIR . 'includes/db/class-anft-events-table.php';
        require_once APFT_DIR . 'includes/db/class-anft-event-types-table.php';
        require_once APFT_DIR . 'includes/db/class-anft-places-table.php';
        require_once APFT_DIR . 'includes/db/class-anft-notes-table.php';
        require_once APFT_DIR . 'includes/db/class-anft-note-links-table.php';
        require_once APFT_DIR . 'includes/db/class-anft-profile-images-table.php';
        require_once APFT_DIR . 'includes/db/class-anft-charts-table.php';
        require_once APFT_DIR . 'includes/db/class-anft-field-defs-table.php';
        require_once APFT_DIR . 'includes/db/class-anft-field-values-table.php';
        require_once APFT_DIR . 'admin/class-apft-admin.php';
        require_once APFT_DIR . 'public/class-apft-public.php';
        $this->loader = new APFT_Loader();
    }

    /**
     * Register localisation hooks.
     *
     * WordPress auto-loads translations from the /languages directory since
     * WP 4.6. No manual load_plugin_textdomain() call is needed.
     *
     * @since  2.0.0
     * @return void
     */
    private function set_locale() {
        // No-op: auto-loaded by WordPress since 4.6.
    }

    /**
     * Register all admin-facing hooks.
     *
     * @since  2.0.0
     * @return void
     */
    private function define_admin_hooks() {
        $plugin_admin = new APFT_Admin($this->plugin_name, $this->version);
        $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
        $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_brand_styles' );
        $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
        $this->loader->add_filter( 'admin_body_class', $plugin_admin, 'add_admin_body_class' );
        $this->loader->add_action( 'admin_menu', $plugin_admin, 'admin_menu' );
        $this->loader->add_action( 'current_screen', $plugin_admin, 'register_help_tabs' );
        $this->loader->add_action( 'admin_notices', $plugin_admin, 'add_freemius_brand_header' );
        $this->loader->add_action( 'wp_dashboard_setup', $plugin_admin, 'register_dashboard_widget' );
        $this->loader->add_action( 'wp_ajax_apft_import', $plugin_admin, 'apft_import' );
        $this->loader->add_action( 'wp_ajax_apft_toggle_exclusion', $plugin_admin, 'ajax_toggle_exclusion' );
        $this->loader->add_action( 'wp_ajax_apft_set_chart_root', $plugin_admin, 'ajax_set_chart_root' );
        $this->loader->add_action( 'wp_ajax_apft_get_tree_people', $plugin_admin, 'ajax_get_tree_people' );
        // Family relationship AJAX.
        $this->loader->add_action( 'wp_ajax_apft_family_search', $plugin_admin, 'ajax_family_search' );
        $this->loader->add_action( 'wp_ajax_apft_family_panel', $plugin_admin, 'ajax_family_panel' );
        $this->loader->add_action( 'wp_ajax_apft_family_link_parents', $plugin_admin, 'ajax_family_link_parents' );
        $this->loader->add_action( 'wp_ajax_apft_family_unlink_parent', $plugin_admin, 'ajax_family_unlink_parent' );
        $this->loader->add_action( 'wp_ajax_apft_family_add_marriage', $plugin_admin, 'ajax_family_add_marriage' );
        $this->loader->add_action( 'wp_ajax_apft_family_remove_spouse', $plugin_admin, 'ajax_family_remove_spouse' );
        $this->loader->add_action( 'wp_ajax_apft_family_delete_marriage', $plugin_admin, 'ajax_family_delete_marriage' );
        $this->loader->add_action( 'wp_ajax_apft_family_add_child', $plugin_admin, 'ajax_family_add_child' );
        $this->loader->add_action( 'wp_ajax_apft_family_remove_child', $plugin_admin, 'ajax_family_remove_child' );
        $this->loader->add_action( 'wp_ajax_apft_family_create_person', $plugin_admin, 'ajax_family_create_person' );
        $this->loader->add_filter( 'plugin_action_links_' . plugin_basename( APFT_FILE ), $plugin_admin, 'apft_plugin_action_links' );
    }

    /**
     * Register all public-facing hooks.
     *
     * @since  2.0.0
     * @return void
     */
    private function define_public_hooks() {
        $plugin_public = new APFT_Public($this->plugin_name, $this->version);
        $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
        $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
        // Member profile routing via query vars.
        $this->loader->add_filter( 'query_vars', $plugin_public, 'add_query_vars' );
        $this->loader->add_action( 'template_redirect', $plugin_public, 'maybe_render_member_profile' );
        $this->loader->add_action( 'template_redirect', $plugin_public, 'chart_preview_handler' );
        // Shortcodes.
        add_shortcode( 'apft-family-tree', array($plugin_public, 'apft_family_tree_shortcode') );
        add_shortcode( 'apft-family-members', array($plugin_public, 'apft_family_members_shortcode') );
        add_shortcode( 'apft-members', array($plugin_public, 'apft_members_shortcode') );
        add_shortcode( 'APFTChart', array($plugin_public, 'chart_shortcode') );
        // Member search widget, block and supporting helpers.
        add_action( 'widgets_init', function () {
            register_widget( 'APFT_Search_Widget' );
        } );
        // Hide the classic widget from the block editor - our custom block replaces it there.
        add_filter( 'widget_types_to_hide_from_legacy_widget_block', function ( $widget_types ) {
            $widget_types[] = 'apft_member_search';
            return $widget_types;
        } );
        // end is__premium_only (search block)
        add_action( 'init', function () use($plugin_public) {
            // Chart block.
            wp_register_script(
                'apft-chart-block',
                APFT_URL . 'admin/js/apft-chart-block.js',
                array(
                    'wp-blocks',
                    'wp-block-editor',
                    'wp-components',
                    'wp-element',
                    'wp-i18n'
                ),
                APFT_VERSION,
                true
            );
            register_block_type( 'ap-family-trees/chart', array(
                'attributes'      => array(
                    'chartId' => array(
                        'type'    => 'string',
                        'default' => '',
                    ),
                ),
                'render_callback' => 'apft_render_chart_block',
                'editor_script'   => 'apft-chart-block',
            ) );
            // end is__premium_only (member index block)
        } );
        // Localise tree data for the block editor once scripts are being enqueued.
        add_action( 'enqueue_block_editor_assets', function () {
            $trees = ANFT_Trees_Table::get_all();
            // Localise saved charts for the chart block.
            $charts = ANFT_Charts_Table::get_all();
            $types = APFT_Chart_Types::get_all();
            wp_localize_script( 'apft-chart-block', 'apftChartBlock', array(
                'charts' => array_map( function ( $c ) use($types) {
                    $settings = ( json_decode( $c->settings, true ) ?: array() );
                    $slug = $settings['chart_type'] ?? 'descendant';
                    $style = ( isset( $types[$slug] ) ? $types[$slug]['label'] : APFT_Chart_Types::get_label( $slug ) );
                    return array(
                        'id'    => (int) $c->id,
                        'name'  => ( $c->chart_title ?: __( '(Untitled)', 'ap-family-trees' ) ),
                        'label' => (( $c->chart_title ?: __( '(Untitled)', 'ap-family-trees' ) )) . ' — ' . $style,
                        'tree'  => $c->gedcom,
                        'style' => $style,
                    );
                }, $charts ),
            ) );
            // end is__premium_only (member index block localise)
        } );
    }

    /**
     * Run all registered hooks via the loader.
     *
     * @since  2.0.0
     * @return void
     */
    public function run() {
        $this->loader->run();
    }

    /**
     * Return the plugin name.
     *
     * @since  2.0.0
     * @return string
     */
    public function get_plugin_name() {
        return $this->plugin_name;
    }

    /**
     * Return the plugin version.
     *
     * @since  2.0.0
     * @return string
     */
    public function get_version() {
        return $this->version;
    }

    /**
     * Return the loader instance.
     *
     * @since  2.0.0
     * @return APFT_Loader
     */
    public function get_loader() {
        return $this->loader;
    }

}
