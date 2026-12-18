# Journal de bord individuel (exemple rempli)

Nom et prénom : VESTALYS Ialy
Numéro étudiant : ETU 4096
Binôme avec : RANAIVOALISON Miangola Karen (ETU 4363)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée                                                                     | Hash du commit | Jeu d'essai vérifié                                                                                                      | Remarque                                                                                                                                                                  |
| --- | ------------- | ------ | ------------------------------------------------------------------------------------- | -------------- | -------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | 18/12 11h     | 1      | Vérification des disponibilités des bungalows (R2)                                  | 3293c97        | Vérification des périodes disponibles, indisponibles, des chevauchements et des dates adjacentes.                        | Création de `<span>Disponibilite.php</span>` pour contrôler les disponibilités des bungalows.                                                                        |
| 2   | 18/12 11h45   | 2      | Calcul des remises et du devis (R8 à R12)                                            | 43c708f        | Calcul du prix, des remises, de la taxe de séjour et de l'acompte.                                                        | Création de `<span>CalculDevis.php</span>` avec les différents calculs financiers.                                                                                    |
| 3   | 18/12 12h30   | 3      | Enregistrement transactionnel des réservations (R9 et R15)                           | 2900d4d        | Enregistrement d'une réservation, refus des demandes invalides et gestion des erreurs SQL.                                | Utilisation des transactions SQLite pour éviter les réservations incomplètes et garantir la cohérence des données.                                                   |
| 4   | 18/12 13h     | 1      | Intégration de la validation des dates (R1)                                          | 592512b        | Vérification des dates d'arrivée et de départ, des dates passées et des dates invalides.                               | Récupération et intégration du travail de la Personne A dans la partie B.                                                                                              |
| 5   | 18/12 13h40   | 1      | Intégration du contrôle de capacité et des règles de durée (R3, R4, R7)          | 72c1038        | Vérification du nombre d'adultes, d'enfants, de la capacité du bungalow et de la durée minimale et maximale du séjour. | Réutilisation de `<span>Validation.php</span>`, développé par la Personne A, et intégration des validations dans le processus de réservation.                      |
| 6   | 18/12 14h20   | 2      | Intégration de la tarification saisonnière et des majorations de week-end (R5, R6). | 72c1038        | Vérification des tarifs de haute, moyenne et basse saison ainsi que des majorations du vendredi et du samedi.             | Réutilisation de `<span>Tarification.php</span>`, développé par la Personne A, et intégration dans le calcul du devis.                                              |
| 7   | 18/12 15h     | 3      | Intégration de l'annulation et du calcul des remboursements (R13, R14).              | 72c1038        | Vérification des différents seuils de pénalité, des remboursements, du reste dû et du refus des doubles annulations.  | Intégration de `<span>Annulation.php</span>` dans `<span>Reservation.php</span>` avec gestion transactionnelle de l'annulation.                                      |
| 8   | 18/12 16h     | 1,2,3  | Intégration des routes web et vérification de l'application dans le navigateur.     | 72c1038        | Vérification de l'affichage de la page d'accueil, du formulaire, du devis, des réservations et de leur annulation.       | Intégration des routes `<span>/devis</span>`, `<span>/reserver</span>` et `<span>/annuler/@id</span>`. Vérification du fonctionnement général de l'application. |

## Relectures croisées

| Niveau | Hash relu   | Remarque faite à l'autre                                      | Suite donnée (hash)                                                                        |
| ------ | ----------- | -------------------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| 1      | `b67181c` | Validation des dates de réservation.                          | Intégration dans `<span>Reservation.php</span>` (`<span>592512b</span>`).              |
| 2      | `64e8e0e` | Vérification de la tarification saisonnière.                 | Intégration de `<span>Tarification.php</span>` dans le calcul du devis (B4).             |
| 3      | `e8fd68d` | Vérification du calcul des pénalités et des remboursements. | Intégration de `<span>Annulation.php</span>` dans `<span>Reservation.php</span>` (B4). |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash    |
| ------ | -------------- | ------- |
| 1      | niveau-1       | 2a6b9c0 |
| 2      |                |         |
| 3      |                |         |
