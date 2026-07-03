<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file.
/**
 * AncestorPress - All Families page
 *
 * @var array  $trees    Array of apft_trees row objects.
 * @var array  $families Array of apft_families row objects.
 * @var string $gedcom   Currently selected tree identifier.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="wrap apft-admin">
	<?php require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php'; ?>
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Family Groups', 'ap-family-trees' ); ?></h1>
	<?php if ( ! empty( $trees ) ) : ?>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-families&action=add' . ( $gedcom ? '&tree=' . rawurlencode( $gedcom ) : '' ) ) ); ?>" class="page-title-action apft-btn-primary">
		<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
		<?php esc_html_e( 'Add Family Group', 'ap-family-trees' ); ?>
	</a>
	<?php endif; ?>
	<hr class="wp-header-end">

	<p class="apft-page-explainer"><?php esc_html_e( 'A family group is a couple and their children — one row per relationship unit within a lineage. Family groups are created automatically on GEDCOM import and can also be added manually.', 'ap-family-trees' ); ?></p>

	<?php if ( isset( $_GET['deleted'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Family deleted.', 'ap-family-trees' ); ?></p></div>
	<?php endif; ?>
	<?php if ( isset( $_GET['added'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Family added successfully.', 'ap-family-trees' ); ?></p></div>
	<?php endif; ?>

	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="apft-filter-card">
		<input type="hidden" name="page" value="apft-families">
		<div class="apft-filter-field">
			<span class="apft-filter-label"><?php esc_html_e( 'Lineage', 'ap-family-trees' ); ?></span>
			<select name="tree">
				<option value=""><?php esc_html_e( '-- Select a lineage --', 'ap-family-trees' ); ?></option>
				<?php foreach ( $trees as $apft_t ) : ?>
				<option value="<?php echo esc_attr( $apft_t->gedcom ); ?>" <?php selected( $gedcom, $apft_t->gedcom ); ?>>
					<?php echo esc_html( $apft_t->treename ?: $apft_t->gedcom ); ?>
				</option>
				<?php endforeach; ?>
			</select>
		</div>
		<button type="submit" class="button button-primary apft-filter-btn">
			<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
			<?php esc_html_e( 'Filter', 'ap-family-trees' ); ?>
		</button>
	</form>

	<?php if ( $gedcom && empty( $families ) ) : ?>
	<p><?php esc_html_e( 'No family records found.', 'ap-family-trees' ); ?></p>
	<?php elseif ( ! empty( $families ) ) : ?>

	<div class="apft-count-row">
		<span class="apft-count-icon">
			<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
		</span>
		<span>
			<strong class="apft-count-strong"><?php
				/* translators: %d: number of family records */
				printf( esc_html__( '%d families found.', 'ap-family-trees' ), count( $families ) );
			?></strong>
			<span class="apft-count-sub"><?php esc_html_e( 'Showing all results.', 'ap-family-trees' ); ?></span>
		</span>
	</div>

	<div class="apft-section-card apft-table-card">
	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th style="width:5%"><abbr title="<?php esc_attr_e( 'Internal database record number.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'ID', 'ap-family-trees' ); ?></abbr></th>
				<th><abbr title="<?php esc_attr_e( 'GEDCOM reference of the husband or first parent (e.g. I0045). Links to their member record. Blank if not recorded.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'Husband', 'ap-family-trees' ); ?></abbr></th>
				<th><abbr title="<?php esc_attr_e( 'GEDCOM reference of the wife or second parent. Links to their member record. Blank if not recorded.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'Wife', 'ap-family-trees' ); ?></abbr></th>
				<th><abbr title="<?php esc_attr_e( 'Marriage date from the GEDCOM file. Blank means no date was recorded - the family record still links parents and children.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'Married', 'ap-family-trees' ); ?></abbr></th>
				<th><abbr title="<?php esc_attr_e( 'Unique family identifier from the source GEDCOM file (e.g. F0012). Used internally to link children to their parents.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'GEDCOM ref', 'ap-family-trees' ); ?></abbr></th>
				<th style="width:10%"><abbr title="<?php esc_attr_e( 'Delete removes this family record. The individual member records for parents and children are not affected.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'Actions', 'ap-family-trees' ); ?></abbr></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $families as $apft_f ) : ?>
			<tr>
				<td style="color:var(--apft-stone)"><?php echo esc_html( (int) $apft_f->id ); ?></td>
				<td><?php if ( ! empty( $apft_f->husband ) ) :
					$apft_husb_name = isset( $people_names[ $apft_f->husband ] ) ? $people_names[ $apft_f->husband ] : '';
				?>
				<?php if ( $apft_husb_name ) : ?>
					<?php echo esc_html( $apft_husb_name ); ?> <span class="apft-gedcom-ref" style="color:var(--apft-stone)"><?php echo esc_html( $apft_f->husband ); ?></span>
				<?php else : ?>
					<span class="apft-gedcom-ref"><?php echo esc_html( $apft_f->husband ); ?></span>
				<?php endif; ?>
				<?php endif; ?></td>
				<td><?php if ( ! empty( $apft_f->wife ) ) :
					$apft_wife_name = isset( $people_names[ $apft_f->wife ] ) ? $people_names[ $apft_f->wife ] : '';
				?>
				<?php if ( $apft_wife_name ) : ?>
					<?php echo esc_html( $apft_wife_name ); ?> <span class="apft-gedcom-ref" style="color:var(--apft-stone)"><?php echo esc_html( $apft_f->wife ); ?></span>
				<?php else : ?>
					<span class="apft-gedcom-ref"><?php echo esc_html( $apft_f->wife ); ?></span>
				<?php endif; ?>
				<?php endif; ?></td>
				<td><?php echo esc_html( $apft_f->marrdate ?? '' ); ?></td>
				<td><span class="apft-gedcom-ref"><?php echo esc_html( $apft_f->familyID ?? '' ); ?></span></td>
				<td>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=apft-families&action=delete&id=' . (int) $apft_f->id . '&tree=' . rawurlencode( $gedcom ) ), 'apft_delete_family' ) ); ?>"
					   onclick="return confirm('<?php esc_attr_e( 'Delete this family record?', 'ap-family-trees' ); ?>');"
					   class="apft-action-delete"><?php esc_html_e( 'Delete', 'ap-family-trees' ); ?></a>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	</div>

	<?php endif; ?>
</div>
