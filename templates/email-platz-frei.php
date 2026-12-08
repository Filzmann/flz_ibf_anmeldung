<?php
/**
 * E-Mail: Info über frei gewordenen Platz an den vorgeschlagenen Nachrücker.
 * Noch keine Zusage — die Verwaltung prüft zuerst und bestätigt manuell.
 *
 * @var string $name
 * @var string $fortbildung
 * @var string $datum
 * @var string $ort
 * @var string $abmelde_link
 *
 * @package flz_ibf_anmeldung
 */

defined( 'ABSPATH' ) || exit;

echo "Hallo {$name},\n\n";
echo "es ist ein Platz in der Fortbildung „{$fortbildung}“ frei geworden. ";
echo "Sie stehen an erster Stelle der Warteliste und werden vorbehaltlich der Prüfung durch die Verwaltung bestätigt. ";
echo "Sie erhalten in Kürze eine verbindliche Zusage.\n\n";
if ( '' !== $datum ) {
	echo "Datum: {$datum}\n";
}
if ( '' !== $ort ) {
	echo "Ort: {$ort}\n";
}
echo "\nFalls Sie nicht teilnehmen können, melden Sie sich bitte über diesen Link ab:\n";
echo $abmelde_link . "\n";
