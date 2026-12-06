<?php

/**
 * AP Family Trees - Admin Class
 *
 * All genealogy data accessed via apft_ relational table classes.
 * No WordPress custom post types (apft_member, apft_family, apft_chart).
 * Custom WP_List_Table implementations for people, families, and trees.
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/admin
 * @since      2.0.0
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Admin functionality.
 *
 * @since 2.0.0
 */
class APFT_Admin {
    /** @var string */
    private $plugin_name;

    /** @var string */
    private $version;

    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    // ── Enqueue ───────────────────────────────────────────────────────────────
    /**
     * Enqueue admin stylesheets.
     *
     * @return void
     */
    /**
     * Register contextual Help tabs on AncestorPress admin screens.
     *
     * Hooked to current_screen. Each page gets an Overview tab explaining
     * the purpose of the screen and a Column Guide tab where a table is shown.
     * A shared help sidebar links to the support forum.
     *
     * @since  0.0.1
     * @return void
     */
    public function register_help_tabs() {
        $screen = get_current_screen();
        if ( !$screen ) {
            return;
        }
        // Shared help sidebar for all AncestorPress screens.
        $sidebar = '<p><strong>' . esc_html__( 'For more information:', 'ap-family-trees' ) . '</strong></p>' . '<p><a href="https://wordpress.org/support/plugin/ap-family-trees/" target="_blank">' . esc_html__( 'Support forums', 'ap-family-trees' ) . '</a></p>';
        // The screen-id prefix is the sanitised top-level MENU TITLE, which is
        // locale-dependent (translated on non-English admins), so matching the
        // full id like "apft_page_apft-..." silently never fired - no help tabs,
        // and (below) the Custom Fields JS never enqueued, so its Add-Field modal
        // never opened. Match on the stable page slug (after "_page_") instead.
        $apft_page = ( false !== strpos( $screen->id, '_page_' ) ? substr( $screen->id, strpos( $screen->id, '_page_' ) + 6 ) : $screen->id );
        switch ( $apft_page ) {
            // ── All Members ──────────────────────────────────────────────────────
            case 'apft-people':
                $screen->add_help_tab( array(
                    'id'      => 'apft_people_overview',
                    'title'   => __( 'Overview', 'ap-family-trees' ),
                    'content' => '<p>' . esc_html__( 'This page lists every individual person record in the selected tree. Member records are created automatically when a GEDCOM file is imported, and can be edited individually using the Edit action.', 'ap-family-trees' ) . '</p>' . '<p>' . esc_html__( 'Use the tree selector to switch between trees. If only one tree is imported the list loads automatically.', 'ap-family-trees' ) . '</p>' . '<p>' . esc_html__( 'Tip: re-importing a GEDCOM file will overwrite any manual edits made to member records. Make corrections in your genealogy software and re-import, or edit here and do not re-import.', 'ap-family-trees' ) . '</p>',
                ) );
                $screen->add_help_tab( array(
                    'id'      => 'apft_people_columns',
                    'title'   => __( 'Column guide', 'ap-family-trees' ),
                    'content' => '<p><strong>' . esc_html__( 'ID', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Internal database record number. Not shown on the public site.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Name', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Full name as stored in the GEDCOM file. Surname appears in brackets per GEDCOM convention.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Sex', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'M = Male, F = Female, U = Unknown or not recorded.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Born', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Birth date as recorded in the GEDCOM. May be approximate (ABT), estimated (EST), before (BEF), or after (AFT) a given year. Blank means no birth date was recorded.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Died', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Death date from the GEDCOM. Blank for living persons or where no death date exists in the source data.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Living', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Yes means this person is flagged as potentially living and their personal details are hidden on the public tree. The flag is set automatically based on the living person year cutoff in Options, and can be toggled manually in the member edit form.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'GEDCOM ref', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'The unique person identifier from the source GEDCOM file (e.g. I0045). Used internally to link family relationships. Also shown in the Reference section of the member edit form.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Actions', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Edit opens the member edit form where you can correct names, dates, places, flags, and the profile photo. Delete permanently removes this person record from the database.', 'ap-family-trees' ) . '</p>',
                ) );
                $screen->set_help_sidebar( $sidebar );
                break;
            // ── All Families ─────────────────────────────────────────────────────
            case 'apft-families':
                $screen->add_help_tab( array(
                    'id'      => 'apft_families_overview',
                    'title'   => __( 'Overview', 'ap-family-trees' ),
                    'content' => '<p>' . esc_html__( 'This page lists every family unit in the selected tree. A family record represents the relationship between two parents and their children. Family records are created from the FAM records in your GEDCOM file.', 'ap-family-trees' ) . '</p>' . '<p>' . esc_html__( 'Family records do not hold the full details of each parent - they link to individual member records. A person may appear as a spouse in multiple families (blended families, remarriages) and as a child in one family.', 'ap-family-trees' ) . '</p>',
                ) );
                $screen->add_help_tab( array(
                    'id'      => 'apft_families_columns',
                    'title'   => __( 'Column guide', 'ap-family-trees' ),
                    'content' => '<p><strong>' . esc_html__( 'ID', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Internal database record number. Not shown on the public site.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Husband (personID)', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'The GEDCOM reference of the husband or first parent (e.g. I0045). This links to the corresponding member record. Blank means the GEDCOM source did not record a husband for this family.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Wife (personID)', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'The GEDCOM reference of the wife or second parent. Blank if not recorded.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Married', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Marriage date from the GEDCOM file. Blank means no marriage date was recorded in the source data. The family record still links parents and children even with no marriage date.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'GEDCOM ref', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'The unique family identifier from the source GEDCOM file (e.g. F0012). Used internally to link children to their parents.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Actions', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Delete permanently removes this family record. Deleting a family does not delete the individual member records for the parents or children.', 'ap-family-trees' ) . '</p>',
                ) );
                $screen->set_help_sidebar( $sidebar );
                break;
            // ── All Charts ───────────────────────────────────────────────────────
            case 'apft-charts':
                $screen->add_help_tab( array(
                    'id'      => 'apft_charts_overview',
                    'title'   => __( 'Overview', 'ap-family-trees' ),
                    'content' => '<p>' . esc_html__( 'Charts are interactive family tree visualisations that you embed on any WordPress page or post using a shortcode. Each chart is saved with its own settings: the tree it displays, the root person, chart style, name and date formats, and display options.', 'ap-family-trees' ) . '</p>' . '<p>' . esc_html__( 'You can create as many charts as you like from the same tree, each with different settings. For example, one chart showing the full tree and a second starting from a different ancestor.', 'ap-family-trees' ) . '</p>' . '<p>' . esc_html__( 'To display a chart: copy its shortcode and paste it into any page, post, or widget area that supports blocks or classic editor shortcodes.', 'ap-family-trees' ) . '</p>',
                ) );
                $screen->add_help_tab( array(
                    'id'      => 'apft_charts_columns',
                    'title'   => __( 'Column guide', 'ap-family-trees' ),
                    'content' => '<p><strong>' . esc_html__( 'ID', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Internal chart record number, also used in the shortcode.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Tree', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'The GEDCOM tree this chart displays.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Style', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'The chart layout (e.g. Descendant). Different styles arrange the tree differently. More styles may be added in future versions.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Shortcode', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Copy and paste this into any page or post to display the chart. The ID in the shortcode matches the chart ID column.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Actions', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Edit opens the chart settings form. Delete removes the chart record permanently. Any page with the deleted chart\'s shortcode will show a not-found message.', 'ap-family-trees' ) . '</p>',
                ) );
                $screen->set_help_sidebar( $sidebar );
                break;
            // ── Migration Tools ──────────────────────────────────────────────────
            case 'apft-migrate':
                $screen->add_help_tab( array(
                    'id'      => 'apft_migrate_overview',
                    'title'   => __( 'Overview', 'ap-family-trees' ),
                    'content' => '<p>' . esc_html__( 'Migration Tools moves data from other WordPress genealogy plugins into AP Family Trees. All migrations are non-destructive - source data is read but never modified or deleted.', 'ap-family-trees' ) . '</p>' . '<p>' . esc_html__( 'Each card on this page represents a supported source plugin. A detection badge shows whether that plugin\'s data exists on this site.', 'ap-family-trees' ) . '</p>',
                ) );
                $screen->add_help_tab( array(
                    'id'      => 'apft_migrate_sources',
                    'title'   => __( 'Migration sources', 'ap-family-trees' ),
                    'content' => '<p><strong>' . esc_html__( 'TreePress', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Migrates members, families, and charts from TreePress custom post types. TreePress must still be installed (active or inactive) for the migration tool to detect its data.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Genealogical Tree', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Migration tool in development. Users with the Pro version can export a GEDCOM file and import it into AP Family Trees in the meantime.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'TNG and GedShow', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'These plugins work with GEDCOM files directly. Export a GEDCOM from the source software and import it into AP Family Trees - no migration tool needed.', 'ap-family-trees' ) . '</p>',
                ) );
                $screen->set_help_sidebar( $sidebar );
                break;
            // u2500u2500 Custom Fields u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500u2500
            case 'apft-custom-fields':
                // end premium-only block
                break;
            // ── Options ──────────────────────────────────────────────────────────
            case 'apft-options':
                $screen->add_help_tab( array(
                    'id'      => 'apft_options_overview',
                    'title'   => __( 'Overview', 'ap-family-trees' ),
                    'content' => '<p>' . esc_html__( 'Site-wide settings that apply to all trees and charts. Individual chart settings (root person, style, date format, etc.) are set per chart on the All Charts page.', 'ap-family-trees' ) . '</p>',
                ) );
                $screen->add_help_tab( array(
                    'id'      => 'apft_options_settings',
                    'title'   => __( 'Settings guide', 'ap-family-trees' ),
                    'content' => '<p><strong>' . esc_html__( 'Show profile thumbnails in tree', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'When enabled, a profile photo appears in each person box on the chart if one has been uploaded. Photos are added via the member edit form.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Thumbnail size', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Controls the pixel dimensions of profile photos shown in the tree chart boxes.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Living person year cutoff', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'Any person born within this many years of today is automatically flagged as potentially living. Living persons have their personal details hidden on the public-facing tree. Default is 100 years. The flag can also be set manually per person in the member edit form.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Mark new imports as private by default', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'When enabled, every person imported from a GEDCOM file is marked private until you explicitly make them public. Useful if you want to review records before publishing.', 'ap-family-trees' ) . '</p>' . '<p><strong>' . esc_html__( 'Shortcodes', 'ap-family-trees' ) . '</strong> &mdash; ' . esc_html__( 'The shortcode reference at the bottom of the Options page lists all available shortcodes. The most common is the chart shortcode generated automatically on the All Charts page.', 'ap-family-trees' ) . '</p>',
                ) );
                $screen->set_help_sidebar( $sidebar );
                break;
        }
    }

    /**
     * Inject the brand header on Freemius-managed pages (Account, Contact, Upgrade).
     *
     * Freemius renders these pages itself so we cannot use require_once in a partial.
     * admin_notices fires inside #wpbody-content before the Freemius .wrap, which
     * gives us a consistent branded header above their content.
     *
     * @return void
     */
    public function add_freemius_brand_header() {
        $screen = get_current_screen();
        if ( !$screen ) {
            return;
        }
        // Match on the stable page slug, not the locale-dependent screen-id prefix
        // (see register_help_tabs()) - otherwise this never fired on translated admins.
        $apft_page = ( false !== strpos( $screen->id, '_page_' ) ? substr( $screen->id, strpos( $screen->id, '_page_' ) + 6 ) : $screen->id );
        $apft_freemius_screens = array('apft-account', 'apft-contact', 'apft-pricing');
        if ( !in_array( $apft_page, $apft_freemius_screens, true ) ) {
            return;
        }
        echo '<div class="apft-freemius-header">';
        require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php';
        echo '</div>';
    }

    /**
     * Is the current admin screen an AncestorPress page (or the dashboard)?
     * Plugin admin assets (Select2, admin CSS/JS, media) are gated to these so
     * they never load on other plugins' admin pages. Loading our Select2 copy
     * globally clashed with plugins that bundle their own (e.g. Advanced Custom
     * Fields - "No select2/compat/dropdownCss", breaking its field editor).
     *
     * @return bool
     */
    private function is_apft_admin_screen() {
        $screen = get_current_screen();
        return $screen && ('dashboard' === $screen->id || str_contains( $screen->id, 'apft' ));
    }

    public function enqueue_styles() {
        if ( !$this->is_apft_admin_screen() ) {
            return;
        }
        wp_enqueue_style(
            $this->plugin_name . '-select2',
            APFT_URL . 'admin/css/select2.min.css',
            array('wp-jquery-ui-dialog'),
            $this->version,
            'all'
        );
        wp_enqueue_style(
            $this->plugin_name,
            APFT_URL . 'admin/css/apft-admin.css',
            array('wp-jquery-ui-dialog', $this->plugin_name . '-select2'),
            $this->version,
            'all'
        );
    }

    /**
     * Enqueue brand CSS only on AncestorPress admin pages.
     *
     * @return void
     */
    public function enqueue_brand_styles() {
        $screen = get_current_screen();
        if ( !$screen ) {
            return;
        }
        $apft_is_our_page = 'dashboard' === $screen->id || str_contains( $screen->id, 'apft' ) || str_contains( $screen->id, 'apft-' );
        if ( !$apft_is_our_page ) {
            return;
        }
        // No remote fonts: the brand stylesheet's font stacks fall back to
        // bundled system faces (Georgia serif / system sans).
        wp_enqueue_style(
            $this->plugin_name . '-brand',
            APFT_URL . 'admin/css/apft-admin-brand.css',
            array($this->plugin_name),
            (string) filemtime( APFT_DIR . 'admin/css/apft-admin-brand.css' ),
            'all'
        );
    }

    /**
     * Enqueue admin scripts.
     *
     * @return void
     */
    public function enqueue_scripts() {
        if ( !$this->is_apft_admin_screen() ) {
            return;
        }
        wp_enqueue_script(
            $this->plugin_name . '-select2',
            APFT_URL . 'admin/js/select2.min.js',
            array('jquery'),
            $this->version,
            false
        );
        wp_enqueue_script(
            $this->plugin_name,
            APFT_URL . 'admin/js/apft-admin.js',
            array('jquery', 'jquery-ui-dialog', $this->plugin_name . '-select2'),
            (string) filemtime( APFT_DIR . 'admin/js/apft-admin.js' ),
            true
        );
        // Localise JS data needed by apft-admin.js.
        wp_localize_script( $this->plugin_name, 'apftAdmin', array(
            'ajax_url'           => admin_url( 'admin-ajax.php' ),
            'nonce'              => wp_create_nonce( 'apft_admin_nonce' ),
            'import_nonce'       => wp_create_nonce( 'apft_import_nonce' ),
            'trees_url'          => admin_url( 'admin.php?page=apft-trees' ),
            'selectPhotoTitle'   => __( 'Select Profile Photo', 'ap-family-trees' ),
            'selectPhotoButton'  => __( 'Use This Photo', 'ap-family-trees' ),
            'captionPlaceholder' => __( 'Caption (optional)', 'ap-family-trees' ),
            'primaryLabel'       => __( 'Primary', 'ap-family-trees' ),
            'importStrings'      => array(
                'selectFile'    => __( 'Please select a GEDCOM file.', 'ap-family-trees' ),
                'importing'     => __( 'Importing... this may take a moment for large trees.', 'ap-family-trees' ),
                'viewTrees'     => __( 'View trees', 'ap-family-trees' ),
                'failed'        => __( 'Import failed.', 'ap-family-trees' ),
                'requestFailed' => __( 'Request failed. Please try again.', 'ap-family-trees' ),
            ),
        ) );
        // Enqueue WP Media Library on all AncestorPress admin pages.
        // Kept unconditional: the page/action URL check proved unreliable across
        // different WordPress routing contexts. The overhead is negligible.
        wp_enqueue_media();
    }

    /**
     * Add apft-admin body class on AncestorPress plugin pages.
     *
     * @param  string $classes Existing body classes.
     * @return string
     */
    public function add_admin_body_class( $classes ) {
        $screen = get_current_screen();
        if ( !$screen ) {
            return $classes;
        }
        if ( str_contains( $screen->id, 'apft' ) || str_contains( $screen->id, 'apft-' ) ) {
            $classes .= ' apft-admin';
        }
        return $classes;
    }

    // ── Admin menu ────────────────────────────────────────────────────────────
    /**
     * Register the AncestorPress admin menu.
     *
     * @return void
     */
    public function admin_menu() {
        // Sidebar menu icon: the official AncestorPress mark with white strokes
        // so it displays correctly on the dark WordPress admin sidebar.
        $svg_icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256">' . '<line x1="128" y1="82" x2="128" y2="128" stroke="#fff" stroke-width="14" stroke-linecap="round"/>' . '<line x1="60" y1="128" x2="196" y2="128" stroke="#fff" stroke-width="14" stroke-linecap="round"/>' . '<line x1="60" y1="128" x2="60" y2="174" stroke="#fff" stroke-width="14" stroke-linecap="round"/>' . '<line x1="128" y1="128" x2="128" y2="174" stroke="#fff" stroke-width="14" stroke-linecap="round"/>' . '<line x1="196" y1="128" x2="196" y2="174" stroke="#fff" stroke-width="14" stroke-linecap="round"/>' . '<circle cx="128" cy="56" r="19" fill="none" stroke="#fff" stroke-width="14"/>' . '<circle cx="60" cy="200" r="19" fill="none" stroke="#fff" stroke-width="14"/>' . '<circle cx="128" cy="200" r="19" fill="none" stroke="#fff" stroke-width="14"/>' . '<circle cx="196" cy="200" r="19" fill="none" stroke="#fff" stroke-width="14"/>' . '</svg>' );
        add_menu_page(
            __( 'AP Family Trees', 'ap-family-trees' ),
            __( 'AP Family Trees', 'ap-family-trees' ),
            'manage_options',
            'apft',
            array($this, 'page_dashboard'),
            $svg_icon,
            30
        );
        add_submenu_page(
            'apft',
            __( 'Dashboard', 'ap-family-trees' ),
            __( 'Dashboard', 'ap-family-trees' ),
            'manage_options',
            'apft',
            array($this, 'page_dashboard')
        );
        add_submenu_page(
            'apft',
            __( 'Lineages', 'ap-family-trees' ),
            __( 'Lineages', 'ap-family-trees' ),
            'manage_options',
            'apft-trees',
            array($this, 'page_trees')
        );
        add_submenu_page(
            'apft',
            __( 'All Members', 'ap-family-trees' ),
            __( 'All Members', 'ap-family-trees' ),
            'manage_options',
            'apft-people',
            array($this, 'page_people')
        );
        add_submenu_page(
            'apft',
            __( 'Family Groups', 'ap-family-trees' ),
            __( 'Family Groups', 'ap-family-trees' ),
            'manage_options',
            'apft-families',
            array($this, 'page_families')
        );
        add_submenu_page(
            'apft',
            __( 'All Charts', 'ap-family-trees' ),
            __( 'All Charts', 'ap-family-trees' ),
            'manage_options',
            'apft-charts',
            array($this, 'page_charts')
        );
        // Import and Export moved into Migration Tools (apft-migrate) as tabs.
        add_submenu_page(
            'apft',
            __( 'Migration Tools', 'ap-family-trees' ),
            __( 'Migration Tools', 'ap-family-trees' ),
            'manage_options',
            'apft-migrate',
            array($this, 'page_migrate')
        );
        add_submenu_page(
            'apft',
            __( 'Options', 'ap-family-trees' ),
            __( 'Options', 'ap-family-trees' ),
            'manage_options',
            'apft-options',
            array($this, 'page_options')
        );
        /**
         * Submenu pages contributed by other components of this plugin.
         *
         * A FILTER, not an action: an action receives the array by value, so a
         * listener could not add to it. Each entry is an associative array of
         * page_title, menu_title, capability, menu_slug and callback. This is the
         * seam the Support Copilot registers its Support screen through, so no
         * knowledge of the copilot lives in this class.
         *
         * @param array $pages Submenu page definitions.
         */
        $apft_extra_pages = apply_filters( 'apft_admin_submenu_pages', array() );
        foreach ( (array) $apft_extra_pages as $apft_extra_page ) {
            if ( empty( $apft_extra_page['menu_slug'] ) || empty( $apft_extra_page['callback'] ) ) {
                continue;
            }
            add_submenu_page(
                'apft',
                (string) ($apft_extra_page['page_title'] ?? ''),
                (string) ($apft_extra_page['menu_title'] ?? ''),
                (string) ($apft_extra_page['capability'] ?? 'manage_options'),
                (string) $apft_extra_page['menu_slug'],
                $apft_extra_page['callback']
            );
        }
        // NOTE: Account tab is provided by Freemius (slug: apft-account).
        // Do not register a second apft-account submenu or two Account entries appear.
    }

    // ── Admin pages ───────────────────────────────────────────────────────────
    /**
     * Dashboard page.
     *
     * @return void
     */
    public function page_dashboard() {
        $trees = \AncestorPress\Core\Trees_Table::get_all();
        $summary = array();
        foreach ( $trees as $tree ) {
            $summary[] = array(
                'tree'     => $tree,
                'people'   => \AncestorPress\Core\People_Table::count_by_tree( $tree->gedcom ),
                'families' => \AncestorPress\Core\Families_Table::count_by_tree( $tree->gedcom ),
            );
        }
        require_once APFT_DIR . 'admin/partials/apft-admin-display.php';
    }

    /**
     * Trees list page.
     *
     * @return void
     */
    public function page_trees() {
        // ── Create empty lineage action ───────────────────────────────────────────
        if ( isset( $_GET['action'] ) && 'create' === $_GET['action'] ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $this->page_lineage_create();
            return;
        }
        // Handle delete action.
        if ( isset( $_GET['action'] ) && 'delete' === $_GET['action'] && isset( $_GET['tree'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            check_admin_referer( 'apft_delete_tree' );
            $gedcom = sanitize_text_field( wp_unslash( $_GET['tree'] ) );
            \AncestorPress\Core\Trees_Table::delete_by_gedcom( $gedcom );
            wp_safe_redirect( admin_url( 'admin.php?page=apft-trees&deleted=1' ) );
            exit;
        }
        $trees = \AncestorPress\Core\Trees_Table::get_all();
        $is_pro = false;
        $summary = array();
        foreach ( $trees as $tree ) {
            $summary[] = array(
                'tree'     => $tree,
                'people'   => \AncestorPress\Core\People_Table::count_by_tree( $tree->gedcom ),
                'families' => \AncestorPress\Core\Families_Table::count_by_tree( $tree->gedcom ),
            );
        }
        require_once APFT_DIR . 'admin/partials/apft-admin-trees.php';
    }

    /**
     * People list page.
     *
     * @return void
     */
    public function page_people() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading URL param for routing only.
        $apft_action = ( isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '' );
        // Route: toggle_private - one-click privacy toggle from All Members list.
        if ( 'toggle_private' === $apft_action && isset( $_GET['id'] ) ) {
            $apft_tp_id = absint( wp_unslash( $_GET['id'] ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ( $apft_tp_id && check_admin_referer( 'apft_toggle_private_' . $apft_tp_id ) ) {
                $apft_tp_person = \AncestorPress\Core\People_Table::get( $apft_tp_id );
                if ( $apft_tp_person ) {
                    $apft_new_priv = ( empty( $apft_tp_person->private ) ? 1 : 0 );
                    \AncestorPress\Core\People_Table::update( $apft_tp_id, array(
                        'private' => $apft_new_priv,
                    ) );
                }
            }
            wp_safe_redirect( admin_url( 'admin.php?page=apft-people&toggled=1' ) );
            exit;
        }
        // Route: delete.
        if ( 'delete' === $apft_action && isset( $_GET['id'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            check_admin_referer( 'apft_delete_person' );
            \AncestorPress\Core\People_Table::delete_cascade( absint( wp_unslash( $_GET['id'] ) ) );
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- integer cast.
            wp_safe_redirect( admin_url( 'admin.php?page=apft-people&deleted=1' ) );
            exit;
        }
        // Route: edit (GET display or POST save).
        if ( 'edit' === $apft_action ) {
            $this->page_member_edit();
            return;
        }
        // Route: add new member.
        if ( 'add' === $apft_action ) {
            $this->page_member_add();
            return;
        }
        // Default: members list.
        $gedcom = ( isset( $_GET['tree'] ) ? sanitize_text_field( wp_unslash( $_GET['tree'] ) ) : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $search = ( isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $trees = \AncestorPress\Core\Trees_Table::get_all();
        $people = array();
        // Auto-select the tree when only one exists so members show immediately.
        if ( !$gedcom && 1 === count( $trees ) ) {
            $gedcom = $trees[0]->gedcom;
        }
        if ( $gedcom ) {
            $people = \AncestorPress\Core\People_Table::get_by_tree( $gedcom, array(
                'include_living' => true,
                'orderby'        => 'lastname',
                'search'         => $search,
            ) );
        }
        require_once APFT_DIR . 'admin/partials/apft-admin-member-info.php';
    }

    /**
     * Member edit page: display form and handle save.
     *
     * Routed from page_people() when action=edit is present in the URL.
     * Handles both GET (display form) and POST (save changes).
     *
     * @since  2.0.0
     * @return void
     */
    private function page_member_edit() {
        if ( !current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to edit members.', 'ap-family-trees' ) );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- id is read below with nonce check on POST.
        $person_id = ( isset( $_REQUEST['id'] ) ? absint( wp_unslash( $_REQUEST['id'] ) ) : 0 );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- integer cast.
        if ( !$person_id ) {
            wp_die( esc_html__( 'Invalid member ID.', 'ap-family-trees' ) );
        }
        $person = \AncestorPress\Core\People_Table::get( $person_id );
        if ( !$person ) {
            wp_die( esc_html__( 'Member not found.', 'ap-family-trees' ) );
        }
        // Handle POST save.
        if ( isset( $_POST['apft_save_member'] ) ) {
            check_admin_referer( 'apft_save_member_' . $person_id );
            // Sanitize all editable fields.
            $apft_post = ( isset( $_POST['apft'] ) && is_array( $_POST['apft'] ) ? wp_unslash( $_POST['apft'] ) : array() );
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field sanitized individually below. // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized field by field below.
            $new_lastname = sanitize_text_field( wp_unslash( $apft_post['lastname'] ?? '' ) );
            $update_data = array(
                'firstname'      => sanitize_text_field( wp_unslash( $apft_post['firstname'] ?? '' ) ),
                'lastname'       => $new_lastname,
                'lnprefix'       => sanitize_text_field( wp_unslash( $apft_post['lnprefix'] ?? '' ) ),
                'title'          => sanitize_text_field( wp_unslash( $apft_post['title'] ?? '' ) ),
                'nickname'       => sanitize_text_field( wp_unslash( $apft_post['nickname'] ?? '' ) ),
                'suffix'         => sanitize_text_field( wp_unslash( $apft_post['suffix'] ?? '' ) ),
                'sex'            => ( in_array( wp_unslash( $apft_post['sex'] ?? 'U' ), array('M', 'F', 'U'), true ) ? wp_unslash( $apft_post['sex'] ) : 'U' ),
                'living'         => ( isset( $apft_post['living'] ) ? 1 : 0 ),
                'private'        => ( isset( $apft_post['private'] ) ? 1 : 0 ),
                'birthdate'      => sanitize_text_field( wp_unslash( $apft_post['birthdate'] ?? '' ) ),
                'birthdatetr'    => \AncestorPress\Core\Tables::normalise_date( sanitize_text_field( wp_unslash( $apft_post['birthdate'] ?? '' ) ) ),
                'birthplace'     => sanitize_text_field( wp_unslash( $apft_post['birthplace'] ?? '' ) ),
                'altbirthdate'   => sanitize_text_field( wp_unslash( $apft_post['altbirthdate'] ?? '' ) ),
                'altbirthdatetr' => \AncestorPress\Core\Tables::normalise_date( sanitize_text_field( wp_unslash( $apft_post['altbirthdate'] ?? '' ) ) ),
                'altbirthplace'  => sanitize_text_field( wp_unslash( $apft_post['altbirthplace'] ?? '' ) ),
                'deathdate'      => sanitize_text_field( wp_unslash( $apft_post['deathdate'] ?? '' ) ),
                'deathdatetr'    => \AncestorPress\Core\Tables::normalise_date( sanitize_text_field( wp_unslash( $apft_post['deathdate'] ?? '' ) ) ),
                'deathplace'     => sanitize_text_field( wp_unslash( $apft_post['deathplace'] ?? '' ) ),
                'burialdate'     => sanitize_text_field( wp_unslash( $apft_post['burialdate'] ?? '' ) ),
                'burialdatetr'   => \AncestorPress\Core\Tables::normalise_date( sanitize_text_field( wp_unslash( $apft_post['burialdate'] ?? '' ) ) ),
                'burialplace'    => sanitize_text_field( wp_unslash( $apft_post['burialplace'] ?? '' ) ),
                'burialtype'     => ( '' !== ($apft_post['burialtype'] ?? '') ? absint( wp_unslash( $apft_post['burialtype'] ) ) : null ),
                'baptdate'       => sanitize_text_field( wp_unslash( $apft_post['baptdate'] ?? '' ) ),
                'baptdatetr'     => \AncestorPress\Core\Tables::normalise_date( sanitize_text_field( wp_unslash( $apft_post['baptdate'] ?? '' ) ) ),
                'baptplace'      => sanitize_text_field( wp_unslash( $apft_post['baptplace'] ?? '' ) ),
                'confdate'       => sanitize_text_field( wp_unslash( $apft_post['confdate'] ?? '' ) ),
                'confdatetr'     => \AncestorPress\Core\Tables::normalise_date( sanitize_text_field( wp_unslash( $apft_post['confdate'] ?? '' ) ) ),
                'confplace'      => sanitize_text_field( wp_unslash( $apft_post['confplace'] ?? '' ) ),
                'branch'         => sanitize_text_field( wp_unslash( $apft_post['branch'] ?? '' ) ),
                'metaphone'      => metaphone( $new_lastname ),
            );
            \AncestorPress\Core\People_Table::update( $person_id, $update_data );
            // Handle gallery images - supports multiple photos with captions.
            $gallery_items = ( isset( $_POST['apft_gallery'] ) && is_array( $_POST['apft_gallery'] ) ? wp_unslash( $_POST['apft_gallery'] ) : array() );
            $existing_images = \AncestorPress\Core\Profile_Images_Table::get_all_for_person( $person->gedcom, $person->personID );
            $existing_ids = array_map( 'intval', array_column( (array) $existing_images, 'id' ) );
            $submitted_ids = array();
            foreach ( $gallery_items as $position => $item ) {
                $url = esc_url_raw( wp_unslash( $item['url'] ?? '' ) );
                $caption = sanitize_text_field( wp_unslash( $item['caption'] ?? '' ) );
                $id = absint( $item['id'] ?? 0 );
                if ( !$url ) {
                    continue;
                }
                if ( $id && in_array( $id, $existing_ids, true ) ) {
                    \AncestorPress\Core\Profile_Images_Table::update_item(
                        $id,
                        $url,
                        $caption,
                        $position
                    );
                    $submitted_ids[] = $id;
                } else {
                    \AncestorPress\Core\Profile_Images_Table::insert( array(
                        'gedcom'     => $person->gedcom,
                        'personID'   => $person->personID,
                        'url'        => $url,
                        'caption'    => $caption,
                        'sort_order' => $position,
                    ) );
                }
            }
            // Delete images removed by the user.
            foreach ( $existing_ids as $eid ) {
                if ( !in_array( $eid, $submitted_ids, true ) ) {
                    \AncestorPress\Core\Profile_Images_Table::delete_by_id( $eid );
                }
            }
            wp_safe_redirect( add_query_arg( array(
                'page'    => 'apft-people',
                'action'  => 'edit',
                'id'      => $person_id,
                'updated' => '1',
            ), admin_url( 'admin.php' ) ) );
            exit;
        }
        // Display the edit form.
        $image = \AncestorPress\Core\Profile_Images_Table::get_primary( $person->gedcom, $person->personID );
        $images = \AncestorPress\Core\Profile_Images_Table::get_all_for_person( $person->gedcom, $person->personID );
        $back_url = add_query_arg( array(
            'page' => 'apft-people',
            'tree' => $person->gedcom,
        ), admin_url( 'admin.php' ) );
        // Build the public profile URL for the "View Profile" button.
        $apft_profile_page_id = (int) get_option( 'apft_profile_page_id', 0 );
        $apft_profile_base = ( $apft_profile_page_id && get_post_status( $apft_profile_page_id ) === 'publish' ? get_permalink( $apft_profile_page_id ) : home_url( '/' ) );
        $view_profile_url = add_query_arg( array(
            'apft_person' => rawurlencode( $person->personID ),
            'apft_tree'   => rawurlencode( $person->gedcom ),
        ), $apft_profile_base );
        // Load family relationships for the panel.
        $apft_rel = $this->apft_get_family_relations( $person );
        $apft_family_nonce = wp_create_nonce( 'apft_family_' . $person->id );
        require_once APFT_DIR . 'admin/partials/apft-admin-member-edit.php';
    }

    /**
     * Create Lineage page — routed from page_trees() when action=create.
     * Creates a named empty tree record (no GEDCOM required).
     *
     * @return void
     */
    private function page_lineage_create() {
        $error = null;
        if ( isset( $_POST['apft_create_lineage'] ) ) {
            check_admin_referer( 'apft_create_lineage', 'apft_create_lineage_nonce' );
            $name = ( isset( $_POST['apft_lineage_name'] ) ? sanitize_text_field( wp_unslash( $_POST['apft_lineage_name'] ) ) : '' );
            if ( !$name ) {
                $error = __( 'Please enter a name for this lineage.', 'ap-family-trees' );
            } else {
                // Generate a unique slug from the name.
                $slug = sanitize_title( $name );
                if ( !$slug ) {
                    $slug = 'lineage-' . time();
                }
                // Ensure slug uniqueness — append counter if needed.
                $base = $slug;
                $i = 1;
                while ( \AncestorPress\Core\Trees_Table::get_by_gedcom( $slug ) ) {
                    $slug = $base . '-' . $i;
                    ++$i;
                }
                $insert = \AncestorPress\Core\Trees_Table::insert( array(
                    'gedcom'   => $slug,
                    'treename' => $name,
                ) );
                if ( $insert ) {
                    wp_safe_redirect( admin_url( 'admin.php?page=apft-trees&created=1' ) );
                    exit;
                } else {
                    $error = __( 'Could not create the lineage. Please try again.', 'ap-family-trees' );
                }
            }
        }
        require_once APFT_DIR . 'admin/partials/apft-admin-lineage-create.php';
    }

    /**
     * Families list page.
     *
     * @return void
     */
    public function page_families() {
        // ── Delete action ─────────────────────────────────────────────────────────
        if ( isset( $_GET['action'] ) && 'delete' === $_GET['action'] && isset( $_GET['id'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            check_admin_referer( 'apft_delete_family' );
            \AncestorPress\Core\Families_Table::delete_cascade( absint( wp_unslash( $_GET['id'] ) ) );
            wp_safe_redirect( admin_url( 'admin.php?page=apft-families&deleted=1' ) );
            exit;
        }
        // ── Add action ─────────────────────────────────────────────────────────────
        if ( isset( $_GET['action'] ) && 'add' === $_GET['action'] ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $this->page_family_add();
            return;
        }
        $gedcom = ( isset( $_GET['tree'] ) ? sanitize_text_field( wp_unslash( $_GET['tree'] ) ) : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $trees = \AncestorPress\Core\Trees_Table::get_all();
        $families = array();
        // Auto-select the tree when only one exists so families show immediately.
        if ( !$gedcom && 1 === count( $trees ) ) {
            $gedcom = $trees[0]->gedcom;
        }
        if ( $gedcom ) {
            $families = \AncestorPress\Core\Families_Table::get_by_tree( $gedcom );
        }
        // Build a personID → display name map so the partial can show names
        // without N+1 queries. One extra query fetches all people for the tree.
        $people_names = array();
        if ( $gedcom && !empty( $families ) ) {
            $all_people = \AncestorPress\Core\People_Table::get_by_tree( $gedcom, array(
                'include_living' => true,
            ) );
            foreach ( $all_people as $apft_p ) {
                $apft_full = trim( ($apft_p->firstname ?? '') . ' ' . ($apft_p->lastname ?? '') );
                $people_names[$apft_p->personID] = ( $apft_full ?: $apft_p->personID );
            }
        }
        require_once APFT_DIR . 'admin/partials/apft-admin-family-info.php';
    }

    /**
     * Add Family page — routed from page_families() when action=add.
     *
     * @return void
     */
    private function page_family_add() {
        $trees = \AncestorPress\Core\Trees_Table::get_all();
        $selected_tree = ( isset( $_REQUEST['tree'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['tree'] ) ) : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $error = null;
        $people = array();
        // Auto-select when only one tree exists.
        if ( !$selected_tree && 1 === count( $trees ) ) {
            $selected_tree = $trees[0]->gedcom;
        }
        if ( $selected_tree ) {
            $people = \AncestorPress\Core\People_Table::get_by_tree( $selected_tree, array(
                'include_living' => true,
            ) );
        }
        // Handle form submission.
        if ( isset( $_POST['apft_add_family'] ) ) {
            check_admin_referer( 'apft_add_family', 'apft_add_family_nonce' );
            $selected_tree = ( isset( $_POST['tree'] ) ? sanitize_text_field( wp_unslash( $_POST['tree'] ) ) : '' );
            if ( !$selected_tree ) {
                $error = __( 'Please select a tree.', 'ap-family-trees' );
            } else {
                $husband = ( isset( $_POST['husband'] ) ? sanitize_text_field( wp_unslash( $_POST['husband'] ) ) : '' );
                $wife = ( isset( $_POST['wife'] ) ? sanitize_text_field( wp_unslash( $_POST['wife'] ) ) : '' );
                $married_date = ( isset( $_POST['married_date'] ) ? sanitize_text_field( wp_unslash( $_POST['married_date'] ) ) : '' );
                $married_place = ( isset( $_POST['married_place'] ) ? sanitize_text_field( wp_unslash( $_POST['married_place'] ) ) : '' );
                $family_id = \AncestorPress\Core\Families_Table::next_manual_id( $selected_tree );
                $insert = \AncestorPress\Core\Families_Table::insert( array(
                    'gedcom'     => $selected_tree,
                    'familyID'   => $family_id,
                    'husband'    => $husband,
                    'wife'       => $wife,
                    'marrdate'   => $married_date,
                    'marrdatetr' => ( '' !== $married_date ? \AncestorPress\Core\Tables::normalise_date( $married_date ) : null ),
                    'marrplace'  => $married_place,
                ) );
                if ( $insert ) {
                    wp_safe_redirect( admin_url( 'admin.php?page=apft-families&tree=' . rawurlencode( $selected_tree ) . '&added=1' ) );
                    exit;
                } else {
                    $error = __( 'Could not save the family record. Please try again.', 'ap-family-trees' );
                }
            }
            // Re-load people for re-render after error.
            $people = ( $selected_tree ? \AncestorPress\Core\People_Table::get_by_tree( $selected_tree, array(
                'include_living' => true,
            ) ) : array() );
        }
        require_once APFT_DIR . 'admin/partials/apft-admin-family-add.php';
    }

    /**
     * Charts list page.
     *
     * @return void
     */
    public function page_charts() {
        // Handle save - redirect after POST (PRG pattern) to prevent double-submit.
        if ( isset( $_POST['apft_chart_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['apft_chart_nonce'] ) ), 'apft_save_chart' ) ) {
            $saved = $this->handle_save_chart();
            $status = ( $saved ? 'saved' : 'error' );
            // For new charts $saved is the new insert ID; for updates it is true/false.
            $chart_id = ( isset( $_POST['chart_id'] ) ? absint( wp_unslash( $_POST['chart_id'] ) ) : 0 );
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            if ( !$chart_id && is_int( $saved ) && $saved > 0 ) {
                $chart_id = $saved;
                // new insert - use returned ID
            }
            $id_param = ( $chart_id ? '&id=' . $chart_id : '' );
            $extra_param = ( is_int( $saved ) && $saved > 0 && !isset( $_POST['chart_id'] ) ? '&new_id=' . $saved : '' );
            wp_safe_redirect( admin_url( 'admin.php?page=apft-charts&chart_status=' . $status . $id_param . $extra_param ) );
            exit;
        }
        // Handle delete.
        if ( isset( $_GET['action'] ) && 'delete' === $_GET['action'] && isset( $_GET['id'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            check_admin_referer( 'apft_delete_chart' );
            APFT_Charts_Table::delete( absint( wp_unslash( $_GET['id'] ) ) );
            wp_safe_redirect( admin_url( 'admin.php?page=apft-charts&deleted=1' ) );
            exit;
        }
        $edit_id = ( isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0 );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $chart = ( $edit_id ? APFT_Charts_Table::get( $edit_id ) : null );
        $trees = \AncestorPress\Core\Trees_Table::get_all();
        $charts = APFT_Charts_Table::get_all();
        require_once APFT_DIR . 'admin/partials/apft-admin-chart-settings.php';
    }

    /**
     * Validate and sanitize a chart type value.
     *
     * Accepts either a slug ('descendant') or a legacy numeric code (11).
     * Unknown values fall back to 'descendant'.
     *
     * @since  0.0.1
     * @param  string|int $raw Raw value from POST.
     * @return string          Validated slug.
     */
    private static function sanitize_chart_type( $raw ) {
        // Legacy numeric code - convert to slug if known, keep as string otherwise.
        if ( is_numeric( $raw ) ) {
            $slug = APFT_Chart_Types::get_slug_for_render_code( (int) $raw );
            $slug = ( $slug ?: 'descendant' );
        } else {
            $all = APFT_Chart_Types::get_all();
            $slug = ( isset( $all[$raw] ) ? $raw : 'descendant' );
        }
        // Enforce the licence tier server-side: never save a chart with a type
        // the current plan does not include. The admin dropdown only disables
        // locked options, which a crafted POST or DOM edit trivially bypasses.
        if ( !APFT_Chart_Types::is_available( $slug ) ) {
            return 'descendant';
        }
        return $slug;
    }

    /**
     * Save chart settings from the chart admin form.
     *
     * @return void
     */
    private static function sanitize_hex_colour( $val ) {
        $val = sanitize_text_field( wp_unslash( $val ) );
        if ( preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $val ) ) {
            return strtolower( $val );
        }
        return '';
    }

    /**
     * Build the chart appearance settings from POST.
     *
     * Gender colours are available in every edition. The wider appearance
     * customisation (backgrounds, borders, connector and text colours,
     * dimensions) is a Pro Plus feature: the tier is enforced server-side
     * here - like sanitize_chart_type() - so a crafted POST cannot store
     * values the current plan does not include; non-qualifying saves store
     * the brand defaults.
     *
     * @return array
     */
    private static function sanitize_appearance() {
        $appearance = array(
            'chartBg'    => '#F4F2EC',
            'boxBg'      => '#FFFFFF',
            'boxBorder'  => '#C8C4BA',
            'boxBorderW' => 1,
            'boxRadius'  => 4,
            'lineColor'  => '#9B9E9C',
            'lineW'      => 1,
            'nameColor'  => '#C4831A',
            'dateColor'  => '#6B6E6C',
            'genderM'    => ( self::sanitize_hex_colour( wp_unslash( $_POST['apft_app_gender_m'] ?? '' ) ) ?: '#5b8fcf' ),
            'genderF'    => ( self::sanitize_hex_colour( wp_unslash( $_POST['apft_app_gender_f'] ?? '' ) ) ?: '#c96a8a' ),
        );
        if ( apft_is_pro_plus() ) {
            $appearance['chartBg'] = ( self::sanitize_hex_colour( wp_unslash( $_POST['apft_app_chart_bg'] ?? '' ) ) ?: '#F4F2EC' );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via sanitize_hex_colour().
            $appearance['boxBg'] = ( self::sanitize_hex_colour( wp_unslash( $_POST['apft_app_box_bg'] ?? '' ) ) ?: '#FFFFFF' );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via sanitize_hex_colour().
            $appearance['boxBorder'] = ( self::sanitize_hex_colour( wp_unslash( $_POST['apft_app_box_bd'] ?? '' ) ) ?: '#C8C4BA' );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via sanitize_hex_colour().
            $appearance['boxBorderW'] = max( 1, min( 4, absint( $_POST['apft_app_box_bw'] ?? 1 ) ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $appearance['boxRadius'] = max( 0, min( 16, absint( $_POST['apft_app_box_rx'] ?? 4 ) ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $appearance['lineColor'] = ( self::sanitize_hex_colour( wp_unslash( $_POST['apft_app_line_col'] ?? '' ) ) ?: '#9B9E9C' );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via sanitize_hex_colour().
            $appearance['lineW'] = max( 1, min( 4, absint( $_POST['apft_app_line_w'] ?? 1 ) ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $appearance['nameColor'] = ( self::sanitize_hex_colour( wp_unslash( $_POST['apft_app_name_col'] ?? '' ) ) ?: '#C4831A' );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via sanitize_hex_colour().
            $appearance['dateColor'] = ( self::sanitize_hex_colour( wp_unslash( $_POST['apft_app_date_col'] ?? '' ) ) ?: '#6B6E6C' );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via sanitize_hex_colour().
            $apft_compact = sanitize_key( wp_unslash( $_POST['apft_app_compact'] ?? '' ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $appearance['compact'] = ( in_array( $apft_compact, array('compact', 'ultra'), true ) ? $apft_compact : 'comfortable' );
        }
        return $appearance;
    }

    private function handle_save_chart() {
        $id = ( isset( $_POST['chart_id'] ) ? absint( wp_unslash( $_POST['chart_id'] ) ) : 0 );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $gedcom = ( isset( $_POST['chart_gedcom'] ) ? sanitize_text_field( wp_unslash( $_POST['chart_gedcom'] ) ) : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $branch = ( isset( $_POST['chart_branch'] ) ? sanitize_text_field( wp_unslash( $_POST['chart_branch'] ) ) : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        // Collect settings from $_POST and sanitise.
        $settings = array(
            'chart_type'          => self::sanitize_chart_type( ( isset( $_POST['chart_type'] ) ? sanitize_key( wp_unslash( $_POST['chart_type'] ) ) : 'descendant' ) ),
            'root_id'             => ( isset( $_POST['root_id'] ) ? absint( wp_unslash( $_POST['root_id'] ) ) : 0 ),
            'group_id'            => ( isset( $_POST['group_id'] ) ? sanitize_text_field( wp_unslash( $_POST['group_id'] ) ) : '' ),
            'name_format'         => ( isset( $_POST['name_format'] ) ? sanitize_key( wp_unslash( $_POST['name_format'] ) ) : 'full' ),
            'date_format'         => ( isset( $_POST['date_format'] ) ? sanitize_key( wp_unslash( $_POST['date_format'] ) ) : 'full' ),
            'align'               => ( isset( $_POST['align'] ) ? sanitize_key( wp_unslash( $_POST['align'] ) ) : 'off' ),
            'thumb'               => array(
                'show' => ( isset( $_POST['thumb_show'] ) ? 'on' : 'off' ),
            ),
            'privacy'             => array(
                'show_spouse'          => ( isset( $_POST['show_spouse'] ) ? 'on' : 'off' ),
                'show_only_one_spouse' => ( isset( $_POST['show_only_one_spouse'] ) ? 'on' : 'off' ),
                'show_living_dates'    => ( isset( $_POST['show_living_dates'] ) ? 'on' : 'off' ),
                'preview_visitor'      => ( isset( $_POST['preview_visitor'] ) ? 'on' : '' ),
                'show_gender'          => ( isset( $_POST['show_gender'] ) ? 'on' : 'off' ),
            ),
            'box'                 => array(
                'enable_toolbar'   => ( isset( $_POST['enable_toolbar'] ) ? 'on' : 'off' ),
                'single_page_link' => ( isset( $_POST['single_page_link'] ) ? 'on' : 'off' ),
                'tree_nav_link'    => ( isset( $_POST['tree_nav_link'] ) ? 'on' : 'off' ),
            ),
            'show_controls'       => ( isset( $_POST['show_controls'] ) ? true : false ),
            'show_gen_control'    => ( isset( $_POST['show_gen_control'] ) ? true : false ),
            'show_export_control' => ( isset( $_POST['show_export_control'] ) ? true : false ),
            'appearance'          => self::sanitize_appearance(),
            'max_generations'     => ( isset( $_POST['max_generations'] ) ? absint( wp_unslash( $_POST['max_generations'] ) ) : 0 ),
            'excluded_ids'        => array_values( array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['apft_excluded_ids'] ?? '' ) ) ) ) ) ),
            'chart_padding'       => ( isset( $_POST['chart_padding'] ) ? (string) max( 0.0, min( 25.0, (float) sanitize_text_field( wp_unslash( $_POST['chart_padding'] ) ) ) ) : '2.5' ),
        );
        $data = array(
            'gedcom'      => $gedcom,
            'chart_title' => sanitize_text_field( wp_unslash( $_POST['chart_title'] ?? '' ) ),
            'settings'    => wp_json_encode( $settings ),
        );
        // Require a tree to be selected.
        if ( !$gedcom ) {
            return false;
        }
        // Store gedcom in settings too so shortcode can read it from saved chart.
        $settings['group_id'] = $gedcom;
        $data['settings'] = wp_json_encode( $settings );
        if ( $id ) {
            $result = APFT_Charts_Table::update( $id, $data );
        } else {
            $result = APFT_Charts_Table::insert( $data );
        }
        // Return the insert ID for new charts (int > 0), true for updates, false on failure.
        return $result;
    }

    /**
     * Does any saved chart ask for the per-box Profile link while no profile
     * page is configured? If so the link has nowhere to go and visitors cannot
     * open a member, which looks like a bug. Drives the onboarding notice.
     *
     * @return bool
     */
    private function profile_link_wanted_without_page() {
        // A configured/published profile page (or an auto-detected [apft-profile]
        // page) means the link resolves - nothing to warn about.
        if ( \APFT_Public::resolve_profile_page_id() > 0 ) {
            return false;
        }
        if ( !class_exists( 'APFT_Charts_Table' ) ) {
            return false;
        }
        $charts = APFT_Charts_Table::get_all();
        if ( empty( $charts ) ) {
            return false;
        }
        foreach ( $charts as $chart ) {
            $settings = json_decode( (string) ($chart->settings ?? ''), true );
            if ( !is_array( $settings ) || empty( $settings['box'] ) || !is_array( $settings['box'] ) ) {
                continue;
            }
            $box = $settings['box'];
            if ( isset( $box['enable_toolbar'], $box['single_page_link'] ) && 'on' === (string) $box['enable_toolbar'] && 'on' === (string) $box['single_page_link'] ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Admin notice on AP Family Trees screens: a chart wants the per-box Profile
     * link but no profile page exists, so clicking a member opens nothing. Offers
     * a one-click action to create (or adopt) the profile page. Also shows a brief
     * confirmation after that action. Hooked to admin_notices.
     *
     * @return void
     */
    public function maybe_profile_page_notice() {
        if ( !current_user_can( 'manage_options' ) ) {
            return;
        }
        $screen = get_current_screen();
        if ( !$screen || !str_contains( $screen->id, 'apft' ) ) {
            return;
        }
        // Confirmation after a create/adopt (read-only GET flag; no state change).
        $done = ( isset( $_GET['apft_profile_notice'] ) ? sanitize_key( wp_unslash( $_GET['apft_profile_notice'] ) ) : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( 'created' === $done || 'adopted' === $done ) {
            $page_id = (int) get_option( 'apft_profile_page_id', 0 );
            $link = ( $page_id ? get_permalink( $page_id ) : '' );
            ?>
			<div class="notice notice-success is-dismissible">
				<p>
					<?php 
            echo ( 'created' === $done ? esc_html__( 'Member profile page created and selected. The Profile links on your charts will now open it.', 'ap-family-trees' ) : esc_html__( 'Existing member profile page selected. The Profile links on your charts will now open it.', 'ap-family-trees' ) );
            if ( $link ) {
                echo ' <a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html__( 'View the page', 'ap-family-trees' ) . '</a>';
            }
            ?>
				</p>
			</div>
			<?php 
            return;
        }
        if ( 'error' === $done ) {
            ?>
			<div class="notice notice-error is-dismissible"><p><?php 
            esc_html_e( 'Could not create the profile page. Please create a page with the [apft-profile] shortcode manually under Pages, then select it in Options.', 'ap-family-trees' );
            ?></p></div>
			<?php 
            return;
        }
        if ( get_user_meta( get_current_user_id(), 'apft_profile_notice_dismissed', true ) ) {
            return;
        }
        if ( !$this->profile_link_wanted_without_page() ) {
            return;
        }
        $create_url = wp_nonce_url( admin_url( 'admin-post.php?action=apft_create_profile_page' ), 'apft_create_profile_page' );
        $dismiss_url = wp_nonce_url( admin_url( 'admin-post.php?action=apft_dismiss_profile_notice' ), 'apft_dismiss_profile_notice' );
        ?>
		<div class="notice notice-warning">
			<p>
				<strong><?php 
        esc_html_e( 'AP Family Trees:', 'ap-family-trees' );
        ?></strong>
				<?php 
        esc_html_e( 'One of your charts shows a "Profile" link on each person, but no member profile page has been set up yet — so clicking a person opens nothing. Create the profile page and the links will work.', 'ap-family-trees' );
        ?>
			</p>
			<p>
				<a class="button button-primary" href="<?php 
        echo esc_url( $create_url );
        ?>"><?php 
        esc_html_e( 'Create the profile page for me', 'ap-family-trees' );
        ?></a>
				<a class="button" href="<?php 
        echo esc_url( $dismiss_url );
        ?>"><?php 
        esc_html_e( 'Dismiss', 'ap-family-trees' );
        ?></a>
			</p>
		</div>
		<?php 
    }

    /**
     * admin_post handler: create (or adopt an existing) member profile page and
     * select it in Options. Hooked to admin_post_apft_create_profile_page.
     *
     * @return void
     */
    public function handle_create_profile_page() {
        check_admin_referer( 'apft_create_profile_page' );
        if ( !current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Permission denied.', 'ap-family-trees' ) );
        }
        $notice = 'created';
        $existing = \APFT_Public::resolve_profile_page_id();
        if ( $existing > 0 ) {
            // A profile page already exists (e.g. auto-detected) - adopt it.
            update_option( 'apft_profile_page_id', $existing );
            $notice = 'adopted';
        } else {
            $page_id = wp_insert_post( array(
                'post_title'   => __( 'Family Member', 'ap-family-trees' ),
                'post_content' => '[apft-profile]',
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ), true );
            if ( !$page_id || is_wp_error( $page_id ) ) {
                wp_safe_redirect( admin_url( 'admin.php?page=apft-options&apft_profile_notice=error' ) );
                exit;
            }
            update_option( 'apft_profile_page_id', (int) $page_id );
        }
        wp_safe_redirect( admin_url( 'admin.php?page=apft-options&apft_profile_notice=' . $notice ) );
        exit;
    }

    /**
     * admin_post handler: dismiss the profile-page onboarding notice for the
     * current user. Hooked to admin_post_apft_dismiss_profile_notice.
     *
     * @return void
     */
    public function handle_dismiss_profile_notice() {
        check_admin_referer( 'apft_dismiss_profile_notice' );
        if ( !current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Permission denied.', 'ap-family-trees' ) );
        }
        update_user_meta( get_current_user_id(), 'apft_profile_notice_dismissed', 1 );
        $back = wp_get_referer();
        wp_safe_redirect( ( $back ? $back : admin_url( 'admin.php?page=apft' ) ) );
        exit;
    }

    /**
     * Import page.
     *
     * @return void
     */
    public function page_import() {
        require_once APFT_DIR . 'admin/partials/apft-admin-import.php';
    }

    /**
     * Export page.
     *
     * @return void
     */
    public function page_export() {
        require_once APFT_DIR . 'admin/partials/apft-admin-export.php';
    }

    /**
     * Migration page (CPT → relational).
     *
     * @return void
     */
    public function page_migrate() {
        // Handle TreePress migration POST.
        if ( isset( $_POST['apft_run_migration'] ) && check_admin_referer( 'apft_run_migration' ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $result = APFT_Migrator::run();
            set_transient( 'apft_migration_result', $result, 60 );
            wp_safe_redirect( admin_url( 'admin.php?page=apft-migrate&tab=migrate&migrated=1' ) );
            exit;
        }
        // Determine active tab; default to import.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab param.
        $active_tab = ( isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'import' );
        $allowed_tabs = array('import', 'export', 'migrate');
        if ( !in_array( $active_tab, $allowed_tabs, true ) ) {
            $active_tab = 'import';
        }
        // Migrate-tab data (only queried when needed).
        $has_legacy = ( 'migrate' === $active_tab ? APFT_Migrator::has_legacy_data() : false );
        $treepress_summary = ( $has_legacy ? APFT_Migrator::legacy_summary() : array() );
        $result = get_transient( 'apft_migration_result' );
        if ( $result ) {
            delete_transient( 'apft_migration_result' );
        }
        require_once APFT_DIR . 'admin/partials/apft-admin-data-tools.php';
    }

    public function page_options() {
        // Handle save. All options are saved here in one place (the view partial
        // no longer runs its own second save handler).
        $apft_options_saved = false;
        if ( isset( $_POST['apft_options_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['apft_options_nonce'] ) ), 'apft_save_options' ) ) {
            update_option( 'apft_ft_show_thumbnail', ( isset( $_POST['show_thumbnail'] ) ? 1 : 0 ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            update_option( 'apft_ft_thumbnail_size', sanitize_text_field( wp_unslash( $_POST['thumbnail_size'] ?? 'thumbnail' ) ) );
            // Clamp to the form's documented 50-150 range: a 0 would silently
            // unflag every living person on the public site.
            $apft_cutoff = absint( wp_unslash( $_POST['living_year_cutoff'] ?? 100 ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $apft_cutoff = max( 50, min( 150, $apft_cutoff ) );
            update_option( 'apft_ft_living_year_cutoff', $apft_cutoff );
            update_option( 'apft_ft_private_default', ( isset( $_POST['private_default'] ) ? 1 : 0 ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            update_option( 'apft_show_credit', ( isset( $_POST['apft_show_credit'] ) ? 1 : 0 ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            update_option( 'apft_profile_page_id', absint( wp_unslash( $_POST['apft_profile_page_id'] ?? 0 ) ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $apft_options_saved = true;
        }
        require_once APFT_DIR . 'admin/partials/apft-admin-options.php';
    }

    /**
     * Account (Freemius) page.
     *
     * @return void
     */
    public function page_account() {
        require_once APFT_DIR . 'admin/partials/apft-admin-account.php';
    }

    // ── AJAX import handler ───────────────────────────────────────────────────
    /**
     * Ensure the protected GEDCOM import directory exists, is guarded against
     * direct web access, and is free of stale files from a prior failed import.
     *
     * @return string Absolute path to the import directory.
     */
    private function apft_prepare_import_dir() {
        global $wp_filesystem;
        if ( !function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        WP_Filesystem();
        $uploads = wp_upload_dir();
        $dir = trailingslashit( $uploads['basedir'] ) . 'apft-imports';
        if ( !is_dir( $dir ) ) {
            wp_mkdir_p( $dir );
        }
        if ( !$wp_filesystem ) {
            return $dir;
        }
        // Deny direct web access (Apache + IIS) and directory listing.
        $guards = array(
            '.htaccess'  => "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n",
            'web.config' => '<?xml version="1.0"?><configuration><system.webServer><authorization><deny users="*" /></authorization></system.webServer></configuration>',
            'index.php'  => "<?php\n// Silence is golden.\n",
        );
        foreach ( $guards as $fname => $contents ) {
            $fpath = trailingslashit( $dir ) . $fname;
            if ( !$wp_filesystem->exists( $fpath ) ) {
                $wp_filesystem->put_contents( $fpath, $contents, FS_CHMOD_FILE );
            }
        }
        // Sweep leftovers older than an hour (e.g. a file abandoned when a large
        // import hit the memory/time limit before cleanup could run).
        foreach ( (array) glob( trailingslashit( $dir ) . 'apft-gedcom-*' ) as $old ) {
            if ( is_file( $old ) && time() - (int) filemtime( $old ) > HOUR_IN_SECONDS ) {
                wp_delete_file( $old );
            }
        }
        return $dir;
    }

    /**
     * Handle GEDCOM file upload and import via AJAX.
     *
     * @return void
     */
    public function apft_import() {
        check_ajax_referer( 'apft_import_nonce', 'nonce' );
        if ( !current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array(
                'message' => __( 'Permission denied.', 'ap-family-trees' ),
            ) );
        }
        // Limit free users to one family group. Free behaviour is the default; the
        // premium override sits in a sole-condition if() so Freemius strips the whole
        // block - and with it the licence-gate token - from the free build. A ternary
        // here survives stripping and ships that token to WP.org, whose scanner greps
        // for it.
        $apft_can_import = count( \AncestorPress\Core\Trees_Table::get_all() ) === 0;
        if ( !$apft_can_import ) {
            wp_send_json_error( array(
                'message' => __( 'The free plan supports one family group. Upgrade to Pro to import additional families.', 'ap-family-trees' ),
            ) );
        }
        if ( empty( $_FILES['gedcom_file'] ) || empty( $_FILES['gedcom_file']['tmp_name'] ) ) {
            wp_send_json_error( array(
                'message' => __( 'No file uploaded.', 'ap-family-trees' ),
            ) );
        }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $uploaded_tmp = $_FILES['gedcom_file']['tmp_name'];
        $uploaded_name = ( isset( $_FILES['gedcom_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['gedcom_file']['name'] ) ) : 'upload.ged' );
        $ext = strtolower( pathinfo( $uploaded_name, PATHINFO_EXTENSION ) );
        // Accepted upload extensions. The default is plain GEDCOM.
        $apft_allowed_ext = array('ged', 'gedcom');
        $apft_archive_import = false;
        // Validate extension.
        if ( !in_array( $ext, $apft_allowed_ext, true ) ) {
            wp_send_json_error( array(
                'message' => __( 'Please upload a GEDCOM file (.ged or .gedcom).', 'ap-family-trees' ),
            ) );
        }
        // Verify this is a genuine PHP file upload (not a path traversal attack).
        if ( !is_uploaded_file( $uploaded_tmp ) ) {
            wp_send_json_error( array(
                'message' => __( 'Invalid file upload.', 'ap-family-trees' ),
            ) );
        }
        // Move the upload into a protected, non-web-accessible import directory
        // (uploaded GEDCOM files contain living-person PII and must not be
        // downloadable). This also sweeps any stale file left by a prior crash.
        if ( !function_exists( 'wp_handle_upload' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        $this->apft_prepare_import_dir();
        $apft_dir_filter = static function ( $dirs ) {
            $sub = '/apft-imports';
            $dirs['subdir'] = $sub;
            $dirs['path'] = $dirs['basedir'] . $sub;
            $dirs['url'] = $dirs['baseurl'] . $sub;
            return $dirs;
        };
        // Where the importer finds media files for this run, and what to remove
        // afterwards. Empty for a plain GEDCOM (no media, nothing extracted).
        $media_base_dir = '';
        $cleanup_dir = '';
        // Resolve the GEDCOM path. Default (and free build) is the plain-upload
        // branch below; $apft_archive stays null unless the archive branch runs.
        $apft_archive = null;
        if ( null !== $apft_archive ) {
            $temp_path = $apft_archive['ged_path'];
            $media_base_dir = $apft_archive['media_base_dir'];
            $cleanup_dir = $apft_archive['cleanup_dir'];
        } else {
            $upload_overrides = array(
                'test_form'                => false,
                'test_upload'              => true,
                'mimes'                    => array(
                    'ged'    => 'text/plain',
                    'gedcom' => 'text/plain',
                ),
                'unique_filename_callback' => static function () {
                    return 'apft-gedcom-' . wp_generate_password( 12, false ) . '.ged';
                },
            );
            add_filter( 'upload_dir', $apft_dir_filter );
            // Core helper, not bare wp_handle_upload(): it accepts a GEDCOM on its
            // content where newer PHP's fileinfo reads it as a type WordPress refuses.
            $uploaded = \AncestorPress\Core\Gedcom_Upload::handle_upload( $_FILES['gedcom_file'], $upload_overrides );
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wp_handle_upload handles sanitisation internally.
            remove_filter( 'upload_dir', $apft_dir_filter );
            if ( isset( $uploaded['error'] ) || !isset( $uploaded['file'] ) ) {
                $err = ( isset( $uploaded['error'] ) ? $uploaded['error'] : __( 'Upload failed.', 'ap-family-trees' ) );
                wp_send_json_error( array(
                    'message' => sanitize_text_field( $err ),
                ) );
            }
            $temp_path = $uploaded['file'];
        }
        $tree_name = ( isset( $_POST['tree_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tree_name'] ) ) : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $gedcom_slug = ( isset( $_POST['gedcom_slug'] ) ? sanitize_title( wp_unslash( $_POST['gedcom_slug'] ) ) : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $result = \AncestorPress\Core\Gedcom_Importer::run(
            $temp_path,
            $tree_name,
            $gedcom_slug,
            $uploaded_name,
            $media_base_dir
        );
        // Remove the import working files. For an archive this deletes the whole
        // extraction tree (GEDCOM + media) and the uploaded archive; for a plain
        // GEDCOM it deletes the single temp file.
        global $wp_filesystem;
        if ( !function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        WP_Filesystem();
        if ( $wp_filesystem && $wp_filesystem->exists( $temp_path ) ) {
            $wp_filesystem->delete( $temp_path );
        }
        if ( '' !== $cleanup_dir ) {
            \AncestorPress\Core\Gedcom_Zip::cleanup( $cleanup_dir );
        }
        if ( !empty( $result['errors'] ) ) {
            wp_send_json_error( array(
                'message' => implode( ' ', $result['errors'] ),
            ) );
        }
        wp_send_json_success( array(
            'message'  => sprintf( 
                /* translators: 1: people count 2: families count */
                __( 'Import complete. %1$d people and %2$d families imported.', 'ap-family-trees' ),
                $result['people'],
                $result['families']
             ) . (( !empty( $result['media_resolved'] ) ? ' ' . sprintf( 
                /* translators: %d: number of photos imported from the archive and attached */
                _n(
                    '%d photo was imported and attached.',
                    '%d photos were imported and attached.',
                    (int) $result['media_resolved'],
                    'ap-family-trees'
                ),
                (int) $result['media_resolved']
             ) : '' )) . (( !empty( $result['people_failed'] ) ? ' ' . sprintf( 
                /* translators: %d: number of person records that could not be saved */
                _n(
                    '%d record could not be saved and was skipped.',
                    '%d records could not be saved and were skipped.',
                    (int) $result['people_failed'],
                    'ap-family-trees'
                ),
                (int) $result['people_failed']
             ) : '' )),
            'people'   => $result['people'],
            'families' => $result['families'],
            'gedcom'   => $result['gedcom'],
        ) );
    }

    /**
     * Stream a GEDCOM export file directly to the browser via admin-post.php.
     *
     * Registered on admin_post_apft_export_gedcom. Verifies the nonce and
     * capability, generates the GEDCOM content entirely in memory, then sends
     * it as a file download. No GEDCOM data is written to the public filesystem.
     *
     * @since  0.6.8
     * @return void
     */
    public function export_gedcom_download() {
        // Verify nonce - check_admin_referer calls wp_die() on failure.
        check_admin_referer( 'apft_export_gedcom_nonce', 'apft_export_nonce' );
        if ( !current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Permission denied.', 'ap-family-trees' ) );
        }
        // Basic GEDCOM export is a free core service - no licence gate.
        $gedcom = ( isset( $_POST['gedcom'] ) ? sanitize_text_field( wp_unslash( $_POST['gedcom'] ) ) : '' );
        if ( !$gedcom ) {
            wp_die( esc_html__( 'No tree selected.', 'ap-family-trees' ) );
        }
        $content = \AncestorPress\Core\Gedcom_Exporter::export( $gedcom );
        if ( is_wp_error( $content ) ) {
            wp_die( esc_html( $content->get_error_message() ) );
        }
        // Build a clean download filename: family-tree-{slug}-YYYY-MM-DD.ged
        $filename = 'family-tree-' . sanitize_file_name( $gedcom ) . '-' . gmdate( 'Y-m-d' ) . '.ged';
        // Stream the file to the browser.
        header( 'Content-Type: text/plain; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="' . rawurlencode( $filename ) . '"' );
        header( 'Content-Length: ' . strlen( $content ) );
        header( 'Cache-Control: no-store, no-cache, must-revalidate' );
        header( 'Pragma: no-cache' );
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary/text GEDCOM file content, not HTML output.
        echo $content;
        exit;
    }

    // ── Dashboard widget ──────────────────────────────────────────────────────
    /**
     * Register the AncestorPress dashboard widget.
     *
     * @return void
     */
    public function register_dashboard_widget() {
        wp_add_dashboard_widget( 'apft-dashboard-widget', __( 'AP Family Trees', 'ap-family-trees' ), array($this, 'render_dashboard_widget') );
    }

    /**
     * Render the dashboard widget.
     *
     * @return void
     */
    public function render_dashboard_widget() {
        $trees = \AncestorPress\Core\Trees_Table::get_all();
        $members = 0;
        $families = 0;
        $charts = 0;
        foreach ( $trees as $t ) {
            $members += \AncestorPress\Core\People_Table::count_by_tree( $t->gedcom );
            $families += \AncestorPress\Core\Families_Table::count_by_tree( $t->gedcom );
        }
        global $wpdb;
        $charts = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', \AncestorPress\Core\Tables::charts() ) );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $svg_mark = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">' . '<line x1="10" y1="6" x2="4.5" y2="14" stroke="#F4F2EC" stroke-width="1.5" stroke-linecap="round"/>' . '<line x1="10" y1="6" x2="15.5" y2="14" stroke="#F4F2EC" stroke-width="1.5" stroke-linecap="round"/>' . '<circle cx="10" cy="4" r="2.5" fill="#F4F2EC"/>' . '<circle cx="4" cy="16" r="2.5" fill="#F4F2EC"/>' . '<circle cx="16" cy="16" r="2.5" fill="#F4F2EC"/>' . '</svg>';
        ?>
		<div class="apft-widget-header">
			<span class="apft-widget-header__badge"><?php 
        echo $svg_mark;
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        ?></span>
			<p class="apft-widget-header__title"><?php 
        esc_html_e( 'Family Trees', 'ap-family-trees' );
        ?></p>
		</div>
		<div class="apft-widget-body">
			<div class="apft-widget-stat"><strong><?php 
        esc_html_e( 'Trees', 'ap-family-trees' );
        ?></strong><span><?php 
        echo esc_html( number_format_i18n( count( $trees ) ) );
        ?></span></div>
			<div class="apft-widget-stat"><strong><?php 
        esc_html_e( 'Family members', 'ap-family-trees' );
        ?></strong><span><?php 
        echo esc_html( number_format_i18n( $members ) );
        ?></span></div>
			<div class="apft-widget-stat"><strong><?php 
        esc_html_e( 'Families', 'ap-family-trees' );
        ?></strong><span><?php 
        echo esc_html( number_format_i18n( $families ) );
        ?></span></div>
			<div class="apft-widget-stat"><strong><?php 
        esc_html_e( 'Charts', 'ap-family-trees' );
        ?></strong><span><?php 
        echo esc_html( number_format_i18n( $charts ) );
        ?></span></div>
		</div>
		<div class="apft-widget-footer">
			<a href="<?php 
        echo esc_url( admin_url( 'admin.php?page=apft-migrate&tab=import' ) );
        ?>" class="apft-link-amber"><?php 
        esc_html_e( 'Import GEDCOM', 'ap-family-trees' );
        ?></a>
			&nbsp;&middot;&nbsp;
			<a href="<?php 
        echo esc_url( admin_url( 'admin.php?page=apft-people' ) );
        ?>" class="apft-link-amber"><?php 
        esc_html_e( 'View members', 'ap-family-trees' );
        ?></a>
			&nbsp;&middot;&nbsp;
			<a href="<?php 
        echo esc_url( admin_url( 'admin.php?page=apft-options' ) );
        ?>" class="apft-link-amber"><?php 
        esc_html_e( 'Settings', 'ap-family-trees' );
        ?></a>
		</div>
		<?php 
    }

    // ── Plugin action links ───────────────────────────────────────────────────
    /**
     * Add Settings and Upgrade links on the Plugins page.
     *
     * @param  array $links Existing action links.
     * @return array
     */
    public function apft_plugin_action_links( $links ) {
        $links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=apft-options' ) ) . '">' . esc_html__( 'Settings', 'ap-family-trees' ) . '</a>';
        // Upgrade link intentionally omitted: Freemius adds its own Upgrade link automatically.
        return $links;
    }

    /**
     * AJAX: return the person list for a given tree (used by exclusion search).
     *
     * @return void
     */
    public function ajax_get_tree_people() {
        check_ajax_referer( 'apft_chart_settings' );
        if ( !current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array(), 403 );
        }
        $gedcom = sanitize_text_field( wp_unslash( $_POST['gedcom'] ?? '' ) );
        if ( !$gedcom ) {
            wp_send_json_success( array() );
        }
        $people = \AncestorPress\Core\People_Table::get_by_tree( $gedcom, array(
            'include_living' => true,
        ) );
        $result = array_map( static function ( $p ) {
            $by = '';
            $dy = '';
            if ( !empty( $p->birthdate ) ) {
                preg_match( '/\\d{4}/', $p->birthdate, $m );
                $by = $m[0] ?? '';
            }
            if ( !empty( $p->deathdate ) ) {
                preg_match( '/\\d{4}/', $p->deathdate, $m );
                $dy = $m[0] ?? '';
            }
            return array(
                'id'    => (int) $p->id,
                'name'  => trim( ($p->firstname ?? '') . ' ' . ($p->lastname ?? '') ),
                'birth' => $by,
                'death' => $dy,
            );
        }, $people );
        wp_send_json_success( $result );
    }

    /**
     * AJAX: toggle a person's exclusion for a specific chart.
     *
     * @return void
     */
    public function ajax_toggle_exclusion() {
        check_ajax_referer( 'apft_chart_exclusion' );
        if ( !current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array(
                'message' => 'Permission denied.',
            ), 403 );
        }
        $chart_id = absint( wp_unslash( $_POST['chart_id'] ?? 0 ) );
        $person_id = absint( wp_unslash( $_POST['person_id'] ?? 0 ) );
        $action = sanitize_key( wp_unslash( $_POST['excl_action'] ?? 'add' ) );
        if ( !$chart_id || !$person_id ) {
            wp_send_json_error( array(
                'message' => 'Missing chart_id or person_id.',
            ), 400 );
        }
        $chart = APFT_Charts_Table::get( $chart_id );
        if ( !$chart ) {
            wp_send_json_error( array(
                'message' => 'Chart not found.',
            ), 404 );
        }
        $settings = json_decode( $chart->settings, true );
        if ( !is_array( $settings ) ) {
            $settings = array();
        }
        $excluded = ( isset( $settings['excluded_ids'] ) && is_array( $settings['excluded_ids'] ) ? array_map( 'absint', $settings['excluded_ids'] ) : array() );
        if ( 'add' === $action && !in_array( $person_id, $excluded, true ) ) {
            $excluded[] = $person_id;
        } elseif ( 'remove' === $action ) {
            $excluded = array_values( array_filter( $excluded, static function ( $id ) use($person_id) {
                return $id !== $person_id;
            } ) );
        }
        $settings['excluded_ids'] = $excluded;
        APFT_Charts_Table::update( $chart_id, array(
            'settings' => wp_json_encode( $settings ),
        ) );
        wp_send_json_success( array(
            'excluded_ids' => $excluded,
        ) );
    }

    /**
     * AJAX: update the root person for a specific chart.
     *
     * @return void
     */
    public function ajax_set_chart_root() {
        check_ajax_referer( 'apft_chart_exclusion' );
        if ( !current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array(
                'message' => 'Permission denied.',
            ), 403 );
        }
        $chart_id = absint( wp_unslash( $_POST['chart_id'] ?? 0 ) );
        $person_id = absint( wp_unslash( $_POST['person_id'] ?? 0 ) );
        if ( !$chart_id || !$person_id ) {
            wp_send_json_error( array(
                'message' => 'Missing params.',
            ), 400 );
        }
        $chart = APFT_Charts_Table::get( $chart_id );
        if ( !$chart ) {
            wp_send_json_error( array(
                'message' => 'Chart not found.',
            ), 404 );
        }
        $settings = ( json_decode( $chart->settings, true ) ?: array() );
        $settings['root_id'] = $person_id;
        APFT_Charts_Table::update( $chart_id, array(
            'settings' => wp_json_encode( $settings ),
        ) );
        wp_send_json_success( array(
            'root_id' => $person_id,
        ) );
    }

    /*
    	============================================================================
    		ADD MEMBER PAGE
    		============================================================================ */
    /**
     * Add Member page: display form and handle POST save.
     * Routed from page_people() when action=add.
     *
     * @since 0.5.9
     * @return void
     */
    private function page_member_add() {
        if ( !current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to add members.', 'ap-family-trees' ) );
        }
        $trees = \AncestorPress\Core\Trees_Table::get_all();
        $error = null;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $selected_tree = ( isset( $_GET['tree'] ) ? sanitize_text_field( wp_unslash( $_GET['tree'] ) ) : '' );
        if ( !$selected_tree && 1 === count( $trees ) ) {
            $selected_tree = $trees[0]->gedcom;
        }
        if ( isset( $_POST['apft_add_member'] ) ) {
            check_admin_referer( 'apft_add_member' );
            // If no trees exist the form shows a "New Lineage Name" field instead
            // of a tree selector. Create the lineage on the fly before saving the member.
            if ( empty( $trees ) && !empty( $_POST['apft_new_lineage_name'] ) ) {
                $new_name = sanitize_text_field( wp_unslash( $_POST['apft_new_lineage_name'] ) );
                $new_slug = ( sanitize_title( $new_name ) ?: 'lineage-' . time() );
                $base = $new_slug;
                $i = 1;
                while ( \AncestorPress\Core\Trees_Table::get_by_gedcom( $new_slug ) ) {
                    $new_slug = $base . '-' . $i++;
                }
                \AncestorPress\Core\Trees_Table::insert( array(
                    'gedcom'   => $new_slug,
                    'treename' => $new_name,
                ) );
                // Refresh trees list and inject the new slug as the selected tree.
                $trees = \AncestorPress\Core\Trees_Table::get_all();
                $_POST['apft_gedcom'] = $new_slug;
            }
            $gedcom = sanitize_text_field( wp_unslash( ( isset( $_POST['apft_gedcom'] ) ? $_POST['apft_gedcom'] : '' ) ) );
            $firstname = sanitize_text_field( wp_unslash( ( isset( $_POST['apft_firstname'] ) ? $_POST['apft_firstname'] : '' ) ) );
            $lastname = sanitize_text_field( wp_unslash( ( isset( $_POST['apft_lastname'] ) ? $_POST['apft_lastname'] : '' ) ) );
            $lnprefix = sanitize_text_field( wp_unslash( ( isset( $_POST['apft_lnprefix'] ) ? $_POST['apft_lnprefix'] : '' ) ) );
            $raw_sex = ( isset( $_POST['apft_sex'] ) ? wp_unslash( $_POST['apft_sex'] ) : 'U' );
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            $sex = ( in_array( $raw_sex, array('M', 'F', 'U'), true ) ? $raw_sex : 'U' );
            $birthdate = sanitize_text_field( wp_unslash( ( isset( $_POST['apft_birthdate'] ) ? $_POST['apft_birthdate'] : '' ) ) );
            $birthplace = sanitize_text_field( wp_unslash( ( isset( $_POST['apft_birthplace'] ) ? $_POST['apft_birthplace'] : '' ) ) );
            $deathdate = sanitize_text_field( wp_unslash( ( isset( $_POST['apft_deathdate'] ) ? $_POST['apft_deathdate'] : '' ) ) );
            $deathplace = sanitize_text_field( wp_unslash( ( isset( $_POST['apft_deathplace'] ) ? $_POST['apft_deathplace'] : '' ) ) );
            if ( !$gedcom ) {
                $error = __( 'Please select a tree.', 'ap-family-trees' );
            } elseif ( '' === $firstname && '' === $lastname ) {
                $error = __( 'Please enter at least a first name or last name.', 'ap-family-trees' );
            } else {
                $tree_row = \AncestorPress\Core\Trees_Table::get_by_gedcom( $gedcom );
                if ( !$tree_row ) {
                    $error = __( 'Tree not found.', 'ap-family-trees' );
                } else {
                    $person_id_str = \AncestorPress\Core\People_Table::next_manual_person_id( $gedcom );
                    $new_id = \AncestorPress\Core\People_Table::insert( array(
                        'gedcom'      => $gedcom,
                        'personID'    => $person_id_str,
                        'firstname'   => $firstname,
                        'lastname'    => $lastname,
                        'lnprefix'    => $lnprefix,
                        'sex'         => strtoupper( $sex ),
                        'birthdate'   => $birthdate,
                        'birthdatetr' => \AncestorPress\Core\Tables::normalise_date( $birthdate ),
                        'birthplace'  => $birthplace,
                        'deathdate'   => $deathdate,
                        'deathdatetr' => \AncestorPress\Core\Tables::normalise_date( $deathdate ),
                        'deathplace'  => $deathplace,
                        'metaphone'   => metaphone( $lastname ),
                    ) );
                    if ( $new_id ) {
                        wp_safe_redirect( add_query_arg( array(
                            'page'    => 'apft-people',
                            'action'  => 'edit',
                            'id'      => $new_id,
                            'created' => '1',
                        ), admin_url( 'admin.php' ) ) );
                        exit;
                    }
                    $error = __( 'Failed to save the member. Please try again.', 'ap-family-trees' );
                }
            }
            $selected_tree = ( $gedcom ?: $selected_tree );
        }
        require_once APFT_DIR . 'admin/partials/apft-admin-member-add.php';
    }

    /**
     * AJAX: create a new member inline (from the family panel search).
     *
     * POST: person_id (for nonce), gedcom, firstname, lastname, sex
     *
     * @since 0.5.9
     * @return void
     */
    public function ajax_family_create_person() {
        if ( !current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array(
                'message' => __( 'Permission denied.', 'ap-family-trees' ),
            ), 403 );
        }
        $person_id = absint( ( isset( $_POST['person_id'] ) ? $_POST['person_id'] : 0 ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        check_ajax_referer( 'apft_family_' . $person_id );
        $gedcom = sanitize_text_field( wp_unslash( ( isset( $_POST['gedcom'] ) ? $_POST['gedcom'] : '' ) ) );
        $firstname = sanitize_text_field( wp_unslash( ( isset( $_POST['firstname'] ) ? $_POST['firstname'] : '' ) ) );
        $lastname = sanitize_text_field( wp_unslash( ( isset( $_POST['lastname'] ) ? $_POST['lastname'] : '' ) ) );
        $raw_sex = ( isset( $_POST['sex'] ) ? wp_unslash( $_POST['sex'] ) : 'U' );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $sex = ( in_array( $raw_sex, array('M', 'F', 'U'), true ) ? $raw_sex : 'U' );
        if ( !$gedcom || '' === $firstname && '' === $lastname ) {
            wp_send_json_error( array(
                'message' => __( 'Please provide at least a name.', 'ap-family-trees' ),
            ) );
        }
        $tree_row = \AncestorPress\Core\Trees_Table::get_by_gedcom( $gedcom );
        if ( !$tree_row ) {
            wp_send_json_error( array(
                'message' => __( 'Tree not found.', 'ap-family-trees' ),
            ) );
        }
        $person_id_str = \AncestorPress\Core\People_Table::next_manual_person_id( $gedcom );
        $new_db_id = \AncestorPress\Core\People_Table::insert( array(
            'gedcom'    => $gedcom,
            'personID'  => $person_id_str,
            'firstname' => $firstname,
            'lastname'  => $lastname,
            'sex'       => strtoupper( $sex ),
            'metaphone' => metaphone( $lastname ),
        ) );
        if ( !$new_db_id ) {
            wp_send_json_error( array(
                'message' => __( 'Failed to create member.', 'ap-family-trees' ),
            ) );
        }
        wp_send_json_success( array(
            'id'       => $new_db_id,
            'personID' => $person_id_str,
            'name'     => trim( $firstname . ' ' . $lastname ),
            'birth'    => '',
            'death'    => '',
        ) );
    }

    /*
    	════════════════════════════════════════════════════════════════════════
    		FAMILY RELATIONSHIPS - helpers and AJAX handlers
    		====================================================================== */
    /**
     * Build family relationship data for a person.
     *
     * @param  object $person Shared-core people row.
     * @return array
     */
    private function apft_get_family_relations( $person ) {
        $gedcom = $person->gedcom;
        $personID = $person->personID;
        $parent_families = array();
        foreach ( \AncestorPress\Core\Children_Table::get_by_person( $gedcom, $personID ) as $cr ) {
            $fam = \AncestorPress\Core\Families_Table::get_by_ref( $gedcom, $cr->familyID );
            if ( $fam ) {
                $parent_families[] = array(
                    'id'       => (int) $fam->id,
                    'familyID' => $fam->familyID,
                    'husband'  => ( !empty( $fam->husband ) ? \AncestorPress\Core\People_Table::get_by_ref( $gedcom, $fam->husband ) : null ),
                    'wife'     => ( !empty( $fam->wife ) ? \AncestorPress\Core\People_Table::get_by_ref( $gedcom, $fam->wife ) : null ),
                );
            }
        }
        $spouse_families = array();
        foreach ( \AncestorPress\Core\Families_Table::get_for_spouse( $gedcom, $personID ) as $fam ) {
            $is_husband = $fam->husband === $personID;
            $spouse_ref = ( $is_husband ? $fam->wife : $fam->husband );
            $children = array();
            foreach ( \AncestorPress\Core\Children_Table::get_by_family( $gedcom, $fam->familyID ) as $ch ) {
                $children[] = array(
                    'personID' => $ch->personID,
                    'person'   => \AncestorPress\Core\People_Table::get_by_ref( $gedcom, $ch->personID ),
                );
            }
            $spouse_families[] = array(
                'id'         => (int) $fam->id,
                'familyID'   => $fam->familyID,
                'marrdate'   => ( isset( $fam->marrdate ) ? $fam->marrdate : '' ),
                'spouse'     => ( $spouse_ref ? \AncestorPress\Core\People_Table::get_by_ref( $gedcom, $spouse_ref ) : null ),
                'is_husband' => $is_husband,
                'children'   => $children,
            );
        }
        return array(
            'parent_families' => $parent_families,
            'spouse_families' => $spouse_families,
        );
    }

    /**
     * Verify AJAX permissions. Sends JSON error and exits on failure.
     *
     * @return object Shared-core people row.
     */
    private function apft_family_ajax_guard() {
        if ( !current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array(
                'message' => __( 'Permission denied.', 'ap-family-trees' ),
            ), 403 );
        }
        $person_id = absint( ( isset( $_POST['person_id'] ) ? $_POST['person_id'] : 0 ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        check_ajax_referer( 'apft_family_' . $person_id );
        $person = \AncestorPress\Core\People_Table::get( $person_id );
        if ( !$person ) {
            wp_send_json_error( array(
                'message' => __( 'Member not found.', 'ap-family-trees' ),
            ), 404 );
        }
        return $person;
    }

    /**
     * AJAX: member name search for family panel.
     *
     * @return void
     */
    public function ajax_family_search() {
        if ( !current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array(), 403 );
        }
        $pid = absint( ( isset( $_POST['person_id'] ) ? $_POST['person_id'] : 0 ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        check_ajax_referer( 'apft_family_' . $pid );
        $gedcom = sanitize_text_field( wp_unslash( ( isset( $_POST['gedcom'] ) ? $_POST['gedcom'] : '' ) ) );
        $query = sanitize_text_field( wp_unslash( ( isset( $_POST['query'] ) ? $_POST['query'] : '' ) ) );
        if ( !$gedcom || strlen( $query ) < 2 ) {
            wp_send_json_success( array() );
        }
        $exclude = sanitize_text_field( wp_unslash( ( isset( $_POST['exclude_personID'] ) ? $_POST['exclude_personID'] : '' ) ) );
        $people = \AncestorPress\Core\People_Table::search_by_name( $gedcom, $query, 20 );
        $result = array();
        foreach ( $people as $p ) {
            if ( $exclude && $p->personID === $exclude ) {
                continue;
            }
            $by = '';
            $dy = '';
            if ( !empty( $p->birthdate ) ) {
                preg_match( '/\\d{4}/', $p->birthdate, $bm );
                $by = ( isset( $bm[0] ) ? $bm[0] : '' );
            }
            if ( !empty( $p->deathdate ) ) {
                preg_match( '/\\d{4}/', $p->deathdate, $dm );
                $dy = ( isset( $dm[0] ) ? $dm[0] : '' );
            }
            $name = trim( (( isset( $p->firstname ) ? $p->firstname : '' )) . ' ' . (( isset( $p->lastname ) ? $p->lastname : '' )) );
            $result[] = array(
                'id'       => (int) $p->id,
                'personID' => $p->personID,
                'name'     => $name,
                'birth'    => $by,
                'death'    => $dy,
            );
        }
        wp_send_json_success( $result );
    }

    /**
     * AJAX: return refreshed family panel HTML.
     *
     * @return void
     */
    public function ajax_family_panel() {
        $person = $this->apft_family_ajax_guard();
        $apft_rel = $this->apft_get_family_relations( $person );
        $apft_family_nonce = wp_create_nonce( 'apft_family_' . $person->id );
        ob_start();
        require APFT_DIR . 'admin/partials/apft-admin-member-families.php';
        $html = ob_get_clean();
        wp_send_json_success( array(
            'html' => $html,
        ) );
    }

    /**
     * AJAX: link person as child in a new parent family.
     *
     * @return void
     */
    public function ajax_family_link_parents() {
        $person = $this->apft_family_ajax_guard();
        $gedcom = $person->gedcom;
        $personID = $person->personID;
        $father_id = absint( ( isset( $_POST['father_id'] ) ? $_POST['father_id'] : 0 ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        $mother_id = absint( ( isset( $_POST['mother_id'] ) ? $_POST['mother_id'] : 0 ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        if ( !$father_id && !$mother_id ) {
            wp_send_json_error( array(
                'message' => __( 'Please select at least one parent.', 'ap-family-trees' ),
            ) );
        }
        $father = ( $father_id ? \AncestorPress\Core\People_Table::get( $father_id ) : null );
        $mother = ( $mother_id ? \AncestorPress\Core\People_Table::get( $mother_id ) : null );
        if ( $father && $father->gedcom !== $gedcom ) {
            wp_send_json_error( array(
                'message' => __( 'Father must be in the same tree.', 'ap-family-trees' ),
            ) );
        }
        if ( $mother && $mother->gedcom !== $gedcom ) {
            wp_send_json_error( array(
                'message' => __( 'Mother must be in the same tree.', 'ap-family-trees' ),
            ) );
        }
        // Guard: prevent linking to a parent already linked in any existing family.
        foreach ( \AncestorPress\Core\Children_Table::get_by_person( $gedcom, $personID ) as $epr ) {
            $efam = \AncestorPress\Core\Families_Table::get_by_ref( $gedcom, $epr->familyID );
            if ( !$efam ) {
                continue;
            }
            if ( $father && $efam->husband === $father->personID ) {
                wp_send_json_error( array(
                    'message' => __( 'This person is already linked to that father.', 'ap-family-trees' ),
                ) );
            }
            if ( $mother && $efam->wife === $mother->personID ) {
                wp_send_json_error( array(
                    'message' => __( 'This person is already linked to that mother.', 'ap-family-trees' ),
                ) );
            }
        }
        $new_family_id = \AncestorPress\Core\Families_Table::next_manual_id( $gedcom );
        $fam_db_id = \AncestorPress\Core\Families_Table::insert( array(
            'gedcom'   => $gedcom,
            'familyID' => $new_family_id,
            'husband'  => ( $father ? $father->personID : null ),
            'wife'     => ( $mother ? $mother->personID : null ),
        ) );
        if ( !$fam_db_id ) {
            wp_send_json_error( array(
                'message' => __( 'Failed to create family record.', 'ap-family-trees' ),
            ) );
        }
        \AncestorPress\Core\Children_Table::insert( array(
            'gedcom'   => $gedcom,
            'familyID' => $new_family_id,
            'personID' => $personID,
        ) );
        wp_send_json_success( array(
            'message' => __( 'Parents linked.', 'ap-family-trees' ),
        ) );
    }

    /**
     * AJAX: remove person as child from a parent family.
     *
     * @return void
     */
    public function ajax_family_unlink_parent() {
        $person = $this->apft_family_ajax_guard();
        $personID = $person->personID;
        $family_gedcom = sanitize_text_field( wp_unslash( ( isset( $_POST['family_gedcom_id'] ) ? $_POST['family_gedcom_id'] : '' ) ) );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        if ( !$family_gedcom ) {
            wp_send_json_error( array(
                'message' => __( 'Missing family reference.', 'ap-family-trees' ),
            ) );
        }
        \AncestorPress\Core\Children_Table::delete_child_link( $person->gedcom, $family_gedcom, $personID );
        wp_send_json_success( array(
            'message' => __( 'Removed from parent family.', 'ap-family-trees' ),
        ) );
    }

    /**
     * AJAX: create a marriage record.
     *
     * @return void
     */
    public function ajax_family_add_marriage() {
        $person = $this->apft_family_ajax_guard();
        $gedcom = $person->gedcom;
        $personID = $person->personID;
        $spouse_id = absint( ( isset( $_POST['spouse_id'] ) ? $_POST['spouse_id'] : 0 ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        $spouse = ( $spouse_id ? \AncestorPress\Core\People_Table::get( $spouse_id ) : null );
        // The spouse must belong to the same tree (mirrors the parent-link check).
        if ( $spouse && $spouse->gedcom !== $gedcom ) {
            wp_send_json_error( array(
                'message' => __( 'The selected spouse is not in this tree.', 'ap-family-trees' ),
            ) );
        }
        $sex = strtoupper( ( isset( $person->sex ) ? $person->sex : 'U' ) );
        if ( 'F' === $sex ) {
            $husband_ref = ( $spouse ? $spouse->personID : null );
            $wife_ref = $personID;
        } else {
            $husband_ref = $personID;
            $wife_ref = ( $spouse ? $spouse->personID : null );
        }
        $married_date = ( isset( $_POST['married_date'] ) ? sanitize_text_field( wp_unslash( $_POST['married_date'] ) ) : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        $new_family_id = \AncestorPress\Core\Families_Table::next_manual_id( $gedcom );
        $fam_db_id = \AncestorPress\Core\Families_Table::insert( array(
            'gedcom'     => $gedcom,
            'familyID'   => $new_family_id,
            'husband'    => $husband_ref,
            'wife'       => $wife_ref,
            'marrdate'   => $married_date,
            'marrdatetr' => ( '' !== $married_date ? \AncestorPress\Core\Tables::normalise_date( $married_date ) : null ),
        ) );
        if ( !$fam_db_id ) {
            wp_send_json_error( array(
                'message' => __( 'Failed to create family record.', 'ap-family-trees' ),
            ) );
        }
        wp_send_json_success( array(
            'message' => __( 'Marriage record created.', 'ap-family-trees' ),
        ) );
    }

    /**
     * AJAX: set/update the marriage date on an existing family record.
     *
     * @return void
     */
    public function ajax_family_set_marriage_date() {
        $person = $this->apft_family_ajax_guard();
        $family_db_id = absint( ( isset( $_POST['family_id'] ) ? $_POST['family_id'] : 0 ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        $married_date = ( isset( $_POST['married_date'] ) ? sanitize_text_field( wp_unslash( $_POST['married_date'] ) ) : '' );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        $fam = \AncestorPress\Core\Families_Table::get( $family_db_id );
        if ( !$fam || $fam->gedcom !== $person->gedcom ) {
            wp_send_json_error( array(
                'message' => __( 'Family not found.', 'ap-family-trees' ),
            ), 404 );
        }
        // Only a spouse recorded in this family may edit its marriage date - mirrors
        // the remove-spouse guard so a stale UI or crafted request cannot touch an
        // unrelated family record.
        if ( $fam->husband !== $person->personID && $fam->wife !== $person->personID ) {
            wp_send_json_error( array(
                'message' => __( 'This member is not a spouse in this family.', 'ap-family-trees' ),
            ), 403 );
        }
        // Report success only after the write is accepted. update() returns false
        // on a real DB error (0 means "no change", which is still success).
        $apft_updated = \AncestorPress\Core\Families_Table::update( $family_db_id, array(
            'marrdate'   => $married_date,
            'marrdatetr' => ( '' !== $married_date ? \AncestorPress\Core\Tables::normalise_date( $married_date ) : null ),
        ) );
        if ( false === $apft_updated ) {
            wp_send_json_error( array(
                'message' => __( 'Could not save the marriage date. Please try again.', 'ap-family-trees' ),
            ) );
        }
        wp_send_json_success( array(
            'message' => __( 'Marriage date saved.', 'ap-family-trees' ),
        ) );
    }

    /**
     * AJAX: remove spouse from a family record.
     *
     * @return void
     */
    public function ajax_family_remove_spouse() {
        $person = $this->apft_family_ajax_guard();
        $personID = $person->personID;
        $family_db_id = absint( ( isset( $_POST['family_id'] ) ? $_POST['family_id'] : 0 ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        $fam = \AncestorPress\Core\Families_Table::get( $family_db_id );
        if ( !$fam || $fam->gedcom !== $person->gedcom ) {
            wp_send_json_error( array(
                'message' => __( 'Family not found.', 'ap-family-trees' ),
            ) );
        }
        // Remove the OTHER party (the spouse) from the family. Only act when the
        // requesting member is actually recorded as a spouse here, so a stale UI
        // or crafted request cannot blank an unrelated spouse reference.
        if ( $fam->husband === $personID ) {
            \AncestorPress\Core\Families_Table::update( $family_db_id, array(
                'wife' => null,
            ) );
        } elseif ( $fam->wife === $personID ) {
            \AncestorPress\Core\Families_Table::update( $family_db_id, array(
                'husband' => null,
            ) );
        } else {
            wp_send_json_error( array(
                'message' => __( 'This member is not a spouse in this family.', 'ap-family-trees' ),
            ) );
        }
        wp_send_json_success( array(
            'message' => __( 'Spouse removed.', 'ap-family-trees' ),
        ) );
    }

    /**
     * AJAX: delete a family record.
     *
     * @return void
     */
    public function ajax_family_delete_marriage() {
        $person = $this->apft_family_ajax_guard();
        $personID = $person->personID;
        $family_db_id = absint( ( isset( $_POST['family_id'] ) ? $_POST['family_id'] : 0 ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        $fam = \AncestorPress\Core\Families_Table::get( $family_db_id );
        if ( !$fam || $fam->gedcom !== $person->gedcom ) {
            wp_send_json_error( array(
                'message' => __( 'Family not found.', 'ap-family-trees' ),
            ) );
        }
        if ( $fam->husband !== $personID && $fam->wife !== $personID ) {
            wp_send_json_error( array(
                'message' => __( 'This family does not belong to this member.', 'ap-family-trees' ),
            ) );
        }
        \AncestorPress\Core\Families_Table::delete_cascade( $family_db_id );
        wp_send_json_success( array(
            'message' => __( 'Marriage record deleted.', 'ap-family-trees' ),
        ) );
    }

    /**
     * AJAX: add an existing person as a child to a family.
     *
     * @return void
     */
    public function ajax_family_add_child() {
        $person = $this->apft_family_ajax_guard();
        $gedcom = $person->gedcom;
        $family_db_id = absint( ( isset( $_POST['family_id'] ) ? $_POST['family_id'] : 0 ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        $child_db_id = absint( ( isset( $_POST['child_id'] ) ? $_POST['child_id'] : 0 ) );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        $fam = \AncestorPress\Core\Families_Table::get( $family_db_id );
        if ( !$fam || $fam->gedcom !== $gedcom ) {
            wp_send_json_error( array(
                'message' => __( 'Family not found.', 'ap-family-trees' ),
            ) );
        }
        $child = \AncestorPress\Core\People_Table::get( $child_db_id );
        if ( !$child || $child->gedcom !== $gedcom ) {
            wp_send_json_error( array(
                'message' => __( 'Child not found in this tree.', 'ap-family-trees' ),
            ) );
        }
        $existing = \AncestorPress\Core\Children_Table::get_by_family( $gedcom, $fam->familyID );
        foreach ( $existing as $ch ) {
            if ( $ch->personID === $child->personID ) {
                wp_send_json_error( array(
                    'message' => __( 'This person is already a child in this family.', 'ap-family-trees' ),
                ) );
            }
        }
        \AncestorPress\Core\Children_Table::insert( array(
            'gedcom'   => $gedcom,
            'familyID' => $fam->familyID,
            'personID' => $child->personID,
        ) );
        wp_send_json_success( array(
            'message' => __( 'Child added.', 'ap-family-trees' ),
        ) );
    }

    /**
     * AJAX: remove a child from a family.
     *
     * @return void
     */
    public function ajax_family_remove_child() {
        $person = $this->apft_family_ajax_guard();
        $family_gedcom = sanitize_text_field( wp_unslash( ( isset( $_POST['family_gedcom_id'] ) ? $_POST['family_gedcom_id'] : '' ) ) );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        $child_person_id = sanitize_text_field( wp_unslash( ( isset( $_POST['child_person_id'] ) ? $_POST['child_person_id'] : '' ) ) );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in apft_family_ajax_guard().
        if ( !$family_gedcom || !$child_person_id ) {
            wp_send_json_error( array(
                'message' => __( 'Missing required data.', 'ap-family-trees' ),
            ) );
        }
        \AncestorPress\Core\Children_Table::delete_child_link( $person->gedcom, $family_gedcom, $child_person_id );
        wp_send_json_success( array(
            'message' => __( 'Child removed from family.', 'ap-family-trees' ),
        ) );
    }

}
