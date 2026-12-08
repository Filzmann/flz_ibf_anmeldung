<?php
/**
 * Einstellungsseite: Absender für E-Mails.
 *
 * @var string $sender_name
 * @var string $sender_email
 * @var string $form_action
 *
 * @package flz_ibf_anmeldung
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap">
	<h1><?php esc_html_e( 'IBF-Einstellungen', 'flz_ibf_anmeldung' ); ?></h1>
	<form method="post" action="<?php echo esc_url( $form_action ); ?>">
		<input type="hidden" name="flz_ibf_settings_save" value="1" />
		<?php wp_nonce_field( Flz_Ibf_Settings::NONCE_SAVE, '_wpnonce_save' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="flz_ibf_absender_name"><?php esc_html_e( 'Absender-Name für E-Mails', 'flz_ibf_anmeldung' ); ?></label></th>
				<td><input type="text" id="flz_ibf_absender_name" name="<?php echo esc_attr( Flz_Ibf_Mailer::OPTION_SENDER_NAME ); ?>" value="<?php echo esc_attr( $sender_name ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="flz_ibf_absender_email"><?php esc_html_e( 'Absender-E-Mail für E-Mails', 'flz_ibf_anmeldung' ); ?></label></th>
				<td><input type="email" id="flz_ibf_absender_email" name="<?php echo esc_attr( Flz_Ibf_Mailer::OPTION_SENDER_EMAIL ); ?>" value="<?php echo esc_attr( $sender_email ); ?>" class="regular-text" /></td>
			</tr>
		</table>
		<?php submit_button( __( 'Einstellungen speichern', 'flz_ibf_anmeldung' ) ); ?>
	</form>
</div>
