<?php
/**
 * ANCP Core - version-negotiation loader.
 *
 * A deliberately tiny, stable registry shared by every plugin that bundles the
 * ANCP Core Library. Each bundle registers its version and root path; the
 * loader boots the HIGHEST registered version once. Keeping this class minimal
 * and backward-compatible matters: because it is guarded by class_exists, the
 * first-loaded bundle's copy of THIS file is the one that runs, even if a newer
 * bundle is present. It must therefore stay forward-compatible forever. The
 * versioned, changeable code lives in the payload classes it loads (table map,
 * schema, services), not here.
 *
 * Pattern mirrors Action Scheduler's ActionScheduler_Versions.
 *
 * @package AncestorPress\Core
 * @since   0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'ANCP_Core_Loader' ) ) {

	/**
	 * Registry + newest-wins boot for the ANCP Core Library.
	 *
	 * @since 0.1.0
	 */
	class ANCP_Core_Loader {

		/**
		 * Registered bundles: version string => absolute core root path.
		 *
		 * @var array<string,string>
		 */
		private static $bundles = array();

		/**
		 * Whether the core has been booted this request.
		 *
		 * @var bool
		 */
		private static $booted = false;

		/**
		 * The version that won negotiation and was booted.
		 *
		 * @var string|null
		 */
		private static $active_version = null;

		/**
		 * Register a bundled core version.
		 *
		 * @since 0.1.0
		 * @param string $version Semver-ish version of this bundle's core.
		 * @param string $dir     Absolute path to the bundle's core root (the
		 *                        directory containing includes/).
		 * @return void
		 */
		public static function register( $version, $dir ) {
			// If two bundles ship the same version, first registration wins; the
			// payload is identical so the path choice is immaterial.
			if ( ! isset( self::$bundles[ $version ] ) ) {
				self::$bundles[ $version ] = $dir;
			}
		}

		/**
		 * Boot the highest registered core version. Idempotent.
		 *
		 * @since 0.1.0
		 * @return void
		 */
		public static function boot() {
			if ( self::$booted || empty( self::$bundles ) ) {
				return;
			}

			// Highest version wins.
			$versions = array_keys( self::$bundles );
			usort( $versions, 'version_compare' );
			$winner = end( $versions );
			$dir    = self::$bundles[ $winner ];

			require_once $dir . '/includes/class-ancp-table-map.php';
			require_once $dir . '/includes/class-ancp-migrator.php';
			require_once $dir . '/includes/class-ancp-schema.php';
			require_once $dir . '/includes/class-ancp-core.php';

			// Core data-access layer. These ANFT_* classes operate only on core
			// tables and are the core's CRUD API (the ANFT_ class-prefix is a
			// quarantined historical name, kept as-is this release). ANFT_DB
			// first (the base other classes call), then the per-table classes.
			$db = $dir . '/includes/db/';
			require_once $db . 'class-anft-db.php';
			foreach ( array(
				'trees',
				'people',
				'people-table-search',
				'names',
				'families',
				'children',
				'events',
				'event-types',
				'places',
				'notes',
				'note-links',
				'profile-images',
				'media',
				'occurrences',
				'field-defs',
				'field-values',
				'repositories',
				'sources',
				'citations',
				'branches',
			) as $slug ) {
				$file = 'people-table-search' === $slug
					? $db . 'class-anft-people-table-search.php'
					: $db . 'class-anft-' . $slug . '-table.php';
				require_once $file;
			}

			// GEDCOM import + basic export are both FREE core services (decision
			// 2026-07-14: basic GEDCOM export - the user's own factual data at full
			// fidelity - is a free core capability in every plugin; enriched export
			// (media/GEDZIP, PDF dossiers, bulk, AI-derived data) is the per-plugin
			// Pro layer built on top). Both load unconditionally, the same way, in
			// every build. php-gedcom is bundled in ancp-core/lib/; the importer
			// registers its autoloader, which the exporter also uses.
			require_once $dir . '/gedcom/class-ancp-gedcom-importer.php';
			require_once $dir . '/gedcom/class-ancp-gedcom-exporter.php';

			ANCP_Core::init( $winner );

			self::$active_version = $winner;
			self::$booted         = true;
		}

		/**
		 * Whether the core has booted this request.
		 *
		 * @since 0.1.0
		 * @return bool
		 */
		public static function is_booted() {
			return self::$booted;
		}

		/**
		 * The booted (winning) core version, or null before boot.
		 *
		 * @since 0.1.0
		 * @return string|null
		 */
		public static function active_version() {
			return self::$active_version;
		}
	}
}
