<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;
use InvalidArgumentException;

/** Enregistre une réservation avec vérification et insertion sous BEGIN IMMEDIATE (R15). */
final class Reservation
{
    /**
     * $validerSejour reçoit la demande, le jour simulé et la capacité du bungalow,
     * et retourne true ou un tableau d'erreurs. $verifierSejourMinimum reçoit arrivée et départ,
     * et retourne true ou un texte d'erreur. Ces deux adaptateurs suivent le contrat
     * proposé par la personne A ; leurs signatures seront ajustées si A les confirme autrement.
     */
    public function __construct(
        private PDO $db,
        private Disponibilite $disponibilite,
        private CalculDevis $calculDevis,
        private $validerSejour,
        private $verifierSejourMinimum
    ) {
        if (!is_callable($this->validerSejour) || !is_callable($this->verifierSejourMinimum)) {
            throw new InvalidArgumentException('Les fonctions de validation de la personne A doivent être fournies.');
        }
    }

    /** @return array{succes: bool, message: string, id?: int, devis?: array} */
    public function enregistrer(array $demande, string $jour): array
    {
        $transactionOuverte = false;
        try {
            // SQLite : verrou d'écriture obtenu dès le début de la transaction.
            $this->db->exec('BEGIN IMMEDIATE');
            $transactionOuverte = true;

            $requeteCapacite = $this->db->prepare(
                'SELECT capacite FROM bungalow WHERE id = :id'
            );
            $requeteCapacite->execute([
                ':id' => (int) ($demande['id_bungalow'] ?? 0)
            ]);
            $capacite = $requeteCapacite->fetchColumn();

            if ($capacite === false) {
                throw new InvalidArgumentException('Le bungalow demandé n’existe pas.');
            }

            $validation = ($this->validerSejour)(
                $demande,
                $jour,
                (int) $capacite
            );

            if ($validation !== true) {
                $erreurs = is_array($validation) ? $validation : [(string) $validation];
                throw new InvalidArgumentException(implode(' ', $erreurs));
            }

            $minimum = ($this->verifierSejourMinimum)((string) $demande['arrivee'], (string) $demande['depart']);
            if ($minimum !== true) {
                throw new InvalidArgumentException(is_string($minimum) ? $minimum : 'La durée minimale du séjour n’est pas respectée.');
            }

            $etat = $this->disponibilite->verifier(
                (int) $demande['id_bungalow'],
                (string) $demande['arrivee'],
                (string) $demande['depart']
            );
            if (!$etat['disponible']) {
                throw new InvalidArgumentException((string) $etat['raison']);
            }

            $devis = $this->calculDevis->calculer($demande, $jour);
            $sql = "INSERT INTO reservation
                    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                     statut, net, taxe, verse, cree_le)
                    VALUES
                    (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                     'CONFIRMEE', :net, :taxe, :verse, :cree_le)";
            $requete = $this->db->prepare($sql);
            $requete->execute([
                ':id_bungalow' => (int) $demande['id_bungalow'],
                ':nom_client' => trim((string) $demande['nom_client']),
                ':email' => trim((string) $demande['email']),
                ':arrivee' => (string) $demande['arrivee'],
                ':depart' => (string) $demande['depart'],
                ':adultes' => (int) $demande['adultes'],
                ':enfants' => (int) ($demande['enfants'] ?? 0),
                ':net' => $devis['net'],
                ':taxe' => $devis['taxe'],
                ':verse' => $devis['acompte'],
                ':cree_le' => $jour,
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->db->exec('COMMIT');
            $transactionOuverte = false;

            return ['succes' => true, 'message' => 'Réservation enregistrée.', 'id' => $id, 'devis' => $devis];
        } catch (Throwable $e) {
            if ($transactionOuverte) {
                try {
                    $this->db->exec('ROLLBACK');
                } catch (Throwable $rollbackErreur) {
                    // Ne pas masquer l'erreur initiale.
                }
            }
            return ['succes' => false, 'message' => $e->getMessage()];
        }
    }
}
