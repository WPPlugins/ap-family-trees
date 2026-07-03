<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file; variables are local scope.
/**
 * AP Family Trees - Add Family page.
 *
 * Expects:
 *   $trees         - array of tree row objects
 *   $selected_tree - string, pre-selected gedcom slug (may be empty)
 *   $people        - array of person objects for the selected tree (may be empty)
 *   $error         - string|null, validation error message
 *
 * @package AP_Family_Trees
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap apft-admin">
	<?php require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php'; ?>
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Add Family Group', 'ap-family-trees' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-families' . ( $selected_tree ? '&tree=' . rawurlencode( $selected_tree ) : '' ) ) ); ?>" class="page-title-action">
		<?php esc_html_e( '&larr; Family Groups', 'ap-family-trees' ); ?>
	</a>
	<hr class="wp-header-end">

	<?php if ( $error ) : ?>
	<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
	<?php endif; ?>

	<div class="notice notice-info inline" style="margin-top:12px">
		<p><?php esc_html_e( 'Add a family unit (couple) to an existing lineage. Select the lineage first — the husband and wife dropdowns will populate with people already in that tree. Both husband and wife are optional; you can add them later by editing the family record.', 'ap-family-trees' ); ?></p>
	</div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=apft-families&action=add' ) ); ?>" id="apft-add-family-form">
		<?php wp_nonce_field( 'apft_add_family', 'apft_add_family_nonce' ); ?>

		<div class="apft-edit-card" style="margin-top:16px;">
			<h2 class="apft-edit-card-title"><?php esc_html_e( 'Family Details', 'ap-family-trees' ); ?></h2>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="apft_fam_tree"><?php esc_html_e( 'Lineage', 'ap-family-trees' ); ?> <span class="required">*</span></label>
					</th>
					<td>
						<select name="tree" id="apft_fam_tree" required class="regular-text" onchange="this.form.submit()">
							<option value=""><?php esc_html_e( '-- Select a lineage --', 'ap-family-trees' ); ?></option>
							<?php foreach ( $trees as $apft_t ) : ?>
							<option value="<?php echo esc_attr( $apft_t->gedcom ); ?>" <?php selected( $selected_tree, $apft_t->gedcom ); ?>>
								<?php echo esc_html( $apft_t->treename ?: $apft_t->gedcom ); ?>
							</option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Select a lineage to load the member lists for husband and wife.', 'ap-family-trees' ); ?></p>
					</td>
				</tr>

				<?php if ( $selected_tree && ! empty( $people ) ) : ?>
				<tr>
					<th scope="row">
						<label for="apft_fam_husband"><?php esc_html_e( 'Husband', 'ap-family-trees' ); ?></label>
					</th>
					<td>
						<select name="husband" id="apft_fam_husband" class="regular-text">
							<option value=""><?php esc_html_e( '-- None / Unknown --', 'ap-family-trees' ); ?></option>
							<?php foreach ( $people as $apft_p ) :
								$apft_label = trim( ( $apft_p->firstname ?? '' ) . ' ' . ( $apft_p->lastname ?? '' ) );
								$apft_label = $apft_label ?: $apft_p->personID;
								$apft_sex   = $apft_p->sex ?? 'U';
								if ( 'F' === $apft_sex ) { continue; } // skip known female
							?>
							<option value="<?php echo esc_attr( $apft_p->personID ); ?>">
								<?php echo esc_html( $apft_label ); ?> (<?php echo esc_html( $apft_p->personID ); ?>)
							</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="apft_fam_wife"><?php esc_html_e( 'Wife', 'ap-family-trees' ); ?></label>
					</th>
					<td>
						<select name="wife" id="apft_fam_wife" class="regular-text">
							<option value=""><?php esc_html_e( '-- None / Unknown --', 'ap-family-trees' ); ?></option>
							<?php foreach ( $people as $apft_p ) :
								$apft_label = trim( ( $apft_p->firstname ?? '' ) . ' ' . ( $apft_p->lastname ?? '' ) );
								$apft_label = $apft_label ?: $apft_p->personID;
								$apft_sex   = $apft_p->sex ?? 'U';
								if ( 'M' === $apft_sex ) { continue; } // skip known male
							?>
							<option value="<?php echo esc_attr( $apft_p->personID ); ?>">
								<?php echo esc_html( $apft_label ); ?> (<?php echo esc_html( $apft_p->personID ); ?>)
							</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<?php elseif ( $selected_tree ) : ?>
				<tr>
					<td colspan="2">
						<div class="notice notice-warning inline">
							<p><?php esc_html_e( 'No members found in this tree yet. Import a GEDCOM or add members first, then return here to create a family.', 'ap-family-trees' ); ?></p>
						</div>
					</td>
				</tr>
				<?php endif; ?>

				<tr>
					<th scope="row">
						<label for="apft_fam_married_date"><?php esc_html_e( 'Marriage Date', 'ap-family-trees' ); ?></label>
					</th>
					<td>
						<input type="text"
							name="married_date"
							id="apft_fam_married_date"
							value=""
							class="regular-text"
							placeholder="<?php esc_attr_e( 'e.g. 15 JUN 1985 or ABT 1820', 'ap-family-trees' ); ?>">
						<p class="description"><?php esc_html_e( 'Optional. Use GEDCOM date format: DD MON YYYY, ABT YYYY, BEF YYYY, AFT YYYY etc.', 'ap-family-trees' ); ?></p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="apft_fam_married_place"><?php esc_html_e( 'Marriage Place', 'ap-family-trees' ); ?></label>
					</th>
					<td>
						<input type="text"
							name="married_place"
							id="apft_fam_married_place"
							value=""
							class="large-text"
							placeholder="<?php esc_attr_e( 'e.g. Edinburgh, Scotland', 'ap-family-trees' ); ?>">
					</td>
				</tr>
			</table>
		</div>

		<?php if ( $selected_tree ) : ?>
		<p class="submit">
			<input type="submit"
				name="apft_add_family"
				id="apft-submit-add-family"
				class="button button-primary"
				value="<?php esc_attr_e( 'Add Family Group', 'ap-family-trees' ); ?>">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-families&tree=' . rawurlencode( $selected_tree ) ) ); ?>" class="button">
				<?php esc_html_e( 'Cancel', 'ap-family-trees' ); ?>
			</a>
		</p>
		<?php endif; ?>
	</form>
</div>
