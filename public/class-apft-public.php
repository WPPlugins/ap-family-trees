<?php

/**
 * AP Family Trees - Public Class
 *
 * All data access uses the shared relational tables via the core table classes.
 * No WordPress custom post types, no get_post_meta(), no WP_Query for genealogy data.
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/public
 * @since      2.0.0
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
class APFT_Public {
    /** @var string */
    private $plugin_name;

    /** @var string */
    private $version;

    /**
     * Static people cache: apft_people.id => row object.
     * Loaded once per gedcom by load_people_cache().
     *
     * @var array
     */
    private static $people_cache = array();

    /** @var string Gedcom currently loaded in cache. */
    private static $cache_gedcom = '';

    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    // ── Enqueue ───────────────────────────────────────────────────────────────
    public function enqueue_styles() {
        wp_enqueue_style(
            $this->plugin_name,
            plugin_dir_url( __FILE__ ) . 'css/apft-public.css',
            array(),
            (string) filemtime( plugin_dir_path( __FILE__ ) . 'css/apft-public.css' ),
            'all'
        );
    }

    public function enqueue_scripts() {
        wp_enqueue_script(
            $this->plugin_name . '-panzoom',
            plugin_dir_url( __FILE__ ) . 'js/panzoom.min.js',
            array(),
            $this->version,
            true
        );
        wp_enqueue_script(
            $this->plugin_name . '-svg-chart',
            plugin_dir_url( __FILE__ ) . 'js/apft-svg-chart.js',
            array($this->plugin_name . '-panzoom'),
            APFT_VERSION . '.' . (string) filemtime( plugin_dir_path( __FILE__ ) . 'js/apft-svg-chart.js' ),
            true
        );
        // Pass admin-only chart management data to the SVG chart script.
        if ( current_user_can( 'manage_options' ) ) {
            wp_localize_script( $this->plugin_name . '-svg-chart', 'apftChartAdmin', array(
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'apft_chart_exclusion' ),
                'editUrl' => admin_url( 'admin.php?page=apft-people&action=edit&id=' ),
            ) );
        }
    }

    // ── Query vars and member profile routing ─────────────────────────────────
    /**
     * Register custom query vars for member profile routing.
     *
     * @param  array $vars Existing query vars.
     * @return array
     */
    public function add_query_vars( $vars ) {
        $vars[] = 'apft_person';
        $vars[] = 'apft_tree';
        $vars[] = 'apft_chart_preview';
        $vars[] = 'apft_root';
        $vars[] = 'apft_gen';
        return $vars;
    }

    // ── Member profile routing ────────────────────────────────────────────────
    public function maybe_render_member_profile() {
        // Try query var first; fall back to $_GET for page-based profile URLs
        // where custom query vars may not be in the main WP_Query object.
        $person_ref = ( get_query_var( 'apft_person', '' ) ?: (( isset( $_GET['apft_person'] ) ? sanitize_text_field( wp_unslash( $_GET['apft_person'] ) ) : '' )) );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $gedcom = ( get_query_var( 'apft_tree', '' ) ?: (( isset( $_GET['apft_tree'] ) ? sanitize_text_field( wp_unslash( $_GET['apft_tree'] ) ) : '' )) );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( !$person_ref || !$gedcom ) {
            return;
        }
        $person_ref = sanitize_text_field( $person_ref );
        $gedcom = sanitize_text_field( $gedcom );
        $person = \AncestorPress\Core\People_Table::get_by_ref( $gedcom, $person_ref );
        if ( !$person ) {
            wp_die( esc_html__( 'Family member not found.', 'ap-family-trees' ), '', array(
                'response' => 404,
            ) );
        }
        if ( ($person->living || $person->private) && !current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'This record is private.', 'ap-family-trees' ), '', array(
                'response' => 403,
            ) );
        }
        // If a dedicated profile page is configured, let that page render via
        // its normal theme template. The [apft-profile] shortcode on that page
        // reads apft_person / apft_tree from the query vars and displays the
        // profile content. This avoids get_header() / get_footer() conflicts
        // with page builder themes (Divi, Elementor, etc.).
        $profile_page_id = (int) get_option( 'apft_profile_page_id', 0 );
        if ( $profile_page_id && get_post_status( $profile_page_id ) === 'publish' ) {
            // Profile page is configured - let WordPress route to it normally.
            // The [apft-profile] shortcode on that page reads the query vars.
            return;
        }
        // Safety check: if the current page has [apft-profile] shortcode, let it
        // handle rendering rather than using the direct fallback below. This
        // prevents bypassing page builders (Divi, Elementor etc.) that wrap
        // shortcode output in their own template structure.
        global $post;
        if ( $post && has_shortcode( $post->post_content, 'apft-profile' ) ) {
            return;
        }
        // Fallback: render directly (works with default themes, may break with
        // page builders - set a profile page in Options to fix this).
        $this->load_people_cache( $gedcom );
        $profile_name = $this->build_full_name( $person );
        add_filter( 'document_title_parts', static function ( $parts ) use($profile_name) {
            $parts['title'] = $profile_name;
            return $parts;
        } );
        add_filter( 'body_class', static function ( $classes ) {
            $classes[] = 'page';
            $classes[] = 'apft-profile-page';
            return $classes;
        } );
        get_header();
        echo '<div class="apft-member-profile-wrap">';
        echo $this->member_html( (int) $person->id );
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</div>';
        get_footer();
        exit;
    }

    /**
     * Generate a permalink for a family member profile.
     *
     * @param  int $id apft_people.id.
     * @return string URL.
     */
    /**
     * Resolve the profile page ID from Options, auto-detecting from post
     * content if the option is not configured. Result is cached statically
     * for the duration of the request.
     *
     * @return int Page ID, or 0 if no profile page can be found.
     */
    private static function resolve_profile_page_id() {
        static $apft_cached_id = -1;
        if ( -1 !== $apft_cached_id ) {
            return $apft_cached_id;
        }
        $page_id = (int) get_option( 'apft_profile_page_id', 0 );
        if ( $page_id && get_post_status( $page_id ) === 'publish' ) {
            $apft_cached_id = $page_id;
            return $apft_cached_id;
        }
        // Auto-detect: search published pages for [apft-profile] in content.
        global $wpdb;
        $found_id = (int) $wpdb->get_var( 
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts}\n\t\t\t\t WHERE post_status = %s\n\t\t\t\t AND post_type = %s\n\t\t\t\t AND post_content LIKE %s\n\t\t\t\t ORDER BY ID ASC\n\t\t\t\t LIMIT 1",
                'publish',
                'page',
                '%[apft-profile%'
            )
         );
        if ( $found_id ) {
            // Persist so future page loads skip the DB search.
            update_option( 'apft_profile_page_id', $found_id );
        }
        $apft_cached_id = $found_id;
        return $apft_cached_id;
    }

    public function person_permalink( $id ) {
        $person = $this->get_cached_person( (int) $id );
        if ( !$person ) {
            return home_url( '/' );
        }
        $params = array(
            'apft_person' => rawurlencode( $person->personID ),
            'apft_tree'   => rawurlencode( $person->gedcom ),
        );
        $profile_page_id = self::resolve_profile_page_id();
        $base = ( $profile_page_id ? get_permalink( $profile_page_id ) : home_url( '/' ) );
        return add_query_arg( $params, $base );
    }

    // ── People cache ──────────────────────────────────────────────────────────
    /**
     * Pre-load all people for a tree into the static cache.
     *
     * @param  string $gedcom Tree identifier.
     * @return void
     */
    public function load_people_cache( $gedcom ) {
        if ( self::$cache_gedcom === $gedcom && !empty( self::$people_cache ) ) {
            return;
        }
        self::$people_cache = array();
        self::$cache_gedcom = $gedcom;
        $people = \AncestorPress\Core\People_Table::get_tree_nodes( $gedcom, current_user_can( 'manage_options' ) );
        foreach ( $people as $person ) {
            self::$people_cache[(int) $person->id] = $person;
        }
    }

    /**
     * Fetch a person from cache, falling back to a DB query.
     *
     * @param  int $id apft_people.id.
     * @return object|null
     */
    public function get_cached_person( $id ) {
        $id = (int) $id;
        if ( isset( self::$people_cache[$id] ) ) {
            return self::$people_cache[$id];
        }
        $person = \AncestorPress\Core\People_Table::get( $id );
        if ( $person ) {
            self::$people_cache[$id] = $person;
        }
        return $person;
    }

    /**
     * Build the display array for a related person, applying privacy suppression.
     *
     * Private relatives are shown as an unlinked "Private" label to non-admin
     * visitors, mirroring how the chart suppresses private people. Without this
     * the DB fallback in get_cached_person() would resolve and print a private
     * person's real name on any non-private relative's profile page.
     *
     * @param  int|null $related_id apft_people.id of the relative, or null.
     * @return array{id:int,name:string} id of 0 means render the name unlinked.
     */
    private function relative_display( $related_id ) {
        if ( !$related_id ) {
            return array(
                'id'   => 0,
                'name' => '',
            );
        }
        $rel = $this->get_cached_person( $related_id );
        if ( !$rel ) {
            return array(
                'id'   => 0,
                'name' => '',
            );
        }
        if ( !current_user_can( 'manage_options' ) ) {
            // Redact private and living relatives (unlinked) - previously only
            // private was checked, so living relatives leaked their real name.
            if ( !empty( $rel->private ) ) {
                return array(
                    'id'   => 0,
                    'name' => __( 'Private', 'ap-family-trees' ),
                );
            }
            if ( !empty( $rel->living ) ) {
                return array(
                    'id'   => 0,
                    'name' => __( 'Living', 'ap-family-trees' ),
                );
            }
        }
        return array(
            'id'   => (int) $related_id,
            'name' => $this->build_full_name( $rel ),
        );
    }

    /**
     * Render a relation's name: a link when a profile id is present, otherwise
     * an unlinked span (used for privacy-suppressed relatives). Returns escaped
     * HTML ready to echo.
     *
     * @param  array $relation { id:int, name:string } from relative_display().
     * @return string
     */
    private function render_relation_name( $relation ) {
        $name = ( isset( $relation['name'] ) ? (string) $relation['name'] : '' );
        if ( '' === $name ) {
            return '';
        }
        if ( !empty( $relation['id'] ) ) {
            return '<a href="' . esc_url( $this->person_permalink( (int) $relation['id'] ) ) . '" class="apft-relation-name">' . esc_html( $name ) . '</a>';
        }
        return '<span class="apft-relation-name apft-relation-private">' . esc_html( $name ) . '</span>';
    }

    /**
     * Confirm a visitor-supplied re-root person id belongs to the chart's tree.
     *
     * The re-root id comes from ?ancestor= / ?apft_root=, so without this check
     * a visitor could iterate ids to render people from other (possibly
     * unpublished) trees on any page carrying a chart shortcode.
     *
     * @param  int    $root   apft_people.id.
     * @param  string $gedcom Tree the chart is bound to.
     * @return int            The id if it belongs to $gedcom, otherwise 0.
     */
    private function validate_root_in_tree( $root, $gedcom ) {
        $root = (int) $root;
        if ( !$root ) {
            return 0;
        }
        $person = $this->get_cached_person( $root );
        if ( !$person || $person->gedcom !== $gedcom ) {
            return 0;
        }
        return $root;
    }

    // ── Data fetch helpers ────────────────────────────────────────────────────
    /**
     * Get apft_people.id by GEDCOM personID string.
     *
     * @param  string $gedcom   Tree identifier.
     * @param  string $personID GEDCOM person reference.
     * @return int|null
     */
    public function get_member_id( $gedcom, $personID ) {
        if ( !$personID ) {
            return null;
        }
        foreach ( self::$people_cache as $id => $person ) {
            if ( $person->personID === $personID && $person->gedcom === $gedcom ) {
                return $id;
            }
        }
        return \AncestorPress\Core\People_Table::get_id_by_ref( $gedcom, $personID );
    }

    /**
     * Get apft_families.id by GEDCOM familyID string.
     *
     * @param  string $gedcom   Tree identifier.
     * @param  string $familyID GEDCOM family reference.
     * @return int|null
     */
    public function get_family_id( $gedcom, $familyID ) {
        if ( !$familyID ) {
            return null;
        }
        return \AncestorPress\Core\Families_Table::get_id_by_ref( $gedcom, $familyID );
    }

    /**
     * Get thumbnail URL for a person.
     *
     * @param  int $id apft_people.id.
     * @return string
     */
    public function get_the_post_thumbnail_url_tree( $id ) {
        $fallback = plugin_dir_url( __FILE__ ) . 'imgs/no-avatar.png';
        if ( !$id ) {
            return $fallback;
        }
        $person = $this->get_cached_person( (int) $id );
        if ( $person && !empty( $person->thumb_url ) ) {
            return $person->thumb_url;
        }
        return $fallback;
    }

    // ── Name helpers ──────────────────────────────────────────────────────────
    /**
     * Build full name from a person row object.
     *
     * @param  object|null $person apft_people row.
     * @return string
     */
    public function build_full_name( $person ) {
        if ( !$person ) {
            return '';
        }
        $parts = array_filter( array(
            $person->title ?? '',
            $person->prefix ?? '',
            $person->firstname ?? '',
            // Nickname shown in the genealogy-standard position, e.g. John "Jack" Smith.
            ( !empty( $person->nickname ) ? '"' . $person->nickname . '"' : '' ),
            trim( ($person->lnprefix ?? '') . ' ' . ($person->lastname ?? '') ),
        ) );
        $name = implode( ' ', $parts );
        if ( !empty( $person->suffix ) ) {
            $name .= ', ' . $person->suffix;
        }
        $name = trim( preg_replace( '/\\s+/', ' ', $name ) );
        /**
         * Filters the display name assembled from a person record.
         * Cultural/speciality modules use this to apply alternative naming
         * conventions (nobility titles, Japanese order, Hebrew names, etc.).
         *
         * @param string $name   Assembled display name.
         * @param object $person apft_people row.
         */
        return (string) apply_filters( 'apft_person_display_name', $name, $person );
    }

    /**
     * Full name by ID.
     *
     * @param  int $id apft_people.id.
     * @return string
     */
    public function name_full( $id ) {
        return $this->build_full_name( $this->get_cached_person( $id ) );
    }

    /**
     * First name by ID.
     *
     * @param  int $id apft_people.id.
     * @return string
     */
    public function name_first( $id ) {
        $p = $this->get_cached_person( $id );
        return ( $p ? (string) ($p->firstname ?? '') : '' );
    }

    /**
     * Birth date string.
     *
     * @param  int   $id   apft_people.id.
     * @param  array $meta Chart settings.
     * @return string
     */
    public function dob_full( $id, $meta ) {
        $p = $this->get_cached_person( $id );
        if ( !$p ) {
            return '';
        }
        if ( $p->living && !current_user_can( 'manage_options' ) ) {
            return '';
        }
        return (string) ($p->birthdate ?? '');
    }

    /**
     * Birth year only.
     *
     * @param  int   $id   apft_people.id.
     * @param  array $meta Chart settings.
     * @return string
     */
    public function dob_year( $id, $meta ) {
        $p = $this->get_cached_person( $id );
        if ( !$p || $p->living && !current_user_can( 'manage_options' ) ) {
            return '';
        }
        if ( $p->birthdatetr ) {
            return substr( (string) $p->birthdatetr, 0, 4 );
        }
        return ( preg_match( '/(\\d{4})/', (string) ($p->birthdate ?? ''), $m ) ? $m[1] : '' );
    }

    /**
     * Death date string.
     *
     * @param  int   $id   apft_people.id.
     * @param  array $meta Chart settings.
     * @return string
     */
    public function dod_full( $id, $meta ) {
        $p = $this->get_cached_person( $id );
        if ( !$p || $p->living && !current_user_can( 'manage_options' ) ) {
            return '';
        }
        return (string) ($p->deathdate ?? '');
    }

    /**
     * Death year only.
     *
     * @param  int   $id   apft_people.id.
     * @param  array $meta Chart settings.
     * @return string
     */
    public function dod_year( $id, $meta ) {
        $p = $this->get_cached_person( $id );
        if ( !$p || $p->living && !current_user_can( 'manage_options' ) ) {
            return '';
        }
        if ( $p->deathdatetr ) {
            return substr( (string) $p->deathdatetr, 0, 4 );
        }
        return ( preg_match( '/(\\d{4})/', (string) ($p->deathdate ?? ''), $m ) ? $m[1] : '' );
    }

    /**
     * Formatted birth date for tree boxes.
     *
     * @param  int   $id   apft_people.id.
     * @param  array $meta Chart settings.
     * @return string
     */
    public function date_of_birth( $id, $meta ) {
        return ( isset( $meta['date_format'] ) && 'year' === $meta['date_format'] ? $this->dob_year( $id, $meta ) : $this->dob_full( $id, $meta ) );
    }

    /**
     * Formatted death date for tree boxes.
     *
     * @param  int   $id   apft_people.id.
     * @param  array $meta Chart settings.
     * @return string
     */
    public function date_of_death( $id, $meta ) {
        return ( isset( $meta['date_format'] ) && 'year' === $meta['date_format'] ? $this->dod_year( $id, $meta ) : $this->dod_full( $id, $meta ) );
    }

    // ── Tree data builder ─────────────────────────────────────────────────────
    /**
     * Build the flat tree data array for a gedcom tree.
     *
     * Replaces old get_tree() which used WP_Query + N+1 get_post_meta calls.
     * Uses three queries: all people, all families, all children.
     *
     * @param  string $gedcom Tree identifier (was taxonomy term ID in v1.x).
     * @return array  Array of person objects with relationship fields attached.
     */
    public function get_tree( $gedcom ) {
        $this->load_people_cache( $gedcom );
        $families = \AncestorPress\Core\Families_Table::get_by_tree( $gedcom );
        $children = \AncestorPress\Core\Children_Table::get_by_tree( $gedcom );
        // familyID → family row.
        $fam_by_ref = array();
        foreach ( $families as $fam ) {
            $fam_by_ref[$fam->familyID] = $fam;
        }
        // familyID → array of child personIDs.
        $children_by_fam = array();
        foreach ( $children as $child ) {
            $children_by_fam[$child->familyID][] = $child->personID;
        }
        $data = array();
        foreach ( self::$people_cache as $person ) {
            // Spouse families.
            $partners = array();
            foreach ( $families as $fam ) {
                if ( $fam->husband !== $person->personID && $fam->wife !== $person->personID ) {
                    continue;
                }
                $sp_ref = ( $fam->husband === $person->personID ? $fam->wife : $fam->husband );
                if ( $sp_ref ) {
                    $sp_id = $this->get_member_id( $gedcom, $sp_ref );
                    if ( $sp_id ) {
                        $partners[] = $sp_id;
                    }
                }
            }
            $person->partners = array_values( array_unique( array_filter( $partners ) ) );
            // Parent family.
            $father_id = null;
            $mother_id = null;
            foreach ( $children as $child ) {
                if ( $child->personID !== $person->personID ) {
                    continue;
                }
                if ( isset( $fam_by_ref[$child->familyID] ) ) {
                    $pf = $fam_by_ref[$child->familyID];
                    $father_id = ( $pf->husband ? $this->get_member_id( $gedcom, $pf->husband ) : null );
                    $mother_id = ( $pf->wife ? $this->get_member_id( $gedcom, $pf->wife ) : null );
                    break;
                }
            }
            $person->father = $father_id;
            $person->mother = $mother_id;
            // Compat fields for rendering code.
            $person->post_id = $person->personID;
            $person->name = $this->build_full_name( $person );
            $person->born = $person->birthdate ?? '';
            $person->died = $person->deathdate ?? '';
            $person->gender = $person->sex ?? '';
            $person->thumbsrc = $person->thumb_url ?? '';
            $data[] = $person;
        }
        return $data;
    }

    /**
     * Get the root person ID for a tree.
     *
     * @param  string $gedcom Tree identifier.
     * @return int|null apft_people.id or null.
     */
    public function get_root_by_family( $gedcom ) {
        $tree = $this->get_tree( $gedcom );
        $roots = array();
        foreach ( $tree as $person ) {
            if ( !$person->father && !$person->mother && empty( $person->partners ) ) {
                $roots[] = (int) $person->id;
            }
        }
        if ( !empty( $roots ) ) {
            return current( $roots );
        }
        return ( !empty( $tree ) ? (int) $tree[0]->id : null );
    }

    /**
     * Build recursive descendant tree structure.
     *
     * @param  int    $root    apft_people.id.
     * @param  string $gedcom  Tree identifier.
     * @param  array  $visited Loop guard.
     * @return array
     */
    public function create_tree_by_root( $root, $gedcom = '', &$visited = array() ) {
        $root = (int) $root;
        if ( !$root || in_array( $root, $visited, true ) ) {
            return array();
        }
        $visited[] = $root;
        $person = $this->get_cached_person( $root );
        if ( !$person ) {
            return array();
        }
        if ( !$gedcom ) {
            $gedcom = $person->gedcom;
        }
        $tree = array(
            'ind'   => $root,
            'title' => $this->build_full_name( $person ),
            'sex'   => $person->sex ?? '',
        );
        $families = \AncestorPress\Core\Families_Table::get_for_spouse( $gedcom, $person->personID );
        $sd = 0;
        foreach ( $families as $fam ) {
            $is_husb = $fam->husband === $person->personID;
            $spouse_ref = ( $is_husb ? $fam->wife : $fam->husband );
            $spouse_id = ( $spouse_ref ? $this->get_member_id( $gedcom, $spouse_ref ) : null );
            $chil_rows = \AncestorPress\Core\Children_Table::get_by_family( $gedcom, $fam->familyID );
            $chils = array();
            foreach ( $chil_rows as $cr ) {
                $chil_id = $this->get_member_id( $gedcom, $cr->personID );
                if ( $chil_id && !in_array( $chil_id, $visited, true ) ) {
                    $child_tree = $this->create_tree_by_root( $chil_id, $gedcom, $visited );
                    if ( !empty( $child_tree ) ) {
                        $chils[] = $child_tree;
                    }
                }
            }
            if ( $spouse_id || !empty( $chils ) ) {
                if ( $spouse_id ) {
                    $tree['fam'][$sd]['spouse'] = $spouse_id;
                }
                if ( !empty( $chils ) ) {
                    $tree['fam'][$sd]['chil'] = $chils;
                }
                $sd++;
            }
        }
        return $tree;
    }

    /**
     * Build recursive ancestor tree structure.
     *
     * @param  int    $root    apft_people.id.
     * @param  string $gedcom  Tree identifier.
     * @param  array  $visited Loop guard.
     * @return array
     */
    public function create_tree_by_root_alt( $root, $gedcom = '', &$visited = array() ) {
        $root = (int) $root;
        if ( !$root || in_array( $root, $visited, true ) ) {
            return array();
        }
        $visited[] = $root;
        $person = $this->get_cached_person( $root );
        if ( !$person ) {
            return array();
        }
        if ( !$gedcom ) {
            $gedcom = $person->gedcom;
        }
        $tree = array(
            'ind'   => $root,
            'title' => $this->build_full_name( $person ),
            'sex'   => $person->sex ?? '',
        );
        $child_rows = \AncestorPress\Core\Children_Table::get_by_person( $gedcom, $person->personID );
        foreach ( $child_rows as $key => $cr ) {
            $parent_fam = \AncestorPress\Core\Families_Table::get_by_ref( $gedcom, $cr->familyID );
            if ( !$parent_fam ) {
                continue;
            }
            if ( $parent_fam->husband ) {
                $f_id = $this->get_member_id( $gedcom, $parent_fam->husband );
                if ( $f_id ) {
                    $tree['fam'][$key]['father'] = $this->create_tree_by_root_alt( $f_id, $gedcom, $visited );
                }
            }
            if ( $parent_fam->wife ) {
                $m_id = $this->get_member_id( $gedcom, $parent_fam->wife );
                if ( $m_id ) {
                    $tree['fam'][$key]['mother'] = $this->create_tree_by_root_alt( $m_id, $gedcom, $visited );
                }
            }
        }
        return $tree;
    }

    // ── Tree node display ─────────────────────────────────────────────────────
    /**
     * Render toolbar overlay for a person node.
     *
     * @param  int   $id   apft_people.id.
     * @param  array $meta Chart settings.
     * @return void
     */
    public function toolbarlink( $id, $meta ) {
        $id = (int) $id;
        if ( !$id ) {
            return;
        }
        $person = $this->get_cached_person( $id );
        if ( !$person ) {
            return;
        }
        $single_page_link = isset( $meta['box']['single_page_link'] ) && 'on' === (string) $meta['box']['single_page_link'];
        $tree_nav_link = isset( $meta['box']['tree_nav_link'] ) && 'on' === (string) $meta['box']['tree_nav_link'];
        $permalink = $this->person_permalink( $id );
        $ftlink = add_query_arg( 'ancestor', $id, $permalink );
        ?>
		<div class="toolbar" id="toolbar<?php 
        echo esc_attr( $id );
        ?>">
			<div class="toolbar-inner">
				<?php 
        if ( $single_page_link ) {
            ?>
				<a class="toolbar-blogpage" href="<?php 
            echo esc_url( $permalink );
            ?>"
				   title="<?php 
            esc_attr_e( 'View information', 'ap-family-trees' );
            ?>">
					<img border="0" class="toolbar-blogpage"
					     src="<?php 
            echo esc_url( plugin_dir_url( __FILE__ ) . 'imgs/open-book.png' );
            ?>">
				</a>
				<?php 
        }
        ?>
				<?php 
        if ( $tree_nav_link ) {
            ?>
				<a class="toolbar-treenav" href="<?php 
            echo esc_url( $ftlink );
            ?>"
				   title="<?php 
            esc_attr_e( 'View family tree', 'ap-family-trees' );
            ?>">
					<img width="13" border="0" class="toolbar-treenav"
					     src="<?php 
            echo esc_url( plugin_dir_url( __FILE__ ) . 'imgs/tree.gif' );
            ?>">
				</a>
				<?php 
        }
        ?>
			</div>
		</div>
		<?php 
    }

    /**
     * Render the individual info box used inside each tree node.
     *
     * @param  int   $id   apft_people.id.
     * @param  array $meta Chart settings.
     * @return void
     */
    public function ind_box( $id, $meta ) {
        $id = (int) $id;
        if ( !$id ) {
            ?>
			<div class="apft-text-container">
				<a href="#"><div class="text-name"><?php 
            esc_html_e( 'N/A', 'ap-family-trees' );
            ?></div></a>
			</div>
			<?php 
            return;
        }
        $show_living_dates = isset( $meta['privacy']['show_living_dates'] ) && 'on' === (string) $meta['privacy']['show_living_dates'];
        $show_gender = isset( $meta['privacy']['show_gender'] ) && 'on' === (string) $meta['privacy']['show_gender'];
        $name_format = ( isset( $meta['name_format'] ) ? (string) $meta['name_format'] : 'full' );
        $wrap_names = isset( $meta['wrap_names'] ) && 'on' === (string) $meta['wrap_names'];
        $person = $this->get_cached_person( $id );
        if ( !$person ) {
            return;
        }
        $name_text = ( 'full' === $name_format || '' === $name_format ? $this->name_full( $id ) : $this->name_first( $id ) );
        if ( $wrap_names ) {
            $name_text = str_replace( ' ', "\n", $name_text );
        }
        $dob = $this->date_of_birth( $id, $meta );
        $dod = $this->date_of_death( $id, $meta );
        $birth_pfx = ( isset( $meta['date_birth_prefix'] ) ? $meta['date_birth_prefix'] : '' );
        $death_pfx = ( isset( $meta['death_date_prefix'] ) ? $meta['death_date_prefix'] : '' );
        $sep = ( $dob && $dod ? ' - ' : '' );
        $living_text = trim( (( $dob ? $birth_pfx : '' )) . ' ' . $dob . $sep . (( $dod ? $death_pfx : '' )) . ' ' . $dod );
        $permalink = $this->person_permalink( $id );
        ?>
		<div class="apft-text-container">
			<a href="<?php 
        echo esc_url( $permalink );
        ?>">
				<div class="text-name">
					<?php 
        echo wp_kses( $name_text, array(
            'br' => array(),
        ) );
        ?>
					<?php 
        if ( $show_gender && !empty( $person->sex ) ) {
            ?>
						(<?php 
            echo esc_html( $person->sex );
            ?>)
					<?php 
        }
        ?>
				</div>
			</a>
			<?php 
        if ( $show_living_dates && $living_text ) {
            ?>
			<div class="text-other">&nbsp;<?php 
            echo esc_html( $living_text );
            ?>&nbsp;</div>
			<?php 
        }
        ?>
		</div>
		<?php 
    }

    // ── Member profile ────────────────────────────────────────────────────────
    /**
     * Render full HTML for a member profile page.
     *
     * @param  int $id apft_people.id.
     * @return string  HTML (all internally escaped).
     */
    /**
     * Render full HTML for a member profile page.
     *
     * @param  int $id apft_people.id (primary key).
     * @return string  HTML (all internally escaped).
     */
    public function member_html( $id, $options = array() ) {
        $id = (int) $id;
        $person = $this->get_cached_person( $id );
        if ( !$person ) {
            return '';
        }
        // Resolve display options with defaults.
        $apft_show_gallery = !isset( $options['gallery'] ) || $options['gallery'];
        $apft_border_opt = $options['border'] ?? '';
        $apft_bg_opt = $options['background'] ?? '';
        // Build wrapper inline style for border and background.
        $apft_wrap_style = '';
        if ( 'none' === strtolower( $apft_border_opt ) ) {
            $apft_wrap_style .= 'border:none;';
        } elseif ( $apft_border_opt ) {
            $apft_wrap_style .= 'border:2px solid ' . esc_attr( $apft_border_opt ) . ';border-radius:4px;padding:24px;';
        }
        if ( 'none' === strtolower( $apft_bg_opt ) ) {
            $apft_wrap_style .= 'background:transparent;';
        } elseif ( $apft_bg_opt ) {
            $apft_wrap_style .= 'background:' . esc_attr( $apft_bg_opt ) . ';';
        }
        $gedcom = $person->gedcom;
        $name = $this->build_full_name( $person );
        // ── Birth / death years for subtitle ──────────────────────────────────
        $birth_year = '';
        $death_year = '';
        if ( !empty( $person->birthdatetr ) ) {
            $birth_year = substr( $person->birthdatetr, 0, 4 );
        }
        if ( !empty( $person->deathdatetr ) ) {
            $death_year = substr( $person->deathdatetr, 0, 4 );
        }
        // ── Spouse families ───────────────────────────────────────────────────
        $spouse_fams = \AncestorPress\Core\Families_Table::get_for_spouse( $gedcom, $person->personID );
        $family_data = array();
        foreach ( $spouse_fams as $fi => $fam ) {
            $is_husb = $fam->husband === $person->personID;
            $father_id = ( $fam->husband ? $this->get_member_id( $gedcom, $fam->husband ) : null );
            $mother_id = ( $fam->wife ? $this->get_member_id( $gedcom, $fam->wife ) : null );
            $spouse_id = ( $is_husb ? $mother_id : $father_id );
            $family_data[$fi] = array(
                'spouse'   => $this->relative_display( $spouse_id ),
                'marrdate' => $fam->marrdate ?? '',
                'chil'     => array(),
            );
            $chil_rows = \AncestorPress\Core\Children_Table::get_by_family( $gedcom, $fam->familyID );
            foreach ( $chil_rows as $cr ) {
                $chil_id = $this->get_member_id( $gedcom, $cr->personID );
                if ( $chil_id && $chil_id !== $id ) {
                    $family_data[$fi]['chil'][] = $this->relative_display( $chil_id );
                }
            }
        }
        // ── Parent families ───────────────────────────────────────────────────
        $child_rows = \AncestorPress\Core\Children_Table::get_by_person( $gedcom, $person->personID );
        $parent_data = array();
        foreach ( $child_rows as $pi => $cr ) {
            $pfam = \AncestorPress\Core\Families_Table::get_by_ref( $gedcom, $cr->familyID );
            if ( !$pfam ) {
                continue;
            }
            $father_id = ( $pfam->husband ? $this->get_member_id( $gedcom, $pfam->husband ) : null );
            $mother_id = ( $pfam->wife ? $this->get_member_id( $gedcom, $pfam->wife ) : null );
            $parent_data[$pi] = array(
                'father' => $this->relative_display( $father_id ),
                'mother' => $this->relative_display( $mother_id ),
                'sibs'   => array(),
            );
            $sib_rows = \AncestorPress\Core\Children_Table::get_by_family( $gedcom, $cr->familyID );
            foreach ( $sib_rows as $sr ) {
                $sib_id = $this->get_member_id( $gedcom, $sr->personID );
                if ( $sib_id && $sib_id !== $id ) {
                    $parent_data[$pi]['sibs'][] = $this->relative_display( $sib_id );
                }
            }
        }
        // ── Events ────────────────────────────────────────────────────────────
        $events_raw = \AncestorPress\Core\Events_Table::get_by_person( $gedcom, $person->personID );
        $birth = array();
        $death = array();
        $other = array();
        $event_labels = apply_filters( 'apft_event_labels', array(
            'BURI'  => __( 'Burial', 'ap-family-trees' ),
            'ADOP'  => __( 'Adoption', 'ap-family-trees' ),
            'BAPM'  => __( 'Baptism', 'ap-family-trees' ),
            'BARM'  => __( 'Bar Mitzvah', 'ap-family-trees' ),
            'BASM'  => __( 'Bat Mitzvah', 'ap-family-trees' ),
            'BLES'  => __( 'Blessing', 'ap-family-trees' ),
            'CENS'  => __( 'Census', 'ap-family-trees' ),
            'CHR'   => __( 'Christening', 'ap-family-trees' ),
            'CHRA'  => __( 'Adult Christening', 'ap-family-trees' ),
            'CONF'  => __( 'Confirmation', 'ap-family-trees' ),
            'CREM'  => __( 'Cremation', 'ap-family-trees' ),
            'EDUC'  => __( 'Education', 'ap-family-trees' ),
            'EMIG'  => __( 'Emigration', 'ap-family-trees' ),
            'FCOM'  => __( 'First Communion', 'ap-family-trees' ),
            'GRAD'  => __( 'Graduation', 'ap-family-trees' ),
            'IMMI'  => __( 'Immigration', 'ap-family-trees' ),
            'NATU'  => __( 'Naturalization', 'ap-family-trees' ),
            'OCCU'  => __( 'Occupation', 'ap-family-trees' ),
            'ORDN'  => __( 'Ordination', 'ap-family-trees' ),
            'PROB'  => __( 'Probate', 'ap-family-trees' ),
            'RELI'  => __( 'Religion', 'ap-family-trees' ),
            'RESI'  => __( 'Residence', 'ap-family-trees' ),
            'RETI'  => __( 'Retirement', 'ap-family-trees' ),
            'WILL'  => __( 'Will', 'ap-family-trees' ),
            'CAST'  => __( 'Caste', 'ap-family-trees' ),
            'NATI'  => __( 'Nationality', 'ap-family-trees' ),
            'TITL'  => __( 'Title', 'ap-family-trees' ),
            'MILI'  => __( 'Military Service', 'ap-family-trees' ),
            '_MILI' => __( 'Military Service', 'ap-family-trees' ),
        ) );
        foreach ( $events_raw as $e ) {
            $t = strtoupper( $e->eventtypeID );
            if ( 'BIRT' === $t ) {
                $birth[] = $e;
            } elseif ( 'DEAT' === $t ) {
                $death[] = $e;
            } else {
                $other[] = $e;
            }
        }
        // Fallback: if no BIRT/DEAT events, synthesise from direct person columns.
        if ( empty( $birth ) && (!empty( $person->birthdate ) || !empty( $person->birthplace )) ) {
            $birth[] = (object) array(
                'eventtypeID' => 'BIRT',
                'eventdate'   => $person->birthdate ?? '',
                'eventplace'  => $person->birthplace ?? '',
            );
        }
        if ( empty( $death ) && (!empty( $person->deathdate ) || !empty( $person->deathplace )) ) {
            $death[] = (object) array(
                'eventtypeID' => 'DEAT',
                'eventdate'   => $person->deathdate ?? '',
                'eventplace'  => $person->deathplace ?? '',
            );
        }
        // Person-direct events (burial/cremation, baptism, confirmation) are
        // stored in people-table columns like BIRT/DEAT - the importer writes
        // them to columns and the exporter reads them back (see
        // Gedcom_Exporter::PERSON_DIRECT_TAGS), so they never appear in the
        // events table. Synthesise them for display when a matching event row is
        // not already present; without this they were stored and exported
        // correctly but silently missing from the public profile.
        $apft_have_event = array();
        foreach ( $other as $apft_e ) {
            $apft_have_event[strtoupper( $apft_e->eventtypeID )] = true;
        }
        // Burial and cremation share the burial* columns; burialtype 1 = cremation.
        if ( (!empty( $person->burialdate ) || !empty( $person->burialplace )) && empty( $apft_have_event['BURI'] ) && empty( $apft_have_event['CREM'] ) ) {
            $other[] = (object) array(
                'eventtypeID' => ( 1 === (int) ($person->burialtype ?? 0) ? 'CREM' : 'BURI' ),
                'eventdate'   => $person->burialdate ?? '',
                'eventplace'  => $person->burialplace ?? '',
            );
        }
        if ( (!empty( $person->baptdate ) || !empty( $person->baptplace )) && empty( $apft_have_event['BAPM'] ) ) {
            $other[] = (object) array(
                'eventtypeID' => 'BAPM',
                'eventdate'   => $person->baptdate ?? '',
                'eventplace'  => $person->baptplace ?? '',
            );
        }
        if ( (!empty( $person->confdate ) || !empty( $person->confplace )) && empty( $apft_have_event['CONF'] ) ) {
            $other[] = (object) array(
                'eventtypeID' => 'CONF',
                'eventdate'   => $person->confdate ?? '',
                'eventplace'  => $person->confplace ?? '',
            );
        }
        // ── Notes ─────────────────────────────────────────────────────────────
        $note_links = \AncestorPress\Core\Note_Links_Table::get_by_person( $gedcom, $person->personID );
        $notes = array();
        foreach ( $note_links as $nl ) {
            $note = \AncestorPress\Core\Notes_Table::get_by_ref( $gedcom, $nl->noteID );
            if ( $note ) {
                $notes[] = $note->note;
            }
        }
        // ── Render ────────────────────────────────────────────────────────────
        $apft_profile_url = $this->person_permalink( $id );
        ob_start();
        ?>
		<article class="apft-profile" itemscope itemtype="https://schema.org/Person"<?php 
        if ( $apft_wrap_style ) {
            echo ' style="' . esc_attr( $apft_wrap_style ) . '"';
        }
        ?>>
			<header class="apft-profile-header">
				<?php 
        // Primary profile photo - shown for all users when available.
        // Reads the media/medialinks defphoto (spec-01 item 4) and falls
        // back to profile_images then the thumbnail during the transition.
        $apft_primary_url = ( class_exists( 'AncestorPress\\Core\\Media' ) ? \AncestorPress\Core\Media::get_display_photo_url( $gedcom, $person->personID ) : '' );
        if ( '' === $apft_primary_url ) {
            $apft_primary_img = \AncestorPress\Core\Profile_Images_Table::get_primary( $gedcom, $person->personID );
            $apft_primary_url = ( $apft_primary_img ? $apft_primary_img->url ?? '' : '' );
        }
        if ( '' === $apft_primary_url ) {
            $apft_primary_url = $person->thumb_url ?? '';
        }
        if ( $apft_primary_url ) {
            ?>
				<img src="<?php 
            echo esc_url( $apft_primary_url );
            ?>" alt="<?php 
            echo esc_attr( $name );
            ?>" class="apft-profile-photo" itemprop="image">
				<?php 
        }
        ?>
				<div class="apft-profile-header-text">
					<h1 class="apft-profile-name" itemprop="name">
						<a href="<?php 
        echo esc_url( $apft_profile_url );
        ?>" class="apft-profile-name-link"><?php 
        echo esc_html( $name );
        ?></a>
					</h1>
					<?php 
        if ( $birth_year || $death_year ) {
            ?>
					<p class="apft-profile-years">
						<?php 
            if ( $birth_year && $death_year ) {
                echo esc_html( $birth_year . ' – ' . $death_year );
            } elseif ( $birth_year ) {
                /* translators: %s: birth year */
                printf( esc_html__( 'Born %s', 'ap-family-trees' ), esc_html( $birth_year ) );
            } elseif ( $death_year ) {
                /* translators: %s: death year */
                printf( esc_html__( 'Died %s', 'ap-family-trees' ), esc_html( $death_year ) );
            }
            ?>
					</p>
					<?php 
        }
        ?>
					<?php 
        $sex_label = '';
        if ( !empty( $person->sex ) ) {
            if ( 'M' === $person->sex ) {
                $sex_label = __( 'Male', 'ap-family-trees' );
            } elseif ( 'F' === $person->sex ) {
                $sex_label = __( 'Female', 'ap-family-trees' );
            }
        }
        if ( $sex_label ) {
            ?>
					<span class="apft-profile-sex"><?php 
            echo esc_html( $sex_label );
            ?></span>
					<?php 
        }
        ?>
				</div>
			</header>
			<?php 
        do_action( 'apft_profile_after_header', $person, $gedcom );
        ?>

			<div class="apft-profile-body">

				<?php 
        if ( $birth || $death ) {
            ?>
				<section class="apft-profile-section apft-profile-vitals">
					<h2 class="apft-profile-section-title"><?php 
            esc_html_e( 'Vital Records', 'ap-family-trees' );
            ?></h2>
					<dl class="apft-profile-dl">
					<?php 
            foreach ( $birth as $b ) {
                ?>
						<div class="apft-profile-dl-row">
							<dt><?php 
                esc_html_e( 'Born', 'ap-family-trees' );
                ?></dt>
							<dd itemprop="birthDate"><?php 
                echo esc_html( $b->eventdate );
                if ( $b->eventplace ) {
                    echo '<span class="apft-profile-place"> &mdash; ' . esc_html( $b->eventplace ) . '</span>';
                }
                ?></dd>
						</div>
					<?php 
            }
            ?>
					<?php 
            foreach ( $death as $d ) {
                ?>
						<div class="apft-profile-dl-row">
							<dt><?php 
                esc_html_e( 'Died', 'ap-family-trees' );
                ?></dt>
							<dd itemprop="deathDate"><?php 
                echo esc_html( $d->eventdate );
                if ( $d->eventplace ) {
                    echo '<span class="apft-profile-place"> &mdash; ' . esc_html( $d->eventplace ) . '</span>';
                }
                ?></dd>
						</div>
					<?php 
            }
            ?>
					</dl>
				</section>
				<?php 
        }
        ?>

				<?php 
        if ( !empty( $parent_data ) ) {
            ?>
				<section class="apft-profile-section apft-profile-parents">
					<h2 class="apft-profile-section-title"><?php 
            esc_html_e( 'Parents &amp; Siblings', 'ap-family-trees' );
            ?></h2>
					<?php 
            foreach ( $parent_data as $pf ) {
                ?>
					<div class="apft-profile-family-group">
						<ul class="apft-profile-relations">
						<?php 
                if ( $pf['father']['name'] ) {
                    ?>
							<li class="apft-profile-relation apft-relation-father">
								<span class="apft-relation-label"><?php 
                    esc_html_e( 'Father', 'ap-family-trees' );
                    ?></span>
								<?php 
                    echo $this->render_relation_name( $pf['father'] );
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper escapes internally.
                    ?>
							</li>
						<?php 
                }
                ?>
						<?php 
                if ( $pf['mother']['name'] ) {
                    ?>
							<li class="apft-profile-relation apft-relation-mother">
								<span class="apft-relation-label"><?php 
                    esc_html_e( 'Mother', 'ap-family-trees' );
                    ?></span>
								<?php 
                    echo $this->render_relation_name( $pf['mother'] );
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper escapes internally.
                    ?>
							</li>
						<?php 
                }
                ?>
						<?php 
                foreach ( $pf['sibs'] as $sib ) {
                    ?>
							<li class="apft-profile-relation apft-relation-sibling">
								<span class="apft-relation-label"><?php 
                    esc_html_e( 'Sibling', 'ap-family-trees' );
                    ?></span>
								<?php 
                    echo $this->render_relation_name( $sib );
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper escapes internally.
                    ?>
							</li>
						<?php 
                }
                ?>
						</ul>
					</div>
					<?php 
            }
            ?>
				</section>
				<?php 
        }
        ?>

				<?php 
        if ( !empty( $family_data ) ) {
            ?>
				<section class="apft-profile-section apft-profile-spouse">
					<h2 class="apft-profile-section-title"><?php 
            esc_html_e( 'Spouse &amp; Children', 'ap-family-trees' );
            ?></h2>
					<?php 
            foreach ( $family_data as $ff ) {
                ?>
					<div class="apft-profile-family-group">
						<ul class="apft-profile-relations">
						<?php 
                if ( $ff['spouse']['name'] ) {
                    ?>
							<li class="apft-profile-relation apft-relation-spouse">
								<span class="apft-relation-label"><?php 
                    esc_html_e( 'Spouse', 'ap-family-trees' );
                    ?></span>
								<?php 
                    echo $this->render_relation_name( $ff['spouse'] );
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper escapes internally.
                    ?>
								<?php 
                    if ( $ff['marrdate'] ) {
                        ?>
									<span class="apft-relation-date"><?php 
                        echo esc_html( $ff['marrdate'] );
                        ?></span>
								<?php 
                    }
                    ?>
							</li>
						<?php 
                }
                ?>
						<?php 
                foreach ( $ff['chil'] as $chil ) {
                    ?>
							<li class="apft-profile-relation apft-relation-child">
								<span class="apft-relation-label"><?php 
                    esc_html_e( 'Child', 'ap-family-trees' );
                    ?></span>
								<?php 
                    echo $this->render_relation_name( $chil );
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper escapes internally.
                    ?>
							</li>
						<?php 
                }
                ?>
						</ul>
					</div>
					<?php 
            }
            ?>
				</section>
				<?php 
        }
        ?>

				<?php 
        if ( !empty( $other ) ) {
            ?>
				<section class="apft-profile-section apft-profile-events">
					<h2 class="apft-profile-section-title"><?php 
            esc_html_e( 'Life Events', 'ap-family-trees' );
            ?></h2>
					<dl class="apft-profile-dl">
					<?php 
            foreach ( $other as $e ) {
                $label = $event_labels[strtoupper( $e->eventtypeID )] ?? ucfirst( strtolower( $e->eventtypeID ) );
                ?>
						<div class="apft-profile-dl-row">
							<dt><?php 
                echo esc_html( $label );
                ?></dt>
							<dd><?php 
                echo esc_html( $e->eventdate );
                if ( $e->eventplace ) {
                    echo '<span class="apft-profile-place"> &mdash; ' . esc_html( $e->eventplace ) . '</span>';
                }
                ?></dd>
						</div>
					<?php 
            }
            ?>
					</dl>
				</section>
				<?php 
        }
        ?>

				<?php 
        ?>
				<?php 
        do_action( 'apft_profile_after_content', $person, $gedcom );
        ?>
			</div><!-- .apft-profile-body -->
		</article><!-- .apft-profile -->
		<?php 
        return ob_get_clean();
    }

    // ── Chart settings ────────────────────────────────────────────────────────
    /**
     * Default chart display settings.
     *
     * @return array
     */
    public function default_tree_meta() {
        return array(
            'chart_type'  => 'descendant',
            'name_format' => 'full',
            'align'       => 'off',
            'wrap_names'  => 'off',
            'date_format' => 'full',
            'thumb'       => array(
                'show' => 'off',
            ),
            'box'         => array(
                'enable_toolbar'   => 'off',
                'single_page_link' => 'off',
                'tree_nav_link'    => 'off',
            ),
            'privacy'     => array(
                'show_spouse'          => 'on',
                'show_only_one_spouse' => 'off',
                'show_living_dates'    => 'on',
                'preview_visitor'      => '',
                'excluded_ids'         => array(),
                'show_gender'          => 'off',
            ),
        );
    }

    /**
     * Merge saved chart settings over defaults.
     *
     * @param  array $defaults Default settings.
     * @param  array $saved    Saved settings.
     * @param  bool  $use_default Use defaults entirely.
     * @return array
     */
    public function merge_chart( $defaults, $saved, $use_default = false ) {
        if ( $use_default || empty( $saved ) ) {
            return $defaults;
        }
        return array_replace_recursive( $defaults, $saved );
    }

    /**
     * Load chart settings from apft_charts.
     *
     * @param  int $chart_id apft_charts.id.
     * @return array
     */
    public function load_chart_settings( $chart_id ) {
        $chart = APFT_Charts_Table::get( (int) $chart_id );
        if ( !$chart || empty( $chart->settings ) ) {
            return array();
        }
        $settings = json_decode( $chart->settings, true );
        return ( is_array( $settings ) ? $settings : array() );
    }

    // ── IE detection ─────────────────────────────────────────────────────────
    /**
     * Detect Internet Explorer.
     *
     * @return bool
     */
    public function ae_detect_ie() {
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $ua = ( isset( $_SERVER['HTTP_USER_AGENT'] ) ? wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '' );
        return preg_match( '~MSIE|Internet Explorer~i', $ua ) || false !== strpos( $ua, 'Trident/7.0; rv:11.0' );
    }

    /**
     * [apft-family-tree family=gedcom root=123 style=11]
     *
     * @param  array  $atts    Shortcode attributes.
     * @param  string $content Unused.
     * @return string
     */
    public function apft_family_tree_shortcode( $atts, $content = null ) {
        $atts = shortcode_atts( array(
            'family' => '',
            'tree'   => '',
            'root'   => '',
            'style'  => 11,
            'chart'  => '',
            'align'  => 'center',
        ), $atts, 'apft-family-tree' );
        // Allow tree= as an alias for family=
        if ( !$atts['family'] && $atts['tree'] ) {
            $atts['family'] = $atts['tree'];
        }
        $default_chart = $this->default_tree_meta();
        $meta = $default_chart;
        if ( $atts['chart'] ) {
            $saved = $this->load_chart_settings( (int) $atts['chart'] );
            if ( !empty( $saved ) ) {
                $meta = $this->merge_chart( $default_chart, $saved, false );
                if ( !$atts['family'] && isset( $meta['group_id'] ) ) {
                    $atts['family'] = $meta['group_id'];
                }
                if ( !$atts['root'] && isset( $meta['root_id'] ) ) {
                    $atts['root'] = $meta['root_id'];
                }
            }
        }
        $gedcom = sanitize_text_field( $atts['family'] );
        if ( !$gedcom ) {
            return '<p class="apft-error">' . esc_html__( 'A tree identifier is required. Use [apft-family-tree family=your-tree-slug]', 'ap-family-trees' ) . '</p>';
        }
        $style = (int) $atts['style'];
        $align = sanitize_text_field( $atts['align'] );
        $this->load_people_cache( $gedcom );
        $root = ( $atts['root'] ? (int) $atts['root'] : null );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_GET['ancestor'] ) ) {
            $requested = absint( wp_unslash( $_GET['ancestor'] ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $requested = $this->validate_root_in_tree( $requested, $gedcom );
            if ( $requested ) {
                $root = $requested;
            }
        }
        if ( !$root ) {
            $root = $this->get_root_by_family( $gedcom );
        }
        if ( !$root ) {
            return '<p class="apft-error">' . esc_html__( 'No members found in this tree.', 'ap-family-trees' ) . '</p>';
        }
        // Premium chart styles go via more_tree filter.
        if ( !in_array( $style, array(1, 11, 12), true ) ) {
            return apply_filters(
                'apft_more_tree',
                $root,
                $style,
                $gedcom,
                $meta
            );
        }
        $meta['chart_id'] = ( isset( $atts['chart'] ) ? (int) $atts['chart'] : 0 );
        return $this->apft_family_default(
            $root,
            $gedcom,
            $align,
            $meta
        );
    }

    /**
     * Render the default HTML chart.
     *
     * @param  int    $root   apft_people.id.
     * @param  string $gedcom Tree identifier.
     * @param  string $align  'center'|'left'.
     * @param  array  $meta   Display settings.
     * @return string
     */
    /**
     * Convert the recursive PHP tree array into a JSON-safe node object.
     * Each node = one person + their first family (spouse + children).
     *
     * @param  array $tree     Output of create_tree_by_root().
     * @param  int   $max_gen  Maximum generations to include (0 = all).
     * @param  int   $depth    Current recursion depth.
     * @return array|null
     */
    private function tree_to_json_node(
        $tree,
        $max_gen = 0,
        $depth = 0,
        $hide_private = false,
        $excluded_ids = array()
    ) {
        if ( empty( $tree ) || !isset( $tree['ind'] ) ) {
            return null;
        }
        // Exclude chart-specific excluded persons (after the guard above, so a
        // malformed/empty node cannot raise an undefined-key warning on PHP 8).
        if ( !empty( $excluded_ids ) && in_array( (int) $tree['ind'], $excluded_ids, true ) ) {
            return null;
        }
        if ( $max_gen > 0 && $depth >= $max_gen ) {
            return null;
        }
        // Exclude private records for non-admins, or when admin is previewing as visitor.
        $apft_check_privacy = $hide_private || !current_user_can( 'manage_options' );
        if ( $apft_check_privacy ) {
            $apft_person = \AncestorPress\Core\People_Table::get( (int) $tree['ind'] );
            if ( $apft_person && !empty( $apft_person->private ) ) {
                return null;
            }
        }
        $node = array(
            'personId' => (int) $tree['ind'],
            'spouseId' => null,
            'children' => array(),
            'families' => array(),
        );
        if ( !empty( $tree['fam'] ) ) {
            foreach ( $tree['fam'] as $fam ) {
                $family_spouse_id = null;
                if ( !empty( $fam['spouse'] ) ) {
                    $apft_sp_ok = true;
                    if ( $apft_check_privacy ) {
                        $apft_sp_db = \AncestorPress\Core\People_Table::get( (int) $fam['spouse'] );
                        if ( $apft_sp_db && !empty( $apft_sp_db->private ) ) {
                            $apft_sp_ok = false;
                        }
                    }
                    if ( $apft_sp_ok ) {
                        $family_spouse_id = (int) $fam['spouse'];
                        // Keep first valid spouse as primary for backward compat.
                        if ( null === $node['spouseId'] ) {
                            $node['spouseId'] = $family_spouse_id;
                        }
                    }
                }
                $family_children = array();
                if ( !empty( $fam['chil'] ) ) {
                    foreach ( $fam['chil'] as $child ) {
                        $child_node = $this->tree_to_json_node(
                            $child,
                            $max_gen,
                            $depth + 1,
                            $hide_private,
                            $excluded_ids
                        );
                        if ( $child_node ) {
                            $node['children'][] = $child_node;
                            $family_children[] = $child_node;
                        }
                    }
                }
                // Only record the family if it has a spouse or children.
                if ( null !== $family_spouse_id || !empty( $family_children ) ) {
                    $node['families'][] = array(
                        'spouseId' => $family_spouse_id,
                        'children' => $family_children,
                    );
                }
            }
        }
        // If no families were recorded, collapse to a single family entry for uniformity.
        if ( empty( $node['families'] ) ) {
            $node['families'][] = array(
                'spouseId' => null,
                'children' => array(),
            );
        }
        return $node;
    }

    /**
     * Collect all unique person IDs referenced in a JSON node tree.
     *
     * @param  array|null $node JSON node from tree_to_json_node().
     * @param  array      $ids  Accumulator (passed by reference).
     * @return void
     */
    private function collect_ids_from_node( $node, &$ids ) {
        if ( !$node ) {
            return;
        }
        $ids[(int) $node['personId']] = true;
        // Collect all spouse IDs from all families (supports multiple marriages).
        if ( !empty( $node['families'] ) ) {
            foreach ( $node['families'] as $fam ) {
                if ( !empty( $fam['spouseId'] ) ) {
                    $ids[(int) $fam['spouseId']] = true;
                }
            }
        } elseif ( !empty( $node['spouseId'] ) ) {
            // Backward compat for nodes without families array.
            $ids[(int) $node['spouseId']] = true;
        }
        foreach ( $node['children'] as $child ) {
            $this->collect_ids_from_node( $child, $ids );
        }
    }

    /**
     * Build a flat map of person display data keyed by person DB ID.
     *
     * @param  array $ids  Associative array of person IDs as keys.
     * @param  bool  $show_dates Whether to include dates.
     * @return array
     */
    /**
     * Format a person's birth/death date for a chart box, honouring the chart's
     * "Year dates" (date_format = year) setting. Year-only prefers the
     * normalised *datetr column and falls back to the first 4-digit run in the
     * raw date string.
     *
     * @param  object $person    People row.
     * @param  string $which     'birth' or 'death'.
     * @param  bool   $year_only Reduce to the year only.
     * @return string
     */
    private function apft_box_date( $person, $which, $year_only ) {
        $raw = (string) ($person->{$which . 'date'} ?? '');
        if ( !$year_only || '' === $raw ) {
            return $raw;
        }
        $tr = (string) ($person->{$which . 'datetr'} ?? '');
        if ( '' !== $tr ) {
            return substr( $tr, 0, 4 );
        }
        return ( preg_match( '/(\\d{4})/', $raw, $m ) ? $m[1] : $raw );
    }

    /**
     * Format a person's chart-box name, honouring the chart's "Name format"
     * setting ('first' = given name only, otherwise the full name).
     *
     * @param  object $person      People row.
     * @param  string $name_format 'full' or 'first'.
     * @return string
     */
    private function apft_box_name( $person, $name_format ) {
        if ( 'first' === $name_format ) {
            return trim( (string) ($person->firstname ?? '') );
        }
        return trim( ($person->firstname ?? '') . ' ' . ($person->lastname ?? '') );
    }

    private function build_people_map(
        $ids,
        $show_dates = true,
        $date_format = 'full',
        $name_format = 'full'
    ) {
        $people = array();
        $is_admin = current_user_can( 'manage_options' );
        $year_only = 'year' === $date_format;
        foreach ( array_keys( $ids ) as $id ) {
            $person = $this->get_cached_person( (int) $id );
            if ( !$person ) {
                continue;
            }
            $is_private = !empty( $person->private ) && !$is_admin;
            $is_living = !empty( $person->living ) && !$is_admin;
            if ( $is_private ) {
                // Suppress all identifying data for private records on public-facing charts.
                $people[$id] = array(
                    'name'    => __( 'Private', 'ap-family-trees' ),
                    'birth'   => '',
                    'death'   => '',
                    'photo'   => '',
                    'private' => true,
                );
            } elseif ( $is_living ) {
                // Living persons: redact the name to "Living" (TNG-style) and
                // suppress dates/photo on public-facing charts.
                $people[$id] = array(
                    'name'    => __( 'Living', 'ap-family-trees' ),
                    'birth'   => '',
                    'death'   => '',
                    'photo'   => '',
                    'private' => false,
                );
            } else {
                $name = $this->apft_box_name( $person, $name_format );
                $people[$id] = array(
                    'name'       => ( $name ?: __( '(unknown)', 'ap-family-trees' ) ),
                    'birth'      => ( $show_dates ? $this->apft_box_date( $person, 'birth', $year_only ) : '' ),
                    'death'      => ( $show_dates ? $this->apft_box_date( $person, 'death', $year_only ) : '' ),
                    'photo'      => $this->get_the_post_thumbnail_url_tree( $id ),
                    'private'    => false,
                    'gender'     => $person->sex ?? '',
                    'profileUrl' => $this->person_permalink( $id ),
                );
            }
        }
        return $people;
    }

    /**
     * Convert create_tree_by_root_alt() output to a JSON-safe ancestor node.
     * Private records are excluded from public charts.
     *
     * @param  array $tree    Output of create_tree_by_root_alt().
     * @param  int   $max_gen Maximum ancestor generations (0 = all).
     * @param  int   $depth   Current depth.
     * @return array|null
     */
    private function pedigree_to_json_node(
        $tree,
        $max_gen = 0,
        $depth = 0,
        $hide_private = false,
        $excluded_ids = array()
    ) {
        if ( empty( $tree ) || !isset( $tree['ind'] ) ) {
            return null;
        }
        if ( $max_gen > 0 && $depth >= $max_gen ) {
            return null;
        }
        // Exclude chart-specific excluded persons.
        if ( !empty( $excluded_ids ) && in_array( (int) $tree['ind'], $excluded_ids, true ) ) {
            return null;
        }
        $apft_check_privacy = $hide_private || !current_user_can( 'manage_options' );
        if ( $apft_check_privacy ) {
            $apft_pr = \AncestorPress\Core\People_Table::get( (int) $tree['ind'] );
            if ( $apft_pr && !empty( $apft_pr->private ) ) {
                return null;
            }
        }
        $node = array(
            'personId' => (int) $tree['ind'],
            'father'   => null,
            'mother'   => null,
        );
        if ( !empty( $tree['fam'] ) ) {
            $fam = current( $tree['fam'] );
            if ( !empty( $fam['father']['ind'] ) ) {
                $node['father'] = $this->pedigree_to_json_node(
                    $fam['father'],
                    $max_gen,
                    $depth + 1,
                    $hide_private,
                    $excluded_ids
                );
            }
            if ( !empty( $fam['mother']['ind'] ) ) {
                $node['mother'] = $this->pedigree_to_json_node(
                    $fam['mother'],
                    $max_gen,
                    $depth + 1,
                    $hide_private,
                    $excluded_ids
                );
            }
        }
        return $node;
    }

    /**
     * Collect all person IDs from a pedigree JSON node tree.
     *
     * @param  array|null $node Pedigree node.
     * @param  array      $ids  Accumulator (passed by reference).
     * @return void
     */
    private function collect_ids_from_pedigree_node( $node, &$ids ) {
        if ( !$node ) {
            return;
        }
        $ids[(int) $node['personId']] = true;
        $this->collect_ids_from_pedigree_node( $node['father'] ?? null, $ids );
        $this->collect_ids_from_pedigree_node( $node['mother'] ?? null, $ids );
    }

    /**
     * Recursively render one node of the compact text chart as an HTML list item.
     *
     * @param  array|null $node    Tree node from tree_to_json_node().
     * @param  array      $people  People map keyed by person DB id.
     * @param  int        $depth   Current generation depth (0 = root).
     * @return string
     */
    private function render_compact_node( $node, array $people, int $depth ) : string {
        if ( !$node || !isset( $node['personId'] ) ) {
            return '';
        }
        $pid = (int) $node['personId'];
        $person = $people[$pid] ?? null;
        $name = ( $person ? esc_html( $person['name'] ) : esc_html__( '(unknown)', 'ap-family-trees' ) );
        $birth = ( $person && !empty( $person['birth'] ) ? esc_html( $person['birth'] ) : '' );
        $death = ( $person && !empty( $person['death'] ) ? esc_html( $person['death'] ) : '' );
        $dates = '';
        if ( $birth || $death ) {
            $dates = ' <span class="apft-cmp-dates">' . $birth;
            if ( $birth && $death ) {
                $dates .= ' – ';
            }
            $dates .= $death . '</span>';
        }
        $html = '<li class="apft-cmp-person">' . '<span class="apft-cmp-name">' . $name . '</span>' . $dates;
        // Show all spouses from families array (supports multiple marriages).
        if ( !empty( $node['families'] ) ) {
            foreach ( $node['families'] as $apft_fam_idx => $apft_fam ) {
                if ( empty( $apft_fam['spouseId'] ) ) {
                    continue;
                }
                $sp = $people[(int) $apft_fam['spouseId']] ?? null;
                if ( !$sp ) {
                    continue;
                }
                $sp_name = esc_html( $sp['name'] );
                $sp_birth = ( !empty( $sp['birth'] ) ? esc_html( $sp['birth'] ) : '' );
                $sp_death = ( !empty( $sp['death'] ) ? esc_html( $sp['death'] ) : '' );
                $sp_dates = '';
                if ( $sp_birth || $sp_death ) {
                    $sp_dates = ' <span class="apft-cmp-dates">' . $sp_birth;
                    if ( $sp_birth && $sp_death ) {
                        $sp_dates .= ' – ';
                    }
                    $sp_dates .= $sp_death . '</span>';
                }
                $marriage_label = ( count( $node['families'] ) > 1 ? ' <span class="apft-cmp-marriage-n">(' . ($apft_fam_idx + 1) . ')</span>' : '' );
                $html .= ' <span class="apft-cmp-spouse">× <span class="apft-cmp-name">' . $sp_name . '</span>' . $marriage_label . $sp_dates . '</span>';
            }
        } elseif ( !empty( $node['spouseId'] ) ) {
            // Backward compat fallback.
            $sp = $people[(int) $node['spouseId']] ?? null;
            if ( $sp ) {
                $sp_name = esc_html( $sp['name'] );
                $sp_dates = '';
                $sp_birth = ( !empty( $sp['birth'] ) ? esc_html( $sp['birth'] ) : '' );
                $sp_death = ( !empty( $sp['death'] ) ? esc_html( $sp['death'] ) : '' );
                if ( $sp_birth || $sp_death ) {
                    $sp_dates = ' <span class="apft-cmp-dates">' . $sp_birth . (( $sp_birth && $sp_death ? ' – ' : '' )) . $sp_death . '</span>';
                }
                $html .= ' <span class="apft-cmp-spouse">× <span class="apft-cmp-name">' . $sp_name . '</span>' . $sp_dates . '</span>';
            }
        }
        if ( !empty( $node['children'] ) ) {
            $html .= '<ul class="apft-cmp-list">';
            foreach ( $node['children'] as $child ) {
                $html .= $this->render_compact_node( $child, $people, $depth + 1 );
            }
            $html .= '</ul>';
        }
        $html .= '</li>';
        return $html;
    }

    /**
     * Build the appearance settings array from chart meta for JS consumption.
     * Falls back to brand defaults if a value is not set.
     *
     * @param array $meta Chart settings array.
     * @return array
     */
    private function build_appearance_settings( array $meta ) : array {
        $a = $meta['appearance'] ?? array();
        return array(
            'chartBg'    => $a['chartBg'] ?? '#F4F2EC',
            'boxBg'      => $a['boxBg'] ?? '#FFFFFF',
            'boxBorder'  => $a['boxBorder'] ?? '#C8C4BA',
            'boxBorderW' => (int) ($a['boxBorderW'] ?? 1),
            'boxRadius'  => (int) ($a['boxRadius'] ?? 4),
            'lineColor'  => $a['lineColor'] ?? '#9B9E9C',
            'lineW'      => (int) ($a['lineW'] ?? 1),
            'nameColor'  => $a['nameColor'] ?? '#C4831A',
            'dateColor'  => $a['dateColor'] ?? '#6B6E6C',
            'genderM'    => $a['genderM'] ?? '#5b8fcf',
            'genderF'    => $a['genderF'] ?? '#c96a8a',
            'compact'    => ( in_array( $a['compact'] ?? '', array('compact', 'ultra'), true ) ? $a['compact'] : 'comfortable' ),
        );
    }

    public function apft_family_default(
        $root = 0,
        $gedcom = '',
        $align = 'center',
        $meta = array()
    ) {
        // Translate slug or legacy numeric to the render code the drawing engine expects.
        $raw_type = $meta['chart_type'] ?? 'descendant';
        // Re-check the tier at render time: a chart saved under a higher plan (or
        // before a downgrade/expiry) must not keep rendering a locked chart type.
        // Falls back to the free Descendant Vertical chart when unavailable.
        if ( !APFT_Chart_Types::is_available( $raw_type ) ) {
            $raw_type = 'descendant';
        }
        $chart_type = APFT_Chart_Types::get_render_code( $raw_type );
        $rand = md5( uniqid( wp_rand(), true ) );
        $show_spouse = 'hide-spouse';
        if ( isset( $meta['align'] ) && 'on' === (string) $meta['align'] ) {
            $align = 'left';
        }
        if ( isset( $meta['privacy']['show_spouse'] ) && 'on' === (string) $meta['privacy']['show_spouse'] ) {
            $show_spouse = 'show-spouse';
        }
        $tree = $this->create_tree_by_root( $root, $gedcom );
        $tree_alt = $this->create_tree_by_root_alt( $root, $gedcom );
        // Read padding setting; default 2.5vw each side (95% effective width).
        $apft_padding = ( isset( $meta['chart_padding'] ) ? (float) $meta['chart_padding'] : 2.5 );
        $apft_padding = max( 0.0, min( 25.0, $apft_padding ) );
        $apft_padding_px = number_format(
            $apft_padding,
            1,
            '.',
            ''
        );
        ob_start();
        ?>
		<?php 
        if ( 61 === $chart_type ) {
            // ── Compact Text chart - PHP-rendered HTML, no SVG or panzoom ──────
            $c61_max_gen = ( isset( $meta['max_generations'] ) ? (int) $meta['max_generations'] : 0 );
            $c61_show_dates = isset( $meta['privacy']['show_living_dates'] ) && 'on' === (string) $meta['privacy']['show_living_dates'];
            $c61_hide_priv = isset( $meta['privacy']['preview_visitor'] ) && 'on' === (string) $meta['privacy']['preview_visitor'];
            $c61_excl = ( isset( $meta['excluded_ids'] ) && is_array( $meta['excluded_ids'] ) ? array_map( 'intval', $meta['excluded_ids'] ) : array() );
            $c61_tree = $this->tree_to_json_node(
                $tree,
                $c61_max_gen,
                0,
                $c61_hide_priv,
                $c61_excl
            );
            $c61_ids = array();
            $this->collect_ids_from_node( $c61_tree, $c61_ids );
            $c61_people = $this->build_people_map(
                $c61_ids,
                $c61_show_dates,
                $meta['date_format'] ?? 'full',
                $meta['name_format'] ?? 'full'
            );
            ?>
		<div class="apft-compact-wrapper">
			<?php 
            if ( $c61_tree ) {
                ?>
			<ul class="apft-cmp-list apft-cmp-root">
				<?php 
                echo wp_kses_post( $this->render_compact_node( $c61_tree, $c61_people, 0 ) );
                ?>
			</ul>
			<?php 
            } else {
                ?>
			<p><?php 
                esc_html_e( 'No tree data found.', 'ap-family-trees' );
                ?></p>
			<?php 
            }
            ?>
		</div>
		<?php 
            if ( get_option( 'apft_show_credit', false ) ) {
                echo '<div class="apft-credit"><a href="https://ancestorpress.com/" target="_blank" rel="noopener noreferrer">Powered by AP Family Trees</a></div>';
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
            return ob_get_clean();
        }
        ?>
		<?php 
        $apft_app = $this->build_appearance_settings( $meta );
        ?>
					<div class="apft-chart-wrapper" style="padding-left:<?php 
        echo esc_attr( $apft_padding_px );
        ?>vw;padding-right:<?php 
        echo esc_attr( $apft_padding_px );
        ?>vw;background:<?php 
        echo esc_attr( $apft_app['chartBg'] );
        ?>;">
			<div class="apft-chart-viewport" id="apft-border-<?php 
        echo esc_attr( $rand );
        ?>">
				<div class="apft-chart-drag" id="apft-drag-<?php 
        echo esc_attr( $rand );
        ?>">
					<div class="tree-default chart-type-<?php 
        echo esc_attr( $chart_type );
        ?>-container<?php 
        echo ( 'left' === $align ? ' tree-default-left' : '' );
        ?>"
					     id="tree-container-default-<?php 
        echo esc_attr( $rand );
        ?>">

						<?php 
        if ( in_array( $chart_type, array(1, 11, 41), true ) ) {
            ?>
						<?php 
            // Build JSON data for the SVG chart renderer.
            $apft_max_gen = ( isset( $meta['max_generations'] ) ? (int) $meta['max_generations'] : 0 );
            $apft_show_dates = isset( $meta['privacy']['show_living_dates'] ) && 'on' === (string) $meta['privacy']['show_living_dates'];
            $apft_hide_priv = isset( $meta['privacy']['preview_visitor'] ) && 'on' === (string) $meta['privacy']['preview_visitor'];
            $apft_enforce_pv = $apft_hide_priv || !current_user_can( 'manage_options' );
            $apft_excluded_ids = ( isset( $meta['excluded_ids'] ) && is_array( $meta['excluded_ids'] ) ? array_map( 'intval', $meta['excluded_ids'] ) : array() );
            $apft_chart_id = ( isset( $meta['chart_id'] ) ? (int) $meta['chart_id'] : 0 );
            $apft_json_tree = $this->tree_to_json_node(
                $tree,
                $apft_max_gen,
                0,
                $apft_hide_priv,
                $apft_excluded_ids
            );
            $apft_ids = array();
            $this->collect_ids_from_node( $apft_json_tree, $apft_ids );
            $apft_people_map = $this->build_people_map(
                $apft_ids,
                $apft_show_dates,
                $meta['date_format'] ?? 'full',
                $meta['name_format'] ?? 'full'
            );
            // Final privacy sweep: remove any private person that reached this point.
            if ( $apft_enforce_pv ) {
                foreach ( array_keys( $apft_people_map ) as $apft_pid ) {
                    $apft_pdb = \AncestorPress\Core\People_Table::get( (int) $apft_pid );
                    if ( $apft_pdb && !empty( $apft_pdb->private ) ) {
                        unset($apft_people_map[$apft_pid]);
                    }
                }
            }
            // Admin debug: shows in page source, never in browser.
            if ( current_user_can( 'manage_options' ) ) {
                $apft_dbg_privs = array();
                foreach ( array_keys( $apft_ids ) as $apft_dpid ) {
                    $apft_dp = \AncestorPress\Core\People_Table::get( (int) $apft_dpid );
                    if ( $apft_dp && !empty( $apft_dp->private ) ) {
                        $apft_dbg_privs[] = $apft_dpid . ':' . trim( ($apft_dp->firstname ?? '') . ' ' . ($apft_dp->lastname ?? '') );
                    }
                }
                echo '<!-- ANCP-PRIVACY: enforce=' . (( $apft_enforce_pv ? 'YES' : 'NO' )) . ' people_in_tree=' . count( $apft_ids ) . ' private_in_tree=' . esc_html( implode( ',', $apft_dbg_privs ) ) . ' -->';
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML comment, admin-only, esc_html applied.
            }
            $apft_chart_json = wp_json_encode( array(
                'tree'     => $apft_json_tree,
                'people'   => $apft_people_map,
                'settings' => array(
                    'showThumb'         => isset( $meta['thumb']['show'] ) && 'on' === (string) $meta['thumb']['show'],
                    'showSpouse'        => 'show-spouse' === $show_spouse,
                    'excludedIds'       => $apft_excluded_ids,
                    'chartId'           => $apft_chart_id,
                    'isAdmin'           => current_user_can( 'manage_options' ),
                    'showGender'        => isset( $meta['privacy']['show_gender'] ) && 'on' === (string) $meta['privacy']['show_gender'],
                    'enableToolbar'     => isset( $meta['box']['enable_toolbar'] ) && 'on' === (string) $meta['box']['enable_toolbar'],
                    'showProfileLink'   => isset( $meta['box']['enable_toolbar'] ) && 'on' === (string) $meta['box']['enable_toolbar'] && isset( $meta['box']['single_page_link'] ) && 'on' === (string) $meta['box']['single_page_link'],
                    'showTreeNavLink'   => isset( $meta['box']['enable_toolbar'] ) && 'on' === (string) $meta['box']['enable_toolbar'] && isset( $meta['box']['tree_nav_link'] ) && 'on' === (string) $meta['box']['tree_nav_link'],
                    'pageUrl'           => ( get_permalink() ?: home_url( '/' ) ),
                    'showControls'      => !empty( $meta['show_controls'] ),
                    'showGenControl'    => !empty( $meta['show_gen_control'] ),
                    'showExportControl' => !empty( $meta['show_export_control'] ),
                    'isPro'             => apft_is_pro(),
                    'isProPlus'         => apft_is_pro_plus(),
                    'currentGen'        => (int) ($meta['current_gen'] ?? 0),
                    'rootOverride'      => (int) ($meta['root_override'] ?? 0),
                    'appearance'        => $this->build_appearance_settings( $meta ),
                ),
            ), JSON_HEX_TAG | JSON_HEX_AMP );
            $apft_svg_id = 'apft-svg-' . $rand;
            if ( false !== $apft_chart_json ) {
                // Emit the chart data as a direct inline script in the shortcode
                // output so it is always present in the page, regardless of theme/
                // builder script-print timing. wp_add_inline_script() is silently
                // dropped if the target handle is already printed when the shortcode
                // runs (some block builders / late-rendering themes), which left the
                // chart stuck on "Building chart..." with no data. (1.6.2)
                wp_print_inline_script_tag( 'window.apftChartQueue=window.apftChartQueue||[];window.apftChartQueue.push({"id":' . wp_json_encode( $apft_svg_id ) . ',"type":' . wp_json_encode( ( 41 === $chart_type ? 'horizontal' : 'descendant' ) ) . ',"data":' . $apft_chart_json . '});' );
            }
            ?>
						<div class="apft-svg-chart" id="<?php 
            echo esc_attr( $apft_svg_id );
            ?>">
							<p class="apft-svg-loading"><?php 
            esc_html_e( 'Building chart...', 'ap-family-trees' );
            ?></p>
						</div>
						<?php 
        }
        ?>

						<?php 
        if ( 12 === $chart_type || 42 === $chart_type || 21 === $chart_type ) {
            ?>
						<?php 
            $apft_ped_max_gen = ( isset( $meta['max_generations'] ) ? (int) $meta['max_generations'] : 0 );
            $apft_ped_show_dt = isset( $meta['privacy']['show_living_dates'] ) && 'on' === (string) $meta['privacy']['show_living_dates'];
            $apft_ped_hide = isset( $meta['privacy']['preview_visitor'] ) && 'on' === (string) $meta['privacy']['preview_visitor'];
            $apft_ped_excl = ( isset( $meta['excluded_ids'] ) && is_array( $meta['excluded_ids'] ) ? array_map( 'intval', $meta['excluded_ids'] ) : array() );
            $apft_ped_chart_id = ( isset( $meta['chart_id'] ) ? (int) $meta['chart_id'] : 0 );
            $apft_ped_tree = $this->pedigree_to_json_node(
                $tree_alt,
                $apft_ped_max_gen,
                0,
                $apft_ped_hide,
                $apft_ped_excl
            );
            $apft_ped_ids = array();
            $this->collect_ids_from_pedigree_node( $apft_ped_tree, $apft_ped_ids );
            $apft_ped_people = $this->build_people_map(
                $apft_ped_ids,
                $apft_ped_show_dt,
                $meta['date_format'] ?? 'full',
                $meta['name_format'] ?? 'full'
            );
            $apft_ped_json = wp_json_encode( array(
                'tree'     => $apft_ped_tree,
                'people'   => $apft_ped_people,
                'settings' => array(
                    'showThumb'         => isset( $meta['thumb']['show'] ) && 'on' === (string) $meta['thumb']['show'],
                    'excludedIds'       => $apft_ped_excl,
                    'chartId'           => $apft_ped_chart_id,
                    'isAdmin'           => current_user_can( 'manage_options' ),
                    'showGender'        => isset( $meta['privacy']['show_gender'] ) && 'on' === (string) $meta['privacy']['show_gender'],
                    'enableToolbar'     => isset( $meta['box']['enable_toolbar'] ) && 'on' === (string) $meta['box']['enable_toolbar'],
                    'showProfileLink'   => isset( $meta['box']['enable_toolbar'] ) && 'on' === (string) $meta['box']['enable_toolbar'] && isset( $meta['box']['single_page_link'] ) && 'on' === (string) $meta['box']['single_page_link'],
                    'showTreeNavLink'   => isset( $meta['box']['enable_toolbar'] ) && 'on' === (string) $meta['box']['enable_toolbar'] && isset( $meta['box']['tree_nav_link'] ) && 'on' === (string) $meta['box']['tree_nav_link'],
                    'pageUrl'           => ( get_permalink() ?: home_url( '/' ) ),
                    'showControls'      => !empty( $meta['show_controls'] ),
                    'showGenControl'    => !empty( $meta['show_gen_control'] ),
                    'showExportControl' => !empty( $meta['show_export_control'] ),
                    'isPro'             => apft_is_pro(),
                    'isProPlus'         => apft_is_pro_plus(),
                    'currentGen'        => (int) ($meta['current_gen'] ?? 0),
                    'rootOverride'      => (int) ($meta['root_override'] ?? 0),
                    'appearance'        => $this->build_appearance_settings( $meta ),
                ),
            ), JSON_HEX_TAG | JSON_HEX_AMP );
            $apft_ped_id = 'apft-ped-' . $rand;
            if ( null === $apft_ped_tree ) {
                // Person has no ancestor data - show a clear message instead of spinning.
                ?>
						<div class="apft-chart-empty">
							<p><?php 
                esc_html_e( 'No ancestor data found for this person. Add parents in the family members section to see the chart.', 'ap-family-trees' );
                ?></p>
						</div>
							<?php 
            } elseif ( false !== $apft_ped_json ) {
                // Direct inline script (see note above) - always present in the page. (1.6.2)
                wp_print_inline_script_tag( 'window.apftChartQueue=window.apftChartQueue||[];window.apftChartQueue.push({"id":' . wp_json_encode( $apft_ped_id ) . ',"type":' . wp_json_encode( ( 42 === $chart_type ? 'ancestor-horizontal' : (( 21 === $chart_type ? 'ancestor-vertical' : 'pedigree' )) ) ) . ',"data":' . $apft_ped_json . '});' );
                ?>
						<div class="apft-svg-chart" id="<?php 
                echo esc_attr( $apft_ped_id );
                ?>">
							<p class="apft-svg-loading"><?php 
                esc_html_e( 'Building chart...', 'ap-family-trees' );
                ?></p>
						</div>
							<?php 
            }
            ?>
						<?php 
        }
        ?>

						<?php 
        if ( 13 === $chart_type ) {
            $hg_max_gen = ( isset( $meta['max_generations'] ) ? (int) $meta['max_generations'] : 0 );
            $hg_show_dt = isset( $meta['privacy']['show_living_dates'] ) && 'on' === (string) $meta['privacy']['show_living_dates'];
            $hg_hide_priv = isset( $meta['privacy']['preview_visitor'] ) && 'on' === (string) $meta['privacy']['preview_visitor'];
            $hg_excl = ( isset( $meta['excluded_ids'] ) && is_array( $meta['excluded_ids'] ) ? array_map( 'intval', $meta['excluded_ids'] ) : array() );
            // Ancestor tree (binary: personId, father, mother).
            $hg_anc_tree = $this->pedigree_to_json_node(
                $tree_alt,
                $hg_max_gen,
                0,
                $hg_hide_priv,
                $hg_excl
            );
            // Descendant tree (children array).
            $hg_desc_tree = $this->tree_to_json_node(
                $tree,
                $hg_max_gen,
                0,
                $hg_hide_priv,
                $hg_excl
            );
            // Combined people map.
            $hg_ids = array();
            $this->collect_ids_from_pedigree_node( $hg_anc_tree, $hg_ids );
            $this->collect_ids_from_node( $hg_desc_tree, $hg_ids );
            $hg_people = $this->build_people_map(
                $hg_ids,
                $hg_show_dt,
                $meta['date_format'] ?? 'full',
                $meta['name_format'] ?? 'full'
            );
            $hg_json = wp_json_encode( array(
                'ancestorTree'   => $hg_anc_tree,
                'descendantTree' => $hg_desc_tree,
                'people'         => $hg_people,
                'settings'       => array(
                    'showThumb'         => isset( $meta['thumb']['show'] ) && 'on' === (string) $meta['thumb']['show'],
                    'showSpouse'        => isset( $meta['privacy']['show_spouse'] ) && 'on' === (string) $meta['privacy']['show_spouse'],
                    'showGender'        => isset( $meta['privacy']['show_gender'] ) && 'on' === (string) $meta['privacy']['show_gender'],
                    'showControls'      => !empty( $meta['show_controls'] ),
                    'showGenControl'    => !empty( $meta['show_gen_control'] ),
                    'showExportControl' => !empty( $meta['show_export_control'] ),
                    'isPro'             => apft_is_pro(),
                    'isProPlus'         => apft_is_pro_plus(),
                    'currentGen'        => (int) ($meta['current_gen'] ?? 0),
                    'rootOverride'      => (int) ($meta['root_override'] ?? 0),
                    'pageUrl'           => ( get_permalink() ?: home_url( '/' ) ),
                    'appearance'        => $this->build_appearance_settings( $meta ),
                ),
            ), JSON_HEX_TAG | JSON_HEX_AMP );
            $hg_id = 'apft-hg-' . $rand;
            if ( false !== $hg_json ) {
                // Direct inline script (see note above) - always present in the page. (1.6.2)
                wp_print_inline_script_tag( 'window.apftChartQueue=window.apftChartQueue||[];window.apftChartQueue.push({"id":' . wp_json_encode( $hg_id ) . ',"type":"hourglass","data":' . $hg_json . '});' );
            }
            ?>
						<div class="apft-svg-chart" id="<?php 
            echo esc_attr( $hg_id );
            ?>">
							<p class="apft-svg-loading"><?php 
            esc_html_e( 'Building chart...', 'ap-family-trees' );
            ?></p>
						</div>
						<?php 
        }
        ?>

					</div>
				</div>
			</div>
		</div>
		<?php 
        if ( get_option( 'apft_show_credit', false ) ) {
            ?>
		<div class="apft-credit"><a href="https://ancestorpress.com/" target="_blank" rel="noopener noreferrer">Powered by AP Family Trees</a></div>
		<?php 
        }
        ?>
		<?php 
        return ob_get_clean();
    }

    /**
     * Render descendant chart nodes recursively (type 11).
     *
     * @param  array $tree Recursive node structure.
     * @param  array $meta Display settings.
     * @return void
     */
    public function family_default11( $tree, $meta, $depth = 0 ) {
        if ( empty( $tree ) || !isset( $tree['ind'] ) ) {
            return;
        }
        $apft_max_gen = ( isset( $meta['max_generations'] ) ? (int) $meta['max_generations'] : 0 );
        if ( $apft_max_gen > 0 && $depth >= $apft_max_gen ) {
            return;
        }
        $person = $this->get_cached_person( (int) $tree['ind'] );
        $sex = ( $person ? strtolower( $person->sex ?? '' ) : '' );
        $show_thumb = isset( $meta['thumb']['show'] ) && 'on' === (string) $meta['thumb']['show'];
        $enable_tb = isset( $meta['box']['enable_toolbar'] ) && 'on' === (string) $meta['box']['enable_toolbar'];
        $show_spouse = isset( $meta['privacy']['show_spouse'] ) && 'on' === (string) $meta['privacy']['show_spouse'];
        $only_one = isset( $meta['privacy']['show_only_one_spouse'] ) && 'on' === (string) $meta['privacy']['show_only_one_spouse'];
        if ( empty( $tree['fam'] ) ) {
            // Leaf node - no family record.
            $this->apft_person_box11(
                $tree['ind'],
                $sex,
                $show_thumb,
                $enable_tb,
                $meta
            );
            return;
        }
        $fam_list = $tree['fam'];
        if ( $show_spouse && $only_one ) {
            $fam_list = array(current( $fam_list ));
        }
        foreach ( $fam_list as $key => $fam ) {
            $has_ch = !empty( $fam['chil'] );
            if ( $show_spouse ) {
                // New structure: .apft-couple wraps husband + wife side by side.
                // Children are a SIBLING ul below, not nested inside .spouse.
                $couple_class = 'apft-couple' . (( $has_ch ? ' haschill' : '' ));
                ?>
				<div class="<?php 
                echo esc_attr( $couple_class );
                ?>">
					<?php 
                $this->apft_person_box11(
                    $tree['ind'],
                    $sex,
                    $show_thumb,
                    $enable_tb,
                    $meta
                );
                ?>
					<?php 
                if ( isset( $fam['spouse'] ) ) {
                    $apft_sp = $this->get_cached_person( (int) $fam['spouse'] );
                    $apft_ssx = ( $apft_sp ? strtolower( $apft_sp->sex ?? '' ) : '' );
                    ?>
					<?php 
                    $this->apft_person_box11(
                        $fam['spouse'],
                        $apft_ssx,
                        $show_thumb,
                        $enable_tb,
                        $meta
                    );
                    ?>
					<?php 
                }
                ?>
				</div>
				<?php 
            } else {
                $this->apft_person_box11(
                    $tree['ind'],
                    $sex,
                    $show_thumb,
                    $enable_tb,
                    $meta
                );
            }
            if ( $has_ch ) {
                ?>
				<ul class="childs">
					<?php 
                foreach ( $fam['chil'] as $child ) {
                    ?>
					<li><?php 
                    $this->family_default11( $child, $meta, $depth + 1 );
                    ?></li>
					<?php 
                }
                ?>
				</ul>
				<?php 
            }
        }
    }

    /**
     * Output a single person box for the default tree chart.
     *
     * @param  int    $ind_id     Person DB ID.
     * @param  string $sex        Lowercase sex string for CSS class.
     * @param  bool   $show_thumb Whether to render thumbnails.
     * @param  bool   $enable_tb  Whether to render toolbar links.
     * @param  array  $meta       Chart meta settings.
     * @return void
     */
    private function apft_person_box11(
        $ind_id,
        $sex,
        $show_thumb,
        $enable_tb,
        $meta
    ) {
        ?>
		<div class="person <?php 
        echo esc_attr( $sex );
        ?>">
			<div data-id="<?php 
        echo esc_attr( $ind_id );
        ?>">
				<div class="person-info"><table><tr>
					<?php 
        if ( $show_thumb || $enable_tb ) {
            ?>
					<td><div class="thumb">
						<?php 
            if ( $show_thumb ) {
                ?><img width="50" src="<?php 
                echo esc_attr( $this->get_the_post_thumbnail_url_tree( $ind_id ) );
                ?>"><?php 
            }
            ?>
						<?php 
            if ( $enable_tb ) {
                $this->toolbarlink( $ind_id, $meta );
            }
            ?>
					</div></td>
					<?php 
        }
        ?>
					<td><?php 
        $this->ind_box( $ind_id, $meta );
        ?></td>
				</tr></table></div>
			</div>
		</div>
		<?php 
    }

    /**
     * Render ancestor chart nodes recursively (type 12).
     *
     * @param  array $tree Recursive node structure.
     * @param  array $meta Display settings.
     * @return void
     */
    public function family_default12( $tree, $meta ) {
        if ( empty( $tree ) || !isset( $tree['ind'] ) ) {
            return;
        }
        $person = $this->get_cached_person( (int) $tree['ind'] );
        $sex = ( $person ? strtolower( $person->sex ?? '' ) : '' );
        $show_thumb = isset( $meta['thumb']['show'] ) && 'on' === (string) $meta['thumb']['show'];
        $enable_tb = isset( $meta['box']['enable_toolbar'] ) && 'on' === (string) $meta['box']['enable_toolbar'];
        ?>
		<div class="person <?php 
        echo esc_attr( $sex );
        ?>">
			<div data-id="<?php 
        echo esc_attr( $tree['ind'] );
        ?>">
				<div class="person-info"><table><tr>
					<?php 
        if ( $show_thumb || $enable_tb ) {
            ?>
					<td><div class="thumb">
						<?php 
            if ( $show_thumb ) {
                ?><img width="50" src="<?php 
                echo esc_attr( $this->get_the_post_thumbnail_url_tree( $tree['ind'] ) );
                ?>"><?php 
            }
            ?>
						<?php 
            if ( $enable_tb ) {
                $this->toolbarlink( $tree['ind'], $meta );
            }
            ?>
					</div></td>
					<?php 
        }
        ?>
					<td><?php 
        $this->ind_box( $tree['ind'], $meta );
        ?></td>
				</tr></table></div>
			</div>
		</div>
		<?php 
        if ( empty( $tree['fam'] ) ) {
            return;
        }
        foreach ( $tree['fam'] as $fam ) {
            ?>
			<ul class="childs chart-type-12up">
				<?php 
            if ( !empty( $fam['father'] ) ) {
                ?><li class="male"><?php 
                $this->family_default12( $fam['father'], $meta );
                ?></li><?php 
            }
            ?>
				<?php 
            if ( !empty( $fam['mother'] ) ) {
                ?><li class="female"><?php 
                $this->family_default12( $fam['mother'], $meta );
                ?></li><?php 
            }
            ?>
			</ul>
			<?php 
        }
    }

    /**
     * [apft-family-members family=gedcom]
     *
     * @param  array  $atts    Shortcode attributes.
     * @param  string $content Unused.
     * @return string
     */
    public function apft_family_members_shortcode( $atts, $content = null ) {
        $atts = shortcode_atts( array(
            'family' => '',
            'tree'   => '',
        ), $atts, 'apft-family-members' );
        $gedcom = sanitize_text_field( ( $atts['family'] ?: $atts['tree'] ) );
        return ( $gedcom ? $this->apft_family_list( $gedcom ) : '' );
    }

    /**
     *
     * @param  string $gedcom Tree identifier.
     * @return string
     */
    public function apft_family_list( $gedcom ) {
        $is_admin = current_user_can( 'manage_options' );
        $people = \AncestorPress\Core\People_Table::get_by_tree( $gedcom, array(
            'include_living'  => $is_admin,
            'include_private' => $is_admin,
            'orderby'         => 'lastname',
        ) );
        if ( empty( $people ) ) {
            return '<p>' . esc_html__( 'No members found.', 'ap-family-trees' ) . '</p>';
        }
        // Sort by surname then given name. get_by_tree() orders by lastname only,
        // so in a single-surname family tree everyone tied on surname fell back to
        // import order and the list looked unsorted - the given-name tiebreak fixes that.
        usort( $people, static function ( $a, $b ) {
            $cmp = strcasecmp( (string) ($a->lastname ?? ''), (string) ($b->lastname ?? '') );
            return ( 0 !== $cmp ? $cmp : strcasecmp( (string) ($a->firstname ?? ''), (string) ($b->firstname ?? '') ) );
        } );
        $grouped = array();
        foreach ( $people as $p ) {
            $letter = strtoupper( substr( $p->lastname ?? '?', 0, 1 ) );
            $grouped[$letter][] = $p;
        }
        ksort( $grouped );
        ob_start();
        foreach ( $grouped as $letter => $members ) {
            echo '<h3 class="apft-surname-letter">' . esc_html( $letter ) . '</h3><ul class="apft-member-list">';
            foreach ( $members as $p ) {
                echo '<li><a href="' . esc_url( $this->person_permalink( (int) $p->id ) ) . '">' . esc_html( $this->build_full_name( $p ) ) . '</a></li>';
            }
            echo '</ul>';
        }
        return ob_get_clean();
    }

    /**
     * [apft-members family=gedcom]
     *
     * @param  array  $atts    Shortcode attributes.
     * @param  string $content Unused.
     * @return string
     */
    public function apft_members_shortcode( $atts, $content = null ) {
        $atts = shortcode_atts( array(
            'family' => '',
            'tree'   => '',
        ), $atts, 'apft-members' );
        $gedcom = sanitize_text_field( ( $atts['family'] ?: $atts['tree'] ) );
        return $this->apft_family_lists( $gedcom );
    }

    /**
     * Simple member list.
     *
     * @param  string $gedcom Tree identifier.
     * @return string
     */
    public function apft_family_lists( $gedcom = '' ) {
        if ( !$gedcom ) {
            return '';
        }
        $is_admin = current_user_can( 'manage_options' );
        $people = \AncestorPress\Core\People_Table::get_by_tree( $gedcom, array(
            'include_living'  => $is_admin,
            'include_private' => $is_admin,
        ) );
        if ( empty( $people ) ) {
            return '';
        }
        ob_start();
        echo '<ul class="apft-member-list">';
        foreach ( $people as $p ) {
            echo '<li><a href="' . esc_url( $this->person_permalink( (int) $p->id ) ) . '">' . esc_html( $this->build_full_name( $p ) ) . '</a></li>';
        }
        echo '</ul>';
        return ob_get_clean();
    }

    /**
     * [APFTChart id=1]
     *
     * @param  array  $atts    Shortcode attributes.
     * @param  string $content Unused.
     * @return string
     */
    public function chart_shortcode( $atts, $content = null ) {
        $atts = shortcode_atts( array(
            'id' => 0,
        ), $atts, 'APFTChart' );
        $id = absint( $atts['id'] );
        $chart = ( $id ? APFT_Charts_Table::get( $id ) : null );
        if ( !$chart ) {
            return '';
        }
        $settings = json_decode( $chart->settings, true );
        if ( !is_array( $settings ) ) {
            $settings = array();
        }
        $gedcom = $chart->gedcom;
        $root = ( isset( $settings['root_id'] ) ? (int) $settings['root_id'] : null );
        $this->load_people_cache( $gedcom );
        if ( !$root ) {
            $root = $this->get_root_by_family( $gedcom );
        }
        // Allow tree navigation to override root via ?apft_root=ID.
        // Validate the id belongs to this chart's tree before accepting it.
        $root_override = $this->validate_root_in_tree( absint( get_query_var( 'apft_root', 0 ) ), $gedcom );
        if ( $root_override ) {
            $root = $root_override;
        }
        // Allow front-end generations control to override depth via ?apft_gen=N.
        $gen_override = absint( get_query_var( 'apft_gen', 0 ) );
        if ( $gen_override ) {
            $settings['max_generations'] = $gen_override;
        }
        $meta = $this->merge_chart( $this->default_tree_meta(), $settings, empty( $settings ) );
        $meta['chart_id'] = $id;
        $meta['show_controls'] = false;
        $meta['show_gen_control'] = false;
        $meta['show_export_control'] = false;
        $meta['current_gen'] = ( $gen_override ?: (int) ($meta['max_generations'] ?? 0) );
        $meta['root_override'] = $root_override;
        return $this->apft_family_default(
            $root,
            $gedcom,
            'center',
            $meta
        );
    }

    /**
     * Handle the ?apft_chart_preview=ID request to render a standalone chart preview.
     * Admin-only. Outputs a minimal HTML page and exits.
     *
     * @return void
     */
    public function chart_preview_handler() {
        $chart_id = absint( get_query_var( 'apft_chart_preview', 0 ) );
        if ( !$chart_id ) {
            return;
        }
        // Require the manage_options capability; the nonce is an additional CSRF
        // check, never a substitute for it (a leaked preview URL must not grant
        // chart access to a lower-privileged or logged-out visitor).
        if ( !current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to preview charts.', 'ap-family-trees' ), '', array(
                'response' => 403,
            ) );
        }
        $apft_nonce = ( isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '' );
        if ( !wp_verify_nonce( $apft_nonce, 'apft_preview_' . $chart_id ) ) {
            wp_die( esc_html__( 'Security check failed. Please reload the charts page and try again.', 'ap-family-trees' ), '', array(
                'response' => 403,
            ) );
        }
        global $wp_query;
        $wp_query->is_404 = false;
        status_header( 200 );
        header( 'Content-Type: text/html; charset=UTF-8' );
        echo '<!DOCTYPE html><html ';
        language_attributes();
        echo '><head>';
        echo '<meta charset="UTF-8">';
        echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>Chart Preview #' . absint( $chart_id ) . '</title>';
        wp_head();
        echo '</head><body class="apft-chart-preview-page">';
        echo '<div class="apft-pb">';
        echo '<strong>Chart Preview</strong>';
        echo '<span>ID: ' . absint( $chart_id ) . '</span>';
        echo '<a href="' . esc_url( admin_url( 'admin.php?page=apft-charts&id=' . absint( $chart_id ) ) ) . '">&larr; Back to chart settings</a>';
        echo '</div>';
        // Chart shortcode output.
        echo do_shortcode( '[APFTChart id="' . absint( $chart_id ) . '"]' );
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        wp_footer();
        echo '</body></html>';
        exit;
    }

}
