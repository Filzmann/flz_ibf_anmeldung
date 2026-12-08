<?php
/**
 * E-Mail: Wartelisten-Info.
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
echo "Ihre Anmeldung zur Fortbildung „{$fortbildung}“ steht derzeit auf der Warteliste, ";
echo "da die Kapazität bereits erreicht ist. Sollte ein Platz frei werden, informieren wir Sie.\n\n";
if ( '' !== $datum ) {
	echo "Datum: {$datum}\n";
}
if ( '' !== $ort ) {
	echo "Ort: {$ort}\n";
}
echo "\nSie können Ihre Anmeldung jederzeit über diesen Link zurückziehen:\n";
echo $abmelde_link . "\n";
