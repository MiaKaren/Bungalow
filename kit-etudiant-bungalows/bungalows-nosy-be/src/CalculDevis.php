<?php
declare(strict_types=1);

namespace Bungalows;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;

/** Calcule les remises, la taxe de séjour et l'acompte (R8 à R12). */
final class CalculDevis
{
    /**
     * $calculerPrixNuit reçoit (prixBase, dateNuit) et retourne un entier en Ariary.
     * $estEnHauteSaison reçoit (dateNuit) et retourne un booléen.
     */
    public function __construct(
        private PDO $db,
        private $calculerPrixNuit,
        private $estEnHauteSaison
    ) {
        if (!is_callable($this->calculerPrixNuit) || !is_callable($this->estEnHauteSaison)) {
            throw new InvalidArgumentException('Les fonctions tarifaires de la personne A doivent être fournies.');
        }
    }

    /** @return array<string, mixed> */
    public function calculer(array $demande, string $jour): array
    {
        $arrivee = (string) ($demande['arrivee'] ?? '');
        $depart = (string) ($demande['depart'] ?? '');
        $idBungalow = (int) ($demande['id_bungalow'] ?? 0);
        $adultes = (int) ($demande['adultes'] ?? 0);
        $email = strtolower(trim((string) ($demande['email'] ?? '')));

        $dateArrivee = DateTimeImmutable::createFromFormat('!Y-m-d', $arrivee);
        $dateDepart = DateTimeImmutable::createFromFormat('!Y-m-d', $depart);
        $dateJour = DateTimeImmutable::createFromFormat('!Y-m-d', $jour);
        if (!$dateArrivee || !$dateDepart || !$dateJour || $dateArrivee->format('Y-m-d') !== $arrivee || $dateDepart->format('Y-m-d') !== $depart || $dateJour->format('Y-m-d') !== $jour || $depart <= $arrivee) {
            throw new InvalidArgumentException('Dates invalides pour calculer le devis.');
        }
        if ($idBungalow <= 0 || $adultes < 1) {
            throw new InvalidArgumentException('Bungalow ou nombre d’adultes invalide.');
        }

        $requeteBungalow = $this->db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
        $requeteBungalow->execute([':id' => $idBungalow]);
        $prixBase = $requeteBungalow->fetchColumn();
        if ($prixBase === false) {
            throw new InvalidArgumentException('Le bungalow demandé n’existe pas.');
        }

        $nuits = [];
        $sousTotal = 0;
        $contientHauteSaison = false;
        for ($date = $dateArrivee; $date < $dateDepart; $date = $date->modify('+1 day')) {
            $dateNuit = $date->format('Y-m-d');
            $prix = (int) ($this->calculerPrixNuit)((int) $prixBase, $dateNuit);
            if ($prix < 0) {
                throw new InvalidArgumentException('Le tarif retourné par la personne A est invalide.');
            }
            $hauteSaison = (bool) ($this->estEnHauteSaison)($dateNuit);
            $contientHauteSaison = $contientHauteSaison || $hauteSaison;
            $nuits[] = ['date' => $dateNuit, 'prix' => $prix, 'haute_saison' => $hauteSaison];
            $sousTotal += $prix;
        }

        $nombreNuits = count($nuits);
        $remiseLongue = $nombreNuits >= 14 ? 15 : ($nombreNuits >= 7 ? 10 : 0);
        $sejoursTermines = $this->compterSejoursTermines($email, $jour);
        $remiseFidelite = 0;
        if (!$contientHauteSaison) {
            $remiseFidelite = $sejoursTermines >= 5 ? 8 : ($sejoursTermines >= 2 ? 5 : 0);
        }

        // En cas d'égalité, la remise long séjour est prioritaire.
        if ($remiseLongue >= $remiseFidelite && $remiseLongue > 0) {
            $typeRemise = 'longue_duree';
            $pourcentageRemise = $remiseLongue;
        } elseif ($remiseFidelite > 0) {
            $typeRemise = 'fidelite';
            $pourcentageRemise = $remiseFidelite;
        } else {
            $typeRemise = 'aucune';
            $pourcentageRemise = 0;
        }

        $montantRemise = self::arrondirPourcentage($sousTotal, $pourcentageRemise);
        $net = max(0, $sousTotal - $montantRemise);
        $taxe = $adultes * min($nombreNuits, 7) * 2000;
        $total = $net + $taxe;
        $joursAvantArrivee = (int) $dateJour->diff($dateArrivee)->format('%r%a');
        if ($joursAvantArrivee < 7) {
            $acompte = $net;
        } else {
            $acompte = min($net, intdiv(($net * 30) + 99999, 100000) * 1000);
        }

        return [
            'nuits' => $nombreNuits,
            'detail' => $nuits,
            'sous_total' => $sousTotal,
            'type_remise' => $typeRemise,
            'pourcentage_remise' => $pourcentageRemise,
            'montant_remise' => $montantRemise,
            'sejours_termines' => $sejoursTermines,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $total,
            'acompte' => $acompte,
        ];
    }

    private function compterSejoursTermines(string $email, string $jour): int
    {
        if ($email === '') {
            return 0;
        }
        $sql = "SELECT COUNT(*) FROM reservation
                WHERE LOWER(TRIM(email)) = :email
                  AND statut = 'CONFIRMEE'
                  AND depart <= :jour";
        $requete = $this->db->prepare($sql);
        $requete->execute([':email' => $email, ':jour' => $jour]);
        return (int) $requete->fetchColumn();
    }

    /** Arrondi à l'entier le plus proche, avec 0,5 vers le haut. */
    private static function arrondirPourcentage(int $montant, int $pourcentage): int
    {
        return intdiv(($montant * $pourcentage) + 50, 100);
    }
}
