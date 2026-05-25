<?php
/**
 * AP Family Trees - GEDCOM Exporter
 *
 * Generates a GEDCOM 5.5.1 file from the apft_ relational tables and
 * writes it to the WordPress uploads directory. The file URL is returned
 * for the admin to download.
 *
 * Pro feature: requires an active Pro licence.
 *
 * GEDCOM spec reference: https://gedcom.io/specifications/FamilySearchGEDCOMv7.html
 * (We target 5.5.1 for maximum software compatibility.)
 *
 * @package    APFT_Family_Trees
 * @subpackage APFT_Family_Trees/includes
 * @since      0.0.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GEDCOM 5.5.1 exporter.
 *
 * Usage: APFT_Exporter::export( $gedcom_slug )
 * Returns GEDCOM content as a string on success, WP_Error on failure.
 * The caller is responsible for streaming the string to the browser.
 *
 * @since 0.0.1
 */
class APFT_Exporter {

	/**
	 * Maximum GEDCOM line length in characters (spec: 255; we stay under for safety).
	 *
	 * @since 0.0.1
	 * @var int
	 */
	const MAX_LINE_LENGTH = 248;

	/**
	 * GEDCOM event tags that are stored as direct columns on apft_people
	 * and must not also be written from the events table.
	 *
	 * @since 0.0.1
	 * @var array
	 */
	const PERSON_DIRECT_TAGS = array( 'BIRT', 'DEAT', 'BURI', 'CREM', 'BAPM', 'CONF' );

	/**
	 * GEDCOM event tags stored as direct columns on apft_families.
	 *
	 * @since 0.0.1
	 * @var array
	 */
	const FAMILY_DIRECT_TAGS = array( 'MARR', 'DIV' );

	// ── Instance state ────────────────────────────────────────────────────────

	/** @var string Tree identifier (gedcom slug). */
	private $gedcom_slug;

	// ── Public API ────────────────────────────────────────────────────────────

	/**
	 * Export a tree as GEDCOM 5.5.1 content.
	 *
	 * Generates the GEDCOM entirely in memory using a php://temp stream and
	 * returns the complete file content as a string. No files are written to
	 * the public filesystem.
	 *
	 * @since  0.0.1
	 * @param  string $gedcom_slug Tree identifier.
	 * @return string|WP_Error    GEDCOM content string on success, WP_Error on failure.
	 */
	public static function export( $gedcom_slug ) {
		$instance = new self( sanitize_text_field( $gedcom_slug ) );
		return $instance->run();
	}

	// ── Constructor ───────────────────────────────────────────────────────────

	/**
	 * Constructor.
	 *
	 * @since 0.0.1
	 * @param string $gedcom_slug Sanitized tree identifier.
	 */
	private function __construct( $gedcom_slug ) {
		$this->gedcom_slug = $gedcom_slug;
	}

	// ── Main export logic ─────────────────────────────────────────────────────

	/**
	 * Run the full export, building the GEDCOM content in memory.
	 *
	 * Uses a php://temp stream (memory up to 2 MB, then a PHP-managed temp file)
	 * so that very large trees do not exhaust available RAM while still avoiding
	 * any writes to the public web-accessible filesystem.
	 *
	 * @since  0.0.1
	 * @return string|WP_Error GEDCOM file content on success, WP_Error on failure.
	 */
	private function run() {
		// Validate tree.
		$tree = ANFT_Trees_Table::get_by_gedcom( $this->gedcom_slug );
		if ( ! $tree ) {
			return new WP_Error(
				'apft_export_not_found',
				__( 'Tree not found.', 'ap-family-trees' )
			);
		}

		// Load all data into memory-efficient lookups.
		$people   = ANFT_People_Table::get_by_tree( $this->gedcom_slug, array( 'include_living' => true ) );
		$families = ANFT_Families_Table::get_by_tree( $this->gedcom_slug );

		// Index events by persfamID for O(1) lookup during write.
		$events = array();
		foreach ( ANFT_Events_Table::get_by_tree( $this->gedcom_slug ) as $ev ) {
			$events[ $ev->persfamID ][] = $ev;
		}

		// Index children by familyID (ordered by ordernum from DB).
		$children = array();
		// Index children by personID for FAMC links.
		$famc = array();
		foreach ( ANFT_Children_Table::get_by_tree( $this->gedcom_slug ) as $ch ) {
			$children[ $ch->familyID ][] = $ch->personID;
			$famc[ $ch->personID ][]     = $ch->familyID;
		}

		// Build FAMS map: personID -> array of familyIDs where person is husband or wife.
		$fams = array();
		foreach ( $families as $fam ) {
			if ( ! empty( $fam->husband ) ) {
				$fams[ $fam->husband ][] = $fam->familyID;
			}
			if ( ! empty( $fam->wife ) ) {
				$fams[ $fam->wife ][] = $fam->familyID;
			}
		}

		// Index notes by persfamID.
		$notes = array();
		foreach ( ANFT_Note_Links_Table::get_by_tree( $this->gedcom_slug ) as $nl ) {
			if ( ! empty( $nl->note ) ) {
				$notes[ $nl->persfamID ][] = $nl->note;
			}
		}

		// Custom field values indexed by personID.
		$custom_values = ANFT_Field_Values_Table::get_all_for_tree( $this->gedcom_slug );

		// Open an in-memory stream. php://temp spills to a PHP-managed temp file
		// above 2 MB so that large trees do not exhaust PHP memory.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://temp is an in-memory stream, not a filesystem file.
		$fh = fopen( 'php://temp', 'w+' );
		if ( ! $fh ) {
			return new WP_Error(
				'apft_export_stream_failed',
				__( 'Could not open in-memory stream for export.', 'ap-family-trees' )
			);
		}

		// Derive a display filename for the GEDCOM HEAD > FILE tag.
		$display_filename = 'family-tree-' . sanitize_file_name( $this->gedcom_slug )
		                    . '-' . gmdate( 'Y-m-d' ) . '.ged';

		// Write GEDCOM header.
		$this->write_header( $fh, $tree, $display_filename );

		// Write INDI records.
		foreach ( $people as $person ) {
			$this->write_individual( $fh, $person, $fams, $famc, $events, $notes, $custom_values );
		}

		// Write FAM records.
		foreach ( $families as $fam ) {
			$this->write_family( $fh, $fam, $children[ $fam->familyID ] ?? array(), $events, $notes );
		}

		// Trailer.
		$this->write_line( $fh, '0 TRLR' );

		// Read back the full stream content.
		rewind( $fh );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- reading from php://temp stream handle, not a filesystem file.
		$content = stream_get_contents( $fh );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- matches fopen above.
		fclose( $fh );

		return false === $content
			? new WP_Error( 'apft_export_read_failed', __( 'Could not read generated GEDCOM content.', 'ap-family-trees' ) )
			: $content;
	}

	// ── Record writers ────────────────────────────────────────────────────────

	/**
	 * Write the GEDCOM HEAD record.
	 *
	 * @since  0.0.1
	 * @param  resource $fh       File handle.
	 * @param  object   $tree     apft_trees row.
	 * @param  string   $filename Export filename.
	 * @return void
	 */
	private function write_header( $fh, $tree, $filename ) {
		$this->write_line( $fh, '0 HEAD' );
		$this->write_line( $fh, '1 SOUR AP Family Trees' );
		$this->write_line( $fh, '2 VERS ' . APFT_VERSION );
		$this->write_line( $fh, '2 NAME AP Family Trees' );
		$this->write_line( $fh, '2 CORP AP Family Trees' );
		$this->write_line( $fh, '3 WWW https://ancestorpress.com/' );
		$this->write_line( $fh, '1 GEDC' );
		$this->write_line( $fh, '2 VERS 5.5.1' );
		$this->write_line( $fh, '2 FORM LINEAGE-LINKED' );
		$this->write_line( $fh, '1 CHAR UTF-8' );
		$this->write_line( $fh, '1 DATE ' . strtoupper( gmdate( 'j M Y' ) ) );
		$this->write_tagged_value( $fh, 1, 'FILE', $filename );
		if ( ! empty( $tree->treename ) ) {
			$this->write_tagged_value( $fh, 1, 'NOTE', 'Tree: ' . $tree->treename );
		}
	}

	/**
	 * Write a single INDI (individual) record.
	 *
	 * @since  0.0.1
	 * @param  resource $fh           File handle.
	 * @param  object   $person       apft_people row.
	 * @param  array    $fams         FAMS lookup: personID -> familyIDs[].
	 * @param  array    $famc         FAMC lookup: personID -> familyIDs[].
	 * @param  array    $events       Events lookup: persfamID -> event objects[].
	 * @param  array    $notes        Notes lookup: persfamID -> note strings[].
	 * @param  array    $custom_values Custom field values: personID -> [ key => value ].
	 * @return void
	 */
	private function write_individual( $fh, $person, $fams, $famc, $events, $notes, $custom_values = array() ) {
		$this->write_line( $fh, '0 @' . $person->personID . '@ INDI' );

		// Name block.
		$name_val = $this->build_name( $person );
		$this->write_tagged_value( $fh, 1, 'NAME', $name_val );
		if ( ! empty( $person->title ) )     $this->write_tagged_value( $fh, 2, 'NPFX', $person->title );
		if ( ! empty( $person->firstname ) ) $this->write_tagged_value( $fh, 2, 'GIVN', $person->firstname );
		if ( ! empty( $person->nickname ) )  $this->write_tagged_value( $fh, 2, 'NICK', $person->nickname );
		if ( ! empty( $person->lnprefix ) )  $this->write_tagged_value( $fh, 2, 'SPFX', $person->lnprefix );
		if ( ! empty( $person->lastname ) )  $this->write_tagged_value( $fh, 2, 'SURN', $person->lastname );
		if ( ! empty( $person->suffix ) )    $this->write_tagged_value( $fh, 2, 'NSFX', $person->suffix );

		// Sex.
		$sex = in_array( strtoupper( $person->sex ?? '' ), array( 'M', 'F' ), true )
			? strtoupper( $person->sex )
			: 'U';
		$this->write_line( $fh, '1 SEX ' . $sex );

		// Birth (primary).
		if ( ! empty( $person->birthdate ) || ! empty( $person->birthplace ) ) {
			$this->write_line( $fh, '1 BIRT' );
			if ( ! empty( $person->birthdate ) )  $this->write_tagged_value( $fh, 2, 'DATE', $person->birthdate );
			if ( ! empty( $person->birthplace ) ) $this->write_tagged_value( $fh, 2, 'PLAC', $person->birthplace );
		}

		// Alt birth.
		if ( ! empty( $person->altbirthdate ) || ! empty( $person->altbirthplace ) ) {
			$this->write_line( $fh, '1 BIRT' );
			if ( ! empty( $person->altbirthdate ) )  $this->write_tagged_value( $fh, 2, 'DATE', $person->altbirthdate );
			if ( ! empty( $person->altbirthplace ) ) $this->write_tagged_value( $fh, 2, 'PLAC', $person->altbirthplace );
		}

		// Death.
		if ( ! empty( $person->deathdate ) || ! empty( $person->deathplace ) ) {
			$this->write_line( $fh, '1 DEAT' );
			if ( ! empty( $person->deathdate ) )  $this->write_tagged_value( $fh, 2, 'DATE', $person->deathdate );
			if ( ! empty( $person->deathplace ) ) $this->write_tagged_value( $fh, 2, 'PLAC', $person->deathplace );
		}

		// Burial / Cremation.
		if ( ! empty( $person->burialdate ) || ! empty( $person->burialplace ) ) {
			$burial_tag = ( 1 === (int) ( $person->burialtype ?? 0 ) ) ? 'CREM' : 'BURI';
			$this->write_line( $fh, '1 ' . $burial_tag );
			if ( ! empty( $person->burialdate ) )  $this->write_tagged_value( $fh, 2, 'DATE', $person->burialdate );
			if ( ! empty( $person->burialplace ) ) $this->write_tagged_value( $fh, 2, 'PLAC', $person->burialplace );
		}

		// Baptism.
		if ( ! empty( $person->baptdate ) || ! empty( $person->baptplace ) ) {
			$this->write_line( $fh, '1 BAPM' );
			if ( ! empty( $person->baptdate ) )  $this->write_tagged_value( $fh, 2, 'DATE', $person->baptdate );
			if ( ! empty( $person->baptplace ) ) $this->write_tagged_value( $fh, 2, 'PLAC', $person->baptplace );
		}

		// Confirmation.
		if ( ! empty( $person->confdate ) || ! empty( $person->confplace ) ) {
			$this->write_line( $fh, '1 CONF' );
			if ( ! empty( $person->confdate ) )  $this->write_tagged_value( $fh, 2, 'DATE', $person->confdate );
			if ( ! empty( $person->confplace ) ) $this->write_tagged_value( $fh, 2, 'PLAC', $person->confplace );
		}

		// Additional events from events table (skip types already written from direct columns).
		if ( isset( $events[ $person->personID ] ) ) {
			foreach ( $events[ $person->personID ] as $ev ) {
				$ev_type = strtoupper( $ev->eventtypeID );
				if ( in_array( $ev_type, self::PERSON_DIRECT_TAGS, true ) ) {
					continue;
				}
				$this->write_line( $fh, '1 ' . $ev_type );
				if ( ! empty( $ev->eventdate ) )  $this->write_tagged_value( $fh, 2, 'DATE', $ev->eventdate );
				if ( ! empty( $ev->eventplace ) ) $this->write_tagged_value( $fh, 2, 'PLAC', $ev->eventplace );
				if ( ! empty( $ev->age ) )         $this->write_tagged_value( $fh, 2, 'AGE', $ev->age );
				if ( ! empty( $ev->cause ) )       $this->write_tagged_value( $fh, 2, 'CAUS', $ev->cause );
				if ( ! empty( $ev->info ) )        $this->write_tagged_value( $fh, 2, 'NOTE', $ev->info );
			}
		}

		// FAMS (families where this person is a spouse).
		if ( ! empty( $fams[ $person->personID ] ) ) {
			foreach ( $fams[ $person->personID ] as $fam_id ) {
				$this->write_line( $fh, '1 FAMS @' . $fam_id . '@' );
			}
		}

		// FAMC (families where this person is a child).
		if ( ! empty( $famc[ $person->personID ] ) ) {
			foreach ( $famc[ $person->personID ] as $fam_id ) {
				$this->write_line( $fh, '1 FAMC @' . $fam_id . '@' );
			}
		} elseif ( ! empty( $person->famc ) ) {
			// Fallback: use the direct famc column if children table has no entry.
			$this->write_line( $fh, '1 FAMC @' . $person->famc . '@' );
		}

		// Privacy / confidentiality restriction.
		if ( ! empty( $person->private ) ) {
			$this->write_line( $fh, '1 RESN privacy' );
		}

		// Custom field values (stored as _APFT_fieldkey custom tags).
		if ( ! empty( $custom_values[ $person->personID ] ) ) {
			foreach ( $custom_values[ $person->personID ] as $field_key => $field_value ) {
				if ( '' === (string) $field_value ) {
					continue;
				}
				$tag = '_APFT_' . strtoupper( $field_key );
				$this->write_tagged_value( $fh, 1, $tag, $field_value );
			}
		}

		// Notes.
		if ( ! empty( $notes[ $person->personID ] ) ) {
			foreach ( $notes[ $person->personID ] as $note_text ) {
				$this->write_tagged_value( $fh, 1, 'NOTE', $note_text );
			}
		}
	}

	/**
	 * Write a single FAM (family) record.
	 *
	 * @since  0.0.1
	 * @param  resource $fh        File handle.
	 * @param  object   $fam       apft_families row.
	 * @param  array    $child_ids Array of personIDs who are children.
	 * @param  array    $events    Events lookup: persfamID -> event objects[].
	 * @param  array    $notes     Notes lookup: persfamID -> note strings[].
	 * @return void
	 */
	private function write_family( $fh, $fam, $child_ids, $events, $notes ) {
		$this->write_line( $fh, '0 @' . $fam->familyID . '@ FAM' );

		if ( ! empty( $fam->husband ) ) $this->write_line( $fh, '1 HUSB @' . $fam->husband . '@' );
		if ( ! empty( $fam->wife ) )    $this->write_line( $fh, '1 WIFE @' . $fam->wife . '@' );

		// Children.
		foreach ( $child_ids as $child_personID ) {
			$this->write_line( $fh, '1 CHIL @' . $child_personID . '@' );
		}

		// Marriage.
		if ( ! empty( $fam->marrdate ) || ! empty( $fam->marrplace ) ) {
			$this->write_line( $fh, '1 MARR' );
			if ( ! empty( $fam->marrdate ) )  $this->write_tagged_value( $fh, 2, 'DATE', $fam->marrdate );
			if ( ! empty( $fam->marrplace ) ) $this->write_tagged_value( $fh, 2, 'PLAC', $fam->marrplace );
			if ( ! empty( $fam->marrtype ) )  $this->write_tagged_value( $fh, 2, 'TYPE', $fam->marrtype );
		}

		// Divorce.
		if ( ! empty( $fam->divdate ) || ! empty( $fam->divplace ) ) {
			$this->write_line( $fh, '1 DIV' );
			if ( ! empty( $fam->divdate ) )  $this->write_tagged_value( $fh, 2, 'DATE', $fam->divdate );
			if ( ! empty( $fam->divplace ) ) $this->write_tagged_value( $fh, 2, 'PLAC', $fam->divplace );
		}

		// Sealing (LDS).
		if ( ! empty( $fam->sealdate ) || ! empty( $fam->sealplace ) ) {
			$this->write_line( $fh, '1 SLGS' );
			if ( ! empty( $fam->sealdate ) )  $this->write_tagged_value( $fh, 2, 'DATE', $fam->sealdate );
			if ( ! empty( $fam->sealplace ) ) $this->write_tagged_value( $fh, 2, 'PLAC', $fam->sealplace );
		}

		// Additional family events.
		if ( isset( $events[ $fam->familyID ] ) ) {
			foreach ( $events[ $fam->familyID ] as $ev ) {
				$ev_type = strtoupper( $ev->eventtypeID );
				if ( in_array( $ev_type, self::FAMILY_DIRECT_TAGS, true ) ) {
					continue;
				}
				$this->write_line( $fh, '1 ' . $ev_type );
				if ( ! empty( $ev->eventdate ) )  $this->write_tagged_value( $fh, 2, 'DATE', $ev->eventdate );
				if ( ! empty( $ev->eventplace ) ) $this->write_tagged_value( $fh, 2, 'PLAC', $ev->eventplace );
				if ( ! empty( $ev->info ) )       $this->write_tagged_value( $fh, 2, 'NOTE', $ev->info );
			}
		}

		// Notes.
		if ( ! empty( $notes[ $fam->familyID ] ) ) {
			foreach ( $notes[ $fam->familyID ] as $note_text ) {
				$this->write_tagged_value( $fh, 1, 'NOTE', $note_text );
			}
		}
	}

	// ── Name builder ──────────────────────────────────────────────────────────

	/**
	 * Build a GEDCOM NAME value from a person row.
	 *
	 * GEDCOM convention: "Given /Surname/" with surname in forward slashes.
	 *
	 * @since  0.0.1
	 * @param  object $person apft_people row.
	 * @return string         GEDCOM NAME value.
	 */
	private function build_name( $person ) {
		$parts = array();

		if ( ! empty( $person->title ) ) {
			$parts[] = $person->title;
		}
		if ( ! empty( $person->firstname ) ) {
			$parts[] = $person->firstname;
		}
		if ( ! empty( $person->nickname ) ) {
			$parts[] = '"' . $person->nickname . '"';
		}

		// Surname with optional prefix, enclosed in slashes.
		$surname = '';
		if ( ! empty( $person->lnprefix ) ) {
			$surname .= $person->lnprefix . ' ';
		}
		if ( ! empty( $person->lastname ) ) {
			$surname .= $person->lastname;
		}
		if ( $surname ) {
			$parts[] = '/' . trim( $surname ) . '/';
		}

		if ( ! empty( $person->suffix ) ) {
			$parts[] = $person->suffix;
		}

		return implode( ' ', $parts );
	}

	// ── Line writing helpers ──────────────────────────────────────────────────

	/**
	 * Write a tagged value, handling multi-line content with CONT and CONC.
	 *
	 * GEDCOM rules:
	 * - Lines exceeding MAX_LINE_LENGTH are wrapped using CONC (same logical line).
	 * - Embedded newlines in the value are written as CONT (new logical line).
	 *
	 * @since  0.0.1
	 * @param  resource $fh    File handle.
	 * @param  int      $level GEDCOM level (0-9).
	 * @param  string   $tag   GEDCOM tag.
	 * @param  string   $value Tag value.
	 * @return void
	 */
	private function write_tagged_value( $fh, $level, $tag, $value ) {
		if ( '' === (string) $value ) {
			return;
		}

		// Normalise all newline variants to \n.
		$value = str_replace( array( "\r\n", "\r" ), "\n", $value );

		// Split on embedded newlines; first segment uses the tag, rest use CONT.
		$segments  = explode( "\n", $value );
		$is_first  = true;
		$cont_level = $level + 1;

		foreach ( $segments as $segment ) {
			if ( $is_first ) {
				$this->write_long_line( $fh, $level, $tag, $segment );
				$is_first = false;
			} else {
				$this->write_long_line( $fh, $cont_level, 'CONT', $segment );
			}
		}
	}

	/**
	 * Write a single GEDCOM line, splitting overlong values with CONC.
	 *
	 * @since  0.0.1
	 * @param  resource $fh    File handle.
	 * @param  int      $level GEDCOM level.
	 * @param  string   $tag   GEDCOM tag.
	 * @param  string   $value Value (no embedded newlines).
	 * @return void
	 */
	private function write_long_line( $fh, $level, $tag, $value ) {
		$prefix  = $level . ' ' . $tag . ' ';
		$max_val = self::MAX_LINE_LENGTH - strlen( $prefix );

		if ( mb_strlen( $value ) <= $max_val ) {
			$this->write_line( $fh, $prefix . $value );
			return;
		}

		// Write first chunk with the tag, remaining chunks with CONC.
		$first_chunk = mb_substr( $value, 0, $max_val );
		$this->write_line( $fh, $prefix . $first_chunk );
		$remaining = mb_substr( $value, $max_val );

		$conc_level  = $level + 1;
		$conc_prefix = $conc_level . ' CONC ';
		$conc_max    = self::MAX_LINE_LENGTH - strlen( $conc_prefix );

		while ( '' !== $remaining ) {
			$chunk     = mb_substr( $remaining, 0, $conc_max );
			$remaining = mb_substr( $remaining, $conc_max );
			$this->write_line( $fh, $conc_prefix . $chunk );
		}
	}

	/**
	 * Write a single raw line to the stream with GEDCOM-spec CRLF line ending.
	 *
	 * @since  0.0.1
	 * @param  resource $fh   Stream handle.
	 * @param  string   $line Line content (without line ending).
	 * @return void
	 */
	private function write_line( $fh, $line ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- writing to php://temp in-memory stream, not a filesystem file.
		fwrite( $fh, rtrim( $line ) . "\r\n" );
	}
}
