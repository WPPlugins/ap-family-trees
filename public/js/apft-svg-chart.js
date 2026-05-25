/**
 * AncestorPress SVG Chart Renderer
 *
 * Replaces the CSS ul/li tree with a proper SVG renderer.
 * Couples are treated as first-class units; positions are calculated
 * mathematically (bottom-up width sizing, top-down x/y assignment)
 * then rendered as SVG elements. No more CSS connector hacks.
 *
 * @package APFT_Family_Trees
 * @since   0.0.1
 * @version 0.0.1-r2
 */
/* global panzoom */
( function () {
	'use strict';

	/* ── Layout constants ───────────────────────────────────────────────── */
	var BOX_W       = 210;   // single person box width (px)
	var BOX_H       = 80;    // person box height
	var PHOTO_W     = 50;    // portrait photo width
	var PHOTO_H     = 50;    // portrait photo height
	var COUPLE_GAP  = 6;     // gap between husband + wife boxes
	var SIBLING_PAD = 50;    // minimum horizontal gap between sibling subtrees
	var GEN_GAP     = 80;    // vertical space between generations
	var CONN_H      = 30;    // vertical connector leg height (couple→bar, bar→child)

	/* ── Brand colours ──────────────────────────────────────────────────── */
	var C_LINE     = '#9B9E9C';   // connector lines (lighter Stone)
	var C_MARRY    = '#2F4A3F';   // marriage double-line (Verdant)
	var C_BOX_BG   = '#FFFFFF';   // person box background
	var C_BOX_BD   = '#CCCCCC';   // person box border
	var C_NAME     = '#C4831A';   // name text (Amber)
	var C_DATE     = '#6B6E6C';   // date text (Stone)
	var C_PHOTO_BG = '#D1D3D4';   // placeholder background
	var BOX_RX = 4;    // box corner radius (overridden per render)
	var BOX_BW = 1;    // box border width
	var LINE_W = 1;    // connector line width
	var GM_COL = '#5b8fcf';  // gender strip - male
	var GF_COL = '#c96a8a';  // gender strip - female

	var NS = 'http://www.w3.org/2000/svg';

	/* ── SVG helpers ────────────────────────────────────────────────────── */
	function el( tag, attrs ) {
		var e = document.createElementNS( NS, tag );
		if ( attrs ) {
			Object.keys( attrs ).forEach( function ( k ) {
				e.setAttribute( k, attrs[ k ] );
			} );
		}
		return e;
	}

	function line( parent, x1, y1, x2, y2, stroke, width ) {
		parent.appendChild( el( 'line', {
			x1: x1, y1: y1, x2: x2, y2: y2,
			stroke: stroke || C_LINE,
			'stroke-width': width || LINE_W
		} ) );
	}

	/**
	 * Return the centre-X of the primary person's own box within the family unit.
	 * The primary person is always the LEFT box of a couple.
	 * node.cx is the centre of the ENTIRE subtree; for a couple the person box
	 * sits at the left half of the couple pair, so its centre is offset left.
	 */
	function personCenterX( node ) {
		if ( node.spouseId ) {
			var coupleW = BOX_W + COUPLE_GAP + BOX_W;
			return node.cx - coupleW / 2 + BOX_W / 2;
		}
		return node.cx;
	}


	/* ── Marriage helpers ───────────────────────────────────────────────── */

	/** Return the families array for a node, falling back to backward-compat. */
	function getFamilies( node ) {
		if ( node.families && node.families.length ) {
			return node.families;
		}
		return [ { spouseId: node.spouseId || null, children: node.children || [] } ];
	}

	/* ── Layout: bottom-up width calculation ────────────────────────────── */

	var MARRIAGE_PAD = 40; // extra horizontal gap between marriages

	function calcFamWidth( fam ) {
		var coupleW = BOX_W + ( fam.spouseId ? COUPLE_GAP + BOX_W : 0 );
		var kids    = fam.children || [];
		kids.forEach( calcWidth );
		var childSum = kids.length
			? kids.reduce( function ( s, c ) { return s + c.width; }, 0 ) + ( kids.length - 1 ) * SIBLING_PAD
			: 0;
		fam._fw = kids.length ? Math.max( coupleW, childSum ) : coupleW;
	}

	function calcWidth( node ) {
		var fams = getFamilies( node );
		fams.forEach( calcFamWidth );
		var total = fams.reduce( function ( s, f ) { return s + f._fw; }, 0 )
		          + Math.max( 0, fams.length - 1 ) * MARRIAGE_PAD;
		node.width = total;
	}

	/* ── Layout: top-down position assignment ───────────────────────────── */
	function positionNodes( node, cx, y ) {
		node.cx = cx;
		node.y  = y;

		var fams   = getFamilies( node );
		var total  = fams.reduce( function ( s, f ) { return s + f._fw; }, 0 )
		           + Math.max( 0, fams.length - 1 ) * MARRIAGE_PAD;
		var famLeft = cx - total / 2;

		fams.forEach( function ( fam ) {
			fam._cx = famLeft + fam._fw / 2; // family subtree centre
			var kids    = fam.children || [];
			if ( kids.length ) {
				var childY   = y + BOX_H + CONN_H * 2;
				var childSum = kids.reduce( function ( s, c ) { return s + c.width; }, 0 )
				             + ( kids.length - 1 ) * SIBLING_PAD;
				var cur = fam._cx - childSum / 2;
				kids.forEach( function ( child ) {
					positionNodes( child, cur + child.width / 2, childY );
					cur += child.width + SIBLING_PAD;
				} );
			}
			famLeft += fam._fw + MARRIAGE_PAD;
		} );
	}

	/* ── Bounds collection ──────────────────────────────────────────────── */
	function getBounds( node, b ) {
		var fams = getFamilies( node );
		fams.forEach( function ( fam ) {
			var coupleW = BOX_W + ( fam.spouseId ? COUPLE_GAP + BOX_W : 0 );
			var leftX   = fam._cx - coupleW / 2;
			b.x1 = Math.min( b.x1, leftX );
			b.x2 = Math.max( b.x2, leftX + coupleW );
		} );
		b.y1 = Math.min( b.y1, node.y );
		b.y2 = Math.max( b.y2, node.y + BOX_H );
		fams.forEach( function ( fam ) {
			( fam.children || [] ).forEach( function ( c ) { getBounds( c, b ); } );
		} );
	}


	/* ── Draw one person box ────────────────────────────────────────────── */
	function drawBox( lyr, person, x, y, showPhoto, personId, settings ) {
		var g     = el( 'g', { 'class': 'apft-node' } );
		var isPriv = person && person.private;

		// Rectangle - grey tint for private records
		g.appendChild( el( 'rect', {
			x: x, y: y, width: BOX_W, height: BOX_H,
			rx: BOX_RX,
			fill: isPriv ? '#F4F4F4' : C_BOX_BG,
			stroke: isPriv ? '#BBBBBB' : C_BOX_BD,
			'stroke-width': BOX_BW,
			'stroke-dasharray': isPriv ? '4 2' : 'none'
		} ) );

		// Private: show lock icon and "Private" text, nothing else
		if ( isPriv ) {
			// Simple lock shape
			var lx = x + BOX_W / 2 - 8, ly = y + 18;
			g.appendChild( el( 'rect', { x: lx, y: ly + 9, width: 16, height: 12, rx: 2, fill: '#AAAAAA' } ) );
			g.appendChild( el( 'path', { d: 'M' + (lx+3) + ' ' + (ly+9) + ' v-4 a5 5 0 0 1 10 0 v4', fill: 'none', stroke: '#AAAAAA', 'stroke-width': 2 } ) );
			var pt = el( 'text', { x: x + BOX_W / 2, y: y + 58, 'text-anchor': 'middle', fill: '#999999', 'font-size': 11, 'font-family': 'Inter, sans-serif', 'font-style': 'italic' } );
			pt.textContent = 'Private';
			g.appendChild( pt );
			lyr.appendChild( g );
			return;
		}

		var txtX = x + 8;

		if ( showPhoto ) {
			// Photo or placeholder
			if ( person && person.photo ) {
				var clipId = 'cp' + Math.random().toString( 36 ).slice( 2, 9 );
				var defs = el( 'defs' );
				var cp   = el( 'clipPath', { id: clipId } );
				cp.appendChild( el( 'rect', { x: x + 4, y: y + 4, width: PHOTO_W, height: PHOTO_H, rx: 2 } ) );
				defs.appendChild( cp );
				g.appendChild( defs );
				var img = el( 'image', {
					href: person.photo,
					x: x + 4, y: y + 4,
					width: PHOTO_W, height: PHOTO_H,
					preserveAspectRatio: 'xMidYMid slice',
					'clip-path': 'url(#' + clipId + ')'
				} );
				g.appendChild( img );
			} else {
				g.appendChild( el( 'rect', { x: x + 4, y: y + 4, width: PHOTO_W, height: PHOTO_H, rx: 2, fill: C_PHOTO_BG } ) );
				g.appendChild( el( 'circle', { cx: x + 4 + PHOTO_W / 2, cy: y + 20, r: 11, fill: '#b0b3b5' } ) );
				g.appendChild( el( 'ellipse', { cx: x + 4 + PHOTO_W / 2, cy: y + 4 + PHOTO_H, rx: 16, ry: 11, fill: '#b0b3b5' } ) );
			}
			txtX = x + 4 + PHOTO_W + 6;
		}

		if ( person ) {
			function txt( text, ty, fill, size, bold ) {
				var t = el( 'text', {
					x: txtX, y: ty,
					fill: fill,
					'font-size': size || 12,
					'font-family': 'Inter, -apple-system, sans-serif',
					'font-weight': bold ? 'bold' : 'normal'
				} );
				// Simple truncation to avoid overflow
				var maxW  = BOX_W - ( txtX - x ) - 6;
				var chars = Math.floor( maxW / ( size ? size * 0.55 : 6.5 ) );
				t.textContent = text && text.length > chars ? text.slice( 0, chars - 1 ) + '\u2026' : ( text || '' );
				g.appendChild( t );
			}

			txt( person.name,  y + 22, C_NAME, 12, true );
			if ( person.birth ) { txt( person.birth, y + 40, C_DATE, 11, false ); }
			if ( person.death ) { txt( person.death, y + 56, C_DATE, 11, false ); }
		}

		// Gender indicator - 3px coloured strip on left edge of box
		if ( settings && settings.showGender && person && person.gender ) {
			var gColour = person.gender === 'M' ? GM_COL
			            : person.gender === 'F' ? GF_COL
			            : null;
			if ( gColour ) {
				g.appendChild( el( 'rect', {
					x: x, y: y, width: 3, height: BOX_H,
					rx: 4, fill: gColour
				} ) );
			}
		}

		// Toolbar strip - visible strip at bottom of box with action icons
		if ( settings && settings.enableToolbar && ! isPriv ) {
			var tbH  = 18;
			var tbY  = y + BOX_H - tbH;

			// Toolbar background
			g.appendChild( el( 'rect', {
				x: x + 1, y: tbY, width: BOX_W - 2, height: tbH - 1,
				fill: '#f0f0f0'
			} ) );
			g.appendChild( el( 'line', {
				x1: x + 1, y1: tbY, x2: x + BOX_W - 1, y2: tbY,
				stroke: '#d0d0d0', 'stroke-width': 0.5
			} ) );

			var tbX = x + 8;

			// Profile link button
			if ( settings.showProfileLink && person && person.profileUrl ) {
				var profBtn = el( 'g', { 'class': 'apft-tb-btn' } );
				profBtn.style.cursor = 'pointer';
				// Person icon: head circle + shoulders arc
				profBtn.appendChild( el( 'circle', { cx: tbX + 5, cy: tbY + 7, r: 3, fill: '#555' } ) );
				profBtn.appendChild( el( 'path', {
					d: 'M' + (tbX) + ' ' + (tbY + 16) + ' q5,-7 10,0',
					fill: '#555', stroke: 'none'
				} ) );
				var profLabel = el( 'text', {
					x: tbX + 13, y: tbY + 13,
					fill: '#555', 'font-size': 10,
					'font-family': 'Inter, -apple-system, sans-serif'
				} );
				profLabel.textContent = 'Profile';
				profBtn.appendChild( profLabel );
				profBtn.addEventListener( 'click', function ( e ) {
					e.stopPropagation();
					window.location.href = person.profileUrl;
				} );
				g.appendChild( profBtn );
				tbX += 62;
			}

			// Tree navigation button
			if ( settings.showTreeNavLink && settings.pageUrl && personId ) {
				var treeBtn = el( 'g', { 'class': 'apft-tb-btn' } );
				treeBtn.style.cursor = 'pointer';
				// Family tree hierarchy icon: top node → horizontal bar → two child nodes
				var ti = tbX; var ty2 = tbY + 2;
				treeBtn.appendChild( el( 'circle', { cx: ti + 5, cy: ty2 + 2, r: 2, fill: '#555' } ) );
				treeBtn.appendChild( el( 'line', { x1: ti + 5, y1: ty2 + 4, x2: ti + 5, y2: ty2 + 7, stroke: '#555', 'stroke-width': 1.5 } ) );
				treeBtn.appendChild( el( 'line', { x1: ti + 1, y1: ty2 + 7, x2: ti + 9, y2: ty2 + 7, stroke: '#555', 'stroke-width': 1.5 } ) );
				treeBtn.appendChild( el( 'line', { x1: ti + 1, y1: ty2 + 7, x2: ti + 1, y2: ty2 + 10, stroke: '#555', 'stroke-width': 1.5 } ) );
				treeBtn.appendChild( el( 'line', { x1: ti + 9, y1: ty2 + 7, x2: ti + 9, y2: ty2 + 10, stroke: '#555', 'stroke-width': 1.5 } ) );
				treeBtn.appendChild( el( 'circle', { cx: ti + 1, cy: ty2 + 12, r: 1.5, fill: '#555' } ) );
				treeBtn.appendChild( el( 'circle', { cx: ti + 9, cy: ty2 + 12, r: 1.5, fill: '#555' } ) );
				var treeLabel = el( 'text', {
					x: tbX + 14, y: tbY + 13,
					fill: '#555', 'font-size': 10,
					'font-family': 'Inter, -apple-system, sans-serif'
				} );
				treeLabel.textContent = 'Root';
				treeBtn.appendChild( treeLabel );
				treeBtn.addEventListener( 'click', function ( e ) {
					e.stopPropagation();
					var base = settings.pageUrl.split( '?' )[0];
					window.location.href = base + '?apft_root=' + personId;
				} );
				g.appendChild( treeBtn );
			}
		}

		// Admin context menu on right-click: link directly to edit screen.
		if ( settings && settings.isAdmin && settings.chartId && personId ) {
			g.style.cursor = 'context-menu';
			g.addEventListener( 'contextmenu', function ( e ) {
				e.preventDefault();
				var adminData = window.apftChartAdmin || {};
				if ( adminData.editUrl ) {
					window.open( adminData.editUrl + encodeURIComponent( personId ), '_blank' );
				}
			} );
		}
		lyr.appendChild( g );
	}

	/* ── Draw connectors for a single family ──────────────────────────── */
	function drawFamConnectors( lyrLines, fam, node, ox, oy ) {
		var kids = fam.children || [];
		if ( ! kids.length ) { return; }

		var famCX = ( fam._cx !== undefined ? fam._cx : node.cx ) + ox;
		var topY  = node.y + oy + BOX_H;
		var barY  = topY + CONN_H;

		line( lyrLines, famCX, topY, famCX, barY );

		/* Left-box centre for any child node (first family's couple centre) */
		function childCX( child ) {
			var cFams = getFamilies( child );
			var cF0   = cFams[ 0 ];
			var cw    = BOX_W + ( cF0.spouseId ? COUPLE_GAP + BOX_W : 0 );
			var ccx   = ( cF0._cx !== undefined ? cF0._cx : child.cx ) + ox;
			return ccx - cw / 2 + BOX_W / 2;
		}

		var firstCX = childCX( kids[ 0 ] );
		var lastCX  = childCX( kids[ kids.length - 1 ] );
		var barLeft  = Math.min( famCX, firstCX );
		var barRight = Math.max( famCX, lastCX );

		line( lyrLines, barLeft, barY, barRight, barY );
		kids.forEach( function ( child ) {
			line( lyrLines, childCX( child ), barY, childCX( child ), child.y + oy );
		} );
	}

	/* ── Collect all descendant personIds into a lookup object ─────────── */
	function collectPersonIds( node, ids ) {
		if ( ! node ) { return; }
		ids[ node.personId ] = true;
		var fams = getFamilies( node );
		fams.forEach( function ( fam ) {
			( fam.children || [] ).forEach( function ( child ) {
				collectPersonIds( child, ids );
			} );
		} );
	}

	/* ── Draw an in-tree spouse reference box (Amber, dashed) ───────────── */
	/* Used when a spouse already appears as a descendant node in this chart */
	function drawInTreeSpouseBox( lyr, person, x, y ) {
		var g = el( 'g', { 'class': 'apft-node apft-in-tree-node' } );
		g.appendChild( el( 'rect', {
			x: x, y: y, width: BOX_W, height: BOX_H,
			rx: BOX_RX,
			fill: '#FFFBF5',
			stroke: '#C4831A',
			'stroke-width': 1,
			'stroke-dasharray': '4 3'
		} ) );
		var badge = el( 'text', {
			x: x + BOX_W - 6, y: y + 14,
			'text-anchor': 'end',
			fill: '#C4831A',
			'font-size': 10,
			'font-family': 'Inter, sans-serif',
			'font-weight': 'bold'
		} );
		badge.textContent = '\u2197'; // ↗ northeast arrow = "see elsewhere in chart"
		g.appendChild( badge );
		if ( person ) {
			var maxCh  = Math.floor( ( BOX_W - 16 ) / 6.5 );
			var nmStr  = ( person.name || '' );
			if ( nmStr.length > maxCh ) { nmStr = nmStr.slice( 0, maxCh - 1 ) + '\u2026'; }
			var nt = el( 'text', {
				x: x + 8, y: y + 22,
				fill: '#C4831A',
				'font-size': 12,
				'font-family': 'Inter, sans-serif',
				'font-style': 'italic'
			} );
			nt.textContent = nmStr;
			g.appendChild( nt );
			/* Dates: birth and/or death years */
			var dateStr = '';
			if ( person.birth ) { dateStr += person.birth; }
			if ( person.death ) { dateStr += ( dateStr ? ' \u2013 ' : '' ) + person.death; }
			if ( dateStr ) {
				var dt = el( 'text', {
					x: x + 8, y: y + 38,
					fill: '#C4831A',
					'font-size': 11,
					'font-family': 'Inter, sans-serif'
				} );
				dt.textContent = dateStr;
				g.appendChild( dt );
			}
			var lbl = el( 'text', {
				x: x + 8, y: y + 58,
				fill: '#C4831A',
				'font-size': 10,
				'font-family': 'Inter, sans-serif',
				'font-style': 'italic'
			} );
			lbl.textContent = 'also in this chart';
			g.appendChild( lbl );
		}
		lyr.appendChild( g );
	}


	/* ── Draw a compact continuation-marriage reference box ────────────── */
	function drawRefBox( lyr, person, x, y, marriageNum ) {
		var g = el( 'g', { 'class': 'apft-node apft-ref-node' } );
		g.appendChild( el( 'rect', {
			x: x, y: y, width: BOX_W, height: BOX_H,
			rx: BOX_RX,
			fill: '#FAFAF8',
			stroke: C_MARRY,
			'stroke-width': 1,
			'stroke-dasharray': '5 3'
		} ) );
		/* Small badge */
		var badge = el( 'text', {
			x: x + BOX_W - 6, y: y + 14,
			'text-anchor': 'end',
			fill: C_MARRY,
			'font-size': 10,
			'font-family': 'Inter, sans-serif',
			'font-weight': 'bold'
		} );
		badge.textContent = 'M' + marriageNum;
		g.appendChild( badge );
		if ( person ) {
			var maxChars = Math.floor( ( BOX_W - 16 ) / 6.5 );
			var nameStr  = person.name || '';
			if ( nameStr.length > maxChars ) { nameStr = nameStr.slice( 0, maxChars - 1 ) + '\u2026'; }
			var nt = el( 'text', {
				x: x + 8, y: y + 32,
				fill: C_DATE,
				'font-size': 12,
				'font-family': 'Inter, sans-serif',
				'font-style': 'italic'
			} );
			nt.textContent = nameStr;
			g.appendChild( nt );
		}
		lyr.appendChild( g );
	}

	/* ── Render one node (all marriages) ────────────────────────────────── */
	function renderNode( lyrLines, lyrBoxes, node, people, settings, ox, oy, nodeIds ) {
		var showPhoto = settings.showThumb;
		var fams      = getFamilies( node );

		/* ── Draw same-person link: dashed line connecting M1 person box
		      to each subsequent Mx reference box at box-centre Y ────────── */
		if ( fams.length > 1 ) {
			var prevRightX = null;
			fams.forEach( function ( fam, fi ) {
				var coupleW = BOX_W + ( fam.spouseId ? COUPLE_GAP + BOX_W : 0 );
				var leftX   = ( fam._cx !== undefined ? fam._cx : node.cx ) + ox - coupleW / 2;
				var connY   = node.y + oy + BOX_H / 2;
				if ( fi === 0 ) {
					prevRightX = leftX + BOX_W; // right edge of person box
				} else if ( prevRightX !== null ) {
					/* Dashed line from previous person/ref-box right edge to this ref-box left edge */
					var dashLine = el( 'line', {
						x1: prevRightX, y1: connY,
						x2: leftX,      y2: connY,
						stroke: C_MARRY,
						'stroke-width': 1.5,
						'stroke-dasharray': '6 4'
					} );
					lyrLines.appendChild( dashLine );
					prevRightX = leftX + BOX_W; // for a possible 3rd marriage
				}
			} );
		}

		fams.forEach( function ( fam, fi ) {
			drawFamConnectors( lyrLines, fam, node, ox, oy );

			var coupleW = BOX_W + ( fam.spouseId ? COUPLE_GAP + BOX_W : 0 );
			var leftX   = ( fam._cx !== undefined ? fam._cx : node.cx ) + ox - coupleW / 2;
			var topY    = node.y + oy;

			/* Marriage double-line */
			if ( fam.spouseId ) {
				var mx = leftX + BOX_W;
				var my = topY + BOX_H / 2;
				line( lyrLines, mx, my - 3, mx + COUPLE_GAP, my - 3, C_MARRY, 1 );
				line( lyrLines, mx, my + 3, mx + COUPLE_GAP, my + 3, C_MARRY, 1 );
			}

			/* Person box: full for first marriage, reference for subsequent */
			if ( fi === 0 ) {
				drawBox( lyrBoxes, people[ node.personId ] || null, leftX, topY, showPhoto, node.personId, settings );
			} else {
				drawRefBox( lyrBoxes, people[ node.personId ] || null, leftX, topY, fi + 1 );
			}

			/* Spouse box - use in-tree reference if spouse is also a descendant node */
			if ( fam.spouseId ) {
				if ( nodeIds && nodeIds[ fam.spouseId ] ) {
					drawInTreeSpouseBox( lyrBoxes, people[ fam.spouseId ] || null, leftX + BOX_W + COUPLE_GAP, topY );
				} else {
					drawBox( lyrBoxes, people[ fam.spouseId ] || null, leftX + BOX_W + COUPLE_GAP, topY, showPhoto, fam.spouseId, settings );
				}
			}

			/* Recurse into children */
			( fam.children || [] ).forEach( function ( child ) {
				renderNode( lyrLines, lyrBoxes, child, people, settings, ox, oy, nodeIds );
			} );
		} );
	}

	/* ── Public API ─────────────────────────────────────────────────────── */
	window.APFT = window.APFT || {};
	window.APFT._origData = {};
	window.APFT._backup   = {};

	window.APFT.renderSvgChart = function ( containerId, data ) {
		var container = document.getElementById( containerId );
		if ( ! container || ! data || ! data.tree ) { return; }

		var tree     = data.tree;
		var people   = data.people  || {};
		var settings = data.settings || {};

		// Store backup of original data for client-side re-render after exclusion changes
		window.APFT._backup[ containerId ] = JSON.parse( JSON.stringify( data ) );
		settings.containerId = containerId;
		// Apply per-chart appearance settings (Pro+ feature).
		var _app = ( settings && settings.appearance ) || {};
		C_LINE   = _app.lineColor  || '#9B9E9C';
		C_BOX_BG = _app.boxBg     || '#FFFFFF';
		C_BOX_BD = _app.boxBorder  || '#CCCCCC';
		C_NAME   = _app.nameColor  || '#C4831A';
		C_DATE   = _app.dateColor  || '#6B6E6C';
		BOX_RX   = ( _app.boxRadius  !== undefined ) ? _app.boxRadius  : 4;
		BOX_BW   = ( _app.boxBorderW !== undefined ) ? _app.boxBorderW : 1;
		LINE_W   = ( _app.lineW      !== undefined ) ? _app.lineW      : 1;
		GM_COL   = _app.genderM    || '#5b8fcf';
		GF_COL   = _app.genderF    || '#c96a8a';

		// 1 - Calculate subtree widths
		calcWidth( tree );

		// 2 - Assign positions (root centred at 0, 0)
		positionNodes( tree, 0, 0 );

		// 3 - Find canvas bounds
		var b = { x1: Infinity, x2: -Infinity, y1: Infinity, y2: -Infinity };
		getBounds( tree, b );

		var PAD  = 40;
		var svgW = ( b.x2 - b.x1 ) + PAD * 2;
		var svgH = ( b.y2 - b.y1 ) + PAD * 2 + CONN_H * 2;
		var ox   = -b.x1 + PAD;
		var oy   = -b.y1 + PAD;

		// 4 - Create SVG with two layers (lines behind boxes)
		var svg = el( 'svg', {
			width: svgW, height: svgH,
			xmlns: NS,
			'class': 'apft-tree-svg',
			style: 'display:block;max-width:none;max-height:none;'
		} );

		var lyrLines = el( 'g', { 'class': 'apft-connectors' } );
		var lyrBoxes = el( 'g', { 'class': 'apft-boxes' } );

		// 5 - Render
		// Build set of all personIds that appear as tree nodes (descendants).
		// Used by renderNode to detect in-tree (cousin) marriages.
		var nodeIds = {};
		collectPersonIds( tree, nodeIds );
		renderNode( lyrLines, lyrBoxes, tree, people, settings, ox, oy, nodeIds );

		svg.appendChild( lyrLines );
		svg.appendChild( lyrBoxes );

		container.innerHTML = '';
		container.appendChild( svg );
	};
} )();

/* ═══════════════════════════════════════════════════════════════════════════
   PEDIGREE (ANCESTOR) CHART
   Goes left→right: root at left, father above, mother below at each level.
   ═══════════════════════════════════════════════════════════════════════════ */
( function () {
	'use strict';

	/* ── Pedigree constants ─────────────────────────────────────────────── */
	var P_BOX_W    = 200;  // person box width
	var P_BOX_H    = 80;   // person box height
	var P_COL_GAP  = 60;   // horizontal gap between generation columns
	var P_ROW_GAP  = 20;   // minimum vertical padding per slot at deepest level
	var P_CONN     = 20;   // half-width of the connector branch zone

	/* ── Appearance vars - mutated per render by renderPedigreeChart ─────── */
	var pC_LINE = '#9B9E9C'; var pC_BOX = '#FFFFFF'; var pC_BD = '#C8C4BA';
	var pC_NAME = '#C4831A'; var pC_DATE = '#6B6E6C';
	var pBOX_RX = 4; var pBOX_BW = 1; var pLINE_W = 1;
	var pGM_COL = '#5b8fcf'; var pGF_COL = '#c96a8a';

	/* ── Colour aliases (reuse SVG helpers from closure above) ─────────── */
	var NS = 'http://www.w3.org/2000/svg';

	function el( tag, attrs ) {
		var e = document.createElementNS( NS, tag );
		if ( attrs ) {
			Object.keys( attrs ).forEach( function ( k ) { e.setAttribute( k, attrs[ k ] ); } );
		}
		return e;
	}

	function pLine( parent, x1, y1, x2, y2, stroke ) {
		parent.appendChild( el( 'line', {
			x1: x1, y1: y1, x2: x2, y2: y2,
			stroke: stroke || pC_LINE, 'stroke-width': pLINE_W
		} ) );
	}

	/* ── Maximum depth of the ancestor tree ────────────────────────────── */
	function maxDepth( node ) {
		if ( ! node ) { return 0; }
		return 1 + Math.max( maxDepth( node.father ), maxDepth( node.mother ) );
	}

	/* ── Layout: assign px, py to every node ───────────────────────────── */
	function layoutNode( node, col, yTop, ySlot ) {
		node.px = col * ( P_BOX_W + P_COL_GAP );
		node.py = yTop + ySlot / 2 - P_BOX_H / 2;

		if ( node.father ) { layoutNode( node.father, col + 1, yTop,              ySlot / 2 ); }
		if ( node.mother ) { layoutNode( node.mother, col + 1, yTop + ySlot / 2,  ySlot / 2 ); }
	}

	/* ── Bounds ─────────────────────────────────────────────────────────── */
	function pBounds( node, b ) {
		b.x2 = Math.max( b.x2, node.px + P_BOX_W );
		b.y1 = Math.min( b.y1, node.py );
		b.y2 = Math.max( b.y2, node.py + P_BOX_H );
		if ( node.father ) { pBounds( node.father, b ); }
		if ( node.mother ) { pBounds( node.mother, b ); }
	}

	/* ── Draw one person box ────────────────────────────────────────────── */
	function pBox( lyr, person, x, y, showPhoto ) {
		var g = el( 'g', { 'class': 'apft-node' } );

		g.appendChild( el( 'rect', {
			x: x, y: y, width: P_BOX_W, height: P_BOX_H,
			rx: pBOX_RX, fill: pC_BOX, stroke: pC_BD, 'stroke-width': pBOX_BW
		} ) );

		var txtX = x + 8;

		if ( showPhoto ) {
			if ( person && person.photo ) {
				var clipId = 'pcp' + Math.random().toString( 36 ).slice( 2, 9 );
				var defs = el( 'defs' );
				var cp = el( 'clipPath', { id: clipId } );
				cp.appendChild( el( 'rect', { x: x + 4, y: y + 4, width: 50, height: 50, rx: 2 } ) );
				defs.appendChild( cp );
				g.appendChild( defs );
				g.appendChild( el( 'image', {
					href: person.photo, x: x + 4, y: y + 4, width: 50, height: 50,
					preserveAspectRatio: 'xMidYMid slice', 'clip-path': 'url(#' + clipId + ')'
				} ) );
			} else {
				g.appendChild( el( 'rect', { x: x + 4, y: y + 4, width: 50, height: 50, rx: 2, fill: '#D1D3D4' } ) );
				g.appendChild( el( 'circle', { cx: x + 29, cy: y + 20, r: 11, fill: '#b0b3b5' } ) );
				g.appendChild( el( 'ellipse', { cx: x + 29, cy: y + 58, rx: 16, ry: 11, fill: '#b0b3b5' } ) );
			}
			txtX = x + 62;
		}

		if ( person ) {
			var mxW = P_BOX_W - ( txtX - x ) - 6;

			function pt( text, ty, fill, size, bold ) {
				var maxCh = Math.floor( mxW / ( size ? size * 0.55 : 6.5 ) );
				var t = el( 'text', {
					x: txtX, y: ty, fill: fill,
					'font-size': size || 12,
					'font-family': 'Inter, -apple-system, sans-serif',
					'font-weight': bold ? 'bold' : 'normal'
				} );
				t.textContent = text && text.length > maxCh ? text.slice( 0, maxCh - 1 ) + '\u2026' : ( text || '' );
				g.appendChild( t );
			}

			pt( person.name,  y + 22, pC_NAME, 12, true );
			if ( person.birth ) { pt( person.birth, y + 40, pC_DATE, 11, false ); }
			if ( person.death ) { pt( person.death, y + 56, pC_DATE, 11, false ); }
		}

		lyr.appendChild( g );
	}

	/* ── Connector lines for one node ───────────────────────────────────── */
	function pConnectors( lyrLines, node, ox, oy ) {
		if ( ! node.father && ! node.mother ) { return; }

		var childRightX = node.px + ox + P_BOX_W;        // right edge of child box
		var childCY     = node.py + oy + P_BOX_H / 2;   // vertical centre of child
		var branchX     = childRightX + P_CONN;          // vertical branch line X

		// Horizontal from child to branch point
		pLine( lyrLines, childRightX, childCY, branchX, childCY );

		var topY = childCY;
		var botY = childCY;

		if ( node.father ) {
			var fY = node.father.py + oy + P_BOX_H / 2;
			topY = fY;
			// Horizontal from branch to father left
			pLine( lyrLines, branchX, fY, node.father.px + ox, fY );
			pConnectors( lyrLines, node.father, ox, oy );
		}

		if ( node.mother ) {
			var mY = node.mother.py + oy + P_BOX_H / 2;
			botY = mY;
			// Horizontal from branch to mother left
			pLine( lyrLines, branchX, mY, node.mother.px + ox, mY );
			pConnectors( lyrLines, node.mother, ox, oy );
		}

		// Vertical branch spanning father and mother (or just child if only one)
		pLine( lyrLines, branchX, topY, branchX, botY );
	}

	/* ── Recursive render all boxes ─────────────────────────────────────── */
	function pRenderBoxes( lyrBoxes, node, people, showPhoto, ox, oy ) {
		pBox( lyrBoxes, people[ node.personId ] || null, node.px + ox, node.py + oy, showPhoto );
		if ( node.father ) { pRenderBoxes( lyrBoxes, node.father, people, showPhoto, ox, oy ); }
		if ( node.mother ) { pRenderBoxes( lyrBoxes, node.mother, people, showPhoto, ox, oy ); }
	}

	/* ── Public API ─────────────────────────────────────────────────────── */
	window.APFT = window.APFT || {};

	window.APFT.renderPedigreeChart = function ( containerId, data ) {
		var container = document.getElementById( containerId );
		if ( ! container || ! data || ! data.tree ) { return; }

		var tree     = data.tree;
		var people   = data.people  || {};
		var settings = data.settings || {};
		var _pA  = ( settings && settings.appearance ) || {};
		pC_LINE  = _pA.lineColor  || '#9B9E9C';
		pC_BOX   = _pA.boxBg     || '#FFFFFF';
		pC_BD    = _pA.boxBorder  || '#C8C4BA';
		pC_NAME  = _pA.nameColor  || '#C4831A';
		pC_DATE  = _pA.dateColor  || '#6B6E6C';
		pBOX_RX  = ( _pA.boxRadius  !== undefined ) ? _pA.boxRadius  : 4;
		pBOX_BW  = ( _pA.boxBorderW !== undefined ) ? _pA.boxBorderW : 1;
		pLINE_W  = ( _pA.lineW      !== undefined ) ? _pA.lineW      : 1;
		pGM_COL  = _pA.genderM    || '#5b8fcf';
		pGF_COL  = _pA.genderF    || '#c96a8a';

		// 1 - Total height based on max ancestor depth
		var md      = maxDepth( tree );
		var slotH   = Math.max( P_BOX_H + P_ROW_GAP * 2, 100 );
		var totalH  = Math.pow( 2, Math.max( md - 1, 0 ) ) * slotH;

		// 2 - Layout
		layoutNode( tree, 0, 0, totalH );

		// 3 - Bounds
		var b = { x2: 0, y1: Infinity, y2: -Infinity };
		pBounds( tree, b );

		var PAD  = 40;
		var svgW = b.x2 + PAD * 2;
		var svgH = ( b.y2 - b.y1 ) + PAD * 2;
		var ox   = PAD;
		var oy   = -b.y1 + PAD;

		// 4 - SVG
		var svg = el( 'svg', {
			width: svgW, height: svgH,
			xmlns: NS, 'class': 'apft-tree-svg', style: 'display:block;max-width:none;max-height:none;'
		} );

		var lyrLines = el( 'g', { 'class': 'apft-connectors' } );
		var lyrBoxes = el( 'g', { 'class': 'apft-boxes' } );

		// 5 - Render connectors then boxes
		pConnectors( lyrLines, tree, ox, oy );
		pRenderBoxes( lyrBoxes, tree, people, settings.showThumb, ox, oy );

		svg.appendChild( lyrLines );
		svg.appendChild( lyrBoxes );

		container.innerHTML = '';
		container.appendChild( svg );
	};
} )();

/**
 * Horizontal descendant chart renderer (Pro+ chart type 41).
 *
 * Lays out the tree left-to-right: root on the left, descendants expanding
 * rightward. Each person box is the same dimensions as the vertical chart;
 * siblings stack vertically rather than spreading horizontally.
 */
( function () {
	var hC_BOX_BD = '#c8c4ba'; var hC_BOX_BG = '#FFFFFF'; var hC_TEXT = '#1A1A18';
	var hC_LINE   = '#b0aa9f'; var hC_DATE   = '#555555';
	var hBOX_RX   = 4; var hBOX_BW = 1; var hLINE_W = 1;
	var hGM_COL   = '#5b8fcf'; var hGF_COL   = '#c96a8a';
	var BOX_W    = 210;   // box width  (same as vertical chart)
	var BOX_H    = 80;    // box height (same as vertical chart)
	var H_LEVEL  = 260;   // horizontal distance between generation columns
	var V_SLOT   = BOX_H + 22;  // vertical slot height per person (increased when showSpouse active)
	var MARGIN_X = 40;    // left margin
	var MARGIN_Y = 30;    // top margin
	var C_BOX_BD = '#c8c4ba';
	var C_BOX_BG = '#FFFFFF';
	var C_TEXT   = '#1A1A18';
	var C_LINE   = '#b0aa9f';

	function el( tag, attrs ) {
		var e = document.createElementNS( 'http://www.w3.org/2000/svg', tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			e.setAttribute( k, attrs[ k ] );
		} );
		return e;
	}

	function txt( parent, t, x, y, cfg ) {
		var e = el( 'text', { x: x, y: y } );
		if ( cfg.anchor ) { e.setAttribute( 'text-anchor', cfg.anchor ); }
		/* Use style attribute so it wins over any theme CSS that resets
		   SVG fill / display / font properties via attribute selectors. */
		e.style.cssText = [
			'fill:'         + ( cfg.fill   || C_TEXT ),
			'font-size:'    + ( cfg.size   || 11 ) + 'px',
			'font-family:Inter,-apple-system,BlinkMacSystemFont,Roboto,sans-serif',
			'font-weight:'  + ( cfg.weight || 'normal' ),
			'display:inline',
			'visibility:visible',
		].join( ';' );
		e.textContent = t;
		parent.appendChild( e );
	}

	function clipText( s, maxLen ) {
		if ( ! s ) { return ''; }
		return s.length > maxLen ? s.slice( 0, maxLen - 1 ) + '\u2026' : s;
	}

	/* Draw a single person box at (bx, by) - mirrors vertical drawBox approach */
	function hDrawBox( layer, person, bx, by, settings, personId ) {
		var g      = el( 'g', { 'class': 'apft-node' } );
		var isPriv = person && person.private;

		// Box background
		g.appendChild( el( 'rect', {
			x: bx, y: by, width: BOX_W, height: BOX_H,
			rx: hBOX_RX,
			fill:           isPriv ? '#F4F4F4' : hC_BOX_BG,
			stroke:         isPriv ? '#BBBBBB' : hC_BOX_BD,
			'stroke-width': hBOX_BW,
			'stroke-dasharray': isPriv ? '4 2' : 'none',
		} ) );

		if ( isPriv || ! person ) {
			var pt = el( 'text', {
				x: bx + BOX_W / 2, y: by + 44,
				'text-anchor': 'middle',
				fill: '#999999', 'font-size': 11,
				'font-family': 'Inter, -apple-system, sans-serif',
				'font-style': 'italic',
			} );
			pt.textContent = 'Private';
			g.appendChild( pt );
			layer.appendChild( g );
			return;
		}

		var txtX = bx + 8;

		// Photo (same clip pattern as vertical chart)
		if ( settings.showThumb && person.photo ) {
			var clipId = 'hcp' + Math.random().toString( 36 ).slice( 2, 9 );
			var defs   = el( 'defs', {} );
			var cp     = el( 'clipPath', { id: clipId } );
			cp.appendChild( el( 'rect', { x: bx + 4, y: by + 4, width: 60, height: BOX_H - 8, rx: 2 } ) );
			defs.appendChild( cp );
			g.appendChild( defs );
			g.appendChild( el( 'image', {
				href:                  person.photo,
				x: bx + 4, y: by + 4,
				width: 60, height:     BOX_H - 8,
				preserveAspectRatio:   'xMidYMid slice',
				'clip-path':           'url(#' + clipId + ')',
			} ) );
			txtX = bx + 70;
		}

		// Text - use same presentation-attribute approach as vertical chart
		function htxt( text, ty, fill, size, bold ) {
			if ( ! text ) { return; }
			var t = el( 'text', {
				x: txtX, y: ty,
				fill:          fill || hC_TEXT,
				'font-size':   size || 12,
				'font-family': 'Inter, -apple-system, sans-serif',
				'font-weight': bold ? 'bold' : 'normal',
			} );
			var maxW  = BOX_W - ( txtX - bx ) - 6;
			var chars = Math.floor( maxW / ( ( size || 12 ) * 0.55 ) );
			t.textContent = text.length > chars ? text.slice( 0, chars - 1 ) + '\u2026' : text;
			g.appendChild( t );
		}

		htxt( person.name,  by + 22, hC_TEXT, 12, true );
		if ( person.birth ) { htxt( person.birth, by + 40, hC_DATE, 11, false ); }
		if ( person.death ) { htxt( person.death, by + 56, hC_DATE, 11, false ); }

		// Gender strip
		if ( settings.showGender && person.gender ) {
			var gc = person.gender === 'M' ? hGM_COL : person.gender === 'F' ? hGF_COL : null;
			if ( gc ) {
				g.appendChild( el( 'rect', { x: bx, y: by, width: 3, height: BOX_H, rx: 4, fill: gc } ) );
			}
		}

		// Toolbar strip - mirrors vertical chart toolbar
		if ( settings && settings.enableToolbar ) {
			var tbH = 18;
			var tbY = by + BOX_H - tbH;

			g.appendChild( el( 'rect', { x: bx + 1, y: tbY, width: BOX_W - 2, height: tbH - 1, fill: '#f0f0f0' } ) );
			g.appendChild( el( 'line', { x1: bx + 1, y1: tbY, x2: bx + BOX_W - 1, y2: tbY, stroke: '#d0d0d0', 'stroke-width': 0.5 } ) );

			var htbX = bx + 8;

			// Profile link
			if ( settings.showProfileLink && person.profileUrl ) {
				var hProfBtn = el( 'g', { 'class': 'apft-tb-btn' } );
				hProfBtn.style.cursor = 'pointer';
				hProfBtn.appendChild( el( 'circle', { cx: htbX + 5, cy: tbY + 7, r: 3, fill: '#555' } ) );
				hProfBtn.appendChild( el( 'path', { d: 'M' + htbX + ' ' + (tbY+16) + ' q5,-7 10,0', fill: '#555', stroke: 'none' } ) );
				var hProfLbl = el( 'text', { x: htbX + 13, y: tbY + 13, fill: '#555', 'font-size': 10, 'font-family': 'Inter, -apple-system, sans-serif' } );
				hProfLbl.textContent = 'Profile';
				hProfBtn.appendChild( hProfLbl );
				( function( url ) {
					hProfBtn.addEventListener( 'click', function( e ) { e.stopPropagation(); window.location.href = url; } );
				}( person.profileUrl ) );
				g.appendChild( hProfBtn );
				htbX += 62;
			}

			// Make tree root button
			if ( settings.showTreeNavLink && settings.pageUrl ) {
				var hTreeBtn = el( 'g', { 'class': 'apft-tb-btn' } );
				hTreeBtn.style.cursor = 'pointer';
				var ti = htbX; var tiy = tbY + 2;
				hTreeBtn.appendChild( el( 'circle', { cx: ti + 5, cy: tiy + 2, r: 2, fill: '#555' } ) );
				hTreeBtn.appendChild( el( 'line', { x1: ti + 5, y1: tiy + 4, x2: ti + 5, y2: tiy + 7, stroke: '#555', 'stroke-width': 1.5 } ) );
				hTreeBtn.appendChild( el( 'line', { x1: ti + 1, y1: tiy + 7, x2: ti + 9, y2: tiy + 7, stroke: '#555', 'stroke-width': 1.5 } ) );
				hTreeBtn.appendChild( el( 'line', { x1: ti + 1, y1: tiy + 7, x2: ti + 1, y2: tiy + 10, stroke: '#555', 'stroke-width': 1.5 } ) );
				hTreeBtn.appendChild( el( 'line', { x1: ti + 9, y1: tiy + 7, x2: ti + 9, y2: tiy + 10, stroke: '#555', 'stroke-width': 1.5 } ) );
				hTreeBtn.appendChild( el( 'circle', { cx: ti + 1, cy: tiy + 12, r: 1.5, fill: '#555' } ) );
				hTreeBtn.appendChild( el( 'circle', { cx: ti + 9, cy: tiy + 12, r: 1.5, fill: '#555' } ) );
				var hTreeLbl = el( 'text', { x: htbX + 14, y: tbY + 13, fill: '#555', 'font-size': 10, 'font-family': 'Inter, -apple-system, sans-serif' } );
				hTreeLbl.textContent = 'Root';
				hTreeBtn.appendChild( hTreeLbl );
				( function( pid ) {
					hTreeBtn.addEventListener( 'click', function( e ) {
						e.stopPropagation();
						var base = settings.pageUrl.split( '?' )[0];
						window.location.href = base + '?apft_root=' + pid;
					} );
				}( personId ) );
				g.appendChild( hTreeBtn );
			}
		}

		layer.appendChild( g );
	}

	/* ── Two-pass layout ─────────────────────────────────────────────────── */

	/* Pass 1: assign a _slot to each leaf node; return this node's center slot */
	var slotCounter = 0;
	function assignSlots( node ) {
		if ( ! node ) { return 0; }
		var children = node.children || [];
		if ( children.length === 0 ) {
			node._slot = slotCounter + 0.5;
			slotCounter++;
			return node._slot;
		}
		var first, last;
		children.forEach( function ( c ) {
			var s = assignSlots( c );
			if ( first === undefined ) { first = s; }
			last = s;
		} );
		node._slot = ( first + last ) / 2;
		return node._slot;
	}

	/* Pass 2: draw boxes and connectors recursively */
	function hRenderNode( lyrLines, lyrBoxes, node, gen, settings, people ) {
		if ( ! node ) { return; }

		var personId = node.personId;
		var person   = people[ personId ] || null;

		var bx = MARGIN_X + gen * H_LEVEL;
		var by = MARGIN_Y + node._slot * V_SLOT;

		hDrawBox( lyrBoxes, person, bx, by, settings, personId );

		// ── Spouse box ────────────────────────────────────────────────────────
		if ( settings.showSpouse && node.spouseId ) {
			var spouseY = by + BOX_H + 10;  // directly below person box
			// Marriage line - short vertical connector
			var lnX = bx + BOX_W / 2;
			var mlEl = el( 'line', { x1: lnX, y1: by + BOX_H, x2: lnX, y2: spouseY,
				stroke: hC_LINE, 'stroke-width': hLINE_W, 'stroke-dasharray': '3 2' } );
			lyrLines.appendChild( mlEl );
			hDrawBox( lyrBoxes, people[ node.spouseId ] || null, bx, spouseY, settings, node.spouseId );
		}

		var children = node.children || [];
		children.forEach( function ( child ) {
			hRenderNode( lyrLines, lyrBoxes, child, gen + 1, settings, people );

			// Connector: midpoint of person+spouse pair → child
			var pairH   = ( settings.showSpouse && node.spouseId ) ? BOX_H * 2 + 10 : BOX_H;
			var parentMidY = by + pairH / 2;
			var childMidY  = MARGIN_Y + child._slot * V_SLOT + BOX_H / 2;
			var parentRightX = bx + BOX_W;
			var childLeftX   = MARGIN_X + ( gen + 1 ) * H_LEVEL;
			var midX         = parentRightX + ( H_LEVEL - BOX_W ) / 2;

			var path = el( 'path', {
				d: 'M' + parentRightX + ' ' + parentMidY +
				   ' H' + midX +
				   ' V' + childMidY +
				   ' H' + childLeftX,
				fill:         'none',
				stroke:       hC_LINE,
				'stroke-width': hLINE_W,
			} );
			lyrLines.insertBefore( path, lyrLines.firstChild );
		} );
	}

	/* Calculate total SVG dimensions from the laid-out tree */
	function calcDimensions( node, gen ) {
		if ( ! node ) { return { maxGen: 0, maxSlot: 0 }; }
		var r = { maxGen: gen, maxSlot: node._slot };
		( node.children || [] ).forEach( function ( c ) {
			var cr = calcDimensions( c, gen + 1 );
			if ( cr.maxGen > r.maxGen ) { r.maxGen = cr.maxGen; }
			if ( cr.maxSlot > r.maxSlot ) { r.maxSlot = cr.maxSlot; }
		} );
		return r;
	}

	/* ── Public API ─────────────────────────────────────────────────────── */
	window.APFT = window.APFT || {};

	window.APFT.renderSvgChartHorizontal = function ( containerId, data ) {
		var container = document.getElementById( containerId );
		if ( ! container || ! data || ! data.tree ) { return; }

		var tree     = data.tree;
		var people   = data.people   || {};
		var settings = data.settings || {};
		var _hA    = ( settings && settings.appearance ) || {};
		/* Debug: uncomment to inspect appearance data in browser console
		console.log( 'APFT horizontal appearance:', JSON.stringify( _hA ) ); */
		hC_BOX_BD  = _hA.boxBorder  || '#c8c4ba';
		hC_BOX_BG  = _hA.boxBg     || '#FFFFFF';
		hC_TEXT    = _hA.nameColor  || '#1A1A18';
		hC_DATE    = _hA.dateColor  || '#555555';
		hC_LINE    = _hA.lineColor  || '#b0aa9f';
		hBOX_RX    = ( _hA.boxRadius  !== undefined ) ? _hA.boxRadius  : 4;
		hBOX_BW    = ( _hA.boxBorderW !== undefined ) ? _hA.boxBorderW : 1;
		hLINE_W    = ( _hA.lineW      !== undefined ) ? _hA.lineW      : 1;
		hGM_COL    = _hA.genderM    || '#5b8fcf';
		hGF_COL    = _hA.genderF    || '#c96a8a';

		// Expand slot height to accommodate spouse boxes below each person
		if ( settings.showSpouse ) { V_SLOT = BOX_H * 2 + 28; } else { V_SLOT = BOX_H + 22; }

		// Layout pass 1: assign slots
		slotCounter = 0;
		assignSlots( tree );

		// Calculate SVG dimensions
		var dims   = calcDimensions( tree, 0 );
		var svgW   = MARGIN_X + ( dims.maxGen + 1 ) * H_LEVEL + MARGIN_X;
		var svgH   = MARGIN_Y + Math.ceil( dims.maxSlot + 1 ) * V_SLOT + MARGIN_Y;

		var svg = el( 'svg', {
			width:   svgW,
			height:  svgH,
			viewBox: '0 0 ' + svgW + ' ' + svgH,
			xmlns:   'http://www.w3.org/2000/svg',
		} );
		svg.style.cssText = 'width:' + svgW + 'px;height:' + svgH + 'px;max-width:none !important;max-height:none !important;display:block;';

		var lyrLines = el( 'g', { 'class': 'apft-lines' } );
		var lyrBoxes = el( 'g', { 'class': 'apft-boxes' } );

		// Layout pass 2: draw
		hRenderNode( lyrLines, lyrBoxes, tree, 0, settings, people );

		svg.appendChild( lyrLines );
		svg.appendChild( lyrBoxes );

		container.innerHTML = '';
		container.appendChild( svg );
	};
} )();

/* ═══════════════════════════════════════════════════════════════════════════
   ANCESTOR - HORIZONTAL CHART  (type 42)
   Mirror of the pedigree chart: root on the RIGHT, ancestors branch LEFT.
   Same data structure as the pedigree renderer; same box/connector drawing;
   layout columns are reversed so col 0 (root) sits at the maximum x.
   ═══════════════════════════════════════════════════════════════════════════ */
( function () {
	'use strict';

	/* ── Constants ──────────────────────────────────────────────────────── */
	var AH_BOX_W   = 200;
	var AH_BOX_H   = 80;
	var AH_COL_GAP = 60;
	var AH_ROW_GAP = 20;

	/* ── Appearance vars (mutated per render) ───────────────────────────── */
	var ahC_LINE = '#9B9E9C'; var ahC_BOX = '#FFFFFF'; var ahC_BD = '#C8C4BA';
	var ahC_NAME = '#C4831A'; var ahC_DATE = '#6B6E6C';
	var ahBOX_RX = 4; var ahBOX_BW = 1; var ahLINE_W = 1;
	var ahGM_COL = '#5b8fcf'; var ahGF_COL = '#c96a8a';

	var NS = 'http://www.w3.org/2000/svg';

	function el( tag, attrs ) {
		var e = document.createElementNS( NS, tag );
		if ( attrs ) {
			Object.keys( attrs ).forEach( function ( k ) { e.setAttribute( k, attrs[ k ] ); } );
		}
		return e;
	}

	/* ── Tree depth ─────────────────────────────────────────────────────── */
	function maxDepth( node ) {
		if ( ! node ) { return 0; }
		return 1 + Math.max( maxDepth( node.father ), maxDepth( node.mother ) );
	}

	/* ── Layout: col 0 = root (rightmost), higher cols go LEFT ─────────── */
	function layoutNode( node, col, totalCols, yTop, ySlot ) {
		/* x position: deeper ancestors are further LEFT */
		node.px = ( totalCols - 1 - col ) * ( AH_BOX_W + AH_COL_GAP );
		node.py = yTop + ySlot / 2 - AH_BOX_H / 2;

		if ( node.father ) { layoutNode( node.father, col + 1, totalCols, yTop,             ySlot / 2 ); }
		if ( node.mother ) { layoutNode( node.mother, col + 1, totalCols, yTop + ySlot / 2, ySlot / 2 ); }
	}

	/* ── Bounds ─────────────────────────────────────────────────────────── */
	function ahBounds( node, b ) {
		b.x1 = Math.min( b.x1, node.px );
		b.x2 = Math.max( b.x2, node.px + AH_BOX_W );
		b.y1 = Math.min( b.y1, node.py );
		b.y2 = Math.max( b.y2, node.py + AH_BOX_H );
		if ( node.father ) { ahBounds( node.father, b ); }
		if ( node.mother ) { ahBounds( node.mother, b ); }
	}

	/* ── Person box (same structure as pedigree pBox) ───────────────────── */
	function ahBox( lyr, person, x, y, showPhoto ) {
		var g = el( 'g', { 'class': 'apft-node' } );

		g.appendChild( el( 'rect', {
			x: x, y: y, width: AH_BOX_W, height: AH_BOX_H,
			rx: ahBOX_RX, fill: ahC_BOX, stroke: ahC_BD, 'stroke-width': ahBOX_BW
		} ) );

		var txtX = x + 8;

		if ( showPhoto && person && person.photo ) {
			var clipId = 'ahcp' + Math.random().toString( 36 ).slice( 2, 9 );
			var defs = el( 'defs' );
			var cp   = el( 'clipPath', { id: clipId } );
			cp.appendChild( el( 'rect', { x: x + 4, y: y + 4, width: 50, height: 50, rx: 2 } ) );
			defs.appendChild( cp );
			g.appendChild( defs );
			g.appendChild( el( 'image', {
				href: person.photo, x: x + 4, y: y + 4, width: 50, height: 50,
				'clip-path': 'url(#' + clipId + ')', preserveAspectRatio: 'xMidYMid slice'
			} ) );
			txtX = x + 60;
		}

		var maxTxtW = AH_BOX_W - ( txtX - x ) - 6;

		function ahTxt( text, ty, fill, size, bold ) {
			if ( ! text ) { return; }
			var t = el( 'text', {
				x: txtX, y: ty,
				fill:        fill || ahC_NAME,
				'font-size': size + 'px',
				'font-family': 'Inter, -apple-system, sans-serif',
				'font-weight': bold ? 600 : 400,
			} );
			t.style.cssText = 'overflow:hidden;';
			var tspan = el( 'tspan' );
			tspan.textContent = text;
			t.appendChild( tspan );
			g.appendChild( t );
		}

		if ( ! person ) {
			ahTxt( 'Unknown', y + 28, ahC_DATE, 11, false );
		} else {
			ahTxt( person.name,  y + 22, ahC_NAME, 12, true  );
			if ( person.birth ) { ahTxt( person.birth, y + 38, ahC_DATE, 11, false ); }
			if ( person.death ) { ahTxt( person.death, y + 52, ahC_DATE, 11, false ); }

			/* Gender strip on RIGHT edge (root side) of each box */
			var gc = person.gender === 'M' ? ahGM_COL : person.gender === 'F' ? ahGF_COL : null;
			if ( gc ) {
				g.appendChild( el( 'rect', {
					x: x + AH_BOX_W - 3, y: y, width: 3, height: AH_BOX_H,
					rx: ahBOX_RX, fill: gc
				} ) );
			}
		}

		lyr.appendChild( g );
	}

	/* ── Connectors: child LEFT edge connects to parent RIGHT edge ──────── */
	function ahConnectors( lyrLines, node, ox, oy ) {
		/* Left edge of the child box = the "output" side toward ancestors */
		var childLeftX = node.px + ox;
		var childCY    = node.py + oy + AH_BOX_H / 2;
		var midX       = childLeftX - AH_COL_GAP / 2;

		function drawBranch( parent ) {
			var parentRightX = parent.px + ox + AH_BOX_W;
			var parentCY     = parent.py + oy + AH_BOX_H / 2;

			/* Elbow: child left → midpoint → parent right */
			lyrLines.appendChild( el( 'line', {
				x1: childLeftX, y1: childCY, x2: midX, y2: childCY,
				stroke: ahC_LINE, 'stroke-width': ahLINE_W
			} ) );
			lyrLines.appendChild( el( 'line', {
				x1: midX, y1: childCY, x2: midX, y2: parentCY,
				stroke: ahC_LINE, 'stroke-width': ahLINE_W
			} ) );
			lyrLines.appendChild( el( 'line', {
				x1: midX, y1: parentCY, x2: parentRightX, y2: parentCY,
				stroke: ahC_LINE, 'stroke-width': ahLINE_W
			} ) );
			ahConnectors( lyrLines, parent, ox, oy );
		}

		if ( node.father ) { drawBranch( node.father ); }
		if ( node.mother ) { drawBranch( node.mother ); }
	}

	/* ── Recurse boxes ──────────────────────────────────────────────────── */
	function ahRenderBoxes( lyrBoxes, node, people, showPhoto, ox, oy ) {
		ahBox( lyrBoxes, people[ node.personId ] || null, node.px + ox, node.py + oy, showPhoto );
		if ( node.father ) { ahRenderBoxes( lyrBoxes, node.father, people, showPhoto, ox, oy ); }
		if ( node.mother ) { ahRenderBoxes( lyrBoxes, node.mother, people, showPhoto, ox, oy ); }
	}

	/* ── Public API ──────────────────────────────────────────────────────── */
	window.APFT = window.APFT || {};

	window.APFT.renderAncestorHorizontal = function ( containerId, data ) {
		var container = document.getElementById( containerId );
		if ( ! container || ! data || ! data.tree ) { return; }

		var tree     = data.tree;
		var people   = data.people   || {};
		var settings = data.settings || {};
		var _ahA     = ( settings && settings.appearance ) || {};

		ahC_LINE = _ahA.lineColor  || '#9B9E9C';
		ahC_BOX  = _ahA.boxBg     || '#FFFFFF';
		ahC_BD   = _ahA.boxBorder  || '#C8C4BA';
		ahC_NAME = _ahA.nameColor  || '#C4831A';
		ahC_DATE = _ahA.dateColor  || '#6B6E6C';
		ahBOX_RX = ( _ahA.boxRadius  !== undefined ) ? _ahA.boxRadius  : 4;
		ahBOX_BW = ( _ahA.boxBorderW !== undefined ) ? _ahA.boxBorderW : 1;
		ahLINE_W = ( _ahA.lineW      !== undefined ) ? _ahA.lineW      : 1;
		ahGM_COL = _ahA.genderM    || '#5b8fcf';
		ahGF_COL = _ahA.genderF    || '#c96a8a';

		/* 1 - Depth */
		var md     = maxDepth( tree );
		var slotH  = Math.max( AH_BOX_H + AH_ROW_GAP * 2, 100 );
		var totalH = Math.pow( 2, Math.max( md - 1, 0 ) ) * slotH;

		/* 2 - Layout */
		layoutNode( tree, 0, md, 0, totalH );

		/* 3 - Bounds */
		var b = { x1: Infinity, x2: -Infinity, y1: Infinity, y2: -Infinity };
		ahBounds( tree, b );

		var PAD  = 40;
		var svgW = ( b.x2 - b.x1 ) + PAD * 2;
		var svgH = ( b.y2 - b.y1 ) + PAD * 2;
		var ox   = PAD - b.x1;
		var oy   = PAD - b.y1;

		/* 4 - SVG */
		var svg = el( 'svg', {
			width: svgW, height: svgH,
			xmlns: NS, 'class': 'apft-tree-svg',
			style: 'display:block;max-width:none;max-height:none;'
		} );

		var lyrLines = el( 'g', { 'class': 'apft-connectors' } );
		var lyrBoxes = el( 'g', { 'class': 'apft-boxes' } );

		ahConnectors( lyrLines, tree, ox, oy );
		ahRenderBoxes( lyrBoxes, tree, people, settings.showThumb, ox, oy );

		svg.appendChild( lyrLines );
		svg.appendChild( lyrBoxes );

		container.innerHTML = '';
		container.appendChild( svg );
	};
} )();

/* ═══════════════════════════════════════════════════════════════════════════
   HOURGLASS CHART  (type 13)
   Root in centre · ancestors LEFT · descendants + spouses RIGHT.
   Supports multiple marriages via node.families[{spouseId, children}].
   ═══════════════════════════════════════════════════════════════════════════ */
( function () {
	'use strict';

	var BOX_W      = 180;
	var BOX_H      = 70;
	var COL_GAP    = 55;
	var ROW_GAP    = 14;
	var COUPLE_GAP = 6;

	var hgC_BOX  = '#FFFFFF'; var hgC_BD   = '#C8C4BA'; var hgC_LINE = '#9B9E9C';
	var hgC_NAME = '#C4831A'; var hgC_DATE = '#6B6E6C';
	var hgBOX_RX = 4;  var hgBOX_BW = 1;  var hgLINE_W = 1;
	var hgGM = '#5b8fcf'; var hgGF = '#c96a8a';

	var NS = 'http://www.w3.org/2000/svg';

	function el( tag, attrs ) {
		var e = document.createElementNS( NS, tag );
		if ( attrs ) { Object.keys( attrs ).forEach( function ( k ) { e.setAttribute( k, attrs[ k ] ); } ); }
		return e;
	}
	function ln( p, x1, y1, x2, y2 ) {
		p.appendChild( el( 'line', { x1: x1, y1: y1, x2: x2, y2: y2, stroke: hgC_LINE, 'stroke-width': hgLINE_W } ) );
	}

	/* ── Person box ─────────────────────────────────────────────────────── */
	function hgBox( lyr, person, x, y, showPhoto ) {
		var g = el( 'g', { 'class': 'apft-node' } );
		g.appendChild( el( 'rect', { x: x, y: y, width: BOX_W, height: BOX_H,
			rx: hgBOX_RX, fill: hgC_BOX, stroke: hgC_BD, 'stroke-width': hgBOX_BW } ) );
		var txtX = x + 8;
		if ( showPhoto && person && person.photo ) {
			var clipId = 'hgcp' + Math.random().toString( 36 ).slice( 2, 9 );
			var defs = el( 'defs' ); var cp = el( 'clipPath', { id: clipId } );
			cp.appendChild( el( 'rect', { x: x+4, y: y+4, width: 44, height: 44, rx: 2 } ) );
			defs.appendChild( cp ); g.appendChild( defs );
			g.appendChild( el( 'image', { href: person.photo, x: x+4, y: y+4, width: 44, height: 44,
				'clip-path': 'url(#' + clipId + ')', preserveAspectRatio: 'xMidYMid slice' } ) );
			txtX = x + 54;
		}
		if ( person ) {
			var maxCh = Math.floor( ( BOX_W - ( txtX - x ) - 6 ) / 6.5 );
			function txt( s, ty, fill, size, bold ) {
				if ( ! s ) { return; }
				var t = el( 'text', { x: txtX, y: ty, fill: fill, 'font-size': size || 12,
					'font-family': 'Inter,-apple-system,sans-serif', 'font-weight': bold ? 'bold' : 'normal' } );
				t.textContent = s.length > maxCh ? s.slice( 0, maxCh - 1 ) + '\u2026' : s;
				g.appendChild( t );
			}
			txt( person.name,  y + 20, hgC_NAME, 12, true  );
			txt( person.birth, y + 36, hgC_DATE, 10, false );
			txt( person.death, y + 50, hgC_DATE, 10, false );
			var gc = person.gender === 'M' ? hgGM : person.gender === 'F' ? hgGF : null;
			if ( gc ) { g.appendChild( el( 'rect', { x: x+BOX_W-3, y: y, width: 3, height: BOX_H, rx: hgBOX_RX, fill: gc } ) ); }
		}
		lyr.appendChild( g );
	}

	/* ── Collect all descendant personIds from the desc tree ─────────── */
	function hgCollectPersonIds( node, ids ) {
		if ( ! node ) { return; }
		ids[ node.personId ] = true;
		var fams = getFamilies( node, true );
		fams.forEach( function ( fam ) {
			fam.children.forEach( function ( child ) {
				hgCollectPersonIds( child, ids );
			} );
		} );
	}

	/* ── In-tree spouse box for hourglass (Amber dashed, same style as type 11) */
	function hgInTreeSpouseBox( lyr, person, x, y ) {
		var g = document.createElementNS( NS, 'g' );
		g.setAttribute( 'class', 'apft-node apft-in-tree-node' );
		var rect = document.createElementNS( NS, 'rect' );
		rect.setAttribute( 'x', x );          rect.setAttribute( 'y', y );
		rect.setAttribute( 'width', BOX_W );  rect.setAttribute( 'height', BOX_H );
		rect.setAttribute( 'rx', hgBOX_RX );
		rect.setAttribute( 'fill', '#FFFBF5' );
		rect.setAttribute( 'stroke', '#C4831A' );
		rect.setAttribute( 'stroke-width', 1 );
		rect.setAttribute( 'stroke-dasharray', '4 3' );
		g.appendChild( rect );
		var badge = document.createElementNS( NS, 'text' );
		badge.setAttribute( 'x', x + BOX_W - 6 ); badge.setAttribute( 'y', y + 14 );
		badge.setAttribute( 'text-anchor', 'end' );
		badge.setAttribute( 'fill', '#C4831A' );
		badge.setAttribute( 'font-size', 10 );
		badge.setAttribute( 'font-family', 'Inter,-apple-system,sans-serif' );
		badge.setAttribute( 'font-weight', 'bold' );
		badge.textContent = '\u2197'; // ↗
		g.appendChild( badge );
		if ( person ) {
			var maxCh = Math.floor( ( BOX_W - 14 ) / 6.5 );
			var nm    = person.name || '';
			var nameEl = document.createElementNS( NS, 'text' );
			nameEl.setAttribute( 'x', x + 8 ); nameEl.setAttribute( 'y', y + 20 );
			nameEl.setAttribute( 'fill', '#C4831A' );
			nameEl.setAttribute( 'font-size', 12 );
			nameEl.setAttribute( 'font-family', 'Inter,-apple-system,sans-serif' );
			nameEl.setAttribute( 'font-style', 'italic' );
			nameEl.textContent = nm.length > maxCh ? nm.slice( 0, maxCh - 1 ) + '\u2026' : nm;
			g.appendChild( nameEl );
			var dtStr = '';
			if ( person.birth ) { dtStr += person.birth; }
			if ( person.death ) { dtStr += ( dtStr ? ' \u2013 ' : '' ) + person.death; }
			if ( dtStr ) {
				var dtEl = document.createElementNS( NS, 'text' );
				dtEl.setAttribute( 'x', x + 8 ); dtEl.setAttribute( 'y', y + 36 );
				dtEl.setAttribute( 'fill', '#C4831A' );
				dtEl.setAttribute( 'font-size', 11 );
				dtEl.setAttribute( 'font-family', 'Inter,-apple-system,sans-serif' );
				dtEl.textContent = dtStr;
				g.appendChild( dtEl );
			}
			var lbl = document.createElementNS( NS, 'text' );
			lbl.setAttribute( 'x', x + 8 ); lbl.setAttribute( 'y', y + 55 );
			lbl.setAttribute( 'fill', '#C4831A' );
			lbl.setAttribute( 'font-size', 10 );
			lbl.setAttribute( 'font-family', 'Inter,-apple-system,sans-serif' );
			lbl.setAttribute( 'font-style', 'italic' );
			lbl.textContent = 'also in this chart';
			g.appendChild( lbl );
		}
		lyr.appendChild( g );
	}


	/**
	 * Draw a compact reference badge for a person appearing in a subsequent marriage.
	 * Shows person name in italic with a marriage-number badge, dashed border.
	 */
	function hgRefBox( lyr, person, x, y, marriageNum ) {
		var BOX_W_local = 180; // matches BOX_W in the hourglass constants
		var BOX_H_local = 70;
		var g = document.createElementNS( NS, 'g' );
		g.setAttribute( 'class', 'apft-node apft-ref-node' );
		var rect = document.createElementNS( NS, 'rect' );
		rect.setAttribute( 'x', x ); rect.setAttribute( 'y', y );
		rect.setAttribute( 'width', BOX_W_local ); rect.setAttribute( 'height', BOX_H_local );
		rect.setAttribute( 'rx', hgBOX_RX );
		rect.setAttribute( 'fill', '#FAFAF8' );
		rect.setAttribute( 'stroke', '#2F4A3F' );
		rect.setAttribute( 'stroke-width', 1 );
		rect.setAttribute( 'stroke-dasharray', '5 3' );
		g.appendChild( rect );
		var badge = document.createElementNS( NS, 'text' );
		badge.setAttribute( 'x', x + BOX_W_local - 6 ); badge.setAttribute( 'y', y + 14 );
		badge.setAttribute( 'text-anchor', 'end' );
		badge.setAttribute( 'fill', '#2F4A3F' );
		badge.setAttribute( 'font-size', 10 );
		badge.setAttribute( 'font-family', 'Inter,-apple-system,sans-serif' );
		badge.setAttribute( 'font-weight', 'bold' );
		badge.textContent = 'M' + marriageNum;
		g.appendChild( badge );
		if ( person ) {
			var nameEl = document.createElementNS( NS, 'text' );
			nameEl.setAttribute( 'x', x + 8 ); nameEl.setAttribute( 'y', y + 32 );
			nameEl.setAttribute( 'fill', '#6B6E6C' );
			nameEl.setAttribute( 'font-size', 12 );
			nameEl.setAttribute( 'font-family', 'Inter,-apple-system,sans-serif' );
			nameEl.setAttribute( 'font-style', 'italic' );
			var maxCh = Math.floor( ( BOX_W_local - 14 ) / 6.5 );
			var nm    = person.name || '';
			nameEl.textContent = nm.length > maxCh ? nm.slice( 0, maxCh - 1 ) + '…' : nm;
			g.appendChild( nameEl );
		}
		lyr.appendChild( g );
	}

	function hgMarriage( lyrM, x, personBottom, spouseTop ) {
		var midX = x + BOX_W / 2;
		var midY = ( personBottom + spouseTop ) / 2;
		ln( lyrM, midX, personBottom, midX, spouseTop );
		ln( lyrM, midX - 6, midY, midX + 6, midY );
	}

	/* ══ ANCESTOR SIDE ══════════════════════════════════════════════════════ */

	function ancDepth( n ) { return n ? 1 + Math.max( ancDepth( n.father ), ancDepth( n.mother ) ) : 0; }

	function ancLayout( n, col, yTop, ySlot ) {
		n.hgX = -( col * ( BOX_W + COL_GAP ) );
		n.hgY = yTop + ySlot / 2 - BOX_H / 2;
		if ( n.father ) { ancLayout( n.father, col + 1, yTop,             ySlot / 2 ); }
		if ( n.mother ) { ancLayout( n.mother, col + 1, yTop + ySlot / 2, ySlot / 2 ); }
	}

	function ancBounds( n, b ) {
		b.x1 = Math.min( b.x1, n.hgX );
		b.y1 = Math.min( b.y1, n.hgY );
		b.y2 = Math.max( b.y2, n.hgY + BOX_H );
		if ( n.father ) { ancBounds( n.father, b ); }
		if ( n.mother ) { ancBounds( n.mother, b ); }
	}

	function ancConnectors( lyr, n, ox, oy ) {
		if ( ! n.father && ! n.mother ) { return; }
		var cx = n.hgX + ox, cy = n.hgY + oy + BOX_H / 2, mid = cx - COL_GAP / 2;
		ln( lyr, cx, cy, mid, cy );
		var topY = cy, botY = cy;
		if ( n.father ) {
			var fY = n.father.hgY + oy + BOX_H / 2;
			topY = Math.min( topY, fY );
			ln( lyr, mid, fY, n.father.hgX + ox + BOX_W, fY );
			ancConnectors( lyr, n.father, ox, oy );
		}
		if ( n.mother ) {
			var mY = n.mother.hgY + oy + BOX_H / 2;
			botY = Math.max( botY, mY );
			ln( lyr, mid, mY, n.mother.hgX + ox + BOX_W, mY );
			ancConnectors( lyr, n.mother, ox, oy );
		}
		ln( lyr, mid, topY, mid, botY );
	}

	function ancBoxes( lyr, n, people, showPhoto, ox, oy, skipRoot ) {
		if ( ! skipRoot ) { hgBox( lyr, people[ n.personId ] || null, n.hgX + ox, n.hgY + oy, showPhoto ); }
		if ( n.father ) { ancBoxes( lyr, n.father, people, showPhoto, ox, oy, false ); }
		if ( n.mother ) { ancBoxes( lyr, n.mother, people, showPhoto, ox, oy, false ); }
	}

	/* ══ DESCENDANT SIDE ════════════════════════════════════════════════════
	   Each node may have multiple families [{spouseId, children}].
	   Each family is a stacked "couple unit". Children branch from the
	   couple midpoint and are centered within the family's slot range.      */

	/* Get families array; fall back to legacy spouseId/children shape */
	function getFamilies( n, showSpouse ) {
		if ( n.families && n.families.length > 0 ) {
			return showSpouse ? n.families : n.families.map( function ( f ) {
				return { spouseId: null, children: f.children };
			} );
		}
		return [ { spouseId: showSpouse ? n.spouseId : null, children: n.children || [] } ];
	}

	/* Slots needed for one family (spouse optional + its children) */
	function familySlots( fam, showSpouse ) {
		var ownH     = ( showSpouse && fam.spouseId ) ? 2 : 1;
		var childH   = fam.children.reduce( function ( s, c ) { return s + nodeSlots( c, showSpouse ); }, 0 );
		return Math.max( ownH, childH || 1 );
	}

	/* Total slots for a node (sum of all its families) */
	function nodeSlots( n, showSpouse ) {
		return getFamilies( n, showSpouse ).reduce( function ( s, f ) {
			return s + familySlots( f, showSpouse );
		}, 0 );
	}

	/* Layout a single family within its slot range; assigns hgX/hgY/hgSpouseY on the
	   node only for the FIRST family - subsequent families handled by descLayout.    */
	function layoutFamily( n, fam, famIdx, gen, slotStart, slotCount, slotH, showSpouse ) {
		/* Person position: center of slot range */
		var midY     = ( slotStart + slotCount / 2 ) * slotH;
		var hasSpouse = showSpouse && fam.spouseId;
		var personY, spouseY;

		if ( hasSpouse ) {
			var coupH = 2 * BOX_H + COUPLE_GAP;
			personY = midY - coupH / 2;
			spouseY = personY + BOX_H + COUPLE_GAP;
		} else {
			personY = midY - BOX_H / 2;
			spouseY = null;
		}

		/* Store on node for first family; extra families stored in fam directly */
		if ( famIdx === 0 ) {
			n.hgX      = gen * ( BOX_W + COL_GAP );
			n.hgY      = personY;
			n.hgSpouseY = spouseY;
		}
		fam.hgPersonY = personY;
		fam.hgSpouseY = spouseY;
		fam.hgX       = gen * ( BOX_W + COL_GAP );
		fam.hgCoupleY = hasSpouse ? ( personY + BOX_H / 2 + spouseY + BOX_H / 2 ) / 2 : personY + BOX_H / 2;

		/* Position children, centered within the family slot range */
		if ( fam.children.length > 0 ) {
			var childTotalSlots = fam.children.reduce( function ( s, c ) {
				return s + nodeSlots( c, showSpouse );
			}, 0 );
			/* Center children within parent slot */
			var childrenStart = slotStart + ( slotCount - childTotalSlots ) / 2;
			var cs = childrenStart;
			fam.children.forEach( function ( child ) {
				var ns = nodeSlots( child, showSpouse );
				descLayout( child, gen + 1, cs, ns, slotH, showSpouse );
				cs += ns;
			} );
		}
	}

	/* Assign layout positions to a descendant node and all below */
	function descLayout( n, gen, slotStart, slotCount, slotH, showSpouse ) {
		var families = getFamilies( n, showSpouse );
		var famSlotStart = slotStart;
		families.forEach( function ( fam, fi ) {
			var fs = familySlots( fam, showSpouse );
			layoutFamily( n, fam, fi, gen, famSlotStart, fs, slotH, showSpouse );
			famSlotStart += fs;
		} );
	}

	function descBounds( n, b, showSpouse ) {
		var families = getFamilies( n, showSpouse );
		families.forEach( function ( fam ) {
			b.x2 = Math.max( b.x2, fam.hgX + BOX_W );
			b.y1 = Math.min( b.y1, fam.hgPersonY );
			var bottom = fam.hgSpouseY !== null && fam.hgSpouseY !== undefined
				? fam.hgSpouseY + BOX_H : fam.hgPersonY + BOX_H;
			b.y2 = Math.max( b.y2, bottom );
			fam.children.forEach( function ( c ) { descBounds( c, b, showSpouse ); } );
		} );
	}

	/* Draw connectors for all families of a node (not for the root - handled separately) */
	function descConnectors( lyr, n, ox, oy, showSpouse ) {
		var families = getFamilies( n, showSpouse );
		families.forEach( function ( fam ) {
			if ( ! fam.children || fam.children.length === 0 ) { return; }
			var prx  = fam.hgX + ox + BOX_W;
			var pcy  = fam.hgCoupleY + oy;
			var mid  = prx + COL_GAP / 2;
			ln( lyr, prx, pcy, mid, pcy );
			var topY = Infinity, botY = -Infinity;
			fam.children.forEach( function ( child ) {
				var cy = child.hgY + oy + BOX_H / 2;
				topY = Math.min( topY, cy ); botY = Math.max( botY, cy );
				ln( lyr, mid, cy, child.hgX + ox, cy );
				descConnectors( lyr, child, ox, oy, showSpouse );
			} );
			/* Extend spine to include parent connector Y so the path is always
			   joined, even when the child's person box is offset by their own
			   spouse (which shifts personY away from the slot midpoint). */
			topY = Math.min( topY, pcy );
			botY = Math.max( botY, pcy );
			ln( lyr, mid, topY, mid, botY );
		} );
	}

	/* Draw boxes and marriage lines for all families of a node */
	function descBoxes( lyr, lyrM, n, people, showPhoto, ox, oy, skipPerson, showSpouse, nodeIds ) {
		var families = getFamilies( n, showSpouse );

		/* ── Same-person dashed connector between marriage boxes ─────────── */
		/* Runs 8px to the LEFT of the column so it is not hidden by spouse boxes */
		if ( ! skipPerson && families.length > 1 ) {
			var prevBottomY = null;
			var connX       = null;
			families.forEach( function ( fam, fi ) {
				if ( fi === 0 ) {
					prevBottomY = fam.hgPersonY + oy + BOX_H;
					connX       = fam.hgX + ox - 8; // left of person column
				} else if ( prevBottomY !== null ) {
					var dashLine = document.createElementNS( NS, 'line' );
					dashLine.setAttribute( 'x1', connX );
					dashLine.setAttribute( 'y1', prevBottomY );
					dashLine.setAttribute( 'x2', connX );
					dashLine.setAttribute( 'y2', fam.hgPersonY + oy );
					dashLine.setAttribute( 'stroke', '#2F4A3F' );
					dashLine.setAttribute( 'stroke-width', 1.5 );
					dashLine.setAttribute( 'stroke-dasharray', '6 4' );
					lyrM.appendChild( dashLine );
					prevBottomY = fam.hgPersonY + oy + BOX_H;
				}
			} );
		}

		families.forEach( function ( fam, fi ) {
			if ( ! skipPerson ) {
				if ( fi === 0 ) {
					/* First marriage: full person box */
					hgBox( lyr, people[ n.personId ] || null, fam.hgX + ox, fam.hgPersonY + oy, showPhoto );
				} else {
					/* Subsequent marriages: compact reference badge so person appears only once */
					hgRefBox( lyr, people[ n.personId ] || null, fam.hgX + ox, fam.hgPersonY + oy, fi + 1 );
				}
				if ( fam.hgSpouseY !== null && fam.hgSpouseY !== undefined && fam.spouseId ) {
					if ( nodeIds && nodeIds[ fam.spouseId ] ) {
						hgInTreeSpouseBox( lyr, people[ fam.spouseId ] || null, fam.hgX + ox, fam.hgSpouseY + oy );
					} else {
						hgBox( lyr, people[ fam.spouseId ] || null, fam.hgX + ox, fam.hgSpouseY + oy, showPhoto );
					}
					hgMarriage( lyrM, fam.hgX + ox, fam.hgPersonY + oy + BOX_H, fam.hgSpouseY + oy );
				}
			}
			fam.children.forEach( function ( c ) {
				descBoxes( lyr, lyrM, c, people, showPhoto, ox, oy, false, showSpouse, nodeIds );
			} );
		} );
	}

	/* ══ Public API ══════════════════════════════════════════════════════════ */
	window.APFT = window.APFT || {};

	window.APFT.renderHourglassChart = function ( containerId, data ) {
		var container = document.getElementById( containerId );
		if ( ! container ) { return; }

		var anc  = data.ancestorTree   || null;
		var desc = data.descendantTree || null;
		if ( ! anc && ! desc ) { return; }

		var people   = data.people   || {};
		var settings = data.settings || {};
		var _a       = ( settings && settings.appearance ) || {};

		hgC_BOX  = _a.boxBg     || '#FFFFFF';
		hgC_BD   = _a.boxBorder  || '#C8C4BA';
		hgC_LINE = _a.lineColor  || '#9B9E9C';
		hgC_NAME = _a.nameColor  || '#C4831A';
		hgC_DATE = _a.dateColor  || '#6B6E6C';
		hgBOX_RX = ( _a.boxRadius  !== undefined ) ? _a.boxRadius  : 4;
		hgBOX_BW = ( _a.boxBorderW !== undefined ) ? _a.boxBorderW : 1;
		hgLINE_W = ( _a.lineW      !== undefined ) ? _a.lineW      : 1;
		hgGM     = _a.genderM    || '#5b8fcf';
		hgGF     = _a.genderF    || '#c96a8a';

		var showPhoto  = !! settings.showThumb;
		var showSpouse = !! settings.showSpouse;
		var slotBase   = BOX_H + ROW_GAP;

		/* ── Heights ─── */
		var ancDepthN  = anc  ? Math.max( ancDepth( anc ) - 1, 0 ) : 0;
		var ancH       = Math.max( 1, Math.pow( 2, ancDepthN ) ) * slotBase;
		var totalSlots = desc ? Math.max( nodeSlots( desc, showSpouse ), 1 ) : 1;
		var descH      = totalSlots * slotBase;
		var overallH   = Math.max( ancH, descH );

		/* ── Ancestor layout ─── */
		if ( anc ) { ancLayout( anc, 0, 0, overallH ); }

		/* ── Descendant layout ─── */
		var slotH = overallH / totalSlots;
		if ( desc ) { descLayout( desc, 0, 0, totalSlots, slotH, showSpouse ); }

		/* ── Root position (keep at overallH/2 to align with ancestor centre) ─── */
		var rootId = anc ? anc.personId : ( desc ? desc.personId : null );
		var rootY  = overallH / 2 - BOX_H / 2;
		/* Root families for spouse display */
		var rootFamilies = ( desc && showSpouse ) ? getFamilies( desc, showSpouse ) : [];

		/* ── Bounds ─── */
		var b = { x1: 0, x2: BOX_W, y1: rootY, y2: rootY + BOX_H };
		if ( anc  ) { ancBounds( anc, b ); }
		if ( desc ) { descBounds( desc, b, showSpouse ); }
		/* Root families may extend below rootY */
		rootFamilies.forEach( function ( fam ) {
			if ( fam.spouseId ) {
				b.y2 = Math.max( b.y2, rootY + BOX_H + COUPLE_GAP + BOX_H );
			}
		} );

		/* ── SVG setup ─── */
		var PAD  = 40;
		var svgW = ( b.x2 - b.x1 ) + PAD * 2;
		var svgH = ( b.y2 - b.y1 ) + PAD * 2;
		var ox   = PAD - b.x1;
		var oy   = PAD - b.y1;

		var svg     = el( 'svg', { width: svgW, height: svgH, xmlns: NS,
			'class': 'apft-tree-svg', style: 'display:block;max-width:none;max-height:none;' } );
		var lyrLines   = el( 'g', { 'class': 'apft-connectors' } );
		var lyrMarriage = el( 'g', { 'class': 'apft-marriage'   } );
		var lyrBoxes   = el( 'g', { 'class': 'apft-boxes'       } );

		/* ── Ancestor connectors and boxes ─── */
		if ( anc ) { ancConnectors( lyrLines, anc, ox, oy ); }
		if ( anc ) { ancBoxes( lyrBoxes, anc, people, showPhoto, ox, oy, true ); }

		/* ── Root → first-gen connector (use actual rootY for alignment) ─── */
		if ( desc && desc.families ) {
			var famSlot = 0;
			desc.families.forEach( function ( fam ) {
				/* Couple midpoint using actual rootY */
				var rootCY;
				if ( showSpouse && fam.spouseId ) {
					var personCy = rootY + BOX_H / 2;
					var rSY      = rootY + BOX_H + COUPLE_GAP;
					var spouseCy = rSY + BOX_H / 2;
					rootCY = ( personCy + spouseCy ) / 2;
				} else {
					rootCY = rootY + BOX_H / 2;
				}
				if ( fam.children && fam.children.length > 0 ) {
					var prx = ox + BOX_W;
					var mid = prx + COL_GAP / 2;
					ln( lyrLines, prx, rootCY + oy, mid, rootCY + oy );
					var topY = Infinity, botY = -Infinity;
					fam.children.forEach( function ( child ) {
						var cy = child.hgY + oy + BOX_H / 2;
						topY = Math.min( topY, cy ); botY = Math.max( botY, cy );
						ln( lyrLines, mid, cy, child.hgX + ox, cy );
						descConnectors( lyrLines, child, ox, oy, showSpouse );
					} );
					ln( lyrLines, mid, topY, mid, botY );
				}
				famSlot++;
			} );
		} else if ( desc ) {
			/* Legacy fallback */
			descConnectors( lyrLines, desc, ox, oy, showSpouse );
		}

		/* ── Descendant boxes (skip root person) ─── */
		if ( desc ) { var hgNodeIds = {};
			hgCollectPersonIds( desc, hgNodeIds );
			descBoxes( lyrBoxes, lyrMarriage, desc, people, showPhoto, ox, oy, true, showSpouse, hgNodeIds ); }

		/* ── Root box + spouses ─── */
		if ( rootId !== null ) {
			hgBox( lyrBoxes, people[ rootId ] || null, ox, rootY + oy, showPhoto );
			if ( showSpouse ) {
				var curSpouseY = rootY + BOX_H + COUPLE_GAP;
				rootFamilies.forEach( function ( fam ) {
					if ( fam.spouseId ) {
						hgBox( lyrBoxes, people[ fam.spouseId ] || null, ox, curSpouseY + oy, showPhoto );
						hgMarriage( lyrMarriage, ox, curSpouseY - COUPLE_GAP + oy, curSpouseY + oy );
						/* For a second spouse, stack below the first */
						curSpouseY += BOX_H + COUPLE_GAP * 2;
					}
				} );
			}
		}

		svg.appendChild( lyrLines   );
		svg.appendChild( lyrMarriage );
		svg.appendChild( lyrBoxes   );
		container.innerHTML = '';
		container.appendChild( svg );
	};
} )();

/**
 * Ancestor Vertical chart renderer — B1, Pro Plus.
 *
 * Subject at the top, parents on the row below (father left, mother right),
 * grandparents on the row below that, and so on.  Each generation occupies
 * its own row; the chart grows wider with each generation.
 *
 * Uses the same father/mother node tree as renderPedigreeChart.
 */
( function () {
	'use strict';

	var NS      = 'http://www.w3.org/2000/svg';
	var AV_W    = 180;
	var AV_H    = 68;
	var AV_RG   = 56;
	var AV_CONN = 20;

	var avC_LINE = '#9B9E9C'; var avC_BOX  = '#FFFFFF'; var avC_BD  = '#C8C4BA';
	var avC_NAME = '#C4831A'; var avC_DATE = '#6B6E6C';
	var avBOX_RX = 4; var avBOX_BW = 1; var avLINE_W = 1;
	var avGM_COL = '#5b8fcf'; var avGF_COL = '#c96a8a';

	function avEl( tag, attrs ) {
		var e = document.createElementNS( NS, tag );
		if ( attrs ) { Object.keys( attrs ).forEach( function ( k ) { e.setAttribute( k, attrs[ k ] ); } ); }
		return e;
	}

	function avLine( p, x1, y1, x2, y2 ) {
		p.appendChild( avEl( 'line', { x1: x1, y1: y1, x2: x2, y2: y2, stroke: avC_LINE, 'stroke-width': avLINE_W } ) );
	}

	function avMaxDepth( node ) {
		if ( ! node ) { return 0; }
		return 1 + Math.max( avMaxDepth( node.father ), avMaxDepth( node.mother ) );
	}

	/* maxRows = avMaxDepth(root); passed in so each node knows its flipped Y position */
	function avLayout( node, row, xLeft, xSlot, maxRows ) {
		node.px = xLeft + ( xSlot - AV_W ) / 2;
		node.py = ( maxRows - 1 - row ) * ( AV_H + AV_RG );  /* subject at bottom, ancestors upward */
		if ( node.father ) { avLayout( node.father, row + 1, xLeft,             xSlot / 2, maxRows ); }
		if ( node.mother ) { avLayout( node.mother, row + 1, xLeft + xSlot / 2, xSlot / 2, maxRows ); }
	}

	function avBox( lyr, person, x, y, showPhoto, settings ) {
		var g = avEl( 'g', { 'class': 'apft-node' } );
		var sexColor = '';
		if ( person && settings && settings.showGender ) {
			if ( person.sex === 'M' ) { sexColor = avGM_COL; }
			else if ( person.sex === 'F' ) { sexColor = avGF_COL; }
		}
		g.appendChild( avEl( 'rect', {
			x: x, y: y, width: AV_W, height: AV_H,
			rx: avBOX_RX, fill: avC_BOX, stroke: sexColor || avC_BD, 'stroke-width': avBOX_BW
		} ) );
		var txtX = x + 8;
		if ( showPhoto ) {
			if ( person && person.photo ) {
				var clipId = 'avcp' + Math.random().toString( 36 ).slice( 2, 9 );
				var defs = avEl( 'defs' );
				var cp   = avEl( 'clipPath', { id: clipId } );
				cp.appendChild( avEl( 'rect', { x: x + 4, y: y + 4, width: 44, height: 44, rx: 2 } ) );
				defs.appendChild( cp );
				g.appendChild( defs );
				g.appendChild( avEl( 'image', { href: person.photo, x: x + 4, y: y + 4, width: 44, height: 44, preserveAspectRatio: 'xMidYMid slice', 'clip-path': 'url(#' + clipId + ')' } ) );
			} else {
				g.appendChild( avEl( 'rect',    { x: x + 4, y: y + 4, width: 44, height: 44, rx: 2, fill: '#D1D3D4' } ) );
				g.appendChild( avEl( 'circle',  { cx: x + 26, cy: y + 20, r: 10, fill: '#b0b3b5' } ) );
				g.appendChild( avEl( 'ellipse', { cx: x + 26, cy: y + 52, rx: 14, ry: 10, fill: '#b0b3b5' } ) );
			}
			txtX = x + 54;
		}
		if ( person ) {
			var mxW = AV_W - ( txtX - x ) - 6;
			function avTxt( text, ty, fill, sz, bold ) {
				var maxCh = Math.floor( mxW / ( sz ? sz * 0.55 : 6.5 ) );
				var t = avEl( 'text', { x: txtX, y: ty, fill: fill, 'font-size': sz || 12, 'font-family': 'Inter,-apple-system,sans-serif', 'font-weight': bold ? 'bold' : 'normal' } );
				t.textContent = text && text.length > maxCh ? text.slice( 0, maxCh - 1 ) + '\u2026' : ( text || '' );
				g.appendChild( t );
			}
			avTxt( person.name,  y + 20, avC_NAME, 12, true );
			if ( person.birth ) { avTxt( person.birth, y + 36, avC_DATE, 11, false ); }
			if ( person.death ) { avTxt( person.death, y + 52, avC_DATE, 11, false ); }
			if ( settings && settings.showProfileLink && person.profileUrl ) {
				var bx = x + AV_W - 28; var by = y + AV_H - 18;
				var pa = avEl( 'a', { href: person.profileUrl } );
				pa.appendChild( avEl( 'rect', { x: bx, y: by, width: 24, height: 14, rx: 2, fill: '#2F4A3F', opacity: '0.85' } ) );
				var pt = avEl( 'text', { x: bx + 12, y: by + 10, fill: '#fff', 'font-size': 9, 'font-family': 'Inter,sans-serif', 'text-anchor': 'middle' } );
				pt.textContent = 'Profile';
				pa.appendChild( pt );
				g.appendChild( pa );
			}
		}
		lyr.appendChild( g );
	}

	/*
	 * T-junction connectors: stub from child bottom → horizontal bar at
	 * junction → vertical drops to each parent's top centre.
	 */
	/*
	 * Connectors flow UPWARD: stub from child box TOP up to junction,
	 * horizontal bar at junction, then drops to each parent box BOTTOM.
	 * (Parents are positioned above the child in the flipped layout.)
	 */
	function avConnectors( lyrLines, node, ox, oy ) {
		if ( ! node.father && ! node.mother ) { return; }
		var childCX  = node.px + ox + AV_W / 2;
		var childTop = node.py + oy;                   /* top edge of child box */
		var juncY    = childTop - AV_CONN;             /* junction above child */
		avLine( lyrLines, childCX, childTop, childCX, juncY );
		var leftX = childCX; var rightX = childCX;
		if ( node.father ) {
			var fCX    = node.father.px + ox + AV_W / 2;
			var fBot   = node.father.py + oy + AV_H;    /* bottom edge of father box */
			leftX = fCX;
			avLine( lyrLines, fCX, juncY, fCX, fBot );
			avConnectors( lyrLines, node.father, ox, oy );
		}
		if ( node.mother ) {
			var mCX    = node.mother.px + ox + AV_W / 2;
			var mBot   = node.mother.py + oy + AV_H;    /* bottom edge of mother box */
			rightX = mCX;
			avLine( lyrLines, mCX, juncY, mCX, mBot );
			avConnectors( lyrLines, node.mother, ox, oy );
		}
		avLine( lyrLines, leftX, juncY, rightX, juncY );
	}

	function avRenderBoxes( lyrBoxes, node, people, showPhoto, settings, ox, oy ) {
		avBox( lyrBoxes, people[ node.personId ] || null, node.px + ox, node.py + oy, showPhoto, settings );
		if ( node.father ) { avRenderBoxes( lyrBoxes, node.father, people, showPhoto, settings, ox, oy ); }
		if ( node.mother ) { avRenderBoxes( lyrBoxes, node.mother, people, showPhoto, settings, ox, oy ); }
	}

	function avBounds( node, b ) {
		b.x1 = Math.min( b.x1, node.px ); b.x2 = Math.max( b.x2, node.px + AV_W );
		b.y2 = Math.max( b.y2, node.py + AV_H );
		if ( node.father ) { avBounds( node.father, b ); }
		if ( node.mother ) { avBounds( node.mother, b ); }
	}

	window.APFT = window.APFT || {};

	window.APFT.renderAncestorVertical = function ( containerId, data ) {
		var container = document.getElementById( containerId );
		if ( ! container || ! data || ! data.tree ) { return; }
		var tree     = data.tree;
		var people   = data.people   || {};
		var settings = data.settings || {};
		var _pA      = ( settings && settings.appearance ) || {};
		avC_LINE = _pA.lineColor || '#9B9E9C'; avC_BOX  = _pA.boxBg    || '#FFFFFF';
		avC_BD   = _pA.boxBorder || '#C8C4BA'; avC_NAME = _pA.nameColor || '#C4831A';
		avC_DATE = _pA.dateColor || '#6B6E6C';
		avBOX_RX = ( _pA.boxRadius  !== undefined ) ? _pA.boxRadius  : 4;
		avBOX_BW = ( _pA.boxBorderW !== undefined ) ? _pA.boxBorderW : 1;
		avLINE_W = ( _pA.lineW      !== undefined ) ? _pA.lineW      : 1;
		avGM_COL = _pA.genderM || '#5b8fcf'; avGF_COL = _pA.genderF || '#c96a8a';

		var md     = avMaxDepth( tree );
		var leaves = Math.max( 1, Math.pow( 2, md - 1 ) );
		var gap    = 8;
		var totalW = Math.max( leaves * ( AV_W + gap ) - gap, AV_W );
		avLayout( tree, 0, 0, totalW, md );

		var b = { x1: Infinity, x2: -Infinity, y2: -Infinity };
		avBounds( tree, b );

		var PAD  = 32;
		var svgW = ( b.x2 - b.x1 ) + PAD * 2;
		var svgH = b.y2 + AV_CONN + PAD * 2;
		var ox   = PAD - b.x1;
		var oy   = PAD;

		var svg = document.createElementNS( NS, 'svg' );
		svg.setAttribute( 'width', svgW ); svg.setAttribute( 'height', svgH );
		svg.setAttribute( 'xmlns', NS );   svg.setAttribute( 'class', 'apft-tree-svg' );
		svg.setAttribute( 'style', 'display:block;max-width:none;max-height:none;' );

		var lyrLines = document.createElementNS( NS, 'g' );
		lyrLines.setAttribute( 'class', 'apft-connectors' );
		var lyrBoxes = document.createElementNS( NS, 'g' );
		lyrBoxes.setAttribute( 'class', 'apft-boxes' );

		avConnectors( lyrLines, tree, ox, oy );
		avRenderBoxes( lyrBoxes, tree, people, settings.showThumb, settings, ox, oy );

		svg.appendChild( lyrLines );
		svg.appendChild( lyrBoxes );
		container.innerHTML = '';
		container.appendChild( svg );
	};

} )();

/**
 * Render any charts queued by wp_add_inline_script() calls from the shortcode.
 *
 * Each [APFTChart] shortcode calls wp_add_inline_script( handle,
 * 'window.apftChartQueue.push({...})', 'before' ) to queue its chart data.
 * Because position is 'before', WordPress outputs those inline pushes
 * immediately before this file's <script> tag, so the queue is fully
 * populated by the time this code runs. window.APFT render functions are
 * defined by the IIFE above in this same file.
 */
( function () {
	var queue = window.apftChartQueue || [];
	for ( var i = 0; i < queue.length; i++ ) {
		var item = queue[ i ];
		if ( ! item || ! item.id || ! item.data ) {
			continue;
		}
		// Hourglass uses ancestorTree/descendantTree rather than tree.
		if ( item.type !== 'hourglass' && ! item.data.tree ) {
			continue;
		}
		if ( item.type === 'pedigree' && window.APFT && window.APFT.renderPedigreeChart ) {
			window.APFT.renderPedigreeChart( item.id, item.data );
		} else if ( item.type === 'ancestor-vertical' && window.APFT && window.APFT.renderAncestorVertical ) {
			window.APFT.renderAncestorVertical( item.id, item.data );
		} else if ( item.type === 'ancestor-horizontal' && window.APFT && window.APFT.renderAncestorHorizontal ) {
			window.APFT.renderAncestorHorizontal( item.id, item.data );
		} else if ( item.type === 'hourglass' && window.APFT && window.APFT.renderHourglassChart ) {
			window.APFT.renderHourglassChart( item.id, item.data );
		} else if ( item.type === 'horizontal' && window.APFT && window.APFT.renderSvgChartHorizontal ) {
			window.APFT.renderSvgChartHorizontal( item.id, item.data );
		} else if ( window.APFT && window.APFT.renderSvgChart ) {
			window.APFT.renderSvgChart( item.id, item.data );
		}
		if ( typeof panzoom === 'function' ) {
			var container = document.getElementById( item.id );
			if ( container ) {
				panzoom( container, { onTouch: function () { return false; } } );
			}
		}
		// Create the floating controls panel — Pro minimum, gated per-tier inside apftAddControlPanel.
		if ( item.data.settings && item.data.settings.showControls
			&& ( item.data.settings.isPro || item.data.settings.isProPlus ) ) {
			apftAddControlPanel( item.id, item.data.settings );
		}
	}

	/**
	 * Create a floating control panel inside the chart viewport.
	 *
	 * @param {string} chartId   ID of the chart container div.
	 * @param {object} settings  Chart settings object from PHP.
	 */
	function apftAddControlPanel( chartId, settings ) {
		var chartEl = document.getElementById( chartId );
		if ( ! chartEl ) { return; }
		var viewport = chartEl.closest( '.apft-chart-viewport' );
		if ( ! viewport ) { return; }

		var pageUrl     = ( settings.pageUrl || window.location.href ).split( '?' )[0];
		var currentGen  = settings.currentGen  || 0;
		var rootOverride = settings.rootOverride || 0;

		// ── Panel wrapper ────────────────────────────────────────────────────
		var panel = document.createElement( 'div' );
		panel.className = 'apft-ctrl-panel';

		// ── Toggle button ────────────────────────────────────────────────────
		var toggle = document.createElement( 'button' );
		toggle.className  = 'apft-ctrl-toggle';
		toggle.title      = 'Chart controls';
		toggle.innerHTML  = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="16" cy="6" r="2" fill="currentColor" stroke="none"/><circle cx="8" cy="12" r="2" fill="currentColor" stroke="none"/><circle cx="16" cy="18" r="2" fill="currentColor" stroke="none"/></svg>';

		// ── Panel body ───────────────────────────────────────────────────────
		var body = document.createElement( 'div' );
		body.className = 'apft-ctrl-body apft-ctrl-hidden';

		// -- Generations section (Pro) --
		var genSection = null;
		if ( settings.showGenControl !== false ) {
		genSection = document.createElement( 'div' );
		genSection.className = 'apft-ctrl-section';
		var genLabel = document.createElement( 'label' );
		genLabel.textContent = 'Generations';
		var genSelect = document.createElement( 'select' );
		genSelect.className = 'apft-ctrl-select';
		var genOptions = [ [0,'All'], [2,'2'], [3,'3'], [4,'4'], [5,'5'], [6,'6'], [7,'7'], [8,'8'] ];
		for ( var g = 0; g < genOptions.length; g++ ) {
			var opt = document.createElement( 'option' );
			opt.value = genOptions[g][0];
			opt.textContent = genOptions[g][1];
			if ( genOptions[g][0] === currentGen ) { opt.selected = true; }
			genSelect.appendChild( opt );
		}
		genSelect.addEventListener( 'change', function () {
			var gen  = parseInt( this.value, 10 );
			var params = [];
			if ( gen )         { params.push( 'apft_gen='  + gen ); }
			if ( rootOverride ) { params.push( 'apft_root=' + rootOverride ); }
			window.location.href = pageUrl + ( params.length ? '?' + params.join( '&' ) : '' );
		} );
		genSection.appendChild( genLabel );
		genSection.appendChild( genSelect );
		} // end showGenControl

		// -- Export section (Pro Plus) --
		var expSection = null;
		if ( settings.isProPlus && settings.showExportControl !== false ) {
		expSection = document.createElement( 'div' );
		expSection.className = 'apft-ctrl-section';
		var expLabel = document.createElement( 'label' );
		expLabel.textContent = 'Export';

		var pdfBtn = document.createElement( 'button' );
		pdfBtn.className = 'apft-ctrl-btn';
		pdfBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg> PDF';
		pdfBtn.addEventListener( 'click', function () {
			var svgEl = chartEl.querySelector( 'svg' );
			if ( ! svgEl ) { return; }

			// Clone the SVG so we can set explicit dimensions without affecting the live chart.
			var clone = svgEl.cloneNode( true );

			// Ensure the SVG fills the page correctly when printed.
			// Use the rendered bounding box if available, otherwise fall back to attributes.
			var bbox     = svgEl.getBoundingClientRect();
			var svgW     = Math.round( bbox.width  ) || parseInt( svgEl.getAttribute( 'width' ),  10 ) || 1200;
			var svgH     = Math.round( bbox.height ) || parseInt( svgEl.getAttribute( 'height' ), 10 ) || 800;
			clone.setAttribute( 'width',   svgW );
			clone.setAttribute( 'height',  svgH );
			clone.setAttribute( 'viewBox', '0 0 ' + svgW + ' ' + svgH );

			var svgStr = new XMLSerializer().serializeToString( clone );

			// Build print HTML. Blob URL gives the window proper origin context so
			// images from the WP site load correctly, unlike about:blank.
			var html =
				'<!DOCTYPE html><html><head><title>Family Tree</title>' +
				'<style>' +
				'*{margin:0;padding:0;box-sizing:border-box;}' +
				'body{background:#fff;}' +
				'svg{display:block;width:100%;height:auto;}' +
				'@media print{@page{size:landscape;margin:10mm;}}' +
				'</style></head><body>' +
				svgStr +
				'<script>' +
				'window.addEventListener("load",function(){' +
				'  window.print();' +
				'  window.addEventListener("afterprint",function(){ window.close(); });' +
				'});' +
				'<\/script>' +
				'</body></html>';

			var blob = new Blob( [ html ], { type: 'text/html' } );
			var url  = URL.createObjectURL( blob );
			window.open( url, '_blank', 'width=1200,height=800' );

			// Revoke the blob URL after a generous delay - the window has loaded by then.
			setTimeout( function () { URL.revokeObjectURL( url ); }, 60000 );
		} );

		var svgBtn = document.createElement( 'button' );
		svgBtn.className = 'apft-ctrl-btn';
		svgBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg> SVG';
		svgBtn.addEventListener( 'click', function () {
			var svgEl = chartEl.querySelector( 'svg' );
			if ( ! svgEl ) { return; }
			var svgStr = new XMLSerializer().serializeToString( svgEl );
			var blob   = new Blob( [ svgStr ], { type: 'image/svg+xml' } );
			var url    = URL.createObjectURL( blob );
			var a      = document.createElement( 'a' );
			a.href     = url;
			a.download = 'family-tree.svg';
			document.body.appendChild( a );
			a.click();
			document.body.removeChild( a );
			URL.revokeObjectURL( url );
		} );

		expSection.appendChild( expLabel );
		expSection.appendChild( pdfBtn );
		expSection.appendChild( svgBtn );
		} // end isProPlus && showExportControl

		// ── Assemble ─────────────────────────────────────────────────────────
		if ( genSection )  { body.appendChild( genSection ); }
		if ( expSection )  { body.appendChild( expSection ); }
		if ( ! genSection && ! expSection ) {
			var tierMsg = document.createElement( 'p' );
			tierMsg.style.cssText = 'font-size:12px;color:#6B6E6C;padding:8px 12px;margin:0;';
			tierMsg.textContent = 'Upgrade to Pro to access chart controls.';
			body.appendChild( tierMsg );
		}
		panel.appendChild( toggle );
		panel.appendChild( body );
		viewport.appendChild( panel );

		// ── Toggle open/close ────────────────────────────────────────────────
		toggle.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			body.classList.toggle( 'apft-ctrl-hidden' );
			toggle.classList.toggle( 'apft-ctrl-active' );
		} );
		document.addEventListener( 'click', function () {
			body.classList.add( 'apft-ctrl-hidden' );
			toggle.classList.remove( 'apft-ctrl-active' );
		} );
		panel.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
		} );
	}

} )();
