<?php
declare(strict_types=1);

namespace Bungalows;

final class Validation
{
    /**
     * Vérifie les dates d'un séjour.
     *
     * @return array Liste des erreurs. Un tableau vide signifie que les dates sont valides.
     */
    public static function validerDates(
        string $arrivee,
        string $depart,
        string $jour
    ): array {
        $erreurs = [];

        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        $dateJour = Dates::lire($jour);

        if ($dateJour === null) {
            $erreurs[] = "La date du jour simulé est invalide.";
        }

        if ($dateArrivee === null) {
            $erreurs[] = "La date d'arrivée est invalide. Format attendu : AAAA-MM-JJ.";
        }

        if ($dateDepart === null) {
            $erreurs[] = "La date de départ est invalide. Format attendu : AAAA-MM-JJ.";
        }

        if (
            $dateArrivee !== null
            && $dateJour !== null
            && $dateArrivee < $dateJour
        ) {
            $erreurs[] = "La date d'arrivée ne peut pas être dans le passé.";
        }

        if (
            $dateArrivee !== null
            && $dateDepart !== null
            && $dateDepart <= $dateArrivee
        ) {
            $erreurs[] = "La date de départ doit être après la date d'arrivée.";
        }

        return $erreurs;
    }
}
