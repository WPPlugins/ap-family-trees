<?php
/**
 * AP Family Trees - People Table
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes/db
 * @since      2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ANFT_People_Table {

	public static function table() {
		return ANFT_DB::people();
	}

	/**
	 * Fetch a single person by database row ID.
	 *
	 * @param  int $id Row ID.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', absint( $id ) ) );
	}

	/**
	 * Fetch a single person by gedcom slug + GEDCOM personID string.
	 *
	 * @param  string $gedcom   Tree identifier.
	 * @param  string $personID GEDCOM person reference (e.g. I0001).
	 * @return object|null
	 */
	public static function get_by_ref( $gedcom, $personID ) {
		global $wpdb;
  return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE gedcom = %s AND personID = %s LIMIT 1', $gedcom, $personID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	}

	/**
	 * Return the database row ID for a GEDCOM person reference.
	 *
	 * @param  string $gedcom   Tree identifier.
	 * @param  string $personID GEDCOM person reference.
	 * @return int|null
	 */
	public static function get_id_by_ref( $gedcom, $personID ) {
		global $wpdb;
  $r = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE gedcom = %s AND personID = %s LIMIT 1', $gedcom, $personID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $r ? (int) $r : null;
	}

	/**
	 * Fetch people for a tree with optional filtering.
	 *
	 * @param  string $gedcom Tree identifier.
	 * @param  array  $args   Optional: include_living, include_private, orderby, search, limit, offset.
	 * @return array
	 */
	public static function get_by_tree( $gedcom, $args = array() ) {
		global $wpdb;

		$defaults = array(
			'include_living'  => false,
			'include_private' => false,
			'orderby'         => 'lastname',
			'search'          => '',
			'limit'           => 0,
			'offset'          => 0,
		);
		$args = wp_parse_args( $args, $defaults );

		$allowed_orderby = array( 'lastname', 'firstname', 'birthdatetr', 'id' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'lastname';

		// Build WHERE clauses using prepare for all values.
		$where_parts = array( $wpdb->prepare( 'gedcom = %s', $gedcom ) );

		if ( ! $args['include_living'] ) {
			$where_parts[] = '( living = 0 OR living IS NULL )';
		}
		if ( ! $args['include_private'] ) {
			$where_parts[] = '( private = 0 OR private IS NULL )';
		}
		if ( ! empty( $args['search'] ) ) {
			$search = trim( $args['search'] );
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			if ( str_contains( $search, ' ' ) ) {
				// Multi-word query: match against concatenated first+last name
				// AND keep individual field matching so "Jo Sm" finds "John Smith".
				$parts      = preg_split( '/\s+/', $search, 2 );
				$like_first = '%' . $wpdb->esc_like( $parts[0] ) . '%';
				$like_last  = '%' . $wpdb->esc_like( $parts[1] ) . '%';
				$like_full  = '%' . $wpdb->esc_like( $search ) . '%';
				$where_parts[] = $wpdb->prepare(
					'( CONCAT( COALESCE(firstname,""), " ", COALESCE(lastname,"") ) LIKE %s OR ( firstname LIKE %s AND lastname LIKE %s ) )',
					$like_full,
					$like_first,
					$like_last
				);
			} else {
				// Single word: match either field.
				$where_parts[] = $wpdb->prepare( '( lastname LIKE %s OR firstname LIKE %s )', $like, $like );
			}
		}

		$where_sql = 'WHERE ' . implode( ' AND ', $where_parts );
		$order_sql = 'ORDER BY ' . esc_sql( $orderby ) . ' ASC';
		$limit_sql = '';
		if ( $args['limit'] > 0 ) {
			$limit_sql = $wpdb->prepare( 'LIMIT %d OFFSET %d', absint( $args['limit'] ), absint( $args['offset'] ) );
		}

		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->get_results( "SELECT * FROM {$table} {$where_sql} {$order_sql} {$limit_sql}" );
	}

	/**
	 * Fetch all people for a tree with their profile image URLs joined.
	 *
	 * @param  string $gedcom         Tree identifier.
	 * @param  bool   $include_living Include living people.
	 * @return array
	 */
	public static function get_tree_nodes( $gedcom, $include_living = false ) {
		global $wpdb;

		$t_people = self::table();
		$t_images = ANFT_DB::profile_images();

		$living_clause = $include_living ? '' : 'AND ( p.living = 0 OR p.living IS NULL )';

		// Use a correlated subquery for the primary image (lowest sort_order,
		// matching ANFT_Profile_Images_Table::get_primary()). The old
		// "SELECT pi.url ... GROUP BY p.id" errored under MySQL's default
		// ONLY_FULL_GROUP_BY and otherwise returned an arbitrary image.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->get_results( $wpdb->prepare( "SELECT p.*, ( SELECT pi.url FROM {$t_images} pi WHERE pi.personID = p.personID AND pi.gedcom = p.gedcom ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1 ) AS thumb_url FROM {$t_people} p WHERE p.gedcom = %s {$living_clause} ORDER BY p.lastname ASC", $gedcom ) );
	}

	/**
	 * Count people in a tree.
	 *
	 * @param  string $gedcom Tree identifier.
	 * @return int
	 */
	public static function count_by_tree( $gedcom ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE gedcom = %s', $gedcom ) );
	}

	/**
	 * Insert a new person record.
	 *
	 * @param  array $data Field => value pairs.
	 * @return int|false   New row ID or false.
	 */
	public static function insert( $data ) {
		global $wpdb;
		$now  = ANFT_DB::now();
		$data = array_merge(
			array( 'created_by_user_id' => get_current_user_id(), 'created_at' => $now, 'updated_at' => $now ),
			$data
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$result = $wpdb->insert( self::table(), $data );
		if ( ! $result ) {
			return false;
		}
		// Capture the person's insert id BEFORE the dual-write below, which does
		// its own INSERT and would otherwise overwrite $wpdb->insert_id.
		$new_id = (int) $wpdb->insert_id;

		// Dual-write: mirror the primary name into the names table (spec-01 item 4).
		if ( class_exists( 'ANFT_Names_Table' ) && ! empty( $data['gedcom'] ) && ! empty( $data['personID'] ) ) {
			ANFT_Names_Table::sync_primary( $data['gedcom'], $data['personID'], $data, $data['created_by_user_id'] ?? null );
		}
		return $new_id;
	}

	/**
	 * Person columns that make up the primary name (trigger a names dual-write).
	 *
	 * @var string[]
	 */
	private static $name_fields = array( 'firstname', 'lastname', 'lnprefix', 'nickname', 'title', 'prefix', 'suffix', 'nameorder' );

	/**
	 * Update a person record.
	 *
	 * @param  int   $id   Row ID.
	 * @param  array $data Field => value pairs.
	 * @return int|false
	 */
	public static function update( $id, $data ) {
		global $wpdb;
		$data['updated_at'] = ANFT_DB::now();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$result             = $wpdb->update( self::table(), $data, array( 'id' => absint( $id ) ) );

		// Dual-write: if any name field changed, re-sync the primary name row
		// from the full (post-update) person record so no field is nulled out.
		if ( false !== $result
			&& class_exists( 'ANFT_Names_Table' )
			&& array_intersect_key( $data, array_flip( self::$name_fields ) )
		) {
			$person = self::get( absint( $id ) );
			if ( $person ) {
				ANFT_Names_Table::sync_primary( $person->gedcom, $person->personID, (array) $person, $person->created_by_user_id ?? null );
			}
		}
		return $result;
	}

	/**
	 * Delete a person record.
	 *
	 * @param  int $id Row ID.
	 * @return int|false
	 */
	/**
	 * Delete a person and every row that references them: custom field values,
	 * profile images, child links, person-level events and note links, and
	 * clear their spouse references from any family. Prevents the orphaned rows
	 * that a bare delete() leaves behind.
	 *
	 * @param  int $id Person row ID.
	 * @return int|false Rows deleted from the people table, or false if not found.
	 */
	public static function delete_cascade( $id ) {
		$id     = absint( $id );
		$person = self::get( $id );
		if ( ! $person ) {
			return false;
		}
		$gedcom   = $person->gedcom;
		$personID = $person->personID;

		ANFT_Field_Values_Table::delete_by_person( $gedcom, $personID );
		ANFT_Profile_Images_Table::delete_for_person( $gedcom, $personID );
		ANFT_Children_Table::delete_by_person( $gedcom, $personID );
		ANFT_Events_Table::delete_by_persfam( $gedcom, $personID );
		ANFT_Note_Links_Table::delete_by_persfam( $gedcom, $personID );
		ANFT_Families_Table::detach_person( $gedcom, $personID );
		if ( class_exists( 'ANFT_Names_Table' ) ) {
			ANFT_Names_Table::delete_for_person( $gedcom, $personID );
		}

		return self::delete( $id );
	}

	public static function delete( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->delete( self::table(), array( 'id' => absint( $id ) ) );
	}

	/**
	 * Delete all people records for a tree.
	 *
	 * @param  string $gedcom Tree identifier.
	 * @return void
	 */
	public static function delete_by_gedcom( $gedcom ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->delete( self::table(), array( 'gedcom' => $gedcom ) );
	}

	/**
	 * Search people by partial name within a tree.
	 *
	 * @param  string $gedcom Tree slug.
	 * @param  string $query  Name fragment.
	 * @param  int    $limit  Max results.
	 * @return array
	 */
	public static function search_by_name( $gedcom, $query, $limit = 20 ) {
		global $wpdb;
		$like = '%' . $wpdb->esc_like( $query ) . '%';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- querying own table; table name cannot use %s placeholder.
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE gedcom = %s AND CONCAT( COALESCE(firstname,""), " ", COALESCE(lastname,"") ) LIKE %s ORDER BY lastname ASC, firstname ASC LIMIT %d',
				$gedcom,
				$like,
				$limit
			)
		);
		// phpcs:enable
	}

	/**
	 * Generate the next available manual person ID for a tree.
	 * Manual IDs use the prefix P- to avoid collision with GEDCOM I-series IDs.
	 *
	 * @param  string $gedcom Tree slug.
	 * @return string         e.g. "P-1", "P-2"
	 */
	public static function next_manual_person_id( $gedcom ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- querying own table; table name cannot use %s placeholder; LIKE prefix is a trusted literal.
		$rows = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT personID FROM ' . self::table() . ' WHERE gedcom = %s AND personID LIKE %s',
				$gedcom,
				$wpdb->esc_like( 'P-' ) . '%'
			)
		);
		// phpcs:enable
		$max = 0;
		foreach ( $rows as $pid ) {
			$n = (int) substr( $pid, 2 );
			if ( $n > $max ) { $max = $n; }
		}
		return 'P-' . ( $max + 1 );
	}
}
