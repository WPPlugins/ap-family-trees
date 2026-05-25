<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file.
/**
 * AncestorPress - All Members page
 *
 * @var array  $trees  Array of apft_trees row objects.
 * @var array  $people Array of apft_people row objects (may be empty).
 * @var string $gedcom Currently selected tree identifier.
 * @var string $search Current search string.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<div class="wrap apft-admin">
	<?php require_once APFT_DIR . 'admin/partials/apft-admin-page-header.php'; ?>
	<h1 class="wp-heading-inline"><?php esc_html_e( 'All Members', 'ap-family-trees' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-people&action=add' . ( $gedcom ? '&tree=' . rawurlencode( $gedcom ) : '' ) ) ); ?>" class="page-title-action">
		<?php esc_html_e( '+ Add Member', 'ap-family-trees' ); ?>
	</a>
	<hr class="wp-header-end">

	<p class="apft-page-explainer"><?php esc_html_e( 'Members are the individual people in your lineage — imported automatically from a GEDCOM file or added manually. Each member can have dates, events, photos, notes and custom fields.', 'ap-family-trees' ); ?></p>

	<?php if ( isset( $_GET['deleted'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
	<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Member deleted.', 'ap-family-trees' ); ?></p></div>
	<?php endif; ?>

	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="apft-filter-card">
		<input type="hidden" name="page" value="apft-people">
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
		<div class="apft-filter-field apft-filter-search">
			<span class="apft-filter-label"><?php esc_html_e( 'Search by name', 'ap-family-trees' ); ?></span>
			<div class="apft-search-wrap">
				<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search by name...', 'ap-family-trees' ); ?>">
			</div>
		</div>
		<button type="submit" class="button button-primary apft-filter-btn">
			<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
			<?php esc_html_e( 'Filter', 'ap-family-trees' ); ?>
		</button>
	</form>

	<?php if ( $gedcom && empty( $people ) ) : ?>
	<p><?php esc_html_e( 'No members found.', 'ap-family-trees' ); ?></p>
	<?php elseif ( ! empty( $people ) ) : ?>

	<div class="apft-count-row">
		<span class="apft-count-icon">
			<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
		</span>
		<span>
			<strong class="apft-count-strong"><?php
				/* translators: %d: number of members */
				printf( esc_html__( '%d members found.', 'ap-family-trees' ), count( $people ) );
			?></strong>
			<span class="apft-count-sub"><?php esc_html_e( 'Showing all results.', 'ap-family-trees' ); ?></span>
		</span>
	</div>

	<div class="apft-section-card apft-table-card">
	<table class="wp-list-table widefat fixed striped">
		<thead>
			<tr>
				<th style="width:5%"><abbr title="<?php esc_attr_e( 'Internal database record number. Not shown on the public site.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'ID', 'ap-family-trees' ); ?></abbr></th>
				<th><abbr title="<?php esc_attr_e( 'Full name from the GEDCOM file. Surname shown in brackets per GEDCOM convention.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'Name', 'ap-family-trees' ); ?></abbr></th>
				<th style="width:8%"><abbr title="<?php esc_attr_e( 'M = Male, F = Female, U = Unknown or not recorded in the source file.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'Sex', 'ap-family-trees' ); ?></abbr></th>
				<th><abbr title="<?php esc_attr_e( 'Birth date from the GEDCOM file. May be approximate (ABT), estimated (EST), or bounded (BEF/AFT). Blank means not recorded.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'Born', 'ap-family-trees' ); ?></abbr></th>
				<th><abbr title="<?php esc_attr_e( 'Death date from the GEDCOM file. Blank for living persons or where no death date was recorded.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'Died', 'ap-family-trees' ); ?></abbr></th>
				<th style="width:8%"><abbr title="<?php esc_attr_e( 'Yes means personal details are hidden on the public tree. Set automatically by the year cutoff in Options, or toggled manually on the member edit form.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'Living', 'ap-family-trees' ); ?></abbr></th>
				<th style="width:12%"><abbr title="<?php esc_attr_e( 'Unique person identifier from the source GEDCOM file (e.g. I0045). Used internally to link family relationships.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'GEDCOM ref', 'ap-family-trees' ); ?></abbr></th>
				<th style="width:10%"><abbr title="<?php esc_attr_e( 'Edit opens the member edit form. Delete permanently removes this record from the database.', 'ap-family-trees' ); ?>"><?php esc_html_e( 'Actions', 'ap-family-trees' ); ?></abbr></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $people as $apft_p ) :
			$apft_name = trim( ( $apft_p->firstname ?? '' ) . ' ' . ( $apft_p->lastname ?? '' ) );
		?>
			<tr>
				<td style="color:var(--apft-stone)"><?php echo esc_html( (int) $apft_p->id ); ?></td>
				<td>
					<?php echo esc_html( $apft_name ?: __( '(unnamed)', 'ap-family-trees' ) ); ?>
					<?php if ( ! empty( $apft_p->private ) ) : ?>
						<span style="margin-left:6px;font-size:10px;font-weight:600;color:#fff;background:#888;border-radius:3px;padding:1px 5px"><?php esc_html_e( 'Private', 'ap-family-trees' ); ?></span>
					<?php elseif ( ! empty( $apft_p->living ) ) : ?>
						<span style="margin-left:6px;font-size:10px;font-weight:600;color:#fff;background:#2F4A3F;border-radius:3px;padding:1px 5px"><?php esc_html_e( 'Living', 'ap-family-trees' ); ?></span>
					<?php endif; ?>
				</td>
				<td><?php echo esc_html( $apft_p->sex ?? '' ); ?></td>
				<td><?php echo esc_html( $apft_p->birthdate ?? '' ); ?></td>
				<td><?php echo esc_html( $apft_p->deathdate ?? '' ); ?></td>
				<td><?php if ( ! empty( $apft_p->living ) ) : ?><span class="apft-living-dot" title="<?php esc_attr_e( 'Living', 'ap-family-trees' ); ?>"></span><?php endif; ?></td>
				<td><span class="apft-gedcom-ref"><?php echo esc_html( $apft_p->personID ?? '' ); ?></span></td>
				<td>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=apft-people&action=edit&id=' . (int) $apft_p->id ) ); ?>" class="apft-action-edit"><?php esc_html_e( 'Edit', 'ap-family-trees' ); ?></a>
					<?php
					$apft_toggle_label = empty( $apft_p->private ) ? __( 'Set Private', 'ap-family-trees' ) : __( 'Unset Private', 'ap-family-trees' );
					$apft_toggle_url   = wp_nonce_url( admin_url( 'admin.php?page=apft-people&action=toggle_private&id=' . (int) $apft_p->id ), 'apft_toggle_private_' . (int) $apft_p->id );
					?>
					<a href="<?php echo esc_url( $apft_toggle_url ); ?>"
					   style="color:<?php echo empty( $apft_p->private ) ? '#888' : '#c0392b'; ?>;font-weight:<?php echo empty( $apft_p->private ) ? 'normal' : 'bold'; ?>"
					   class="apft-action-toggle-private"><?php echo esc_html( $apft_toggle_label ); ?></a>
					&nbsp;|&nbsp;
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=apft-people&action=delete&id=' . (int) $apft_p->id . '&tree=' . rawurlencode( $gedcom ) ), 'apft_delete_person' ) ); ?>"
					   onclick="return confirm('<?php esc_attr_e( 'Delete this member?', 'ap-family-trees' ); ?>');"
					   class="apft-action-delete"><?php esc_html_e( 'Delete', 'ap-family-trees' ); ?></a>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	</div>

	<?php endif; ?>
</div>
