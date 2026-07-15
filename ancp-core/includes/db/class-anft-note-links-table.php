<?php
/**
 * AP Family Trees - Note Links Table
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes/db
 * @since      2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ANFT_Note_Links_Table {

	public static function table() {
		return ANFT_DB::note_links();
	}

	public static function get_by_person( $gedcom, $personID ) {
		global $wpdb;
		$t_note_links = self::table();
		$t_notes      = ANFT_DB::notes();
  return $wpdb->get_results( $wpdb->prepare( "SELECT nl.*, n.note FROM {$t_note_links} nl LEFT JOIN {$t_notes} n ON n.noteID = nl.noteID AND n.gedcom = nl.gedcom WHERE nl.gedcom = %s AND nl.persfamID = %s ORDER BY nl.ordernum ASC", $gedcom, $personID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	}

	/**
	 * Fetch all note links with note text for a tree, indexed by persfamID.
	 *
	 * Returns rows with persfamID and note columns for use by the exporter.
	 *
	 * @since  0.0.1
	 * @param  string $gedcom Tree identifier.
	 * @return array
	 */
	public static function get_by_tree( $gedcom ) {
		global $wpdb;
		$t_note_links = self::table();
		$t_notes      = ANFT_DB::notes();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- querying own tables; table names cannot use %s placeholder in prepare().
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT nl.persfamID, n.note FROM {$t_note_links} nl LEFT JOIN {$t_notes} n ON n.noteID = nl.noteID AND n.gedcom = nl.gedcom WHERE nl.gedcom = %s ORDER BY nl.persfamID ASC, nl.ordernum ASC",
				$gedcom
			)
		);
		// phpcs:enable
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

	public static function delete_by_gedcom( $gedcom ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->delete( self::table(), array( 'gedcom' => $gedcom ) );
	}

	/**
	 * Delete all note links attached to a person or family reference.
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
