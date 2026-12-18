<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Tarification;

$tests = [
    'haute saison en juillet' =>
        Tarification::coefficientSaison('2027-07-15') === 1.50,

    'haute saison en août' =>
        Tarification::coefficientSaison('2027-08-15') === 1.50,

    'haute saison en décembre' =>
        Tarification::coefficientSaison('2027-12-20') === 1.50,

    'haute saison début janvier' =>
        Tarification::coefficientSaison('2027-01-05') === 1.50,

    'moyenne saison en mai' =>
        Tarification::coefficientSaison('2027-05-01') === 1.20,

    'moyenne saison en octobre' =>
        Tarification::coefficientSaison('2027-10-15') === 1.20,

    'basse saison en avril' =>
        Tarification::coefficientSaison('2027-04-15') === 1.00,

    'prix haute saison' =>
        Tarification::calculerPrixSaison(100000, '2027-08-01') === 150000,

    'prix moyenne saison' =>
        Tarification::calculerPrixSaison(100000, '2027-05-15') === 120000,

    'prix basse saison' =>
        Tarification::calculerPrixSaison(100000, '2027-04-15') === 100000,

    'détection haute saison' =>
        Tarification::estEnHauteSaison('2027-08-01') === true,

    'détection hors haute saison' =>
        Tarification::estEnHauteSaison('2027-05-15') === false,
];

$echecs = 0;

foreach ($tests as $nom => $resultat) {
    if ($resultat) {
        echo "OK : $nom\n";
    } else {
        echo "ECHEC : $nom\n";
        $echecs++;
    }
}

echo "\nTotal : " . count($tests) . " tests, $echecs échec(s).\n";

exit($echecs === 0 ? 0 : 1);
