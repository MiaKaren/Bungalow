<?php
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';
use Bungalows\Base;
use Bungalows\CalculDevis;
$db = Base::enMemoire();
$db->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Test', 4, 100000)");
$calcul = new CalculDevis($db, fn (int $base, string $date): int => $base, fn (string $date): bool => false);
$demande = ['id_bungalow'=>1,'email'=>'inconnu@exemple.mg','arrivee'=>'2027-04-01','depart'=>'2027-04-08','adultes'=>2];
$d = $calcul->calculer($demande, '2027-01-01');
$cas = [
    '7 nuits' => $d['nuits'] === 7,
    'sous-total' => $d['sous_total'] === 700000,
    'remise 10 pour cent' => $d['pourcentage_remise'] === 10,
    'net' => $d['net'] === 630000,
    'taxe 7 nuits' => $d['taxe'] === 28000,
    'acompte' => $d['acompte'] === 189000,
];
foreach ($cas as $nom => $ok) echo ($ok ? 'OK' : 'ECHEC') . " : $nom\n";
exit(in_array(false, $cas, true) ? 1 : 0);
