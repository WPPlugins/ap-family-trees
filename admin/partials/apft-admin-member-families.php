<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Template file; variables are local scope.
/**
 * AP Family Trees - Family Relationships Panel (Edit Member page).
 *
 * Variables provided by page_member_edit():
 *   $person            - shared-core people row object
 *   $apft_rel          - array from apft_get_family_relations()
 *   $apft_family_nonce - wp_create_nonce( 'apft_family_' . $person->id )
 *
 * @package AP_Family_Trees
 * @since   0.5.8
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'apft_rel_name' ) ) {
	/**
	 * Person name as edit link or placeholder.
	 *
	 * @param object|null $p Person row.
	 * @return string
	 */
	function apft_rel_name( $p ) {
		if ( ! $p ) {
			return '<em>' . esc_html__( '(not recorded)', 'ap-family-trees' ) . '</em>';
		}
		$n   = trim( ( isset( $p->firstname ) ? $p->firstname : '' ) . ' ' . ( isset( $p->lastname ) ? $p->lastname : '' ) );
		$n   = ( '' === $n ) ? ( isset( $p->personID ) ? $p->personID : '?' ) : $n;
		$url = admin_url( 'admin.php?page=apft-people&action=edit&id=' . (int) $p->id );
		return '<a href="' . esc_url( $url ) . '">' . esc_html( $n ) . '</a>';
	}
}

if ( ! function_exists( 'apft_rel_years' ) ) {
	/**
	 * Birth-death year range for a person.
	 *
	 * @param object|null $p Person row.
	 * @return string
	 */
	function apft_rel_years( $p ) {
		if ( ! $p ) {
			return '';
		}
		$by = '';
		$dy = '';
		if ( ! empty( $p->birthdate ) ) {
			preg_match( '/\d{4}/', $p->birthdate, $bm );
			$by = isset( $bm[0] ) ? $bm[0] : '';
		}
		if ( ! empty( $p->deathdate ) ) {
			preg_match( '/\d{4}/', $p->deathdate, $dm );
			$dy = isset( $dm[0] ) ? $dm[0] : '';
		}
		if ( $by || $dy ) {
			return ' <span class="apft-rel-years">(' . esc_html( $by ) . ( $dy ? '&ndash;' . esc_html( $dy ) : '' ) . ')</span>';
		}
		return '';
	}
}

$apft_person_db_id = (int) $person->id;
$apft_gedcom       = $person->gedcom;
$apft_person_id    = $person->personID;
$apft_parent_fams  = $apft_rel['parent_families'];
$apft_spouse_fams  = $apft_rel['spouse_families'];
?>
<div class="postbox apft-family-panel"
	id="apft-family-panel"
	data-person-id="<?php echo esc_attr( $apft_person_db_id ); ?>"
	data-gedcom="<?php echo esc_attr( $apft_gedcom ); ?>"
	data-nonce="<?php echo esc_attr( $apft_family_nonce ); ?>"
	data-person-pid="<?php echo esc_attr( $apft_person_id ); ?>">
	<div class="postbox-header">
		<h2 class="hndle"><?php esc_html_e( 'Family Relationships', 'ap-family-trees' ); ?></h2>
	</div>
	<div class="inside">

		<h3 class="apft-rel-section-head"><?php esc_html_e( 'Parents', 'ap-family-trees' ); ?></h3>

		<?php if ( empty( $apft_parent_fams ) ) : ?>
		<p class="apft-rel-empty"><?php esc_html_e( 'No parent family linked.', 'ap-family-trees' ); ?></p>
		<?php else : ?>
		<?php foreach ( $apft_parent_fams as $apft_pf ) : ?>
		<div class="apft-rel-card">
			<div class="apft-rel-card-body">
				<div class="apft-rel-row">
					<span class="apft-rel-label"><?php esc_html_e( 'Father', 'ap-family-trees' ); ?></span>
					<span class="apft-rel-value"><?php echo apft_rel_name( $apft_pf['husband'] ) . apft_rel_years( $apft_pf['husband'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</div>
				<div class="apft-rel-row">
					<span class="apft-rel-label"><?php esc_html_e( 'Mother', 'ap-family-trees' ); ?></span>
					<span class="apft-rel-value"><?php echo apft_rel_name( $apft_pf['wife'] ) . apft_rel_years( $apft_pf['wife'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</div>
			</div>
			<div class="apft-rel-card-actions">
				<button type="button" class="button-link apft-rel-btn-danger apft-family-unlink-parent"
					data-family-gedcom-id="<?php echo esc_attr( $apft_pf['familyID'] ); ?>">
					<?php esc_html_e( 'Remove from this family', 'ap-family-trees' ); ?>
				</button>
			</div>
		</div>
		<?php endforeach; ?>
		<?php endif; ?>

		<div class="apft-rel-add-row">
			<button type="button" class="button button-small apft-family-add-parents-btn">
				<?php esc_html_e( '+ Link to Parent Family', 'ap-family-trees' ); ?>
			</button>
		</div>

		<div class="apft-link-parents-form apft-rel-form" style="display:none">
			<p class="apft-rel-form-intro"><?php esc_html_e( 'Search for the father and/or mother then click Link. Both fields are optional.', 'ap-family-trees' ); ?></p>
			<div class="apft-rel-search-row">
				<label><?php esc_html_e( 'Father', 'ap-family-trees' ); ?></label>
				<div class="apft-rel-search-wrap">
					<input type="text" class="apft-rel-search apft-father-search" placeholder="<?php esc_attr_e( 'Search by name', 'ap-family-trees' ); ?>" autocomplete="off">
					<input type="hidden" class="apft-father-id" value="">
					<div class="apft-rel-search-results"></div>
				</div>
			</div>
			<div class="apft-rel-search-row">
				<label><?php esc_html_e( 'Mother', 'ap-family-trees' ); ?></label>
				<div class="apft-rel-search-wrap">
					<input type="text" class="apft-rel-search apft-mother-search" placeholder="<?php esc_attr_e( 'Search by name', 'ap-family-trees' ); ?>" autocomplete="off">
					<input type="hidden" class="apft-mother-id" value="">
					<div class="apft-rel-search-results"></div>
				</div>
			</div>
			<div class="apft-rel-form-actions">
				<button type="button" class="button button-primary apft-family-link-parents-confirm"><?php esc_html_e( 'Link', 'ap-family-trees' ); ?></button>
				<button type="button" class="button apft-rel-cancel"><?php esc_html_e( 'Cancel', 'ap-family-trees' ); ?></button>
				<span class="apft-rel-msg" style="display:none"></span>
			</div>
		</div>

		<hr class="apft-rel-divider">

		<h3 class="apft-rel-section-head"><?php esc_html_e( 'Marriages & Children', 'ap-family-trees' ); ?></h3>

		<?php if ( empty( $apft_spouse_fams ) ) : ?>
		<p class="apft-rel-empty"><?php esc_html_e( 'No marriages recorded.', 'ap-family-trees' ); ?></p>
		<?php endif; ?>

		<?php foreach ( $apft_spouse_fams as $apft_sf ) : ?>
		<div class="apft-rel-card apft-marriage-card">
			<div class="apft-rel-card-body">
				<div class="apft-rel-row">
					<span class="apft-rel-label"><?php esc_html_e( 'Spouse', 'ap-family-trees' ); ?></span>
					<span class="apft-rel-value">
						<?php if ( $apft_sf['spouse'] ) : ?>
						<?php echo apft_rel_name( $apft_sf['spouse'] ) . apft_rel_years( $apft_sf['spouse'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php else : ?>
						<em><?php esc_html_e( '(no spouse recorded)', 'ap-family-trees' ); ?></em>
						<?php endif; ?>
					</span>
				</div>
				<div class="apft-rel-row apft-marriage-date-row">
					<span class="apft-rel-label"><?php esc_html_e( 'Married', 'ap-family-trees' ); ?></span>
					<span class="apft-rel-value apft-marriage-date-edit">
						<input type="text" class="apft-marriage-date-input" value="<?php echo esc_attr( $apft_sf['marrdate'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'e.g. 10 Aug 1910', 'ap-family-trees' ); ?>" autocomplete="off">
						<button type="button" class="button button-small apft-family-save-marriage-date" data-family-id="<?php echo esc_attr( (int) $apft_sf['id'] ); ?>"><?php esc_html_e( 'Save', 'ap-family-trees' ); ?></button>
						<span class="apft-rel-msg" style="display:none"></span>
					</span>
				</div>
				<?php if ( ! empty( $apft_sf['children'] ) ) : ?>
				<div class="apft-rel-children">
					<span class="apft-rel-label"><?php esc_html_e( 'Children', 'ap-family-trees' ); ?></span>
					<ul class="apft-rel-child-list">
					<?php foreach ( $apft_sf['children'] as $apft_ch ) : ?>
						<li>
							<?php echo apft_rel_name( $apft_ch['person'] ) . apft_rel_years( $apft_ch['person'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<button type="button" class="button-link apft-rel-btn-danger apft-family-remove-child"
								data-family-gedcom-id="<?php echo esc_attr( $apft_sf['familyID'] ); ?>"
								data-child-person-id="<?php echo esc_attr( $apft_ch['personID'] ); ?>">
								&times;
							</button>
						</li>
					<?php endforeach; ?>
					</ul>
				</div>
				<?php else : ?>
				<p class="apft-rel-empty"><?php esc_html_e( 'No children in this marriage.', 'ap-family-trees' ); ?></p>
				<?php endif; ?>
			</div>
			<div class="apft-rel-card-actions">
				<button type="button" class="button button-small apft-family-add-child-btn">
					<?php esc_html_e( '+ Add Child', 'ap-family-trees' ); ?>
				</button>
				<?php if ( $apft_sf['spouse'] ) : ?>
				<button type="button" class="button-link apft-rel-btn-danger apft-family-remove-spouse"
					data-family-id="<?php echo esc_attr( (int) $apft_sf['id'] ); ?>">
					<?php esc_html_e( 'Remove Spouse', 'ap-family-trees' ); ?>
				</button>
				<?php endif; ?>
				<button type="button" class="button-link apft-rel-btn-danger apft-family-delete-marriage"
					data-family-id="<?php echo esc_attr( (int) $apft_sf['id'] ); ?>"
					data-child-count="<?php echo esc_attr( count( $apft_sf['children'] ) ); ?>">
					<?php esc_html_e( 'Delete Marriage', 'ap-family-trees' ); ?>
				</button>
			</div>
			<div class="apft-add-child-form apft-rel-form" style="display:none">
				<div class="apft-rel-search-row">
					<label><?php esc_html_e( 'Child', 'ap-family-trees' ); ?></label>
					<div class="apft-rel-search-wrap">
						<input type="text" class="apft-rel-search apft-child-search" placeholder="<?php esc_attr_e( 'Search by name', 'ap-family-trees' ); ?>" autocomplete="off">
						<input type="hidden" class="apft-child-id" value="">
						<div class="apft-rel-search-results"></div>
					</div>
				</div>
				<div class="apft-rel-form-actions">
					<button type="button" class="button button-primary apft-family-add-child-confirm"
						data-family-id="<?php echo esc_attr( (int) $apft_sf['id'] ); ?>"
						data-family-gedcom-id="<?php echo esc_attr( $apft_sf['familyID'] ); ?>">
						<?php esc_html_e( 'Add Child', 'ap-family-trees' ); ?>
					</button>
					<button type="button" class="button apft-rel-cancel"><?php esc_html_e( 'Cancel', 'ap-family-trees' ); ?></button>
					<span class="apft-rel-msg" style="display:none"></span>
				</div>
			</div>
		</div>
		<?php endforeach; ?>

		<div class="apft-rel-add-row">
			<button type="button" class="button button-small apft-family-add-marriage-btn">
				<?php esc_html_e( '+ Add Marriage', 'ap-family-trees' ); ?>
			</button>
		</div>

		<div class="apft-add-marriage-form apft-rel-form" style="display:none">
			<p class="apft-rel-form-intro"><?php esc_html_e( 'Search for the spouse. Leave blank to create a marriage with no spouse.', 'ap-family-trees' ); ?></p>
			<div class="apft-rel-search-row">
				<label><?php esc_html_e( 'Spouse', 'ap-family-trees' ); ?></label>
				<div class="apft-rel-search-wrap">
					<input type="text" class="apft-rel-search apft-spouse-search" placeholder="<?php esc_attr_e( 'Search by name', 'ap-family-trees' ); ?>" autocomplete="off">
					<input type="hidden" class="apft-spouse-id" value="">
					<div class="apft-rel-search-results"></div>
				</div>
			</div>
			<div class="apft-rel-search-row">
				<label><?php esc_html_e( 'Marriage Date', 'ap-family-trees' ); ?></label>
				<input type="text" class="apft-marriage-date-new" placeholder="<?php esc_attr_e( 'e.g. 10 Aug 1910 (optional)', 'ap-family-trees' ); ?>" autocomplete="off">
			</div>
			<div class="apft-rel-form-actions">
				<button type="button" class="button button-primary apft-family-add-marriage-confirm"><?php esc_html_e( 'Create Marriage Record', 'ap-family-trees' ); ?></button>
				<button type="button" class="button apft-rel-cancel"><?php esc_html_e( 'Cancel', 'ap-family-trees' ); ?></button>
				<span class="apft-rel-msg" style="display:none"></span>
			</div>
		</div>

	</div><!-- .inside -->
</div><!-- .apft-family-panel -->
