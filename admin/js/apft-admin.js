/* global apftAdmin, wp */
(function($) {
    'use strict';

    // ── General list actions ──────────────────────────────────────────────────

    $('body').on('click', '.dtbody', function() {
        if (confirm('Are you sure to delete?') === true) {
            $(this).closest('tbody').remove();
        }
        return false;
    });

    $('body').on('click', '.unlink-member', function() {
        if (confirm('Are you sure to delete?') === true) {
            var family_id = $(this).data('family_id');
            var member_id = $(this).data('member_id');
            var post_id   = $(this).data('post_id');
            var key       = $(this).data('key');

            var data = {
                'action':    'apft_unlink_function',
                'key':       key,
                'post_id':   post_id,
                'family_id': family_id,
                'member_id': member_id,
                'nonce':     apftAdmin.nonce
            };

            jQuery.post(apftAdmin.ajax_url, data, function() {
                window.location.reload();
            });
        }
        return false;
    });

    // ── Select2 ───────────────────────────────────────────────────────────────

    $(document).ready(function() {
        $('.tp-select2').select2({
            width: 'resolve'
        });
    });

    // ── jQuery UI dialogs ─────────────────────────────────────────────────────
    // Wrapped in $.fn.dialog check: jquery-ui-dialog may not be loaded on every
    // admin page. Without this guard a missing dependency throws an uncaught
    // error that halts the rest of this file, including the media picker below.

    if ( $.fn.dialog ) {

        $("#dialog-member-event").dialog({
            autoOpen: false,
            height:   400,
            width:    400,
            modal:    true,
            buttons: {
                Add: function() {
                    var val = $("#dialog-member-event").find('table tbody .event_type').val();
                    if (val) {
                        $("#dialog-member-event").find('table tbody h4 b').append(val);
                        var data = $("#dialog-member-event").find('table tbody').clone();
                        $('#table-member-events').append(data);
                    }
                    $("#dialog-member-event").html(function(index, html) {
                        return html.replace(/([[1-9])\d+]/g, '[xxx]');
                    });
                    $("#dialog-member-event").find('table tbody h4 b').text('');
                    $("#dialog-member-event").dialog("close");
                },
                Close: function() {
                    $("#dialog-member-event").dialog("close");
                }
            },
            close: function() {}
        });

        $("#opener-member-event-add").on("click", function() {
            $("#dialog-member-event").html(function(index, html) {
                var unix = Math.round(+new Date() / 1000);
                return html.replace(/xxx/g, unix);
            });
            $("#dialog-member-event").dialog("open");
            return false;
        });

        $("#dialog-member-note").dialog({
            autoOpen: false,
            height:   400,
            width:    350,
            modal:    true,
            buttons: {
                Add: function() {
                    var val = $("#dialog-member-note").find('table tbody textarea').val();
                    if (val) {
                        var data = $("#dialog-member-note").find('table tbody').clone();
                        $('#table-member-notes').append(data);
                        $("#dialog-member-note").find('table tbody textarea').val('');
                        $("#dialog-member-note").dialog("close");
                    }
                },
                Close: function() {
                    $("#dialog-member-note").dialog("close");
                }
            },
            close: function() {}
        });

        $("#opener-member-note-add").on("click", function() {
            $("#dialog-member-note").dialog("open");
            return false;
        });

        $("#dialog-family-event").dialog({
            autoOpen: false,
            height:   400,
            width:    400,
            modal:    true,
            buttons: {
                Add: function() {
                    var val = $("#dialog-family-event").find('table tbody .event_type').val();
                    if (val) {
                        $("#dialog-family-event").find('table tbody h4 b').append(val);
                        var data = $("#dialog-family-event").find('table tbody').clone();
                        $('#table-family-events').append(data);
                    }
                    $("#dialog-family-event").html(function(index, html) {
                        return html.replace(/([[1-9])\d+]/g, '[xxx]');
                    });
                    $("#dialog-family-event").find('table tbody h4 b').text('');
                    $("#dialog-family-event").dialog("close");
                },
                Close: function() {
                    $("#dialog-family-event").dialog("close");
                }
            },
            close: function() {}
        });

        $("#opener-family-event-add").on("click", function() {
            $("#dialog-family-event").html(function(index, html) {
                var unix = Math.round(+new Date() / 1000);
                return html.replace(/xxx/g, unix);
            });
            $("#dialog-family-event").dialog("open");
            return false;
        });

        $("#dialog-family-note").dialog({
            autoOpen: false,
            height:   400,
            width:    350,
            modal:    true,
            buttons: {
                Add: function() {
                    var val = $("#dialog-family-note").find('table tbody textarea').val();
                    if (val) {
                        var data = $("#dialog-family-note").find('table tbody').clone();
                        $('#table-family-notes').append(data);
                        $("#dialog-family-note").find('table tbody textarea').val('');
                        $("#dialog-family-note").dialog("close");
                    }
                },
                Close: function() {
                    $("#dialog-family-note").dialog("close");
                }
            },
            close: function() {}
        });

        $("#opener-family-note-add").on("click", function() {
            $("#dialog-family-note").dialog("open");
            return false;
        });

        $("#dialog-chil").dialog({
            autoOpen: false,
            height:   400,
            width:    600,
            modal:    true,
            buttons: {
                Add: function() {
                    var $sel = $("#dialog-chil").find('.select_children');
                    var val  = $sel.val();
                    if (val) {
                        // Build via DOM APIs, not HTML concatenation: option data-*
                        // attributes come from person records (which may originate
                        // from an untrusted GEDCOM file), so a name/URL containing
                        // markup must never be interpolated into an HTML string.
                        var name = $sel.find('option:selected').attr('data-name') || '';
                        var url  = $sel.find('option:selected').attr('data-url') || '';
                        $('td.chils')
                            .append($('<input>', { type: 'hidden', name: 'apft[family][chil][]', value: val }))
                            .append($('<a>', { href: url, text: name }))
                            .append($('<br/>'));
                        $sel.val('');
                    }
                },
                Close: function() {
                    $("#dialog-chil").dialog("close");
                }
            },
            close: function() {}
        });

        $("#opener-chil-add").on("click", function() {
            $("#dialog-chil").dialog("open");
            return false;
        });

    } // end $.fn.dialog guard

    // ── Member photo gallery - WP Media Library picker ────────────────────────

    var apftGalleryIndex = $( '#apft-gallery-items .apft-gallery-card' ).length;

    // Add new photo
    $( document ).on( 'click', '#apft-add-photo', function( e ) {
        e.preventDefault();

        if ( typeof wp === 'undefined' || typeof wp.media !== 'function' ) {
            return;
        }

        var picker = wp.media({
            title:    apftAdmin && apftAdmin.selectPhotoTitle  ? apftAdmin.selectPhotoTitle  : 'Select Photo',
            button:   { text: apftAdmin && apftAdmin.selectPhotoButton ? apftAdmin.selectPhotoButton : 'Add Photo' },
            multiple: false,
            library:  { type: 'image' }
        });

        picker.on( 'select', function() {
            var attachment = picker.state().get( 'selection' ).first().toJSON();
            var idx        = apftGalleryIndex++;
            var caption    = apftAdmin && apftAdmin.captionPlaceholder ? apftAdmin.captionPlaceholder : 'Add a caption\u2026';
            var hasPrimary = $( '#apft-gallery-items .apft-gallery-card' ).length > 0;
            var $card      = $(
                '<div class="apft-gallery-card" data-index="' + idx + '">' +
                    '<div class="apft-gallery-card-img-wrap">' +
                        '<img src="' + _.escape( attachment.url ) + '" class="apft-gallery-card-img" alt="">' +
                        ( hasPrimary
                            ? '<button type="button" class="apft-gallery-make-primary" title="Make this the primary photo">Make Primary</button>'
                            : '<span class="apft-gallery-primary-badge">Primary</span>'
                        ) +
                        '<button type="button" class="apft-gallery-remove" title="Remove">&#10005;</button>' +
                    '</div>' +
                    '<div class="apft-gallery-card-body">' +
                        '<input type="hidden" name="apft_gallery[' + idx + '][id]" value="0">' +
                        '<input type="hidden" name="apft_gallery[' + idx + '][url]" value="' + _.escape( attachment.url ) + '">' +
                        '<input type="text" name="apft_gallery[' + idx + '][caption]" value="" placeholder="' + caption + '" class="widefat">' +
                    '</div>' +
                '</div>'
            );
            $( '#apft-gallery-items' ).append( $card );
        });

        picker.open();
    });

    // Renumber all gallery form fields to match current DOM order.
    // Must be called after any card is moved or removed so PHP receives
    // the correct array positions, which become the sort_order values.
    function apftRenumberGallery() {
        $( '#apft-gallery-items .apft-gallery-card' ).each( function( i ) {
            $( this ).attr( 'data-index', i );
            $( this ).find( 'input[name]' ).each( function() {
                var newName = $( this ).attr( 'name' ).replace( /apft_gallery\[\d+\]/, 'apft_gallery[' + i + ']' );
                $( this ).attr( 'name', newName );
            } );
        } );
    }

    // Make a photo the primary (move to first position)
    $( document ).on( 'click', '.apft-gallery-make-primary', function( e ) {
        e.preventDefault();
        var $card = $( this ).closest( '.apft-gallery-card' );
        $( '#apft-gallery-items' ).prepend( $card );
        // Swap badges/buttons
        $( '#apft-gallery-items .apft-gallery-primary-badge' ).replaceWith(
            '<button type="button" class="apft-gallery-make-primary" title="Make this the primary photo">Make Primary</button>'
        );
        $card.find( '.apft-gallery-make-primary' ).replaceWith(
            '<span class="apft-gallery-primary-badge">Primary</span>'
        );
        // Renumber so PHP gets correct sort_order
        apftRenumberGallery();
    });

    // Remove a photo card
    $( document ).on( 'click', '.apft-gallery-remove', function( e ) {
        e.preventDefault();
        $( this ).closest( '.apft-gallery-card' ).remove();
        // Re-badge the first remaining card as Primary
        $( '#apft-gallery-items .apft-gallery-primary-badge' ).remove();
        var $firstWrap = $( '#apft-gallery-items .apft-gallery-card' ).first().find( '.apft-gallery-card-img-wrap' );
        if ( $firstWrap.length ) {
            $firstWrap.find( '.apft-gallery-make-primary' ).replaceWith(
                '<span class="apft-gallery-primary-badge">' + ( apftAdmin && apftAdmin.primaryLabel ? apftAdmin.primaryLabel : 'Primary' ) + '</span>'
            );
        }
        // Renumber so PHP gets correct sort_order
        apftRenumberGallery();
    });

    // ── Help panel trigger ────────────────────────────────────────────────────

    $( document ).on( 'click', '#apft-help-trigger', function () {
        var $wpHelp = $( '#contextual-help-link' );
        if ( $wpHelp.length ) {
            $wpHelp.trigger( 'click' );
        }
    } );

    // ── Copy-to-clipboard buttons ─────────────────────────────────────────────

    $( document ).on( 'click', '.apft-copy-btn', function () {
        var text = $( this ).data( 'copy' );
        if ( navigator.clipboard ) {
            navigator.clipboard.writeText( text );
        } else {
            var $tmp = $( '<input>' ).val( text ).appendTo( 'body' ).select();
            document.execCommand( 'copy' );
            $tmp.remove();
        }
        var $btn = $( this );
        $btn.css( 'color', '#2F4A3F' );
        setTimeout( function () { $btn.css( 'color', '' ); }, 1200 );
    } );

    // ── Copy search shortcode buttons (All Trees table) ───────────────────────

    $( document ).on( 'click', '.apft-copy-shortcode', function () {
        var sc  = $( this ).data( 'shortcode' );
        var $btn = $( this );
        if ( navigator.clipboard ) {
            navigator.clipboard.writeText( sc ).then( function () {
                $btn.text( 'Copied!' ).css( 'color', '#2F4A3F' );
                setTimeout( function () {
                    $btn.text( 'Copy search shortcode' ).css( 'color', '' );
                }, 1800 );
            } );
        } else {
            var $tmp = $( '<input>' ).val( sc ).appendTo( 'body' ).select();
            document.execCommand( 'copy' );
            $tmp.remove();
            $btn.text( 'Copied!' ).css( 'color', '#2F4A3F' );
            setTimeout( function () {
                $btn.text( 'Copy search shortcode' ).css( 'color', '' );
            }, 1800 );
        }
    } );

    // ── GEDCOM import ─────────────────────────────────────────────────────────

    $( document ).on( 'click', '#apft-import-btn', function () {
        if ( ! $( '#apft-import-btn' ).length ) {
            return;
        }
        var file = $( '#apft-gedcom-file' )[0].files[0];
        if ( ! file ) {
            alert( apftAdmin.importStrings.selectFile );
            return;
        }
        var formData = new FormData();
        formData.append( 'action',      'apft_import' );
        formData.append( 'nonce',       apftAdmin.import_nonce );
        formData.append( 'gedcom_file', file, file.name );
        formData.append( 'tree_name',   $( '#apft-tree-name' ).val() );
        formData.append( 'gedcom_slug', '' );

        $( '#apft-import-btn' ).prop( 'disabled', true );
        $( '#apft-import-progress' ).show();
        $( '#apft-import-result' ).hide();

        $.ajax( {
            url:         apftAdmin.ajax_url,
            type:        'POST',
            data:        formData,
            processData: false,
            contentType: false,
            success: function ( response ) {
                $( '#apft-import-progress' ).hide();
                $( '#apft-import-btn' ).prop( 'disabled', false );
                if ( response.success ) {
                    // Build with DOM APIs so the server message (which can echo an
                    // uploaded file/tree name) is inserted as text, never as HTML.
                    var $p = $( '<p>' ).text( ( response.data && response.data.message ) || '' );
                    $p.append( ' ' ).append(
                        $( '<a>', { href: apftAdmin.trees_url, text: apftAdmin.importStrings.viewTrees } )
                    );
                    $( '#apft-import-result' )
                        .empty()
                        .append( $( '<div class="notice notice-success inline">' ).append( $p ) )
                        .show();
                } else {
                    var msg = ( response.data && response.data.message )
                        ? response.data.message
                        : apftAdmin.importStrings.failed;
                    $( '#apft-import-result' )
                        .empty()
                        .append(
                            $( '<div class="notice notice-error inline">' ).append(
                                $( '<p>' ).text( msg )
                            )
                        )
                        .show();
                }
            },
            error: function () {
                $( '#apft-import-progress' ).hide();
                $( '#apft-import-btn' ).prop( 'disabled', false );
                $( '#apft-import-result' ).html(
                    '<div class="notice notice-error inline"><p>' + apftAdmin.importStrings.requestFailed + '</p></div>'
                ).show();
            }
        } );
    } );

    // ── GEDCOM export ─────────────────────────────────────────────────────────
    // The export form POSTs directly to admin-post.php and the server streams
    // the .ged file as a Content-Disposition:attachment response.
    // The browser handles the download natively; no AJAX or Blob trickery needed.

    $( document ).on( 'submit', '#apft-export-form', function () {
        var $btn    = $( '#apft-export-btn' );
        var $status = $( '#apft-export-status' );
        var gedcom  = $( '#apft-export-tree' ).val();

        if ( ! gedcom ) {
            // The select has required so the browser will block submission,
            // but belt-and-braces in case JS is handling form submission.
            return false;
        }

        $btn.prop( 'disabled', true );
        $status.text( 'Generating GEDCOM\u2026' );

        // Re-enable the button after a delay so the user can export again
        // without a page reload. The download itself continues in the background.
        setTimeout( function () {
            $btn.prop( 'disabled', false );
            $status.text( '' );
        }, 4000 );
    } );

    // ── Chart person exclusion picker ─────────────────────────────────────────
    // Reads data from #apft-excl-picker data attributes; no inline script needed.

    ( function () {
        var picker = document.getElementById( 'apft-excl-picker' );
        if ( ! picker ) {
            return;
        }

        var ppl     = JSON.parse( picker.getAttribute( 'data-apft-ppl' )  || '[]' );
        var excl    = JSON.parse( picker.getAttribute( 'data-apft-excl' ) || '[]' ).slice();
        var nonce   = picker.getAttribute( 'data-apft-nonce' ) || '';
        var ajaxUrl = picker.getAttribute( 'data-apft-ajax' )  || '';

        function pills() {
            var w   = document.getElementById( 'apft-excl-pills' );
            var inp = document.getElementById( 'apft-excl-ids' );
            if ( ! w || ! inp ) {
                return;
            }
            w.innerHTML = '';
            excl.forEach( function ( id ) {
                var p = ppl.find( function ( x ) { return x.id === id; } );
                if ( ! p ) { return; }
                var lbl  = p.name + ' \u00b7 ID ' + p.id + ( ( p.birth || p.death ) ? ' \u00b7 ' + ( p.birth || '?' ) + '\u2013' + ( p.death || '' ) : '' );
                var pill = document.createElement( 'span' );
                pill.style.cssText = 'display:inline-flex;align-items:center;gap:5px;background:#2F4A3F;color:#fff;border-radius:20px;padding:3px 10px 3px 13px;font-size:12px';
                var btn  = document.createElement( 'button' );
                btn.type = 'button';
                btn.textContent = '\u00d7';
                btn.style.cssText = 'background:none;border:none;color:rgba(255,255,255,.8);cursor:pointer;font-size:15px;padding:0;line-height:1';
                btn.addEventListener( 'click', ( function ( pid ) {
                    return function () {
                        excl = excl.filter( function ( x ) { return x !== pid; } );
                        pills();
                    };
                } )( id ) );
                pill.appendChild( document.createTextNode( lbl + ' ' ) );
                pill.appendChild( btn );
                w.appendChild( pill );
            } );
            inp.value = excl.join( ',' );
        }

        var srch = document.getElementById( 'apft-excl-search' );
        var res  = document.getElementById( 'apft-excl-results' );
        if ( ! srch || ! res ) {
            return;
        }

        function showResults( list ) {
            res.innerHTML = '';
            if ( ! list.length ) { res.style.display = 'none'; return; }
            list.forEach( function ( p ) {
                var btn = document.createElement( 'button' );
                btn.type = 'button';
                btn.style.cssText = 'display:block;width:100%;text-align:left;padding:7px 12px;border:none;background:none;cursor:pointer;font-size:13px;color:#333';
                btn.textContent = p.name + ' \u00b7 ID ' + p.id + ( ( p.birth || p.death ) ? ' \u00b7 ' + ( p.birth || '?' ) + '\u2013' + ( p.death || '' ) : '' );
                btn.addEventListener( 'mouseover', function () { this.style.background = '#f0f0f0'; } );
                btn.addEventListener( 'mouseout',  function () { this.style.background = 'none'; } );
                btn.addEventListener( 'click', ( function ( person ) {
                    return function () {
                        excl.push( person.id );
                        srch.value = '';
                        res.style.display = 'none';
                        pills();
                    };
                } )( p ) );
                res.appendChild( btn );
            } );
            res.style.display = 'block';
        }

        srch.addEventListener( 'input', function () {
            var q = this.value.toLowerCase().trim();
            if ( ! q ) { res.style.display = 'none'; return; }
            var hits = ppl.filter( function ( p ) {
                return p.name.toLowerCase().indexOf( q ) !== -1 && excl.indexOf( p.id ) === -1;
            } ).slice( 0, 12 );
            showResults( hits );
        } );

        var treeSelect = document.getElementById( 'chart_gedcom' );
        if ( treeSelect ) {
            treeSelect.addEventListener( 'change', function () {
                var gedcom = this.value;
                if ( ! gedcom ) { return; }
                var fd = new FormData();
                fd.append( 'action',      'apft_get_tree_people' );
                fd.append( '_ajax_nonce', nonce );
                fd.append( 'gedcom',      gedcom );
                fetch( ajaxUrl, { method: 'POST', body: fd } )
                    .then( function ( r ) { return r.json(); } )
                    .then( function ( resp ) {
                        if ( resp.success ) { ppl = resp.data; excl = []; pills(); }
                    } )
                    .catch( function () {} );
            } );
        }

        document.addEventListener( 'click', function ( e ) {
            if ( ! srch.contains( e.target ) && ! res.contains( e.target ) ) {
                res.style.display = 'none';
            }
        } );

        pills();
    } )();

})(jQuery);

/* ════════════════════════════════════════════════════════════════════════════
   FAMILY RELATIONSHIPS PANEL
   ════════════════════════════════════════════════════════════════════════════ */
( function () {
    'use strict';

    var panel = document.getElementById( 'apft-family-panel' );
    if ( ! panel ) { return; }

    var ajaxUrl   = ( typeof apftAdmin !== 'undefined' ) ? apftAdmin.ajax_url : '/wp-admin/admin-ajax.php';
    var personId  = panel.getAttribute( 'data-person-id' );
    var gedcom    = panel.getAttribute( 'data-gedcom' );
    var nonce     = panel.getAttribute( 'data-nonce' );
    var personID  = panel.getAttribute( 'data-person-pid' ) || '';

    /* ── Helpers ─────────────────────────────────────────────────────────── */

    function post( action, extra ) {
        var fd = new FormData();
        fd.append( 'action',    action );
        fd.append( 'person_id', personId );
        fd.append( '_ajax_nonce', nonce );
        if ( extra ) {
            Object.keys( extra ).forEach( function ( k ) { fd.append( k, extra[ k ] ); } );
        }
        return fetch( ajaxUrl, { method: 'POST', body: fd } ).then( function ( r ) { return r.json(); } );
    }

    function showMsg( msgEl, text, isErr ) {
        msgEl.textContent = text;
        msgEl.style.color  = isErr ? '#b32d2e' : '#2F4A3F';
        msgEl.style.display = 'inline';
    }

    function setLoading( btn, state ) {
        btn.disabled = state;
        btn.style.opacity = state ? '0.6' : '';
    }

    function refreshPanel() {
        post( 'apft_family_panel', {} ).then( function ( resp ) {
            if ( resp.success ) {
                var wrapper = panel.parentNode;
                var tmp = document.createElement( 'div' );
                tmp.innerHTML = resp.data.html;
                var newPanel = tmp.firstElementChild;
                wrapper.replaceChild( newPanel, panel );
                panel = newPanel;
                // Re-init the new panel.
                initPanel();
            }
        } ).catch( function () {} );
    }

    /* ── Search autocomplete ─────────────────────────────────────────────── */

    /* Callback fired when inline create is triggered; overridden per search instance */
    var onCreatePerson = null;

    function initSearch( inputEl, hiddenEl, excludePID, createCallback ) {
        var resultsEl = inputEl.closest( '.apft-rel-search-wrap' ).querySelector( '.apft-rel-search-results' );
        var timer;

        inputEl.addEventListener( 'input', function () {
            clearTimeout( timer );
            hiddenEl.value = '';
            var q = inputEl.value.trim();
            if ( q.length < 2 ) { resultsEl.innerHTML = ''; resultsEl.style.display = 'none'; return; }
            timer = setTimeout( function () {
                post( 'apft_family_search', { gedcom: gedcom, query: q, exclude_personID: excludePID || '' } )
                    .then( function ( resp ) {
                        resultsEl.innerHTML = '';
                        var items = ( resp.success && resp.data ) ? resp.data : [];
                        items.forEach( function ( p ) {
                            var li = document.createElement( 'div' );
                            li.className = 'apft-rel-result-item';
                            var years = '';
                            if ( p.birth || p.death ) { years = ' (' + ( p.birth || '' ) + ( p.death ? '\u2013' + p.death : '' ) + ')'; }
                            li.textContent = p.name + years;
                            li.dataset.id = p.id;
                            li.dataset.name = p.name;
                            li.addEventListener( 'mousedown', function ( e ) {
                                e.preventDefault();
                                inputEl.value  = p.name + years;
                                hiddenEl.value = p.id;
                                resultsEl.innerHTML = '';
                                resultsEl.style.display = 'none';
                            } );
                            resultsEl.appendChild( li );
                        } );
                        /* Always append "+ Create" option so user can add new people */
                        if ( createCallback ) {
                            var createLi = document.createElement( 'div' );
                            createLi.className = 'apft-rel-result-item apft-rel-create-item';
                            createLi.textContent = '+ Create \u201c' + q + '\u201d as new member';
                            createLi.addEventListener( 'mousedown', function ( e ) {
                                e.preventDefault();
                                resultsEl.innerHTML = '';
                                resultsEl.style.display = 'none';
                                createCallback( q, inputEl, hiddenEl );
                            } );
                            resultsEl.appendChild( createLi );
                        }
                        resultsEl.style.display = items.length || createCallback ? 'block' : 'none';
                    } ).catch( function () {} );
            }, 300 );
        } );

        inputEl.addEventListener( 'blur', function () {
            setTimeout( function () { resultsEl.style.display = 'none'; }, 200 );
        } );
    }

    /* ── Inline person creation ─────────────────────────────────────────── */

    /**
     * Show a mini inline form to create a new person, then resolve with their data.
     * parentForm: the .apft-rel-form containing the search
     * typedName: the string the user had typed
     * inputEl / hiddenEl: the search input and hidden ID field to populate after create
     */
    function showInlineCreate( typedName, inputEl, hiddenEl ) {
        /* Build name parts from what was typed */
        var parts = typedName.trim().split( /\s+/ );
        var guessFirst = parts.length > 1 ? parts.slice( 0, -1 ).join( ' ' ) : typedName;
        var guessLast  = parts.length > 1 ? parts[ parts.length - 1 ] : '';

        /* Remove any existing inline create form in this search wrap */
        var wrap = inputEl.closest( '.apft-rel-search-wrap' );
        var existing = wrap.querySelector( '.apft-inline-create-form' );
        if ( existing ) { existing.remove(); }

        var form = document.createElement( 'div' );
        form.className = 'apft-inline-create-form';
        form.innerHTML =
            '<div class="apft-inline-create-inner">' +
            '<span class="apft-inline-create-label">New member</span>' +
            '<input type="text" class="apft-ic-first" placeholder="First name" value="' + escAttr( guessFirst ) + '">' +
            '<input type="text" class="apft-ic-last"  placeholder="Last name"  value="' + escAttr( guessLast ) + '">' +
            '<select class="apft-ic-sex">' +
            '<option value="U">Unknown</option>' +
            '<option value="M">Male</option>' +
            '<option value="F">Female</option>' +
            '</select>' +
            '<button type="button" class="button button-primary button-small apft-ic-save">Create &amp; Select</button>' +
            '<button type="button" class="button button-small apft-ic-cancel">Cancel</button>' +
            '<span class="apft-ic-msg" style="display:none;color:#b32d2e;font-size:12px"></span>' +
            '</div>';

        wrap.appendChild( form );

        form.querySelector( '.apft-ic-cancel' ).addEventListener( 'click', function () {
            form.remove();
            inputEl.value  = '';
            hiddenEl.value = '';
        } );

        form.querySelector( '.apft-ic-save' ).addEventListener( 'click', function () {
            var btn       = this;
            var firstname = form.querySelector( '.apft-ic-first' ).value.trim();
            var lastname  = form.querySelector( '.apft-ic-last'  ).value.trim();
            var sex       = form.querySelector( '.apft-ic-sex'   ).value;
            var msgEl     = form.querySelector( '.apft-ic-msg' );
            if ( ! firstname && ! lastname ) {
                msgEl.textContent = 'Enter at least a first or last name.';
                msgEl.style.display = 'inline';
                return;
            }
            btn.disabled = true;
            post( 'apft_family_create_person', { gedcom: gedcom, firstname: firstname, lastname: lastname, sex: sex } )
                .then( function ( resp ) {
                    btn.disabled = false;
                    if ( resp.success && resp.data && resp.data.id ) {
                        var p = resp.data;
                        inputEl.value  = p.name || ( firstname + ' ' + lastname ).trim();
                        hiddenEl.value = p.id;
                        form.remove();
                        /* Auto-trigger the confirm/link button only when we have
                           a valid person ID so the server-side check passes. */
                        var relForm    = inputEl.closest( '.apft-rel-form' );
                        var confirmBtn = relForm ? relForm.querySelector( 'button[class*="confirm"]' ) : null;
                        if ( confirmBtn && hiddenEl.value && hiddenEl.value !== '0' ) {
                            setTimeout( function () { confirmBtn.click(); }, 50 );
                        }
                    } else {
                        var errMsg = ( resp.data && resp.data.message ) || 'Failed to create member - please try again.';
                        msgEl.textContent = errMsg;
                        msgEl.style.display = 'inline';
                        btn.disabled = false;
                    }
                } ).catch( function () { btn.disabled = false; } );
        } );
    }

    function escAttr( s ) {
        return String( s ).replace( /&/g, '&amp;' ).replace( /"/g, '&quot;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' );
    }

    /* ── Panel event binding ─────────────────────────────────────────────── */

    function initPanel() {
        panel = document.getElementById( 'apft-family-panel' );
        if ( ! panel ) { return; }
        personId = panel.getAttribute( 'data-person-id' );
        gedcom   = panel.getAttribute( 'data-gedcom' );
        nonce    = panel.getAttribute( 'data-nonce' );
        personID = panel.getAttribute( 'data-person-pid' ) || '';

        /* Cancel buttons */
        panel.addEventListener( 'click', function ( e ) {
            if ( e.target.classList.contains( 'apft-rel-cancel' ) ) {
                var form = e.target.closest( '.apft-rel-form' );
                if ( form ) { form.style.display = 'none'; }
            }
        } );

        /* ── LINK PARENTS ──────────────────────────────── */
        var addParentsBtn = panel.querySelector( '.apft-family-add-parents-btn' );
        var parentsForm   = panel.querySelector( '.apft-link-parents-form' );
        if ( addParentsBtn && parentsForm ) {
            addParentsBtn.addEventListener( 'click', function () {
                /* Warn if parent families already exist */
                var existingCards = panel.querySelectorAll( '.apft-rel-card:not(.apft-marriage-card)' );
                if ( existingCards.length > 0 ) {
                    if ( ! confirm( 'This member already has a parent family linked. Add another (e.g. for adoption or step-parents)?' ) ) {
                        return;
                    }
                }
                parentsForm.style.display = 'block';
                initSearch(
                    parentsForm.querySelector( '.apft-father-search' ),
                    parentsForm.querySelector( '.apft-father-id' ),
                    personID,
                    showInlineCreate
                );
                initSearch(
                    parentsForm.querySelector( '.apft-mother-search' ),
                    parentsForm.querySelector( '.apft-mother-id' ),
                    personID,
                    showInlineCreate
                );
            } );

            var linkConfirm = parentsForm.querySelector( '.apft-family-link-parents-confirm' );
            linkConfirm.addEventListener( 'click', function () {
                var fatherId = parentsForm.querySelector( '.apft-father-id' ).value;
                var motherId = parentsForm.querySelector( '.apft-mother-id' ).value;
                var msgEl    = parentsForm.querySelector( '.apft-rel-msg' );
                if ( ! fatherId && ! motherId ) {
                    showMsg( msgEl, 'Please select at least one parent.', true );
                    return;
                }
                setLoading( linkConfirm, true );
                post( 'apft_family_link_parents', { father_id: fatherId, mother_id: motherId } )
                    .then( function ( resp ) {
                        setLoading( linkConfirm, false );
                        if ( resp.success ) { refreshPanel(); }
                        else { showMsg( msgEl, ( resp.data && resp.data.message ) || 'Error.', true ); }
                    } ).catch( function () { setLoading( linkConfirm, false ); } );
            } );
        }

        /* ── UNLINK FROM PARENT FAMILY ─────────────────── */
        panel.querySelectorAll( '.apft-family-unlink-parent' ).forEach( function ( btn ) {
            btn.addEventListener( 'click', function () {
                if ( ! confirm( 'Remove this person from the parent family?' ) ) { return; }
                post( 'apft_family_unlink_parent', {
                    family_gedcom_id: btn.getAttribute( 'data-family-gedcom-id' ),
                } ).then( function ( resp ) {
                    if ( resp.success ) { refreshPanel(); }
                    else { alert( ( resp.data && resp.data.message ) || 'Error.' ); }
                } ).catch( function () {} );
            } );
        } );

        /* ── ADD MARRIAGE ──────────────────────────────── */
        var addMarriageBtn  = panel.querySelector( '.apft-family-add-marriage-btn' );
        var addMarriageForm = panel.querySelector( '.apft-add-marriage-form' );
        if ( addMarriageBtn && addMarriageForm ) {
            addMarriageBtn.addEventListener( 'click', function () {
                addMarriageForm.style.display = 'block';
                initSearch(
                    addMarriageForm.querySelector( '.apft-spouse-search' ),
                    addMarriageForm.querySelector( '.apft-spouse-id' ),
                    personID,
                    showInlineCreate
                );
            } );

            var marriageConfirm = addMarriageForm.querySelector( '.apft-family-add-marriage-confirm' );
            marriageConfirm.addEventListener( 'click', function () {
                var spouseId = addMarriageForm.querySelector( '.apft-spouse-id' ).value;
                var marrDateEl = addMarriageForm.querySelector( '.apft-marriage-date-new' );
                var msgEl    = addMarriageForm.querySelector( '.apft-rel-msg' );
                setLoading( marriageConfirm, true );
                post( 'apft_family_add_marriage', { spouse_id: spouseId || 0, married_date: marrDateEl ? marrDateEl.value : '' } )
                    .then( function ( resp ) {
                        setLoading( marriageConfirm, false );
                        if ( resp.success ) { refreshPanel(); }
                        else { showMsg( msgEl, ( resp.data && resp.data.message ) || 'Error.', true ); }
                    } ).catch( function () { setLoading( marriageConfirm, false ); } );
            } );
        }

        /* ── SAVE MARRIAGE DATE ────────────────────────── */
        panel.querySelectorAll( '.apft-family-save-marriage-date' ).forEach( function ( btn ) {
            btn.addEventListener( 'click', function () {
                var wrap  = btn.closest( '.apft-marriage-date-edit' );
                var input = wrap.querySelector( '.apft-marriage-date-input' );
                var msgEl = wrap.querySelector( '.apft-rel-msg' );
                setLoading( btn, true );
                post( 'apft_family_set_marriage_date', { family_id: btn.getAttribute( 'data-family-id' ), married_date: input ? input.value : '' } )
                    .then( function ( resp ) {
                        setLoading( btn, false );
                        showMsg( msgEl, ( resp.data && resp.data.message ) || ( resp.success ? 'Saved.' : 'Error.' ), ! resp.success );
                    } ).catch( function () { setLoading( btn, false ); } );
            } );
        } );

        /* ── REMOVE SPOUSE ─────────────────────────────── */
        panel.querySelectorAll( '.apft-family-remove-spouse' ).forEach( function ( btn ) {
            btn.addEventListener( 'click', function () {
                if ( ! confirm( 'Remove the spouse from this marriage? The marriage record and any children remain.' ) ) { return; }
                post( 'apft_family_remove_spouse', { family_id: btn.getAttribute( 'data-family-id' ) } )
                    .then( function ( resp ) {
                        if ( resp.success ) { refreshPanel(); }
                        else { alert( ( resp.data && resp.data.message ) || 'Error.' ); }
                    } ).catch( function () {} );
            } );
        } );

        /* ── DELETE MARRIAGE ───────────────────────────── */
        panel.querySelectorAll( '.apft-family-delete-marriage' ).forEach( function ( btn ) {
            btn.addEventListener( 'click', function () {
                var children = parseInt( btn.getAttribute( 'data-child-count' ) || '0', 10 );
                var msg = children > 0
                    ? 'This marriage has ' + children + ' child(ren). Deleting the marriage will remove those family links. The child records themselves are kept. Continue?'
                    : 'Delete this marriage record?';
                if ( ! confirm( msg ) ) { return; }
                post( 'apft_family_delete_marriage', { family_id: btn.getAttribute( 'data-family-id' ) } )
                    .then( function ( resp ) {
                        if ( resp.success ) { refreshPanel(); }
                        else { alert( ( resp.data && resp.data.message ) || 'Error.' ); }
                    } ).catch( function () {} );
            } );
        } );

        /* ── ADD CHILD ─────────────────────────────────── */
        panel.querySelectorAll( '.apft-family-add-child-btn' ).forEach( function ( btn ) {
            btn.addEventListener( 'click', function () {
                var card = btn.closest( '.apft-marriage-card' );
                var form = card.querySelector( '.apft-add-child-form' );
                form.style.display = 'block';
                initSearch(
                    form.querySelector( '.apft-child-search' ),
                    form.querySelector( '.apft-child-id' ),
                    personID,
                    showInlineCreate
                );
            } );
        } );

        panel.querySelectorAll( '.apft-family-add-child-confirm' ).forEach( function ( btn ) {
            btn.addEventListener( 'click', function () {
                var card    = btn.closest( '.apft-marriage-card' );
                var form    = card.querySelector( '.apft-add-child-form' );
                var childId = form.querySelector( '.apft-child-id' ).value;
                var msgEl   = form.querySelector( '.apft-rel-msg' );
                if ( ! childId ) { showMsg( msgEl, 'Please select a child.', true ); return; }
                setLoading( btn, true );
                post( 'apft_family_add_child', {
                    family_id: btn.getAttribute( 'data-family-id' ),
                    family_gedcom_id: btn.getAttribute( 'data-family-gedcom-id' ),
                    child_id: childId,
                } ).then( function ( resp ) {
                    setLoading( btn, false );
                    if ( resp.success ) { refreshPanel(); }
                    else { showMsg( msgEl, ( resp.data && resp.data.message ) || 'Error.', true ); }
                } ).catch( function () { setLoading( btn, false ); } );
            } );
        } );

        /* ── REMOVE CHILD ──────────────────────────────── */
        panel.querySelectorAll( '.apft-family-remove-child' ).forEach( function ( btn ) {
            btn.addEventListener( 'click', function () {
                if ( ! confirm( 'Remove this child from the family?' ) ) { return; }
                post( 'apft_family_remove_child', {
                    family_id:        btn.getAttribute( 'data-family-id' ),
                    family_gedcom_id: btn.getAttribute( 'data-family-gedcom-id' ),
                    child_person_id:  btn.getAttribute( 'data-child-person-id' ),
                } ).then( function ( resp ) {
                    if ( resp.success ) { refreshPanel(); }
                    else { alert( ( resp.data && resp.data.message ) || 'Error.' ); }
                } ).catch( function () {} );
            } );
        } );
    }

    initPanel();

} )();

/* ── Chart appearance - colour picker reset buttons ────────────────── */
document.addEventListener( 'DOMContentLoaded', function () {
	document.querySelectorAll( '.apft-app-reset' ).forEach( function ( link ) {
		link.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			var input = this.previousElementSibling;
			if ( input && input.dataset.default !== undefined ) {
				input.value = input.dataset.default;
			}
		} );
	} );
} );
