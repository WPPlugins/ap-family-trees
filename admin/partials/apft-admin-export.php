<?php

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file; variables are local scope, not plugin globals.
/**
 * AncestorPress - Export GEDCOM page
 *
 * Pro feature. Free users see an upgrade prompt.
 * Pro users get a plain HTML form that POSTs directly to admin-post.php.
 * The server streams the GEDCOM file as a download - no file is written to
 * the public filesystem.
 *
 * @package APFT_Family_Trees
 * @since   0.0.1
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
$apft_trees = ANFT_Trees_Table::get_all();
// True for any paying customer with premium version installed.
// This block will be auto-removed from the Free version.
$apft_is_pro = false;
?>
<!-- tab content: export -->

	<?php 
if ( !$apft_is_pro ) {
    ?>

	<div class="notice notice-info inline" style="margin-top:16px">
		<p>
			<strong><?php 
    esc_html_e( 'GEDCOM export is available on Pro and Pro+ plans.', 'ap-family-trees' );
    ?></strong>
			<?php 
    esc_html_e( 'Upgrade to export your lineage as a GEDCOM 5.5.1 file, compatible with Ancestry, MacFamilyTree, Gramps, and other genealogy software.', 'ap-family-trees' );
    ?>
		</p>
		<p>
			<a href="<?php 
    echo esc_url( admin_url( 'admin.php?page=apft-pricing' ) );
    ?>" class="button button-primary">
				<?php 
    esc_html_e( 'Upgrade to Pro or Pro+', 'ap-family-trees' );
    ?>
			</a>
		</p>
	</div>

	<?php 
} else {
    ?>

	<p><?php 
    esc_html_e( 'Export a lineage as a GEDCOM 5.5.1 file, compatible with Ancestry, MacFamilyTree, Gramps, and other genealogy software.', 'ap-family-trees' );
    ?></p>

	<?php 
    if ( empty( $apft_trees ) ) {
        ?>
	<div class="notice notice-warning inline">
		<p><?php 
        esc_html_e( 'No trees found. Import a GEDCOM file first.', 'ap-family-trees' );
        ?></p>
	</div>
	<?php 
    } else {
        ?>

	<form method="post" action="<?php 
        echo esc_url( admin_url( 'admin-post.php' ) );
        ?>" id="apft-export-form">
		<input type="hidden" name="action" value="apft_export_gedcom">
		<?php 
        wp_nonce_field( 'apft_export_gedcom_nonce', 'apft_export_nonce' );
        ?>

		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="apft-export-tree"><?php 
        esc_html_e( 'Select lineage to export', 'ap-family-trees' );
        ?></label>
				</th>
				<td>
					<select id="apft-export-tree" name="gedcom" required>
						<option value=""><?php 
        esc_html_e( '-- Select a lineage --', 'ap-family-trees' );
        ?></option>
						<?php 
        foreach ( $apft_trees as $apft_tree ) {
            ?>
						<option value="<?php 
            echo esc_attr( $apft_tree->gedcom );
            ?>">
							<?php 
            echo esc_html( ( $apft_tree->treename ? $apft_tree->treename : $apft_tree->gedcom ) );
            ?>
						</option>
						<?php 
        }
        ?>
					</select>
				</td>
			</tr>
		</table>

		<p>
			<button id="apft-export-btn" class="button button-primary" type="submit">
				<?php 
        esc_html_e( 'Export GEDCOM', 'ap-family-trees' );
        ?>
			</button>
			<span id="apft-export-status" style="margin-left:12px;color:#646970;"></span>
		</p>

		<p class="description">
			<?php 
        esc_html_e( 'The exported file includes all people, families, events, and notes. Living person privacy flags are preserved in the exported file.', 'ap-family-trees' );
        ?>
		</p>
	</form>

	<?php 
    }
    ?>
	<?php 
}