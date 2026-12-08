<?php
/**
 * Mailversand über wp_mail() mit konfigurierbarem Absender.
 *
 * @package flz_ibf_anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Baut und versendet die vier Mailtypen des Plugins.
 */
final class Flz_Ibf_Mailer {

	const OPTION_SENDER_NAME  = 'flz_ibf_absender_name';
	const OPTION_SENDER_EMAIL = 'flz_ibf_absender_email';

	/**
	 * Absender-Name aus den Einstellungen (Filter für wp_mail_from_name).
	 */
	public static function filter_from_name( string $name ): string {
		$custom = trim( (string) get_option( self::OPTION_SENDER_NAME, '' ) );
		return '' !== $custom ? $custom : $name;
	}

	/**
	 * Absender-Adresse aus den Einstellungen (Filter für wp_mail_from).
	 */
	public static function filter_from_email( string $email ): string {
		$custom = trim( (string) get_option( self::OPTION_SENDER_EMAIL, '' ) );
		if ( '' !== $custom && Flz_Ibf_Logic::is_valid_email( $custom ) ) {
			return $custom;
		}
		return $email;
	}

	/**
	 * E-Mail versenden (Text, UTF-8).
	 */
	public static function send( string $to, string $subject, string $message ): bool {
		return wp_mail(
			$to,
			$subject,
			$message,
			array( 'Content-Type: text/plain; charset=UTF-8' )
		);
	}

	/**
	 * Personalisierte Abmelde-URL für eine Anmeldung.
	 */
	public static function abmelde_link( string $token ): string {
		return add_query_arg( 'flz_ibf_abmeldung', $token, home_url( '/' ) );
	}

	/**
	 * Gemeinsame Platzhalter einer Mail.
	 */
	public static function base_vars( array $anmeldung, array $fortbildung ): array {
		return array(
			'name'            => $anmeldung['name'],
			'email'           => $anmeldung['email'],
			'fortbildung'     => $fortbildung['title'],
			'datum'           => $fortbildung['datum'],
			'uhrzeit'         => $fortbildung['uhrzeit'],
			'ort'             => $fortbildung['ort'],
			'zielgruppe'      => $fortbildung['zielgruppe'],
			'anmeldeschluss'  => $fortbildung['anmeldeschluss'],
			'abmelde_link'    => self::abmelde_link( $anmeldung['token'] ),
		);
	}

	/**
	 * Eingangsbestätigung nach Absenden (Zusage erst nach Anmeldeschluss).
	 */
	public static function eingangsbestaetigung( array $anmeldung, array $fortbildung ): bool {
		$vars = self::base_vars( $anmeldung, $fortbildung );
		return self::send(
			$anmeldung['email'],
			sprintf( '[%s] Eingangsbestätigung: %s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $fortbildung['title'] ),
			self::render( 'email-eingangsbestaetigung.php', $vars )
		);
	}

	/**
	 * Zusage nach manueller Bestätigung durch die Verwaltung.
	 */
	public static function zusage( array $anmeldung, array $fortbildung ): bool {
		$vars = self::base_vars( $anmeldung, $fortbildung );
		return self::send(
			$anmeldung['email'],
			sprintf( '[%s] Zusage: %s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $fortbildung['title'] ),
			self::render( 'email-zusage.php', $vars )
		);
	}

	/**
	 * Wartelisten-Info nach Zuordnung zur Warteliste.
	 */
	public static function warteliste_info( array $anmeldung, array $fortbildung ): bool {
		$vars = self::base_vars( $anmeldung, $fortbildung );
		return self::send(
			$anmeldung['email'],
			sprintf( '[%s] Warteliste: %s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $fortbildung['title'] ),
			self::render( 'email-warteliste.php', $vars )
		);
	}

	/**
	 * Info über frei gewordenen Platz an den vorgeschlagenen Nachrücker
	 * (noch keine Zusage; die Verwaltung prüft zuerst).
	 */
	public static function platz_frei_info( array $anmeldung, array $fortbildung ): bool {
		$vars = self::base_vars( $anmeldung, $fortbildung );
		return self::send(
			$anmeldung['email'],
			sprintf( '[%s] Frei gewordener Platz: %s', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $fortbildung['title'] ),
			self::render( 'email-platz-frei.php', $vars )
		);
	}

	/**
	 * E-Mail-Template rendern.
	 */
	public static function render( string $template, array $vars ): string {
		$file = FLZ_IBF_ANMELDUNG_DIR . 'templates/' . $template;
		if ( ! is_readable( $file ) ) {
			return '';
		}
		$vars = array_map( static function ( $v ) { return is_scalar( $v ) ? (string) $v : $v; }, $vars );
		extract( $vars, EXTR_SKIP );
		ob_start();
		include $file;
		return (string) ob_get_clean();
	}
}

if ( ! function_exists( 'get_bloginfo' ) ) {
	// Wird in echten WP-Umgebungen nie erreicht; in Stub-Tests definiert.
}
