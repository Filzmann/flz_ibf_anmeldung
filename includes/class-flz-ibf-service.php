<?php
/**
 * Orchestrierung: Anmeldung, Statusübergänge, Nachrücker, CSV.
 *
 * @package flz_ibf_anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fachliche Abläufe zwischen Store, Logik und Mailer.
 */
final class Flz_Ibf_Service {

	/**
	 * Neue Anmeldung aus (bereits nonce-/honeypot-geprüften) Formulardaten.
	 *
	 * @param array $input fortbildung_id, name, email, felder.
	 * @return array{ok: bool, code: string, errors: string[]}
	 */
	public static function submit( array $input ): array {
		$fail = static function ( string $code, array $errors = array() ) {
			return array( 'ok' => false, 'code' => $code, 'errors' => $errors );
		};

		$fortbildung_id = absint( $input['fortbildung_id'] ?? 0 );
		$fortbildung    = $fortbildung_id ? Flz_Ibf_Store::get_fortbildung( $fortbildung_id ) : null;
		if ( ! $fortbildung ) {
			return $fail( 'not_found' );
		}
		if ( ! $fortbildung['sichtbar'] ) {
			return $fail( 'not_visible' );
		}
		if ( ! Flz_Ibf_Logic::is_anmeldung_offen( $fortbildung['anmeldeschluss'] ) ) {
			return $fail( 'closed' );
		}

		$name  = Flz_Ibf_Logic::clean_text( (string) ( $input['name'] ?? '' ) );
		$email = Flz_Ibf_Logic::normalize_email( (string) ( $input['email'] ?? '' ) );
		if ( '' === $name || strlen( $name ) > 200 ) {
			return $fail( 'invalid', array( 'name' ) );
		}
		if ( ! Flz_Ibf_Logic::is_valid_email( $email ) ) {
			return $fail( 'invalid', array( 'email' ) );
		}

		$feld_input = isset( $input['felder'] ) && is_array( $input['felder'] ) ? $input['felder'] : array();
		list( $feld_errors, $feld_values ) = Flz_Ibf_Logic::validate_feld_values( $fortbildung['felder'], $feld_input );
		if ( array() !== $feld_errors ) {
			return $fail( 'invalid', $feld_errors );
		}

		if ( Flz_Ibf_Store::find_active_email( $fortbildung_id, $email ) ) {
			return $fail( 'duplicate' );
		}

		$id = Flz_Ibf_Store::create_anmeldung( $fortbildung_id, $name, $email, $feld_values );
		if ( ! $id ) {
			return $fail( 'error' );
		}
		$anmeldung = Flz_Ibf_Store::get_anmeldung( $id );
		Flz_Ibf_Mailer::eingangsbestaetigung( $anmeldung, $fortbildung );
		return array( 'ok' => true, 'code' => 'ok', 'errors' => array(), 'id' => $id );
	}

	/**
	 * Status einer Anmeldung setzen inkl. Kapazitätsprüfung und Mails.
	 *
	 * @return array{ok: bool, code: string}
	 */
	public static function set_status( int $anmeldung_id, string $status ): array {
		$anmeldung = Flz_Ibf_Store::get_anmeldung( $anmeldung_id );
		if ( ! $anmeldung ) {
			return array( 'ok' => false, 'code' => 'not_found' );
		}
		if ( ! Flz_Ibf_Logic::is_valid_status( $status ) ) {
			return array( 'ok' => false, 'code' => 'invalid_status' );
		}
		$fortbildung = Flz_Ibf_Store::get_fortbildung( $anmeldung['fortbildung_id'] );
		if ( ! $fortbildung ) {
			return array( 'ok' => false, 'code' => 'not_found' );
		}
		$previous = $anmeldung['status'];
		if ( $previous === $status ) {
			return array( 'ok' => true, 'code' => 'ok' );
		}
		if ( ! Flz_Ibf_Logic::is_active_status( $previous ) ) {
			return array( 'ok' => false, 'code' => 'already' );
		}

		if ( Flz_Ibf_Logic::STATUS_BESTAETIGT === $status ) {
			$bestaetigte = Flz_Ibf_Store::count_status( $fortbildung['id'], Flz_Ibf_Logic::STATUS_BESTAETIGT );
			if ( ! Flz_Ibf_Logic::can_bestaetigen( $fortbildung['kapazitaet'], $bestaetigte ) ) {
				return array( 'ok' => false, 'code' => 'kapazitaet_erreicht' );
			}
		}

		Flz_Ibf_Store::set_status( $anmeldung_id, $status );
		$anmeldung['status'] = $status;

		$code = 'ok';
		if ( Flz_Ibf_Logic::STATUS_BESTAETIGT === $status ) {
			Flz_Ibf_Store::update_anmeldung_meta( $anmeldung_id, Flz_Ibf_Store::META_NACHRUECK, '' );
			Flz_Ibf_Mailer::zusage( $anmeldung, $fortbildung );
		} elseif ( Flz_Ibf_Logic::STATUS_WARTELISTE === $status ) {
			Flz_Ibf_Mailer::warteliste_info( $anmeldung, $fortbildung );
		} elseif ( Flz_Ibf_Logic::STATUS_ABGEMELDET === $status ) {
			$code = self::handle_nachruecker( $fortbildung, $previous );
		}
		return array( 'ok' => true, 'code' => $code );
	}

	/**
	 * Nach Abmeldung einer bestätigten Person: älteste Warteliste vorschlagen
	 * (kein Statuswechsel, keine Zusage-Mail) und Info-Mail senden.
	 */
	private static function handle_nachruecker( array $fortbildung, string $previous_status ): string {
		if ( Flz_Ibf_Logic::STATUS_BESTAETIGT !== $previous_status ) {
			return 'ok';
		}
		$warteliste = Flz_Ibf_Store::get_warteliste( $fortbildung['id'] );
		if ( array() === $warteliste ) {
			return 'ok';
		}
		$pick = Flz_Ibf_Logic::pick_nachruecker(
			array_map(
				static function ( $an ) {
					return array( 'id' => $an['id'], 'priority' => $an['priority'], 'created' => $an['created'] );
				},
				$warteliste
			)
		);
		if ( ! $pick ) {
			return 'ok';
		}
		Flz_Ibf_Store::update_anmeldung_meta( (int) $pick['id'], Flz_Ibf_Store::META_NACHRUECK, current_time( 'mysql' ) );
		$anmeldung = Flz_Ibf_Store::get_anmeldung( (int) $pick['id'] );
		if ( $anmeldung ) {
			Flz_Ibf_Mailer::platz_frei_info( $anmeldung, $fortbildung );
		}
		return 'nachruecker_vorgeschlagen';
	}

	/**
	 * Self-Service-Abmeldung über Token.
	 */
	public static function abmelden_by_token( string $token ): array {
		$id = Flz_Ibf_Store::find_by_token( $token );
		if ( ! $id ) {
			return array( 'ok' => false, 'code' => 'not_found' );
		}
		$anmeldung = Flz_Ibf_Store::get_anmeldung( $id );
		if ( ! $anmeldung || ! Flz_Ibf_Logic::is_active_status( $anmeldung['status'] ) ) {
			return array( 'ok' => false, 'code' => 'already' );
		}
		return self::set_status( $id, Flz_Ibf_Logic::STATUS_ABGEMELDET );
	}

	/**
	 * CSV-Export der Anmeldeliste einer Fortbildung.
	 */
	public static function csv_export( int $fortbildung_id ): string {
		return Flz_Ibf_Csv::export( $fortbildung_id );
	}
}
