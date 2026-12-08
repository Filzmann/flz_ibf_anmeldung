<?php
/**
 * E-Mail: Zusage nach Bestätigung durch die Verwaltung.
 *
 * @var string $name
 * @var string $fortbildung
 * @var string $datum
 * @var string $uhrzeit
 * @var string $ort
 * @var string $abmelde_link
 *
 * @package flz_ibf_anmeldung
 */

defined( 'ABSPATH' ) || exit;

echo "Hallo {$name},\n\n";
echo "Ihre Anmeldung zur Fortbildung „{$fortbildung}“ wurde bestätigt. Wir freuen uns auf Sie!\n\n";
if ( '' !== $datum ) {
	echo "Datum: {$datum}" . ( '' !== $uhrzeit ? " um {$uhrzeit} Uhr" : '' ) . "\n";
}
if ( '' !== $ort ) {
	echo "Ort: {$ort}\n";
}
echo "\nFalls Sie doch nicht teilnehmen können, melden Sie sich bitte über diesen Link ab:\n";
echo $abmelde_link . "\n";
