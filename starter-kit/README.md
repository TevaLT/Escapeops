# EscapeOps — application

Outil de réservation et d'exploitation pour **Les Archives Obscures**, un escape game de 3 salles (client fictif).
Stack : PHP 8.2+, Slim 4, Medoo/PDO, MySQL 8.4.

**Règles contractuelles :** E1 (option de 15 min) · E5 (un game master ne peut pas se dédoubler) · E10 (checklist avant ouverture)
**Extensions :** E2, E6, E9 (faites) · **Bonus :** calendrier, régie, taux d'occupation, historique de maintenance (v1.2) · voir [BACKLOG.md](../BACKLOG.md) et [CAHIER_DES_CHARGES.md](../CAHIER_DES_CHARGES.md)

```text
HTTP → Slim (routes) → Controller → Service (règles métier) → Repository → Medoo/PDO → MySQL
                        ├── HTML : templates/
                        └── JSON : /api (contrat : docs/API.md)
```

## Installation

Prérequis : PHP 8.2+ avec `pdo_mysql` et `mbstring`, Composer, MySQL 8 (ou Docker).

```bash
# 1. Dépendances
composer install

# 2. Configuration
cp .env.example .env          # PowerShell : Copy-Item .env.example .env

# 3. Base MySQL (avec Docker)
docker run -d --name escapeops-db -p 127.0.0.1:3306:3306 \
  -e MYSQL_ROOT_PASSWORD=rootpass -e MYSQL_DATABASE=escapeops \
  -e MYSQL_USER=escapeops -e MYSQL_PASSWORD=escapeops \
  -v escapeops-data:/var/lib/mysql mysql:8.4 --log-bin-trust-function-creators=1

# 4. Schéma + données de test (efface et reconstruit la base)
composer db:reset

# 5. Serveur
composer serve
```

Puis ouvrir http://127.0.0.1:8080/.

Sous **PowerShell**, la commande Docker de l'étape 3 s'écrit avec des `` ` `` en fin de ligne au lieu des `\` :

```powershell
docker run -d --name escapeops-db -p 127.0.0.1:3306:3306 `
  -e MYSQL_ROOT_PASSWORD=rootpass -e MYSQL_DATABASE=escapeops `
  -e MYSQL_USER=escapeops -e MYSQL_PASSWORD=escapeops `
  -v escapeops-data:/var/lib/mysql mysql:8.4 --log-bin-trust-function-creators=1
```

Si le conteneur existe déjà, il suffit de le relancer : `docker start escapeops-db`.

`--log-bin-trust-function-creators=1` permet au compte `escapeops` (non root) de créer le trigger de `004_triggers.sql` : MySQL 8.4 active le journal binaire et refuse sinon `CREATE TRIGGER` (erreur 1419). **Conteneur créé avant le 25/11** : appliquer le réglage une fois pour toutes (mot de passe root : `rootpass`), puis relancer `composer db:reset` :

```bash
docker exec -it escapeops-db mysql -uroot -p -e "SET PERSIST log_bin_trust_function_creators = 1"
```

> ⚠ Ces mots de passe (`rootpass`, `escapeops`) et ceux des comptes de test sont des **identifiants de développement**, fictifs, publiés pour la recette. Ne jamais les réutiliser en production. Les vrais paramètres se trouvent dans `.env`, ignoré par Git. `-p 127.0.0.1:3306:3306` limite l'accès à MySQL à la machine locale (avec `-p 3306:3306`, MySQL serait joignable depuis tout le réseau).

## Base de données

Les scripts sont versionnés et appliqués **dans l'ordre** par `composer db:reset` (`bin/db-reset.php`) :

| Fichier | Contenu |
|---|---|
| `database/migrations/001_schema.sql` | Tables, clés, contraintes `CHECK` (issues du MCD) |
| `database/migrations/002_vues.sql` | Vues `v_planning_detaille` (planning, tableau de bord, espace game master, `GET /api/sessions`) et `v_dashboard_exploitation` (état des salles du tableau de bord) |
| `database/migrations/003_procedures.sql` | Procédure `sp_bilan_salle(id_salle)` : parties terminées / annulées / interrompues et parties depuis le dernier contrôle, appelée par `RoomRepository::bilan()` et affichée sur `/gestion/salles/{id}` |
| `database/migrations/004_triggers.sql` | Trigger `trg_session_history` : chaque changement de statut d'une session est tracé dans `historique_session` |
| `database/migrations/005_e2_equipement_critique.sql` | Extension E2 : les deux vues de 002 reçoivent la colonne `salle_fermee` (incident ouvert et bloquant sur un équipement critique), et `v_dashboard_exploitation` reçoit `a_recontacter` (réservations confirmées à prévenir) |
| `database/seed.sql` | Données fictives, avec des dates relatives au jour courant |

Les scripts n'utilisent pas `DELIMITER` : chaque fichier est envoyé en une seule fois au serveur via PDO.

Le fuseau `APP_TIMEZONE` (Europe/Paris) est appliqué à PHP **et** à la connexion MySQL, car les règles E1 et E5 comparent des heures.

## Comptes de test

Mot de passe commun : `EscapeOps2026!`

| Rôle | E-mail |
|---|---|
| Administrateur | admin@escapeops.test |
| Responsable | responsable@escapeops.test |
| Game master | camille@escapeops.test |
| Game master | david@escapeops.test |

Connexion : http://127.0.0.1:8080/connexion. Un game master accède à `/espace` mais reçoit un **403** sur `/gestion`.

**Client (sans compte)** : « Mes réservations » (http://127.0.0.1:8080/mes-reservations) avec, par exemple, `martin@example.test` + code `MART-6789`, ou `06 00 00 00 01` + `CURX-4567` ; `team.enigme@example.test` + `TEAM-2345` montre une partie jouée dans l'historique. Chaque nouvelle option reçoit son propre code, affiché sur sa page de suivi.

## Routes disponibles

**Public (sans compte)**

| Route | Description |
|---|---|
| `GET /` | Vitrine : les 3 salles |
| `GET /salles/{id}` | Fiche salle et créneaux à venir, avec leur disponibilité et un bouton « Réserver » sur les créneaux libres |
| `GET /sessions/{id}/reserver` · `POST` | Poser une option de 15 minutes pour un groupe (US-23, E1) : 409 si le créneau est pris, en option, passé ou annulé ; 422 si les données sont invalides. Succès → redirection vers la page de suivi |
| `GET /reservations/{jeton}` | Page de suivi de la réservation (lien secret du groupe, 32 caractères hexadécimaux) : option en cours jusqu'à HH h MM, expirée, confirmée ou annulée |
| `POST /reservations/{jeton}/confirmer` | Confirmer l'option (E1) : 409 si elle a expiré (US-33), si elle est déjà confirmée ou annulée, ou si la session a été annulée entre-temps |
| `POST /reservations/{jeton}/annuler` | Libérer l'option ou annuler la réservation tant que la partie n'a pas commencé ; 409 sinon, et aussi pour une option déjà expirée, qui ne garde plus rien (INC-TEV-01) |
| `GET /mes-reservations` · `POST /mes-reservations/connexion` · `POST /mes-reservations/deconnexion` | « Mes réservations » : le client, **sans compte**, saisit son contact (e-mail ou téléphone) et le **code de suivi** reçu à la pose de l'option, puis voit ses parties à venir et l'historique de ses parties (jouée, annulée, option expirée…) avec le nombre de parties jouées. Même message si le contact ou le code est faux (422), 429 après 5 échecs en 15 min. Aucun droit sur `/espace` ni `/gestion` |
| `GET /connexion` · `POST /connexion` · `POST /deconnexion` | Connexion et déconnexion du personnel |

**Personnel connecté** (`/espace`, tous les rôles)

| Route | Description |
|---|---|
| `GET /espace` | Accueil : mes sessions à animer |
| `GET /espace/sessions/{id}` | Fiche session : détail, réservations (option et son échéance), checklist d'ouverture et son historique, boutons de changement d'état autorisés |
| `POST /espace/sessions/{id}/checklist` | Checklist d'ouverture (E10), game master affecté uniquement (403 sinon) : 3/3 → la session passe à « Prête » ; 2/3 → enregistrée, mais 422 « salle non prête » |
| `POST /espace/sessions/{id}/etat` | Changer l'état (US-27) : le game master affecté démarre, termine ; seul le responsable annule. `PRETE` sans checklist 3/3 (POST forgé) → 422 ; `EN_COURS` sans game master → 422 (E5) |
| `GET /espace/regie` | Bonus US-111 : écran « régie » ; pour chaque salle, la session en cours ou la prochaine, puis la suivante, avec le temps restant, le retard ou le délai avant le début ; actualisé toutes les 30 secondes |
| `GET /espace/incidents` · `GET /espace/incidents/nouveau` · `POST /espace/incidents` | Incidents : liste, déclaration (US-26) |

**Gestion** (`/gestion`, responsable et admin ; 403 pour un game master)

| Route | Description |
|---|---|
| `GET /gestion` | Tableau de bord (US-28) : état des salles (avec « Réservations fermées » si un équipement critique est hors service), groupes à recontacter (E2), prochaines sessions, incidents ouverts |
| `GET /gestion/sessions?salle=&date=&etat=` | Planning filtrable (US-22, US-29), « aucun résultat » si rien ne correspond |
| `GET /gestion/sessions/nouvelle` · `POST /gestion/sessions` | Créer une session : salle + début (la fin est calculée), game master facultatif ; 422 si le game master anime déjà une session qui chevauche (E5) |
| `GET /gestion/sessions/{id}/modifier` · `POST /gestion/sessions/{id}` | Modifier une session encore « prévue » (salle, début, game master) |
| `POST /gestion/sessions/{id}/game-master` | Affecter, remplacer ou retirer le game master depuis la fiche, tant que la session est « prévue » ou « prête » (E5). Retirer l'unique game master d'une session prête la repasse à « prévue » (évolution EV-TEV-01) |
| `GET /gestion/salles` · `/nouvelle` · `/{id}` · `/{id}/modifier` · `POST /{id}/supprimer` | Salles (US-21) ; une salle qui a des sessions ou des incidents n'est pas supprimée |
| `POST /gestion/salles/{id}/equipements` · `POST …/equipements/{eq}/retirer` | Affecter ou retirer un équipement (US-25, relation N–N) |
| `GET /gestion/equipements` · `POST` | Catalogue des équipements, avec l'indicateur « critique » |
| `GET /gestion/sessions/calendrier?semaine=AAAA-MM-JJ` | Bonus US-110 : planning de la semaine (lundi à dimanche) ; sans date ou date invalide → semaine courante |
| `GET /gestion/occupation?jours=7\|30\|90` | Bonus US-113 : taux d'occupation par salle (sessions proposées hors annulées, occupées = au moins une réservation confirmée) ; 30 jours par défaut |
| `GET /gestion/game-masters` · `/{id}` | Fiches game master et leurs sessions (US-24) |
| `GET /gestion/game-masters/nouveau` · `POST /gestion/game-masters` | Ajouter un game master : prénom, nom, e-mail (identifiant), mot de passe initial (10 caractères minimum, lettre et chiffre, confirmé). Le rôle est toujours `GAME_MASTER` : un champ `role` forgé est ignoré. 422 si e-mail déjà utilisé ou champ invalide, 403 pour un game master |
| `POST /gestion/incidents/{id}/resoudre` | Résoudre un incident (US-26). Si c'était le dernier incident bloquant de l'équipement, il redevient disponible et la salle rouvre à la réservation (E2, US-92) |
| `POST /gestion/salles/{id}/controle` | E9 (US-97) : enregistrer un contrôle technique de la salle, commentaire facultatif ; le compteur « parties depuis le dernier contrôle » repart à zéro et le badge « Contrôle à prévoir » disparaît |
| `POST /gestion/reservations/{id}/recontactee` | Le groupe d'une réservation « à recontacter » a été joint : elle sort de la liste du tableau de bord et reste confirmée (E2, US-91) ; 404 si elle n'était pas à recontacter |

**API JSON** : `GET /api/health`, `GET /api/rooms`, `GET /api/rooms/{id}`, `GET /api/sessions?roomId=&date=`, `POST /api/reservations` (option E1), `GET /api/reservations/{jeton}`, `POST /api/reservations/{jeton}/confirmation`, `POST /api/incidents` (personnel connecté). Mêmes services que le site ; contrat, exemples et erreurs : [docs/API.md](docs/API.md).

**Qui fait quoi** (cahier des charges, § 3) : le service vérifie chaque droit, même si la route est déjà protégée.

| Action | Game master | Responsable | Admin |
|---|---|---|---|
| Remplir la checklist d'ouverture (E10) | ✅ la sienne | ❌ | ❌ |
| Démarrer, terminer une session | ✅ la sienne | ✅ | ✅ |
| Créer, modifier, annuler une session, affecter un game master | ❌ | ✅ | ✅ |
| Déclarer un incident | ✅ | ✅ | ✅ |
| Résoudre un incident, tableau de bord | ❌ | ✅ | ✅ |
| Gérer les salles et les équipements | ❌ | ✅ | ✅ |
| Ajouter un game master (compte `GAME_MASTER` uniquement) | ❌ | ✅ | ✅ |

## Démontrer les règles contractuelles

Après `composer db:reset` (les dates du jeu de données sont relatives au jour courant) :

| Règle | Succès | Refus |
|---|---|---|
| **E1** option 15 min | `/salles/1` → « Réserver » sur un créneau libre → formulaire → page de suivi « Option en cours jusqu'à … » → « Confirmer » | Dans un autre navigateur, le même créneau affiche « en option jusqu'à … » (409 si on force l'envoi). L'option du seed (`/reservations/e5ca9e0900000000000000000000a003`, session 5) expire 10 min après le reset : la confirmer ensuite donne « Votre option a expiré à … » (409) et le créneau redevient réservable |
| **E5** game master unique | Responsable : nouvelle session demain 15 h 15 en salle 1 avec David (jointive avec sa session de 14 h – 15 h 15) → acceptée | Fiche de la session 6 (salle 3, 18 h 30) : affecter Camille, qui anime la session 2 à 18 h → « Camille Leroy anime déjà … ». Fiche de la session 7 (prête) : retirer David → elle repasse à « Prévue », bandeau « Personnel manquant » ; un POST forgé `etat=EN_COURS` → « aucun game master affecté » (422) |
| **EV-TEV-01** checklist + game master | Réaffecter David à la session 7, qui revalide la checklist 3/3 → « Prête » | Session 7 sans game master, checklist 3/3 déjà enregistrée : POST forgé `etat=PRETE` → « Une checklist ne remplace pas un animateur » (422). Détail et scénario avant/après : [docs/evolutions/EV-TEV-01.md](docs/evolutions/EV-TEV-01.md) |
| **E10** checklist | Camille, fiche de la session 2 : cocher les 3 points → « Prête » | Avec 2 cases sur 3 : « Salle non prête : checklist 2/3 … », la session reste « Prévue ». Un POST forgé `etat=PRETE` est aussi refusé (422) |
| **E2** équipement critique HS (extension) | `/espace/incidents/nouveau` : salle 1, « Mécanisme de la porte secrète » (critique), bloquant → `/salles/1` « Indisponible (équipement en panne) » sur tous les créneaux ; `/gestion` : « Réservations fermées » et les groupes confirmés à venir de la salle dans « À recontacter ». Résoudre l'incident → la salle redevient réservable | Même déclaration sur le « Coffre à code » (non critique) : la salle reste réservable, rien à recontacter |

Pour E1, le délai est contrôlé à chaque requête (pas de tâche planifiée) : en démonstration, on peut attendre l'expiration de l'option du seed, ou avancer l'heure avec `FixedClock` dans les tests.

## Sécurité (épic 1)

- Mots de passe : `password_hash` / `password_verify` (`AuthService`), rehash automatique si l'algorithme évolue ; même message d'erreur et même temps de réponse qu'un e-mail existe ou non.
- `session_regenerate_id(true)` à chaque connexion (contre la fixation de session) ; cookie `escapeops_session` HttpOnly, SameSite=Lax, Secure sous HTTPS, `use_strict_mode`.
- CSRF : tout `POST`/`PUT`/`PATCH`/`DELETE` HTML exige le champ `_csrf` (ou l'en-tête `X-CSRF-Token`), sinon 403. Dans une vue : `<?= $csrf->field() ?>`. L'API `/api` en est exclue car elle n'accepte que du `application/json` (415 sinon).
- Droits : une route se protège avec `->add(new RequireRole($auth, $renderer, ...Authorization::PLANNING_MANAGERS))`. **Les services revérifient** avant chaque écriture sensible : `Authorization::denyUnlessCanManagePlanning($user)` lève `AccessDeniedException` (→ 403).
- En-têtes HTTP sur toutes les réponses (`SecurityHeadersMiddleware`) : CSP stricte, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`.
- « Mes réservations » ne montre que les réservations dont le client a saisi le code de suivi (le contact n'est jamais vérifié : le connaître ne suffit pas).
- Revue complète, défauts corrigés et risques acceptés : [`docs/SECURITE.md`](../docs/SECURITE.md) (US-81). Recette : [`docs/RECETTE.md`](../docs/RECETTE.md) (US-80).

## Tests

```bash
composer test
```

- `tests/http-input.php` : contrat d'entrée JSON (415 / 400).
- `tests/slot-availability.php` : disponibilité d'un créneau (session passée, annulée, confirmée, option active ou expirée pour E1). Il utilise `FixedClock` pour simuler l'heure.
- `tests/auth-roles.php` : connexion (régénération de session), middleware de rôle (302 / 403 / 401 API), CSRF (jeton absent, faux, tableau → 403) et invariant US-13 (un game master ne modifie pas le planning). Utilise `ArraySession`, sans navigateur.
- `tests/sessions.php` : planning (US-22) : date invalide ou passée, salle inconnue, fin calculée, salle déjà occupée (remise en état comprise, créneaux jointifs acceptés), modification d'une session non « prévue » refusée, et refus du game master **par le service** (US-13). Le vrai `SessionService` tourne sur une base SQLite en mémoire. Aussi : filtres du planning (US-29) et cycle d'états (US-27 : passages interdits, game master non affecté refusé, annulation réservée au responsable, groupe « à recontacter »).
- `tests/reservations.php` : réservation (US-23) et **E1** (US-30 à US-34) avec `FixedClock` : option enregistrée `EN_ATTENTE` avec `expires_at = maintenant + 15 min` ; groupe B refusé pendant l'option (encore à 14 min 59 s) avec l'heure de fin dans le message ; confirmation dans le délai acceptée ; à 15 min pile l'option a expiré, la confirmation est refusée et reste `EN_ATTENTE` ; B peut alors poser son option ; option libérée par le groupe ; session annulée pendant l'option. Aussi : session passée ou annulée, capacité, contact, texte non UTF-8.
- `tests/game-master-conflicts.php` : **E5** (US-35 à US-38) : chevauchement `a.début < b.fin ET b.début < a.fin`, créneaux jointifs acceptés dans les deux sens, session sans game master, game master inconnu ou qui n'en est pas un, déplacement qui crée un conflit, session annulée qui libère le game master, affectation depuis la fiche, démarrage sans game master refusé.
- `tests/checklist.php` : **E10** (US-39 à US-42) : seul le game master affecté remplit la checklist ; 2/3 enregistrée mais « salle non prête » ; POST forgé `etat=PRETE` refusé (même par l'admin) ; 3/3 → `PRETE`, avec le GM, la date et les 3 valeurs ; historique du plus récent au plus ancien.
- `tests/evolution-ev-tev-01.php` : **évolution EV-TEV-01** (issue #8) : checklist 3/3 sans game master → `PRETE` refusé ; game master affecté sans conflit → accepté, en conflit → refusé ; session prête qui perd son unique game master → `PREVUE`, réservations intactes, puis nouveau GM qui revalide ; remplacement d'un GM → reste `PRETE` ; session `EN_COURS` jamais modifiée.
- `tests/game-master-accounts.php` : ajout d'un game master : refus pour un game master ou un anonyme, champs obligatoires, e-mail invalide ou déjà pris (même en majuscules), mot de passe trop court ou sans chiffre, confirmation différente ; rôle forcé à `GAME_MASTER`, e-mail en minuscules, mot de passe haché ; le nouveau compte se connecte.
- `tests/client-access.php` : « Mes réservations » : code de suivi (format, alphabet sans caractères ambigus), contact normalisé (casse de l'e-mail, espaces et points du téléphone) ; refus si le contact ou le code est faux, avec le même message ; le client ne voit que les réservations dont il a saisi le code (un intrus qui pose une option avec le contact d'un autre ne voit que la sienne, US-81) ; accès séparé du personnel ; « Quitter » ; blocage après 5 échecs pendant 15 min ; historique des parties (à venir / passées, résultat de chaque partie, compteur de parties jouées).
- `tests/rooms-equipment.php` : salles (US-21 : champs, capacités, nom unique, suppression refusée si la salle est utilisée) et équipements (US-25 : même équipement dans deux salles, critique, doublon refusé, retrait).
- `tests/incidents-dashboard.php` : incidents (US-26 : déclarant pris dans la session, équipement et session cohérents avec la salle, résolution réservée), fiches game master (US-24), tableau de bord (US-28 : salle bloquée, en partie, disponible).
- `tests/api.php` : **API JSON** (US-51 à US-54) à travers la vraie application Slim et `routes/api.php` : filtres de `GET /api/sessions` (422 si mal formés, 404 salle inconnue), informations publiques seulement ; option E1 par `POST /api/reservations` (201 + `Location`, 409 pour le groupe B, 422 par champ, 404, 415, 400) ; confirmation dans le délai, puis hors délai (409 `OPTION_EXPIRED`) et créneau libéré ; `POST /api/incidents` 401 sans connexion, 201 pour le personnel, 422 ; 404 JSON sur une adresse inconnue.
- `tests/sql-advanced.php` : **SQL avancé** (US-60 à US-63) : une ligne d'historique par changement de statut et aucune sinon, bilan de salle avant et après un contrôle, droits du bilan, planning identique à travers la vue, chiffres de la vue du tableau de bord.
- `tests/incident-inc-tev-01.php` : **incident INC-TEV-01** (US-72) à travers la vraie application : confirmation d'une option expirée refusée par le site, l'API et un POST forgé, base inchangée ; bornes (1 s avant, pile, 1 s après) ; page de refus explicite (« Réservation non enregistrée : option expirée ») avec la disponibilité réelle du créneau ; pas de bouton « Libérer » ni d'annulation d'une option expirée ; écriture conditionnelle (`changeStatusIf`) quand la ligne change entre la lecture et l'écriture.
- `tests/extension-e2.php` : **extension E2** (US-90 à US-92) : incident bloquant sur un équipement non critique, non bloquant sur un critique, ou sans équipement → salle toujours réservable ; incident bloquant sur un équipement critique → `SALLE_FERMEE` partout (formulaire, fiche publique, `GET /api/sessions`), option et confirmation refusées, autre salle intacte ; réservations confirmées à venir « à recontacter », sans suppression (ni les sessions passées, ni l'autre salle) ; liste et compteur du tableau de bord ; deux incidents sur le même équipement : la salle ne rouvre qu'au second résolu ; « Recontacté » réservé au responsable.
- `tests/extension-e6.php` : **extension E6** (US-93 à US-95) : un incident mineur ne change rien ; un incident critique (bloquant ou non) interrompt la partie en cours de sa salle, et seulement elle ; reprise et annulation refusées au game master (403) et autorisées au responsable ; un état « Interrompue » envoyé à la main est refusé ; historique des états (trigger US-60) ; libellé « Reprendre la partie ».
- `tests/bonus-calendrier-regie.php` : **bonus US-110 et US-111** : lundi de la semaine (mercredi, dimanche, dates invalides), 7 jours ; calendrier refusé au game master et à l'anonyme, sessions rangées par jour, session annulée présente, semaine suivante exclue ; états de la régie (en cours, dépassement, en retard, à venir, interrompue, terminée) et minutes aux bornes ; régie ouverte au game master, salle sans session, sessions d'hier, de demain, terminées et annulées exclues, ordre par heure.
- `tests/bonus-occupation-maintenance.php` : **bonus US-113 et US-114** : périodes acceptées (7, 30, 90, sinon 30), pourcentages arrondis, taux nul sans session ; annulées exclues, option en attente non comptée, fenêtre de 30 et 90 jours, total ; historique des contrôles du plus récent au plus ancien, refusé au game master.
- `tests/extension-e9.php` : **extension E9** (US-96 à US-98) : 9 parties terminées sans badge, 10 avec badge « Contrôle à prévoir » ; annulées et interrompues ignorées ; contrôle refusé au game master et à l'anonyme, salle inconnue, commentaire trop long ; le contrôle du responsable remet le compteur à zéro, puis une nouvelle partie compte 1 ; badge du tableau de bord.

Les tests métier utilisent `tests/support/bootstrap.php` : une base SQLite en mémoire au schéma équivalent à `001_schema.sql` (avec les deux vues dans leur version de `005`, et une version SQLite du trigger ; la procédure, absente de SQLite, est remplacée par la même requête dans `RoomRepository`), recréée pour chaque fichier. Les vrais services et repositories tournent dessus, sans MySQL.

La CI GitHub Actions (`.github/workflows/starter-kit-check.yml`) lance les tests, reconstruit la base et vérifie les routes.

## Déploiement

Le déploiement prévu est un **lancement local** (cahier des charges, § 8) : il n'y a pas de serveur de production. Les étapes de base sont celles de la section [Installation](#installation). Cette section en donne le détail.

**Prérequis**

| Élément | Version | Vérifié par |
|---|---|---|
| PHP | 8.2 ou plus (la CI utilise 8.3), extensions `pdo_mysql` et `mbstring` | `composer.json` (`require`) |
| Composer | 2 | `composer install` |
| MySQL | 8.4 (image Docker `mysql:8.4`, conteneur `escapeops-db`) | la CI utilise la même image |

**Variables d'environnement** : copier `.env.example` en `.env`, puis l'adapter. `.env` est ignoré par Git (`.gitignore` : `/.env`, `/.env.*`), et il ne doit **jamais** être commité. Seul `.env.example`, qui contient les valeurs de développement, est versionné.

| Variable | Valeur de développement | Rôle |
|---|---|---|
| `APP_ENV` / `APP_DEBUG` | `dev` / `true` | `APP_DEBUG=true` affiche le détail des erreurs : le mettre à `false` hors du poste de développement |
| `APP_TIMEZONE` | `Europe/Paris` | Fuseau de PHP **et** de la connexion MySQL (`SET time_zone`, dans `DatabaseFactory` et `bin/db-reset.php`) |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_CHARSET` | `127.0.0.1`, `3306`, `escapeops`, `escapeops`, `escapeops`, `utf8mb4` | Connexion à MySQL |

**Base de données** : `composer db:reset` (`bin/db-reset.php`) supprime les vues, procédures et tables, applique `database/migrations/001` à `004` dans l'ordre des numéros, puis charge `database/seed.sql`. La base est donc reconstructible sur une base vierge à partir des seuls scripts versionnés. ⚠ La commande **efface toutes les données** : il n'y a pas de migration incrémentale qui conserve les données.

Le trigger de `004_triggers.sql` exige `log_bin_trust_function_creators = 1` (sinon erreur 1419, voir [Installation](#installation)). La CI applique ce réglage avec `SET GLOBAL` avant `db:reset`.

**Lancement** : `composer serve` démarre le serveur intégré de PHP sur `127.0.0.1:8080`, avec `public/` pour racine et `public/router.php` comme routeur. Seul `public/` est exposé : `src/`, `config/`, `.env` et `database/` restent hors de la racine web.

**Mise à jour** : `git pull`, `composer install`, puis `composer db:reset` si un script de `database/migrations/` a changé. Avant cette commande, faire une sauvegarde (ci-dessous), car elle efface les données.

**Intégration continue** : à chaque push ou pull request qui touche `starter-kit/`, `.github/workflows/starter-kit-check.yml` valide `composer.json`, vérifie la syntaxe PHP, lance `composer test`, reconstruit la base sur un vrai MySQL 8.4, appelle les routes HTML et API avec `curl`, puis contrôle les 2 vues, la procédure et le trigger.

### Sauvegarde et restauration

Les sauvegardes vont dans `backups/`, ignoré par Git (une sauvegarde contient des données). Les commandes passent par un fichier **dans le conteneur**, puis `docker cp`. Elles fonctionnent ainsi dans Git Bash comme dans PowerShell : sous PowerShell 5.1, une redirection `>` réécrirait le fichier en UTF-16. `--routines` et `--triggers` sauvegardent la procédure et le trigger (les vues sont incluses d'office), et `--default-character-set=utf8mb4` évite que les accents passent en latin1.

```bash
# Sauvegarde (depuis starter-kit/)
mkdir -p backups                         # PowerShell : New-Item -ItemType Directory -Force backups
docker exec escapeops-db sh -c "mysqldump -uescapeops -pescapeops --default-character-set=utf8mb4 --single-transaction --no-tablespaces --routines --triggers --databases escapeops > /tmp/escapeops.sql"
docker cp escapeops-db:/tmp/escapeops.sql backups/escapeops.sql
```

```bash
# Restauration sur une base vierge (mot de passe root : rootpass)
docker exec -it escapeops-db mysql -uroot -p -e "DROP DATABASE IF EXISTS escapeops"
docker cp backups/escapeops.sql escapeops-db:/tmp/escapeops.sql
docker exec -it escapeops-db sh -c "mysql -uroot -p --default-character-set=utf8mb4 < /tmp/escapeops.sql"

# Vérification : 2 vues, la procédure et le trigger sont revenus
docker exec escapeops-db mysql -uescapeops -pescapeops escapeops -e "SELECT COUNT(*) AS vues FROM information_schema.VIEWS WHERE TABLE_SCHEMA = 'escapeops'; SHOW PROCEDURE STATUS WHERE Db = 'escapeops'; SHOW TRIGGERS"
```

Avec `--databases`, le fichier recrée lui-même la base (`CREATE DATABASE IF NOT EXISTS` puis `USE escapeops`). Les droits du compte `escapeops`, définis au niveau de la base, ne sont pas supprimés par `DROP DATABASE`. Le conteneur doit avoir le réglage `log_bin_trust_function_creators`, comme pour `db:reset`. Après la restauration, relancer `composer serve`, puis vérifier la vitrine, le planning et la connexion d'un compte de test.

> **Testé le 11/12 (US-82) :** sauvegarde, `DROP DATABASE`, restauration. Les comptes de lignes de 8 tables, les 2 vues, la procédure, le trigger et la colonne `salle_fermee` de la migration 005 sont identiques avant et après ; le trigger écrit toujours dans `historique_session`, `CALL sp_bilan_salle(1)` répond et les accents sont intacts (UTF-8). Détail : test T24 de [`docs/RECETTE.md`](../docs/RECETTE.md).

### Livraison

La version livrée porte le tag Git annoté `v1.0` (US-84), posé sur `main` une fois fusionnées les branches `fix/inc-tev-01` et `feature/e2-equipement-critique`, après la recette (US-80, [`docs/RECETTE.md`](../docs/RECETTE.md)) et la revue de sécurité (US-81, [`docs/SECURITE.md`](../docs/SECURITE.md)) : `git tag -a v1.0 -m "EscapeOps v1.0"` puis `git push origin v1.0`. Démonstration : [`docs/DEMONSTRATION.md`](../docs/DEMONSTRATION.md).

## Limites connues

- **Serveur de développement** : `composer serve` utilise le serveur intégré de PHP, qui traite une requête à la fois et n'est pas fait pour la production. Il n'y a ni Apache, ni Nginx, ni hébergement en ligne.
- **Pas de HTTPS** : l'application tourne en `http://127.0.0.1:8080`. Le cookie de session n'est marqué `Secure` que sous HTTPS (`SessionMiddleware`), donc pas en local.
- **Identifiants de développement** publiés (`.env.example`, comptes de test, `rootpass`) et `APP_DEBUG=true` par défaut. Ils sont à changer avant toute mise en ligne.
- **Extensions** : E2, E6 et E9 sont faites (E6 et E9 depuis la `v1.1`). Une partie interrompue ne se reprend que par une action du responsable : il n'y a ni chronomètre mis en pause, ni prolongation du créneau. Le seuil de contrôle (10 parties) est une constante (`MaintenanceCheck::THRESHOLD`), sans réglage par salle.
- **Pas de changement de mot de passe** : un game master ne peut pas changer son mot de passe, et il n'existe pas de « mot de passe oublié ». Le mot de passe initial est transmis de vive voix.
- **Aucun e-mail envoyé** : le code de suivi et le lien de la réservation ne sont affichés qu'à l'écran, sur la page de suivi.
- **Limite d'essais de « Mes réservations »** : les 5 échecs par 15 minutes sont comptés **par session PHP**, pas par adresse IP. Un attaquant qui change de cookie repart à zéro. Ce choix reste acceptable vu la taille du code (31^8 combinaisons) et parce qu'un code trouvé ne montre qu'une réservation ; une limite en base par contact et par IP serait l'étape suivante. La connexion du personnel et la pose d'options n'ont pas de limite de débit (voir `docs/SECURITE.md`).
- **Expiration des options (E1)** : elle est calculée à chaque requête, sans tâche planifiée, et **n'est jamais écrite en base** : une option expirée reste `EN_ATTENTE` pour toujours. Elle ne peut plus être ni confirmée ni libérée (409, incident INC-TEV-01), mais toute nouvelle requête ou tout nouvel écran qui filtre sur `statut = 'EN_ATTENTE'` doit aussi comparer `date_expiration` à l'heure courante (comme `ReservationOption` et la vue `v_planning_detaille`), sinon il afficherait une option en cours à tort.
- **Pas de `Cache-Control` sur la vitrine** : `/` et `/salles/{id}` n'envoient pas `no-store`, contrairement à la page de suivi, à « Mes réservations » et à l'API. Un navigateur (un téléphone, par exemple) peut donc réafficher un planning périmé, avec un créneau vu libre ou en option à tort. Le serveur revérifie toujours à la réservation (409). Noté hors périmètre dans l'incident INC-TEV-01.
- **Session PHP de 24 minutes** : au-delà de `session.gc_maxlifetime` (1 440 s), la session peut être effacée ; un formulaire resté ouvert reçoit alors le 403 générique « Le formulaire a expiré ou ne provient pas de ce site », moins clair qu'un refus métier.
- **Heures dans le client `mysql`** : une requête lancée à la main dans le client `mysql` tourne en UTC (une heure de moins en novembre). Un `UPDATE` de statut y date donc l'historique du trigger en UTC. Depuis l'application, la connexion est en Europe/Paris. Pour lire les accents dans ce client, ajouter `--default-character-set=utf8mb4`.
- **`composer db:reset` est destructif** : il n'y a pas de migration incrémentale, et une mise à jour du schéma efface les données (faire d'abord une sauvegarde).
- **Tests métier sur SQLite** : `composer test` tourne sur une base SQLite en mémoire. La procédure y est remplacée par la même requête en PHP. Seule la CI vérifie la vraie procédure et le vrai trigger sur MySQL.

## Organisation du code

| Dossier | Rôle |
|---|---|
| `src/Controller` | Reçoit la requête HTTP, choisit la vue HTML ou la réponse JSON |
| `src/Service` | Règles métier, communes au HTML et à l'API |
| `src/Domain` | Décisions métier pures, testables sans base (`SlotAvailability`, `ReservationOption` (E1), `SessionSchedule` (chevauchement E5), `OpeningChecklist` (E10), `SessionStatus`, `Field`, `Role`, `Authorization`) |
| `src/Security` | Session (`NativeSession`, `ArraySession` pour les tests), utilisateur connecté (`Auth`), jeton `Csrf`, messages `Flash` |
| `src/Middleware` | `SessionMiddleware` (cookies HttpOnly/SameSite), `CsrfMiddleware`, `RequireRole` |
| `src/Repository` | Accès aux données (Medoo, ou PDO pour les requêtes complexes) |
| `src/Support` | Horloge injectable (`Clock`, `SystemClock`, `FixedClock`) et utilitaires d'affichage |
| `templates` | Vues PHP, avec échappement systématique via `e()` |

⚠ Projet pédagogique : ne pas mettre en production tel quel.
