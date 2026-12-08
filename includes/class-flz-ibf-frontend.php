<?php
/**
 * Frontend: Shortcode, Gutenberg-Block, Anmelde-Handler und Token-Abmeldung.
 *
 * @package flz_ibf_anmeldung
 */

defined( 'ABSPATH' ) || exit;

/**
 * Öffentliche Anmeldeseite ohne Login-Pflicht.
 */
final class Flz_Ibf_Frontend {

	const NONCE_SUBMIT = 'flz_ibf_anmeldung_submit';
	const ACTION_SUBMIT = 'flz_ibf_anmeldung_submit';
	const MSG_PARAM    = 'flz_ibf_msg';
	const TOKEN_PARAM  = 'flz_ibf_abmeldung';
	const THROTTLE_MAX = 5;
	const THROTTLE_SECONDS = 600;

	/**
	 * Hooks registrieren.
	 */
	public static function register(): void {
		add_shortcode( 'ibf_anmeldung', array( __CLASS__, 'render_shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ), 20 );
		add_action( 'admin_post_' . self::ACTION_SUBMIT, array( __CLASS__, 'handle_submit' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION_SUBMIT, array( __CLASS__, 'handle_submit' ) );
		add_action( 'init', array( __CLASS__, 'handle_abmeldung' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		// Priorität 8: vor do_blocks (9) und do_shortcode (11), damit die
		// Roh-Marker im Inhalt erkannt werden und nichts doppelt rendert.
		add_filter( 'the_content', array( __CLASS__, 'append_form_on_single' ), 8 );
	}

	/**
	 * Auf der Fortbildungs-Einzelansicht das Formular automatisch anhängen,
	 * sofern der Inhalt nicht bereits Shortcode oder Block enthält.
	 */
	public static function append_form_on_single( string $content ): string {
		if ( ! is_singular( Flz_Ibf_Store::CPT_FORTBILDUNG ) ) {
			return $content;
		}
		if ( has_shortcode( $content, 'ibf_anmeldung' ) || has_block( 'flz-ibf/anmeldung', $content ) ) {
			return $content;
		}
		$form = self::render_form( get_queried_object_id() );
		if ( '' === $form ) {
			return $content;
		}
		return $content . $form;
	}

	/**
	 * Gutenberg-Block registrieren (dynamisch, serverseitiges Rendering).
	 */
	public static function register_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script(
			'flz-ibf-anmeldung-block',
			plugins_url( 'assets/js/block.js', FLZ_IBF_ANMELDUNG_FILE ),
			array( 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-components', 'wp-server-side-render' ),
			FLZ_IBF_ANMELDUNG_VERSION,
			true
		);
		register_block_type(
			'flz-ibf/anmeldung',
			array(
				'editor_script'   => 'flz-ibf-anmeldung-block',
				'attributes'      => array(
					'fortbildungId' => array(
						'type'    => 'number',
						'default' => 0,
					),
				),
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	/**
	 * Block-Rendering: Attribut fortbildungId, sonst aktuelle Seite.
	 */
	public static function render_block( $attributes ): string {
		$id = absint( $attributes['fortbildungId'] ?? 0 );
		if ( ! $id && is_singular( Flz_Ibf_Store::CPT_FORTBILDUNG ) ) {
			$id = get_queried_object_id();
		}
		return self::render_form( $id );
	}

	/**
	 * Shortcode [ibf_anmeldung id="123"]; ohne id aktuelle Fortbildung.
	 */
	public static function render_shortcode( $atts ): string {
		$atts = shortcode_atts( array( 'id' => 0 ), (array) $atts, 'ibf_anmeldung' );
		$id   = absint( $atts['id'] );
		if ( ! $id && is_singular( Flz_Ibf_Store::CPT_FORTBILDUNG ) ) {
			$id = get_queried_object_id();
		}
		return self::render_form( $id );
	}

	/**
	 * Formular (offen) oder Info (geschlossen) rendern.
	 */
	public static function render_form( int $fortbildung_id ): string {
		$fortbildung = Flz_Ibf_Store::get_fortbildung( $fortbildung_id );
		if ( ! $fortbildung ) {
			// Hinweis nur für die Verwaltung; Gäste sehen nichts.
			if ( $fortbildung_id && current_user_can( Flz_Ibf_Capabilities::CAP ) ) {
				return '<p class="flz-ibf-notice flz-ibf-notice-info">'
					. esc_html__( 'IBF-Anmeldung: Diese ID ist keine Fortbildung. Bitte im Block/Shortcode eine gültige Fortbildung-ID setzen oder das Formular auf der Fortbildungsseite platzieren.', 'flz_ibf_anmeldung' )
					. '</p>';
			}
			return '';
		}
		if ( ! $fortbildung['sichtbar'] ) {
			return '';
		}
		wp_enqueue_style(
			'flz-ibf-anmeldung-frontend',
			plugins_url( 'assets/css/frontend.css', FLZ_IBF_ANMELDUNG_FILE ),
			array(),
			FLZ_IBF_ANMELDUNG_VERSION
		);
		$notice = self::notice_html();
		if ( ! Flz_Ibf_Logic::is_anmeldung_offen( $fortbildung['anmeldeschluss'] ) ) {
			return $notice . self::render_template(
				'frontend-closed.php',
				array( 'fortbildung' => $fortbildung )
			);
		}
		return $notice . self::render_template(
			'frontend-form.php',
			array(
				'fortbildung'  => $fortbildung,
				'action_url'   => admin_url( 'admin-post.php?action=' . self::ACTION_SUBMIT ),
				'nonce_action' => self::NONCE_SUBMIT,
			)
		);
	}

	/**
	 * Frontend-CSS nur laden, wenn die Seite das Formular enthält.
	 */
	public static function enqueue_assets(): void {
		if ( is_singular( Flz_Ibf_Store::CPT_FORTBILDUNG ) ) {
			wp_enqueue_style(
				'flz-ibf-anmeldung-frontend',
				plugins_url( 'assets/css/frontend.css', FLZ_IBF_ANMELDUNG_FILE ),
				array(),
				FLZ_IBF_ANMELDUNG_VERSION
			);
			return;
		}
		$post = get_post( get_queried_object_id() );
		if ( $post && ( has_shortcode( $post->post_content, 'ibf_anmeldung' ) || has_block( 'flz-ibf/anmeldung', $post->post_content ) ) ) {
			wp_enqueue_style(
				'flz-ibf-anmeldung-frontend',
				plugins_url( 'assets/css/frontend.css', FLZ_IBF_ANMELDUNG_FILE ),
				array(),
				FLZ_IBF_ANMELDUNG_VERSION
			);
		}
	}

	/**
	 * POST-Handler für das Anmeldeformular (admin-post, auch nopriv).
	 */
	public static function handle_submit(): void {
		$result = self::handle_submit_request();
		wp_safe_redirect( $result['redirect'] );
		exit;
	}

	/**
	 * Request-Prüfung und Ausführung (testbar, ohne redirect/exit).
	 *
	 * @return array{ok: bool, code: string, redirect: string}
	 */
	public static function handle_submit_request(): array {
		$base = array( 'ok' => false, 'code' => 'error', 'redirect' => home_url( '/' ) );

		$nonce = isset( $_POST['_wpnonce'] ) ? (string) $_POST['_wpnonce'] : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_SUBMIT ) ) {
			return array( 'ok' => false, 'code' => 'bad_nonce', 'redirect' => home_url( '/' ) );
		}

		// Honeypot: Feld "homepage" ist für Menschen unsichtbar.
		if ( ! empty( $_POST['homepage'] ) ) {
			return array( 'ok' => false, 'code' => 'honeypot', 'redirect' => home_url( '/' ) );
		}

		if ( self::is_throttled() ) {
			return array( 'ok' => false, 'code' => 'throttled', 'redirect' => home_url( '/' ) );
		}
		self::register_attempt();

		$fortbildung_id = absint( $_POST['fortbildung_id'] ?? 0 );
		$result = Flz_Ibf_Service::submit(
			array(
				'fortbildung_id' => $fortbildung_id,
				'name'           => isset( $_POST['name'] ) ? (string) wp_unslash( $_POST['name'] ) : '',
				'email'          => isset( $_POST['email'] ) ? (string) wp_unslash( $_POST['email'] ) : '',
				'felder'         => isset( $_POST['felder'] ) && is_array( $_POST['felder'] ) ? wp_unslash( $_POST['felder'] ) : array(),
			)
		);
		$redirect = home_url( '/' );
		if ( $fortbildung_id ) {
			$permalink = get_permalink( $fortbildung_id );
			if ( $permalink ) {
				$redirect = $permalink;
			}
		}
		$redirect = add_query_arg( self::MSG_PARAM, $result['code'], $redirect );
		$result['redirect'] = $redirect;
		return $result;
	}

	/**
	 * Throttling: max. THROTTLE_MAX Versuche pro IP und Zeitfenster.
	 */
	private static function throttle_key(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown';
		return 'flz_ibf_thr_' . md5( $ip );
	}

	private static function is_throttled(): bool {
		return (int) get_transient( self::throttle_key() ) >= self::THROTTLE_MAX;
	}

	private static function register_attempt(): void {
		$key  = self::throttle_key();
		$curr = (int) get_transient( $key );
		set_transient( $key, $curr + 1, self::THROTTLE_SECONDS );
	}

	/**
	 * Token-Abmeldung über GET-Link (Self-Service, ohne Login).
	 */
	public static function handle_abmeldung(): void {
		$result = self::handle_abmeldung_request();
		if ( null === $result ) {
			return;
		}
		wp_safe_redirect( $result['redirect'] );
		exit;
	}

	/**
	 * Token-Abmeldung ausführen (testbar, ohne redirect/exit).
	 *
	 * @return array|null Null wenn kein Token im Request.
	 */
	public static function handle_abmeldung_request(): ?array {
		if ( empty( $_GET[ self::TOKEN_PARAM ] ) ) {
			return null;
		}
		$token = (string) wp_unslash( $_GET[ self::TOKEN_PARAM ] );
		$id    = Flz_Ibf_Store::find_by_token( $token );
		$redirect = home_url( '/' );
		if ( $id ) {
			$anmeldung = Flz_Ibf_Store::get_anmeldung( $id );
			if ( $anmeldung && $anmeldung['fortbildung_id'] ) {
				$permalink = get_permalink( $anmeldung['fortbildung_id'] );
				if ( $permalink ) {
					$redirect = $permalink;
				}
			}
		}
		$result = Flz_Ibf_Service::abmelden_by_token( $token );
		// Erfolgsmeldung für die Abmeldung statt generischer Anmelde-Notice.
		$msg_code = $result['ok'] ? 'abgemeldet' : $result['code'];
		$result['redirect'] = add_query_arg( self::MSG_PARAM, $msg_code, $redirect );
		return $result;
	}

	/**
	 * Hinweis-HTML aus dem MSG-Query-Parameter (serverseitig auf Codes gemappt).
	 */
	public static function notice_html(): string {
		if ( empty( $_GET[ self::MSG_PARAM ] ) ) {
			return '';
		}
		$code = sanitize_key( (string) wp_unslash( $_GET[ self::MSG_PARAM ] ) );
		$map  = array(
			'ok'                     => __( 'Vielen Dank für Ihre Anmeldung. Sie erhalten in Kürze eine Eingangsbestätigung per E-Mail. Die Zusage erfolgt erst nach dem Anmeldeschluss.', 'flz_ibf_anmeldung' ),
			'duplicate'              => __( 'Für diese E-Mail-Adresse liegt bereits eine aktive Anmeldung vor.', 'flz_ibf_anmeldung' ),
			'closed'                 => __( 'Der Anmeldeschluss ist vorbei; Anmeldungen sind nicht mehr möglich.', 'flz_ibf_anmeldung' ),
			'not_visible'            => __( 'Diese Fortbildung ist derzeit nicht sichtbar.', 'flz_ibf_anmeldung' ),
			'invalid'                => __( 'Bitte prüfen Sie Ihre Angaben (Pflichtfelder und Zusatzfelder).', 'flz_ibf_anmeldung' ),
			'not_found'              => __( 'Die Fortbildung wurde nicht gefunden.', 'flz_ibf_anmeldung' ),
			'throttled'              => __( 'Zu viele Versuche. Bitte versuchen Sie es später erneut.', 'flz_ibf_anmeldung' ),
			'abgemeldet'             => __( 'Ihre Anmeldung wurde abgemeldet.', 'flz_ibf_anmeldung' ),
			'ok_abmeldung'           => __( 'Ihre Anmeldung wurde abgemeldet.', 'flz_ibf_anmeldung' ),
			'not_found_abmeldung'    => __( 'Der Abmeldelink ist ungültig oder bereits verwendet.', 'flz_ibf_anmeldung' ),
			'already'                => __( 'Diese Anmeldung ist bereits abgemeldet.', 'flz_ibf_anmeldung' ),
			'nachruecker_vorgeschlagen' => __( 'Ihre Anmeldung wurde abgemeldet.', 'flz_ibf_anmeldung' ),
		);
		$text = $map[ $code ] ?? __( 'Ihre Anmeldung wurde verarbeitet.', 'flz_ibf_anmeldung' );
		if ( in_array( $code, array( 'ok', 'abgemeldet', 'ok_abmeldung', 'nachruecker_vorgeschlagen' ), true ) ) {
			return '<p class="flz-ibf-notice flz-ibf-notice-ok" role="status">' . esc_html( $text ) . '</p>';
		}
		return '<p class="flz-ibf-notice flz-ibf-notice-error" role="alert">' . esc_html( $text ) . '</p>';
	}

	/**
	 * Template rendern.
	 */
	public static function render_template( string $template, array $vars ): string {
		$file = FLZ_IBF_ANMELDUNG_DIR . 'templates/' . $template;
		if ( ! is_readable( $file ) ) {
			return '';
		}
		extract( $vars, EXTR_SKIP );
		ob_start();
		include $file;
		return (string) ob_get_clean();
	}
}
