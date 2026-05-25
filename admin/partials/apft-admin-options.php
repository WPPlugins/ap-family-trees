<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file.
/**
 * AncestorPress - Options page
 *
 * @package APFT_Family_Trees
 * @since   0.0.1
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$apft_saved = false;
if ( isset( $_POST['apft_options_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['apft_options_nonce'] ) ), 'apft_save_options' ) ) {
	$apft_saved = true;
	update_option( 'apft_show_credit', isset( $_POST['apft_show_credit'] ) ? 1 : 0 );
	update_option( 'apft_profile_page_id', absint( wp_unslash( $_POST['apft_profile_page_id'] ?? 0 ) ) );
}
?>
<div class="wrap apft-admin">
	<?php require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php'; ?>
	<h1 class="wp-heading-inline"><?php esc_html_e( 'AP Family Trees Options', 'ap-family-trees' ); ?></h1>
	<hr class="wp-header-end">

	<?php if ( $apft_saved ) : ?>
	<div class="notice notice-success is-dismissible">
		<p><?php esc_html_e( 'Settings saved.', 'ap-family-trees' ); ?></p>
	</div>
	<?php endif; ?>

	<form method="post" action="">
		<?php wp_nonce_field( 'apft_save_options', 'apft_options_nonce' ); ?>

		<!-- Display -->
		<div class="apft-options-card">
			<h2 class="apft-options-section-title"><?php esc_html_e( 'Display', 'ap-family-trees' ); ?></h2>

			<div class="apft-options-row">
				<div class="apft-options-label-wrap">
					<span class="apft-options-label"><?php esc_html_e( 'Show profile thumbnails in chart', 'ap-family-trees' ); ?></span>
				</div>
				<label class="apft-toggle">
					<input type="checkbox" name="show_thumbnail" value="1" <?php checked( get_option( 'apft_ft_show_thumbnail', 0 ), 1 ); ?>>
					<span class="apft-toggle-slider"></span>
				</label>
			</div>

			<div class="apft-options-row">
				<div class="apft-options-label-wrap">
					<span class="apft-options-label"><?php esc_html_e( 'Thumbnail size', 'ap-family-trees' ); ?></span>
				</div>
				<select name="thumbnail_size" style="font-family:'Inter',sans-serif;font-size:12px;padding:5px 8px;border:1px solid rgba(26,26,24,0.18);border-radius:4px">
					<option value="thumbnail" <?php selected( get_option( 'apft_ft_thumbnail_size', 'thumbnail' ), 'thumbnail' ); ?>><?php esc_html_e( 'Thumbnail (150px)', 'ap-family-trees' ); ?></option>
					<option value="medium" <?php selected( get_option( 'apft_ft_thumbnail_size', 'thumbnail' ), 'medium' ); ?>><?php esc_html_e( 'Medium (300px)', 'ap-family-trees' ); ?></option>
				</select>
			</div>
		</div>

		<!-- Privacy -->
		<div class="apft-options-card">
			<h2 class="apft-options-section-title"><?php esc_html_e( 'Privacy', 'ap-family-trees' ); ?></h2>

			<div class="apft-options-row">
				<div class="apft-options-label-wrap">
					<span class="apft-options-label"><?php esc_html_e( 'Living person year cutoff', 'ap-family-trees' ); ?></span>
					<span class="apft-options-desc"><?php esc_html_e( 'People born within this many years of today are considered potentially living and suppressed in public view. Default: 100.', 'ap-family-trees' ); ?></span>
				</div>
				<input type="number" name="living_year_cutoff"
				       value="<?php echo esc_attr( get_option( 'apft_ft_living_year_cutoff', 100 ) ); ?>"
				       min="50" max="150"
				       style="width:70px;font-family:'Inter',sans-serif;font-size:12px;padding:5px 8px;border:1px solid rgba(26,26,24,0.18);border-radius:4px;text-align:center">
			</div>

			<div class="apft-options-row">
				<div class="apft-options-label-wrap">
					<span class="apft-options-label"><?php esc_html_e( 'Mark new imports as private by default', 'ap-family-trees' ); ?></span>
				</div>
				<label class="apft-toggle">
					<input type="checkbox" name="private_default" value="1" <?php checked( get_option( 'apft_ft_private_default', 0 ), 1 ); ?>>
					<span class="apft-toggle-slider"></span>
				</label>
			</div>
		</div>

		<!-- Shortcode Reference (read-only, outside <form> logic) -->
		<div class="apft-options-card">
			<h2 class="apft-options-section-title"><?php esc_html_e( 'Shortcode Reference', 'ap-family-trees' ); ?></h2>

			<?php
			// All plans
			$apft_shortcodes_free = array(
				__( 'Display a chart', 'ap-family-trees' )               => '[APFTChart id=1]',
				__( 'Display a family chart', 'ap-family-trees' )        => '[apft-family-tree family=your-lineage-id]',
				__( 'Display from a specific root', 'ap-family-trees' )  => '[apft-family-tree family=your-lineage-id root=123]',
				__( 'List all members in a lineage', 'ap-family-trees' )  => '[apft-family-members tree=your-lineage-id]',
				__( 'List all members site-wide', 'ap-family-trees' )     => '[apft-members]',
			);
			// Pro and Pro Plus only
			$apft_shortcodes_pro = array(
				__( 'Member search (Pro)', 'ap-family-trees' )           => '[apft-search tree=your-lineage-id]',
				__( 'Member profile page (Pro)', 'ap-family-trees' )     => '[apft-profile person=I1 tree=your-lineage-id]',
				__( 'Compact profile card (Pro)', 'ap-family-trees' )    => '[apft-profile person=I1 tree=your-lineage-id compact=true]',
			);
			// Pro Plus only
			$apft_shortcodes_proplus = array(
				__( 'Member directory (Pro Plus)', 'ap-family-trees' )   => '[apft-member-index tree=your-lineage-id]',
			);

			$apft_all_shortcodes = $apft_shortcodes_free;
			if ( apft_is_pro() ) {
				$apft_all_shortcodes = array_merge( $apft_all_shortcodes, $apft_shortcodes_pro );
			}
			if ( apft_is_pro_plus() ) {
				$apft_all_shortcodes = array_merge( $apft_all_shortcodes, $apft_shortcodes_proplus );
			}

			$apft_plan_note = apft_is_pro_plus()
				? __( 'Pro Plus plan: Descendant, Ancestor, Pedigree, Hourglass, Horizontal, Compact Text, Ancestor Horizontal charts.', 'ap-family-trees' )
				: ( apft_is_pro()
					? __( 'Pro plan: Descendant, Ancestor and Pedigree charts available.', 'ap-family-trees' )
					: __( 'Free plan: Descendant chart available. Upgrade to Pro for Ancestor/Pedigree; Pro Plus for Hourglass, Horizontal and Compact Text.', 'ap-family-trees' )
				);
			?>
			<p class="description" style="margin-bottom:12px;"><?php echo esc_html( $apft_plan_note ); ?></p>
			<?php foreach ( $apft_all_shortcodes as $apft_label => $apft_code ) : ?>
			<div class="apft-shortcode-row">
				<span class="apft-shortcode-label"><?php echo esc_html( $apft_label ); ?></span>
				<div class="apft-shortcode-field">
					<input type="text" class="apft-shortcode-input" value="<?php echo esc_attr( $apft_code ); ?>" readonly>
					<button type="button" class="apft-copy-btn" data-copy="<?php echo esc_attr( $apft_code ); ?>" title="<?php esc_attr_e( 'Copy to clipboard', 'ap-family-trees' ); ?>">
						<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
					</button>
				</div>
			</div>
			<?php endforeach; ?>
		</div>

		<button type="submit" class="button button-primary apft-btn-upload">
			<?php esc_html_e( 'Save Settings', 'ap-family-trees' ); ?>
		</button>
		<table class="form-table" role="presentation" style="margin-top:24px">
			<tr>
				<th scope="row"><?php esc_html_e( 'Member profile page', 'ap-family-trees' ); ?></th>
				<td>
					<?php
					wp_dropdown_pages( array(
						'name'              => 'apft_profile_page_id',
						'id'                => 'apft_profile_page_id',
						'selected'          => (int) get_option( 'apft_profile_page_id', 0 ),
						'show_option_none'  => __( '&mdash; None (use default) &mdash;', 'ap-family-trees' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_dropdown_pages escapes its own output; &mdash; must be preserved as HTML entity.
						'option_none_value' => '0',
					) );
					?>
					<p class="description">
						<?php esc_html_e( 'Create a WordPress page, add [apft-profile] as its content, then select it here. Required for Divi, Elementor, and other page builders to render member profiles correctly.', 'ap-family-trees' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Credit link', 'ap-family-trees' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="apft_show_credit" value="1" <?php checked( get_option( 'apft_show_credit', 0 ), 1 ); ?>>
						<?php esc_html_e( 'Show "Powered by AP Family Trees" link below charts', 'ap-family-trees' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Off by default. Enable if you would like to credit the plugin on your site.', 'ap-family-trees' ); ?></p>
				</td>
			</tr>
		</table>
			<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
			<?php esc_html_e( 'Save Options', 'ap-family-trees' ); ?>
		</button>

	</form>

</div>

