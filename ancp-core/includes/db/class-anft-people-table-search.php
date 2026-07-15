<?php
/**
 * AP Family Trees - People Table Search Extension
 * Adds the search() method used by the member search widget/block/shortcode.
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes/db
 * @since      2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Extend ANFT_People_Table with a search method via a helper function
// (avoids modifying the generated table class directly).

/**
 * Search members by name within a tree.
 *
 * @param  string $gedcom          Tree identifier.
 * @param  string $query           Search string (partial name).
 * @param  bool   $include_living  Whether to include living persons.
 * @param  int    $limit           Max results to return.
 * @return array
 */
function apft_search_members( $gedcom, $query, $include_living = false, $limit = 30 ) {
	global $wpdb;

	$query = trim( $query );
	if ( '' === $query || '' === $gedcom ) {
		return array();
	}

	$table = ANFT_DB::people();
	$like  = '%' . $wpdb->esc_like( $query ) . '%';

	if ( $include_living ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- querying own table; table name cannot use %s placeholder.
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, personID, firstname, lastname, birthdate, deathdate, living, private
				 FROM {$table}
				 WHERE gedcom = %s
				   AND private = 0
				   AND ( firstname LIKE %s OR lastname LIKE %s
				         OR CONCAT( COALESCE(firstname,''), ' ', COALESCE(lastname,'') ) LIKE %s )
				 ORDER BY lastname ASC, firstname ASC
				 LIMIT %d",
				$gedcom, $like, $like, $like, $limit
			)
		);
		// phpcs:enable
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- querying own table; table name cannot use %s placeholder.
	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, personID, firstname, lastname, birthdate, deathdate, living, private
			 FROM {$table}
			 WHERE gedcom = %s
			   AND private = 0
			   AND living  = 0
			   AND ( firstname LIKE %s OR lastname LIKE %s
			         OR CONCAT( COALESCE(firstname,''), ' ', COALESCE(lastname,'') ) LIKE %s )
			 ORDER BY lastname ASC, firstname ASC
			 LIMIT %d",
			$gedcom, $like, $like, $like, $limit
		)
	);
	// phpcs:enable
}
