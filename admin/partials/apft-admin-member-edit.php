<?php

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file; variables are local scope, not plugin globals.
/**
 * AncestorPress - Member Edit Page
 *
 * @var object      $person  Row object from apft_people.
 * @var object|null $image   Primary image row from apft_profile_images (or null).
 * @var array       $images  All image rows for this person (may be empty).
 * @var string      $back_url URL for the "Back to Members" link.
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
$apft_sex_options = array(
    'M' => __( 'Male', 'ap-family-trees' ),
    'F' => __( 'Female', 'ap-family-trees' ),
    'U' => __( 'Unknown', 'ap-family-trees' ),
);
$apft_burial_types = array(
    ''  => __( '-- Select --', 'ap-family-trees' ),
    '0' => __( 'Burial', 'ap-family-trees' ),
    '1' => __( 'Cremation', 'ap-family-trees' ),
);
$apft_images = ( !empty( $images ) ? (array) $images : array() );
$apft_image_url = ( $image ? $image->url ?? '' : '' );
?>
<div class="wrap apft-admin">
	<?php 
require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php';
?>
	<h1 class="wp-heading-inline">
		<?php 
esc_html_e( 'Edit Member', 'ap-family-trees' );
?>
		<span class="title-count theme-count"><?php 
echo esc_html( ( trim( ($person->firstname ?? '') . ' ' . ($person->lastname ?? '') ) ?: __( '(unnamed)', 'ap-family-trees' ) ) );
?></span>
	</h1>
	<a href="<?php 
echo esc_url( $back_url );
?>" class="page-title-action"><?php 
esc_html_e( '&larr; Back to Members', 'ap-family-trees' );
?></a>
	<hr class="wp-header-end">

	<div class="notice notice-warning">
		<p><?php 
esc_html_e( 'Note: edits made here will be overwritten if this tree is re-imported from a GEDCOM file. Use edits for minor corrections only; fix the source GEDCOM file for permanent changes.', 'ap-family-trees' );
?></p>
	</div>

	<?php 
if ( isset( $_GET['created'] ) && '1' === $_GET['created'] ) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag.
    ?>
	<div class="notice notice-success is-dismissible">
		<p><?php 
    esc_html_e( 'Member created. Complete their details and use the Family Relationships panel below to link parents, spouses, and children.', 'ap-family-trees' );
    ?></p>
	</div>
	<?php 
}
?>

	<?php 
if ( isset( $_GET['updated'] ) && '1' === $_GET['updated'] ) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag.
    ?>
	<div class="notice notice-success is-dismissible">
		<p><?php 
    esc_html_e( 'Member updated.', 'ap-family-trees' );
    ?></p>
	</div>
	<?php 
}
?>

	<?php 
// DB status banner - always visible for quick diagnosis.
$apft_db_priv = (int) ($person->private ?? 0);
$apft_db_liv = (int) ($person->living ?? 0);
?>
	<div style="background:<?php 
echo ( $apft_db_priv ? '#e8f5e9' : '#fff3e0' );
?>;border:1px solid <?php 
echo ( $apft_db_priv ? '#66bb6a' : '#ffa726' );
?>;border-radius:4px;padding:8px 14px;margin-bottom:12px;font-size:13px">
		<strong><?php 
esc_html_e( 'Current DB status:', 'ap-family-trees' );
?></strong>
		<?php 
esc_html_e( 'Private', 'ap-family-trees' );
?>: <strong><?php 
echo ( $apft_db_priv ? 'YES' : 'NO' );
?></strong>
		&nbsp;&nbsp;|&nbsp;&nbsp;
		<?php 
esc_html_e( 'Living', 'ap-family-trees' );
?>: <strong><?php 
echo ( $apft_db_liv ? 'YES' : 'NO' );
?></strong>
		&nbsp;&nbsp;&mdash;&nbsp;&nbsp;
		<em><?php 
esc_html_e( 'This updates only when you click Update Member below.', 'ap-family-trees' );
?></em>
	</div>

	<form method="post" id="apft-member-edit-form">
		<?php 
wp_nonce_field( 'apft_save_member_' . (int) $person->id );
?>
		<input type="hidden" name="apft_person_id" value="<?php 
echo esc_attr( (int) $person->id );
?>">

		<div id="poststuff">
			<div id="post-body" class="metabox-holder columns-2">

				<!-- Main column -->
				<div id="post-body-content">

					<!-- Name & Identity -->
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php 
esc_html_e( 'Name & Identity', 'ap-family-trees' );
?></h2>
						</div>
						<div class="inside">
							<div class="apft-form-grid-2">
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-firstname"><?php 
esc_html_e( 'First / Given Name', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-firstname" name="apft[firstname]" value="<?php 
echo esc_attr( $person->firstname ?? '' );
?>" class="apft-field-input">
									</div>
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-lnprefix"><?php 
esc_html_e( 'Surname Prefix', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-lnprefix" name="apft[lnprefix]" value="<?php 
echo esc_attr( $person->lnprefix ?? '' );
?>" class="apft-field-input" style="max-width:140px">
										<p class="apft-field-desc"><?php 
esc_html_e( 'e.g. van, de, von', 'ap-family-trees' );
?></p>
									</div>
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-nickname"><?php 
esc_html_e( 'Nickname', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-nickname" name="apft[nickname]" value="<?php 
echo esc_attr( $person->nickname ?? '' );
?>" class="apft-field-input">
									</div>
								</div>
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-lastname"><?php 
esc_html_e( 'Last / Surname', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-lastname" name="apft[lastname]" value="<?php 
echo esc_attr( $person->lastname ?? '' );
?>" class="apft-field-input">
									</div>
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-title"><?php 
esc_html_e( 'Title / Prefix', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-title" name="apft[title]" value="<?php 
echo esc_attr( $person->title ?? '' );
?>" class="apft-field-input" style="max-width:140px">
										<p class="apft-field-desc"><?php 
esc_html_e( 'e.g. Dr., Rev., Sir', 'ap-family-trees' );
?></p>
									</div>
									<div class="apft-form-grid-2" style="gap:0 16px">
										<div class="apft-form-col">
											<div class="apft-field-group">
												<label class="apft-field-label" for="apft-suffix"><?php 
esc_html_e( 'Suffix', 'ap-family-trees' );
?></label>
												<input type="text" id="apft-suffix" name="apft[suffix]" value="<?php 
echo esc_attr( $person->suffix ?? '' );
?>" class="apft-field-input" style="max-width:120px">
												<p class="apft-field-desc"><?php 
esc_html_e( 'e.g. Jr., Sr., III', 'ap-family-trees' );
?></p>
											</div>
										</div>
										<div class="apft-form-col">
											<div class="apft-field-group">
												<label class="apft-field-label" for="apft-sex"><?php 
esc_html_e( 'Sex', 'ap-family-trees' );
?></label>
												<select id="apft-sex" name="apft[sex]" style="font-family:'Inter',sans-serif;font-size:12px;padding:5px 8px;border:1px solid rgba(26,26,24,0.18);border-radius:4px">
													<?php 
foreach ( $apft_sex_options as $apft_val => $apft_label ) {
    ?>
													<option value="<?php 
    echo esc_attr( $apft_val );
    ?>" <?php 
    selected( $person->sex ?? 'U', $apft_val );
    ?>><?php 
    echo esc_html( $apft_label );
    ?></option>
													<?php 
}
?>
												</select>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div><!-- /Name & Identity -->

					<!-- Privacy Flags -->
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php 
esc_html_e( 'Privacy Flags', 'ap-family-trees' );
?></h2>
						</div>
						<div class="inside">
							<div class="apft-form-grid-2">
								<div class="apft-form-col">
									<label class="apft-check-label"><input type="checkbox" name="apft[living]" value="1" <?php 
checked( !empty( $person->living ) );
?>><?php 
esc_html_e( 'Mark as living', 'ap-family-trees' );
?></label>
									<p class="apft-field-desc"><?php 
esc_html_e( 'Personal details hidden on the public tree.', 'ap-family-trees' );
?></p>
								</div>
								<div class="apft-form-col">
									<label class="apft-check-label"><input type="checkbox" name="apft[private]" value="1" <?php 
checked( !empty( $person->private ) );
?>><?php 
esc_html_e( 'Mark as private', 'ap-family-trees' );
?></label>
									<p class="apft-field-desc"><?php 
esc_html_e( 'Excluded from all public displays regardless of living status.', 'ap-family-trees' );
?></p>
								</div>
							</div>
						</div>
					</div><!-- /Privacy Flags -->

					<!-- Birth -->
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php 
esc_html_e( 'Birth', 'ap-family-trees' );
?></h2>
						</div>
						<div class="inside">
							<div class="apft-form-grid-2">
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-birthdate"><?php 
esc_html_e( 'Birth Date', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-birthdate" name="apft[birthdate]" value="<?php 
echo esc_attr( $person->birthdate ?? '' );
?>" class="apft-field-input">
										<p class="apft-field-desc"><?php 
esc_html_e( 'GEDCOM format, e.g. 14 JAN 1923 or ABT 1920.', 'ap-family-trees' );
?></p>
									</div>
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-altbirthdate"><?php 
esc_html_e( 'Alt. Birth Date', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-altbirthdate" name="apft[altbirthdate]" value="<?php 
echo esc_attr( $person->altbirthdate ?? '' );
?>" class="apft-field-input">
									</div>
								</div>
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-birthplace"><?php 
esc_html_e( 'Birth Place', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-birthplace" name="apft[birthplace]" value="<?php 
echo esc_attr( $person->birthplace ?? '' );
?>" class="apft-field-input">
									</div>
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-altbirthplace"><?php 
esc_html_e( 'Alt. Birth Place', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-altbirthplace" name="apft[altbirthplace]" value="<?php 
echo esc_attr( $person->altbirthplace ?? '' );
?>" class="apft-field-input">
									</div>
								</div>
							</div>
						</div>
					</div><!-- /Birth -->

					<!-- Death -->
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php 
esc_html_e( 'Death', 'ap-family-trees' );
?></h2>
						</div>
						<div class="inside">
							<div class="apft-form-grid-2">
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-deathdate"><?php 
esc_html_e( 'Death Date', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-deathdate" name="apft[deathdate]" value="<?php 
echo esc_attr( $person->deathdate ?? '' );
?>" class="apft-field-input">
										<p class="apft-field-desc"><?php 
esc_html_e( 'GEDCOM format, e.g. 3 MAR 1987.', 'ap-family-trees' );
?></p>
									</div>
								</div>
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-deathplace"><?php 
esc_html_e( 'Death Place', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-deathplace" name="apft[deathplace]" value="<?php 
echo esc_attr( $person->deathplace ?? '' );
?>" class="apft-field-input">
									</div>
								</div>
							</div>
						</div>
					</div><!-- /Death -->

					<!-- Burial -->
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php 
esc_html_e( 'Burial', 'ap-family-trees' );
?></h2>
						</div>
						<div class="inside">
							<div class="apft-form-grid-2">
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-burialdate"><?php 
esc_html_e( 'Burial / Cremation Date', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-burialdate" name="apft[burialdate]" value="<?php 
echo esc_attr( $person->burialdate ?? '' );
?>" class="apft-field-input">
									</div>
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-burialtype"><?php 
esc_html_e( 'Type', 'ap-family-trees' );
?></label>
										<select id="apft-burialtype" name="apft[burialtype]" style="font-family:'Inter',sans-serif;font-size:12px;padding:5px 8px;border:1px solid rgba(26,26,24,0.18);border-radius:4px">
											<?php 
foreach ( $apft_burial_types as $apft_val => $apft_label ) {
    ?>
											<option value="<?php 
    echo esc_attr( $apft_val );
    ?>" <?php 
    selected( (string) ($person->burialtype ?? ''), $apft_val );
    ?>><?php 
    echo esc_html( $apft_label );
    ?></option>
											<?php 
}
?>
										</select>
									</div>
								</div>
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-burialplace"><?php 
esc_html_e( 'Burial / Cremation Place', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-burialplace" name="apft[burialplace]" value="<?php 
echo esc_attr( $person->burialplace ?? '' );
?>" class="apft-field-input">
									</div>
								</div>
							</div>
						</div>
					</div><!-- /Burial -->

					<!-- Religious Events -->
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php 
esc_html_e( 'Religious Events', 'ap-family-trees' );
?></h2>
						</div>
						<div class="inside">
							<div class="apft-form-grid-2">
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-baptdate"><?php 
esc_html_e( 'Baptism Date', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-baptdate" name="apft[baptdate]" value="<?php 
echo esc_attr( $person->baptdate ?? '' );
?>" class="apft-field-input">
									</div>
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-confdate"><?php 
esc_html_e( 'Confirmation Date', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-confdate" name="apft[confdate]" value="<?php 
echo esc_attr( $person->confdate ?? '' );
?>" class="apft-field-input">
									</div>
								</div>
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-baptplace"><?php 
esc_html_e( 'Baptism Place', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-baptplace" name="apft[baptplace]" value="<?php 
echo esc_attr( $person->baptplace ?? '' );
?>" class="apft-field-input">
									</div>
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-confplace"><?php 
esc_html_e( 'Confirmation Place', 'ap-family-trees' );
?></label>
										<input type="text" id="apft-confplace" name="apft[confplace]" value="<?php 
echo esc_attr( $person->confplace ?? '' );
?>" class="apft-field-input">
									</div>
								</div>
							</div>
						</div>
					</div><!-- /Religious Events -->

				
		<?php 
// This block will be auto-removed from the Free version.
?>
		<?php 
// end premium-only block (Custom Fields)
?>

		<?php 
require_once APFT_DIR . 'admin/partials/apft-admin-member-families.php';
?>

				</div><!-- /post-body-content -->

				<!-- Sidebar column -->
				<div id="postbox-container-1" class="postbox-container">

					<!-- Save -->
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php 
esc_html_e( 'Save', 'ap-family-trees' );
?></h2>
						</div>
						<div class="inside">
							<?php 
submit_button(
    __( 'Update Member', 'ap-family-trees' ),
    'primary',
    'apft_save_member',
    false
);
?>
							<a href="<?php 
echo esc_url( $back_url );
?>" class="button button-secondary" style="margin-left:4px;"><?php 
esc_html_e( 'Cancel', 'ap-family-trees' );
?></a>
							<div style="margin-top:10px;padding-top:10px;border-top:1px solid #f0f0f0;">
								<a href="<?php 
echo esc_url( $view_profile_url );
?>" target="_blank" rel="noopener" class="apft-view-profile-link">
									<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-2px;margin-right:3px;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
									<?php 
esc_html_e( 'View Profile', 'ap-family-trees' );
?>
								</a>
							</div>
						</div>
					</div>

					<!-- Profile Photo & Gallery -->
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php 
esc_html_e( 'Profile Photo &amp; Gallery', 'ap-family-trees' );
?></h2>
						</div>
						<div class="inside">
							<p class="description" style="margin-bottom:12px;"><?php 
esc_html_e( 'First photo is used in chart boxes. Add captions to describe people or context.', 'ap-family-trees' );
?></p>
							<div id="apft-gallery-items" class="apft-gallery-card-grid">
							<?php 
foreach ( $apft_images as $apft_gi => $apft_gimg ) {
    ?>
								<div class="apft-gallery-card" data-index="<?php 
    echo esc_attr( $apft_gi );
    ?>">
									<div class="apft-gallery-card-img-wrap">
										<img src="<?php 
    echo esc_url( $apft_gimg->url ?? '' );
    ?>" class="apft-gallery-card-img" alt="">
										<?php 
    if ( 0 === $apft_gi ) {
        ?>
										<span class="apft-gallery-primary-badge"><?php 
        esc_html_e( 'Primary', 'ap-family-trees' );
        ?></span>
										<?php 
    } else {
        ?>
										<button type="button" class="apft-gallery-make-primary" title="<?php 
        esc_attr_e( 'Make this the primary photo', 'ap-family-trees' );
        ?>"><?php 
        esc_html_e( 'Make Primary', 'ap-family-trees' );
        ?></button>
										<?php 
    }
    ?>
										<button type="button" class="apft-gallery-remove" title="<?php 
    esc_attr_e( 'Remove', 'ap-family-trees' );
    ?>">&#10005;</button>
									</div>
									<div class="apft-gallery-card-body">
										<input type="hidden" name="apft_gallery[<?php 
    echo esc_attr( $apft_gi );
    ?>][id]" value="<?php 
    echo esc_attr( $apft_gimg->id );
    ?>">
										<input type="hidden" name="apft_gallery[<?php 
    echo esc_attr( $apft_gi );
    ?>][url]" value="<?php 
    echo esc_attr( $apft_gimg->url ?? '' );
    ?>">
										<input type="text"
											name="apft_gallery[<?php 
    echo esc_attr( $apft_gi );
    ?>][caption]"
											value="<?php 
    echo esc_attr( $apft_gimg->caption ?? '' );
    ?>"
											placeholder="<?php 
    esc_attr_e( 'Add a caption&hellip;', 'ap-family-trees' );
    ?>"
											class="widefat">
									</div>
								</div>
							<?php 
}
?>
							</div>
							<p style="margin-top:12px;">
								<button type="button" id="apft-add-photo" class="button button-secondary">+ <?php 
esc_html_e( 'Add Photo', 'ap-family-trees' );
?></button>
							</p>
						</div>
					</div><!-- /Profile Photo & Gallery -->

					<!-- Reference -->
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php 
esc_html_e( 'Reference', 'ap-family-trees' );
?></h2>
						</div>
						<div class="inside">
							<!-- Stacked layout: form-table is designed for full-width pages,
							     not narrow sidebar columns. -->
							<p class="apft-ref-row">
								<span class="apft-ref-label"><?php 
esc_html_e( 'GEDCOM Ref.', 'ap-family-trees' );
?></span>
								<code><?php 
echo esc_html( $person->personID ?? '' );
?></code>
							</p>
							<p class="apft-ref-row">
								<span class="apft-ref-label"><?php 
esc_html_e( 'Lineage', 'ap-family-trees' );
?></span>
								<code><?php 
echo esc_html( $person->gedcom ?? '' );
?></code>
							</p>
							<p class="apft-ref-row">
								<label for="apft-branch" class="apft-ref-label"><?php 
esc_html_e( 'Branch', 'ap-family-trees' );
?></label>
								<input type="text" id="apft-branch" name="apft[branch]" value="<?php 
echo esc_attr( $person->branch ?? '' );
?>" class="widefat">
								<span class="description"><?php 
esc_html_e( 'Optional label for a branch of the tree.', 'ap-family-trees' );
?></span>
							</p>
							<p class="apft-ref-row">
								<span class="apft-ref-label"><?php 
esc_html_e( 'DB ID', 'ap-family-trees' );
?></span>
								<code><?php 
echo esc_html( (int) $person->id );
?></code>
							</p>
						</div>
					</div><!-- /Reference -->

				</div><!-- /sidebar -->

			</div><!-- /post-body -->
		</div><!-- /poststuff -->

	</form>
</div>
