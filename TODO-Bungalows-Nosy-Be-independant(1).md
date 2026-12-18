# TODO — TP Flight PHP : Bungalows de Nosy Be

> Objectif : réaliser le projet en binôme avec deux lots de travail aussi indépendants que possible.
> Chaque personne travaille dans ses propres fichiers et valide ses tâches par des commits.
> Une courte phase d'intégration commune reste nécessaire pour relier les fonctionnalités.

---

## 0. Préparation commune — projet de départ et GitHub

- [ ] Récupérer et extraire le projet de départ fourni.
- [ ] Vérifier que le projet contient notamment `public/index.php`, `app/views/accueil.php`, `src/Base.php`, `src/Dates.php`, `schema.sql`, `seed.sql`, `composer.json` et `NOTES.md`.
- [ ] Ouvrir le terminal dans le dossier du projet.
- [ ] Installer les dépendances :

```bash
composer install
```

- [ ] Initialiser Git si ce n'est pas déjà fait :

```bash
git init
git add .
git commit -m "Projet de départ"
git branch -M main
```

- [ ] Créer un dépôt **public** vide sur GitHub (sans README, licence ni `.gitignore` générés).
- [ ] Ajouter le dépôt distant et pousser le premier commit :

```bash
git remote add origin ADRESSE_DU_DEPOT_GITHUB
git push -u origin main
```

- [ ] Ajouter le deuxième membre comme collaborateur avec droit d'écriture.
- [ ] Le deuxième membre clone le dépôt :

```bash
git clone ADRESSE_DU_DEPOT_GITHUB
```

- [ ] Vérifier que chacun peut faire un commit et un push.
- [ ] Vérifier que `vendor/` et la base SQLite ne sont pas suivis par Git.
- [ ] Démarrer l'application :

```bash
php -S localhost:8000 -t public
```

- [ ] Ouvrir `http://localhost:8000` et vérifier que la page initiale s'affiche.

---

## 1. Contrat commun à fixer AVANT le travail séparé

- [ ] Décider ensemble des noms des classes et méthodes utilisées entre les deux lots.
- [ ] Garder les règles métier dans `src/` (namespace `Bungalows`) et les routes Flight courtes dans `public/index.php`.
- [ ] Se mettre d'accord sur le format de retour des validations : liste d'erreurs, résultat valide/invalide.
- [ ] Se mettre d'accord sur le format du calcul tarifaire : prix par nuit et total.
- [ ] Se mettre d'accord sur la manière de transmettre la date du jour simulée aux règles.
- [ ] Se mettre d'accord sur les noms des colonnes et statuts utilisés dans SQLite.
- [ ] Noter ces conventions dans `NOTES.md`.

**Convention minimale recommandée :**
- dates au format `AAAA-MM-JJ` ;
- montants en entiers Ariary ;
- une nuit est identifiée par sa date d'arrivée ;
- le jour du départ n'est pas une nuit ;
- statuts de réservation cohérents partout (`CONFIRMEE`, `ANNULEE`, etc.).

---

# 2. Lot indépendant A — validation, tarifs de base et annulation

> Responsable : Personne A  
> Fichiers conseillés : `src/ValidateurDemande.php`, `src/Tarificateur.php`, `src/Annulation.php`  
> Ne pas modifier les fichiers de B sans accord. Si un fichier commun doit changer, se coordonner avant.

## A1 — Validation de la demande

- [ ] R1 : vérifier le format réel des dates `AAAA-MM-JJ`.
- [ ] R1 : refuser une date d'arrivée passée.
- [ ] R1 : vérifier que le départ est strictement après l'arrivée.
- [ ] R3 : vérifier la capacité avec `adultes + ceil(enfants / 2)`.
- [ ] R4 : exiger au moins un adulte.
- [ ] R4 : limiter le séjour à 30 nuits maximum.
- [ ] Retourner des erreurs compréhensibles sans arrêter brutalement l'application.
- [ ] Tester les dates invalides, les séjours inversés, les séjours trop longs et les capacités dépassées.

## A2 — Prix par nuit

- [ ] R5 : appliquer le coefficient haute saison (150 %).
- [ ] R5 : appliquer le coefficient moyenne saison (120 %).
- [ ] R5 : appliquer le coefficient basse saison (100 %).
- [ ] R6 : appliquer le supplément week-end de 20 % les vendredis et samedis.
- [ ] R6 : multiplier le coefficient saison et celui du week-end.
- [ ] Arrondir chaque prix à l'entier Ariary le plus proche.
- [ ] R7 : imposer 5 nuits si le séjour contient une nuit du 24 décembre au 1er janvier inclus.
- [ ] R7 : sinon imposer 3 nuits si le séjour contient au moins une nuit de haute saison.
- [ ] R7 : sinon imposer au moins 1 nuit.
- [ ] Exposer une méthode stable que B pourra appeler pour récupérer les prix par nuit.
- [ ] Tester les limites des saisons, les vendredis/samedis et les durées minimales.

## A3 — Annulation

- [ ] R13 : calculer le nombre de jours avant l'arrivée à partir de la date simulée.
- [ ] R14 : appliquer le barème de pénalité hors haute saison.
- [ ] R14 : doubler les seuils si la nuit d'arrivée est en haute saison.
- [ ] Calculer la pénalité sur le montant net, avec arrondi à l'Ariary.
- [ ] Calculer le remboursement : `max(0, payé - pénalité)`.
- [ ] Calculer le reste dû : `max(0, pénalité - payé)`.
- [ ] Refuser l'annulation d'une réservation inconnue.
- [ ] Refuser une réservation déjà annulée.
- [ ] Refuser une annulation après la date de départ.
- [ ] Prévoir l'enregistrement logique de l'annulation : statut `ANNULEE`, pénalité, remboursement et date d'annulation.
- [ ] Tester les seuils exacts et les cas limites.

## A4 — Vérification et commits du lot A

- [ ] Ajouter des tests ou un script de démonstration pour chaque règle.
- [ ] Vérifier la syntaxe PHP de chaque fichier.
- [ ] Faire un commit par tâche terminée.
- [ ] Pousser les commits sur GitHub.
- [ ] Faire relire le code par B.

---

# 3. Lot indépendant B — disponibilité, devis complémentaire et réservation sûre

> Responsable : Personne B  
> Fichiers conseillés : `src/Disponibilite.php`, `src/CalculDevis.php`, `src/Reservation.php`  
> Ne pas modifier les fichiers de A sans accord. Utiliser le contrat défini à la section 1.

## B1 — Disponibilité

- [ ] R2 : détecter les réservations confirmées qui chevauchent les nuits demandées.
- [ ] Vérifier correctement les bornes : le départ d'une réservation peut être le jour d'arrivée de la suivante.
- [ ] Ne considérer que les réservations `CONFIRMEE` comme bloquantes.
- [ ] Vérifier les périodes de fermeture des bungalows.
- [ ] Utiliser des requêtes SQL préparées avec paramètres liés.
- [ ] Permettre d'ignorer l'identifiant d'une réservation lors d'une modification, si nécessaire.
- [ ] Retourner clairement disponible ou indisponible, avec une raison exploitable.
- [ ] Tester les chevauchements, les dates adjacentes, les fermetures et les réservations annulées.

## B2 — Remises, taxe et acompte

- [ ] R8 : appliquer 10 % de remise à partir de 7 nuits.
- [ ] R8 : appliquer 15 % de remise à partir de 14 nuits.
- [ ] R9 : calculer la fidélité à partir des séjours terminés du client.
- [ ] R9 : comparer l'e-mail sans tenir compte des espaces autour et de la casse.
- [ ] R9 : appliquer 5 % après 2 séjours terminés et 8 % après 5 séjours terminés.
- [ ] R9 : ne pas appliquer la fidélité si le séjour demandé contient une nuit de haute saison.
- [ ] R10 : ne pas cumuler les remises ; retenir la plus élevée.
- [ ] R10 : en cas d'égalité, privilégier la remise long séjour.
- [ ] R11 : calculer la taxe de séjour de 2 000 Ar par adulte et par nuit, limitée aux 7 premières nuits.
- [ ] R11 : ne pas taxer les enfants et ne jamais appliquer de remise sur la taxe.
- [ ] R12 : calculer l'acompte à 30 % du net, arrondi au millier supérieur et plafonné au net.
- [ ] R12 : exiger le net complet si l'arrivée est dans moins de 7 jours.
- [ ] Utiliser la méthode de A pour récupérer les prix par nuit.
- [ ] Tester les seuils de remise, la fidélité, la taxe et les arrondis.

## B3 — Enregistrement sûr d'une réservation

- [ ] R15 : effectuer le contrôle de disponibilité et l'insertion dans une même transaction SQLite.
- [ ] Commencer la transaction avec `BEGIN IMMEDIATE`.
- [ ] Insérer la réservation confirmée et les montants calculés.
- [ ] Enregistrer le montant net, la taxe et l'acompte payé.
- [ ] Valider la transaction avec `COMMIT` en cas de succès.
- [ ] Effectuer `ROLLBACK` en cas d'erreur ou d'exception.
- [ ] Garantir qu'aucun chemin de sortie ne laisse une transaction ouverte.
- [ ] Faire en sorte qu'une réservation annulée ne bloque plus les dates.
- [ ] Tester les erreurs d'insertion et les doubles demandes concurrentes.

## B4 — Vérification et commits du lot B

- [ ] Ajouter des tests ou un script de démonstration pour chaque règle.
- [ ] Vérifier la syntaxe PHP de chaque fichier.
- [ ] Faire un commit par tâche terminée.
- [ ] Pousser les commits sur GitHub.
- [ ] Faire relire le code par A.

---

# 4. Intégration commune — relier les deux lots

> Cette étape est commune : elle ne peut pas être entièrement réalisée séparément.

- [ ] Vérifier que les classes des deux personnes respectent le contrat de la section 1.
- [ ] Relier la validation de A et la disponibilité de B à la route `POST /devis`.
- [ ] Relier le calcul tarifaire de A et les remises/taxes/acompte de B au devis.
- [ ] Relier la route `POST /reserver` à la validation, au devis et à la réservation transactionnelle.
- [ ] Relier la route `POST /annuler/@id` à la logique d'annulation de A.
- [ ] Vérifier que les routes Flight restent courtes et délèguent aux classes de `src/`.
- [ ] Afficher les erreurs et les détails du devis dans `app/views/accueil.php`.
- [ ] Vérifier que les champs saisis sont réaffichés après un refus.
- [ ] Tester un parcours complet : devis accepté, réservation, puis annulation.
- [ ] Tester un devis refusé pour date invalide, capacité insuffisante et bungalow indisponible.
- [ ] Faire une relecture croisée du code et corriger les incohérences.

---

# 5. Concurrence et bonus

## Obligatoire : démonstration de concurrence

- [ ] Créer `concurrence.php`.
- [ ] Montrer un scénario où deux demandes vérifient la disponibilité puis tentent d'insérer sans protection.
- [ ] Montrer le scénario protégé par `BEGIN IMMEDIATE`.
- [ ] Expliquer pourquoi la transaction empêche les doubles réservations concurrentes.
- [ ] Vérifier que le script fonctionne et que les résultats sont compréhensibles.

## Bonus (uniquement si tout le reste est terminé)

- [ ] Bonus A : rechercher une prochaine date d'arrivée libre dans l'année à venir.
- [ ] Bonus B : créer `bonus-declencheur.sql` avec un trigger SQLite qui refuse les réservations confirmées qui se chevauchent.
- [ ] Tester le trigger avec deux insertions SQL directes.
- [ ] Répondre à la question : le trigger rend-il `BEGIN IMMEDIATE` inutile ?

---

# 6. Documentation et livraison

## Documentation commune

- [ ] Compléter `NOTES.md` avec la répartition réelle du travail.
- [ ] Décrire l'architecture et les classes ajoutées.
- [ ] Documenter au moins 5 cas limites : exigence, cas, décision et vérification.
- [ ] Ajouter la table de décision des pénalités d'annulation.
- [ ] Répondre aux questions 1 à 7 du sujet.
- [ ] Décrire un bogue instructif rencontré et sa correction.
- [ ] Ajouter les captures d'écran : devis, refus, réservation et annulation.

## Documents individuels

- [ ] Chaque personne crée `journal/journal-ETU<numéro>.md`.
- [ ] Chaque personne complète son journal avec date/heure, tâche, hash du commit et test réalisé.
- [ ] Chaque personne crée `journal/journal-ia-ETU<numéro>.md`.
- [ ] Chaque personne déclare l'utilisation de l'IA et précise ce qu'elle a gardé, modifié ou rejeté.
- [ ] Vérifier que les hashes indiqués correspondent à des commits réellement poussés.

## Git et livraison finale

- [ ] Vérifier `git status` : aucun fichier nécessaire oublié.
- [ ] Vérifier l'historique des commits de chaque membre.
- [ ] Créer le tag `niveau-1` après validation du niveau 1.
- [ ] Créer le tag `niveau-2` après validation du niveau 2.
- [ ] Créer le tag `niveau-3` après validation du niveau 3.
- [ ] Pousser les tags avec `git push --tags`.
- [ ] Pousser tous les derniers commits.
- [ ] Vérifier le dépôt GitHub dans une fenêtre privée.
- [ ] Copier l'adresse du dépôt public pour la remise.

---

## Ordre de priorité si le temps manque

1. Projet Flight PHP qui démarre + dépôt GitHub et premier commit.
2. Niveau 1 complet : validation et disponibilité.
3. Niveau 2 complet : prix, remises, taxe et acompte.
4. Niveau 3 complet : annulation et réservation transactionnelle.
5. Intégration des routes et tests du parcours complet.
6. `concurrence.php`, journaux, `NOTES.md` et captures.
7. Bonus seulement si tout le reste est fonctionnel.

**Règle de travail :** A et B développent leurs lots dans des fichiers séparés, font leurs commits et leurs tests séparément. Ils ne fusionnent les fonctionnalités qu'à l'étape 4, en respectant le contrat commun fixé au départ.
