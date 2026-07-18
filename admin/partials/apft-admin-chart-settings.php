<?php

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file.
/**
 * AncestorPress - Charts admin page
 *
 * @var array       $trees   Array of apft_trees row objects.
 * @var array       $charts  Array of apft_charts row objects.
 * @var object|null $chart   Chart being edited, or null.
 * @var int         $edit_id ID being edited, or 0.
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
// $apft_chart_settings must be a named global so apft_cs() can read it.
// The partial runs inside page_charts() (a function scope), so a plain
// $settings variable is local to that function and invisible to any
// function that declares "global $settings". Using a prefixed global
// name avoids both the scope problem and potential conflicts with other
// plugins that use $settings as a global.
global $apft_chart_settings;
$apft_chart_settings = array();
if ( $chart && $chart->settings ) {
    $apft_chart_settings = ( json_decode( $chart->settings, true ) ?: array() );
}
if ( !function_exists( 'apft_cs' ) ) {
    function apft_cs(  $key, $sub = null, $default = ''  ) {
        global $apft_chart_settings;
        if ( $sub ) {
            return ( isset( $apft_chart_settings[$key][$sub] ) ? $apft_chart_settings[$key][$sub] : $default );
        }
        return ( isset( $apft_chart_settings[$key] ) ? $apft_chart_settings[$key] : $default );
    }

}
?>
<div class="wrap apft-admin">
	<?php 
require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php';
?>
	<h1 class="wp-heading-inline"><?php 
esc_html_e( 'Charts', 'ap-family-trees' );
?></h1>
	<hr class="wp-header-end">

	<p class="apft-page-explainer"><?php 
esc_html_e( 'Charts define how a lineage is displayed — choose a chart type, root person and display settings, then embed it on any page using its shortcode.', 'ap-family-trees' );
?></p>

	<?php 
// phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( isset( $_GET['chart_status'] ) ) {
    if ( 'saved' === sanitize_key( wp_unslash( $_GET['chart_status'] ?? '' ) ) ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status display param.
        $_apft_new_id = ( isset( $_GET['new_id'] ) ? absint( wp_unslash( $_GET['new_id'] ) ) : 0 );
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        ?>
		<div class="notice notice-success is-dismissible"><p>
			<?php 
        if ( $_apft_new_id ) {
            /* translators: %d is the new chart ID */
            printf( esc_html__( 'Chart created (ID %d). It now appears in All Charts below.', 'ap-family-trees' ), (int) $_apft_new_id );
        } else {
            esc_html_e( 'Chart saved.', 'ap-family-trees' );
        }
        ?>
		</p></div>
		<?php 
    } elseif ( 'error' === sanitize_key( wp_unslash( $_GET['chart_status'] ?? '' ) ) ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status display param.
        ?>
		<div class="notice notice-error is-dismissible"><p><?php 
        esc_html_e( 'Chart could not be saved. Make sure a tree is selected, then try again.', 'ap-family-trees' );
        ?></p></div>
	<?php 
    }
}
?>

	<?php 
if ( isset( $_GET['deleted'] ) ) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    ?>
	<div class="notice notice-success is-dismissible"><p><?php 
    esc_html_e( 'Chart deleted.', 'ap-family-trees' );
    ?></p></div>
	<?php 
}
?>

	<?php 
if ( $edit_id ) {
    ?>
	<div style="display:flex;align-items:center;gap:16px;margin-bottom:8px">
		<h2 class="apft-section-heading" style="margin:0">
			<?php 
    /* translators: %d is the chart ID number */
    printf( esc_html__( 'Edit Chart #%d', 'ap-family-trees' ), (int) $edit_id );
    ?>
		</h2>
		<a href="<?php 
    echo esc_url( admin_url( 'admin.php?page=apft-charts' ) );
    ?>" class="button button-primary">
			+ <?php 
    esc_html_e( 'New Chart', 'ap-family-trees' );
    ?>
		</a>
	</div>
	<?php 
} else {
    ?>
	<h2 class="apft-section-heading"><?php 
    esc_html_e( 'Create New Chart', 'ap-family-trees' );
    ?></h2>
	<?php 
}
?>
	<div class="apft-section-card">
	<form method="post" action="<?php 
echo esc_url( admin_url( 'admin.php?page=apft-charts' . (( $edit_id ? '&id=' . $edit_id : '' )) ) );
?>">
		<?php 
wp_nonce_field( 'apft_save_chart', 'apft_chart_nonce' );
?>
		<input type="hidden" name="chart_id" value="<?php 
echo esc_attr( $edit_id );
?>">

		<div class="apft-form-grid-2">

		<div class="apft-form-col">

			<div class="apft-field-row">
				<span class="apft-field-row-label"><label for="chart_title"><?php 
esc_html_e( 'Chart name', 'ap-family-trees' );
?></label></span>
				<div class="apft-field-row-control">
					<input type="text" name="chart_title" id="chart_title"
						value="<?php 
echo esc_attr( ( $chart ? $chart->chart_title ?? '' : '' ) );
?>"
						placeholder="<?php 
esc_attr_e( 'e.g. James I Descendants', 'ap-family-trees' );
?>"
						style="width:100%">
					<p class="description"><?php 
esc_html_e( 'Optional. Helps identify this chart in the list below.', 'ap-family-trees' );
?></p>
				</div>
			</div>

			<div class="apft-field-row">
				<span class="apft-field-row-label"><label for="chart_gedcom"><?php 
esc_html_e( 'Lineage', 'ap-family-trees' );
?></label></span>
				<div class="apft-field-row-control">
					<select name="chart_gedcom" id="chart_gedcom" required>
						<option value=""><?php 
esc_html_e( '-- Select a lineage --', 'ap-family-trees' );
?></option>
						<?php 
foreach ( $trees as $t ) {
    ?>
						<option value="<?php 
    echo esc_attr( $t->gedcom );
    ?>" <?php 
    selected( ( $chart ? $chart->gedcom : '' ), $t->gedcom );
    ?>>
							<?php 
    echo esc_html( ( $t->treename ?: $t->gedcom ) );
    ?>
						</option>
						<?php 
}
?>
					</select>
					<?php 
if ( empty( $trees ) ) {
    ?>
					<p class="description" style="color:#cc0000"><?php 
    esc_html_e( 'No trees found. Import a GEDCOM file first.', 'ap-family-trees' );
    ?></p>
					<?php 
}
?>
				</div>
			</div>

			<div class="apft-field-row">
				<span class="apft-field-row-label"><label for="chart_type"><?php 
esc_html_e( 'Chart style', 'ap-family-trees' );
?></label></span>
				<div class="apft-field-row-control">
					<select name="chart_type" id="chart_type">
						<?php 
foreach ( APFT_Chart_Types::get_all() as $apft_slug => $apft_def ) {
    $apft_avail = APFT_Chart_Types::is_available( $apft_slug );
    $apft_opt_lbl = $apft_def['label'];
    if ( !$apft_avail ) {
        $apft_opt_lbl .= ( 'pro_plus' === $apft_def['pro'] ? ' (' . esc_html__( 'Pro+ required', 'ap-family-trees' ) . ')' : ' (' . esc_html__( 'Pro required', 'ap-family-trees' ) . ')' );
    }
    ?>
						<option value="<?php 
    echo esc_attr( $apft_slug );
    ?>"
							<?php 
    selected( apft_cs( 'chart_type', null, 'descendant' ), $apft_slug );
    ?>
							<?php 
    disabled( !$apft_avail, true );
    ?>>
							<?php 
    echo esc_html( $apft_opt_lbl );
    ?>
						</option>
						<?php 
}
?>
					</select>
					<?php 
$apft_current = apft_cs( 'chart_type', null, 'descendant' );
$apft_types = APFT_Chart_Types::get_all();
if ( isset( $apft_types[$apft_current]['desc'] ) ) {
    ?>
					<p class="description"><?php 
    echo esc_html( $apft_types[$apft_current]['desc'] );
    ?></p>
					<?php 
}
?>
				</div>
			</div>

			<div class="apft-field-row">
				<span class="apft-field-row-label"><label for="root_id"><?php 
esc_html_e( 'Root person ID', 'ap-family-trees' );
?></label></span>
				<div class="apft-field-row-control">
					<input type="number" name="root_id" id="root_id" value="<?php 
echo esc_attr( apft_cs( 'root_id' ) );
?>" class="small-text" min="1">
					<p class="description"><?php 
esc_html_e( 'The database ID (apft_people.id). Leave blank to auto-detect.', 'ap-family-trees' );
?></p>
				</div>
			</div>

			<div class="apft-field-row">
				<span class="apft-field-row-label"><label for="max_generations"><?php 
esc_html_e( 'Initial generations to display', 'ap-family-trees' );
?></label></span>
				<div class="apft-field-row-control">
					<select name="max_generations" id="max_generations">
						<option value="0"  <?php 
selected( (int) apft_cs( 'max_generations', null, 0 ), 0 );
?>><?php 
esc_html_e( 'All generations', 'ap-family-trees' );
?></option>
						<option value="2"  <?php 
selected( (int) apft_cs( 'max_generations', null, 0 ), 2 );
?>><?php 
esc_html_e( '2 generations', 'ap-family-trees' );
?></option>
						<option value="3"  <?php 
selected( (int) apft_cs( 'max_generations', null, 0 ), 3 );
?>><?php 
esc_html_e( '3 generations', 'ap-family-trees' );
?></option>
						<option value="4"  <?php 
selected( (int) apft_cs( 'max_generations', null, 0 ), 4 );
?>><?php 
esc_html_e( '4 generations', 'ap-family-trees' );
?></option>
						<option value="5"  <?php 
selected( (int) apft_cs( 'max_generations', null, 0 ), 5 );
?>><?php 
esc_html_e( '5 generations', 'ap-family-trees' );
?></option>
						<option value="6"  <?php 
selected( (int) apft_cs( 'max_generations', null, 0 ), 6 );
?>><?php 
esc_html_e( '6 generations', 'ap-family-trees' );
?></option>
					</select>
					<p class="apft-field-desc"><?php 
esc_html_e( 'Limit how many generations are shown. Useful for large trees.', 'ap-family-trees' );
?></p>
				</div>
			</div>

			<div class="apft-field-row">
				<span class="apft-field-row-label"><?php 
esc_html_e( 'Name format', 'ap-family-trees' );
?></span>
				<div class="apft-field-row-control">
					<select name="name_format">
						<option value="full"  <?php 
selected( apft_cs( 'name_format', null, 'full' ), 'full' );
?>><?php 
esc_html_e( 'Full name', 'ap-family-trees' );
?></option>
						<option value="first" <?php 
selected( apft_cs( 'name_format', null, 'full' ), 'first' );
?>><?php 
esc_html_e( 'First name only', 'ap-family-trees' );
?></option>
					</select>
				</div>
			</div>

			<div class="apft-field-row">
				<span class="apft-field-row-label"><label for="chart_padding"><?php 
esc_html_e( 'Side padding', 'ap-family-trees' );
?></label></span>
				<div class="apft-field-row-control">
					<select name="chart_padding" id="chart_padding">
						<option value="0"   <?php 
selected( (string) apft_cs( 'chart_padding', null, '2.5' ), '0' );
?>><?php 
esc_html_e( 'Full width', 'ap-family-trees' );
?></option>
						<option value="2.5" <?php 
selected( (string) apft_cs( 'chart_padding', null, '2.5' ), '2.5' );
?>><?php 
esc_html_e( 'Contained (2.5%)', 'ap-family-trees' );
?></option>
						<option value="5"   <?php 
selected( (string) apft_cs( 'chart_padding', null, '2.5' ), '5' );
?>><?php 
esc_html_e( 'Narrow (5%)', 'ap-family-trees' );
?></option>
						<option value="10"  <?php 
selected( (string) apft_cs( 'chart_padding', null, '2.5' ), '10' );
?>><?php 
esc_html_e( 'Fixed panel (10%)', 'ap-family-trees' );
?></option>
					</select>
				</div>
			</div>

		</div><!-- /col 1 -->

		<div class="apft-form-col">

			<div class="apft-field-row">
				<span class="apft-field-row-label"><?php 
esc_html_e( 'Show thumbnails', 'ap-family-trees' );
?></span>
				<div class="apft-field-row-control">
					<label class="apft-check-label"><input type="checkbox" name="thumb_show" value="1" <?php 
checked( apft_cs( 'thumb', 'show' ), 'on' );
?>><?php 
esc_html_e( 'Show profile photos in tree boxes', 'ap-family-trees' );
?></label>
				</div>
			</div>

			<div class="apft-field-row">
				<span class="apft-field-row-label"><?php 
esc_html_e( 'Spouse', 'ap-family-trees' );
?></span>
				<div class="apft-field-row-control">
					<label class="apft-check-label"><input type="checkbox" name="show_spouse" value="1" <?php 
checked( apft_cs( 'privacy', 'show_spouse', 'on' ), 'on' );
?>><?php 
esc_html_e( 'Show spouse alongside each person', 'ap-family-trees' );
?></label>
					<label class="apft-check-label"><input type="checkbox" name="show_only_one_spouse" value="1" <?php 
checked( apft_cs( 'privacy', 'show_only_one_spouse' ), 'on' );
?>><?php 
esc_html_e( 'Show only first spouse (for people with multiple marriages)', 'ap-family-trees' );
?></label>
				</div>
			</div>

			<div class="apft-field-row">
				<span class="apft-field-row-label"><?php 
esc_html_e( 'Dates', 'ap-family-trees' );
?></span>
				<div class="apft-field-row-control">
					<label class="apft-check-label"><input type="checkbox" name="show_living_dates" value="1" <?php 
checked( apft_cs( 'privacy', 'show_living_dates', 'on' ), 'on' );
?>><?php 
esc_html_e( 'Show birth and death dates in tree boxes', 'ap-family-trees' );
?></label>
					<select name="date_format" style="margin-top:4px">
						<option value="full" <?php 
selected( apft_cs( 'date_format', null, 'full' ), 'full' );
?>><?php 
esc_html_e( 'Full date', 'ap-family-trees' );
?></option>
						<option value="year" <?php 
selected( apft_cs( 'date_format', null, 'full' ), 'year' );
?>><?php 
esc_html_e( 'Year only', 'ap-family-trees' );
?></option>
					</select>
				</div>
			</div>

			<div class="apft-field-row">
				<span class="apft-field-row-label"><?php 
esc_html_e( 'Gender', 'ap-family-trees' );
?></span>
				<div class="apft-field-row-control">
					<label class="apft-check-label"><input type="checkbox" name="show_gender" value="1" <?php 
checked( apft_cs( 'privacy', 'show_gender' ), 'on' );
?>><?php 
esc_html_e( 'Show gender indicator in tree boxes', 'ap-family-trees' );
?></label>
				</div>
			</div>

			<div class="apft-field-row" style="background:#fff8e1;border:1px solid #ffe082;border-radius:4px;padding:10px 12px">
				<span class="apft-field-row-label" style="color:#c8a000"><?php 
esc_html_e( 'Preview as visitor', 'ap-family-trees' );
?></span>
				<div class="apft-field-row-control">
					<label class="apft-check-label">
						<input type="checkbox" name="preview_visitor" value="1" <?php 
checked( apft_cs( 'privacy', 'preview_visitor' ), 'on' );
?>>
						<?php 
esc_html_e( 'Apply all privacy rules as if viewing publicly (hides private and living members even for admins)', 'ap-family-trees' );
?>
					</label>
					<p class="apft-field-desc" style="color:#c8a000;margin-top:4px"><?php 
esc_html_e( 'Admin-only testing tool. Uncheck before publishing.', 'ap-family-trees' );
?></p>
				</div>
			</div>

			<div class="apft-field-row">
				<span class="apft-field-row-label"><?php 
esc_html_e( 'Toolbar', 'ap-family-trees' );
?></span>
				<div class="apft-field-row-control">
					<label class="apft-check-label"><input type="checkbox" name="enable_toolbar" value="1" <?php 
checked( apft_cs( 'box', 'enable_toolbar' ), 'on' );
?>><?php 
esc_html_e( 'Enable toolbar overlay on each person box', 'ap-family-trees' );
?></label>
			</div><!-- /apft-field-row box options -->

			<div class="apft-field-row">
				<span class="apft-field-row-label"><?php 
esc_html_e( 'Chart control panel', 'ap-family-trees' );
?></span>
				<div class="apft-field-row-input">
					<p class="apft-field-desc" style="margin-bottom:10px"><?php 
esc_html_e( 'The floating menu icon shown to visitors on the live chart. Pro required for generations; Pro Plus required for export.', 'ap-family-trees' );
?></p>
					<label class="apft-check-label">
						<input type="checkbox" name="show_controls" value="1" <?php 
checked( apft_cs( 'show_controls' ), true );
?>>
						<?php 
esc_html_e( 'Show chart control panel (master toggle)', 'ap-family-trees' );
?>
					</label>
					<label class="apft-check-label" style="margin-left:20px;">
						<input type="checkbox" name="show_gen_control" value="1" <?php 
checked( apft_cs( 'show_gen_control' ), true );
?>>
						<?php 
esc_html_e( 'Show generations control (Pro)', 'ap-family-trees' );
?>
					</label>
					<label class="apft-check-label" style="margin-left:20px;">
						<input type="checkbox" name="show_export_control" value="1" <?php 
checked( apft_cs( 'show_export_control' ), true );
?>>
						<?php 
esc_html_e( 'Show export options — PDF &amp; SVG (Pro Plus)', 'ap-family-trees' );
?>
					</label>
					<label class="apft-check-label"><input type="checkbox" name="single_page_link" value="1" <?php 
checked( apft_cs( 'box', 'single_page_link' ), 'on' );
?>><?php 
esc_html_e( 'Show profile link in toolbar', 'ap-family-trees' );
?></label>
					<label class="apft-check-label"><input type="checkbox" name="tree_nav_link" value="1" <?php 
checked( apft_cs( 'box', 'tree_nav_link' ), 'on' );
?>><?php 
esc_html_e( 'Show \'Make tree root\' button in toolbar', 'ap-family-trees' );
?></label>
				</div>
			</div>

		</div><!-- /col 2 -->

		</div><!-- /apft-form-grid-2 -->

				<?php 
if ( !empty( $trees ) ) {
    ?>
		<!-- Excluded from this chart ─────────────────────────────────────── -->
		<div class="apft-section-card" style="margin-top:20px">
			<h3 style="margin:0 0 6px;font-size:14px;font-weight:600"><?php 
    esc_html_e( 'Excluded from this Chart', 'ap-family-trees' );
    ?></h3>
			<p class="description" style="margin:0 0 12px"><?php 
    esc_html_e( 'People hidden from this chart only - their data and visibility on other charts is unchanged. Excluding a person removes their entire branch. Right-click any person box on the chart to exclude them visually.', 'ap-family-trees' );
    ?></p>
			<?php 
    $apft_excl_gedcom = ( $edit_id && $chart ? $chart->gedcom ?? '' : '' );
    $apft_excl_current = ( isset( $apft_chart_settings['excluded_ids'] ) && is_array( $apft_chart_settings['excluded_ids'] ) ? array_map( 'absint', $apft_chart_settings['excluded_ids'] ) : array() );
    $apft_excl_people = ( $apft_excl_gedcom ? \AncestorPress\Core\People_Table::get_by_tree( $apft_excl_gedcom, array(
        'include_living' => true,
    ) ) : array() );
    $apft_excl_js_ppl = array_map( static function ( $apft_q ) {
        $apft_by = '';
        $apft_dy = '';
        if ( !empty( $apft_q->birthdate ) ) {
            preg_match( '/\\d{4}/', $apft_q->birthdate, $apft_qm );
            $apft_by = $apft_qm[0] ?? '';
        }
        if ( !empty( $apft_q->deathdate ) ) {
            preg_match( '/\\d{4}/', $apft_q->deathdate, $apft_qm );
            $apft_dy = $apft_qm[0] ?? '';
        }
        return array(
            'id'    => (int) $apft_q->id,
            'name'  => trim( ($apft_q->firstname ?? '') . ' ' . ($apft_q->lastname ?? '') ),
            'birth' => $apft_by,
            'death' => $apft_dy,
        );
    }, $apft_excl_people );
    ?>
			<div id="apft-excl-picker"
				data-apft-ppl="<?php 
    echo esc_attr( wp_json_encode( $apft_excl_js_ppl ) );
    ?>"
				data-apft-excl="<?php 
    echo esc_attr( wp_json_encode( $apft_excl_current ) );
    ?>"
				data-apft-nonce="<?php 
    echo esc_attr( wp_create_nonce( 'apft_chart_settings' ) );
    ?>"
				data-apft-ajax="<?php 
    echo esc_attr( admin_url( 'admin-ajax.php' ) );
    ?>"
				style="position:relative;display:inline-block;width:380px;max-width:100%">
				<input type="text" id="apft-excl-search"
					style="width:100%;padding:7px 10px;border:1px solid #ccc;border-radius:4px;box-sizing:border-box;font-size:13px"
					placeholder="<?php 
    esc_attr_e( 'Type a name to find and exclude&hellip;', 'ap-family-trees' );
    ?>">
				<div id="apft-excl-results" style="display:none;position:absolute;z-index:200;background:#fff;border:1px solid #ddd;border-radius:4px;box-shadow:0 4px 12px rgba(0,0,0,.15);max-height:220px;overflow-y:auto;width:100%"></div>
			</div>
			<div id="apft-excl-pills" style="display:flex;flex-wrap:wrap;gap:8px;margin:10px 0"></div>
			<input type="hidden" name="apft_excluded_ids" id="apft-excl-ids"
				value="<?php 
    echo esc_attr( implode( ',', $apft_excl_current ) );
    ?>">
			<?php 
    if ( !$apft_excl_gedcom ) {
        ?>
				<p class="description"><?php 
        esc_html_e( 'Save the chart with a tree selected to enable person exclusions.', 'ap-family-trees' );
        ?></p>
			<?php 
    }
    ?>
		</div>

		<?php 
    /* ── Gender Colours (Free) ──────────────────────────────────── */
    ?>
		<?php 
    $apft_gender_app = ( apft_cs( 'appearance' ) ?: array() );
    ?>
		<div class="apft-settings-card" style="margin-top:16px">
			<h3 style="margin-top:0"><?php 
    esc_html_e( 'Gender Colours', 'ap-family-trees' );
    ?></h3>
			<p class="description" style="margin-bottom:12px"><?php 
    esc_html_e( 'Customise the colours used to indicate male and female in chart boxes.', 'ap-family-trees' );
    ?></p>
			<table class="form-table apft-appearance-table" style="width:auto">
				<tr>
					<th><?php 
    esc_html_e( 'Male colour', 'ap-family-trees' );
    ?></th>
					<td><input type="color" name="apft_app_gender_m" value="<?php 
    echo esc_attr( $apft_gender_app['genderM'] ?? '#5b8fcf' );
    ?>" data-default="#5b8fcf"><a href="#" class="apft-app-reset" title="<?php 
    esc_attr_e( 'Restore default', 'ap-family-trees' );
    ?>">&#8635;</a></td>
					<th><?php 
    esc_html_e( 'Female colour', 'ap-family-trees' );
    ?></th>
					<td><input type="color" name="apft_app_gender_f" value="<?php 
    echo esc_attr( $apft_gender_app['genderF'] ?? '#c96a8a' );
    ?>" data-default="#c96a8a"><a href="#" class="apft-app-reset" title="<?php 
    esc_attr_e( 'Restore default', 'ap-family-trees' );
    ?>">&#8635;</a></td>
				</tr>
			</table>
		</div>

		<?php 
    /* ── Chart Appearance (Pro+) ─────────────────────────────────── */
    ?>
		<?php 
    // This block will be auto-removed from the Free version.
    ?>
		<?php 
    ?>
		<div class="apft-settings-card" style="margin-top:16px;opacity:.7">
			<h3 style="margin-top:0"><?php 
    esc_html_e( 'Chart Appearance', 'ap-family-trees' );
    ?> <span class="apft-pro-badge">Pro+</span></h3>
			<p><?php 
    esc_html_e( 'Customise box colours, connector style, fonts and more. Available on the Professional plan.', 'ap-family-trees' );
    ?></p>
		</div>
		<?php 
    ?>

		<?php 
    submit_button( ( $edit_id ? __( 'Save Chart', 'ap-family-trees' ) : __( 'Create Chart', 'ap-family-trees' ) ) );
    ?>
		<?php 
}
?>
	</form>
	</div><!-- /add-chart-card -->

	<?php 
if ( !empty( $charts ) ) {
    ?>
	<h2 class="apft-section-heading"><?php 
    esc_html_e( 'All Charts', 'ap-family-trees' );
    ?></h2>
	<div class="apft-section-card apft-table-card">
	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th style="width:5%"><abbr title="<?php 
    esc_attr_e( 'Internal chart record number, also used in the shortcode.', 'ap-family-trees' );
    ?>"><?php 
    esc_html_e( 'ID', 'ap-family-trees' );
    ?></abbr></th>
				<th><?php 
    esc_html_e( 'Name', 'ap-family-trees' );
    ?></th>
				<th><abbr title="<?php 
    esc_attr_e( 'The lineage this chart displays.', 'ap-family-trees' );
    ?>"><?php 
    esc_html_e( 'Lineage', 'ap-family-trees' );
    ?></abbr></th>
				<th><abbr title="<?php 
    esc_attr_e( 'The chart layout style (e.g. Descendant). Controls how the tree is arranged visually.', 'ap-family-trees' );
    ?>"><?php 
    esc_html_e( 'Style', 'ap-family-trees' );
    ?></abbr></th>
				<th><abbr title="<?php 
    esc_attr_e( 'Copy and paste into any page or post to display this chart. The ID in the shortcode matches the chart ID column.', 'ap-family-trees' );
    ?>"><?php 
    esc_html_e( 'Shortcode', 'ap-family-trees' );
    ?></abbr></th>
				<th style="width:15%"><abbr title="<?php 
    esc_attr_e( 'Edit changes chart settings. Delete removes the chart permanently - any page embedding it will show a not-found message.', 'ap-family-trees' );
    ?>"><?php 
    esc_html_e( 'Actions', 'ap-family-trees' );
    ?></abbr></th>
			</tr>
		</thead>
		<tbody>
		<?php 
    foreach ( $charts as $c ) {
        $cs = ( json_decode( $c->settings, true ) ?: array() );
        $style = ( isset( $cs['chart_type'] ) ? APFT_Chart_Types::get_label( $cs['chart_type'] ) : APFT_Chart_Types::get_label( 'descendant' ) );
        ?>
			<tr>
				<td><?php 
        echo esc_html( $c->id );
        ?></td>
				<td><?php 
        echo esc_html( $c->chart_title ?? '' );
        ?></td>
				<td><code><?php 
        echo esc_html( $c->gedcom );
        ?></code></td>
				<td><?php 
        echo esc_html( $style );
        ?></td>
				<td><code>[APFTChart id=<?php 
        echo esc_html( $c->id );
        ?>]</code></td>
				<td>
					<a href="<?php 
        echo esc_url( add_query_arg( array(
            'apft_chart_preview' => (int) $c->id,
            '_wpnonce'           => wp_create_nonce( 'apft_preview_' . (int) $c->id ),
        ), home_url( '/' ) ) );
        ?>" target="_blank" class="button button-small" style="margin-right:6px">
						&#128065; <?php 
        esc_html_e( 'Preview', 'ap-family-trees' );
        ?>
					</a>
					<a href="<?php 
        echo esc_url( admin_url( 'admin.php?page=apft-charts&id=' . (int) $c->id ) );
        ?>">
						<?php 
        esc_html_e( 'Edit', 'ap-family-trees' );
        ?>
					</a>
					&nbsp;|&nbsp;
					<a href="<?php 
        echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=apft-charts&action=delete&id=' . (int) $c->id ), 'apft_delete_chart' ) );
        ?>"
					   onclick="return confirm('<?php 
        esc_attr_e( 'Delete this chart?', 'ap-family-trees' );
        ?>');"
					   style="color:#cc0000">
						<?php 
        esc_html_e( 'Delete', 'ap-family-trees' );
        ?>
					</a>
				</td>
			</tr>
		<?php 
    }
    ?>
		</tbody>
	</table>
	</div><!-- /all-charts-card -->
	<?php 
}
?>
</div>
