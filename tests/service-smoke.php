<?php
/**
 * Smoke-Tests für Service-Flows: Anmeldung, Dubletten, Stichtag, Kapazität,
 * Statusübergänge, Nachrücker, Token-Abmeldung, CSV und Sicherheitsgrenzen.
 *
 * @package flz_ibf_anmeldung
 */

require __DIR__ . '/bootstrap-stubs.php';

foreach ( array( 'class-flz-ibf-logic.php', 'class-flz-ibf-store.php', 'class-flz-ibf-mailer.php', 'class-flz-ibf-service.php', 'class-flz-ibf-csv.php' ) as $f ) {
	require dirname( __DIR__ ) . '/includes/' . $f;
}

use function twp_assert as ok;

$missing = array();
foreach ( array( 'Flz_Ibf_Store', 'Flz_Ibf_Service', 'Flz_Ibf_Mailer', 'Flz_Ibf_Csv' ) as $c ) {
	if ( ! class_exists( $c ) ) { $missing[] = $c; }
}
if ( $missing ) {
	fwrite( STDERR, 'RED: fehlende Klassen: ' . implode( ', ', $missing ) . "\n" );
	exit( 1 );
}

function make_fortbildung( array $overrides = array() ): int {
	$id = wp_insert_post( array( 'post_type' => 'ibf_fortbildung', 'post_status' => 'publish', 'post_title' => 'Test-Fortbildung' ) );
	Flz_Ibf_Store::save_fortbildung( $id, array_merge( array(
		'datum'           => '2027-01-15',
		'uhrzeit'         => '14:00',
		'ort'             => 'Raum 101',
		'zielgruppe'      => 'Lehrkräfte',
		'anmeldeschluss'  => '2026-12-20',
		'kapazitaet'      => 2,
		'sichtbar'        => true,
		'felder'          => array(
			array( 'label' => 'Organisationseinheit', 'type' => 'select', 'options' => "Leitung\nSekretariat", 'pflicht' => true ),
		),
	), $overrides ) );
	return $id;
}

/* --- Anmeldung happy path + Eingangsbestätigung --- */
twp_test( 'Anmeldung legt Datensatz an und sendet Eingangsbestätigung', function () {
	twp_reset();
	$fb = make_fortbildung();
	$r  = Flz_Ibf_Service::submit( array(
		'fortbildung_id' => $fb,
		'name'           => 'Anna Beispiel',
		'email'          => 'Anna@Schule.de',
		'felder'         => array( 'organisationseinheit' => 'Leitung' ),
	) );
	ok( $r['ok'], 'submit ok: ' . json_encode( $r ) );
	ok( 'ok' === $r['code'], 'code ok' );
	$an = Flz_Ibf_Store::get_anmeldungen( $fb );
	ok( 1 === count( $an ), 'genau eine Anmeldung' );
	ok( Flz_Ibf_Logic::STATUS_ANGEMELDET === $an[0]['status'], 'Status angemeldet' );
	ok( 'anna@schule.de' === $an[0]['email'], 'E-Mail normalisiert' );
	ok( 'Leitung' === $an[0]['felder']['organisationseinheit'], 'Zusatzfeld gespeichert' );
	ok( '' !== $an[0]['token'], 'Token vergeben' );
	ok( 1 === count( $GLOBALS['twp']['mails'] ), 'eine Mail raus' );
	$mail = $GLOBALS['twp']['mails'][0];
	ok( 'anna@schule.de' === $mail['to'], 'Mail an Anmeldende' );
	ok( false !== mb_strpos( $mail['message'], 'Anmeldeschluss' ), 'Hinweis: Zusage erst nach Anmeldeschluss' );
	ok( false !== mb_strpos( $mail['message'], $an[0]['token'] ), 'Abmeldelink mit Token in der Mail' );
} );

/* --- Dublette --- */
twp_test( 'Doppelte Anmeldung gleicher E-Mail pro Fortbildung wird abgelehnt', function () {
	twp_reset();
	$fb = make_fortbildung();
	Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'A', 'email' => 'a@schule.de', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
	$r = Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'A2', 'email' => 'A@Schule.DE', 'felder' => array( 'organisationseinheit' => 'Sekretariat' ) ) );
	ok( ! $r['ok'] && 'duplicate' === $r['code'], 'Dublette abgelehnt (case-insensitive)' );
	ok( 1 === count( Flz_Ibf_Store::get_anmeldungen( $fb ) ), 'kein zweiter Datensatz' );
	ok( 1 === count( $GLOBALS['twp']['mails'] ), 'keine zweite Mail' );
	// gleiche E-Mail an anderer Fortbildung ist erlaubt
	$fb2 = make_fortbildung();
	$r2  = Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb2, 'name' => 'A', 'email' => 'a@schule.de', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
	ok( $r2['ok'], 'andere Fortbildung darf gleiche E-Mail haben' );
} );

/* --- Abgemeldet erlaubt erneute Anmeldung --- */
twp_test( 'Nach Abmeldung ist dieselbe E-Mail erneut anmeldbar', function () {
	twp_reset();
	$fb = make_fortbildung();
	Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'A', 'email' => 'a@schule.de', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
	$id = Flz_Ibf_Store::get_anmeldungen( $fb )[0]['id'];
	Flz_Ibf_Service::set_status( $id, Flz_Ibf_Logic::STATUS_ABGEMELDET );
	$r = Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'A', 'email' => 'a@schule.de', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
	ok( $r['ok'], 'Re-Anmeldung nach Abmeldung erlaubt' );
} );

/* --- Stichtag serverseitig --- */
twp_test( 'Nach Anmeldeschluss wird serverseitig abgelehnt (kein Platzlimit davor)', function () {
	twp_reset();
	$GLOBALS['twp']['today'] = '2026-12-21'; // nach Schluss 2026-12-20
	$fb = make_fortbildung();
	$r  = Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'A', 'email' => 'a@schule.de', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
	ok( ! $r['ok'] && 'closed' === $r['code'], 'nach Schluss abgelehnt' );
	ok( 0 === count( Flz_Ibf_Store::get_anmeldungen( $fb ) ), 'kein Datensatz nach Schluss' );
	$GLOBALS['twp']['today'] = '2026-12-10';
	// Kapazität 2, aber 3 Anmeldungen werden angenommen (kein Platzlimit)
	$fb2 = make_fortbildung();
	foreach ( array( 'a@x.de', 'b@x.de', 'c@x.de' ) as $mail ) {
		$rr = Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb2, 'name' => 'N', 'email' => $mail, 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
		ok( $rr['ok'], "Anmeldung $mail trotz voller Kapazität ok" );
	}
	ok( 3 === count( Flz_Ibf_Store::get_anmeldungen( $fb2 ) ), 'alle 3 Anmeldungen liegen vor' );
} );

/* --- Pflichtfelder / Validierung --- */
twp_test( 'Pflichtfelder Name/E-Mail und Zusatzfeld werden serverseitig geprüft', function () {
	twp_reset();
	$fb = make_fortbildung();
	ok( ! Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => '', 'email' => 'a@x.de', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) )['ok'], 'Name leer abgelehnt' );
	ok( ! Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'A', 'email' => 'kaputt', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) )['ok'], 'E-Mail ungültig abgelehnt' );
	$r = Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'A', 'email' => 'a@x.de', 'felder' => array( 'organisationseinheit' => 'Geheim' ) ) );
	ok( ! $r['ok'] && 'invalid' === $r['code'], 'Select-Wert außerhalb der Optionen abgelehnt' );
	ok( 0 === count( $GLOBALS['twp']['mails'] ), 'bei Fehlern keine Mail' );
} );

/* --- Auswahlmodus: Kapazität bei Bestätigung --- */
twp_test( 'Bestätigen bis Kapazität, dann Ablehnung; Warteliste per Status', function () {
	twp_reset();
	$fb = make_fortbildung(); // Kapazität 2
	$ids = array();
	foreach ( array( 'a@x.de', 'b@x.de', 'c@x.de' ) as $mail ) {
		Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'N', 'email' => $mail, 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
	}
	foreach ( Flz_Ibf_Store::get_anmeldungen( $fb ) as $an ) { $ids[ $an['email'] ] = $an['id']; }
	$r1 = Flz_Ibf_Service::set_status( $ids['a@x.de'], Flz_Ibf_Logic::STATUS_BESTAETIGT );
	ok( $r1['ok'], 'erste Bestätigung ok' );
	$r2 = Flz_Ibf_Service::set_status( $ids['b@x.de'], Flz_Ibf_Logic::STATUS_BESTAETIGT );
	ok( $r2['ok'], 'zweite Bestätigung ok (Kapazität 2)' );
	$r3 = Flz_Ibf_Service::set_status( $ids['c@x.de'], Flz_Ibf_Logic::STATUS_BESTAETIGT );
	ok( ! $r3['ok'] && 'kapazitaet_erreicht' === $r3['code'], 'dritte Bestätigung abgelehnt: Kapazität erreicht' );
	ok( Flz_Ibf_Logic::STATUS_ANGEMELDET === Flz_Ibf_Store::get_anmeldung( $ids['c@x.de'] )['status'], 'Status bleibt angemeldet' );
	$rw = Flz_Ibf_Service::set_status( $ids['c@x.de'], Flz_Ibf_Logic::STATUS_WARTELISTE );
	ok( $rw['ok'], 'auf Warteliste setzbar' );
	// Zusage-Mails nur für bestätigte
	$zusagen = array_filter( $GLOBALS['twp']['mails'], static function ( $m ) { return false !== mb_strpos( $m['subject'], 'Zusage' ); } );
	ok( 2 === count( $zusagen ), 'genau zwei Zusage-Mails' );
} );

/* --- Nachrücker bei Abmeldung einer bestätigten Person --- */
twp_test( 'Abmeldung einer bestätigten Person schlägt älteste Warteliste vor + Info-Mail', function () {
	twp_reset();
	$fb = make_fortbildung(); // Kapazität 1
	Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'A', 'email' => 'a@x.de', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
	Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'B', 'email' => 'b@x.de', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
	Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'C', 'email' => 'c@x.de', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
	$an = Flz_Ibf_Store::get_anmeldungen( $fb );
	$ids = array();
	foreach ( $an as $a ) { $ids[ $a['email'] ] = $a['id']; }
	Flz_Ibf_Service::set_status( $ids['a@x.de'], Flz_Ibf_Logic::STATUS_BESTAETIGT );
	Flz_Ibf_Service::set_status( $ids['b@x.de'], Flz_Ibf_Logic::STATUS_WARTELISTE );
	Flz_Ibf_Service::set_status( $ids['c@x.de'], Flz_Ibf_Logic::STATUS_WARTELISTE );
	$GLOBALS['twp']['mails'] = array();
	$r = Flz_Ibf_Service::set_status( $ids['a@x.de'], Flz_Ibf_Logic::STATUS_ABGEMELDET );
	ok( $r['ok'], 'Abmeldung ok' );
	ok( 'nachruecker_vorgeschlagen' === $r['code'], 'Nachrücker vorgeschlagen' );
	// älteste Warteliste ist b@x.de (zuerst angelegt)
	$nach = Flz_Ibf_Store::get_anmeldung( $ids['b@x.de'] );
	ok( '' !== (string) $nach['nachrueck'], 'Nachrücker-Flag gesetzt' );
	ok( Flz_Ibf_Logic::STATUS_WARTELISTE === $nach['status'], 'Status bleibt warteliste (keine Auto-Bestätigung)' );
	ok( 1 === count( $GLOBALS['twp']['mails'] ), 'genau eine Info-Mail' );
	ok( 'b@x.de' === $GLOBALS['twp']['mails'][0]['to'], 'Info-Mail an Nachrücker' );
	ok( false !== mb_strpos( $GLOBALS['twp']['mails'][0]['message'], 'Platz' ), 'Mail informiert über freien Platz' );
	// Verwaltung bestätigt Nachrücker manuell → Zusage
	$GLOBALS['twp']['mails'] = array();
	$rb = Flz_Ibf_Service::set_status( $ids['b@x.de'], Flz_Ibf_Logic::STATUS_BESTAETIGT );
	ok( $rb['ok'], 'Nachrücker manuell bestätigbar (Platz frei)' );
	ok( 1 === count( $GLOBALS['twp']['mails'] ) && false !== mb_strpos( $GLOBALS['twp']['mails'][0]['subject'], 'Zusage' ), 'Zusage-Mail nach manueller Bestätigung' );
} );

/* --- Token-Abmeldung (Self-Service) --- */
twp_test( 'Token-Abmeldung setzt Status abgemeldet; ungültiger Token ändert nichts', function () {
	twp_reset();
	$fb = make_fortbildung();
	Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'A', 'email' => 'a@x.de', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
	$an = Flz_Ibf_Store::get_anmeldungen( $fb )[0];
	$r = Flz_Ibf_Service::abmelden_by_token( 'falsch' . $an['token'] );
	ok( ! $r['ok'] && 'not_found' === $r['code'], 'manipulierter Token abgelehnt' );
	ok( Flz_Ibf_Logic::STATUS_ANGEMELDET === Flz_Ibf_Store::get_anmeldung( $an['id'] )['status'], 'Status unverändert' );
	$r2 = Flz_Ibf_Service::abmelden_by_token( $an['token'] );
	ok( $r2['ok'], 'gültiger Token ok' );
	ok( Flz_Ibf_Logic::STATUS_ABGEMELDET === Flz_Ibf_Store::get_anmeldung( $an['id'] )['status'], 'Status abgemeldet' );
	$r3 = Flz_Ibf_Service::abmelden_by_token( $an['token'] );
	ok( ! $r3['ok'] && 'already' === $r3['code'], 'erneute Abmeldung abgelehnt' );
} );

/* --- CSV-Export --- */
twp_test( 'CSV-Export enthält alle Anmeldungen und Zusatzfelder', function () {
	twp_reset();
	$fb = make_fortbildung();
	Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'Müller; Anna', 'email' => 'a@x.de', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
	Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'B', 'email' => 'b@x.de', 'felder' => array( 'organisationseinheit' => 'Sekretariat' ) ) );
	$csv = Flz_Ibf_Service::csv_export( $fb );
	ok( 0 === strpos( $csv, "\xEF\xBB\xBF" ), 'UTF-8-BOM für Excel' );
	ok( false !== strpos( $csv, 'Organisationseinheit' ), 'Spalte für Zusatzfeld vorhanden' );
	ok( false !== strpos( $csv, '"Müller; Anna"' ), 'Name mit Semikolon gequotet' );
	ok( 3 === substr_count( $csv, "\n" ), 'Header + 2 Datenzeilen' );
	ok( false !== strpos( $csv, 'angemeldet' ), 'Status-Spalte befüllt' );
	// Token darf nicht im Export landen
	$an = Flz_Ibf_Store::get_anmeldungen( $fb )[0];
	ok( false === strpos( $csv, $an['token'] ), 'Abmeldetoken ist nicht im CSV' );
} );

/* --- Abfragen: Filter/Sortierung --- */
twp_test( 'Anmeldungsliste filtert nach Status und Zusatzfeld, sortiert nach Priorität', function () {
	twp_reset();
	$fb = make_fortbildung();
	foreach ( array( 'a@x.de' => 'Leitung', 'b@x.de' => 'Sekretariat', 'c@x.de' => 'Leitung' ) as $mail => $oe ) {
		Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'N', 'email' => $mail, 'felder' => array( 'organisationseinheit' => $oe ) ) );
	}
	$an = Flz_Ibf_Store::get_anmeldungen( $fb );
	$ids = array();
	foreach ( $an as $a ) { $ids[ $a['email'] ] = $a['id']; }
	Flz_Ibf_Store::update_anmeldung_meta( $ids['b@x.de'], Flz_Ibf_Store::META_PRIORITY, 7 );
	Flz_Ibf_Service::set_status( $ids['c@x.de'], Flz_Ibf_Logic::STATUS_WARTELISTE );
	$res = Flz_Ibf_Store::query_anmeldungen( $fb, array( 'status' => 'warteliste' ) );
	ok( 1 === $res['total'] && 'c@x.de' === $res['items'][0]['email'], 'Filter nach Status' );
	$res2 = Flz_Ibf_Store::query_anmeldungen( $fb, array( 'feld' => array( 'organisationseinheit' => 'Leitung' ) ) );
	ok( 2 === $res2['total'], 'Filter nach Zusatzfeld' );
	$wl = Flz_Ibf_Store::get_warteliste( $fb );
	ok( 1 === count( $wl ), 'Warteliste enthält c@x.de' );
	$counts = Flz_Ibf_Store::counts( $fb );
	ok( 2 === $counts['angemeldet'] && 1 === $counts['warteliste'], 'Counts pro Status' );
} );

/* --- Regression: Anmeldungen ohne einzelne Meta-Zeilen dürfen nicht verschwinden --- */
twp_test( 'Anmeldung ohne Notiz-Meta (Altbestand) bleibt in Liste, Filter und Sortierung sichtbar', function () {
	twp_reset();
	$fb = make_fortbildung();
	Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'Alt', 'email' => 'alt@x.de', 'felder' => array( 'organisationseinheit' => 'Leitung' ) ) );
	Flz_Ibf_Service::submit( array( 'fortbildung_id' => $fb, 'name' => 'Neu', 'email' => 'neu@x.de', 'felder' => array( 'organisationseinheit' => 'Sekretariat' ) ) );
	$alt = null;
	foreach ( Flz_Ibf_Store::get_anmeldungen( $fb ) as $a ) {
		if ( 'alt@x.de' === $a['email'] ) { $alt = $a; }
	}
	// Altbestand aus der Zeit vor dem Notiz-Feature: Meta-Zeile fehlt komplett.
	delete_post_meta( $alt['id'], Flz_Ibf_Store::META_NOTIZ );
	Flz_Ibf_Service::set_status( $alt['id'], Flz_Ibf_Logic::STATUS_WARTELISTE );

	$res = Flz_Ibf_Store::query_anmeldungen( $fb, array( 'status' => 'warteliste' ) );
	ok( 1 === $res['total'] && 'alt@x.de' === $res['items'][0]['email'], 'Warteliste zeigt Anmeldung ohne Notiz-Meta' );
	$all = Flz_Ibf_Store::query_anmeldungen( $fb, array( 'per_page' => -1 ) );
	ok( 2 === $all['total'], 'Alle-Ansicht enthält beide Anmeldungen trotz fehlender Meta-Zeile' );
	$counts = Flz_Ibf_Store::counts( $fb );
	ok( $counts['warteliste'] === $res['total'] && $counts['angemeldet'] + $counts['warteliste'] === $all['total'], 'Counts und Listen konsistent' );
	$sorted = Flz_Ibf_Store::query_anmeldungen( $fb, array( 'orderby' => 'notiz', 'order' => 'ASC', 'per_page' => -1 ) );
	ok( 2 === $sorted['total'], 'Sortierung nach Notiz schließt fehlende Meta nicht aus' );
	$sorted2 = Flz_Ibf_Store::query_anmeldungen( $fb, array( 'orderby_feld' => 'organisationseinheit', 'per_page' => -1 ) );
	ok( 2 === $sorted2['total'], 'Sortierung nach Zusatzfeld schließt fehlende Meta nicht aus' );
	$wl = Flz_Ibf_Store::get_warteliste( $fb );
	ok( 1 === count( $wl ) && 'alt@x.de' === $wl[0]['email'], 'Warteliste (Nachrücker-Reihenfolge) enthält Alt-Anmeldung' );
} );

echo "service-smoke: OK\n";
