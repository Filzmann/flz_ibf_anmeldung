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

	const PAGE_SLUG  = 'flz_ibf_einstellungen';
	const NONCE_SAVE = 'flz_ibf_settings_save';

	/**
	 * Hooks registrieren.
	 */
	public static function register(): void {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
	}

	/**
	 * Speichern der Einstellungen mit ibf_verwaltung + Nonce.
	 * (options.php würde manage_options verlangen; die Rolle ibf_verwalter
	 * soll den Absender ebenfalls konfigurieren dürfen.)
	 */
	public static function handle_save(): void {
		$result = self::handle_save_request();
		if ( null === $result ) {
			return;
		}
		wp_safe_redirect( $result['redirect'] );
		exit;
	}

	/**
	 * Save-Request prüfen und ausführen (testbar, ohne redirect/exit).
	 *
	 * @return array|null Null wenn kein Save-Request vorliegt.
	 */
	public static function handle_save_request(): ?array {
		if ( empty( $_POST['flz_ibf_settings_save'] ) ) {
			return null;
		}
		if ( ! current_user_can( Flz_Ibf_Capabilities::CAP ) ) {
			return array( 'ok' => false, 'code' => 'forbidden', 'redirect' => '' );
		}
		$nonce = isset( $_POST['_wpnonce_save'] ) ? (string) wp_unslash( $_POST['_wpnonce_save'] ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_SAVE ) ) {
			return array( 'ok' => false, 'code' => 'bad_nonce', 'redirect' => '' );
		}
		$name  = isset( $_POST[ Flz_Ibf_Mailer::OPTION_SENDER_NAME ] ) ? (string) wp_unslash( $_POST[ Flz_Ibf_Mailer::OPTION_SENDER_NAME ] ) : '';
		$email = isset( $_POST[ Flz_Ibf_Mailer::OPTION_SENDER_EMAIL ] ) ? (string) wp_unslash( $_POST[ Flz_Ibf_Mailer::OPTION_SENDER_EMAIL ] ) : '';
		update_option( Flz_Ibf_Mailer::OPTION_SENDER_NAME, self::sanitize_name( $name ) );
		update_option( Flz_Ibf_Mailer::OPTION_SENDER_EMAIL, self::sanitize_email( $email ) );
		$url = add_query_arg(
			array(
				'post_type'        => Flz_Ibf_Store::CPT_FORTBILDUNG,
				'page'             => self::PAGE_SLUG,
				'flz_ibf_updated'  => '1',
			),
			admin_url( 'edit.php' )
		);
		return array( 'ok' => true, 'code' => 'ok', 'redirect' => $url );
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
		if ( ! empty( $_GET['flz_ibf_updated'] ) ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Einstellungen gespeichert.', 'flz_ibf_anmeldung' ) . '</p></div>';
		}
		$vars = array(
			'sender_name'  => (string) get_option( Flz_Ibf_Mailer::OPTION_SENDER_NAME, '' ),
			'sender_email' => (string) get_option( Flz_Ibf_Mailer::OPTION_SENDER_EMAIL, '' ),
			'form_action'  => add_query_arg(
				array(
					'post_type' => Flz_Ibf_Store::CPT_FORTBILDUNG,
					'page'      => self::PAGE_SLUG,
				),
				admin_url( 'edit.php' )
			),
		);
		include FLZ_IBF_ANMELDUNG_DIR . 'templates/admin-settings.php';
	}
}
