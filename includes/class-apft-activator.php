<?php
/**
 * AP Family Trees - Activator
 *
 * Seeds reference data and creates the Trees-owned tables. Core tables are
 * owned by the ANCP Core Library (Schema); this activator delegates their
 * creation to the core and only creates tables that belong to Family Trees
 * itself (charts). Safe to call on both fresh installs and upgrades.
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes
 * @since      2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class APFT_Activator {

	public static function activate() {
		self::create_tables();
		\AncestorPress\Core\Event_Types_Table::seed();
		// Stamp the DB-version option with APFT_VERSION so this agrees with the
		// plugins_loaded upgrade check (single owner); previously the activator
		// wrote SCHEMA_VERSION and the loader wrote APFT_VERSION, forcing a
		// redundant full dbDelta pass on the first request after every activation.
		update_option( \AncestorPress\Core\Tables::SCHEMA_VERSION_OPTION, APFT_VERSION );
		update_option( 'apft_ft_version', APFT_VERSION );
		update_option( 'apft_ft_activation_time', time() );
	}

	/**
	 * Create/upgrade all tables the plugin needs.
	 *
	 * Core tables (people, families, events, ...) are created by the ANCP Core
	 * Library. Trees-owned tables (charts) are created here. Both use dbDelta
	 * and are safe to re-run on upgrades.
	 *
	 * @return void
	 */
	public static function create_tables() {
		// Ensure the core is booted, then let it own the core-table schema.
		// create_tables() is called from the plugins_loaded self-heal check as
		// well as activation, so we boot-guard rather than assume boot order.
		if ( class_exists( 'AncestorPress\Core\Loader' ) && ! \AncestorPress\Core\Loader::is_booted() ) {
			\AncestorPress\Core\Loader::boot();
		}
		// Run the apft_ -> ancp_ prefix migration first (guarded, idempotent,
		// abort-safe). It renames existing core tables and sets the active
		// prefix so the schema install below targets the correct names; on a
		// fresh install it makes the tables be born on the ancp_ prefix.
		if ( class_exists( 'AncestorPress\Core\Migrator' ) ) {
			\AncestorPress\Core\Migrator::maybe_migrate();
		}
		if ( class_exists( 'AncestorPress\Core\Schema' ) ) {
			\AncestorPress\Core\Schema::install();
		}

		// Trees-owned tables (not part of the shared core).
		self::create_trees_tables();
	}

	/**
	 * Create/upgrade tables owned by Family Trees itself (charts).
	 *
	 * charts stays a Trees table with the apft_ prefix (spec-00 Section 9); it
	 * is deliberately excluded from the core table map. The core-adopted tables
	 * (trees, people, families, children, events, event_types, places, notes,
	 * note_links, profile_images, field_defs, field_values) live in Schema
	 * now - do not re-add CREATE TABLE for them here.
	 *
	 * @return void
	 */
	public static function create_trees_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$cc = $wpdb->get_charset_collate();
		$p  = $wpdb->prefix . 'apft_';

		$sqls = array(
			"CREATE TABLE {$p}charts (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				gedcom varchar(191) NOT NULL DEFAULT '',
				chart_title varchar(255) DEFAULT NULL,
				settings text DEFAULT NULL,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY gedcom (gedcom)
			) $cc;",
		);

		foreach ( $sqls as $sql ) {
			dbDelta( $sql );
		}
	}
}
