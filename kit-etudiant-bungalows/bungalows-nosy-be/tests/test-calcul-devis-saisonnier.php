<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\CalculDevis;
use Bungalows\Tarification;

$db = Base::enMemoire();

$db->exec("
    INSERT INTO bungalow (id, nom, capacite, prix_base)
    VALUES (1, 'Bungalow Test', 4, 100000)
");

$calcul = new CalculDevis(
    $db,
    fn (int $base, string $date): int =>
        Tarification::calculerPrixNuit($base, $date),
    fn (string $date): bool =>
        Tarification::estEnHauteSaison($date)
);

$demande = [
    'id_bungalow' => 1,
    'email' => 'client@exemple.mg',
    'arrivee' => '2027-07-14',
    'depart' => '2027-07-16',
    'adultes' => 2,
];

$devis = $calcul->calculer($demande, '2027-01-01');

$tests = [
    'nombre de nuits' =>
        $devis['nuits'] === 2,

    'prix de la nuit du 14 juillet' =>
        $devis['detail'][0]['prix'] === 120000,

    'prix de la nuit du 15 juillet' =>
        $devis['detail'][1]['prix'] === 150000,

    'sous-total saisonnier' =>
        $devis['sous_total'] === 270000,

    'détection de la haute saison' =>
        $devis['detail'][1]['haute_saison'] === true,

    'absence de remise fidélité en haute saison' =>
        $devis['pourcentage_remise'] === 0,

    'majoration du vendredi en haute saison' =>
        Tarification::calculerPrixNuit(100000, '2027-07-16') === 180000,

    'majoration du samedi en haute saison' =>
        Tarification::calculerPrixNuit(100000, '2027-07-17') === 180000,

    'absence de majoration le dimanche en haute saison' =>
        Tarification::calculerPrixNuit(100000, '2027-07-18') === 150000,

    'taxe de séjour' =>
        $devis['taxe'] === 8000,

    'total du devis' =>
        $devis['total'] === 278000,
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
