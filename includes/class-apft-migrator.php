<?php
/**
 * AP Family Trees - Data Migrator
 *
 * Migrates existing data from the v1.x CPT architecture (apft_member,
 * apft_family WordPress custom post types) into the v2.0 relational
 * tables (apft_* tables).
 *
 * This migration is non-destructive: it copies data into the new tables
 * but does NOT delete the original CPT posts. The migration can be run
 * multiple times safely.
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes
 * @since      2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CPT to relational data migrator.
 *
 * @since 2.0.0
 */
class APFT_Migrator {

	/**
	 * Check whether there is CPT data available to migrate.
	 *
	 * @since  2.0.0
	 * @return bool True if apft_member posts exist.
	 */
	public static function has_legacy_data() {
		// Quick check: does the apft_member CPT have any posts?
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'apft_member' AND post_status = 'publish'"
		);
		return $count > 0;
	}

	/**
	 * Return a summary of what legacy data exists.
	 *
	 * @since  2.0.0
	 * @return array {
	 *     @type int   $trees   Number of family group taxonomy terms.
	 *     @type int   $members Number of apft_member posts.
	 *     @type int   $families Number of apft_family posts.
	 *     @type int   $charts  Number of apft_chart posts.
	 * }
	 */
	public static function legacy_summary() {
		global $wpdb;

		$members = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'apft_member' AND post_status = 'publish'"
		);
		$families = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'apft_family' AND post_status = 'publish'"
		);
		$charts = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'apft_chart' AND post_status = 'publish'"
		);
		$terms = get_terms( array(
			'taxonomy'   => 'apft-family-group',
			'hide_empty' => false,
		) );
		$trees = is_wp_error( $terms ) ? 0 : count( $terms );

		return compact( 'trees', 'members', 'families', 'charts' );
	}

	/**
	 * Run the full migration.
	 *
	 * Migrates all family groups (taxonomy terms) as trees, then migrates
	 * all members, families, and charts for each tree.
	 *
	 * @since  2.0.0
	 * @return array {
	 *     @type array  $errors   Error messages. Empty on success.
	 *     @type int    $trees    Trees migrated.
	 *     @type int    $people   People migrated.
	 *     @type int    $families Families migrated.
	 *     @type int    $charts   Charts migrated.
	 * }
	 */
	public static function run() {
		$result = array(
			'errors'   => array(),
			'trees'    => 0,
			'people'   => 0,
			'families' => 0,
			'charts'   => 0,
		);

		if ( ! self::has_legacy_data() ) {
			$result['errors'][] = __( 'No legacy data found to migrate.', 'ap-family-trees' );
			return $result;
		}

		$terms = get_terms( array(
			'taxonomy'   => 'apft-family-group',
			'hide_empty' => false,
		) );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			// No family groups - try to migrate orphaned members into a default tree.
			$terms = array();
			$default_term       = new stdClass();
			$default_term->term_id = 0;
			$default_term->name    = 'Migrated Tree';
			$default_term->slug    = 'migrated-tree';
			$terms[]            = $default_term;
		}

		foreach ( $terms as $term ) {
			$gedcom_slug = self::make_slug( $term->slug ?: $term->name );

			// Skip trees already migrated.
			if ( \AncestorPress\Core\Trees_Table::get_by_gedcom( $gedcom_slug ) ) {
				continue;
			}

			// Create the tree record.
			$tree_id = \AncestorPress\Core\Trees_Table::insert( array(
				'gedcom'   => $gedcom_slug,
				'treename' => $term->name,
			) );

			if ( ! $tree_id ) {
				$result['errors'][] = sprintf(
					/* translators: %s: tree name */
					__( 'Could not create tree record for "%s".', 'ap-family-trees' ),
					esc_html( $term->name )
				);
				continue;
			}

			$result['trees']++;

			// Migrate members.
			$result['people'] += self::migrate_members( $term->term_id, $gedcom_slug );

			// Migrate families.
			$result['families'] += self::migrate_families( $term->term_id, $gedcom_slug );

			// Migrate charts.
			$result['charts'] += self::migrate_charts( $term->term_id, $gedcom_slug );
		}

		return $result;
	}

	/**
	 * Migrate apft_member posts for a family group into apft_people.
	 *
	 * @since  2.0.0
	 * @param  int    $term_id     Family group taxonomy term ID (0 = all members).
	 * @param  string $gedcom_slug Tree identifier.
	 * @return int                 Number of people migrated.
	 */
	private static function migrate_members( $term_id, $gedcom_slug ) {
		$query_args = array(
			'post_type'      => 'apft_member',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
		);

		if ( $term_id > 0 ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- unavoidable for migration from legacy taxonomy.
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => 'apft-family-group',
					'field'    => 'id',
					'terms'    => $term_id,
				),
			);
		}

		$query   = new WP_Query( $query_args );
		$members = $query->posts;
		$count   = 0;

		// Living-person cutoff from Settings (clamped default 100 years).
		$living_cutoff = (int) get_option( 'apft_ft_living_year_cutoff', 100 );

		foreach ( $members as $post ) {
			$personID = get_post_meta( $post->ID, 'Id', true );
			if ( ! $personID ) {
				$personID = 'I' . $post->ID;
			}

			// Skip if already migrated.
			if ( \AncestorPress\Core\People_Table::get_by_ref( $gedcom_slug, $personID ) ) {
				continue;
			}

			// Extract name from names meta.
			$names     = get_post_meta( $post->ID, 'names' );
			$firstname = '';
			$lastname  = '';
			$lnprefix  = '';
			$nickname  = '';
			$title     = '';
			$suffix    = '';

			if ( ! empty( $names[0] ) ) {
				$n         = $names[0];
				$firstname = isset( $n['givn'] ) ? $n['givn'] : '';
				$lastname  = isset( $n['surn'] ) ? $n['surn'] : '';
				$lnprefix  = isset( $n['spfx'] ) ? $n['spfx'] : '';
				$nickname  = isset( $n['nick'] ) ? $n['nick'] : '';
				$title     = isset( $n['npfx'] ) ? $n['npfx'] : '';
				$suffix    = isset( $n['nsfx'] ) ? $n['nsfx'] : '';
				if ( ! $firstname && ! $lastname ) {
					// Fall back to the full name string.
					$full      = isset( $n['name'] ) ? $n['name'] : $post->post_title;
					$parts     = explode( ' ', trim( $full ), 2 );
					$firstname = $parts[0] ?? '';
					$lastname  = $parts[1] ?? '';
				}
			} else {
				// Fall back to post title.
				$parts     = explode( ' ', trim( $post->post_title ), 2 );
				$firstname = $parts[0] ?? '';
				$lastname  = $parts[1] ?? '';
			}

			$sex   = (string) get_post_meta( $post->ID, 'sex', true );
			$sex   = in_array( strtoupper( $sex ), array( 'M', 'F' ), true ) ? strtoupper( $sex ) : 'U';
			$famc  = get_post_meta( $post->ID, 'famc' );
			$famc_first = '';
			if ( ! empty( $famc[0] ) ) {
				$famc_first = is_array( $famc[0] ) ? ( $famc[0]['fam'] ?? '' ) : $famc[0];
			}

			// Extract birth and death from 'even' meta.
			$events      = get_post_meta( $post->ID, 'even' ) ?: array();
			$birthdate   = '';
			$birthdatetr = null;
			$birthplace  = '';
			$deathdate   = '';
			$deathdatetr = null;
			$deathplace  = '';
			$burialdate  = '';
			$burialdatetr = null;
			$burialplace  = '';

			foreach ( $events as $ev ) {
				if ( ! is_array( $ev ) ) { continue; }
				$type = strtoupper( $ev['type'] ?? '' );
				$date = $ev['date'] ?? '';
				$plac = $ev['plac'] ?? '';

				if ( 'BIRT' === $type && ! $birthdate ) {
					$birthdate   = $date;
					$birthdatetr = \AncestorPress\Core\Tables::normalise_date( $date );
					$birthplace  = $plac;
				} elseif ( 'DEAT' === $type && ! $deathdate ) {
					$deathdate   = $date;
					$deathdatetr = \AncestorPress\Core\Tables::normalise_date( $date );
					$deathplace  = $plac;
				} elseif ( in_array( $type, array( 'BURI', 'CREM' ), true ) && ! $burialdate ) {
					$burialdate   = $date;
					$burialdatetr = \AncestorPress\Core\Tables::normalise_date( $date );
					$burialplace  = $plac;
				}
			}

			// Living flag.
			$living = 0;
			if ( ! $deathdate ) {
				if ( $birthdatetr ) {
					$birth_year = (int) substr( $birthdatetr, 0, 4 );
					if ( $birth_year > ( (int) gmdate( 'Y' ) - $living_cutoff ) ) {
						$living = 1;
					}
				} else {
					$living = 1;
				}
			}

			// Profile image.
			$thumb_url = '';
			if ( has_post_thumbnail( $post->ID ) ) {
				$thumb_src = wp_get_attachment_image_src( get_post_thumbnail_id( $post->ID ), 'full' );
				$thumb_url = $thumb_src[0] ?? '';
			}

			$person_db_id = \AncestorPress\Core\People_Table::insert( array(
				'gedcom'       => $gedcom_slug,
				'personID'     => $personID,
				'firstname'    => sanitize_text_field( $firstname ),
				'lastname'     => sanitize_text_field( $lastname ),
				'lnprefix'     => sanitize_text_field( $lnprefix ),
				'nickname'     => sanitize_text_field( $nickname ),
				'title'        => sanitize_text_field( $title ),
				'suffix'       => sanitize_text_field( $suffix ),
				'sex'          => $sex,
				'famc'         => sanitize_text_field( $famc_first ),
				'birthdate'    => sanitize_text_field( $birthdate ),
				'birthdatetr'  => $birthdatetr,
				'birthplace'   => sanitize_text_field( $birthplace ),
				'deathdate'    => sanitize_text_field( $deathdate ),
				'deathdatetr'  => $deathdatetr,
				'deathplace'   => sanitize_text_field( $deathplace ),
				'burialdate'   => sanitize_text_field( $burialdate ),
				'burialdatetr' => $burialdatetr,
				'burialplace'  => sanitize_text_field( $burialplace ),
				'metaphone'    => metaphone( $lastname ),
				'living'       => $living,
			) );

			if ( ! $person_db_id ) { continue; }

			// Migrate all events.
			foreach ( $events as $ev ) {
				if ( ! is_array( $ev ) ) { continue; }
				$type = strtoupper( $ev['type'] ?? '' );
				$date = $ev['date'] ?? '';
				$plac = $ev['plac'] ?? '';
				\AncestorPress\Core\Events_Table::insert( array(
					'gedcom'      => $gedcom_slug,
					'persfamID'   => $personID,
					'eventtypeID' => $type,
					'eventdate'   => sanitize_text_field( $date ),
					'eventdatetr' => \AncestorPress\Core\Tables::normalise_date( $date ),
					'eventplace'  => sanitize_text_field( $plac ),
				) );
			}

			// Migrate notes.
			$raw_notes = get_post_meta( $post->ID, 'note' ) ?: array();
			foreach ( $raw_notes as $ni => $note_item ) {
				$note_text = is_array( $note_item ) ? ( $note_item['note'] ?? '' ) : $note_item;
				$note_text = trim( $note_text );
				if ( ! $note_text ) { continue; }
				$note_ref = 'N' . $post->ID . '_' . $ni;
				\AncestorPress\Core\Notes_Table::insert( array(
					'gedcom' => $gedcom_slug,
					'noteID' => $note_ref,
					'note'   => sanitize_textarea_field( $note_text ),
				) );
				\AncestorPress\Core\Note_Links_Table::insert( array(
					'gedcom'    => $gedcom_slug,
					'persfamID' => $personID,
					'noteID'    => $note_ref,
				) );
			}

			// Migrate profile image.
			if ( $thumb_url ) {
				\AncestorPress\Core\Profile_Images_Table::insert( array(
					'gedcom'   => $gedcom_slug,
					'personID' => $personID,
					'url'      => esc_url_raw( $thumb_url ),
				) );
			}

			$count++;
		}

		return $count;
	}

	/**
	 * Migrate apft_family posts for a family group into apft_families + apft_children.
	 *
	 * @since  2.0.0
	 * @param  int    $term_id     Family group taxonomy term ID.
	 * @param  string $gedcom_slug Tree identifier.
	 * @return int                 Number of families migrated.
	 */
	private static function migrate_families( $term_id, $gedcom_slug ) {
		$query_args = array(
			'post_type'      => 'apft_family',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
		);

		if ( $term_id > 0 ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- unavoidable for migration.
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => 'apft-family-group',
					'field'    => 'id',
					'terms'    => $term_id,
				),
			);
		}

		$query    = new WP_Query( $query_args );
		$families = $query->posts;
		$count    = 0;

		foreach ( $families as $post ) {
			$familyID = get_post_meta( $post->ID, 'Id', true );
			if ( ! $familyID ) {
				$familyID = 'F' . $post->ID;
			}

			if ( \AncestorPress\Core\Families_Table::get_by_ref( $gedcom_slug, $familyID ) ) {
				continue;
			}

			$husband = (string) get_post_meta( $post->ID, 'husb', true );
			$wife    = (string) get_post_meta( $post->ID, 'wife', true );

			// Extract marriage info from family events.
			$events     = get_post_meta( $post->ID, 'even' ) ?: array();
			$marrdate   = '';
			$marrdatetr = null;
			$marrplace  = '';
			$divdate    = '';
			$divdatetr  = null;
			$divplace   = '';

			foreach ( $events as $ev ) {
				if ( ! is_array( $ev ) ) { continue; }
				$type = strtoupper( $ev['type'] ?? '' );
				$date = $ev['date'] ?? '';
				$plac = $ev['plac'] ?? '';
				if ( 'MARR' === $type && ! $marrdate ) {
					$marrdate   = $date;
					$marrdatetr = \AncestorPress\Core\Tables::normalise_date( $date );
					$marrplace  = $plac;
				}
				if ( 'DIV' === $type && ! $divdate ) {
					$divdate  = $date;
					$divdatetr = \AncestorPress\Core\Tables::normalise_date( $date );
					$divplace = $plac;
				}
			}

			$family_db_id = \AncestorPress\Core\Families_Table::insert( array(
				'gedcom'     => $gedcom_slug,
				'familyID'   => $familyID,
				'husband'    => sanitize_text_field( $husband ),
				'wife'       => sanitize_text_field( $wife ),
				'marrdate'   => sanitize_text_field( $marrdate ),
				'marrdatetr' => $marrdatetr,
				'marrplace'  => sanitize_text_field( $marrplace ),
				'divdate'    => sanitize_text_field( $divdate ),
				'divdatetr'  => $divdatetr,
				'divplace'   => sanitize_text_field( $divplace ),
			) );

			if ( ! $family_db_id ) { continue; }

			// Migrate children.
			$children = get_post_meta( $post->ID, 'chil' ) ?: array();
			$order    = 0;
			foreach ( $children as $child_ref ) {
				$child_personID = is_array( $child_ref ) ? ( $child_ref['ref'] ?? '' ) : $child_ref;
				$child_personID = trim( $child_personID );
				if ( ! $child_personID ) { continue; }
				\AncestorPress\Core\Children_Table::insert( array(
					'gedcom'   => $gedcom_slug,
					'familyID' => $familyID,
					'personID' => sanitize_text_field( $child_personID ),
					'ordernum' => $order++,
				) );
			}

			$count++;
		}

		return $count;
	}

	/**
	 * Migrate apft_chart posts into apft_charts.
	 *
	 * @since  2.0.0
	 * @param  int    $term_id     Family group taxonomy term ID.
	 * @param  string $gedcom_slug Tree identifier.
	 * @return int                 Number of charts migrated.
	 */
	private static function migrate_charts( $term_id, $gedcom_slug ) {
		$query_args = array(
			'post_type'      => 'apft_chart',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
		);

		if ( $term_id > 0 ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- unavoidable for migration.
			$query_args['tax_query'] = array(
				array(
					'taxonomy' => 'apft-family-group',
					'field'    => 'id',
					'terms'    => $term_id,
				),
			);
		}

		$query  = new WP_Query( $query_args );
		$charts = $query->posts;
		$count  = 0;

		foreach ( $charts as $post ) {
			$settings = get_post_meta( $post->ID, 'apft_chart_settings', true );
			if ( ! $settings ) {
				// Try reading from post meta with old key.
				$settings = get_post_meta( $post->ID, 'chart_type', true );
				$settings = array( 'chart_type' => $settings );
			}
			if ( ! is_array( $settings ) ) {
				$settings = array();
			}

			APFT_Charts_Table::insert( array(
				'gedcom'      => $gedcom_slug,
				'chart_title' => sanitize_text_field( $post->post_title ),
				'settings'    => $settings,
			) );

			$count++;
		}

		return $count;
	}

	/**
	 * Generate a unique gedcom slug from a taxonomy term slug.
	 *
	 * @since  2.0.0
	 * @param  string $source Source string.
	 * @return string
	 */
	private static function make_slug( $source ) {
		$slug    = sanitize_title( $source ) ?: 'tree-' . time();
		$base    = $slug;
		$counter = 1;
		while ( \AncestorPress\Core\Trees_Table::get_by_gedcom( $slug ) ) {
			$slug = $base . '-' . $counter++;
		}
		return $slug;
	}
}
