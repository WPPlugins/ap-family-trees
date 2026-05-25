<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file; variables are local scope.
/**
 * AncestorPress - Migration Tools page
 *
 * @var bool        $has_legacy        Whether TreePress CPT data exists on this site.
 * @var array       $treepress_summary Counts from APFT_Migrator::legacy_summary().
 * @var array|false $result            Migration result array, or false if none.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!-- tab content: migrate -->

	<?php if ( $result ) : ?>
	<div class="notice notice-success">
		<p><?php
		/* translators: 1: number of people migrated, 2: number of families migrated. */
		printf( esc_html__( 'Migration complete. %1$d people and %2$d families migrated into AP Family Trees.', 'ap-family-trees' ), (int) ( $result['people'] ?? 0 ), (int) ( $result['families'] ?? 0 ) );
		?></p>
	</div>
	<?php endif; ?>

	<div id="poststuff">

		<!-- ── TreePress ─────────────────────────────────────────────────── -->
		<div class="postbox">
			<div class="postbox-header">
				<h2 class="hndle">
					TreePress
					<?php if ( $has_legacy ) : ?>
					<span class="apft-migrate-badge apft-migrate-detected"><?php esc_html_e( 'Data detected', 'ap-family-trees' ); ?></span>
					<?php else : ?>
					<span class="apft-migrate-badge apft-migrate-none"><?php esc_html_e( 'Not found', 'ap-family-trees' ); ?></span>
					<?php endif; ?>
				</h2>
			</div>
			<div class="inside">
				<p class="description">
					<?php esc_html_e( 'TreePress stored family trees as WordPress custom post types. This tool reads those posts and converts them into AP Family Trees\'s relational database.', 'ap-family-trees' ); ?>
				</p>

				<?php if ( $has_legacy ) : ?>

				<table class="apft-migrate-summary widefat striped" style="width:auto;margin-bottom:16px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Trees', 'ap-family-trees' ); ?></th>
							<th><?php esc_html_e( 'Members', 'ap-family-trees' ); ?></th>
							<th><?php esc_html_e( 'Families', 'ap-family-trees' ); ?></th>
							<th><?php esc_html_e( 'Charts', 'ap-family-trees' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td><?php echo (int) ( $treepress_summary['trees'] ?? 0 ); ?></td>
							<td><?php echo (int) ( $treepress_summary['members'] ?? 0 ); ?></td>
							<td><?php echo (int) ( $treepress_summary['families'] ?? 0 ); ?></td>
							<td><?php echo (int) ( $treepress_summary['charts'] ?? 0 ); ?></td>
						</tr>
					</tbody>
				</table>

				<p>
					<strong><?php esc_html_e( 'The migration is safe to run more than once.', 'ap-family-trees' ); ?></strong>
					<?php esc_html_e( 'Existing AP Family Trees records with matching GEDCOM references are updated rather than duplicated. Your original TreePress posts are never touched.', 'ap-family-trees' ); ?>
				</p>

				<form method="post">
					<?php wp_nonce_field( 'apft_run_migration' ); ?>
					<button type="submit" name="apft_run_migration" class="button button-primary">
						<?php esc_html_e( 'Migrate from TreePress', 'ap-family-trees' ); ?>
					</button>
				</form>

				<?php else : ?>

				<p>
					<strong><?php esc_html_e( 'No TreePress data found on this site.', 'ap-family-trees' ); ?></strong>
					<?php esc_html_e( 'TreePress must be installed (active or inactive) with existing member and family posts for migration to work.', 'ap-family-trees' ); ?>
				</p>

				<?php endif; ?>
			</div>
		</div><!-- /TreePress -->

		<!-- ── Genealogical Tree ─────────────────────────────────────────── -->
		<div class="postbox">
			<div class="postbox-header">
				<h2 class="hndle">
					<?php esc_html_e( 'Genealogical Tree', 'ap-family-trees' ); ?>
					<span class="apft-migrate-badge apft-migrate-soon"><?php esc_html_e( 'Coming soon', 'ap-family-trees' ); ?></span>
				</h2>
			</div>
			<div class="inside">
				<p class="description">
					<?php esc_html_e( 'The Genealogical Tree plugin (wordpress.org/plugins/genealogical-tree/) stores members and families as WordPress custom post types. A migration tool for this plugin is in development.', 'ap-family-trees' ); ?>
				</p>
				<p>
					<?php esc_html_e( 'In the meantime, if you have a GEDCOM file exported from Genealogical Tree\'s Pro version, you can import it directly using the AP Family Trees Import page.', 'ap-family-trees' ); ?>
				</p>
				<button type="button" class="button button-secondary" disabled>
					<?php esc_html_e( 'Migrate from Genealogical Tree', 'ap-family-trees' ); ?>
				</button>
			</div>
		</div><!-- /Genealogical Tree -->

		<!-- ── No migration needed ───────────────────────────────────────── -->
		<div class="postbox">
			<div class="postbox-header">
				<h2 class="hndle"><?php esc_html_e( 'No migration tool needed?', 'ap-family-trees' ); ?></h2>
			</div>
			<div class="inside">
				<p><?php esc_html_e( 'Some plugins work with GEDCOM files directly. If you used one of these, you already have your data in a portable format - just import the GEDCOM file into AP Family Trees:', 'ap-family-trees' ); ?></p>
				<ul class="apft-migrate-list">
					<li>
						<strong>TNG (tng-wordpress-plugin)</strong> &mdash;
						<?php esc_html_e( 'Export a GEDCOM from TNG via its own admin panel, then import that file into AP Family Trees.', 'ap-family-trees' ); ?>
					</li>
					<li>
						<strong>GedShow (gedshow)</strong> &mdash;
						<?php esc_html_e( 'You already have a GEDCOM file. Import it into AP Family Trees directly.', 'ap-family-trees' ); ?>
					</li>
					<li>
						<strong>WP Family Tree (wp-family-tree)</strong> &mdash;
						<?php esc_html_e( 'This plugin uses standard WordPress posts. A migration tool may be added in a future release.', 'ap-family-trees' ); ?>
					</li>
				</ul>
				<p>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-migrate&tab=import' ) ); ?>" class="button button-secondary">
						<?php esc_html_e( 'Go to Import', 'ap-family-trees' ); ?>
					</a>
				</p>
			</div>
		</div><!-- /No migration needed -->

	</div><!-- /poststuff -->
