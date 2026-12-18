<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\CalculDevis;
use Bungalows\Disponibilite;
use Bungalows\Reservation;

$db = Base::enMemoire();
$db->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Test', 4, 100000)");
$db->exec("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
           VALUES (1, 'Client Test', 'client@exemple.mg', '2027-02-10', '2027-02-12', 2, 0, 'CONFIRMEE', 200000, 8000, 60000, '2027-01-01')");
$db->exec("INSERT INTO fermeture (id_bungalow, debut, fin, motif) VALUES (1, '2027-03-01', '2027-03-04', 'Travaux')");

$disponibilite = new Disponibilite($db);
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

$verifier($disponibilite->verifier(1, '2027-02-12', '2027-02-14')['disponible'], 'dates adjacentes acceptées');
$verifier(!$disponibilite->verifier(1, '2027-02-11', '2027-02-13')['disponible'], 'chevauchement refusé');
$verifier(!$disponibilite->verifier(1, '2027-03-02', '2027-03-03')['disponible'], 'fermeture refusée');
$verifier($disponibilite->verifier(1, '2027-02-11', '2027-02-13', 1)['disponible'], 'réservation ignorée lors d’une modification');

$calcul = new CalculDevis(
    $db,
    fn (int $base, string $date): int => $base,
    fn (string $date): bool => false
);
$demande = [
    'id_bungalow' => 1,
    'nom_client' => 'Nouveau Client',
    'email' => 'inconnu@exemple.mg',
    'arrivee' => '2027-04-01',
    'depart' => '2027-04-08',
    'adultes' => 2,
    'enfants' => 0,
];
$devis = $calcul->calculer($demande, '2027-01-01');
$verifier($devis['nuits'] === 7, 'nombre de nuits');
$verifier($devis['sous_total'] === 700000, 'sous-total');
$verifier($devis['pourcentage_remise'] === 10, 'remise de 10 % à partir de 7 nuits');
$verifier($devis['net'] === 630000, 'net après remise');
$verifier($devis['taxe'] === 28000, 'taxe plafonnée à 7 nuits');
$verifier($devis['acompte'] === 189000, 'acompte arrondi au millier supérieur');

$capaciteRecue = null;

$reservation = new Reservation(
    $db,
    $disponibilite,
    $calcul,
    function (array $d, string $jour, int $capacite) use (&$capaciteRecue): bool {
        $capaciteRecue = $capacite;
        return true;
    },
    fn (string $a, string $d) => true
);
$demande['arrivee'] = '2027-04-10';
$demande['depart'] = '2027-04-12';
$resultat = $reservation->enregistrer($demande, '2027-01-01');
$verifier($resultat['succes'] === true, 'insertion transactionnelle');
$verifier($capaciteRecue === 4, 'capacité réelle du bungalow transmise à la validation');
$verifier(!$disponibilite->verifier(1, '2027-04-10', '2027-04-12')['disponible'], 'la réservation insérée bloque les dates');

// Une validation refusée doit annuler la transaction.
$nombreAvant = (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();

$reservationValidationRefusee = new Reservation(
    $db,
    $disponibilite,
    $calcul,
    fn (array $d, string $jour, int $capacite) => ['Le séjour est invalide.'],
    fn (string $a, string $d) => true
);

$resultatRefus = $reservationValidationRefusee->enregistrer(
    $demande,
    '2027-01-01'
);

$nombreApres = (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();

$verifier($resultatRefus['succes'] === false, 'validation refusée');
$verifier($nombreApres === $nombreAvant, 'rollback après validation refusée');

// Une durée minimale refusée doit également annuler la transaction.
$reservationMinimumRefuse = new Reservation(
    $db,
    $disponibilite,
    $calcul,
    fn (array $d, string $jour, int $capacite) => true,
    fn (string $a, string $d) => 'Séjour trop court.'
);

$resultatMinimum = $reservationMinimumRefuse->enregistrer(
    $demande,
    '2027-01-01'
);

$nombreApresMinimum = (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();

$verifier($resultatMinimum['succes'] === false, 'durée minimale refusée');
$verifier($nombreApresMinimum === $nombreAvant, 'rollback après durée minimale refusée');

// Une erreur SQL pendant l'insertion doit annuler la transaction.
$reservationErreurSQL = new Reservation(
    $db,
    $disponibilite,
    $calcul,
    fn (array $d, string $jour, int $capacite) => true,
    fn (string $a, string $d) => true
);

$demandeInvalide = $demande;
unset($demandeInvalide['nom_client']);

$resultatSQL = $reservationErreurSQL->enregistrer(
    $demandeInvalide,
    '2027-01-01'
);

$nombreApresSQL = (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();

$verifier($resultatSQL['succes'] === false, 'erreur SQL pendant insertion');
$verifier($nombreApresSQL === $nombreAvant, 'rollback après erreur SQL');

// Tests de la validation des dates de la personne A (R1).
$reservationDates = new Reservation(
    $db,
    $disponibilite,
    $calcul,
    fn (array $d, string $jour, int $capacite) => true,
    fn (string $a, string $d) => true
);

$demandeDateInvalide = $demande;
$demandeDateInvalide['arrivee'] = '2026-12-30';
$demandeDateInvalide['depart'] = '2027-01-02';

$resultatDatePasse = $reservationDates->enregistrer(
    $demandeDateInvalide,
    '2027-01-01'
);
$verifier($resultatDatePasse['succes'] === false, 'date d’arrivée dans le passé refusée');

$demandeDateInvalide['arrivee'] = '2027-02-30';
$demandeDateInvalide['depart'] = '2027-03-02';

$resultatDateImpossible = $reservationDates->enregistrer(
    $demandeDateInvalide,
    '2027-01-01'
);
$verifier($resultatDateImpossible['succes'] === false, 'date inexistante refusée');

$demandeDateInvalide['arrivee'] = '2027-04-10';
$demandeDateInvalide['depart'] = '2027-04-09';

$resultatDepartInvalide = $reservationDates->enregistrer(
    $demandeDateInvalide,
    '2027-01-01'
);
$verifier($resultatDepartInvalide['succes'] === false, 'départ antérieur à l’arrivée refusé');


// Tests des validations de capacité et de durée de la personne A.
$reservationValidationsA = new Reservation(
    $db,
    $disponibilite,
    $calcul,
    fn (array $d, string $jour, int $capacite) => true,
    fn (string $a, string $d) => true
);

// Capacité insuffisante : 5 adultes pour un bungalow de 4 places.
$demandeCapacite = $demande;
$demandeCapacite['arrivee'] = '2027-05-01';
$demandeCapacite['depart'] = '2027-05-03';
$demandeCapacite['adultes'] = 5;
$demandeCapacite['enfants'] = 0;

$resultatCapacite = $reservationValidationsA->enregistrer(
    $demandeCapacite,
    '2027-01-01'
);
$verifier($resultatCapacite['succes'] === false, 'capacité insuffisante refusée');

// Nombre négatif d'adultes.
$demandeNegative = $demande;
$demandeNegative['arrivee'] = '2027-05-01';
$demandeNegative['depart'] = '2027-05-03';
$demandeNegative['adultes'] = -1;

$resultatNegatif = $reservationValidationsA->enregistrer(
    $demandeNegative,
    '2027-01-01'
);
$verifier($resultatNegatif['succes'] === false, 'nombre négatif de personnes refusé');

// Aucun adulte.
$demandeSansAdulte = $demande;
$demandeSansAdulte['arrivee'] = '2027-05-01';
$demandeSansAdulte['depart'] = '2027-05-03';
$demandeSansAdulte['adultes'] = 0;
$demandeSansAdulte['enfants'] = 2;

$resultatSansAdulte = $reservationValidationsA->enregistrer(
    $demandeSansAdulte,
    '2027-01-01'
);
$verifier($resultatSansAdulte['succes'] === false, 'réservation sans adulte refusée');

// Séjour supérieur à 30 nuits.
$demandeLongue = $demande;
$demandeLongue['arrivee'] = '2027-05-01';
$demandeLongue['depart'] = '2027-06-02';
$demandeLongue['adultes'] = 2;
$demandeLongue['enfants'] = 0;

$resultatLong = $reservationValidationsA->enregistrer(
    $demandeLongue,
    '2027-01-01'
);
$verifier($resultatLong['succes'] === false, 'séjour supérieur à 30 nuits refusé');

echo "\nTotal : $tests tests, " . count($echecs) . " échec(s).\n";
exit(count($echecs) === 0 ? 0 : 1);
