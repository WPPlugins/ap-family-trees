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

		// Root person's box centre (root laid out at 0,0), for open-on-root.
		svg.setAttribute( 'data-apft-root-cx', ox );
		svg.setAttribute( 'data-apft-root-cy', oy + BOX_H / 2 );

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
 * populated by the time this code runs.
 *
 * Some chart styles are drawn by renderers this file does not define; where
 * a separately loaded renderer file provides them it re-runs the queue when
 * it loads. A final pass after DOM ready draws anything still pending with
 * the standard renderer so no chart is ever left blank.
 */
( function () {
	window.APFT = window.APFT || {};
	window.APFT._panelQueue = window.APFT._panelQueue || [];

	var TYPE_RENDERERS = {
		'pedigree':            'renderPedigreeChart',
		'ancestor-vertical':   'renderAncestorVertical',
		'ancestor-horizontal': 'renderAncestorHorizontal',
		'hourglass':           'renderHourglassChart',
		'horizontal':          'renderSvgChartHorizontal'
	};

	/**
	 * Pan the view so the root person sits in the centre of the viewport.
	 *
	 * Each renderer publishes the root box's centre, in SVG user units, on the
	 * <svg> as data-apft-root-cx / -cy. We map that point to screen coordinates
	 * through the SVG's current screen CTM (which includes the panzoom
	 * transform) and shift the view by the delta to the viewport centre. If a
	 * renderer has not published a root centre, the view is left untouched.
	 *
	 * @param {HTMLElement} container The panzoom target.
	 * @param {Object}      pz        The panzoom instance.
	 * @param {HTMLElement} viewport  The .apft-chart-viewport element.
	 */
	function focusRoot( container, pz, viewport ) {
		if ( ! pz || typeof pz.moveBy !== 'function' || ! viewport ) { return; }
		var svg = container.querySelector ? container.querySelector( 'svg' ) : null;
		if ( ! svg || typeof svg.getScreenCTM !== 'function' ) { return; }
		var cx = parseFloat( svg.getAttribute( 'data-apft-root-cx' ) );
		var cy = parseFloat( svg.getAttribute( 'data-apft-root-cy' ) );
		if ( isNaN( cx ) || isNaN( cy ) ) { return; }
		var m = svg.getScreenCTM();
		if ( ! m ) { return; }
		var sx = m.a * cx + m.c * cy + m.e; // root centre → screen x
		var sy = m.b * cx + m.d * cy + m.f; // root centre → screen y
		var r  = viewport.getBoundingClientRect();
		pz.moveBy( ( r.left + r.width / 2 ) - sx, ( r.top + r.height / 2 ) - sy, false );
	}

	/**
	 * Add a small zoom-in / zoom-out / reset cluster to a chart viewport,
	 * wired to the panzoom instance. Present on every chart type (free and
	 * Pro) so wheel/trackpad is never the only way to control the view - and
	 * Reset always restores the chart to the opening (root-focused) view.
	 * Sits top-right, dropping below the Pro controls toggle when present.
	 *
	 * @param {HTMLElement} container The panzoom target (.apft-svg-chart div).
	 * @param {Object}      pz        The panzoom instance.
	 */
	function addZoomControls( container, pz ) {
		if ( ! pz || typeof pz.smoothZoom !== 'function' ) { return; }
		var viewport = container.closest ? container.closest( '.apft-chart-viewport' ) : null;
		if ( ! viewport ) { viewport = container.parentNode; }
		if ( ! viewport ) { return; }
		// Never add the cluster twice (e.g. if a chart is re-rendered).
		if ( viewport.querySelector( '.apft-zoom-controls' ) ) { return; }

		var s = window.apftChartStrings || {};
		var ICON = {
			'in':    '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
			'out':   '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/></svg>',
			'reset': '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/></svg>'
		};

		function centre() {
			var r = viewport.getBoundingClientRect();
			return { x: r.left + r.width / 2, y: r.top + r.height / 2 };
		}
		function makeBtn( kind, label, onClick ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'apft-zoom-btn apft-zoom-' + kind;
			b.innerHTML = ICON[ kind ];
			b.title = label;
			b.setAttribute( 'aria-label', label );
			// Stop the press reaching panzoom (it would start a drag/pan).
			b.addEventListener( 'mousedown', function ( e ) { e.stopPropagation(); } );
			b.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				e.stopPropagation();
				onClick();
			} );
			return b;
		}

		var wrap = document.createElement( 'div' );
		wrap.className = 'apft-zoom-controls';

		wrap.appendChild( makeBtn( 'in', s.zoomIn || 'Zoom in', function () {
			var c = centre();
			pz.smoothZoom( c.x, c.y, 1.3 );
		} ) );
		wrap.appendChild( makeBtn( 'out', s.zoomOut || 'Zoom out', function () {
			var c = centre();
			pz.smoothZoom( c.x, c.y, 0.75 );
		} ) );
		wrap.appendChild( makeBtn( 'reset', s.resetView || 'Reset view', function () {
			// Restore the opening view: scale 1, re-centred on the root person.
			if ( typeof pz.zoomAbs === 'function' ) { pz.zoomAbs( 0, 0, 1 ); }
			else if ( typeof pz.moveTo === 'function' ) { pz.moveTo( 0, 0 ); }
			window.requestAnimationFrame( function () { focusRoot( container, pz, viewport ); } );
		} ) );

		viewport.appendChild( wrap );
	}

	function renderItem( item, isFinal ) {
		var fnName = TYPE_RENDERERS[ item.type ] || 'renderSvgChart';
		if ( ! window.APFT[ fnName ] ) {
			if ( ! isFinal ) {
				return false; // The renderer file may still be loading.
			}
			fnName = 'renderSvgChart'; // Final pass: draw the standard chart.
			if ( ! window.APFT[ fnName ] ) {
				return true;
			}
		}
		window.APFT[ fnName ]( item.id, item.data );
		// If the Pro control panel will be shown, flag the viewport so the zoom
		// cluster drops below the controls toggle instead of sitting top-right
		// on its own (requested in ticket #65).
		var willShowPanel = !! ( item.data.settings && item.data.settings.showControls
			&& ( item.data.settings.isPro || item.data.settings.isProPlus ) );
		if ( typeof panzoom === 'function' ) {
			var container = document.getElementById( item.id );
			if ( container ) {
				var viewport = ( container.closest && container.closest( '.apft-chart-viewport' ) ) || container.parentNode;
				if ( willShowPanel && viewport && viewport.classList ) {
					viewport.classList.add( 'apft-has-ctrl-panel' );
				}
				// Wheel PANS the chart (ticket #65): zoom is on the buttons and
				// pinch/Ctrl+wheel. beforeWheel returns true on a plain wheel so
				// panzoom ignores it; our own listener pans instead. Ctrl+wheel
				// still zooms (browser-standard). min/maxZoom clamp the range so
				// the chart can never be lost off either extreme.
				var pz = panzoom( container, {
					onTouch:      function () { return false; },
					smoothScroll: false,
					zoomSpeed:    0.05,
					minZoom:      0.4,
					maxZoom:      4,
					beforeWheel:  function ( e ) { return ! e.ctrlKey; }
				} );
				container.addEventListener( 'wheel', function ( e ) {
					if ( e.ctrlKey ) { return; } // Ctrl+wheel = zoom (panzoom handles it).
					e.preventDefault();
					var unit = ( e.deltaMode === 1 ) ? 16
						: ( e.deltaMode === 2 ? ( viewport ? viewport.clientHeight : 400 ) : 1 );
					var dx = e.deltaX * unit;
					var dy = e.deltaY * unit;
					if ( e.shiftKey && ! dx ) { dx = dy; dy = 0; } // Shift+wheel = horizontal pan.
					if ( typeof pz.moveBy === 'function' ) { pz.moveBy( -dx, -dy, false ); }
				}, { passive: false } );
				// On-chart zoom-in / zoom-out / reset buttons, so the wheel is
				// never the only way to change zoom.
				addZoomControls( container, pz );
				// Open focused on the root person, not the top-left corner
				// (ticket #65: large horizontal charts opened mid-chart). rAF so
				// layout + the panzoom transform have settled before we measure.
				window.requestAnimationFrame( function () {
					focusRoot( container, pz, viewport );
				} );
			}
		}
		// Floating controls panel - drawn by the renderer add-on file where present.
		if ( item.data.settings && item.data.settings.showControls
			&& ( item.data.settings.isPro || item.data.settings.isProPlus ) ) {
			if ( window.APFT.addControlPanel ) {
				window.APFT.addControlPanel( item.id, item.data.settings );
			} else {
				window.APFT._panelQueue.push( { id: item.id, settings: item.data.settings } );
			}
		}
		return true;
	}

	window.APFT.processChartQueue = function ( isFinal ) {
		var queue   = window.apftChartQueue || [];
		var pending = [];
		for ( var i = 0; i < queue.length; i++ ) {
			var item = queue[ i ];
			if ( ! item || ! item.id || ! item.data ) {
				continue;
			}
			// Hourglass uses ancestorTree/descendantTree rather than tree.
			if ( item.type !== 'hourglass' && ! item.data.tree ) {
				continue;
			}
			if ( ! renderItem( item, isFinal ) ) {
				pending.push( item );
			}
		}
		window.apftChartQueue = pending;
	};

	window.APFT.processChartQueue( false );
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () { window.APFT.processChartQueue( true ); } );
	} else {
		window.setTimeout( function () { window.APFT.processChartQueue( true ); }, 0 );
	}

	// Safety net: if any chart is still showing the loading placeholder several
	// seconds after load - e.g. its data never reached the page, or the data
	// built an empty tree - replace the placeholder with a short diagnostic
	// message instead of spinning on "Building chart..." forever.
	function flagStuckCharts() {
		var nodes = document.querySelectorAll( '.apft-svg-chart' );
		for ( var i = 0; i < nodes.length; i++ ) {
			if ( nodes[ i ].querySelector( 'svg' ) ) { continue; } // rendered OK
			var loading = nodes[ i ].querySelector( '.apft-svg-loading' );
			if ( ! loading ) { continue; }
			loading.textContent = ( window.apftChartStrings && window.apftChartStrings.failed ) ||
				'This chart could not be displayed. If your site uses a caching or performance plugin, exclude apft-svg-chart.js and panzoom.min.js from JavaScript optimisation / defer, then clear the cache.';
		}
	}
	window.setTimeout( flagStuckCharts, 8000 );
} )();
