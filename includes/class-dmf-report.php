<?php
/**
 * Pure helpers for turning scan results into a report.
 *
 * Like DMF_Files, this class has no WordPress dependencies so it can be
 * unit-tested with plain PHP.
 *
 * @package Duplicate_Media_Finder
 */

// DMF_TESTING lets the test suite load this file outside WordPress.
if ( ! defined( 'ABSPATH' ) && ! defined( 'DMF_TESTING' ) ) {
	exit;
}

final class DMF_Report {

	/**
	 * Orders the rows of one duplicate group so the suggested canonical copy
	 * comes first: most detected uses wins, ties go to the oldest (lowest) ID.
	 *
	 * @param array $rows Rows with at least 'id' and 'usage' keys.
	 * @return array The same rows, sorted.
	 */
	public static function rank( array $rows ) {
		usort(
			$rows,
			function ( $a, $b ) {
				if ( (int) $a['usage'] === (int) $b['usage'] ) {
					return (int) $a['id'] <=> (int) $b['id'];
				}
				return (int) $b['usage'] <=> (int) $a['usage'];
			}
		);
		return $rows;
	}

	/**
	 * Makes a value safe to put in a CSV cell that may be opened in a
	 * spreadsheet. Attachment titles are user-controlled, and a cell that
	 * starts with =, +, -, @, tab or carriage return can be run as a formula
	 * by Excel, LibreOffice or Google Sheets ("CSV injection"). Such values
	 * are prefixed with a single quote so they are shown as plain text.
	 *
	 * @param mixed $value Cell value.
	 * @return mixed Integers and floats unchanged; strings neutralised.
	 */
	public static function csv_cell( $value ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return $value;
		}
		if ( false !== strpos( "=+-@\t\r", $value[0] ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * Counts what a scan found, for the summary notice.
	 *
	 * @param array $groups Duplicate groups as stored by the scan.
	 * @return array array( 'groups' => int, 'files' => int, 'extra_copies' => int, 'extra_bytes' => int ).
	 */
	public static function summary( array $groups ) {
		$files = 0;
		$bytes = 0;
		foreach ( $groups as $group ) {
			$count  = count( $group['rows'] );
			$files += $count;
			if ( $count > 1 ) {
				$bytes += ( $count - 1 ) * (int) $group['rows'][0]['size'];
			}
		}
		return array(
			'groups'       => count( $groups ),
			'files'        => $files,
			'extra_copies' => $files - count( $groups ),
			'extra_bytes'  => $bytes,
		);
	}
}
