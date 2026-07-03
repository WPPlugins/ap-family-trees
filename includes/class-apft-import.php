<?php
/**
 * AP Family Trees - GEDCOM Importer
 *
 * Parses a GEDCOM file using php-gedcom and writes all records into
 * the apft_ relational tables.
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes
 * @since      2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GEDCOM import handler.
 *
 * @since 2.0.0
 */
class APFT_Import {

	/**
	 * Run the GEDCOM import.
	 *
	 * @since  2.0.0
	 * @param  string $file_path   Absolute path to the uploaded .ged file.
	 * @param  string $tree_name   Human-readable name for this tree.
	 * @param  string $gedcom_slug Unique tree identifier slug (auto-generated if empty).
	 * @param  string $original_filename Original uploaded file name, for display/record.
	 * @return array { errors, people, families, gedcom }
	 */
	public static function run( $file_path, $tree_name, $gedcom_slug = '', $original_filename = '' ) {
		$result = array(
			'errors'   => array(),
			'people'   => 0,
			'families' => 0,
			'gedcom'   => '',
		);

		if ( ! file_exists( $file_path ) ) {
			$result['errors'][] = __( 'GEDCOM file not found.', 'ap-family-trees' );
			return $result;
		}

		// Generate a gedcom slug from the tree name if not supplied.
		if ( ! $gedcom_slug ) {
			$gedcom_slug = self::make_gedcom_slug( $tree_name );
		}

		// Check the slug is not already in use.
		if ( ANFT_Trees_Table::get_by_gedcom( $gedcom_slug ) ) {
			$result['errors'][] = sprintf(
				/* translators: %s: tree identifier */
				__( 'A tree with the identifier "%s" already exists. Delete it first or choose a different name.', 'ap-family-trees' ),
				esc_html( $gedcom_slug )
			);
			return $result;
		}

		// Register the php-gedcom autoloader.
		self::register_autoloader();

		// Parse the GEDCOM file.
		try {
			$parser    = new \PhpGedcom\Parser();
			$gedcom_obj = $parser->parse( $file_path );
		} catch ( \Exception $e ) {
			$result['errors'][] = __( 'Could not parse the GEDCOM file. Please check it is a valid .ged file.', 'ap-family-trees' );
			return $result;
		}

		if ( ! $gedcom_obj ) {
			$result['errors'][] = __( 'The GEDCOM file appears to be empty or invalid.', 'ap-family-trees' );
			return $result;
		}

		// Create the tree record.
		$tree_id = ANFT_Trees_Table::insert( array(
			'gedcom'         => $gedcom_slug,
			'treename'       => $tree_name,
			'importfilename' => $original_filename ? $original_filename : basename( $file_path ),
			'lastimportdate' => gmdate( 'Y-m-d' ),
		) );

		if ( ! $tree_id ) {
			$result['errors'][] = __( 'Could not create the tree record. Please try again.', 'ap-family-trees' );
			return $result;
		}

		$result['gedcom'] = $gedcom_slug;

		// Import individuals and families, catching any unexpected errors.
		try {
			$result['people']   = self::import_individuals( $gedcom_obj->getIndi(), $gedcom_slug );
			$result['families'] = self::import_families( $gedcom_obj->getFam(), $gedcom_slug );
		} catch ( \Throwable $e ) {
			// PHP 7+ Throwable catches both Exception and Error (including TypeError, Error).
			$result['errors'][] = sprintf(
				/* translators: %s: error message */
				__( 'Import encountered an error: %s', 'ap-family-trees' ),
				esc_html( $e->getMessage() )
			);
			// Roll back the partially-imported tree so no half-tree is left behind
			// and a retry is not blocked by the "identifier already exists" check.
			ANFT_Trees_Table::delete_by_gedcom( $gedcom_slug );
			$result['gedcom']   = '';
			$result['people']   = 0;
			$result['families'] = 0;
		}

		return $result;
	}

	/**
	 * Import GEDCOM individuals into apft_people + apft_events + apft_notes.
	 *
	 * @since  2.0.0
	 * @param  array  $individuals Array of PhpGedcom Record\Indi objects.
	 * @param  string $gedcom      Tree identifier.
	 * @return int                 Number of people imported.
	 */
	private static function import_individuals( $individuals, $gedcom ) {
		if ( empty( $individuals ) ) {
			return 0;
		}

		$count    = 0;
		$note_seq = 1;

		// Living-person cutoff from Settings (clamped default 100 years): a person
		// with no recorded death and born within this many years is treated as
		// living and suppressed in public view.
		$living_cutoff = (int) get_option( 'apft_ft_living_year_cutoff', 100 );

		foreach ( $individuals as $indi ) {

			$personID = (string) $indi->getId();
			if ( ! $personID ) {
				continue;
			}

			// Build name fields from the first NAME record.
			$firstname = '';
			$lastname  = '';
			$lnprefix  = '';
			$nickname  = '';
			$title     = '';
			$suffix    = '';
			$prefix    = '';

			$names = $indi->getName();
			if ( ! empty( $names ) ) {
				$name_obj = $names[0];
				$givn     = (string) $name_obj->getGivn();
				$surn     = (string) $name_obj->getSurn();
				$spfx     = (string) $name_obj->getSpfx();
				$nickname = (string) $name_obj->getNick();
				$title    = (string) $name_obj->getNpfx();
				$suffix   = (string) $name_obj->getNsfx();

				// Fall back to parsing the full name string if structured parts are empty.
				$firstname = $givn ?: wp_strip_all_tags( trim( str_replace( array( '/', '\\' ), array( ' ', '' ), (string) $name_obj->getName() ) ) );
				$lastname  = $surn;
				$lnprefix  = $spfx;
			}

			// Sex.
			$sex = strtoupper( (string) $indi->getSex() );
			if ( ! in_array( $sex, array( 'M', 'F' ), true ) ) {
				$sex = 'U';
			}

			// First parent family reference.
			$famc_first = '';
			$famc_list  = $indi->getFamc();
			if ( ! empty( $famc_list ) ) {
				// getFamc() returns an array of Indi\Famc objects.
				// getFamc() on each object returns the family ID string.
				$first_famc = $famc_list[0];
				if ( is_object( $first_famc ) ) {
					$famc_first = (string) $first_famc->getFamc();
				} elseif ( is_string( $first_famc ) ) {
					$famc_first = $first_famc;
				}
			}

			// Extract key dates from events.
			$birthdate   = '';
			$birthdatetr  = null;
			$birthplace  = '';
			$deathdate   = '';
			$deathdatetr  = null;
			$deathplace  = '';
			$burialdate  = '';
			$burialdatetr = null;
			$burialplace = '';

			$even_list = $indi->getEven();
			if ( ! empty( $even_list ) ) {
				foreach ( $even_list as $eve ) {
					// Detect event type: use getType() first, fall back to class name.
					$type = strtoupper( trim( (string) $eve->getType() ) );
					if ( ! $type ) {
						$cls  = get_class( $eve );
						$type = strtoupper( substr( $cls, strrpos( $cls, '\\' ) + 1 ) );
					}
					$date = trim( (string) $eve->getDate() );
					$plac = $eve->getPlac() ? trim( (string) $eve->getPlac()->getPlac() ) : '';

					switch ( $type ) {
						case 'BIRT':
							if ( ! $birthdate ) {
								$birthdate   = $date;
								$birthdatetr = ANFT_DB::normalise_date( $date );
								$birthplace  = $plac;
							}
							break;
						case 'DEAT':
							if ( ! $deathdate ) {
								$deathdate   = $date;
								$deathdatetr = ANFT_DB::normalise_date( $date );
								$deathplace  = $plac;
							}
							break;
						case 'BURI':
						case 'CREM':
							if ( ! $burialdate ) {
								$burialdate   = $date;
								$burialdatetr = ANFT_DB::normalise_date( $date );
								$burialplace  = $plac;
							}
							break;
					}
				}
			}

			// Determine if likely living.
			$living = 0;
			if ( ! $deathdate ) {
				if ( $birthdatetr ) {
					$birth_year = (int) substr( $birthdatetr, 0, 4 );
					if ( $birth_year > ( (int) gmdate( 'Y' ) - $living_cutoff ) ) {
						$living = 1;
					}
				} else {
					$living = 1; // No dates - conservatively treat as potentially living.
				}
			}

			// Insert the person.
			$person_id = ANFT_People_Table::insert( array(
				'gedcom'       => $gedcom,
				'personID'     => $personID,
				'firstname'    => sanitize_text_field( $firstname ),
				'lastname'     => sanitize_text_field( $lastname ),
				'lnprefix'     => sanitize_text_field( $lnprefix ),
				'nickname'     => sanitize_text_field( $nickname ),
				'title'        => sanitize_text_field( $title ),
				'suffix'       => sanitize_text_field( $suffix ),
				'prefix'       => sanitize_text_field( $prefix ),
				'sex'          => $sex,
				'famc'         => sanitize_text_field( $famc_first ),
				'birthdate'    => sanitize_text_field( $birthdate ),
				'birthdatetr'  => $birthdatetr,
				'birthplace'   => sanitize_text_field( $birthplace ),
				'deathdate'    => sanitize_text_field( $deathdate ),
				'deathdatetr'  => $deathdatetr,
				'deathplace'   => sanitize_text_field( $deathplace ),
				'burialdate'   => sanitize_text_field( $burialdate ),
				'burialdatetr' => $burialdatetr,
				'burialplace'  => sanitize_text_field( $burialplace ),
				'metaphone'    => $lastname ? metaphone( $lastname ) : '',
				'living'       => $living,
			) );

			if ( ! $person_id ) {
				continue;
			}

			// Import all events for this person into apft_events.
			if ( ! empty( $even_list ) ) {
				foreach ( $even_list as $eve ) {
					$type = strtoupper( trim( (string) $eve->getType() ) );
					if ( ! $type ) {
						$cls  = get_class( $eve );
						$type = strtoupper( substr( $cls, strrpos( $cls, '\\' ) + 1 ) );
					}
					$date = trim( (string) $eve->getDate() );
					$plac = $eve->getPlac() ? trim( (string) $eve->getPlac()->getPlac() ) : '';

					// Skip if no usable data.
					if ( ! $date && ! $plac && ! $type ) {
						continue;
					}

					ANFT_Events_Table::insert( array(
						'gedcom'      => $gedcom,
						'persfamID'   => $personID,
						'eventtypeID' => $type ?: 'EVEN',
						'eventdate'   => sanitize_text_field( $date ),
						'eventdatetr' => ANFT_DB::normalise_date( $date ),
						'eventplace'  => sanitize_text_field( $plac ),
					) );

					if ( $plac ) {
						ANFT_Places_Table::get_or_insert( $gedcom, $plac );
					}
				}
			}

			// Import notes - handle both object and string note formats.
			try {
				$notes = $indi->getNote();
				if ( ! empty( $notes ) ) {
					foreach ( $notes as $note_item ) {
						$note_text = '';
						if ( is_object( $note_item ) && method_exists( $note_item, 'getNote' ) ) {
							$note_text = trim( (string) $note_item->getNote() );
						} elseif ( is_string( $note_item ) ) {
							$note_text = trim( $note_item );
						}
						if ( ! $note_text ) {
							continue;
						}
						$note_ref = 'N' . $note_seq++;
						ANFT_Notes_Table::insert( array(
							'gedcom' => $gedcom,
							'noteID' => $note_ref,
							'note'   => sanitize_textarea_field( $note_text ),
						) );
						ANFT_Note_Links_Table::insert( array(
							'gedcom'    => $gedcom,
							'persfamID' => $personID,
							'noteID'    => $note_ref,
						) );
					}
				}
			} catch ( \Exception $e ) {
				// Notes are non-critical - skip if unsupported by this GEDCOM version.
			}

			$count++;
		}

		return $count;
	}

	/**
	 * Import GEDCOM family records into apft_families + apft_children.
	 *
	 * @since  2.0.0
	 * @param  array  $families Array of PhpGedcom Record\Fam objects.
	 * @param  string $gedcom   Tree identifier.
	 * @return int              Number of families imported.
	 */
	private static function import_families( $families, $gedcom ) {
		if ( empty( $families ) ) {
			return 0;
		}

		$count = 0;

		foreach ( $families as $fam ) {
			$familyID = (string) $fam->getId();
			if ( ! $familyID ) {
				continue;
			}

			$husband = trim( (string) $fam->getHusb() );
			$wife    = trim( (string) $fam->getWife() );

			// Extract marriage and divorce from family events.
			// php-gedcom stores MARR, DIV etc. as typed class instances in getEven().
			// Detect type from the class name, not from getType() (which holds GEDCOM TYPE sub-tag).
			$marrdate   = '';
			$marrdatetr = null;
			$marrplace  = '';
			$marrtype   = '';
			$divdate    = '';
			$divdatetr  = null;
			$divplace   = '';

			$even_list = $fam->getEven();
			if ( ! empty( $even_list ) ) {
				foreach ( $even_list as $eve ) {
					// Use getType() - php-gedcom stores MARR/DIV/etc. in the _type
					// property via setType(), not in the class name. get_class() always
					// returns Fam\Even regardless of the actual event tag.
					$type = strtoupper( trim( (string) $eve->getType() ) );
					$date = trim( (string) $eve->getDate() );
					$plac = $eve->getPlac() ? trim( (string) $eve->getPlac()->getPlac() ) : '';

					if ( 'MARR' === $type && ! $marrdate ) {
						$marrdate   = $date;
						$marrdatetr = ANFT_DB::normalise_date( $date );
						$marrplace  = $plac;
						$marrtype   = 'MARR';
					} elseif ( in_array( $type, array( 'DIV', 'DIVF' ), true ) && ! $divdate ) {
						$divdate   = $date;
						$divdatetr = ANFT_DB::normalise_date( $date );
						$divplace  = $plac;
					}

					// Store place.
					if ( $plac ) {
						ANFT_Places_Table::get_or_insert( $gedcom, $plac );
					}
				}
			}

			// Determine if family is likely living.
			$living = 0;
			if ( $husband ) {
				$husb_row = ANFT_People_Table::get_by_ref( $gedcom, $husband );
				if ( $husb_row && $husb_row->living ) {
					$living = 1;
				}
			}
			if ( ! $living && $wife ) {
				$wife_row = ANFT_People_Table::get_by_ref( $gedcom, $wife );
				if ( $wife_row && $wife_row->living ) {
					$living = 1;
				}
			}

			// Insert the family record.
			$family_db_id = ANFT_Families_Table::insert( array(
				'gedcom'     => $gedcom,
				'familyID'   => $familyID,
				'husband'    => sanitize_text_field( $husband ),
				'wife'       => sanitize_text_field( $wife ),
				'marrdate'   => sanitize_text_field( $marrdate ),
				'marrdatetr' => $marrdatetr,
				'marrplace'  => sanitize_text_field( $marrplace ),
				'marrtype'   => sanitize_text_field( $marrtype ),
				'divdate'    => sanitize_text_field( $divdate ),
				'divdatetr'  => $divdatetr,
				'divplace'   => sanitize_text_field( $divplace ),
				'living'     => $living,
			) );

			if ( ! $family_db_id ) {
				continue;
			}

			// Import children.
			// getChil() returns an array of plain person ID strings, not objects.
			$order     = 0;
			$chil_list = $fam->getChil();
			if ( ! empty( $chil_list ) ) {
				foreach ( $chil_list as $child_ref ) {
					// $child_ref is a plain string (the GEDCOM person ID e.g. "I0001").
					$child_person_id = trim( (string) $child_ref );
					if ( ! $child_person_id ) {
						continue;
					}

					// Check if this child has their own families (haskids).
					$child_fams = ANFT_Families_Table::get_for_spouse( $gedcom, $child_person_id );
					$haskids    = ! empty( $child_fams ) ? 1 : 0;

					ANFT_Children_Table::insert( array(
						'gedcom'   => $gedcom,
						'familyID' => $familyID,
						'personID' => sanitize_text_field( $child_person_id ),
						'ordernum' => $order,
						'haskids'  => $haskids,
					) );

					$order++;
				}
			}

			// Store any other family events not already captured.
			if ( ! empty( $even_list ) ) {
				foreach ( $even_list as $eve ) {
					$cls  = get_class( $eve );
					$type = strtoupper( trim( (string) $eve->getType() ) );
					if ( in_array( $type, array( 'MARR', 'DIV', 'DIVF' ), true ) ) {
						continue; // Already stored on the family record.
					}
					$date = trim( (string) $eve->getDate() );
					$plac = $eve->getPlac() ? trim( (string) $eve->getPlac()->getPlac() ) : '';
					if ( ! $date && ! $plac ) {
						continue;
					}
					ANFT_Events_Table::insert( array(
						'gedcom'      => $gedcom,
						'persfamID'   => $familyID,
						'eventtypeID' => $type ?: 'EVEN',
						'eventdate'   => sanitize_text_field( $date ),
						'eventdatetr' => ANFT_DB::normalise_date( $date ),
						'eventplace'  => sanitize_text_field( $plac ),
					) );
				}
			}

			$count++;
		}

		return $count;
	}

	/**
	 * Generate a URL-safe gedcom slug from a tree name.
	 *
	 * @since  2.0.0
	 * @param  string $name Tree name.
	 * @return string       Unique gedcom slug.
	 */
	public static function make_gedcom_slug( $name ) {
		$slug = sanitize_title( $name );
		if ( ! $slug ) {
			$slug = 'tree-' . time();
		}
		$base    = $slug;
		$counter = 1;
		while ( ANFT_Trees_Table::get_by_gedcom( $slug ) ) {
			$slug = $base . '-' . $counter;
			$counter++;
		}
		return $slug;
	}

	/**
	 * Register the php-gedcom PSR-0 autoloader.
	 *
	 * @since  2.0.0
	 * @return void
	 */
	public static function register_autoloader() {
		$path = APFT_PATH . 'php-gedcom/library/';
		spl_autoload_register(
			static function ( $class ) use ( $path ) {
				if ( 0 !== strpos( ltrim( $class, '\\' ), 'PhpGedcom' ) ) {
					return;
				}
				$class_path = str_replace( '\\', DIRECTORY_SEPARATOR, ltrim( $class, '\\' ) ) . '.php';
				if ( file_exists( $path . $class_path ) ) {
					require_once $path . $class_path;
				}
			}
		);
	}
}
