<?php
/**
 * ANCP Core - Occurrences table data access.
 *
 * The sourced occurrence (spec-00 Section 5.8): a single appearance of a name
 * in a source, optionally unlinked to a person. The one shared evidence
 * primitive in core - AP One-Name Studies holds tens of thousands (the
 * unlinked occurrence IS the deliverable) and AP Family Research holds the
 * hybrid researcher's candidate pile. Same object, different volume.
 *
 * As-recorded discipline (spec-00 Section 3): name_recorded and place_recorded
 * are VERBATIM and this class never derives, normalises or overwrites them.
 * Standardised values (name_std, placeID, *datetr) are stored separately and
 * remain user-correctable. Callers must never "helpfully" clean the originals.
 *
 * @package AncestorPress\Core
 * @since   0.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Occurrences table CRUD.
 *
 * @since 0.3.0
 */
class ANFT_Occurrences_Table {

	/**
	 * Fully-qualified table name.
	 *
	 * @return string
	 */
	public static function table() {
		return ANFT_DB::occurrences();
	}

	/**
	 * Build the WHERE clause list + params for tree-scoped queries.
	 *
	 * One builder shared by get_by_tree(), count_by_tree() and the
	 * aggregations, so paging, counting and analysis always agree on which
	 * rows are in scope. All clause fragments are fixed strings; user input
	 * only ever lands in $params.
	 *
	 * @since  0.4.0
	 * @param  string $gedcom Tree identifier.
	 * @param  array  $args   {
	 *     Optional filters.
	 *     @type string $search        Free-text LIKE across name_recorded,
	 *                                 name_std and forenames.
	 *     @type string $name_std      Standardised-name LIKE match.
	 *     @type string $variant_group Exact variant-group tag.
	 *     @type string $placeID       Exact place key.
	 *     @type string $place_search  place_recorded LIKE match.
	 *     @type string $personID      Exact linked person.
	 *     @type string $recordtype    Exact record type.
	 *     @type string $role          Exact role.
	 *     @type int    $year_from     Minimum event year (eventdatetr).
	 *     @type int    $year_to       Maximum event year (eventdatetr).
	 *     @type bool   $unlinked_only Only occurrences with no person link.
	 *     @type bool   $include_private Include private rows (default false).
	 * }
	 * @param  string $p Optional column prefix (e.g. 'o.') for joined queries.
	 * @return array { where: string[], params: array }
	 */
	private static function build_where( $gedcom, $args, $p = '' ) {
		global $wpdb;

		$where  = array( "{$p}gedcom = %s" );
		$params = array( $gedcom );

		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[]  = "( {$p}name_recorded LIKE %s OR {$p}name_std LIKE %s OR {$p}forenames LIKE %s )";
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		if ( ! empty( $args['name_std'] ) ) {
			$where[]  = "{$p}name_std LIKE %s";
			$params[] = '%' . $wpdb->esc_like( $args['name_std'] ) . '%';
		}
		if ( ! empty( $args['variant_group'] ) ) {
			$where[]  = "{$p}variant_group = %s";
			$params[] = $args['variant_group'];
		}
		if ( ! empty( $args['placeID'] ) ) {
			$where[]  = "{$p}placeID = %s";
			$params[] = $args['placeID'];
		}
		if ( ! empty( $args['place_search'] ) ) {
			$where[]  = "{$p}place_recorded LIKE %s";
			$params[] = '%' . $wpdb->esc_like( $args['place_search'] ) . '%';
		}
		if ( ! empty( $args['personID'] ) ) {
			$where[]  = "{$p}personID = %s";
			$params[] = $args['personID'];
		}
		if ( ! empty( $args['recordtype'] ) ) {
			$where[]  = "{$p}recordtype = %s";
			$params[] = $args['recordtype'];
		}
		if ( ! empty( $args['role'] ) ) {
			$where[]  = "{$p}role = %s";
			$params[] = $args['role'];
		}
		if ( ! empty( $args['year_from'] ) ) {
			$where[]  = "{$p}eventdatetr >= %s";
			$params[] = sprintf( '%04d-01-01', (int) $args['year_from'] );
		}
		if ( ! empty( $args['year_to'] ) ) {
			$where[]  = "{$p}eventdatetr <= %s";
			$params[] = sprintf( '%04d-12-31', (int) $args['year_to'] );
		}
		if ( ! empty( $args['unlinked_only'] ) ) {
			$where[] = "( {$p}personID IS NULL OR {$p}personID = '' )";
		}
		if ( empty( $args['include_private'] ) ) {
			$where[] = "{$p}private = 0";
		}

		return array(
			'where'  => $where,
			'params' => $params,
		);
	}

	/**
	 * Fetch one occurrence by row id.
	 *
	 * @param  int $id Row id.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table.
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', absint( $id ) ) );
	}

	/**
	 * Fetch one occurrence by tree + occurrenceID.
	 *
	 * @param  string $gedcom       Tree identifier.
	 * @param  string $occurrenceID Occurrence string key.
	 * @return object|null
	 */
	public static function get_by_ref( $gedcom, $occurrenceID ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table.
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE gedcom = %s AND occurrenceID = %s LIMIT 1', $gedcom, $occurrenceID ) );
	}

	/**
	 * Query occurrences for a tree with optional filters.
	 *
	 * @param  string $gedcom Tree identifier.
	 * @param  array  $args   Filters (see build_where()) plus:
	 *     @type string $orderby 'name'|'name_recorded'|'eventdate'|'recorddate'|'place'|'id' (default 'name').
	 *     @type int    $limit   Page size (default 100).
	 *     @type int    $offset  Offset (default 0).
	 * @return array
	 */
	public static function get_by_tree( $gedcom, $args = array() ) {
		global $wpdb;
		$table = self::table();
		$built = self::build_where( $gedcom, $args );

		$orderby = 'name_std ASC, eventdatetr ASC, id ASC';
		if ( isset( $args['orderby'] ) ) {
			if ( 'eventdate' === $args['orderby'] ) {
				$orderby = 'eventdatetr ASC, id ASC';
			} elseif ( 'recorddate' === $args['orderby'] ) {
				$orderby = 'recorddatetr ASC, id ASC';
			} elseif ( 'name_recorded' === $args['orderby'] ) {
				$orderby = 'name_recorded ASC, id ASC';
			} elseif ( 'place' === $args['orderby'] ) {
				$orderby = 'place_recorded ASC, eventdatetr ASC, id ASC';
			} elseif ( 'id' === $args['orderby'] ) {
				$orderby = 'id ASC';
			}
		}
		if ( ! empty( $args['order'] ) && 'DESC' === strtoupper( $args['order'] ) ) {
			$orderby = str_replace( ' ASC', ' DESC', $orderby );
		}

		$limit  = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : 100;
		$offset = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;

		$sql              = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $built['where'] ) . " ORDER BY {$orderby} LIMIT %d OFFSET %d";
		$built['params'][] = $limit;
		$built['params'][] = $offset;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table; clause list built from fixed strings in build_where().
		return $wpdb->get_results( $wpdb->prepare( $sql, $built['params'] ) );
	}

	/**
	 * Count occurrences for a tree.
	 *
	 * Honours the SAME filter set as get_by_tree() (shared build_where(), so
	 * a paginated listing and its total always agree).
	 *
	 * @param  string $gedcom Tree identifier.
	 * @param  array  $args   Filters (see build_where()).
	 * @return int
	 */
	public static function count_by_tree( $gedcom, $args = array() ) {
		global $wpdb;
		$table = self::table();
		$built = self::build_where( $gedcom, $args );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table; clause list built from fixed strings in build_where(); params always include the gedcom placeholder.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE " . implode( ' AND ', $built['where'] ), $built['params'] ) );
	}

	/**
	 * Occurrence counts grouped by place (distribution analysis).
	 *
	 * Rows group by the resolved placeID when set, otherwise by the verbatim
	 * place_recorded string, so unresolved places still appear (as themselves)
	 * rather than vanishing from the analysis. Returned rows:
	 * { placeID: string ('' when unresolved), place_recorded: string,
	 *   total: int }.
	 *
	 * @since  0.4.0
	 * @param  string $gedcom Tree identifier.
	 * @param  array  $args   Filters (see build_where()) plus:
	 *     @type int $limit Max groups returned (default 500, by count desc).
	 * @return array
	 */
	public static function counts_by_place( $gedcom, $args = array() ) {
		global $wpdb;
		$table = self::table();
		$built = self::build_where( $gedcom, $args );
		$limit = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : 500;

		// Group key: the resolved placeID when set, otherwise the verbatim
		// string ('~raw~' prefix prevents key/string collisions). Both output
		// columns are constant within a group, so MIN() satisfies
		// ONLY_FULL_GROUP_BY while returning the exact value.
		$sql = "SELECT
				MIN( COALESCE( NULLIF( placeID, '' ), '' ) ) AS placeID,
				MIN( COALESCE( place_recorded, '' ) ) AS place_recorded,
				COUNT(*) AS total
			FROM {$table}
			WHERE " . implode( ' AND ', $built['where'] ) . "
			GROUP BY COALESCE( NULLIF( placeID, '' ), CONCAT( '~raw~', COALESCE( place_recorded, '' ) ) )
			ORDER BY total DESC
			LIMIT %d";
		$built['params'][] = $limit;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table; clause list built from fixed strings in build_where().
		return $wpdb->get_results( $wpdb->prepare( $sql, $built['params'] ) );
	}

	/**
	 * Occurrence counts grouped by event-date period (distribution analysis).
	 *
	 * Buckets on YEAR(eventdatetr) in spans of $args['span'] years (default
	 * 10). Undated occurrences return one row with period_start = null so
	 * callers can show an "undated" bucket instead of silently dropping rows.
	 * Returned rows: { period_start: int|null, total: int }.
	 *
	 * @since  0.4.0
	 * @param  string $gedcom Tree identifier.
	 * @param  array  $args   Filters (see build_where()) plus:
	 *     @type int $span Period width in years (default 10).
	 * @return array
	 */
	public static function counts_by_period( $gedcom, $args = array() ) {
		global $wpdb;
		$table = self::table();
		$built = self::build_where( $gedcom, $args );
		$span  = isset( $args['span'] ) ? max( 1, (int) $args['span'] ) : 10;

		$sql = "SELECT
				IF( eventdatetr IS NULL, NULL, FLOOR( YEAR( eventdatetr ) / %d ) * %d ) AS period_start,
				COUNT(*) AS total
			FROM {$table}
			WHERE " . implode( ' AND ', $built['where'] ) . '
			GROUP BY period_start
			ORDER BY period_start IS NULL, period_start ASC';
		$params = array_merge( array( $span, $span ), $built['params'] );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table; clause list built from fixed strings in build_where().
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	}

	/**
	 * Occurrence counts grouped by place AND period in one pass (the
	 * distribution matrix). Same grouping semantics as counts_by_place() and
	 * counts_by_period(). Returned rows: { placeID, place_recorded,
	 * period_start: int|null, total: int }.
	 *
	 * @since  0.4.0
	 * @param  string $gedcom Tree identifier.
	 * @param  array  $args   Filters (see build_where()) plus:
	 *     @type int $span  Period width in years (default 10).
	 *     @type int $limit Max rows returned (default 2000).
	 * @return array
	 */
	public static function counts_by_place_period( $gedcom, $args = array() ) {
		global $wpdb;
		$table = self::table();
		$built = self::build_where( $gedcom, $args );
		$span  = isset( $args['span'] ) ? max( 1, (int) $args['span'] ) : 10;
		$limit = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : 2000;

		// Same grouping semantics as counts_by_place(), with the period bucket
		// as a second dimension (alias in GROUP BY is valid MySQL).
		$sql = "SELECT
				MIN( COALESCE( NULLIF( placeID, '' ), '' ) ) AS placeID,
				MIN( COALESCE( place_recorded, '' ) ) AS place_recorded,
				IF( eventdatetr IS NULL, NULL, FLOOR( YEAR( eventdatetr ) / %d ) * %d ) AS period_start,
				COUNT(*) AS total
			FROM {$table}
			WHERE " . implode( ' AND ', $built['where'] ) . "
			GROUP BY COALESCE( NULLIF( placeID, '' ), CONCAT( '~raw~', COALESCE( place_recorded, '' ) ) ),
				period_start
			ORDER BY total DESC
			LIMIT %d";
		$params = array_merge( array( $span, $span ), $built['params'], array( $limit ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table; clause list built from fixed strings in build_where().
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
	}

	/**
	 * Occurrence counts grouped by Chapman county code (choropleth data).
	 *
	 * Joins resolved occurrences (placeID set) to the place authority and
	 * groups by its chapman code. Only assigned counties return rows; the
	 * caller derives the unassigned remainder as
	 * count_by_tree() - sum(returned totals) so nothing is silently lost.
	 * Returned rows: { chapman: string, total: int }.
	 *
	 * @since  0.5.0
	 * @param  string $gedcom Tree identifier.
	 * @param  array  $args   Filters (see build_where()).
	 * @return array
	 */
	public static function counts_by_county( $gedcom, $args = array() ) {
		global $wpdb;
		$table  = self::table();
		$places = ANFT_DB::places();
		$built  = self::build_where( $gedcom, $args, 'o.' );

		$sql = "SELECT pl.chapman AS chapman, COUNT(*) AS total
			FROM {$table} o
			INNER JOIN {$places} pl
				ON pl.gedcom = o.gedcom AND pl.id = CAST(o.placeID AS UNSIGNED)
			WHERE o.placeID REGEXP '^[0-9]+\$'
				AND pl.chapman IS NOT NULL AND pl.chapman <> ''
				AND " . implode( ' AND ', $built['where'] ) . '
			GROUP BY pl.chapman
			ORDER BY total DESC';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own tables; clause list built from fixed strings in build_where().
		return $wpdb->get_results( $wpdb->prepare( $sql, $built['params'] ) );
	}

	/**
	 * Occurrence counts grouped by country code (world choropleth data).
	 *
	 * Same join semantics as counts_by_county(): resolved occurrences only,
	 * assigned countries only; the caller derives the unassigned remainder.
	 * Returned rows: { country: string (ISO alpha-3), total: int }.
	 *
	 * @since  0.6.0
	 * @param  string $gedcom Tree identifier.
	 * @param  array  $args   Filters (see build_where()).
	 * @return array
	 */
	public static function counts_by_country( $gedcom, $args = array() ) {
		global $wpdb;
		$table  = self::table();
		$places = ANFT_DB::places();
		$built  = self::build_where( $gedcom, $args, 'o.' );

		$sql = "SELECT pl.country AS country, COUNT(*) AS total
			FROM {$table} o
			INNER JOIN {$places} pl
				ON pl.gedcom = o.gedcom AND pl.id = CAST(o.placeID AS UNSIGNED)
			WHERE o.placeID REGEXP '^[0-9]+\$'
				AND pl.country IS NOT NULL AND pl.country <> ''
				AND " . implode( ' AND ', $built['where'] ) . '
			GROUP BY pl.country
			ORDER BY total DESC';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own tables; clause list built from fixed strings in build_where().
		return $wpdb->get_results( $wpdb->prepare( $sql, $built['params'] ) );
	}

	/**
	 * Point every occurrence bearing an exact verbatim place string at a
	 * place-authority row (the resolution step).
	 *
	 * Sets ONLY placeID; place_recorded is never touched (spec-00 Section 3).
	 *
	 * @since  0.5.0
	 * @param  string $gedcom         Tree identifier.
	 * @param  string $place_recorded Exact verbatim string to match.
	 * @param  int    $place_id       Place authority row id.
	 * @return int|false              Rows updated.
	 */
	public static function assign_place( $gedcom, $place_recorded, $place_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own table.
		return $wpdb->update(
			self::table(),
			array(
				'placeID'    => (string) absint( $place_id ),
				'updated_at' => ANFT_DB::now(),
			),
			array(
				'gedcom'         => $gedcom,
				'place_recorded' => $place_recorded,
			)
		);
	}

	/**
	 * Distinct record types present in a tree (for filter dropdowns).
	 *
	 * @since  0.4.0
	 * @param  string $gedcom Tree identifier.
	 * @return string[]
	 */
	public static function record_types( $gedcom ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table.
		return $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT recordtype FROM {$table} WHERE gedcom = %s AND recordtype IS NOT NULL AND recordtype <> '' ORDER BY recordtype ASC", $gedcom ) );
	}

	/**
	 * Insert an occurrence.
	 *
	 * name_recorded is required and stored verbatim (sanitised for storage
	 * safety only - no normalisation). If occurrenceID is empty a sequential
	 * one is generated ('O1', 'O2', ... scoped to the tree). metaphone derives
	 * from name_std (never from the recorded original).
	 *
	 * @param  array $data Field => value pairs (incl. gedcom, name_recorded).
	 * @return int|false   New row id, or false.
	 */
	public static function insert( $data ) {
		global $wpdb;

		if ( empty( $data['gedcom'] ) || ! isset( $data['name_recorded'] ) || '' === trim( (string) $data['name_recorded'] ) ) {
			return false;
		}
		if ( empty( $data['occurrenceID'] ) ) {
			$data['occurrenceID'] = self::next_ref( $data['gedcom'] );
		}
		if ( ! isset( $data['metaphone'] ) && ! empty( $data['name_std'] ) ) {
			$data['metaphone'] = metaphone( $data['name_std'] );
		}

		$now  = ANFT_DB::now();
		$data = array_merge(
			array(
				'created_by_user_id' => get_current_user_id(),
				'created_at'         => $now,
				'updated_at'         => $now,
			),
			$data
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table.
		$result = $wpdb->insert( self::table(), $data );
		return $result ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Update an occurrence.
	 *
	 * Callers must pass name_recorded/place_recorded only when the USER edited
	 * the verbatim value - never as a normalisation side effect. Passing an
	 * empty name_recorded is rejected (the verbatim original is required).
	 *
	 * @param  int   $id   Row id.
	 * @param  array $data Field => value pairs.
	 * @return int|false
	 */
	public static function update( $id, $data ) {
		global $wpdb;
		if ( isset( $data['name_recorded'] ) && '' === trim( (string) $data['name_recorded'] ) ) {
			return false;
		}
		if ( isset( $data['name_std'] ) && ! isset( $data['metaphone'] ) ) {
			$data['metaphone'] = $data['name_std'] ? metaphone( $data['name_std'] ) : '';
		}
		$data['updated_at'] = ANFT_DB::now();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table.
		return $wpdb->update( self::table(), $data, array( 'id' => absint( $id ) ) );
	}

	/**
	 * Link / unlink an occurrence to a core person (the promotion trail).
	 *
	 * @param  int         $id       Row id.
	 * @param  string|null $personID Person key, or null/'' to unlink.
	 * @return int|false
	 */
	public static function set_person( $id, $personID ) {
		return self::update( $id, array( 'personID' => $personID ? (string) $personID : null ) );
	}

	/**
	 * Delete an occurrence.
	 *
	 * @param  int $id Row id.
	 * @return int|false
	 */
	public static function delete( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table.
		return $wpdb->delete( self::table(), array( 'id' => absint( $id ) ) );
	}

	/**
	 * Delete all occurrences for a tree.
	 *
	 * @param  string $gedcom Tree identifier.
	 * @return int|false
	 */
	public static function delete_by_gedcom( $gedcom ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table.
		return $wpdb->delete( self::table(), array( 'gedcom' => $gedcom ) );
	}

	/**
	 * Next sequential occurrenceID for a tree ('O' + n).
	 *
	 * @param  string $gedcom Tree identifier.
	 * @return string
	 */
	private static function next_ref( $gedcom ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- own table.
		$max = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(CAST(SUBSTRING(occurrenceID, 2) AS UNSIGNED)) FROM {$table} WHERE gedcom = %s AND occurrenceID REGEXP '^O[0-9]+$'", $gedcom ) );
		return 'O' . ( $max + 1 );
	}
}
