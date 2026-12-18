<?php
declare(strict_types=1);

namespace Bungalows;

final class Annulation
{
    /**
     * R14 : retourne le taux de pénalité selon le délai
     * et la saison de la date d'arrivée.
     */
    public static function tauxPenalite(
        string $arrivee,
        string $jour
    ): float {
        $dateArrivee = Dates::lire($arrivee);
        $dateJour = Dates::lire($jour);

        if ($dateArrivee === null || $dateJour === null) {
            throw new \InvalidArgumentException("Date invalide.");
        }

        $delai = Dates::ecartJours($jour, $arrivee);

        // Après la date d'arrivée ou le jour même.
        if ($delai <= 0) {
            return 1.00;
        }

        $hauteSaison = Tarification::estEnHauteSaison($arrivee);

        if ($hauteSaison) {
            if ($delai >= 28) {
                return 0.00;
            }

            if ($delai >= 14) {
                return 0.30;
            }

            if ($delai >= 4) {
                return 0.70;
            }

            return 1.00;
        }

        if ($delai >= 14) {
            return 0.00;
        }

        if ($delai >= 7) {
            return 0.30;
        }

        if ($delai >= 2) {
            return 0.70;
        }

        return 1.00;
    }

    /**
     * R13 : calcule la pénalité, le remboursement et le montant restant dû.
     */
    public static function calculer(
        int $net,
        int $verse,
        string $arrivee,
        string $jour
    ): array {
        if ($net < 0 || $verse < 0) {
            throw new \InvalidArgumentException(
                "Les montants ne peuvent pas être négatifs."
            );
        }

        $taux = self::tauxPenalite($arrivee, $jour);

        $penalite = (int) round($net * $taux);

        $remboursement = max(0, $verse - $penalite);

        $resteDu = max(0, $penalite - $verse);

        return [
            'taux' => $taux,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu
        ];
    }
}
