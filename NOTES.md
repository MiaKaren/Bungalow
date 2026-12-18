# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B  |
| ------ | ---------- | ----------- |
| 1      | R1,R3,R4   | R2          |
| 2      | R5,R6,R7   | R8,R9,R10   |
| 3      | R13,R14    | R11,R12,R15 |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

- Base.php : éléments communs du projet.
- Dates.php : lecture et calcul des dates.
- Validation.php : validation des règles de réservation.
- Tarification.php : calcul des tarifs selon les saisons et les jours.
- Annulation.php : calcul des pénalités et remboursements.

## Cas limites repérés (au moins 5)

| N° | Exigence                                        | Cas limite | Décision prise                                     | Comment vérifié                         |
| --- | ----------------------------------------------- | ---------- | --------------------------------------------------- | ----------------------------------------- |
| 1   | date d'arrivée dans le passé.                 |            | refuser la réservation.test avec une date passée. | test avec une date passée.               |
| 2   | nombre de personnes supérieur à la capacité. |            | refuser la réservation.                            | test de capacité.                        |
| 3   | éjour supérieur à 30 nuits.                  |            | refuser la réservation.                            | test de durée.                           |
| 4   | arrivée un vendredi ou samedi.                 |            | ajouter 20 % au tarif.                              | comparaison des tarifs selon les jours.   |
| 5   | annulation proche de l'arrivée.                |            | appliquer la pénalité correspondante.             | tests avec plusieurs délais d'annulation |

## Table de décision de l'annulation

| Jours avant l'arrivée                                                                    | Hors haute saison                                                                                                                      | Haute saison                                                                                                                                              |
| ----------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 28 jours ou plus<br />14 à 27 jours<br />4 à 6 jours<br />2 à 3 jours<br />0 à 1 jour | hors haute saison 0 %<br />hors haute saison 30 %<br />hors haute saison 70 %<br />hors haute saison 70 %<br />hors haute saison 100 % | haute saison 0 %.<br />hors haute saison 30 %<br />hors haute saison 70 %<br />hors haute saison 70 %<br />hors haute saison 100 %hors haute saison 100 % |

## Réponses aux questions

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.

Le problème concernait le calcul des pénalités d'annulation.
Les seuils de délai pouvaient être mal interprétés.
La cause était une mauvaise organisation des conditions.
J'ai repris la table de décision pour corriger la logique.
J'ai ensuite vérifié les résultats avec plusieurs dates de test.
