# Journal de bord — EscapeOps

## Lundi 23 novembre 2026

### Début de journée

```text
Date : lundi 23 novembre 2026
Objectif principal : socle technique (épic 0) — une page issue de la BDD, la maquette et les règles choisies
3 tâches prioritaires :
  1. Choisir les règles et organiser le backlog
  2. Cahier des charges et MCD
  3. Installer le starter, écrire le schéma SQL et le jeu de données, premier parcours
Risque principal :
Question éventuelle :
```

### Fin de journée

```text
Réalisé :
  - Règles choisies : E1, E5, E10 (contractuelles) · E2, E6, E9 (extensions) → CHOIX_REGLES.md
  - BACKLOG.md (9 épics) et backlog-notion.csv (64 tickets) pour l'import Notion
  - CAHIER_DES_CHARGES.md à partir du template, avec les scénarios de scene_de_demonstration.txt
  - MCD : modèle Looping (Modele_de_BDD.loo), puis image sans croisement (MCD_EscapeOps.png / .svg)
  - Poste : Composer installé, pdo_mysql activé, MySQL 8.4 dans le conteneur Docker escapeops-db
  - US-01 à US-07 : starter Slim + Medoo, 001_schema.sql (10 tables), seed.sql (dates relatives),
    composer db:reset, vitrine / et /salles/{id}, horloge injectable (Clock, FixedClock)
  - US-50 : GET /api/rooms et /api/rooms/{id} (404 JSON si inconnu) · contrat docs/API.md
Non terminé :
  - Commit et push du code (US-06) : en attente de validation
Problème rencontré :
  - MySQL était en UTC : décalage d'une heure avec PHP
Décision importante :
  - Fuseau Europe/Paris appliqué à PHP ET à la connexion MySQL (les règles E1 et E5 comparent des heures)
  - Ordre des règles mercredi : E1, puis E5, puis E10 (la plus risquée d'abord)
  - Dossier enseignant/ à ne pas mettre dans le dépôt (cartes d'incident et d'évolution)
Tests effectués :
  - composer test vert (contrat JSON, disponibilité des créneaux et E1 avec FixedClock)
  - Codes HTTP des routes vérifiés, pages contrôlées dans le navigateur
Premier objectif de demain : authentification et rôles (épic 1)
```

## Mardi 24 novembre 2026

### Début de journée

```text
Date : mardi 24 novembre 2026
Objectif principal : authentification, rôles et socle métier (épics 1 et 2)
3 tâches prioritaires :
  1. Connexion / déconnexion et rôles (US-10, US-11)
  2. Protection CSRF et invariant de modification du planning (US-12, US-13)
  3. CRUD des sessions et réservation d'un groupe (US-22, US-23)
Risque principal : prendre du retard sur l'épic 2 avant les règles E1/E5/E10 de mercredi
Question éventuelle :
```

### Point de mi-journée (matin)

```text
Réalisé :
  - US-10 : /connexion, /deconnexion, password_verify, session_regenerate_id, cookie HttpOnly + SameSite
  - US-11 : rôles ADMIN / RESPONSABLE / GAME_MASTER, middleware RequireRole (302, 403, 401/403 JSON)
  - US-12 : jeton CSRF obligatoire sur tous les POST HTML (403 sinon)
  - US-13 : Authorization::denyUnlessCanManagePlanning ; un game master reçoit 403 sur /gestion
Non terminé :
  - US-13 à brancher dans le futur SessionService (US-22)
Problème rencontré :
Décision importante :
  - l'API /api n'utilise pas de jeton CSRF : elle n'accepte que du JSON (415 sinon)
  - les droits sont vérifiés à deux niveaux : middleware de route ET service
Tests effectués :
  - composer test : tests/auth-roles.php (34 vérifications) vert
  - parcours manuel : connexion sans jeton 403, mauvais mot de passe 401,
    game master sur /gestion 403, responsable 200, déconnexion sans jeton 403, saisie HTML échappée
Autres actions :
  - .gitignore du starter-kit complété (.env.*, sauvegardes BDD, fichiers Windows) et .gitignore racine créé (*.lo1)
  - Documentation mise à jour : README, docs/API.md (erreurs 401/403), docs/ARCHITECTURE.md
  - Backlog (.md et .csv) : US-10 à US-13 « Fait », US-20 à US-29 « En cours »
  - Deux commits faits sans validation puis annulés (git reset, fichiers intacts) :
    règle posée, aucun commit sans accord explicite
```

### Après-midi

```text
US-22 — CRUD des sessions (responsable) :
  - /gestion/sessions : planning (salle, game master, groupe confirmé, état)
  - création et modification : salle + début, fin calculée = début + durée de la salle
  - refus : salle inconnue, date invalide ou passée, salle déjà occupée (remise en état comprise),
    modification d'une session qui n'est plus « prévue »
  - US-13 terminé : SessionService::create/update commencent par Authorization::denyUnlessCanManagePlanning
Décision importante :
  - pas de suppression : une session sera annulée (état ANNULEE, US-27) pour garder l'historique
  - seule une session PREVUE se modifie : une session PRETE a déjà sa checklist (E10)
  - la jointure du planning (session + salle + GM + réservation) deviendra la vue v_planning_detaille (US-62)
Tests effectués :
  - tests/sessions.php (30 vérifications, SessionService réel sur SQLite en mémoire) vert
  - serveur + MySQL : création 303, conflit 422, date passée 422, sans CSRF 403,
    session PRETE non modifiable 422, id inconnu 404, game master 403, anonyme → /connexion
```

Suite de l'épic 2 :
  - US-20 : bouton « Réserver » sur les créneaux libres de la vitrine
  - US-23 : réservation publique (/sessions/{id}/reserver) : transaction + SELECT ... FOR UPDATE,
    refus 409 si passé / annulé / déjà confirmé / en option, 422 si groupe, contact ou nombre de joueurs invalide
  - US-27 : cycle PREVUE → PRETE → EN_COURS → TERMINEE, ou ANNULEE (fiche /espace/sessions/{id})
  - US-28 : tableau de bord /gestion (état des salles, prochaines sessions, incidents ouverts)
  - US-29 : filtres du planning par salle, date et état, « aucun résultat »
  - US-21 : CRUD des salles · US-25 : équipements N–N · US-24 : fiches game master · US-26 : incidents
```

### Fin de journée

```text
Réalisé :
  - Épic 1 complet (US-10 à US-13) et épic 2 complet (US-20 à US-29)
  - Jalon atteint : le responsable crée une session, un groupe la réserve sans compte,
    elle apparaît au tableau de bord et dans le planning
Non terminé :
  - rien sur les épics 1 et 2
Problème rencontré :
  - un nom accentué envoyé dans un mauvais encodage était tronqué en silence par MySQL
    (« Les Enquêteurs » → « Les Enqu ») : les textes non UTF-8 sont désormais refusés (Field::text)
Décision importante :
  - droits repris du cahier des charges (§ 3) : le game master affecté prépare, démarre et termine
    SA session ; seul le responsable (ou l'admin) annule, gère le planning et résout les incidents
  - annuler une session garde la réservation et la marque « à recontacter »
  - une salle qui a des sessions ou des incidents n'est pas supprimée (historique conservé)
  - vues SQL repérées pour jeudi : v_planning_detaille = SessionRepository::search,
    v_dashboard_exploitation = DashboardRepository::roomStatus
Tests effectués :
  - composer test : 180 vérifications vertes (7 fichiers, dont 4 sur SQLite en mémoire)
  - serveur + MySQL : toutes les pages pour chaque rôle (200 / 403), parcours du jalon,
    refus de réservation (409 / 422 / 403 CSRF), cycle d'états, XSS échappé
Premier objectif de demain : E1 — option de 15 minutes (US-30 à US-34)
```

## Mercredi 25 novembre 2026

### Début de journée

```text
Date : mercredi 25 novembre 2026
Objectif principal : les 3 règles contractuelles avec leurs refus (E1, E5, E10), puis l'API JSON
3 tâches prioritaires :
  1. E1 — option de 15 minutes : pose, blocage, expiration, confirmation hors délai (US-30 à US-34)
  2. E5 — game master unique : affectation, conflit, créneaux jointifs, démarrage sans GM (US-35 à US-38)
  3. E10 — checklist 3/3 avant PRETE, contrôlée côté serveur (US-39 à US-42)
Risque principal : E1 (temps et concurrence) — d'où l'ordre E1, puis E5, puis E10
Question éventuelle :
```

### Point de mi-journée (matin)

```text
Réalisé :
  - E1 (US-30 à US-34) : « Réserver » pose une option EN_ATTENTE, échéance = maintenant + 15 min,
    et redirige vers une page de suivi /reservations/{jeton} (lien secret, sans compte) :
    confirmer dans le délai, ou libérer le créneau
      · pendant l'option : groupe B refusé (409) « Ce créneau est en option jusqu'à 10 h 02 … »
      · à 15 min pile : l'option a expiré, le créneau redevient réservable (aucune tâche planifiée)
      · confirmation hors délai : 409 « Votre option a expiré à … », la ligne reste EN_ATTENTE
      · confirmation refusée aussi si la session a été annulée entre-temps
  - E5 (US-35 à US-38) : game master facultatif dans le formulaire de session et affectation sur la fiche
    (remplacer ou retirer tant que la session est prévue ou prête) ; refus si chevauchement
    (a.début < b.fin ET b.début < a.fin), créneaux jointifs acceptés ; démarrage sans GM refusé
  - E10 (US-39 à US-42) : checklist (salle rangée, matériel testé, sécurité vérifiée) sur la fiche session,
    remplie par le game master affecté ; 2/3 → enregistrée mais « salle non prête » ; 3/3 → PRETE ;
    historique des checklists affiché sur la fiche
Non terminé :
  - API JSON (US-51 à US-55) : cet après-midi
Problème rencontré :
  - le scénario « démarrer sans game master » était impossible à montrer : une session ne devient PRETE
    qu'avec la checklist de son GM. Solution : le responsable peut retirer ou remplacer le GM
    d'une session prête (cas réel : GM absent), et le démarrage est alors refusé
Décision importante :
  - colonne reservation.jeton (CHAR(32), UNIQUE) ajoutée à 001_schema.sql : rien n'est livré,
    la base se reconstruit avec composer db:reset ; jetons fixes dans le seed pour la démo
  - une option expirée n'est pas réécrite en base : son état « expirée » est calculé (ReservationOption)
  - le bouton « Marquer prête » disparaît : on passe à PRETE uniquement par la checklist ;
    un POST forgé etat=PRETE est refusé côté serveur, même pour l'admin
  - seul le game master affecté remplit la checklist (c'est son nom qui est enregistré)
  - chaque checklist envoyée est gardée, complète ou non (traçabilité demandée par le cahier des charges)
  - pas de temps de remise en état pour E5 : il concerne la salle, pas le game master
Tests effectués :
  - composer test : 272 vérifications vertes (9 fichiers ; nouveaux : game-master-conflicts.php, checklist.php,
    reservations.php réécrit pour E1)
  - serveur + MySQL : option 303 → page de suivi, B refusé 409, confirmation 303 puis 409 si répétée,
    option expirée 409, jeton inconnu 404, POST sans CSRF 403 ; conflit Camille 422 avec message,
    créneau jointif David 303, game master sur /gestion 403 ; checklist 2/3 422, POST forgé PRETE 422,
    autre GM 403, 3/3 303 → Prête ; GM retiré puis « Démarrer » 422 « aucun game master affecté »
  - CI : la vérification du formulaire de réservation cherche le nouveau bouton, contrôles E1 ajoutés
```

### Évolution client EV-TEV-01 (issue #8) — « Une checklist ne remplace pas un game master »

```text
Reçu : mercredi 25/11, ticket d'évolution croisée E10 + E5 (affecté par l'enseignant)
Démarche :
  1. analyse d'impact rédigée AVANT le code : starter-kit/docs/evolutions/EV-TEV-01.md
     (besoin reformulé, composants, migration, cas de recette, estimation ≈ 1 h 30, risques)
  2. constat : la faille signalée par la cliente existait bel et bien chez nous depuis ce matin :
     retirer le game master d'une session « Prête » la laissait « Prête » sans animateur
  3. code, tests, recette dans le navigateur, documentation
Réalisé :
  - PRETE exige checklist 3/3 ET game master affecté, admissible (compte GAME_MASTER), sans conflit E5 ;
    un POST forgé etat=PRETE sans game master → 422 « Une checklist ne remplace pas un animateur »
  - retirer l'unique game master d'une session prête la repasse à PREVUE (« personnel manquant ») ;
    les réservations ne sont pas touchées ; le nouveau game master revalide la checklist
  - remplacer un game master par un autre (disponible) : la session reste prête
  - une session EN_COURS n'est jamais modifiée (affectation refusée)
Décision importante (ADR-001 dans la fiche) :
  - état STOCKÉ (session.statut repasse à PREVUE) plutôt que calculé : planning, filtres, tableau de bord,
    API et vues SQL de jeudi lisent le même champ ; le trigger US-60 tracera PRETE → PREVUE
  - game master et état écrits dans un seul UPDATE ... WHERE statut = <état lu> (concurrence avec un démarrage)
  - le contrôle « aucun game master » d'un démarrage passe avant celui du cycle d'états :
    un POST forgé etat=EN_COURS reçoit le motif E5
Non traité (noté dans la fiche) :
  - suppression d'un compte game master (ON DELETE SET NULL) : aucun écran ne le permet aujourd'hui
Tests effectués :
  - tests/evolution-ev-tev-01.php (26 vérifications, les 4 critères d'acceptation + 2 cas limites)
  - composer test : 299 vérifications vertes, E1 / E5 / E10 inchangés
  - serveur + MySQL, session 7 : retrait de David → « Prévue » + bandeau ; PRETE forgé 422 ; EN_COURS forgé 422 ;
    David réaffecté, checklist 3/3 → « Prête »
```

### Améliorations de l'existant (après l'évolution)

```text
Réalisé :
  - MCD : attributs a_recontacter et jeton ajoutés à RESERVATION (SVG + PNG régénéré) ;
    cahier des charges § 7 à jour. Le modèle Looping (.loo, binaire) reste à compléter à la main
  - vitrine et API GET /api/rooms/{id} : « En option jusqu'à 11 h 05 » (champ optionJusqua, docs/API.md)
  - planning et tableau de bord : option en cours visible (groupe + échéance), « personnel manquant »
    sur les sessions prévues ou prêtes sans game master
  - page de suivi /reservations/{jeton} : en-têtes Referrer-Policy: no-referrer et Cache-Control: no-store
    (le jeton est la seule clé du groupe)
  - nettoyage : assignGameMaster renvoie l'état avant/après (plus de double lecture dans le contrôleur) ;
    fonction errorMessage() commune aux tests
Problème rencontré :
  - un remplacement de texte par script a vidé tests/evolution-ev-tev-01.php (fichier pas encore versionné) ;
    fichier réécrit à l'identique, même nombre de vérifications. Leçon : commiter plus souvent
Tests effectués :
  - composer test : 302 vérifications vertes
  - serveur + MySQL : vitrine, API, planning, tableau de bord et en-têtes vérifiés
```

### Ajout d'un game master par le responsable

```text
Demande : le responsable doit pouvoir ajouter des game masters (constituer son équipe) sans passer par la base
Réalisé :
  - /gestion/game-masters/nouveau : prénom, nom, e-mail (identifiant de connexion), mot de passe initial + confirmation
  - GameMasterService::create : droit vérifié dans le service (responsable ou admin), rôle forcé à GAME_MASTER,
    e-mail normalisé en minuscules et unique, mot de passe ≥ 10 caractères avec lettre et chiffre, password_hash
Décision importante :
  - le cahier des charges (§ 3) réservait « gérer les comptes » à l'admin ; on ouvre au responsable la seule création
    de comptes game master. Il ne peut créer ni responsable ni admin (un champ role forgé est ignoré)
  - le mot de passe initial est transmis de vive voix (aucun e-mail envoyé) ; pas encore de changement de mot de passe
    par le game master : piste d'amélioration
Tests effectués :
  - tests/game-master-accounts.php (22 vérifications) ; composer test : 324 vérifications vertes
  - serveur + MySQL : formulaire invalide 422 (mots de passe non réaffichés), création 303, game master 403,
    connexion du nouveau compte 303 puis 403 sur /gestion, nouveau compte proposé à l'affectation des sessions
```

### « Mes réservations » : accès client sans compte

```text
Demande : « une connexion pour un client ». Choix validé : retrouver ses réservations sans créer de compte
(le cahier des charges § 3 et la règle E1 prévoient un public sans compte)
Réalisé :
  - chaque option reçoit un code de suivi de 8 caractères (alphabet sans 0/O, 1/I/L), affiché sur la page de suivi
    et dans le message de confirmation ; colonne reservation.code_suivi (001_schema, base reconstruite) ; MCD mis à jour
  - /mes-reservations : contact (e-mail ou téléphone) + code → liste de toutes les réservations faites avec ce contact,
    avec l'état de l'option calculé et le lien « Confirmer ou libérer »
  - contact comparé sous forme normalisée (e-mail en minuscules, téléphone sans espaces/points/tirets), en PHP et en SQL
Sécurité :
  - même message que le contact ou le code soit faux ; 5 échecs max par quart d'heure et par session (429)
  - accès rangé sous une clé de session distincte du personnel : aucun droit sur /espace ni /gestion ;
    session_regenerate_id à l'entrée et à la sortie ; page en no-store / no-referrer (elle liste les liens secrets)
  - limite connue : le compteur d'échecs est lié à la session (un attaquant peut changer de cookie). Acceptable ici
    vu la taille du code (31^8) ; une limitation par adresse IP serait l'étape suivante
Tests effectués :
  - tests/client-access.php ; composer test : 350 vérifications vertes
  - serveur + MySQL : mauvais code 422, bon code (e-mail en majuscules, code en minuscules avec tiret) 303 → liste,
    téléphone saisi sans espaces 303, client sur /espace → /connexion, « Quitter » 303, 5 échecs 422 puis 429
```

### « Mes réservations » : historique des parties

```text
Réalisé :
  - la page se divise en « À venir » (option en cours ou réservation confirmée, la plus proche d'abord)
    et « Historique des parties » (la plus récente d'abord), avec le résultat de chaque partie :
    jouée, en cours, interrompue, session annulée par les Archives, réservation annulée, option expirée, non jouée
  - compteur « N parties jouées » ; règles pures dans Domain/ClientHistory
Décision : l'état de la session prime sur l'heure (une session terminée n'est jamais « à venir », même si
  son horaire est dans le futur). Découvert sur le jeu de démo : la session 1 est TERMINEE mais datée de 14 h aujourd'hui
Tests effectués : composer test : 358 vérifications vertes ; page vérifiée avec team.enigme@example.test + TEAM-2345
```

### Après-midi : roadmap, PR #1, API JSON (épic 4) et SQL avancé (épic 5)

```text
Organisation :
  - ROADMAP.md écrit (jalons jusqu'à vendredi, ordre de sacrifice) ; le travail non commité depuis b9af613
    est découpé en 4 commits sur feature/comptes-gm-espace-client, fusionné dans main (PR #1)
  - nouvelle branche feature/api-us-51-55 ; l'épic 5 est confié en parallèle à un agent, avec une liste
    de fichiers réservés à chacun pour ne pas se marcher dessus
API (US-51 à US-55) :
  - GET /api/sessions?roomId=&date= : informations publiques seulement (ni GM ni groupe), disponibilité
    calculée par SlotAvailability comme la vitrine ; filtre mal formé → 422 (jamais ignoré en silence)
  - POST /api/reservations → ReservationService::placeOption tel quel (201 + Location, 409, 422 par champ, 404, 415, 400)
  - GET /api/reservations/{jeton} et POST …/confirmation → 409 OPTION_EXPIRED après 15 min
  - POST /api/incidents → RequireRole (401/403 JSON) puis IncidentService::report qui revérifie le droit
  - 404 JSON sur toute adresse inconnue sous /api (avant : page HTML de Slim, contraire au contrat)
Décisions :
  - la réservation est désignée par son jeton secret et non par un id : un id se devine (et se confirmerait)
  - contrôleurs dans src/Controller/Api/ sans règle métier : ils renomment les champs (nbJoueurs → nb_joueurs)
    et traduisent les exceptions en codes HTTP ; un seul ReservationService partagé site/API dans index.php
SQL avancé (US-60 à US-64) :
  - 002 : v_planning_detaille (SessionRepository::search → planning, tableau de bord, espace GM, GET /api/sessions)
          v_dashboard_exploitation (état des salles du tableau de bord)
  - 003 : sp_bilan_salle(id) appelée par RoomRepository::bilan(), bloc « Bilan d'exploitation » sur /gestion/salles/{id}
  - 004 : trg_session_history, une ligne dans historique_session à chaque changement de statut, aucune sinon
Problème rencontré :
  - en local, CREATE TRIGGER refusé (erreur 1419) : MySQL 8.4 active le journal binaire et le compte escapeops
    n'est pas root. Correctif : log_bin_trust_function_creators=1 (option docker run dans le README, SET PERSIST
    une fois pour un conteneur existant). Même piège dans la CI (compte bts) : étape ajoutée avant db:reset
Tests effectués :
  - tests/api.php (44) et tests/sql-advanced.php (25) ; composer test : 14 suites, 431 vérifications vertes (427 + 4 scénarios JSON)
  - serveur + MySQL : sessions 200/422/404, option 201 puis groupe B 409 « en option jusqu'à 13 h 19 »,
    confirmation 200 → créneau COMPLET, 415, incident sans connexion 401, adresse inconnue 404 JSON
  - CI : nouvelles vérifications API + vues, CALL et trigger sur le vrai MySQL
Reste : créer le trigger sur la base locale puis db:reset, captures de preuve US-65
```

### Fin d'après-midi : trigger créé sur la base locale

```text
Problème : SET PERSIST refusé d'abord (erreur 1045, mauvais mot de passe root saisi), puis accepté
Résultat : composer db:reset → 001, 002, 003, 004 et seed sans erreur
Vérification sur MySQL : trg_session_history présent (AFTER UPDATE ON session) ;
  session 2 PREVUE → PRETE : 1 ligne dans historique_session ; même statut réécrit ou autre colonne modifiée : aucune ligne
  v_dashboard_exploitation et CALL sp_bilan_salle(1) répondent ; base remise à zéro ensuite (db:reset)
Preuves : MCD avant/après « Mes réservations » dans docs/preuves/
```

### Preuves US-65

```text
Réalisé : 12 captures dans docs/preuves/us-65/, index docs/preuves/US-65.md
  - trigger déclenché depuis l'application (le responsable annule la session 3) : avant / après / condition fausse
  - CALL sp_bilan_salle, extrait de RoomRepository::bilan, page /gestion/salles/1
  - les 2 vues dans MySQL, extraits de SessionRepository::search et DashboardRepository::roomStatus,
    pages /gestion/sessions et /gestion, GET /api/sessions
Problèmes rencontrés :
  - un UPDATE fait dans le client mysql date l'historique en UTC (13 h 44 au lieu de 14 h 44) : le client
    n'a pas le fuseau de l'application. Déclenché depuis l'application, l'heure est juste (Europe/Paris)
  - le client mysql sortait « Énigme » en latin1 : --default-character-set=utf8mb4
Base remise à zéro ensuite (composer db:reset)
```

### Bilan de mercredi 25/11

```text
Fait : règles E1/E5/E10, évolution EV-TEV-01 (réponse envoyée à la cliente, issue #8),
  comptes GM et « Mes réservations », API JSON (US-51 à 55), SQL avancé (US-60 à 65) avec preuves
Tests : composer test vert (14 suites)
Git : PR #1, #2, #3 fusionnées ; branche docs/preuves-ev-tev-01 poussée
Notion : doublons supprimés, 68 tickets (52 faits, 16 à faire)
Demain : fusionner la PR, fermer l'issue #8, incident US-72, puis extension E2 ou E9
```

## Jeudi 26 novembre 2026

### Jeudi 26/11 — matin

```text
Réalisé :
  - PR docs/preuves-ev-tev-01 fusionnée (#5) ; issue #8 (EV-TEV-01) fermée
  - Livrables : docs/MLD.md (10 tables, notation textuelle + erDiagram) ; docs/cas-utilisation.md
    (acteurs, diagramme de 18 cas, 4 fiches : E1, E5, E10, « Mes réservations ») ;
    starter-kit/README.md : sections « Déploiement » et « Limites connues »
  - Incident imposé INC-TEV-01 (US-72), issue #13 du dépôt de l'enseignant :
    « option peut-être confirmée après 15 min » (E1)
      · qualifié selon le protocole : analyse statique, puis 16 essais sur MySQL (interface avec onglet ancien,
        API, formulaires forgés, bornes à la seconde), dont un onglet resté ouvert 15 min 20 s sans aucun SQL
      · défaut E1 NON reproduit : 409 à chaque fois, base inchangée, créneau bien libéré (autre groupe 201)
      · cause probable du signalement : la page de refus ressemblait à une confirmation (même titre,
        récapitulatif, code de suivi), et « Libérer le créneau » restait affiché sur une option expirée,
        avec un message faux (« le créneau est de nouveau proposé » alors qu'un autre groupe le tenait)
      · corrigé : (1) page de refus explicite, titre « Réservation non enregistrée : option expirée »,
        un message unique, disponibilité réelle du créneau calculée par le service (slotAfterExpiry) ;
        (2) bouton masqué, annulation d'une option expirée refusée en 409 côté serveur ;
        (3) durcissement : UPDATE conditionnel changeStatusIf + rowCount, relecture en FOR UPDATE
      · rapport docs/incidents/INC-TEV-01.md, texte de l'issue de suivi et réponse à la testeuse
        dans le même dossier ; preuves docs/preuves/inc-tev-01/
Non terminé :
  - commit et PR fix/inc-tev-01, création de l'issue de suivi, réponse sur #13
Problèmes rencontrés :
  - sous Windows, curl n'envoie pas en UTF-8 un nom de groupe accentué passé en argument
    (« Groupe B (expirée) » → 422 « Indiquez le nom de votre groupe ») : noms écrits sans accent dans les essais
  - le client mysql tourne en UTC (NOW() = 08:26 quand l'application est à 09:26) : pour vieillir une option,
    SET time_zone = 'Europe/Paris' d'abord, sinon elle paraîtrait expirée une heure trop tôt
Décisions importantes :
  - une option expirée qu'on tente de « libérer » reçoit un 409 plutôt qu'une annulation silencieuse :
    elle ne garde déjà plus rien, et la passer à ANNULEE effacerait qu'elle a expiré (historique, « Mes réservations »)
  - le titre de la page de refus dit d'abord que rien n'a été fait, et pourquoi ; le nom de la salle passe en dessous
  - le correctif ne touche pas à la règle E1 elle-même : l'expiration reste calculée, jamais écrite en base
Tests effectués :
  - tests/incident-inc-tev-01.php (nouveau, 92 vérifications) : 33 échecs sur l'ancien code (241987b), vert après
  - tests/reservations.php : 3 vérifications ajoutées, 4 échecs avant, vert après
  - composer test : 15 suites vertes, 0 échec ; E1, E5 et E10 inchangés
  - vérification MySQL 8.4 après correction : 6 scénarios conformes, dont 2 confirmations simultanées → 1 seule CONFIRMEE (voir apres-correction.md)
Reste : commit + PR fix/inc-tev-01, issue de suivi, réponse sur #13, puis extension E2 cet après-midi
```

### Jeudi 26/11 — après-midi

```text
Réalisé :
  - Incident INC-TEV-01 commité (13bb2d1 livrables, b1d7d5e correctif) et poussé sur fix/inc-tev-01
  - Extension E2 « Le mécanisme critique est hors service » (US-90 à US-92), branche feature/e2-equipement-critique
      · US-90 : un incident OUVERT et bloquant sur un équipement critique ferme la salle à la réservation :
        disponibilité SALLE_FERMEE (formulaire, fiche publique, GET /api/sessions), option et confirmation refusées (409)
      · US-91 : les réservations confirmées des sessions à venir de la salle passent « à recontacter », sans être
        supprimées ; liste « À recontacter » sur /gestion (contact, bouton « Recontacté »), compteur dans la vue
      · US-92 : résoudre l'incident rouvre la salle tout de suite ; l'équipement redevient DISPONIBLE
        quand il n'a plus d'incident bloquant ouvert
      · migration 005_e2_equipement_critique.sql : colonne salle_fermee dans les deux vues, a_recontacter dans
        v_dashboard_exploitation ; même condition dans IncidentRepository::ROOM_CLOSED_SQL
  - Documentation : README (racine + starter-kit, dont la démo E2), API.md (SALLE_FERMEE), BACKLOG, CSV, Notion
    (US-72 et US-90 à 92 passés à « Fait »), ROADMAP
Non terminé :
  - PR fix/inc-tev-01, issue de suivi, réponse sur #13
  - commit de feature/e2-equipement-critique, captures E2 pour les preuves
Problèmes rencontrés :
  - le test US-62 compare search() à l'ancienne requête clé par clé : la nouvelle colonne salle_fermee le faisait
    échouer ; la comparaison met cette colonne de côté et un test vérifie qu'elle vaut 0 sans panne
  - SessionRepository::search() liste les colonnes de la vue une par une : sans y ajouter salle_fermee,
    l'API voyait encore le créneau LIBRE (repéré par tests/extension-e2.php)
Décisions importantes :
  - la fermeture est calculée à partir des incidents ouverts, jamais écrite (comme l'expiration E1) :
    impossible d'oublier de rouvrir la salle
  - seul un incident bloquant sur un équipement CRITIQUE ferme les réservations ; un incident bloquant
    sans équipement ou sur un équipement non critique garde l'état « Bloquée » du tableau de bord (US-28 inchangé)
  - à la résolution, les groupes restent « à recontacter » jusqu'au clic sur « Recontacté » :
    le responsable a pu leur annoncer l'annulation entre-temps
  - SALLE_FERMEE passe avant COMPLET et EN_OPTION : c'est la vraie raison pour laquelle personne ne peut réserver
Tests effectués :
  - tests/extension-e2.php (nouveau, 46 vérifications) : non critique · critique · résolution, 2 incidents sur le
    même équipement, sessions passées et autre salle non touchées, droits de « Recontacté »
  - composer test : 16 suites vertes, 0 échec
  - MySQL 8.4 (composer db:reset, migrations 001 à 005 sans erreur), application lancée, scénario joué en HTTP :
      · panne du mécanisme critique déclarée par Camille → équipement HORS_SERVICE, sessions 2 et 3 de la salle 1
        SALLE_FERMEE dans l'API, fiche publique et formulaire fermés, POST /api/reservations → 409 SALLE_FERMEE ;
        « Les Curieux » (session 2) à recontacter, « Team Énigme » (session passée) non ; salle 2 intacte
      · tableau de bord : « Réservations fermées », 1 groupe à recontacter ; résolution → équipement DISPONIBLE,
        session 3 de nouveau LIBRE ; « Recontacté » : 403 pour un GM, 303 pour le responsable, puis 404
      · panne du « Coffre à code » (non critique) → salle « bloquée » au tableau de bord mais toujours réservable
      · base remise à zéro ensuite (db:reset)
Reste : captures E2, commit et PR, puis vendredi gel et recette
```

## Vendredi 11 décembre 2026 — gel, recette et livraison (épic 7)

### Fin de journée

```text
Réalisé :
  - US-80 : gel du périmètre, recette docs/RECETTE.md : 26 essais HTTP sur MySQL 8.4 (base neuve par db:reset),
    E1 (option, refus 409, API), E5 (conflit nommé, GM refusé), E10 (2/3 refusé, 3/3 PRETE, démarrage),
    E2 (non critique sans effet, critique → SALLE_FERMEE, à recontacter, réouverture), droits, XSS, UTF-8
  - US-82 : sauvegarde mysqldump, DROP DATABASE, restauration : comptes de 8 tables, 2 vues, procédure,
    trigger, colonne salle_fermee identiques ; trigger et CALL sp_bilan_salle(1) fonctionnent après restauration
  - US-81 : revue de sécurité (docs/SECURITE.md), avec preuve de concept sur les vrais services
      · faille corrigée : « Mes réservations » listait toutes les réservations du contact. Un intrus posait une
        option avec l'e-mail d'un autre, recevait son propre code et voyait (et pouvait annuler) les réservations
        de la victime. La session retient maintenant les codes saisis ; formulaire « Ajouter une autre réservation »
      · en-têtes HTTP : SecurityHeadersMiddleware (CSP stricte, X-Frame-Options, nosniff, Referrer-Policy)
      · risques acceptés et documentés : limite d'essais par session, pas de limite sur la connexion du personnel
        ni sur la pose d'options
  - US-83 : README du starter-kit à jour (sécurité, sauvegarde testée, livraison) · US-85 : docs/DEMONSTRATION.md
Problèmes rencontrés :
  - le port 8080 était pris par un autre projet (iris) : les premières réponses HTTP ne venaient pas d'EscapeOps ;
    recette faite sur 127.0.0.1:8099
  - sous Git Bash, un accent passé en argument à curl.exe est recodé (page de code Windows) : description refusée
    en 422. Envoyé depuis un fichier UTF-8, le texte est accepté : outil de test, pas l'application
Décisions importantes :
  - correctif de sécurité appliqué malgré le gel (le gel interdit d'ajouter, pas de corriger) ; effet : l'historique
    d'un client regroupe les réservations dont il a saisi le code, et non plus toutes celles de son contact
Tests effectués :
  - composer test : 16 suites vertes (client-access.php : 38 vérifications, dont le scénario de l'intrus)
  - recette HTTP T01 à T26 ; base remise à zéro ensuite (db:reset)
Reste : commit, PR, tag v1.0, démonstration
```

### 11/12, suite : livraison

```text
Réalisé :
  - PR #6 fusionnée, tag v1.0 poussé (US-84 passé à « Fait » : BACKLOG, CSV, Notion, ROADMAP, README)
  - réponse courte publiée sur l'issue #13, capture dans docs/preuves/inc-tev-01/reponse-testeuse-issue-13.pdf
  - 12 captures E2 dans docs/preuves/e2/ (Chrome sans fenêtre piloté par le protocole DevTools, base remise à zéro
    avant et après), index docs/preuves/e2/README.md
  - 135 liens relatifs de la documentation vérifiés : aucun cassé
Reste (manuel, sur GitHub) : issue de suivi INC-TEV-01 dans TevaLT/Escapeops, fermeture de #13, répétition de la démo
```

### 11/12, suite : version v1.1 (extensions E6 et E9)

```text
Réalisé :
  - E6 (US-93 à 95) : un incident critique interrompt la partie en cours de sa salle ; reprise ou annulation
    réservées au responsable ; historique des états (trigger US-60) affiché sur la fiche de session
  - E9 (US-96 à 98) : badge « Contrôle à prévoir » à 10 parties terminées depuis le dernier contrôle
    (sp_bilan_salle), sur la fiche salle et au tableau de bord ; POST /gestion/salles/{id}/controle
  - répartition : E6 codé par Codex, E9 par agy (en parallèle, fichiers séparés), relus et vérifiés ensuite
  - recette MySQL T27 à T36, captures docs/preuves/e6 et docs/preuves/e9, CHANGELOG.md
Décisions importantes :
  - « incident critique » = gravité CRITIQUE, bloquant ou non : la sécurité des joueurs prime
  - l'interruption n'est jamais un bouton : elle ne vient que d'un incident (état forgé refusé en 422)
  - aucune migration : le statut INTERROMPUE, la table controle_salle et le compteur de sp_bilan_salle existaient
Tests effectués :
  - composer test : 18 suites vertes (extension-e6.php : 23 vérifications, extension-e9.php : 19)
  - recette HTTP sur MySQL, base remise à zéro ensuite
```

### 11/12, suite : version v1.2 (bonus)

```text
Réalisé :
  - US-110 planning en calendrier (GET /gestion/sessions/calendrier), US-111 écran régie (GET /espace/regie),
    US-113 taux d'occupation (GET /gestion/occupation), US-114 historique de maintenance (fiche salle)
  - répartition : calendrier et régie codés par Codex, occupation et historique par agy (en parallèle,
    fichiers séparés) ; routes, menu, en-tête et relecture faits ensuite
  - recette MySQL T37 à T44, captures docs/preuves/bonus, CHANGELOG.md
Décisions importantes :
  - pas de JavaScript : la régie s'actualise par <meta http-equiv="refresh" content="30"> (variable $rafraichir
    de l'en-tête), compatible avec la CSP (aucun script)
  - « session occupée » = au moins une réservation CONFIRMEE ; une option en attente ne compte pas
  - QR code de check-in (US-112) reporté : il demande une bibliothèque externe, à valider avant de l'installer
Tests effectués :
  - composer test : 20 suites vertes (bonus-calendrier-regie.php : 27 vérifications,
    bonus-occupation-maintenance.php : 24)
  - recette HTTP sur MySQL, base remise à zéro ensuite
```
