/* global wp, apftSearchBlock */
/**
 * AP Family Trees - Member Search Block
 * Registers the block in the Gutenberg editor.
 * Frontend output is rendered server-side (PHP).
 */
( function () {
	'use strict';

	// Guard: bail if block editor globals are unavailable.
	if ( ! window.wp || ! wp.blocks || ! wp.element || ! wp.blockEditor || ! wp.components || ! wp.i18n ) {
		return;
	}

	var registerBlockType = wp.blocks.registerBlockType;
	var el                = wp.element.createElement;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody         = wp.components.PanelBody;
	var SelectControl     = wp.components.SelectControl;
	var TextControl       = wp.components.TextControl;
	var __                = wp.i18n.__;

	// useBlockProps added in WP 5.6 - fall back gracefully if missing.
	var useBlockProps = wp.blockEditor.useBlockProps || function ( extra ) {
		return Object.assign( { className: '' }, extra || {} );
	};

	var trees = ( window.apftSearchBlock && Array.isArray( window.apftSearchBlock.trees ) )
		? window.apftSearchBlock.trees
		: [];

	var treeOptions = [ { label: __( '— Select tree —', 'ap-family-trees' ), value: '' } ]
		.concat(
			trees.map( function ( t ) {
				return { label: t.label || t.value, value: t.value };
			} )
		);

	function getTreeLabel( slug ) {
		var found = trees.filter( function ( t ) { return t.value === slug; } );
		return found.length ? found[0].label : slug;
	}

	registerBlockType( 'ap-family-trees/member-search', {

		title:       __( 'AP Family Trees: Member Search', 'ap-family-trees' ),
		description: __( 'Search family members by name with links to their profile pages.', 'ap-family-trees' ),
		category:    'widgets',
		icon:        'search',
		keywords:    [ 'family', 'tree', 'search', 'genealogy', 'ancestor' ],

		attributes: {
			tree:  { type: 'string', default: '' },
			title: { type: 'string', default: '' },
		},

		edit: function ( props ) {
			var attributes    = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps    = useBlockProps( { className: 'apft-search-block-editor' } );

			return el(
				'div', null,
				el( InspectorControls, null,
					el( PanelBody,
						{ title: __( 'Search Settings', 'ap-family-trees' ), initialOpen: true },
						el( TextControl, {
							label:    __( 'Widget Title', 'ap-family-trees' ),
							value:    attributes.title || '',
							onChange: function ( val ) { setAttributes( { title: val } ); },
						} ),
						el( SelectControl, {
							label:    __( 'Family Tree', 'ap-family-trees' ),
							value:    attributes.tree || '',
							options:  treeOptions,
							onChange: function ( val ) { setAttributes( { tree: val } ); },
						} )
					)
				),
				el( 'div', blockProps,
					el( 'div', { className: 'apft-search-block-preview' },
						el( 'svg', {
							xmlns: 'http://www.w3.org/2000/svg', width: 18, height: 18,
							viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor',
							strokeWidth: 2, strokeLinecap: 'round', strokeLinejoin: 'round',
						},
							el( 'circle', { cx: 11, cy: 11, r: 8 } ),
							el( 'line', { x1: 21, y1: 21, x2: 16.65, y2: 16.65 } )
						),
						el( 'span', { className: 'apft-search-block-label' },
							__( 'Member Search', 'ap-family-trees' )
						),
						el( 'span', { className: 'apft-search-block-tree' },
							attributes.tree
								? getTreeLabel( attributes.tree )
								: __( 'Select a tree in block settings \u2192', 'ap-family-trees' )
						)
					)
				)
			);
		},

		save: function () {
			return null; // Server-side rendered.
		},
	} );
} )();
