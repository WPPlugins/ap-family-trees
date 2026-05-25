<?php

/**
 * AP Family Trees - Member Search Widget
 *
 * Standard WordPress widget, Gutenberg block and [apft-search] shortcode
 * that lets visitors search family members by name and click through to
 * their public profile pages.
 *
 * Pro+ feature.
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes
 * @since      2.0.0
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
// ── Widget ────────────────────────────────────────────────────────────────────
class APFT_Search_Widget extends WP_Widget {
    public function __construct() {
        parent::__construct( 'apft_member_search', __( 'AP Family Trees: Member Search', 'ap-family-trees' ), array(
            'description' => __( 'Search family members by name with links to their profile pages. Pro+ feature.', 'ap-family-trees' ),
            'classname'   => 'apft-search-widget-wrap',
        ) );
    }

    /**
     * Front-end output.
     */
    public function widget( $args, $instance ) {
        echo wp_kses_post( $args['before_widget'] );
        $title = ( !empty( $instance['title'] ) ? $instance['title'] : '' );
        if ( $title ) {
            echo wp_kses_post( $args['before_title'] ) . esc_html( $title ) . wp_kses_post( $args['after_title'] );
        }
        $tree = sanitize_text_field( $instance['tree'] ?? '' );
        echo apft_render_member_search( $tree );
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- function returns escaped HTML.
        echo wp_kses_post( $args['after_widget'] );
    }

    /**
     * Admin settings form.
     */
    public function form( $instance ) {
        $title = sanitize_text_field( $instance['title'] ?? __( 'Search Members', 'ap-family-trees' ) );
        $tree = sanitize_text_field( $instance['tree'] ?? '' );
        $trees = ANFT_Trees_Table::get_all();
        ?>
		<p>
			<label for="<?php 
        echo esc_attr( $this->get_field_id( 'title' ) );
        ?>">
				<?php 
        esc_html_e( 'Title:', 'ap-family-trees' );
        ?>
			</label>
			<input class="widefat" type="text"
				id="<?php 
        echo esc_attr( $this->get_field_id( 'title' ) );
        ?>"
				name="<?php 
        echo esc_attr( $this->get_field_name( 'title' ) );
        ?>"
				value="<?php 
        echo esc_attr( $title );
        ?>">
		</p>
		<p>
			<label for="<?php 
        echo esc_attr( $this->get_field_id( 'tree' ) );
        ?>">
				<?php 
        esc_html_e( 'Family Tree:', 'ap-family-trees' );
        ?>
			</label>
			<select class="widefat"
				id="<?php 
        echo esc_attr( $this->get_field_id( 'tree' ) );
        ?>"
				name="<?php 
        echo esc_attr( $this->get_field_name( 'tree' ) );
        ?>">
				<option value=""><?php 
        esc_html_e( '— Select tree —', 'ap-family-trees' );
        ?></option>
				<?php 
        foreach ( $trees as $t ) {
            ?>
				<option value="<?php 
            echo esc_attr( $t->gedcom );
            ?>"
					<?php 
            selected( $tree, $t->gedcom );
            ?>>
					<?php 
            echo esc_html( $t->name );
            ?>
				</option>
				<?php 
        }
        ?>
			</select>
		</p>
		<?php 
    }

    /**
     * Sanitise and save widget settings.
     */
    public function update( $new_instance, $old_instance ) {
        return array(
            'title' => sanitize_text_field( $new_instance['title'] ?? '' ),
            'tree'  => sanitize_text_field( $new_instance['tree'] ?? '' ),
        );
    }

}

// ── Shared render function ────────────────────────────────────────────────────
/**
 * Render the member search form and results.
 *
 * Used by the widget, block render callback, and shortcode.
 *
 * @param  string $tree_slug  Tree gedcom identifier.
 * @return string             HTML output.
 */
function apft_render_member_search(  $tree_slug  ) {
    if ( !$tree_slug ) {
        if ( current_user_can( 'manage_options' ) ) {
            return '<p class="apft-search-notice">' . esc_html__( 'AP Family Trees: Select a family tree in the widget/block settings.', 'ap-family-trees' ) . '</p>';
        }
        return '';
    }
    $search_tree = sanitize_text_field( wp_unslash( $_GET['apft_tree'] ?? '' ) );
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $search_query = sanitize_text_field( wp_unslash( $_GET['apft_s'] ?? '' ) );
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    ob_start();
    ?>
	<div class="apft-search-widget">
		<form class="apft-search-form" method="get" action="">
			<input type="hidden" name="apft_tree" value="<?php 
    echo esc_attr( $tree_slug );
    ?>">
			<div class="apft-search-input-row">
				<input type="search"
					name="apft_s"
					class="apft-search-input"
					value="<?php 
    echo esc_attr( ( $search_tree === $tree_slug ? $search_query : '' ) );
    ?>"
					placeholder="<?php 
    esc_attr_e( 'Search members…', 'ap-family-trees' );
    ?>"
					aria-label="<?php 
    esc_attr_e( 'Search family members', 'ap-family-trees' );
    ?>">
				<button type="submit" class="apft-search-btn" aria-label="<?php 
    esc_attr_e( 'Search', 'ap-family-trees' );
    ?>">
					<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
						fill="none" stroke="currentColor" stroke-width="2.5"
						stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
					</svg>
				</button>
			</div>
		</form>

		<?php 
    if ( $search_tree === $tree_slug && '' !== $search_query ) {
        ?>
		<div class="apft-search-results" role="region" aria-label="<?php 
        esc_attr_e( 'Search results', 'ap-family-trees' );
        ?>">
			<?php 
        $results = apft_search_members( $tree_slug, $search_query );
        if ( empty( $results ) ) {
            ?>
			<p class="apft-search-no-results">
				<?php 
            printf( 
                /* translators: %s: search query */
                esc_html__( 'No members found for &ldquo;%s&rdquo;.', 'ap-family-trees' ),
                esc_html( $search_query )
             );
            ?>
			</p>
			<?php 
        } else {
            ?>
			<ul class="apft-search-result-list">
				<?php 
            $profile_page_id = (int) get_option( 'apft_profile_page_id', 0 );
            $profile_base = ( $profile_page_id && get_post_status( $profile_page_id ) === 'publish' ? get_permalink( $profile_page_id ) : home_url( '/' ) );
            foreach ( $results as $r ) {
                $full_name = trim( ($r->firstname ?? '') . ' ' . ($r->lastname ?? '') );
                $profile_url = add_query_arg( array(
                    'apft_person' => rawurlencode( $r->personID ),
                    'apft_tree'   => rawurlencode( $tree_slug ),
                ), $profile_base );
                $birth_year = ( $r->birthdate ? substr( $r->birthdate, -4 ) : '' );
                $death_year = ( $r->deathdate ? substr( $r->deathdate, -4 ) : '' );
                $years = '';
                if ( $birth_year || $death_year ) {
                    $years = $birth_year . (( $death_year ? ' - ' . $death_year : '' ));
                }
                ?>
				<li class="apft-search-result-item">
					<a href="<?php 
                echo esc_url( $profile_url );
                ?>" class="apft-search-result-link">
						<span class="apft-search-result-name"><?php 
                echo esc_html( ( $full_name ?: __( '(Unknown)', 'ap-family-trees' ) ) );
                ?></span>
						<?php 
                if ( $years ) {
                    ?>
						<span class="apft-search-result-years"><?php 
                    echo esc_html( $years );
                    ?></span>
						<?php 
                }
                ?>
					</a>
				</li>
				<?php 
            }
            ?>
			</ul>
			<p class="apft-search-result-count">
				<?php 
            printf( 
                /* translators: %d: number of results */
                esc_html( _n(
                    '%d result',
                    '%d results',
                    count( $results ),
                    'ap-family-trees'
                ) ),
                count( $results )
             );
            ?>
			</p>
			<?php 
        }
        ?>
		</div>
		<?php 
    }
    ?>
	</div>
	<?php 
    return ob_get_clean();
}

// ── Gutenberg block render callback ──────────────────────────────────────────
/**
 * Server-side render callback for the member-search block.
 *
 * @param  array $attributes Block attributes.
 * @return string
 */
function apft_render_search_block(  $attributes  ) {
    return apft_render_member_search( sanitize_text_field( $attributes['tree'] ?? '' ) );
}

/**
 * Server-side render callback for the AP Family Trees Chart block.
 *
 * @param  array $attributes Block attributes. chartId = saved chart ID.
 * @return string            Rendered chart HTML.
 */
function apft_render_chart_block(  $attributes  ) {
    $id = absint( $attributes['chartId'] ?? 0 );
    if ( !$id ) {
        return '';
    }
    // In the block editor the chart JS is not loaded - return a static preview
    // so the editor doesn't hang on "Building chart...".
    $is_editor = defined( 'REST_REQUEST' ) && REST_REQUEST && isset( $_GET['context'] ) && 'edit' === sanitize_key( wp_unslash( $_GET['context'] ) );
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( $is_editor ) {
        $chart = ANFT_Charts_Table::get( $id );
        $name = ( $chart ? esc_html( ( $chart->chart_title ?: __( 'Chart #', 'ap-family-trees' ) . $id ) ) : esc_html__( 'Chart', 'ap-family-trees' ) . ' #' . $id );
        $meta = ( $chart ? ( json_decode( $chart->settings, true ) ?: array() ) : array() );
        $style = ( isset( $meta['chart_type'] ) ? APFT_Chart_Types::get_label( $meta['chart_type'] ) : '' );
        return '<div style="display:flex;align-items:center;gap:10px;padding:14px 16px;background:#F4F2EC;border:1px dashed #C8C4BA;border-radius:4px;font-family:sans-serif;">' . '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#2F4A3F" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="4" r="2"/><circle cx="5" cy="18" r="2"/><circle cx="19" cy="18" r="2"/><line x1="12" y1="6" x2="12" y2="11"/><line x1="12" y1="11" x2="5" y2="16"/><line x1="12" y1="11" x2="19" y2="16"/></svg>' . '<div><strong style="display:block;font-size:13px;color:#1A1A18;">' . $name . '</strong>' . (( $style ? '<span style="font-size:11px;color:#6B6E6C;">' . esc_html( $style ) . ' · [APFTChart id=' . $id . ']</span>' : '' )) . '</div></div>';
    }
    return do_shortcode( '[APFTChart id="' . $id . '"]' );
}
