<?php
/**
 * Anmeldeformular (offen bis Anmeldeschluss).
 *
 * @var array $fortbildung
 * @var string $action_url
 * @var string $nonce_action
 *
 * @package flz_ibf_anmeldung
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="flz-ibf-formular" data-fortbildung="<?php echo esc_attr( (string) $fortbildung['id'] ); ?>">
	<h3 class="flz-ibf-titel"><?php echo esc_html( $fortbildung['title'] ); ?></h3>
	<p class="flz-ibf-details">
		<?php if ( '' !== $fortbildung['datum'] ) : ?>
			<span class="flz-ibf-datum"><?php echo esc_html( $fortbildung['datum'] ); ?><?php echo '' !== $fortbildung['uhrzeit'] ? ' ' . esc_html( $fortbildung['uhrzeit'] ) . ' ' . esc_html__( 'Uhr', 'flz_ibf_anmeldung' ) : ''; ?></span>
		<?php endif; ?>
		<?php if ( '' !== $fortbildung['ort'] ) : ?>
			<span class="flz-ibf-ort"><?php echo esc_html( $fortbildung['ort'] ); ?></span>
		<?php endif; ?>
		<?php if ( '' !== $fortbildung['zielgruppe'] ) : ?>
			<span class="flz-ibf-zielgruppe"><?php echo esc_html( $fortbildung['zielgruppe'] ); ?></span>
		<?php endif; ?>
	</p>
	<?php if ( '' !== $fortbildung['anmeldeschluss'] ) : ?>
		<p class="flz-ibffrist"><strong><?php esc_html_e( 'Anmeldeschluss:', 'flz_ibf_anmeldung' ); ?></strong>
			<?php echo esc_html( $fortbildung['anmeldeschluss'] ); ?></p>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( $action_url ); ?>" class="flz-ibf-form" novalidate>
		<?php wp_nonce_field( $nonce_action ); ?>
		<input type="hidden" name="fortbildung_id" value="<?php echo esc_attr( (string) $fortbildung['id'] ); ?>" />
		<p class="flz-ibf-honeypot" aria-hidden="true">
			<label><?php esc_html_e( 'Bitte dieses Feld leer lassen', 'flz_ibf_anmeldung' ); ?>
				<input type="text" name="homepage" value="" tabindex="-1" autocomplete="off" />
			</label>
		</p>
		<p class="flz-ibf-field">
			<label for="flz-ibf-name"><?php esc_html_e( 'Name', 'flz_ibf_anmeldung' ); ?> <span class="required">*</span></label>
			<input type="text" id="flz-ibf-name" name="name" required maxlength="200" />
		</p>
		<p class="flz-ibf-field">
			<label for="flz-ibf-email"><?php esc_html_e( 'E-Mail', 'flz_ibf_anmeldung' ); ?> <span class="required">*</span></label>
			<input type="email" id="flz-ibf-email" name="email" required maxlength="254" />
		</p>
		<?php foreach ( $fortbildung['felder'] as $feld ) : ?>
			<?php $feld_id = 'flz-ibf-feld-' . $feld['key']; ?>
			<p class="flz-ibf-field flz-ibf-field-<?php echo esc_attr( $feld['type'] ); ?>">
				<?php if ( 'checkbox' === $feld['type'] ) : ?>
					<label for="<?php echo esc_attr( $feld_id ); ?>">
						<input type="checkbox" id="<?php echo esc_attr( $feld_id ); ?>" name="felder[<?php echo esc_attr( $feld['key'] ); ?>]" value="1" <?php echo $feld['pflicht'] ? 'required' : ''; ?> />
						<?php echo esc_html( $feld['label'] ); ?><?php echo $feld['pflicht'] ? ' <span class="required">*</span>' : ''; ?>
					</label>
				<?php elseif ( 'select' === $feld['type'] ) : ?>
					<label for="<?php echo esc_attr( $feld_id ); ?>"><?php echo esc_html( $feld['label'] ); ?><?php echo $feld['pflicht'] ? ' <span class="required">*</span>' : ''; ?></label>
					<select id="<?php echo esc_attr( $feld_id ); ?>" name="felder[<?php echo esc_attr( $feld['key'] ); ?>]" <?php echo $feld['pflicht'] ? 'required' : ''; ?>>
						<option value=""><?php esc_html_e( 'Bitte wählen …', 'flz_ibf_anmeldung' ); ?></option>
						<?php foreach ( $feld['options'] as $option ) : ?>
							<option value="<?php echo esc_attr( $option ); ?>"><?php echo esc_html( $option ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<label for="<?php echo esc_attr( $feld_id ); ?>"><?php echo esc_html( $feld['label'] ); ?><?php echo $feld['pflicht'] ? ' <span class="required">*</span>' : ''; ?></label>
					<input type="text" id="<?php echo esc_attr( $feld_id ); ?>" name="felder[<?php echo esc_attr( $feld['key'] ); ?>]" maxlength="500" <?php echo $feld['pflicht'] ? 'required' : ''; ?> />
				<?php endif; ?>
			</p>
		<?php endforeach; ?>
		<p class="flz-ibf-field">
			<button type="submit" class="flz-ibf-submit"><?php esc_html_e( 'Anmelden', 'flz_ibf_anmeldung' ); ?></button>
		</p>
		<p class="flz-ibf-hinweis"><?php esc_html_e( 'Hinweis: Die Zusage erfolgt erst nach dem Anmeldeschluss durch die Verwaltung.', 'flz_ibf_anmeldung' ); ?></p>
	</form>
</div>
