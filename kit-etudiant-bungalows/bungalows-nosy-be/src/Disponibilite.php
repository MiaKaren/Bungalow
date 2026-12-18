<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Vérifie les nuits réservées et les périodes de fermeture d'un bungalow. */
final class Disponibilite
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * @return array{disponible: bool, raison: ?string}
     * Les intervalles sont semi-ouverts : arrivée incluse, départ exclu.
     */
    public function verifier(
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $idReservationAIgnorer = null
    ): array {
        $bungalow = $this->db->prepare('SELECT id FROM bungalow WHERE id = :id');
        $bungalow->execute([':id' => $idBungalow]);
        if (!$bungalow->fetch()) {
            return ['disponible' => false, 'raison' => 'Le bungalow demandé n’existe pas.'];
        }

        if ($arrivee >= $depart) {
            return ['disponible' => false, 'raison' => 'La date de départ doit être après la date d’arrivée.'];
        }

        $sql = "
            SELECT
                (SELECT COUNT(*) FROM reservation r
                 WHERE r.id_bungalow = :id_reservation
                   AND r.statut = 'CONFIRMEE'
                   AND r.arrivee < :depart_reservation
                   AND r.depart > :arrivee_reservation
                   AND (:ignorer IS NULL OR r.id <> :ignorer))
              + (SELECT COUNT(*) FROM fermeture f
                 WHERE f.id_bungalow = :id_fermeture
                   AND f.debut < :depart_fermeture
                   AND f.fin > :arrivee_fermeture) AS conflits
        ";
        $requete = $this->db->prepare($sql);
        $requete->execute([
            ':id_reservation' => $idBungalow,
            ':depart_reservation' => $depart,
            ':arrivee_reservation' => $arrivee,
            ':ignorer' => $idReservationAIgnorer,
            ':id_fermeture' => $idBungalow,
            ':depart_fermeture' => $depart,
            ':arrivee_fermeture' => $arrivee,
        ]);

        if ((int) $requete->fetchColumn() > 0) {
            return ['disponible' => false, 'raison' => 'Le bungalow est déjà réservé ou fermé sur au moins une nuit demandée.'];
        }

        return ['disponible' => true, 'raison' => null];
    }
}
