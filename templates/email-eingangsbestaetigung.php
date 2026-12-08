<?php
/**
 * E-Mail: Eingangsbestätigung nach Anmeldung.
 *
 * @var string $name
 * @var string $fortbildung
 * @var string $datum
 * @var string $uhrzeit
 * @var string $ort
 * @var string $anmeldeschluss
 * @var string $abmelde_link
 *
 * @package flz_ibf_anmeldung
 */

defined( 'ABSPATH' ) || exit;

echo "Hallo {$name},\n\n";
echo "vielen Dank für Ihre Anmeldung zur Fortbildung „{$fortbildung}“.\n\n";
if ( '' !== $datum ) {
	echo "Datum: {$datum}" . ( '' !== $uhrzeit ? " um {$uhrzeit} Uhr" : '' ) . "\n";
}
if ( '' !== $ort ) {
	echo "Ort: {$ort}\n";
}
echo "\nWichtiger Hinweis: Diese E-Mail ist nur eine Eingangsbestätigung. ";
echo "Die verbindliche Zusage erfolgt erst nach dem Anmeldeschluss";
if ( '' !== $anmeldeschluss ) {
	echo " ({$anmeldeschluss})";
}
echo " durch die Fortbildungsverwaltung.\n\n";
echo "Falls Sie nicht teilnehmen können, melden Sie sich bitte über diesen Link ab:\n";
echo $abmelde_link . "\n";
