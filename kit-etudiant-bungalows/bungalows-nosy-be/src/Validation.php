<?php
declare(strict_types=1);

namespace Bungalows;

final class Validation
{
    /**
     * Vérifie les dates d'un séjour.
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

    /**
     * Vérifie que le nombre de personnes respecte la capacité du bungalow.
     */
    public static function validerCapacite(
        int $adultes,
        int $enfants,
        int $capacite
    ): array {
        $erreurs = [];

        if ($adultes < 0 || $enfants < 0) {
            $erreurs[] = "Le nombre d'adultes et d'enfants ne peut pas être négatif.";
            return $erreurs;
        }

        if ($capacite <= 0) {
            $erreurs[] = "La capacité du bungalow doit être supérieure à zéro.";
            return $erreurs;
        }

        $personnesNecessaires = $adultes + (int) ceil($enfants / 2);

        if ($personnesNecessaires > $capacite) {
            $erreurs[] = "La capacité du bungalow est insuffisante.";
        }

        return $erreurs;
    }
        /**
     * Vérifie le nombre d'adultes et la durée du séjour.
     */
    public static function validerDureeSejour(
        string $arrivee,
        string $depart,
        int $adultes
    ): array {
        $erreurs = [];

        if ($adultes < 1) {
            $erreurs[] = "La réservation doit comprendre au moins un adulte.";
        }

        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);

        if ($dateArrivee === null || $dateDepart === null) {
            $erreurs[] = "Les dates du séjour sont invalides.";
            return $erreurs;
        }

        $nuits = Dates::ecartJours($arrivee, $depart);

        if ($nuits > 30) {
            $erreurs[] = "La durée du séjour ne peut pas dépasser 30 nuits.";
        }

        return $erreurs;
    }
        /**
     * Vérifie la durée minimale obligatoire selon la saison.
     */
    public static function validerDureeMinimum(
        string $arrivee,
        string $depart
    ): array {
        $erreurs = [];

        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);

        if (
            $dateArrivee === null
            || $dateDepart === null
            || $dateDepart <= $dateArrivee
        ) {
            $erreurs[] = "Les dates du séjour sont invalides.";
            return $erreurs;
        }

        $nuits = Dates::nuits($arrivee, $depart);

        $minimum = 1;

        foreach ($nuits as $nuit) {
            $moisJour = substr($nuit, 5);

            // Période spéciale : du 24 décembre au 1er janvier inclus.
            if ($moisJour >= '12-24' || $moisJour <= '01-01') {
                $minimum = 5;
                break;
            }

            // Haute saison : minimum de 3 nuits.
            if (Tarification::estEnHauteSaison($nuit)) {
                $minimum = 3;
            }
        }

        $nombreNuits = count($nuits);

        if ($nombreNuits < $minimum) {
            $erreurs[] = "La durée minimale du séjour est de "
                . $minimum . " nuits pour cette période.";
        }

        return $erreurs;
    }
}