<?php
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';
use Bungalows\Base;
use Bungalows\Disponibilite;
$db = Base::enMemoire();
$db->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Test', 4, 100000)");
$db->exec("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES (1, 'Client', 'client@exemple.mg', '2027-02-10', '2027-02-12', 2, 0, 'CONFIRMEE', 200000, 8000, 60000, '2027-01-01')");
$db->exec("INSERT INTO fermeture (id_bungalow, debut, fin, motif) VALUES (1, '2027-03-01', '2027-03-04', 'Travaux')");
$d = new Disponibilite($db);
$cas = [
    'adjacence' => $d->verifier(1, '2027-02-12', '2027-02-14')['disponible'] === true,
    'chevauchement' => $d->verifier(1, '2027-02-11', '2027-02-13')['disponible'] === false,
    'fermeture' => $d->verifier(1, '2027-03-02', '2027-03-03')['disponible'] === false,
    'ignorer réservation' => $d->verifier(1, '2027-02-11', '2027-02-13', 1)['disponible'] === true,
    'bungalow inconnu' => $d->verifier(99, '2027-02-12', '2027-02-14')['disponible'] === false,
];
foreach ($cas as $nom => $ok) echo ($ok ? 'OK' : 'ECHEC') . " : $nom\n";
exit(in_array(false, $cas, true) ? 1 : 0);
