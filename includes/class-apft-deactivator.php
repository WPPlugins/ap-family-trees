<?php
/**
 * Fired during plugin deactivation.
 *
 * @link       https://ancestorpress.com/
 * @since      1.0.0
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fired during plugin deactivation.
 *
 * @since      1.0.0
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes
 */
class APFT_Deactivator {

	/**
	 * Run on plugin deactivation.
	 *
	 * @since 1.0.0
	 */
	public static function deactivate() {
		// Flush rewrite rules to remove CPT slugs.
		flush_rewrite_rules();
	}
}
