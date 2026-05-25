/* global wp, apftChartBlock */
/**
 * AP Family Trees - Chart Block
 * Lets editors embed a saved chart by picking from a dropdown.
 * Frontend output is rendered server-side (PHP → shortcode).
 */
( function () {
	'use strict';

	if ( ! window.wp || ! wp.blocks || ! wp.element || ! wp.blockEditor || ! wp.components || ! wp.i18n ) {
		return;
	}

	var registerBlockType = wp.blocks.registerBlockType;
	var el                = wp.element.createElement;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody         = wp.components.PanelBody;
	var SelectControl     = wp.components.SelectControl;
	var Placeholder       = wp.components.Placeholder;
	var __                = wp.i18n.__;

	var useBlockProps = wp.blockEditor.useBlockProps || function ( extra ) {
		return Object.assign( { className: '' }, extra || {} );
	};

	var charts = ( window.apftChartBlock && Array.isArray( window.apftChartBlock.charts ) )
		? window.apftChartBlock.charts
		: [];

	var chartOptions = [ { label: __( '— Select chart —', 'ap-family-trees' ), value: '' } ]
		.concat(
			charts.map( function ( c ) {
				return { label: c.label, value: String( c.id ) };
			} )
		);

	function getChartMeta( id ) {
		var found = charts.filter( function ( c ) { return String( c.id ) === String( id ); } );
		return found.length ? found[0] : null;
	}

	/* ── Hierarchy icon (matches the symbol mark) ─────────────────────── */
	function hierarchyIcon() {
		return el( 'svg', {
			xmlns: 'http://www.w3.org/2000/svg',
			width: 24, height: 24,
			viewBox: '0 0 24 24',
			fill: 'none',
			stroke: 'currentColor',
			strokeWidth: 1.8,
			strokeLinecap: 'round',
		},
			el( 'circle', { cx: 12, cy: 4,  r: 2 } ),
			el( 'circle', { cx: 5,  cy: 18, r: 2 } ),
			el( 'circle', { cx: 19, cy: 18, r: 2 } ),
			el( 'line',   { x1: 12, y1: 6,  x2: 12, y2: 11 } ),
			el( 'line',   { x1: 12, y1: 11, x2: 5,  y2: 16 } ),
			el( 'line',   { x1: 12, y1: 11, x2: 19, y2: 16 } )
		);
	}

	registerBlockType( 'ap-family-trees/chart', {

		title:       __( 'AP Family Trees: Chart', 'ap-family-trees' ),
		description: __( 'Embed a saved family tree chart. Configure the chart in AP Family Trees → Charts first.', 'ap-family-trees' ),
		category:    'widgets',
		icon:        hierarchyIcon(),
		keywords:    [ 'family', 'tree', 'chart', 'genealogy', 'ancestor', 'pedigree' ],

		attributes: {
			chartId: { type: 'string', default: '' },
		},

		edit: function ( props ) {
			var attributes    = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps    = useBlockProps( { className: 'apft-chart-block-editor' } );
			var meta          = attributes.chartId ? getChartMeta( attributes.chartId ) : null;

			return el(
				'div', null,
				el( InspectorControls, null,
					el( PanelBody,
						{ title: __( 'Chart Settings', 'ap-family-trees' ), initialOpen: true },
						charts.length
							? el( SelectControl, {
								label:    __( 'Select Chart', 'ap-family-trees' ),
								value:    attributes.chartId || '',
								options:  chartOptions,
								onChange: function ( val ) { setAttributes( { chartId: val } ); },
								help:     __( 'Create and configure charts in AP Family Trees → Charts.', 'ap-family-trees' ),
							} )
							: el( 'p', { style: { color: '#c00' } },
								__( 'No charts found. Create one in AP Family Trees → Charts first.', 'ap-family-trees' )
							)
					)
				),
				el( 'div', blockProps,
					meta
						? el( 'div', { className: 'apft-chart-block-preview' },
							el( 'span', { className: 'apft-chart-block-icon' }, hierarchyIcon() ),
							el( 'div', { className: 'apft-chart-block-info' },
								el( 'strong', null, meta.name || __( '(Untitled chart)', 'ap-family-trees' ) ),
								el( 'span',   { className: 'apft-chart-block-meta' },
									meta.style + ' · ' + meta.tree + ' · [APFTChart id=' + meta.id + ']'
								)
							)
						  )
						: el( Placeholder, {
							icon:        hierarchyIcon(),
							label:       __( 'AP Family Trees: Chart', 'ap-family-trees' ),
							instructions: charts.length
								? __( 'Select a saved chart from the block settings panel on the right.', 'ap-family-trees' )
								: __( 'No charts found. Go to AP Family Trees → Charts to create one.', 'ap-family-trees' ),
						  } )
				)
			);
		},

		save: function () {
			return null; // Server-side rendered.
		},
	} );
} )();
