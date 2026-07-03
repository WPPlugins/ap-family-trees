<?php
/**
 * AP Family Trees - Chart Type Registry
 *
 * Single source of truth for all available chart types.
 * Addons extend this via the 'apft_chart_types' filter.
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes
 * @since      0.0.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APFT_Chart_Types {

	/**
	 * Return all registered chart types.
	 *
	 * Each entry:
	 *   'label'   string  Display name shown in admin UI.
	 *   'desc'    string  Short description.
	 *   'render'  int     Internal render code passed to the drawing engine.
	 *   'pro'     bool    Whether this type requires a Pro licence.
	 *   'group'   string  UI group: 'descendant', 'ancestor', 'other'.
	 *
	 * Addons add entries via:
	 *   add_filter( 'apft_chart_types', function( $types ) { ... return $types; } );
	 *
	 * @since  0.0.1
	 * @return array slug => definition array
	 */
	public static function get_all() {
		$types = array(

			// ── A1: Descendant Vertical ───────────────────────────────────────────
			'descendant' => array(
				'label'  => __( 'Descendant Vertical', 'ap-family-trees' ),
				'desc'   => __( 'A1 — The default chart. Starts with the oldest ancestor at the top and flows downward through each generation of descendants.', 'ap-family-trees' ),
				'render' => 11,
				'pro'    => false,
				'group'  => 'descendant',
			),

			// ── A2: Descendant Horizontal ─────────────────────────────────────────
			'descendant-horizontal' => array(
				'label'  => __( 'Descendant Horizontal', 'ap-family-trees' ),
				'desc'   => __( 'A2 — Same as Descendant Vertical but rotated: oldest ancestor on the left, descendants spreading rightward. Better for wide families with many siblings.', 'ap-family-trees' ),
				'render' => 41,
				'pro'    => 'pro_plus',
				'group'  => 'descendant',
			),

			// ── B2: Ancestor Horizontal ───────────────────────────────────────────
			// The industry-standard pedigree format used by Ancestry, FamilySearch
			// and MacFamilyTree: subject on the left, ancestors branching rightward.
			'ancestor' => array(
				'label'  => __( 'Ancestor Horizontal', 'ap-family-trees' ),
				'desc'   => __( 'B2 — The industry-standard pedigree chart. Starts with a person on the left and traces their ancestors rightward through each generation. Used by Ancestry, FamilySearch and most genealogy software.', 'ap-family-trees' ),
				'render' => 12,
				'pro'    => true,
				'group'  => 'ancestor',
			),

			// ── B1: Ancestor Vertical ─────────────────────────────────────────────
			'ancestor-vertical' => array(
				'label'  => __( 'Ancestor Vertical', 'ap-family-trees' ),
				'desc'   => __( 'B1 — Subject at the bottom, ancestors spread upward and outward. Father\'s line to the left, mother\'s line to the right. Each generation occupies its own row.', 'ap-family-trees' ),
				'render' => 21,
				'pro'    => 'pro_plus',
				'group'  => 'ancestor',
			),

			// ── C1: Descendant Compact Text ───────────────────────────────────────
			'descendant-compact' => array(
				'label'  => __( 'Descendant Compact Text', 'ap-family-trees' ),
				'desc'   => __( 'C1 — An indented text list of all descendants. No boxes — names and dates only. Ideal for printing or sharing very large trees.', 'ap-family-trees' ),
				'render' => 61,
				'pro'    => 'pro_plus',
				'group'  => 'descendant',
			),

			// ── E2: Hourglass ────────────────────────────────────────────────────
			'hourglass' => array(
				'label'  => __( 'Hourglass', 'ap-family-trees' ),
				'desc'   => __( 'E2 — Shows ancestors and descendants of one person in a single chart: ancestors branch leftward, the subject is in the centre, descendants branch rightward. Requires both parents and children to be recorded.', 'ap-family-trees' ),
				'render' => 13,
				'pro'    => 'pro_plus',
				'group'  => 'combined',
			),

			// ── RETIRED ───────────────────────────────────────────────────────────
			// ancestor-horizontal (render 42, RTL right-to-left) removed from the
			// available chart list. The slot B2 is now filled by 'ancestor' (render 12,
			// LTR — the industry standard). Any existing charts saved with the
			// ancestor-horizontal slug will still render via the engine but will not
			// appear in the New Chart dropdown.
		);

		/**
		 * Filter the registered chart types.
		 *
		 * @since 0.0.1
		 * @param array $types Associative array of slug => definition.
		 */
		return apply_filters( 'apft_chart_types', $types );
	}

	/**
	 * Return chart types available to the current user.
	 * Free users only see non-Pro types.
	 *
	 * @since  0.0.1
	 * @return array
	 */

	/**
	 * Check whether a specific chart type is available to the current user.
	 *
	 * @param  string $slug Chart type slug.
	 * @return bool
	 */
	public static function is_available( $slug ) {
		$all = self::get_all();
		if ( ! isset( $all[ $slug ] ) ) {
			return false;
		}
		$def = $all[ $slug ];

		// apft_is_pro()/apft_is_pro_plus() return false both for unlicensed users
		// and in the stripped Free build, so pro charts are correctly gated in
		// every build without relying on Freemius block removal.

		// Free chart - always available.
		if ( empty( $def['pro'] ) ) {
			return true;
		}
		// Pro Plus tier chart.
		if ( 'pro_plus' === $def['pro'] ) {
			return apft_is_pro_plus();
		}
		// Pro tier chart - any paying customer (apft_is_pro covers Pro or Pro Plus).
		return apft_is_pro();
	}

	/**
	 * Return the chart types the current user may use.
	 *
	 * @since  0.0.1
	 * @return array slug => definition array
	 */
	public static function get_available() {
		$is_pro      = apft_is_pro();
		$is_pro_plus = apft_is_pro_plus();
		return array_filter( self::get_all(), static function ( $def ) use ( $is_pro, $is_pro_plus ) {
			if ( empty( $def['pro'] ) ) {
				return true;
			}
			if ( 'pro_plus' === $def['pro'] ) {
				return $is_pro_plus;
			}
			return $is_pro;
		} );
	}

	/**
	 * Return the human-readable label for a slug.
	 * Falls back gracefully for legacy numeric codes and unknown slugs.
	 *
	 * @since  0.0.1
	 * @param  string|int $slug Chart type slug or legacy numeric code.
	 * @return string
	 */
	public static function get_label( $slug ) {
		// Legacy numeric code - map the known ones.
		if ( is_numeric( $slug ) ) {
			$legacy = array(
				11 => __( 'Descendant', 'ap-family-trees' ),
				12 => __( 'Ancestor / Pedigree', 'ap-family-trees' ),
				13 => __( 'Hourglass', 'ap-family-trees' ),
				21 => __( 'Descendant (Inline Spouse)', 'ap-family-trees' ),
				41 => __( 'Descendant (Horizontal)', 'ap-family-trees' ),
				42 => __( 'Ancestor (Horizontal)', 'ap-family-trees' ),
				61 => __( 'Descendant (Compact Text)', 'ap-family-trees' ),
			);
			return $legacy[ (int) $slug ] ?? sprintf(
				/* translators: %d is a chart style number */
				__( 'Chart style %d', 'ap-family-trees' ),
				(int) $slug
			);
		}

		$types = self::get_all();
		return isset( $types[ $slug ] ) ? $types[ $slug ]['label'] : ucwords( str_replace( '-', ' ', $slug ) );
	}

	/**
	 * Return the render code (integer) for a slug.
	 * The rendering engine still uses the numeric codes internally.
	 * Falls back to 11 (Descendant) for unknown slugs.
	 *
	 * @since  0.0.1
	 * @param  string|int $slug Chart type slug or legacy numeric code.
	 * @return int
	 */
	public static function get_render_code( $slug ) {
		// Already a numeric code - pass straight through.
		if ( is_numeric( $slug ) ) {
			return (int) $slug;
		}

		$types = self::get_all();
		return isset( $types[ $slug ] ) ? (int) $types[ $slug ]['render'] : 11;
	}

	/**
	 * Return the slug for a given render code.
	 * Used when migrating legacy saved charts.
	 *
	 * @since  0.0.1
	 * @param  int $render_code
	 * @return string
	 */
	public static function get_slug_for_render_code( $render_code ) {
		foreach ( self::get_all() as $slug => $def ) {
			if ( (int) $def['render'] === (int) $render_code ) {
				return $slug;
			}
		}
		return (string) $render_code; // Fall back to the number as a string.
	}
}
