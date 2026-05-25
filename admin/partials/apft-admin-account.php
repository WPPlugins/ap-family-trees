<?php
/**
 * AncestorPress - Account page
 *
 * When Freemius is active this page is managed by Freemius itself.
 * This partial renders only if Freemius is not yet fully initialised.
 *
 * @package APFT_Family_Trees
 * @since   0.0.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'AP Family Trees Account', 'ap-family-trees' ); ?></h1>
	<p>
		<?php esc_html_e( 'Manage your AP Family Trees licence and account details.', 'ap-family-trees' ); ?>
	</p>
	<?php if ( function_exists( 'apft_fs' ) && apft_fs()->is_not_paying() ) : ?>
	<p>
		<a href="<?php echo esc_url( apft_fs()->get_upgrade_url() ); ?>" class="button button-primary">
			<?php esc_html_e( 'Upgrade to Pro or Pro+', 'ap-family-trees' ); ?>
		</a>
	</p>
	<?php endif; ?>
</div>
