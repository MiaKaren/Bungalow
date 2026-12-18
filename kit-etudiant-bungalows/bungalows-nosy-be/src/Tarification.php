<?php
declare(strict_types=1);

namespace Bungalows;

final class Tarification
{
    /**
     * Retourne le coefficient correspondant à la saison.
     */
    public static function coefficientSaison(string $date): float
    {
        $jour = Dates::lire($date);

        if ($jour === null) {
            throw new \InvalidArgumentException("Date invalide.");
        }

        $moisJour = $jour->format('m-d');

        // Haute saison : 15 juillet au 15 septembre.
        if ($moisJour >= '07-15' && $moisJour <= '09-15') {
            return 1.50;
        }

        // Haute saison : 15 décembre au 5 janvier.
        if ($moisJour >= '12-15' || $moisJour <= '01-05') {
            return 1.50;
        }

        // Moyenne saison : 1er mai au 14 juillet.
        if ($moisJour >= '05-01' && $moisJour <= '07-14') {
            return 1.20;
        }

        // Moyenne saison : 16 septembre au 30 novembre.
        if ($moisJour >= '09-16' && $moisJour <= '11-30') {
            return 1.20;
        }

        return 1.00;
    }

    /**
     * Calcule le prix de base selon la saison.
     */
    public static function calculerPrixSaison(
        int $prixBase,
        string $date
    ): int {
        if ($prixBase <= 0) {
            throw new \InvalidArgumentException(
                "Le prix de base doit être supérieur à zéro."
            );
        }

        $coefficient = self::coefficientSaison($date);

        return (int) round($prixBase * $coefficient);
    }

    /**
     * Indique si une date appartient à la haute saison.
     */
    public static function estEnHauteSaison(string $date): bool
    {
        return self::coefficientSaison($date) === 1.50;
    }
        /**
     * Calcule le prix d'une nuit en tenant compte de la saison
     * et de la majoration du vendredi et du samedi.
     */
    public static function calculerPrixNuit(
        int $prixBase,
        string $date
    ): int {
        if ($prixBase <= 0) {
            throw new \InvalidArgumentException(
                "Le prix de base doit être supérieur à zéro."
            );
        }

        $coefficientSaison = self::coefficientSaison($date);

        $jourSemaine = (int) Dates::lire($date)->format('N');

        $coefficientWeekEnd = in_array($jourSemaine, [5, 6], true)
            ? 1.20
            : 1.00;

        return (int) round(
            $prixBase * $coefficientSaison * $coefficientWeekEnd
        );
    }
}
