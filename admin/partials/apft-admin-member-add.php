<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file; variables are local scope.
/**
 * AP Family Trees - Add Member page.
 *
 * Expects:
 *   $trees         - array of tree row objects
 *   $selected_tree - string, pre-selected gedcom slug (may be empty)
 *   $error         - string or null, error message to display
 *
 * @package AP_Family_Trees
 * @since   0.5.9
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$apft_sex_options = array(
	'U' => __( 'Unknown', 'ap-family-trees' ),
	'M' => __( 'Male', 'ap-family-trees' ),
	'F' => __( 'Female', 'ap-family-trees' ),
);
?>
<div class="wrap apft-admin">
	<?php require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php'; ?>
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Add Member', 'ap-family-trees' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-people' ) ); ?>" class="page-title-action">
		<?php esc_html_e( '&larr; All Members', 'ap-family-trees' ); ?>
	</a>
	<hr class="wp-header-end">

	<?php if ( $error ) : ?>
	<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
	<?php endif; ?>

	<div class="notice notice-info inline" style="margin-top:12px">
		<p><?php esc_html_e( 'Add a member to an existing lineage. All fields except Lineage and First or Last Name are optional - you can fill in dates on the Edit Member page after saving.', 'ap-family-trees' ); ?></p>
		<p><?php esc_html_e( 'Note: re-importing a GEDCOM file into the same lineage will overwrite all records, including manually added members. Consider creating a separate lineage for manual additions.', 'ap-family-trees' ); ?></p>
	</div>

	<form method="post" id="apft-add-member-form" style="margin-top:16px">
		<?php wp_nonce_field( 'apft_add_member' ); ?>
		<input type="hidden" name="apft_add_member" value="1">

		<div id="poststuff">
			<div id="post-body" class="metabox-holder columns-2">

				<!-- Main column -->
				<div id="post-body-content">

					<!-- Tree selection -->
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php esc_html_e( 'Lineage', 'ap-family-trees' ); ?></h2>
						</div>
						<div class="inside">
							<?php if ( empty( $trees ) ) : ?>
							<div class="notice notice-info inline" style="margin:0 0 12px;">
								<p><?php esc_html_e( 'No lineages yet. Enter a name below to create your first one â it will be set up automatically when you save this member.', 'ap-family-trees' ); ?></p>
							</div>
							<div class="apft-field-group">
								<label class="apft-field-label" for="apft-new-lineage-name"><?php esc_html_e( 'New Lineage Name', 'ap-family-trees' ); ?> <span class="required">*</span></label>
								<input type="text" id="apft-new-lineage-name" name="apft_new_lineage_name"
									class="apft-field-input"
									placeholder="<?php esc_attr_e( 'e.g. The Smith Family', 'ap-family-trees' ); ?>">
								<p class="apft-field-desc"><?php esc_html_e( 'A display name for this lineage. You can add more from the Lineages page later.', 'ap-family-trees' ); ?></p>
							</div>
							<?php elseif ( 1 === count( $trees ) ) : ?>
							<input type="hidden" name="apft_gedcom" value="<?php echo esc_attr( $trees[0]->gedcom ); ?>">
							<p>
								<strong><?php echo esc_html( $trees[0]->treename ?: $trees[0]->gedcom ); ?></strong>
								<span class="description"> &mdash; <?php echo esc_html( $trees[0]->gedcom ); ?></span>
							</p>
							<?php else : ?>
							<div class="apft-field-group">
								<label class="apft-field-label" for="apft-add-gedcom"><?php esc_html_e( 'Select lineage', 'ap-family-trees' ); ?></label>
								<select id="apft-add-gedcom" name="apft_gedcom" required style="max-width:340px">
									<option value=""><?php esc_html_e( '-- Select a lineage --', 'ap-family-trees' ); ?></option>
									<?php foreach ( $trees as $apft_t ) : ?>
									<option value="<?php echo esc_attr( $apft_t->gedcom ); ?>" <?php selected( $selected_tree, $apft_t->gedcom ); ?>>
										<?php echo esc_html( $apft_t->treename ?: $apft_t->gedcom ); ?>
									</option>
									<?php endforeach; ?>
								</select>
							</div>
							<?php endif; ?>
						</div>
					</div><!-- /Tree -->

					<!-- Name -->
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php esc_html_e( 'Name', 'ap-family-trees' ); ?></h2>
						</div>
						<div class="inside">
							<div class="apft-form-grid-2">
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-add-firstname"><?php esc_html_e( 'First / Given Name', 'ap-family-trees' ); ?></label>
										<input type="text" id="apft-add-firstname" name="apft_firstname"
											value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_POST['apft_firstname'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>"
											class="apft-field-input" autocomplete="given-name">
									</div>
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-add-lnprefix"><?php esc_html_e( 'Surname Prefix', 'ap-family-trees' ); ?></label>
										<input type="text" id="apft-add-lnprefix" name="apft_lnprefix"
											value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_POST['apft_lnprefix'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>"
											class="apft-field-input" style="max-width:140px"
											placeholder="<?php esc_attr_e( 'e.g. van, de, von', 'ap-family-trees' ); ?>">
									</div>
								</div>
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-add-lastname"><?php esc_html_e( 'Last / Surname', 'ap-family-trees' ); ?></label>
										<input type="text" id="apft-add-lastname" name="apft_lastname"
											value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_POST['apft_lastname'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>"
											class="apft-field-input" autocomplete="family-name">
									</div>
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-add-sex"><?php esc_html_e( 'Sex', 'ap-family-trees' ); ?></label>
										<select id="apft-add-sex" name="apft_sex" style="font-family:'Inter',sans-serif;font-size:12px;padding:5px 8px;border:1px solid rgba(26,26,24,0.18);border-radius:4px">
											<?php foreach ( $apft_sex_options as $apft_val => $apft_label ) :
												$apft_sel = isset( $_POST['apft_sex'] ) ? sanitize_key( wp_unslash( $_POST['apft_sex'] ) ) : 'U'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
											?>
											<option value="<?php echo esc_attr( $apft_val ); ?>" <?php selected( $apft_sel, $apft_val ); ?>><?php echo esc_html( $apft_label ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
								</div>
							</div>
						</div>
					</div><!-- /Name -->

					<!-- Birth & Death -->
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php esc_html_e( 'Birth &amp; Death', 'ap-family-trees' ); ?></h2>
						</div>
						<div class="inside">
							<div class="apft-form-grid-2">
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-add-birthdate"><?php esc_html_e( 'Birth Date', 'ap-family-trees' ); ?></label>
										<input type="text" id="apft-add-birthdate" name="apft_birthdate"
											value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_POST['apft_birthdate'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>"
											class="apft-field-input"
											placeholder="<?php esc_attr_e( 'e.g. 14 JAN 1923', 'ap-family-trees' ); ?>">
									</div>
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-add-birthplace"><?php esc_html_e( 'Birth Place', 'ap-family-trees' ); ?></label>
										<input type="text" id="apft-add-birthplace" name="apft_birthplace"
											value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_POST['apft_birthplace'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>"
											class="apft-field-input">
									</div>
								</div>
								<div class="apft-form-col">
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-add-deathdate"><?php esc_html_e( 'Death Date', 'ap-family-trees' ); ?></label>
										<input type="text" id="apft-add-deathdate" name="apft_deathdate"
											value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_POST['apft_deathdate'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>"
											class="apft-field-input"
											placeholder="<?php esc_attr_e( 'e.g. 3 MAR 1987', 'ap-family-trees' ); ?>">
									</div>
									<div class="apft-field-group">
										<label class="apft-field-label" for="apft-add-deathplace"><?php esc_html_e( 'Death Place', 'ap-family-trees' ); ?></label>
										<input type="text" id="apft-add-deathplace" name="apft_deathplace"
											value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_POST['apft_deathplace'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>"
											class="apft-field-input">
									</div>
								</div>
							</div>
						</div>
					</div><!-- /Birth & Death -->

				</div><!-- /post-body-content -->

				<!-- Sidebar -->
				<div id="postbox-container-1" class="postbox-container">
					<div class="postbox">
						<div class="postbox-header">
							<h2 class="hndle"><?php esc_html_e( 'Save', 'ap-family-trees' ); ?></h2>
						</div>
						<div class="inside">
							<?php submit_button( __( 'Add Member', 'ap-family-trees' ), 'primary', 'apft_add_member_submit', false ); ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-people' ) ); ?>" class="button button-secondary" style="margin-left:4px">
								<?php esc_html_e( 'Cancel', 'ap-family-trees' ); ?>
							</a>
							<p class="description" style="margin-top:12px">
								<?php esc_html_e( 'After saving you will be taken to the full Edit Member page where you can add more details and link family relationships.', 'ap-family-trees' ); ?>
							</p>
						</div>
					</div>
				</div><!-- /sidebar -->

			</div><!-- /post-body -->
		</div><!-- /poststuff -->
	</form>
</div>
