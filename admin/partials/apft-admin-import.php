<?php

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file.
/**
 * AncestorPress - Import page (tab content)
 *
 * @package APFT_Family_Trees
 * @since   0.0.1
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
?>
<!-- tab content: import -->

<div class="apft-intro-card">
	<div class="apft-intro-icon" aria-hidden="true">
		<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="32" height="32" focusable="false">
			<line x1="128" y1="82" x2="128" y2="128" stroke="#F4F2EC" stroke-width="14" stroke-linecap="round"/>
			<line x1="60" y1="128" x2="196" y2="128" stroke="#F4F2EC" stroke-width="14" stroke-linecap="round"/>
			<line x1="60" y1="128" x2="60" y2="174" stroke="#F4F2EC" stroke-width="14" stroke-linecap="round"/>
			<line x1="128" y1="128" x2="128" y2="174" stroke="#F4F2EC" stroke-width="14" stroke-linecap="round"/>
			<line x1="196" y1="128" x2="196" y2="174" stroke="#F4F2EC" stroke-width="14" stroke-linecap="round"/>
			<circle cx="128" cy="56" r="19" fill="none" stroke="#F4F2EC" stroke-width="14"/>
			<circle cx="60" cy="200" r="19" fill="none" stroke="#F4F2EC" stroke-width="14"/>
			<circle cx="128" cy="200" r="19" fill="none" stroke="#F4F2EC" stroke-width="14"/>
			<circle cx="196" cy="200" r="19" fill="none" stroke="#F4F2EC" stroke-width="14"/>
		</svg>
	</div>
	<p><?php 
esc_html_e( 'Import a GEDCOM file exported from any genealogy software such as Ancestry, MacFamilyTree, Gramps, Family Tree Maker, Heredis, and others.', 'ap-family-trees' );
?></p>
</div>

<?php 
// Check whether this user can import another family group.
// Free behaviour is the default; the premium override sits in a sole-condition
// if() so Freemius strips it, taking the licence-gate token with it.
$apft_can_import_more = count( \AncestorPress\Core\Trees_Table::get_all() ) === 0;
if ( !$apft_can_import_more ) {
    ?>
<div class="notice notice-warning inline" style="margin-top:16px; padding:12px 16px">
	<p>
		<strong><?php 
    esc_html_e( 'One family group included in the free plan.', 'ap-family-trees' );
    ?></strong>
		<?php 
    esc_html_e( 'You have already imported a family. Delete it first to import a different one, or upgrade to Pro to manage multiple families.', 'ap-family-trees' );
    ?>
		<?php 
    if ( function_exists( 'apft_fs' ) ) {
        ?>
		<a href="<?php 
        echo esc_url( apft_fs()->get_upgrade_url() );
        ?>" class="button button-primary" style="margin-left:8px"><?php 
        esc_html_e( 'Upgrade to Pro', 'ap-family-trees' );
        ?></a>
		<?php 
    }
    ?>
	</p>
</div>
<?php 
} else {
    ?>
<div class="apft-section-card" style="margin-top:16px">
	<div id="apft-import-form-wrap">

		<div class="apft-field-group">
			<label class="apft-field-label" for="apft-tree-name"><?php 
    esc_html_e( 'Tree name', 'ap-family-trees' );
    ?></label>
			<input type="text" id="apft-tree-name" class="apft-field-input"
			       placeholder="<?php 
    esc_attr_e( 'My Lineage', 'ap-family-trees' );
    ?>">
			<p class="apft-field-desc"><?php 
    esc_html_e( 'A friendly name for this tree. Optional - defaults to the GEDCOM filename.', 'ap-family-trees' );
    ?></p>
		</div>

		<div class="apft-field-group">
			<?php 
    $apft_media_import = function_exists( 'apft_is_pro' ) && apft_is_pro();
    ?>
			<label class="apft-field-label" for="apft-gedcom-file">
				<?php 
    echo ( $apft_media_import ? esc_html__( 'GEDCOM file or archive (.ged, .zip, .gdz)', 'ap-family-trees' ) : esc_html__( 'GEDCOM file (.ged)', 'ap-family-trees' ) );
    ?>
			</label>
			<input type="file" id="apft-gedcom-file" class="apft-file-input"
			       accept="<?php 
    echo esc_attr( ( $apft_media_import ? '.ged,.gedcom,.zip,.gdz' : '.ged,.gedcom' ) );
    ?>">
			<p class="apft-field-desc">
				<?php 
    esc_html_e( 'Maximum file size: 32MB. GEDCOM 5.5 and 5.5.1 supported.', 'ap-family-trees' );
    ?>
				<?php 
    if ( $apft_media_import ) {
        esc_html_e( 'Upload a .zip or .gdz containing your GEDCOM and its media folder to import photos and attach them to each person.', 'ap-family-trees' );
    } else {
        esc_html_e( 'Pro imports photos too: upload a .zip or .gdz of your GEDCOM plus its media folder and each photo is attached to the right person.', 'ap-family-trees' );
    }
    ?>
			</p>
		</div>

		<div style="margin-top:8px">
			<button id="apft-import-btn" class="button button-primary apft-btn-upload" type="button">
				<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
				<?php 
    esc_html_e( 'Import', 'ap-family-trees' );
    ?>
			</button>
		</div>

		<div id="apft-import-progress" style="display:none; margin-top:16px">
			<p><span class="spinner is-active" style="float:none; margin:0 8px 0 0"></span>
			<span id="apft-import-status"><?php 
    esc_html_e( 'Importing... this may take a moment for large trees.', 'ap-family-trees' );
    ?></span></p>
		</div>

		<div id="apft-import-result" style="display:none; margin-top:16px"></div>

	</div>
</div>
<?php 
}
?>

<div class="apft-tips-card">
	<div class="apft-tips-card-header">
		<span class="apft-tips-circle-i" aria-hidden="true">i</span>
		<span class="apft-tips-card-title"><?php 
esc_html_e( 'Tips for a successful import', 'ap-family-trees' );
?></span>
	</div>
	<ul class="apft-tips-check-list">
		<li><?php 
esc_html_e( 'Export GEDCOM from your genealogy software using File > Export > GEDCOM.', 'ap-family-trees' );
?></li>
		<li><?php 
esc_html_e( 'GEDCOM 5.5 and 5.5.1 are supported. GEDCOM 7.0 support is in development.', 'ap-family-trees' );
?></li>
		<li><?php 
esc_html_e( 'Large trees (5,000+ individuals) may take 30-60 seconds to import.', 'ap-family-trees' );
?></li>
		<li><?php 
esc_html_e( 'Each import creates a new tree. To replace an existing tree, delete it first from Lineages.', 'ap-family-trees' );
?></li>
	</ul>
</div>
