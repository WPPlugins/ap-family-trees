<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file; variables are local scope.
/**
 * AncestorPress - Migration Tools tabbed wrapper
 *
 * @var string      $active_tab        Current tab slug: 'import', 'export', or 'migrate'.
 * @var bool        $has_legacy        Whether TreePress CPT data exists (migrate tab only).
 * @var array       $treepress_summary Counts from legacy_summary() (migrate tab only).
 * @var array|false $result            Migration result transient (migrate tab only).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$apft_tabs = array(
	'import'  => __( 'GEDCOM Import', 'ap-family-trees' ),
	'export'  => __( 'GEDCOM Export', 'ap-family-trees' ),
	'migrate' => __( 'Migrate from Plugin', 'ap-family-trees' ),
);
?>
<div class="wrap apft-admin">
	<?php require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php'; ?>
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Migration Tools', 'ap-family-trees' ); ?></h1>
	<hr class="wp-header-end">

	<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Migration Tools sections', 'ap-family-trees' ); ?>">
		<?php foreach ( $apft_tabs as $apft_slug => $apft_label ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-migrate&tab=' . $apft_slug ) ); ?>"
		   class="nav-tab<?php echo $active_tab === $apft_slug ? ' nav-tab-active' : ''; ?>">
			<?php echo esc_html( $apft_label ); ?>
		</a>
		<?php endforeach; ?>
	</nav>

	<div class="apft-tab-content" style="padding-top:16px;">
		<?php
		if ( 'import' === $active_tab ) {
			require_once APFT_DIR . 'admin/partials/apft-admin-import.php';
		} elseif ( 'export' === $active_tab ) {
			require_once APFT_DIR . 'admin/partials/apft-admin-export.php';
		} else {
			require_once APFT_DIR . 'admin/partials/apft-admin-migrate.php';
		}
		?>
	</div>

</div>
