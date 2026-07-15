<?php
/**
 * AP Family Trees - Places Table
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes/db
 * @since      2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ANFT_Places_Table {

	public static function table() {
		return ANFT_DB::places();
	}

	public static function get_by_tree( $gedcom ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE gedcom = %s ORDER BY place ASC', $gedcom ) );
	}

	/**
	 * Fetch one place by row id.
	 *
	 * @since  0.5.0
	 * @param  int $id Row id.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', absint( $id ) ) );
	}

	/**
	 * Set (or clear) a place's Chapman county code.
	 *
	 * The county assignment is a STANDARDISED value on the place authority
	 * (spec-00 Section 3): user-correctable, never derived onto the verbatim
	 * place strings occurrences carry.
	 *
	 * @since  0.5.0
	 * @param  int    $id      Place row id.
	 * @param  string $chapman Chapman code (e.g. 'GLS'), or '' to clear.
	 * @return int|false
	 */
	public static function set_chapman( $id, $chapman, $country = 'GBR' ) {
		global $wpdb;
		$chapman = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', (string) $chapman ), 0, 10 ) );
		$country = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', (string) $country ), 0, 3 ) );
		$data    = array(
			'chapman'    => ( '' === $chapman ) ? null : $chapman,
			'updated_at' => ANFT_DB::now(),
		);
		// A historic county implies its country (Chapman codes cover both the
		// UK and Ireland - the CALLER knows which; default GBR). Clearing the
		// county leaves the country untouched (it may have been set directly).
		if ( '' !== $chapman && '' !== $country ) {
			$data['country'] = $country;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own table.
		return $wpdb->update(
			self::table(),
			$data,
			array( 'id' => absint( $id ) )
		);
	}

	/**
	 * Set (or clear) a place's country (ISO 3166-1 alpha-3).
	 *
	 * Setting a non-GB country clears any chapman county (they cannot
	 * coexist); the verbatim place strings on occurrences are never touched.
	 *
	 * @since  0.6.0
	 * @param  int    $id      Place row id.
	 * @param  string $country ISO alpha-3 code (e.g. 'USA'), or '' to clear.
	 * @return int|false
	 */
	public static function set_country( $id, $country ) {
		global $wpdb;
		$country = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', (string) $country ), 0, 3 ) );
		$data    = array(
			'country'    => ( '' === $country ) ? null : $country,
			'updated_at' => ANFT_DB::now(),
		);
		// A county can only coexist with its own country (GBR or IRL).
		if ( '' !== $country && ! in_array( $country, array( 'GBR', 'IRL' ), true ) ) {
			$data['chapman'] = null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own table.
		return $wpdb->update(
			self::table(),
			$data,
			array( 'id' => absint( $id ) )
		);
	}

	/**
	 * Update a place's descriptive metadata (additive API, core 0.12.0).
	 *
	 * Whitelisted fields only: longitude, latitude, zoom, placelevel,
	 * temple, geoignore, notes. The place STRING and gedcom are immutable
	 * here (renames belong to the future place-merge utility - CLAUDE.md
	 * backlog), and chapman/country keep their dedicated setters with their
	 * own coexistence rules. Values are typed and clamped; invalid values
	 * skip that field rather than failing the call (importer-safe).
	 *
	 * @since  0.12.0
	 * @param  int   $id   Place row id.
	 * @param  array $data Field => value pairs (unknown keys ignored).
	 * @return int|false Rows updated, false on error, 0 when nothing to set.
	 */
	public static function update_meta( $id, $data ) {
		global $wpdb;
		$data   = (array) $data;
		$update = array();
		foreach ( array( 'longitude', 'latitude' ) as $coord ) {
			if ( array_key_exists( $coord, $data ) ) {
				$value = trim( (string) $data[ $coord ] );
				if ( '' === $value ) {
					$update[ $coord ] = null;
				} elseif ( is_numeric( $value ) ) {
					$range = 'latitude' === $coord ? 90 : 180;
					if ( abs( (float) $value ) <= $range ) {
						$update[ $coord ] = (float) $value;
					}
				}
			}
		}
		foreach ( array( 'zoom', 'placelevel' ) as $tiny ) {
			if ( array_key_exists( $tiny, $data ) ) {
				$value = trim( (string) $data[ $tiny ] );
				if ( '' === $value ) {
					$update[ $tiny ] = null;
				} elseif ( is_numeric( $value ) ) {
					$update[ $tiny ] = max( 0, min( 127, (int) $value ) );
				}
			}
		}
		foreach ( array( 'temple', 'geoignore' ) as $flag ) {
			if ( array_key_exists( $flag, $data ) ) {
				$update[ $flag ] = empty( $data[ $flag ] ) ? 0 : 1;
			}
		}
		if ( array_key_exists( 'notes', $data ) ) {
			$update['notes'] = null === $data['notes'] ? null : (string) $data['notes'];
		}
		if ( empty( $update ) ) {
			return 0;
		}
		$update['updated_at'] = ANFT_DB::now();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- own table.
		return $wpdb->update( self::table(), $update, array( 'id' => absint( $id ) ) );
	}

	public static function get_or_insert( $gedcom, $place_string ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$existing = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE gedcom = %s AND place = %s LIMIT 1', $gedcom, $place_string ) );
		if ( $existing ) {
			return (int) $existing;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$wpdb->insert( self::table(), array(
			'gedcom'             => $gedcom,
			'place'              => $place_string,
			'created_by_user_id' => get_current_user_id(),
			'created_at'         => ANFT_DB::now(),
			'updated_at'         => ANFT_DB::now(),
		) );
		return (int) $wpdb->insert_id;
	}

	public static function delete_by_gedcom( $gedcom ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->delete( self::table(), array( 'gedcom' => $gedcom ) );
	}
}
