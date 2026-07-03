<?php
/**
 * AP Family Trees - Activator
 *
 * Creates all apft_ database tables using dbDelta() and seeds reference data.
 * Safe to call on both fresh installs and upgrades.
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes
 * @since      2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class APFT_Activator {

	public static function activate() {
		self::create_tables();
		ANFT_Event_Types_Table::seed();
		// Stamp the DB-version option with APFT_VERSION so this agrees with the
		// plugins_loaded upgrade check (single owner); previously the activator
		// wrote SCHEMA_VERSION and the loader wrote APFT_VERSION, forcing a
		// redundant full dbDelta pass on the first request after every activation.
		update_option( ANFT_DB::SCHEMA_VERSION_OPTION, APFT_VERSION );
		update_option( 'apft_ft_version', APFT_VERSION );
		update_option( 'apft_ft_activation_time', time() );
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$cc = $wpdb->get_charset_collate();
		$p  = $wpdb->prefix . 'apft_';

		$sqls = array(
			"CREATE TABLE {$p}trees (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				gedcom varchar(191) NOT NULL DEFAULT '',
				treename varchar(255) DEFAULT NULL,
				description text DEFAULT NULL,
				owner varchar(191) DEFAULT NULL,
				email varchar(191) DEFAULT NULL,
				address varchar(255) DEFAULT NULL,
				city varchar(100) DEFAULT NULL,
				state varchar(100) DEFAULT NULL,
				country varchar(100) DEFAULT NULL,
				zip varchar(20) DEFAULT NULL,
				phone varchar(50) DEFAULT NULL,
				secret tinyint(1) DEFAULT 0,
				disallowgedcreate tinyint(1) DEFAULT 0,
				disallowpdf tinyint(1) DEFAULT 0,
				lastimportdate varchar(50) DEFAULT NULL,
				importfilename varchar(255) DEFAULT NULL,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				UNIQUE KEY gedcom (gedcom)
			) $cc;",

			"CREATE TABLE {$p}people (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				gedcom varchar(191) NOT NULL DEFAULT '',
				personID varchar(50) NOT NULL DEFAULT '',
				lnprefix varchar(50) DEFAULT NULL,
				lastname varchar(191) DEFAULT NULL,
				firstname varchar(191) DEFAULT NULL,
				nickname varchar(100) DEFAULT NULL,
				title varchar(100) DEFAULT NULL,
				prefix varchar(50) DEFAULT NULL,
				suffix varchar(50) DEFAULT NULL,
				nameorder tinyint(1) DEFAULT 1,
				sex varchar(1) DEFAULT NULL,
				birthdate varchar(100) DEFAULT NULL,
				birthdatetr date DEFAULT NULL,
				birthplace varchar(255) DEFAULT NULL,
				altbirthdate varchar(100) DEFAULT NULL,
				altbirthdatetr date DEFAULT NULL,
				altbirthplace varchar(255) DEFAULT NULL,
				deathdate varchar(100) DEFAULT NULL,
				deathdatetr date DEFAULT NULL,
				deathplace varchar(255) DEFAULT NULL,
				burialdate varchar(100) DEFAULT NULL,
				burialdatetr date DEFAULT NULL,
				burialplace varchar(255) DEFAULT NULL,
				burialtype tinyint(1) DEFAULT NULL,
				baptdate varchar(100) DEFAULT NULL,
				baptdatetr date DEFAULT NULL,
				baptplace varchar(255) DEFAULT NULL,
				confdate varchar(100) DEFAULT NULL,
				confdatetr date DEFAULT NULL,
				confplace varchar(255) DEFAULT NULL,
				initdate varchar(100) DEFAULT NULL,
				initdatetr date DEFAULT NULL,
				initplace varchar(255) DEFAULT NULL,
				endldate varchar(100) DEFAULT NULL,
				endldatetr date DEFAULT NULL,
				endlplace varchar(255) DEFAULT NULL,
				famc varchar(50) DEFAULT NULL,
				metaphone varchar(191) DEFAULT NULL,
				living tinyint(1) NOT NULL DEFAULT 0,
				private tinyint(1) NOT NULL DEFAULT 0,
				branch varchar(191) DEFAULT NULL,
				changedate datetime DEFAULT NULL,
				changedby varchar(100) DEFAULT NULL,
				edituser bigint(20) UNSIGNED DEFAULT NULL,
				edittime int(11) UNSIGNED DEFAULT NULL,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY gedcom_personID (gedcom,personID(50)),
				KEY gedcom_lastname (gedcom,lastname(50)),
				KEY gedcom_living (gedcom,living),
				KEY metaphone (metaphone(50))
			) $cc;",

			"CREATE TABLE {$p}families (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				gedcom varchar(191) NOT NULL DEFAULT '',
				familyID varchar(50) NOT NULL DEFAULT '',
				husband varchar(50) DEFAULT NULL,
				wife varchar(50) DEFAULT NULL,
				marrdate varchar(100) DEFAULT NULL,
				marrdatetr date DEFAULT NULL,
				marrplace text DEFAULT NULL,
				marrtype varchar(50) DEFAULT NULL,
				divdate varchar(100) DEFAULT NULL,
				divdatetr date DEFAULT NULL,
				divplace text DEFAULT NULL,
				status varchar(50) DEFAULT NULL,
				sealdate varchar(100) DEFAULT NULL,
				sealdatetr date DEFAULT NULL,
				sealplace text DEFAULT NULL,
				husborder tinyint(1) DEFAULT NULL,
				wifeorder tinyint(1) DEFAULT NULL,
				living tinyint(1) NOT NULL DEFAULT 0,
				private tinyint(1) NOT NULL DEFAULT 0,
				branch varchar(191) DEFAULT NULL,
				changedate datetime DEFAULT NULL,
				changedby varchar(100) DEFAULT NULL,
				edituser bigint(20) UNSIGNED DEFAULT NULL,
				edittime int(11) UNSIGNED DEFAULT NULL,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY gedcom_familyID (gedcom,familyID(50)),
				KEY gedcom_husband (gedcom,husband(50)),
				KEY gedcom_wife (gedcom,wife(50))
			) $cc;",

			"CREATE TABLE {$p}children (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				gedcom varchar(191) NOT NULL DEFAULT '',
				familyID varchar(50) NOT NULL DEFAULT '',
				personID varchar(50) NOT NULL DEFAULT '',
				frel varchar(25) DEFAULT NULL,
				mrel varchar(25) DEFAULT NULL,
				sealdate varchar(100) DEFAULT NULL,
				sealdatetr date DEFAULT NULL,
				sealplace text DEFAULT NULL,
				haskids tinyint(1) DEFAULT 0,
				ordernum smallint(5) DEFAULT NULL,
				parentorder tinyint(1) DEFAULT NULL,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY gedcom_familyID (gedcom,familyID(50)),
				KEY gedcom_personID (gedcom,personID(50))
			) $cc;",

			"CREATE TABLE {$p}events (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				gedcom varchar(191) NOT NULL DEFAULT '',
				eventID varchar(50) DEFAULT NULL,
				persfamID varchar(50) NOT NULL DEFAULT '',
				eventtypeID varchar(50) NOT NULL DEFAULT '',
				eventdate varchar(100) DEFAULT NULL,
				eventdatetr text DEFAULT NULL,
				eventplace text DEFAULT NULL,
				age varchar(20) DEFAULT NULL,
				agency varchar(191) DEFAULT NULL,
				cause varchar(191) DEFAULT NULL,
				addressID varchar(50) DEFAULT NULL,
				parenttag varchar(50) DEFAULT NULL,
				info text DEFAULT NULL,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY gedcom_persfamID (gedcom,persfamID(50)),
				KEY gedcom_eventtypeID (gedcom,eventtypeID(50))
			) $cc;",

			"CREATE TABLE {$p}event_types (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				tag varchar(50) NOT NULL DEFAULT '',
				display text DEFAULT NULL,
				description varchar(255) DEFAULT NULL,
				type char(1) NOT NULL DEFAULT 'I',
				keep tinyint(1) DEFAULT NULL,
				collapse tinyint(1) DEFAULT NULL,
				ordernum smallint(5) DEFAULT NULL,
				ldsevent tinyint(1) DEFAULT NULL,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY tag (tag(50)),
				KEY type (type)
			) $cc;",

			"CREATE TABLE {$p}places (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				gedcom varchar(191) NOT NULL DEFAULT '',
				place varchar(255) NOT NULL DEFAULT '',
				longitude decimal(10,7) DEFAULT NULL,
				latitude decimal(10,7) DEFAULT NULL,
				zoom tinyint(3) DEFAULT NULL,
				placelevel tinyint(3) DEFAULT NULL,
				temple tinyint(1) DEFAULT 0,
				geoignore tinyint(1) DEFAULT 0,
				notes text DEFAULT NULL,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY gedcom_place (gedcom,place(100))
			) $cc;",

			"CREATE TABLE {$p}notes (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				gedcom varchar(191) NOT NULL DEFAULT '',
				noteID varchar(50) NOT NULL DEFAULT '',
				note text DEFAULT NULL,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY gedcom_noteID (gedcom,noteID(50))
			) $cc;",

			"CREATE TABLE {$p}note_links (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				gedcom varchar(191) NOT NULL DEFAULT '',
				persfamID varchar(50) NOT NULL DEFAULT '',
				noteID varchar(50) NOT NULL DEFAULT '',
				eventID varchar(50) DEFAULT NULL,
				ordernum float DEFAULT NULL,
				secret tinyint(1) DEFAULT 0,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY gedcom_persfamID (gedcom,persfamID(50)),
				KEY gedcom_noteID (gedcom,noteID(50))
			) $cc;",

			"CREATE TABLE {$p}profile_images (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				gedcom varchar(191) NOT NULL DEFAULT '',
				personID varchar(50) NOT NULL DEFAULT '',
				url varchar(255) DEFAULT NULL,
				file varchar(255) DEFAULT NULL,
				caption varchar(500) DEFAULT NULL,
				sort_order smallint(5) UNSIGNED NOT NULL DEFAULT 0,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				KEY gedcom_personID (gedcom,personID(50))
			) $cc;",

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

			"CREATE TABLE {$p}field_defs (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				gedcom varchar(191) NOT NULL DEFAULT '',
				field_key varchar(100) NOT NULL DEFAULT '',
				field_label varchar(255) NOT NULL DEFAULT '',
				field_type varchar(50) NOT NULL DEFAULT 'text',
				field_options text DEFAULT NULL,
				ordernum smallint(5) UNSIGNED NOT NULL DEFAULT 0,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				UNIQUE KEY gedcom_field_key (gedcom,field_key(100)),
				KEY gedcom_ordernum (gedcom,ordernum)
			) $cc;",

			"CREATE TABLE {$p}field_values (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				gedcom varchar(191) NOT NULL DEFAULT '',
				personID varchar(50) NOT NULL DEFAULT '',
				field_key varchar(100) NOT NULL DEFAULT '',
				field_value text DEFAULT NULL,
				created_by_user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
				PRIMARY KEY (id),
				UNIQUE KEY gedcom_person_field (gedcom,personID(50),field_key(100)),
				KEY gedcom_personID (gedcom,personID(50))
			) $cc;",
		);

		foreach ( $sqls as $sql ) {
			dbDelta( $sql );
		}
	}
}
