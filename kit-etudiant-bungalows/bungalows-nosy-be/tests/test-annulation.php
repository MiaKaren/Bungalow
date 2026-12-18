<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\CalculDevis;
use Bungalows\Disponibilite;
use Bungalows\Reservation;
use Bungalows\Annulation;

$db = Base::enMemoire();

$db->exec("
    INSERT INTO bungalow (id, nom, capacite, prix_base)
    VALUES
    (1, 'Bungalow Test 1', 4, 100000),
    (2, 'Bungalow Test 2', 4, 100000),
    (3, 'Bungalow Test 3', 4, 100000)
");

$db->exec("
    INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
     statut, net, taxe, verse, cree_le)
    VALUES
    (1, 'Client 1', 'client1@test.mg', '2027-04-20', '2027-04-25',
     2, 0, 'CONFIRMEE', 100000, 4000, 30000, '2027-01-01'),

    (2, 'Client 2', 'client2@test.mg', '2027-04-20', '2027-04-25',
     2, 0, 'CONFIRMEE', 100000, 4000, 30000, '2027-01-01'),

    (3, 'Client 3', 'client3@test.mg', '2027-04-20', '2027-04-25',
     2, 0, 'CONFIRMEE', 100000, 4000, 30000, '2027-01-01')
");

$disponibilite = new Disponibilite($db);

$calcul = new CalculDevis(
    $db,
    fn (int $base, string $date): int => $base,
    fn (string $date): bool => false
);

$reservation = new Reservation(
    $db,
    $disponibilite,
    $calcul,
    fn (array $d, string $jour, int $capacite): bool => true,
    fn (string $a, string $d): bool => true
);

$tests = 0;
$echecs = [];

$verifier = function (bool $condition, string $nom) use (&$tests, &$echecs): void {
    $tests++;

    if (!$condition) {
        $echecs[] = $nom;
        echo "ECHEC : $nom\n";
    } else {
        echo "OK : $nom\n";
    }
};

echo "========== TESTS R13 : ANNULATION ==========\n";

// Annulation 19 jours avant l'arrivée : aucune pénalité.
$resultat1 = $reservation->annuler(1, '2027-04-01');

$verifier($resultat1['succes'] === true, 'annulation sans pénalité acceptée');
$verifier($resultat1['penalite'] === 0, 'pénalité nulle');
$verifier($resultat1['remboursement'] === 30000, 'remboursement intégral de l’acompte');
$verifier($resultat1['reste_du'] === 0, 'aucun reste dû');

$etat1 = $db->query("SELECT statut, penalite, remboursement, annulee_le
                     FROM reservation WHERE id = 1")->fetch();

$verifier($etat1['statut'] === 'ANNULEE', 'statut modifié en ANNULEE');
$verifier((int) $etat1['penalite'] === 0, 'pénalité enregistrée en base');
$verifier((int) $etat1['remboursement'] === 30000, 'remboursement enregistré en base');
$verifier($etat1['annulee_le'] === '2027-04-01', 'date d’annulation enregistrée');

// Les dates de la réservation annulée doivent être libérées.
$verifier(
    $disponibilite->verifier(1, '2027-04-20', '2027-04-25')['disponible'],
    'dates libérées après annulation'
);

// Une deuxième annulation de la même réservation doit être refusée.
$resultatDouble = $reservation->annuler(1, '2027-04-02');

$verifier($resultatDouble['succes'] === false, 'seconde annulation refusée');

// Annulation 5 jours avant l'arrivée : pénalité de 70 %.
$resultat2 = $reservation->annuler(2, '2027-04-15');

$verifier($resultat2['succes'] === true, 'annulation avec pénalité acceptée');
$verifier($resultat2['taux'] === 0.70, 'taux de pénalité de 70 %');
$verifier($resultat2['penalite'] === 70000, 'pénalité calculée à 70000');
$verifier($resultat2['remboursement'] === 0, 'aucun remboursement si acompte insuffisant');
$verifier($resultat2['reste_du'] === 40000, 'reste dû de 40000');

// Identifiant inexistant.
$resultatInexistant = $reservation->annuler(999, '2027-04-01');

$verifier($resultatInexistant['succes'] === false, 'réservation inexistante refusée');

// Annulation à partir du jour du départ.
$resultatDepart = $reservation->annuler(3, '2027-04-25');

$verifier($resultatDepart['succes'] === false, 'annulation le jour du départ refusée');

$etat3 = $db->query("SELECT statut FROM reservation WHERE id = 3")->fetch();

$verifier($etat3['statut'] === 'CONFIRMEE', 'statut conservé après refus');

// Dates d'annulation invalides et identifiant invalide.
$resultatDate = $reservation->annuler(3, '2027-02-30');

$verifier($resultatDate['succes'] === false, 'date d’annulation invalide refusée');

$resultatId = $reservation->annuler(0, '2027-04-01');

$verifier($resultatId['succes'] === false, 'identifiant invalide refusé');

echo "\n========== TESTS R14 : SEUILS DES PENALITES ==========\n";

// Hors haute saison : arrivée le 20 avril 2027.
$verifier(
    Annulation::tauxPenalite('2027-04-20', '2027-04-06') === 0.00,
    'hors saison : 14 jours ou plus = 0 %'
);

$verifier(
    Annulation::tauxPenalite('2027-04-20', '2027-04-13') === 0.30,
    'hors saison : 7 à 13 jours = 30 %'
);

$verifier(
    Annulation::tauxPenalite('2027-04-20', '2027-04-18') === 0.70,
    'hors saison : 2 à 6 jours = 70 %'
);

$verifier(
    Annulation::tauxPenalite('2027-04-20', '2027-04-19') === 1.00,
    'hors saison : 0 à 1 jour = 100 %'
);

// Haute saison : arrivée le 20 juillet 2027.
$verifier(
    Annulation::tauxPenalite('2027-07-20', '2027-06-22') === 0.00,
    'haute saison : 28 jours ou plus = 0 %'
);

$verifier(
    Annulation::tauxPenalite('2027-07-20', '2027-07-06') === 0.30,
    'haute saison : 14 à 27 jours = 30 %'
);

$verifier(
    Annulation::tauxPenalite('2027-07-20', '2027-07-16') === 0.70,
    'haute saison : 4 à 13 jours = 70 %'
);

$verifier(
    Annulation::tauxPenalite('2027-07-20', '2027-07-17') === 1.00,
    'haute saison : 0 à 3 jours = 100 %'
);

echo "\nTotal : $tests tests, " . count($echecs) . " échec(s).\n";

exit(count($echecs) === 0 ? 0 : 1);
