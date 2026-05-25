<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file.
/**
 * AP Family Trees - Create Lineage page.
 *
 * Creates a named empty lineage (tree record) with no members yet.
 * Users can then add members manually or import a GEDCOM into it later.
 *
 * Expects:
 *   $error - string|null, validation error message
 *
 * @package AP_Family_Trees
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap apft-admin">
	<?php require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php'; ?>
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Create Lineage', 'ap-family-trees' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-trees' ) ); ?>" class="page-title-action">
		<?php esc_html_e( '&larr; Lineages', 'ap-family-trees' ); ?>
	</a>
	<hr class="wp-header-end">

	<?php if ( $error ) : ?>
	<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
	<?php endif; ?>

	<div class="notice notice-info inline" style="margin-top:12px;">
		<p><?php esc_html_e( 'Give this lineage a name — it will appear across the plugin wherever you select a lineage. You can add members manually after creating it, or import a GEDCOM file into it later.', 'ap-family-trees' ); ?></p>
	</div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=apft-trees&action=create' ) ); ?>" style="margin-top:16px;">
		<?php wp_nonce_field( 'apft_create_lineage', 'apft_create_lineage_nonce' ); ?>

		<div class="apft-edit-card">
			<h2 class="apft-edit-card-title"><?php esc_html_e( 'Lineage Details', 'ap-family-trees' ); ?></h2>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="apft_lineage_name"><?php esc_html_e( 'Lineage Name', 'ap-family-trees' ); ?> <span class="required">*</span></label>
					</th>
					<td>
						<input type="text"
							name="apft_lineage_name"
							id="apft_lineage_name"
							value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_POST['apft_lineage_name'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>"
							class="regular-text"
							required
							placeholder="<?php esc_attr_e( 'e.g. The Smith Family', 'ap-family-trees' ); ?>"
							autofocus>
						<p class="description"><?php esc_html_e( 'A friendly display name for this lineage. A unique identifier (slug) is generated automatically.', 'ap-family-trees' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<p class="submit">
			<input type="submit"
				name="apft_create_lineage"
				id="apft-submit-create-lineage"
				class="button button-primary"
				value="<?php esc_attr_e( 'Create Lineage', 'ap-family-trees' ); ?>">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-trees' ) ); ?>" class="button">
				<?php esc_html_e( 'Cancel', 'ap-family-trees' ); ?>
			</a>
		</p>
	</form>
</div>
