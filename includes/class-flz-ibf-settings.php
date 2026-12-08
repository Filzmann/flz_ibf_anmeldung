<?php
/**
 * Einstellungsseite: Absender für E-Mails.
 *
 * @package flz_ibf_anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings-API-Seite unter dem Fortbildungs-Menü.
 */
final class Flz_Ibf_Settings {

	const PAGE_SLUG = 'flz_ibf_einstellungen';

	/**
	 * Hooks registrieren.
	 */
	public static function register(): void {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
	}

	/**
	 * Optionen registrieren und sanitizen.
	 */
	public static function register_settings(): void {
		register_setting(
			'flz_ibf_settings',
			Flz_Ibf_Mailer::OPTION_SENDER_NAME,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_name' ),
				'default'           => '',
			)
		);
		register_setting(
			'flz_ibf_settings',
			Flz_Ibf_Mailer::OPTION_SENDER_EMAIL,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_email' ),
				'default'           => '',
			)
		);
	}

	public static function sanitize_name( $value ): string {
		return Flz_Ibf_Logic::clean_text( (string) $value );
	}

	public static function sanitize_email( $value ): string {
		$value = Flz_Ibf_Logic::normalize_email( (string) $value );
		return Flz_Ibf_Logic::is_valid_email( $value ) ? $value : '';
	}

	/**
	 * Untermenü anlegen.
	 */
	public static function add_menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . Flz_Ibf_Store::CPT_FORTBILDUNG,
			__( 'IBF-Einstellungen', 'flz_ibf_anmeldung' ),
			__( 'IBF-Einstellungen', 'flz_ibf_anmeldung' ),
			Flz_Ibf_Capabilities::CAP,
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Einstellungsseite rendern.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( Flz_Ibf_Capabilities::CAP ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'flz_ibf_anmeldung' ) );
		}
		$vars = array(
			'sender_name'  => (string) get_option( Flz_Ibf_Mailer::OPTION_SENDER_NAME, '' ),
			'sender_email' => (string) get_option( Flz_Ibf_Mailer::OPTION_SENDER_EMAIL, '' ),
		);
		include FLZ_IBF_ANMELDUNG_DIR . 'templates/admin-settings.php';
	}
}
