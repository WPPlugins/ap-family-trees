<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file.
/**
 * AncestorPress - Dashboard page
 *
 * @var array $summary Array of [ 'tree' => obj, 'people' => int, 'families' => int ].
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="wrap apft-admin">
	<?php require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php'; ?>

	<div class="apft-dashboard-head">
		<h1 class="apft-dashboard-title"><?php esc_html_e( 'AP Family Trees Dashboard', 'ap-family-trees' ); ?></h1>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-migrate&tab=import' ) ); ?>" class="button button-primary apft-btn-primary apft-btn-lg">
			<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
			<?php esc_html_e( 'Import GEDCOM', 'ap-family-trees' ); ?>
		</a>
	</div>
	<hr class="wp-header-end" style="display:none">

	<?php if ( empty( $summary ) ) : ?>

	<div class="apft-section-card" style="text-align:center;padding:40px 20px;">
		<div class="apft-count-icon" style="margin:0 auto 14px;width:52px;height:52px;">
			<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
		</div>
		<p style="font-size:15px;color:var(--apft-ink);font-weight:600;margin-bottom:8px"><?php esc_html_e( 'No family trees yet', 'ap-family-trees' ); ?></p>
		<p style="font-size:13px;color:var(--apft-stone);margin-bottom:16px"><?php esc_html_e( 'Import a GEDCOM file to get started.', 'ap-family-trees' ); ?></p>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-migrate&tab=import' ) ); ?>" class="button button-primary apft-btn-primary"><?php esc_html_e( 'Import a GEDCOM file', 'ap-family-trees' ); ?></a>
	</div>

	<?php else : ?>

	<!-- Overview -->
	<h2 class="apft-section-heading" style="margin-top:8px"><?php esc_html_e( 'Overview', 'ap-family-trees' ); ?></h2>

	<?php foreach ( $summary as $row ) :
		$apft_tree     = $row['tree'];
		$apft_people   = (int) $row['people'];
		$apft_families = (int) $row['families'];
		$apft_slug     = $apft_tree->gedcom;
		$apft_name     = $apft_tree->treename ?: $apft_tree->gedcom;
		$apft_date     = $apft_tree->lastimportdate
			? date_i18n( get_option( 'date_format' ), strtotime( $apft_tree->lastimportdate ) )
			: '';
		$apft_shortcode = '[apft-family-tree family=' . esc_attr( $apft_slug ) . ']';
	?>
	<div class="apft-section-card apft-tree-overview-card">
		<div class="apft-tree-overview-identity">
			<span class="apft-count-icon">
				<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
			</span>
			<div>
				<span class="apft-stat-label"><?php esc_html_e( 'Active tree', 'ap-family-trees' ); ?></span>
				<strong class="apft-tree-overview-name"><?php echo esc_html( $apft_name ); ?></strong>
				<?php if ( $apft_date ) : ?>
				<span class="apft-tree-overview-date"><?php
					/* translators: %s: formatted import date */
					printf( esc_html__( 'Imported on %s', 'ap-family-trees' ), esc_html( $apft_date ) );
				?></span>
				<?php endif; ?>
			</div>
		</div>

		<div class="apft-tree-overview-stat">
			<span class="apft-stat-label"><?php esc_html_e( 'Identifier', 'ap-family-trees' ); ?></span>
			<span class="apft-gedcom-ref" style="font-size:12px"><?php echo esc_html( $apft_slug ); ?></span>
		</div>

		<div class="apft-tree-overview-stat">
			<span class="apft-stat-label"><?php esc_html_e( 'People', 'ap-family-trees' ); ?></span>
			<span class="apft-stat-number"><?php echo esc_html( number_format_i18n( $apft_people ) ); ?></span>
		</div>

		<div class="apft-tree-overview-stat">
			<span class="apft-stat-label"><?php esc_html_e( 'Families', 'ap-family-trees' ); ?></span>
			<span class="apft-stat-number"><?php echo esc_html( number_format_i18n( $apft_families ) ); ?></span>
		</div>

		<div class="apft-tree-overview-stat apft-tree-overview-shortcode">
			<span class="apft-stat-label"><?php esc_html_e( 'Shortcode', 'ap-family-trees' ); ?></span>
			<div class="apft-shortcode-field">
				<input type="text" class="apft-shortcode-input" value="<?php echo esc_attr( $apft_shortcode ); ?>" readonly>
				<button type="button" class="apft-copy-btn" data-copy="<?php echo esc_attr( $apft_shortcode ); ?>" title="<?php esc_attr_e( 'Copy shortcode', 'ap-family-trees' ); ?>">
					<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
				</button>
			</div>
		</div>
	</div>
	<?php endforeach; ?>

	<!-- Quick start + Quick actions -->
	<div class="apft-dashboard-grid">

		<div class="apft-section-card">
			<h2 class="apft-options-section-title"><?php esc_html_e( 'Quick start', 'ap-family-trees' ); ?></h2>

			<div class="apft-quickstart-step">
				<span class="apft-step-num">1</span>
				<span><?php esc_html_e( 'Import a GEDCOM file from your genealogy software (Ancestry, MacFamilyTree, Gramps, etc.).', 'ap-family-trees' ); ?></span>
			</div>
			<div class="apft-quickstart-divider"></div>
			<div class="apft-quickstart-step">
				<span class="apft-step-num">2</span>
				<span><?php esc_html_e( 'Create a WordPress page and add the shortcode shown above.', 'ap-family-trees' ); ?></span>
			</div>
			<div class="apft-quickstart-divider"></div>
			<div class="apft-quickstart-step">
				<span class="apft-step-num">3</span>
				<span><?php esc_html_e( 'Optionally create a chart in All Charts to customise the display.', 'ap-family-trees' ); ?></span>
			</div>

			<a href="https://ancestorpress.com/docs/" class="apft-doc-link" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Learn more in our documentation', 'ap-family-trees' ); ?> &rarr;
			</a>
		</div>

		<div class="apft-section-card">
			<h2 class="apft-options-section-title"><?php esc_html_e( 'Quick actions', 'ap-family-trees' ); ?></h2>

			<div class="apft-quick-actions-grid">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-people' ) ); ?>" class="apft-quick-action-btn">
					<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
					<span><?php esc_html_e( 'View members', 'ap-family-trees' ); ?></span>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-families' ) ); ?>" class="apft-quick-action-btn">
					<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
					<span><?php esc_html_e( 'Manage families', 'ap-family-trees' ); ?></span>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-charts' ) ); ?>" class="apft-quick-action-btn">
					<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
					<span><?php esc_html_e( 'All Charts', 'ap-family-trees' ); ?></span>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-options' ) ); ?>" class="apft-quick-action-btn">
					<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
					<span><?php esc_html_e( 'Plugin options', 'ap-family-trees' ); ?></span>
				</a>
			</div>

			<div class="apft-tip-box">
				<span class="apft-tips-circle-i" aria-hidden="true">i</span>
				<p><strong><?php esc_html_e( 'Tip:', 'ap-family-trees' ); ?></strong> <?php
					printf(
						/* translators: %s: link to All Charts page */
						esc_html__( 'Use %s to create and save custom chart views for different branches or research focuses.', 'ap-family-trees' ),
						'<a href="' . esc_url( admin_url( 'admin.php?page=apft-charts' ) ) . '">' . esc_html__( 'All Charts', 'ap-family-trees' ) . '</a>'
					);
				?></p>
			</div>
		</div>

	</div>

	<?php endif; ?>

</div>
