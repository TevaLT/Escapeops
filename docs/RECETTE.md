# Rapport de recette

**Projet :** EscapeOps (client fictif « Les Archives Obscures »)
**Version :** branche `feature/e2-equipement-critique` (incident INC-TEV-01 et extension E2 compris), candidate au tag `v1.0`
**Date :** vendredi 11 décembre 2026
**Environnement :** PHP 8.5 (`php -S`, `composer serve`), MySQL 8.4.13 dans le conteneur `escapeops-db`, base reconstruite par `composer db:reset` (migrations 001 à 005 puis `seed.sql`, dates relatives au jour courant)

Méthode : requêtes HTTP réelles sur l'application (formulaires avec jeton CSRF, comptes de test du README), contrôle de l'état en base après chaque action. Les tests automatisés (`composer test`, 16 suites, SQLite en mémoire) ont été lancés avant la recette : tous verts.

| ID | Fonction / règle | Précondition | Action | Résultat attendu | Résultat obtenu | Statut |
|---|---|---|---|---|---|---|
| T01 | E1 option exclusive | Session 5 sous option `EN_ATTENTE` (jeu d'essai) | Le groupe B réserve la session 5 | Refus, créneau gardé pour le premier groupe | 409, « option jusqu'à 09 h 22 : réessayez après cette heure » | ✅ |
| T02 | E1 cas nominal | Session 6 libre | Le groupe A réserve la session 6 | Option posée, page de suivi | 303 vers `/reservations/{jeton}`, réservation `EN_ATTENTE` | ✅ |
| T03 | E1 refus | T02 fait | Le groupe C réserve la session 6 juste après | Refus | 409 | ✅ |
| T04 | Validation des saisies | Session 4 libre | Contact `pasunmail`, 99 joueurs | Erreurs par champ, rien d'enregistré | 422, « adresse e-mail ou numéro de téléphone valide », « de 3 à 6 joueurs » | ✅ |
| T05 | E5 conflit de game master | Camille anime la session 2 (18 h 00 - 19 h 00) | Le responsable l'affecte à la session 6 (18 h 30) | Refus avec la session en conflit | 422, « déjà « Le Cabinet des Ombres » le vendredi 11 décembre · 18 h 00 » ; session 6 sans GM | ✅ |
| T06 | E5 cas nominal | David libre à 19 h 20 | Le responsable affecte David à la session 3 | Affectation enregistrée | 303, `id_game_master = 4` | ✅ |
| T07 | Droits (E5) | Connecté en game master | Camille tente une affectation | Refus | 403 | ✅ |
| T08 | E10 checklist 2/3 | Session 3 affectée à David | David coche 2 points sur 3 | Checklist refusée, session toujours « prévue » | 422, statut `PREVUE` | ✅ |
| T09 | E10 refus de démarrage | T08 fait | David demande `EN_COURS` | Refus « salle non prête » | 422, statut `PREVUE` | ✅ |
| T10 | E10 cas nominal | T09 fait | David coche les 3 points | Session prête | 303, statut `PRETE` | ✅ |
| T11 | Droits (E10) | Session 3 affectée à David | Camille envoie la checklist de la session 3 | Refus | 403 | ✅ |
| T12 | Démarrage | Session `PRETE` | David démarre la session | Session en cours | 303, statut `EN_COURS` | ✅ |
| T13 | E2 équipement non critique | Salle 1, coffre à code non critique | Incident critique et bloquant sur le coffre | Pas de fermeture de la salle | 303 ; API : créneau 3 toujours `LIBRE` | ✅ |
| T14 | E2 équipement critique (US-90) | Porte secrète critique | Incident critique et bloquant sur la porte | Salle fermée aux réservations, équipement hors service | 303 ; équipement `HORS_SERVICE` ; API : créneaux 2 et 3 `SALLE_FERMEE` | ✅ |
| T15 | E2 réservation refusée | T14 fait | Un groupe réserve la session 3 | Refus | 409 | ✅ |
| T16 | E2 à recontacter (US-91) | T14 fait | Le responsable ouvre `/gestion` | Groupe confirmé listé « à recontacter », réservation gardée | Compteur « à recontacter : 1 » et liste avec le contact | ✅ |
| T17 | Droits (E2) | T14 fait | Camille résout l'incident | Refus | 403 | ✅ |
| T18 | E2 réouverture (US-92) | T14 fait | Le responsable résout l'incident | Salle rouverte, équipement disponible | 303 ; équipement `DISPONIBLE` ; API : créneau 3 de nouveau `LIBRE` | ✅ |
| T19 | API E1 (US-52, US-54) | Session 5 sous option | `POST /api/reservations` sur la session 5 | Même règle que le formulaire | 409 | ✅ |
| T20 | API droits (US-53) | Sans connexion | `POST /api/incidents` | Refus | 401 | ✅ |
| T21 | Droits | Connecté en game master | `GET /gestion` | Refus | 403 | ✅ |
| T22 | XSS | Session 4 libre | Nom de groupe `<script>alert(1)</script>` puis page de suivi | Texte affiché échappé | 0 occurrence de `<script>alert` dans la page | ✅ |
| T23 | Accents (UTF-8) | — | Incident « Porte secrète bloquée » | Texte enregistré en UTF-8 | `C3A8` (è) présent en base | ✅ |
| T24 | Sauvegarde et restauration (US-82) | Base du jeu d'essai | `mysqldump`, `DROP DATABASE`, restauration | Base identique | Comptes de lignes de 8 tables (utilisateur, salle, équipement, session, réservation, incident, historique, checklist), 2 vues, 1 procédure, 1 trigger, colonne `salle_fermee` : identiques avant et après ; trigger et `CALL sp_bilan_salle(1)` fonctionnent | ✅ |
| T25 | Sécurité « Mes réservations » (US-81) | Famille Martin a une réservation (`martin@example.test`) | Un intrus pose une option avec `martin@example.test`, puis se connecte avec ce contact et son propre code | Il ne voit que sa propre réservation | Avant correctif : la réservation de la famille Martin et son lien secret étaient visibles. Après : « Intrus » visible, « Famille Martin » absente | ✅ (après correctif) |
| T26 | En-têtes HTTP (US-81) | — | `curl -I /` et `curl -I /nexistepas` | CSP, `X-Frame-Options`, `nosniff`, `Referrer-Policy` | Présents sur la page 200 et sur la page 404 | ✅ |

### Complément v1.1 : extensions E6 et E9 (11/12, MySQL 8.4, base neuve)

| ID | Fonction / règle | Précondition | Action | Résultat attendu | Résultat obtenu | Statut |
|---|---|---|---|---|---|---|
| T27 | E6 démarrage | Session 3 : David affecté, checklist 3/3 | David démarre la partie | En cours | 303, statut `EN_COURS` | ✅ |
| T28 | E6 incident mineur | T27 fait | Incident mineur dans la salle | Rien ne change | 303, statut `EN_COURS` | ✅ |
| T29 | E6 interruption (US-93) | T27 fait | Incident critique, non bloquant, sans équipement | Partie interrompue | 303, statut `INTERROMPUE`, aucune autre session `EN_COURS` touchée | ✅ |
| T30 | E6 droits (US-94) | Session interrompue | David tente la reprise | Refus | 403 | ✅ |
| T31 | E6 état forgé | Session interrompue | Le responsable envoie `etat=INTERROMPUE` | Refus | 422 | ✅ |
| T32 | E6 reprise (US-94, US-95) | Session interrompue | Le responsable clique « Reprendre la partie » | En cours, trace complète | 303 ; historique : Prévue → Prête → En cours → Interrompue → En cours | ✅ |
| T33 | E9 sous le seuil (US-96) | Salle 2 sans contrôle | 9 parties terminées + 3 annulées | Pas de badge | « Encore 1 partie(s) avant le prochain contrôle » | ✅ |
| T34 | E9 seuil atteint (US-96) | T33 fait | 10e partie terminée | Badge sur la fiche et au tableau de bord | « Contrôle à prévoir · 10 parties terminées depuis le dernier contrôle (seuil : 10) », badge sur la carte de la salle | ✅ |
| T35 | E9 droits (US-97) | T34 fait | David enregistre un contrôle | Refus | 403 | ✅ |
| T36 | E9 contrôle (US-97) | T34 fait | Le responsable enregistre un contrôle avec commentaire | Compteur à zéro | 303 ; ligne `controle_salle` (responsable, date, commentaire) ; « Encore 10 partie(s) » ; plus aucun badge au tableau de bord | ✅ |
| T37 | Calendrier (US-110) | Jeu d'essai remis à zéro | Le responsable ouvre `/gestion/sessions/calendrier` | Semaine courante, sessions dans leur jour | 200, « Semaine du lundi 7 décembre », sessions du vendredi 11 et du samedi 12, session annulée barrée | ✅ |
| T38 | Calendrier, date invalide | T37 fait | `?semaine=2026-02-30` puis `?semaine=2026-12-23` | Semaine courante, puis semaine du 21 | 200, « lundi 7 décembre » puis « lundi 21 décembre » | ✅ |
| T39 | Droits (calendrier) | Connecté en game master | Camille ouvre le calendrier | Refus | 403 | ✅ |
| T40 | Régie (US-111) | Connecté en game master | Camille ouvre `/espace/regie` à 10 h 58 | Une carte par salle, prochaine session et suivante | 200, 3 salles, « commence dans 7 h 32 » (18 h 30), actualisation 30 s | ✅ |
| T41 | Droits (régie) | Non connecté | Ouverture de `/espace/regie` | Renvoi vers la connexion | 302 | ✅ |
| T42 | Occupation (US-113) | Jeu d'essai | Le responsable ouvre `/gestion/occupation?jours=90` | Taux par salle et total | 200, Cabinet des Ombres 3 proposées / 2 occupées / 67 %, total 5 / 2 / 40 % | ✅ |
| T43 | Occupation, saisie et droits | T42 fait | `?jours=abc` ; puis Camille (game master) | Période par défaut ; refus | 200 sur 30 jours ; 403 | ✅ |
| T44 | Historique de maintenance (US-114) | Jeu d'essai | Le responsable ouvre la fiche salle 1 | Contrôles listés | 200, « vendredi 4 décembre », Bastien Moreau, « Contrôle complet des mécanismes, RAS. » | ✅ |

## Tests des règles contractuelles

### Règle E1 — option exclusive de 15 minutes
- cas nominal : T02, une option est posée sur un créneau libre.
- cas de refus : T01 et T03, un second groupe est refusé tant que l'option court (formulaire et API, T19).
- cas limite : expiration de l'option (créneau rendu au bout de 15 minutes, option expirée non confirmable ni annulable) couverte par `tests/slot-availability.php`, `tests/reservations.php` et `tests/incident-inc-tev-01.php` avec une horloge fixe (`FixedClock`).

### Règle E5 — un game master ne peut pas animer deux sessions qui se chevauchent
- cas nominal : T06.
- cas de refus : T05, le message nomme la session en conflit.
- cas limite : sessions qui se touchent (fin = début) et sessions annulées ignorées, couverts par `tests/game-master-conflicts.php`.

### Règle E10 — checklist d'ouverture complète avant le démarrage
- cas nominal : T10 puis T12.
- cas de refus : T08 et T09 (2/3, démarrage refusé).
- cas limite : checklist envoyée par un game master non affecté (T11), responsable autorisé, couverts aussi par `tests/checklist.php`.

## Non-régression après évolution
Évolution client EV-TEV-01 (US-70, US-71) puis extension E2 (US-90 à 92) : `composer test` rejoué après chaque lot, 16 suites vertes, et E1, E5, E10 rejoués en HTTP sur MySQL (T01 à T12) le 11/12.

## Non-régression après incident
INC-TEV-01 (US-72) : `tests/incident-inc-tev-01.php` (92 vérifications) prouve le correctif (page de refus explicite, option expirée non annulable, confirmation conditionnelle). Rejoués : toute la suite `composer test` et la recette T01 à T24.

## Anomalies connues
- Aucune anomalie bloquante. La faille de « Mes réservations » trouvée par la revue de sécurité est corrigée (T25, `docs/SECURITE.md`) ; `composer test` rejoué ensuite : 16 suites vertes.
- Risques de sécurité acceptés pour la v1.0 (limite d'essais par session, pas de limite sur la connexion du personnel ni sur la pose d'options) : voir `docs/SECURITE.md`.
- Outil de test, pas l'application : sous Git Bash, un accent passé en argument à `curl.exe` est recodé dans la page de code Windows et la description est refusée (422). Envoyé depuis un fichier UTF-8 ou depuis le navigateur, le texte est accepté (T23).
- Limites fonctionnelles déjà documentées dans `starter-kit/README.md`, section « Limites connues » (pas de migration incrémentale, `composer db:reset` destructif, etc.).
