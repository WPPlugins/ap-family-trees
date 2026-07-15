<?php
/**
 * ANCP Core - Citations Table (GEDCOM source citation, spec-00 5.4).
 *
 * A citation attaches a source to a person, family, event or name.
 * persfamID targets a person or family (string-key convention); eventID and
 * nameID are optional refinements.
 *
 * @package    AncestorPress\Core
 * @subpackage AncestorPress\Core\DB
 * @since      0.7.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ANFT_Citations_Table {

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- DB table class: every query targets this class's own table, whose name is interpolated from a trusted internal constant + $wpdb->prefix (never a %s placeholder); all values pass through $wpdb->prepare(). File-wide because a single-line phpcs:ignore cannot cover a multi-line query's continuation lines.

	public static function table() {
		return ANFT_DB::citations();
	}

	/**
	 * Citations for a person/family, with source details joined for display.
	 *
	 * @param  string $gedcom    Tree identifier.
	 * @param  string $persfamID Person or family reference.
	 * @return array             Citation rows with source_title/author/publisher.
	 */
	public static function get_for_persfam( $gedcom, $persfamID ) {
		global $wpdb;
		$citations = self::table();
		$sources   = ANFT_DB::sources();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- core tables via ANFT_DB.
		return $wpdb->get_results( $wpdb->prepare(
			"SELECT c.*, s.title AS source_title, s.author AS source_author, s.publisher AS source_publisher
			 FROM {$citations} c
			 LEFT JOIN {$sources} s ON s.gedcom = c.gedcom AND s.sourceID = c.sourceID
			 WHERE c.gedcom = %s AND c.persfamID = %s
			 ORDER BY c.ordernum ASC, c.id ASC",
			$gedcom,
			$persfamID
		) );
	}

	/**
	 * Citations referencing a source (for frequency/usage displays).
	 *
	 * @param  string $gedcom   Tree identifier.
	 * @param  string $sourceID Source reference.
	 * @return array
	 */
	public static function get_by_source( $gedcom, $sourceID ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE gedcom = %s AND sourceID = %s ORDER BY persfamID ASC', $gedcom, $sourceID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	}

	/**
	 * Count citations in a tree.
	 *
	 * @param  string $gedcom Tree identifier.
	 * @return int
	 */
	public static function count_by_tree( $gedcom ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE gedcom = %s', $gedcom ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	}

	/**
	 * Insert a citation.
	 *
	 * @param  array $data Field => value pairs.
	 * @return int|false   New row ID or false.
	 */
	public static function insert( $data ) {
		global $wpdb;
		$now  = ANFT_DB::now();
		$data = array_merge(
			array(
				'created_by_user_id' => get_current_user_id(),
				'created_at'         => $now,
				'updated_at'         => $now,
			),
			$data
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- core table write.
		$result = $wpdb->insert( self::table(), $data );
		return $result ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Update a citation by row ID.
	 *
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
	 * Delete a citation by row ID.
	 *
	 * @param  int $id Row ID.
	 * @return int|false
	 */
	public static function delete( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- core table write.
		return $wpdb->delete( self::table(), array( 'id' => absint( $id ) ) );
	}

	/**
	 * Delete all citations attached to a person/family (cascade helper).
	 *
	 * @param  string $gedcom    Tree identifier.
	 * @param  string $persfamID Person or family reference.
	 * @return void
	 */
	public static function delete_by_persfam( $gedcom, $persfamID ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- core table write.
		$wpdb->delete(
			self::table(),
			array(
				'gedcom'    => $gedcom,
				'persfamID' => $persfamID,
			)
		);
	}

	/**
	 * Delete all citations referencing a source (source delete cascade).
	 *
	 * @param  string $gedcom   Tree identifier.
	 * @param  string $sourceID Source reference.
	 * @return void
	 */
	public static function delete_by_source( $gedcom, $sourceID ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- core table write.
		$wpdb->delete(
			self::table(),
			array(
				'gedcom'   => $gedcom,
				'sourceID' => $sourceID,
			)
		);
	}

	/**
	 * Delete all citations for a tree.
	 *
	 * @param  string $gedcom Tree identifier.
	 * @return void
	 */
	public static function delete_by_gedcom( $gedcom ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- core table write.
		$wpdb->delete( self::table(), array( 'gedcom' => $gedcom ) );
	}
}
