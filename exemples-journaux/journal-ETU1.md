# Journal de bord individuel (exemple rempli)

**Nom et prénom :** RANAIVOALISON Miangola Karen
**Numéro étudiant :** ETU 4363
**Binôme avec :** VESTALYS Ialy (ETU 4096)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée                                               | Hash du commit | Jeu d'essai vérifié                                                    | Remarque                                                  |
| --- | ------------- | ------ | --------------------------------------------------------------- | -------------- | ------------------------------------------------------------------------ | --------------------------------------------------------- |
| 1   | 18/12 11h20   | 1      | Validation des dates (R1)                                       | b7afd4a        | Arrivée egale au depart; date passée, format invamide                  | `2027-2-5` acceptée à tort, lecture stricte du format |
| 2   | 18/12 11h40   | 1      | Verficitaion de bungalow (R3)                                   | `2030f37`    | Nb de personnes supérieur à la capacité                               | Prise en compte des adultes et enfants                    |
| 3   | 18/12 12h05   | 1      | Limitation de la durée du sejour et présence d'un adulte (R4) | `dccdf79`    | séjour sup à 30 nuits, aucun adulte                                    | controle durée max `curl`                              |
| 4   | 18/12 12h20   | 2      | Claclu tarif saisonniers (R5)                                   | `64e8e0e`    | Haute saison, moyenn et basse saison                                     | Haute saison de fin d'année : `ou`, pas `et`         |
| 5   | 18/12 14h     | 2      | Majoration du prix le vendredi et sameid (R6)                   | `18f7a5d`    | Joçur de la semaine avec combinaison des saisons                        | majoration 20% le vendredi et samedi                      |
| 6   | 18/12 14h25   | 2      | Vérification de la durée minimale du séjour (R7)             | `c3c747c`    | Joçur de la semaine avec combinaison des saisons                        | Minimum de 1, 3 ou 5 nuits selon la période.             |
| 7   | 18/12 14h38   | 3      | MCalcul des pénalités et remboursements (R13)                 | `e8fd68d`    | Séjour normal, haute saison et période du 24 décembre au 1er janvier. | Montant versé inférieur ou supérieur à la pénalité. |
| 8   | 18/12 15h10   | 3      | Détermination du taux de pénalité d'annulation (R14)         | `e8fd68d`    | Annulation anticipée ou tardive, en haute et hors haute saison          | Application des taux selon le délai avant l'arrivée.    |

* Test : Séjour normal, haute saison et période du 24 décembre au 1er janvier.

| `<span>b7afd4a</span>` |
| ------------------------ |

## Relectures croisées

| Niveau | Hash relu   | Remarque faite à l'autre                                                 | Suite donnée (hash) |
| ------ | ----------- | ------------------------------------------------------------------------- | -------------------- |
| 1      | `b73c0d8` | La requête compte deux fois les fermetures qui touchent une réservation | `7d8e3f4`          |
| 2      | `3b5a8f1` | Le pourcentage de fidélité est écrit en dur à deux endroits           | `f6e07c3`          |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash        |
| ------ | -------------- | ----------- |
| 1      | `niveau-1`   | `2a6b9c0` |
| 2      |                |             |
| 3      |                |             |
