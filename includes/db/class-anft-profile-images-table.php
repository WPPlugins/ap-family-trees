<?php
/**
 * AP Family Trees - Profile Images Table
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes/db
 * @since      2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ANFT_Profile_Images_Table {

	public static function table() {
		return ANFT_DB::profile_images();
	}

	public static function get_primary( $gedcom, $personID ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE gedcom = %s AND personID = %s ORDER BY sort_order ASC, id ASC LIMIT 1', $gedcom, $personID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	}

	public static function get_all_for_person( $gedcom, $personID ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE gedcom = %s AND personID = %s ORDER BY sort_order ASC, id ASC', $gedcom, $personID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	}

	public static function insert( $data ) {
		global $wpdb;
		$now  = ANFT_DB::now();
		$data = array_merge(
			array( 'created_by_user_id' => get_current_user_id(), 'created_at' => $now, 'updated_at' => $now ),
			$data
		);
		$result = $wpdb->insert( self::table(), $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $result ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Insert or update a profile image URL for a specific person.
	 *
	 * If a row exists for this gedcom + personID combination, the URL is
	 * updated. If no row exists, a new record is inserted.
	 *
	 * @since  2.0.0
	 * @param  string $gedcom   Tree identifier.
	 * @param  string $personID GEDCOM person reference.
	 * @param  string $url      Full image URL from the WordPress Media Library.
	 * @return int|false        Row ID on insert, rows-affected on update, false on failure.
	 */
	public static function upsert( $gedcom, $personID, $url ) {
		$existing = self::get_primary( $gedcom, $personID );

		if ( $existing ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- targeted update by primary key.
			return $wpdb->update(
				self::table(),
				array(
					'url'        => esc_url_raw( $url ),
					'updated_at' => ANFT_DB::now(),
				),
				array( 'id' => (int) $existing->id )
			);
		}

		return self::insert(
			array(
				'gedcom'   => $gedcom,
				'personID' => $personID,
				'url'      => esc_url_raw( $url ),
			)
		);
	}

	/**
	 * Update URL and caption for an existing image record.
	 *
	 * @param  int    $id      Row ID.
	 * @param  string $url     Image URL.
	 * @param  string $caption Caption text.
	 * @return int|false
	 */
	public static function update_item( $id, $url, $caption, $sort_order = 0 ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- targeted update by primary key.
		return $wpdb->update(
			self::table(),
			array(
				'url'        => esc_url_raw( $url ),
				'caption'    => sanitize_text_field( $caption ),
				'sort_order' => absint( $sort_order ),
				'updated_at' => ANFT_DB::now(),
			),
			array( 'id' => absint( $id ) )
		);
	}

	/**
	 * Delete a single image record by its ID.
	 *
	 * @param  int $id Row ID.
	 * @return int|false
	 */
	public static function delete_by_id( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- targeted delete by primary key.
		return $wpdb->delete( self::table(), array( 'id' => absint( $id ) ) );
	}

	/**
	 * Delete all profile image records for a specific person.
	 *
	 * @since  2.0.0
	 * @param  string $gedcom   Tree identifier.
	 * @param  string $personID GEDCOM person reference.
	 * @return int|false        Number of rows deleted, or false on failure.
	 */
	public static function delete_for_person( $gedcom, $personID ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- targeted delete by gedcom + personID.
		return $wpdb->delete(
			self::table(),
			array(
				'gedcom'   => $gedcom,
				'personID' => $personID,
			)
		);
	}

	public static function delete_by_gedcom( $gedcom ) {
		global $wpdb;
		return $wpdb->delete( self::table(), array( 'gedcom' => $gedcom ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	}
}
