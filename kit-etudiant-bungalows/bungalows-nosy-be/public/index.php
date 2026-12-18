<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\CalculDevis;
use Bungalows\Reservation;
use Bungalows\Validation;
use Bungalows\Tarification;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Crée le service de calcul des devis avec les tarifs de Personne A.
 */
function creerCalculDevis(PDO $db): CalculDevis
{
    return new CalculDevis(
        $db,
        fn (int $base, string $date): int =>
            Tarification::calculerPrixNuit($base, $date),
        fn (string $date): bool =>
            Tarification::estEnHauteSaison($date)
    );
}

/**
 * Crée le service de réservation.
 */
function creerReservation(PDO $db): Reservation
{
    $disponibilite = new Disponibilite($db);
    $calcul = creerCalculDevis($db);

    return new Reservation(
        $db,
        $disponibilite,
        $calcul,
        fn (array $demande, string $jour, int $capacite): bool => true,
        fn (string $arrivee, string $depart): bool => true
    );
}

/**
 * Affiche la page principale.
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();

    Flight::render('accueil', $extra + [
        'bungalows' => $db->query(
            'SELECT * FROM bungalow ORDER BY id'
        )->fetchAll(),

        'reservations' => $db->query(
            'SELECT r.*, b.nom AS bungalow
             FROM reservation r
             JOIN bungalow b ON b.id = r.id_bungalow
             ORDER BY r.arrivee, r.id'
        )->fetchAll(),

        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/**
 * Lit les champs du formulaire.
 */
function demande(): array
{
    $d = Flight::request()->data;

    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/**
 * Date du jour utilisée pour les simulations.
 */
function jourDuFormulaire(): string
{
    $jour = (string) (
        Flight::request()->data->jour
        ?: Flight::request()->query->jour
    );

    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

/**
 * POST /devis
 * Vérifie le séjour et calcule le devis.
 */
Flight::route('POST /devis', function (): void {
    $db = Base::ouvrir();
    $saisie = demande();
    $jour = jourDuFormulaire();

    $erreurs = [];

    $erreursDates = Validation::validerDates(
        $saisie['arrivee'],
        $saisie['depart'],
        $jour
    );

    $erreurs = array_merge($erreurs, $erreursDates);

    $requete = $db->prepare(
        'SELECT capacite FROM bungalow WHERE id = :id'
    );

    $requete->execute([
        ':id' => $saisie['id_bungalow']
    ]);

    $capacite = $requete->fetchColumn();

    if ($capacite === false) {
        $erreurs[] = 'Le bungalow demandé n’existe pas.';
    } else {
        $erreursCapacite = Validation::validerCapacite(
            $saisie['adultes'],
            $saisie['enfants'],
            (int) $capacite
        );

        $erreurs = array_merge($erreurs, $erreursCapacite);
    }

    $erreursDuree = Validation::validerDureeSejour(
        $saisie['arrivee'],
        $saisie['depart'],
        $saisie['adultes']
    );

    $erreurs = array_merge($erreurs, $erreursDuree);

    if ($erreurs === []) {
        $erreursMinimum = Validation::validerDureeMinimum(
            $saisie['arrivee'],
            $saisie['depart']
        );

        $erreurs = array_merge($erreurs, $erreursMinimum);
    }

    $reservable = false;
    $resultat = [
        'erreurs' => [],
        'lignes' => [],
        'detail' => [],
        'reservable' => false,
    ];

    if ($erreurs === []) {
        $disponibilite = new Disponibilite($db);

        $etat = $disponibilite->verifier(
            $saisie['id_bungalow'],
            $saisie['arrivee'],
            $saisie['depart']
        );

        if (!$etat['disponible']) {
            $erreurs[] = $etat['raison'];
        }
    }

    if ($erreurs === []) {
        try {
            $calcul = creerCalculDevis($db);
            $devis = $calcul->calculer($saisie, $jour);

            $resultat['lignes'] = [
                ['Nombre de nuits', $devis['nuits']],
                ['Sous-total', $devis['sous_total']],
                ['Type de remise', $devis['type_remise']],
                ['Remise', $devis['pourcentage_remise'] . ' %'],
                ['Montant de la remise', $devis['montant_remise']],
                ['Net après remise', $devis['net']],
                ['Taxe de séjour', $devis['taxe']],
                ['Total', $devis['total']],
                ['Acompte à verser', $devis['acompte']],
            ];

            foreach ($devis['detail'] as $nuit) {
                $resultat['detail'][] = [
                    $nuit['date'],
                    $nuit['prix']
                ];
            }

            $reservable = true;
            $resultat['reservable'] = true;

        } catch (Throwable $e) {
            $erreurs[] = $e->getMessage();
        }
    }

    $resultat['erreurs'] = $erreurs;

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => $resultat,
    ]);
});

/**
 * POST /reserver
 * Enregistre une réservation de manière transactionnelle.
 */
Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();

    $reservation = creerReservation(Base::ouvrir());

    $resultat = $reservation->enregistrer($saisie, $jour);

    if ($resultat['succes']) {
        $message = [
            'type' => 'ok',
            'texte' => 'Réservation enregistrée avec succès. Numéro : '
                . $resultat['id']
        ];
    } else {
        $message = [
            'type' => 'erreur',
            'texte' => $resultat['message']
        ];
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'message' => $message,
    ]);
});

/**
 * POST /annuler/@id
 * Annule une réservation et calcule le remboursement.
 */
Flight::route('POST /annuler/@id', function (string $id): void {
    $jour = jourDuFormulaire();

    $reservation = creerReservation(Base::ouvrir());

    $resultat = $reservation->annuler((int) $id, $jour);

    if ($resultat['succes']) {
        $message = [
            'type' => 'ok',
            'texte' => 'Réservation annulée. Pénalité : '
                . number_format($resultat['penalite'], 0, ',', ' ')
                . ' Ar — remboursement : '
                . number_format($resultat['remboursement'], 0, ',', ' ')
                . ' Ar — reste dû : '
                . number_format($resultat['reste_du'], 0, ',', ' ')
                . ' Ar.'
        ];
    } else {
        $message = [
            'type' => 'erreur',
            'texte' => $resultat['message']
        ];
    }

    page([
        'jour' => $jour,
        'message' => $message,
    ]);
});

Flight::start();
