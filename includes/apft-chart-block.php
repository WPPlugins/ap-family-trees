<?php
/**
 * AP Family Trees - Chart block render callback.
 *
 * Server-side renderer for the AP Family Trees Chart block (a free feature -
 * charts are available in every edition; premium chart STYLES are delivered
 * separately).
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes
 * @since      2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Server-side render callback for the AP Family Trees Chart block.
 *
 * @param  array $attributes Block attributes. chartId = saved chart ID.
 * @return string            Rendered chart HTML.
 */
function apft_render_chart_block( $attributes ) {
	$id = absint( $attributes['chartId'] ?? 0 );
	if ( ! $id ) {
		return '';
	}

	// In the block editor the chart JS is not loaded - return a static preview
	// so the editor doesn't hang on "Building chart...".
	$is_editor = defined( 'REST_REQUEST' ) && REST_REQUEST
		&& isset( $_GET['context'] ) && 'edit' === sanitize_key( wp_unslash( $_GET['context'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( $is_editor ) {
		$chart = APFT_Charts_Table::get( $id );
		$name  = $chart ? esc_html( $chart->chart_title ? $chart->chart_title : __( 'Chart #', 'ap-family-trees' ) . $id ) : esc_html__( 'Chart', 'ap-family-trees' ) . ' #' . $id;
		$meta  = array();
		if ( $chart ) {
			$decoded = json_decode( $chart->settings, true );
			$meta    = is_array( $decoded ) ? $decoded : array();
		}
		$style = isset( $meta['chart_type'] ) ? APFT_Chart_Types::get_label( $meta['chart_type'] ) : '';
		return '<div style="display:flex;align-items:center;gap:10px;padding:14px 16px;background:#F4F2EC;border:1px dashed #C8C4BA;border-radius:4px;font-family:sans-serif;">'
			. '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#2F4A3F" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="4" r="2"/><circle cx="5" cy="18" r="2"/><circle cx="19" cy="18" r="2"/><line x1="12" y1="6" x2="12" y2="11"/><line x1="12" y1="11" x2="5" y2="16"/><line x1="12" y1="11" x2="19" y2="16"/></svg>'
			. '<div><strong style="display:block;font-size:13px;color:#1A1A18;">' . $name . '</strong>'
			. ( $style ? '<span style="font-size:11px;color:#6B6E6C;">' . esc_html( $style ) . ' · [APFTChart id=' . $id . ']</span>' : '' )
			. '</div></div>';
	}

	return do_shortcode( '[APFTChart id="' . $id . '"]' );
}
