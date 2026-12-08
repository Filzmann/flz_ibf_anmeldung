<?php
/**
 * Meta-Box: Fortbildungsfelder inkl. konfigurierbarer Anmeldefelder.
 *
 * @var array $fortbildung
 *
 * @package flz_ibf_anmeldung
 */

defined( 'ABSPATH' ) || exit;

$felder = $fortbildung['felder'] ?? array();
if ( array() === $felder ) {
	$felder = array( array( 'key' => '', 'label' => '', 'type' => 'text', 'options' => array(), 'pflicht' => false ) );
}
?>
<div class="flz-ibf-meta">
	<p>
		<label for="flz-ibf-datum"><?php esc_html_e( 'Datum', 'flz_ibf_anmeldung' ); ?></label>
		<input type="date" id="flz-ibf-datum" name="flz_ibf_meta[datum]" value="<?php echo esc_attr( $fortbildung['datum'] ?? '' ); ?>" />
		<label for="flz-ibf-uhrzeit"><?php esc_html_e( 'Uhrzeit', 'flz_ibf_anmeldung' ); ?></label>
		<input type="time" id="flz-ibf-uhrzeit" name="flz_ibf_meta[uhrzeit]" value="<?php echo esc_attr( $fortbildung['uhrzeit'] ?? '' ); ?>" />
	</p>
	<p>
		<label for="flz-ibf-ort"><?php esc_html_e( 'Ort', 'flz_ibf_anmeldung' ); ?></label>
		<input type="text" id="flz-ibf-ort" name="flz_ibf_meta[ort]" value="<?php echo esc_attr( $fortbildung['ort'] ?? '' ); ?>" class="widefat" />
	</p>
	<p>
		<label for="flz-ibf-zielgruppe"><?php esc_html_e( 'Zielgruppe', 'flz_ibf_anmeldung' ); ?></label>
		<input type="text" id="flz-ibf-zielgruppe" name="flz_ibf_meta[zielgruppe]" value="<?php echo esc_attr( $fortbildung['zielgruppe'] ?? '' ); ?>" class="widefat" />
	</p>
	<p>
		<label for="flz-ibf-anmeldeschluss"><?php esc_html_e( 'Anmeldeschluss', 'flz_ibf_anmeldung' ); ?></label>
		<input type="date" id="flz-ibf-anmeldeschluss" name="flz_ibf_meta[anmeldeschluss]" value="<?php echo esc_attr( $fortbildung['anmeldeschluss'] ?? '' ); ?>" />
		<span class="description"><?php esc_html_e( 'Das Formular schließt automatisch nach diesem Tag. Leer = kein Anmeldeschluss.', 'flz_ibf_anmeldung' ); ?></span>
	</p>
	<p>
		<label for="flz-ibf-kapazitaet"><?php esc_html_e( 'Kapazität (Plätze)', 'flz_ibf_anmeldung' ); ?></label>
		<input type="number" id="flz-ibf-kapazitaet" name="flz_ibf_meta[kapazitaet]" min="0" step="1" value="<?php echo esc_attr( (string) ( $fortbildung['kapazitaet'] ?? 0 ) ); ?>" />
		<span class="description"><?php esc_html_e( '0 = unbegrenzt. Beim Anmelden wird kein Platzlimit durchgesetzt; die Kapazität begrenzt nur Bestätigungen im Auswahlmodus.', 'flz_ibf_anmeldung' ); ?></span>
	</p>
	<p>
		<label for="flz-ibf-sichtbar">
			<input type="checkbox" id="flz-ibf-sichtbar" name="flz_ibf_meta[sichtbar]" value="1" <?php checked( ! empty( $fortbildung['sichtbar'] ) ); ?> />
			<?php esc_html_e( 'Sichtbar (Anmeldeformular öffentlich anzeigen)', 'flz_ibf_anmeldung' ); ?>
		</label>
	</p>

	<fieldset class="flz-ibf-felder">
		<legend><?php esc_html_e( 'Anmeldefelder (frei konfigurierbar)', 'flz_ibf_anmeldung' ); ?></legend>
		<table class="widefat flz-ibf-felder-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Bezeichnung', 'flz_ibf_anmeldung' ); ?></th>
					<th><?php esc_html_e( 'Typ', 'flz_ibf_anmeldung' ); ?></th>
					<th><?php esc_html_e( 'Optionen (je Zeile, nur Auswahl)', 'flz_ibf_anmeldung' ); ?></th>
					<th><?php esc_html_e( 'Pflicht', 'flz_ibf_anmeldung' ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody id="flz-ibf-felder-rows">
				<?php foreach ( $felder as $i => $feld ) : ?>
					<tr class="flz-ibf-feld-row">
						<td>
							<label class="screen-reader-text" for="flz-ibf-label-<?php echo esc_attr( (string) $i ); ?>"><?php esc_html_e( 'Bezeichnung', 'flz_ibf_anmeldung' ); ?></label>
							<input type="text" id="flz-ibf-label-<?php echo esc_attr( (string) $i ); ?>" name="flz_ibf_meta[felder][<?php echo esc_attr( (string) $i ); ?>][label]" value="<?php echo esc_attr( $feld['label'] ); ?>" />
							<input type="hidden" name="flz_ibf_meta[felder][<?php echo esc_attr( (string) $i ); ?>][key]" value="<?php echo esc_attr( $feld['key'] ); ?>" />
						</td>
						<td>
							<label class="screen-reader-text" for="flz-ibf-type-<?php echo esc_attr( (string) $i ); ?>"><?php esc_html_e( 'Typ', 'flz_ibf_anmeldung' ); ?></label>
							<select id="flz-ibf-type-<?php echo esc_attr( (string) $i ); ?>" name="flz_ibf_meta[felder][<?php echo esc_attr( (string) $i ); ?>][type]" class="flz-ibf-feld-type">
								<?php foreach ( array( 'text' => __( 'Text', 'flz_ibf_anmeldung' ), 'select' => __( 'Auswahl', 'flz_ibf_anmeldung' ), 'checkbox' => __( 'Checkbox', 'flz_ibf_anmeldung' ) ) as $type => $type_label ) : ?>
									<option value="<?php echo esc_attr( $type ); ?>" <?php selected( $feld['type'], $type ); ?>><?php echo esc_html( $type_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
						<td>
							<label class="screen-reader-text" for="flz-ibf-options-<?php echo esc_attr( (string) $i ); ?>"><?php esc_html_e( 'Optionen', 'flz_ibf_anmeldung' ); ?></label>
							<textarea id="flz-ibf-options-<?php echo esc_attr( (string) $i ); ?>" name="flz_ibf_meta[felder][<?php echo esc_attr( (string) $i ); ?>][options]" rows="2" class="flz-ibf-feld-options" <?php echo 'select' === $feld['type'] ? '' : 'style="display:none"'; ?>><?php echo esc_textarea( implode( "\n", $feld['options'] ) ); ?></textarea>
						</td>
						<td>
							<label class="screen-reader-text" for="flz-ibf-pflicht-<?php echo esc_attr( (string) $i ); ?>"><?php esc_html_e( 'Pflichtfeld', 'flz_ibf_anmeldung' ); ?></label>
							<input type="checkbox" id="flz-ibf-pflicht-<?php echo esc_attr( (string) $i ); ?>" name="flz_ibf_meta[felder][<?php echo esc_attr( (string) $i ); ?>][pflicht]" value="1" <?php checked( ! empty( $feld['pflicht'] ) ); ?> />
						</td>
						<td>
							<button type="button" class="button flz-ibf-feld-remove"><?php esc_html_e( 'Entfernen', 'flz_ibf_anmeldung' ); ?></button>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><button type="button" class="button" id="flz-ibf-feld-add"><?php esc_html_e( 'Anmeldefeld hinzufügen', 'flz_ibf_anmeldung' ); ?></button></p>
	</fieldset>
</div>
