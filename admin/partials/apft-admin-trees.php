<?php

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file.
/**
 * AncestorPress - Lineages page
 *
 * @var array $trees   Array of apft_trees row objects.
 * @var array $summary Array of [ 'tree' => obj, 'people' => int, 'families' => int ].
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap apft-admin">
	<?php 
require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php';
?>
	<h1 class="wp-heading-inline"><?php 
esc_html_e( 'Lineages', 'ap-family-trees' );
?></h1>
	<?php 
$apft_can_create = empty( $trees );
?>
	<?php 
?>
	<?php 
if ( $apft_can_create ) {
    ?>
	<a href="<?php 
    echo esc_url( admin_url( 'admin.php?page=apft-trees&action=create' ) );
    ?>" class="page-title-action apft-btn-primary">
		<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
		<?php 
    esc_html_e( 'Create Lineage', 'ap-family-trees' );
    ?>
	</a>
	<a href="<?php 
    echo esc_url( admin_url( 'admin.php?page=apft-migrate&tab=import' ) );
    ?>" class="page-title-action">
		<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
		<?php 
    esc_html_e( 'Import GEDCOM', 'ap-family-trees' );
    ?>
	</a>
	<?php 
} else {
    ?>
	<span class="page-title-action" style="color:#b32d2e;border-color:#b32d2e;cursor:default;">
		<?php 
    esc_html_e( 'Free plan: 1 family included', 'ap-family-trees' );
    ?>
	</span>
	<a href="<?php 
    echo esc_url( ( function_exists( 'apft_fs' ) ? apft_fs()->get_upgrade_url() : admin_url( 'admin.php?page=apft-pricing' ) ) );
    ?>" class="page-title-action apft-btn-primary" style="margin-left:4px;">
		<?php 
    esc_html_e( 'Upgrade for multiple families', 'ap-family-trees' );
    ?>
	</a>
	<?php 
}
?>
	<hr class="wp-header-end">

	<p class="apft-page-explainer"><?php 
esc_html_e( 'A lineage is the top-level container for a family history dataset. Each lineage holds its own members, family groups, events and charts. Create one manually or populate it by importing a GEDCOM file.', 'ap-family-trees' );
?></p>

	<?php 
if ( isset( $_GET['deleted'] ) ) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    ?>
	<div class="notice notice-success is-dismissible"><p><?php 
    esc_html_e( 'Lineage deleted.', 'ap-family-trees' );
    ?></p></div>
	<?php 
}
?>
	<?php 
if ( isset( $_GET['created'] ) ) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    ?>
	<div class="notice notice-success is-dismissible"><p><?php 
    esc_html_e( 'Lineage created. You can now add members or import a GEDCOM into it.', 'ap-family-trees' );
    ?></p></div>
	<?php 
}
?>

	<?php 
if ( empty( $trees ) ) {
    ?>
	<p><?php 
    esc_html_e( 'No trees found. Import a GEDCOM file to create one.', 'ap-family-trees' );
    ?></p>
	<?php 
} else {
    ?>

	<div class="apft-count-row">
		<span class="apft-count-icon">
			<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
		</span>
		<strong class="apft-count-strong"><?php 
    /* translators: %d: number of trees */
    printf( esc_html( _n(
        '%d tree found',
        '%d trees found',
        count( $trees ),
        'ap-family-trees'
    ) ), count( $trees ) );
    ?></strong>
	</div>

	<div class="apft-section-card apft-table-card">
	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th><?php 
    esc_html_e( 'Lineage', 'ap-family-trees' );
    ?></th>
				<th style="width:26%"><?php 
    esc_html_e( 'Slug / GEDCOM ID', 'ap-family-trees' );
    ?></th>
				<th style="width:14%"><?php 
    esc_html_e( 'Created / Imported', 'ap-family-trees' );
    ?></th>
				<th style="width:12%"><?php 
    esc_html_e( 'Details', 'ap-family-trees' );
    ?></th>
				<th style="width:18%"><?php 
    esc_html_e( 'Actions', 'ap-family-trees' );
    ?></th>
			</tr>
		</thead>
		<tbody>
		<?php 
    foreach ( $summary as $row ) {
        $apft_tree = $row['tree'];
        $apft_people = (int) $row['people'];
        $apft_families = (int) $row['families'];
        ?>
			<tr>
				<td>
					<strong><?php 
        echo esc_html( ( $apft_tree->treename ?: $apft_tree->gedcom ) );
        ?></strong>
					<div class="apft-tree-badges">
						<span class="apft-tree-badge">
							<svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
							<?php 
        /* translators: %d: number of people */
        printf( esc_html__( '%d people', 'ap-family-trees' ), absint( $apft_people ) );
        ?>
						</span>
						<span class="apft-tree-badge">
							<svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
							<?php 
        /* translators: %d: number of families */
        printf( esc_html__( '%d families', 'ap-family-trees' ), absint( $apft_families ) );
        ?>
						</span>
					</div>
				</td>
				<td>
					<span class="apft-gedcom-ref"><?php 
        echo esc_html( $apft_tree->gedcom );
        ?></span>
					<button type="button"
						class="button-link apft-copy-shortcode"
						data-shortcode="<?php 
        echo esc_attr( $apft_tree->gedcom );
        ?>"
						style="display:block;margin-top:4px;font-size:11px;color:#2271b1;">
						<?php 
        esc_html_e( 'Copy lineage ID', 'ap-family-trees' );
        ?>
					</button>
				</td>
				<td><?php 
        echo esc_html( ( $apft_tree->lastimportdate ?: __( 'Unknown', 'ap-family-trees' ) ) );
        ?></td>
				<td>
					<span class="apft-status-active">
						<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
						<?php 
        esc_html_e( 'Active', 'ap-family-trees' );
        ?>
					</span>
				</td>
				<td>
					<a href="<?php 
        echo esc_url( admin_url( 'admin.php?page=apft-people&tree=' . rawurlencode( $apft_tree->gedcom ) ) );
        ?>" class="apft-action-edit"><?php 
        esc_html_e( 'View members', 'ap-family-trees' );
        ?></a>
					&nbsp;|&nbsp;
					<a href="<?php 
        echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=apft-trees&action=delete&tree=' . rawurlencode( $apft_tree->gedcom ) ), 'apft_delete_tree' ) );
        ?>"
					   onclick="return confirm('<?php 
        esc_attr_e( 'Delete this entire tree and all its data? This cannot be undone.', 'ap-family-trees' );
        ?>');"
					   class="apft-action-delete"><?php 
        esc_html_e( 'Delete', 'ap-family-trees' );
        ?></a>
				</td>
			</tr>
		<?php 
    }
    ?>
		</tbody>
	</table>
	</div>

	<div class="apft-info-bar">
		<span class="apft-tips-circle-i" style="width:22px;height:22px;font-size:12px;flex-shrink:0" aria-hidden="true">i</span>
		<p><?php 
    esc_html_e( 'Manage your imported family trees. You can import multiple trees and switch between them in your pages and charts.', 'ap-family-trees' );
    ?></p>
	</div>

	<?php 
}
?>
</div>
