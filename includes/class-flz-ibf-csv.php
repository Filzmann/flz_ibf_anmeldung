<?php
/**
 * CSV-Export der Anmeldeliste (nur serverseitig nach Capability-Prüfung).
 *
 * @package flz_ibf_anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Baut das CSV für eine Fortbildung.
 */
final class Flz_Ibf_Csv {

	/**
	 * Export aller Anmeldungen einer Fortbildung inkl. Zusatzfelder.
	 * Liefert UTF-8-BOM + Semikolon-CSV (DE-Excel-kompatibel).
	 */
	public static function export( int $fortbildung_id ): string {
		$fortbildung = Flz_Ibf_Store::get_fortbildung( $fortbildung_id );
		if ( ! $fortbildung ) {
			return '';
		}
		$headers = array( 'ID', 'Name', 'E-Mail', 'Status', 'Priorität', 'Notiz', 'Angemeldet am' );
		foreach ( $fortbildung['felder'] as $feld ) {
			$headers[] = $feld['label'];
		}
		$rows = array();
		foreach ( Flz_Ibf_Store::get_anmeldungen( $fortbildung_id ) as $an ) {
			$row = array(
				$an['id'],
				$an['name'],
				$an['email'],
				$an['status'],
				$an['priority'],
				$an['notiz'],
				$an['created'],
			);
			foreach ( $fortbildung['felder'] as $feld ) {
				$value = $an['felder'][ $feld['key'] ] ?? '';
				if ( is_bool( $value ) ) {
					$value = $value ? 'ja' : 'nein';
				}
				$row[] = (string) $value;
			}
			$rows[] = $row;
		}
		return "\xEF\xBB\xBF" . Flz_Ibf_Logic::build_csv( $headers, $rows );
	}
}
