<?php
/**
 * AP Family Trees - Events Table
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes/db
 * @since      2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ANFT_Events_Table {

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- DB table class: every query targets this class's own table, whose name is interpolated from a trusted internal constant + $wpdb->prefix (never a %s placeholder); all values pass through $wpdb->prepare(). File-wide because a single-line phpcs:ignore cannot cover a multi-line query's continuation lines.

	public static function table() {
		return ANFT_DB::events();
	}

	public static function get_by_person( $gedcom, $personID ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE gedcom = %s AND persfamID = %s ORDER BY eventdatetr ASC', $gedcom, $personID ) );
	}

	public static function get_by_family( $gedcom, $familyID ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE gedcom = %s AND persfamID = %s ORDER BY eventdatetr ASC', $gedcom, $familyID ) );
	}

	public static function get_first_by_type( $gedcom, $persfamID, $type ) {
		global $wpdb;
  return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE gedcom = %s AND persfamID = %s AND eventtypeID = %s ORDER BY id ASC LIMIT 1', $gedcom, $persfamID, $type ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	}

	public static function get_by_tree( $gedcom ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE gedcom = %s', $gedcom ) );
	}

	public static function insert( $data ) {
		global $wpdb;
		$now  = ANFT_DB::now();
		$data = array_merge(
			array( 'created_by_user_id' => get_current_user_id(), 'created_at' => $now, 'updated_at' => $now ),
			$data
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$result = $wpdb->insert( self::table(), $data );
		return $result ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Fetch an event by tree + eventID (the string key minted at import).
	 *
	 * @since  0.8.0
	 * @param  string $gedcom  Tree identifier.
	 * @param  string $eventID Event reference (e.g. E1).
	 * @return object|null
	 */
	public static function get_by_ref( $gedcom, $eventID ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE gedcom = %s AND eventID = %s LIMIT 1', $gedcom, $eventID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	}

	/**
	 * Update an event by row ID.
	 *
	 * @since  0.8.0
	 * @param  int   $id   Row ID.
	 * @param  array $data Field => value pairs.
	 * @return int|false
	 */
	public static function update( $id, $data ) {
		global $wpdb;
		$data['updated_at'] = ANFT_DB::now();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- core table write.
		return $wpdb->update( self::table(), $data, array( 'id' => absint( $id ) ) );
	}

	/**
	 * Mint eventIDs (E1, E2... unique per tree) for rows imported before core
	 * 0.8.0, which left eventID NULL. Idempotent: only NULL/empty rows are
	 * touched, numbering continues after each tree's highest existing E<n>,
	 * and once every row carries an eventID this is a cheap no-op. Runs from
	 * ANCP_Schema::install().
	 *
	 * @since  0.8.0
	 * @return void
	 */
	public static function backfill_event_ids() {
		global $wpdb;
		$table = self::table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- core table via ANFT_DB.
		$trees = $wpdb->get_col( "SELECT DISTINCT gedcom FROM {$table} WHERE eventID IS NULL OR eventID = ''" );
		if ( empty( $trees ) ) {
			return;
		}

		foreach ( $trees as $gedcom ) {
			// Continue after the tree's highest existing E<n> so minted IDs
			// never collide with importer-assigned ones.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$seq = (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(CAST(SUBSTRING(eventID, 2) AS UNSIGNED)) FROM {$table} WHERE gedcom = %s AND eventID REGEXP '^E[0-9]+$'", $gedcom ) );

			do {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
				$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} WHERE gedcom = %s AND (eventID IS NULL OR eventID = '') ORDER BY id ASC LIMIT 500", $gedcom ) );
				if ( empty( $ids ) ) {
					break;
				}
				// One CASE-per-batch update keeps this portable (no window
				// functions or user variables) and fast on large trees.
				$cases = '';
				foreach ( $ids as $id ) {
					$cases .= $wpdb->prepare( ' WHEN %d THEN %s', (int) $id, 'E' . ( ++$seq ) );
				}
				$id_list = implode( ',', array_map( 'absint', $ids ) );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- ids are absint'd, cases built via prepare().
				$wpdb->query( "UPDATE {$table} SET eventID = CASE id{$cases} END WHERE id IN ({$id_list})" );
			} while ( count( $ids ) === 500 );
		}
	}

	public static function delete_by_gedcom( $gedcom ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->delete( self::table(), array( 'gedcom' => $gedcom ) );
	}

	/**
	 * Delete all events attached to a person or family reference.
	 *
	 * @param  string $gedcom    Tree slug.
	 * @param  string $persfamID Person (I..) or family (F..) GEDCOM ID.
	 * @return int|false
	 */
	public static function delete_by_persfam( $gedcom, $persfamID ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->delete( self::table(), array( 'gedcom' => $gedcom, 'persfamID' => $persfamID ) );
	}
}
