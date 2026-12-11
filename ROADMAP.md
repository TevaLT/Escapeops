# Roadmap — EscapeOps

**Semaine :** du lundi 23 au vendredi 27 novembre 2026 · **Mise à jour :** vendredi 11/12
**Détail des tickets :** [BACKLOG.md](BACKLOG.md) · **Suivi au jour le jour :** [docs/journal.md](docs/journal.md)

> Principe : un produit **testable et poussé chaque soir**. On ne commence pas une étape tant que la précédente n'est pas verte.
> Ordre de sacrifice si on manque de temps : bonus → extensions → US-55 → rien d'autre (E1/E5/E10, API, SQL avancé, incident et livraison sont obligatoires).

---

## Où en est-on

| Étape | Contenu | État |
|---|---|---|
| Lundi | Épic 0 — socle, MCD, schéma, seed, premier parcours | ✅ |
| Mardi | Épics 1-2 — authentification, rôles, CSRF, socle métier, tableau de bord | ✅ |
| Mercredi matin | Épic 3 — règles E1, E5, E10 + tests | ✅ 🟢 |
| Mercredi | Épic 6 — évolution client EV-TEV-01 (US-70, US-71) | ✅ |
| Hors backlog | Création de comptes GM par le responsable · « Mes réservations » (code de suivi + historique) | ✅ (PR #1, fusionnée) |
| Mercredi après-midi | Épic 4 — API JSON (US-51 à US-55) | ✅ |
| Mercredi soir | Épic 5 — SQL avancé (US-60 à US-65) | ✅ preuves dans `docs/preuves/US-65.md` |
| Jeudi matin | PR #5 fusionnée, issue #8 (EV-TEV-01) fermée | ✅ |
| Jeudi matin | Livrables : `docs/MLD.md`, `docs/cas-utilisation.md`, sections « Déploiement » et « Limites connues » du README | ✅ commit 13bb2d1 |
| Jeudi matin | Incident imposé INC-TEV-01 (US-72, issue #13) : défaut E1 non reproduit, affichage corrigé, écriture durcie | ✅ commit b1d7d5e, dans `main` · rapport `docs/incidents/INC-TEV-01.md` · réponse publiée sur #13 le 11/12 |
| Jeudi après-midi | Extension E2 « équipement critique hors service » (US-90 à 92), branche `feature/e2-equipement-critique` | ✅ vérifiée sur MySQL · commit 159effb, fusionnée (PR #6) |
| Vendredi 11/12 | Épic 7 : gel, recette (US-80), revue sécurité (US-81), sauvegarde et restauration (US-82), README final (US-83), tag `v1.0` (US-84), script de démo (US-85) | ✅ · 🟡 répétition de la démo |
| Vendredi 11/12 (v1.1) | Extensions E6 (US-93 à 95) et E9 (US-96 à 98), recette MySQL et captures | ✅ · 🟡 commit et tag `v1.1` |
| | `composer test` | 18 suites vertes (dont `incident-inc-tev-01.php`, 92 vérifications, `extension-e2.php`, 46, `extension-e6.php`, 23, `extension-e9.php`, 19, et `client-access.php`, 38) |

☀️ **Vendredi 11/12 :** recette HTTP complète sur MySQL (26 essais, tous ✅, `docs/RECETTE.md`), restauration de la base testée, revue de sécurité (`docs/SECURITE.md`) : une faille corrigée sur « Mes réservations » (un intrus qui posait une option avec le contact d'un autre voyait ses réservations et leurs liens) et en-têtes HTTP ajoutés. Script de démonstration minuté : `docs/DEMONSTRATION.md`.

✅ **Livré :** PR #6 fusionnée dans `main`, tag `v1.0` poussé, réponse publiée sur #13 (capture : `docs/preuves/inc-tev-01/reponse-testeuse-issue-13.pdf`).

⚠️ **Prochaines étapes (manuelles, sur GitHub) :**
1. ✅ Issue de suivi créée le 11/12 : [TevaLT/Escapeops#8](https://github.com/TevaLT/Escapeops/issues/8), numéro reporté dans le rapport
2. Cocher la liste du ticket #13 et le fermer
3. Répéter la démo (5 à 7 min) avec `docs/DEMONSTRATION.md`

---

## Jalon 1 — Mercredi après-midi : API JSON (Épic 4) ✅

| # | Tâche | Ticket |
|---|---|---|
| 1 | ✅ Commiter le travail en attente (évolution / comptes GM / accès client) : PR #1 | — |
| 2 | ✅ `GET /api/sessions?roomId=&date=` avec l'état et la disponibilité (E1 calculée) | US-51 |
| 3 | ✅ `POST /api/reservations` → réutilise `ReservationService::placeOption` · 201 / 409 / 422, plus suivi et confirmation par jeton | US-52, US-54 |
| 4 | ✅ `POST /api/incidents` · 201 / 422 / 401 / 403 | US-53, US-54 |
| 5 | ✅ Contrat complet dans `starter-kit/docs/API.md` | US-55 (S) |
| 6 | ✅ README, BACKLOG, CSV Notion et journal à jour · 🟡 commit et push à faire | — |

**✅ Jalon atteint si :** les 3 règles + 1 collection, 1 détail et 1 écriture en API, sans aucune règle dupliquée dans le contrôleur API.

---

## Jalon 2 — SQL avancé (Épic 5) : avancé à mercredi soir ✅

| # | Tâche | Ticket |
|---|---|---|
| 1 | ✅ `002_vues.sql` : `v_planning_detaille` (planning + `GET /api/sessions`) et `v_dashboard_exploitation` (tableau de bord) | US-62, US-63 |
| 2 | ✅ `003_procedures.sql` : `sp_bilan_salle(room_id)`, appelée dans `RoomRepository` et affichée sur la fiche salle | US-61 |
| 3 | ✅ `004_triggers.sql` : `trg_session_history` (AFTER UPDATE, rien si le statut ne change pas), vérifié sur MySQL | US-60 |
| 4 | ✅ Reconstruire sur une **base vierge** (`composer db:reset` : PDO envoie chaque fichier en une fois, pas besoin de `DELIMITER`), ordre écrit dans le README | US-64 |
| 5 | ✅ Preuves (`docs/preuves/US-65.md`) : trigger avant/après, `CALL`, extrait du repository, page qui dépend de chaque vue | US-65 |

**✅ Jalon atteint si :** la base se reconstruit de zéro et chaque objet SQL est utilisé par une vraie page.

---

## Jalon 3 — Jeudi après-midi : incident + première extension

| # | Tâche | Ticket |
|---|---|---|
| 1 | ✅ Incident imposé : reproduire → diagnostiquer → corriger → test qui prouve le correctif → `templates/RAPPORT_INCIDENT.md` · fait jeudi matin : INC-TEV-01, `docs/incidents/INC-TEV-01.md`, `tests/incident-inc-tev-01.php` · commité et poussé (b1d7d5e), 🟡 PR à ouvrir | US-72 |
| 2 | Non-régression : `composer test` vert ✅ (16 suites), E1/E5/E10 rejoués à la main ✅ (recette HTTP du 11/12, T01 à T12) | — |
| 3 | ✅ **Si tout est vert :** extension n°1 **E2** (équipement critique HS) · fait jeudi après-midi : migration `005`, `tests/extension-e2.php` · vérifiée sur MySQL, 🟡 commit | US-90 à 92 |
| 4 | Sinon, ou en plus : **E9**, peu coûteuse une fois `sp_bilan_salle` en place | US-96 à 98 |

**✅ Jalon atteint si :** l'évolution et l'incident sont traçables (fiche + rapport + tests) et les trois règles restent stables.

---

## Jalon 4 — Vendredi matin : gel et recette (Épic 7)

| # | Tâche | Ticket |
|---|---|---|
| 1 | ✅ **Gel du périmètre** : on n'ajoute plus rien, on corrige seulement | US-80 |
| 2 | ✅ Recette complète : [`docs/RECETTE.md`](docs/RECETTE.md), 26 essais HTTP sur MySQL | US-80 |
| 3 | ✅ Revue sécurité ([`docs/SECURITE.md`](docs/SECURITE.md), faille de « Mes réservations » corrigée, en-têtes HTTP ajoutés) : requêtes préparées, `e()` partout, CSRF, droits dans les services, pas de `.env` dans Git, limite de 5 essais sur « Mes réservations » | US-81 |
| 4 | ✅ `mysqldump` puis restauration testée (base identique, recette T24) | US-82 |

## Jalon 5 — Vendredi après-midi : livraison

| # | Tâche | Ticket |
|---|---|---|
| 1 | ✅ README final : installation, comptes de test, ordre des migrations, contrat API | US-83 |
| 2 | ✅ Captures de preuve : E2 dans [`docs/preuves/e2/`](docs/preuves/e2/README.md) (12 captures), EV-TEV-01, INC-TEV-01 et US-65 dans `docs/preuves/` | — |
| 3 | ✅ Tag `v1.0` sur `main` (a5a073a, fusion de la PR #6), poussé | US-84 |
| 4 | Démo de 5 à 7 min : option E1 qui bloque le groupe B → GM affecté et conflit E5 → checklist 2/3 puis 3/3 (E10) → démarrage. Bonus : « Mes réservations » et l'API · 🟡 script minuté prêt : [`docs/DEMONSTRATION.md`](docs/DEMONSTRATION.md) | US-85 |

**✅ Jalon atteint si :** quelqu'un d'autre peut lancer, comprendre et vérifier le projet avec le seul README.

---

## Après la v1 (si du temps reste)

1. ✅ Extensions E6 (partie interrompue, US-93 à 95) et E9 (maintenance après dix parties, US-96 à 98) : faites le 11/12, version `v1.1`
2. Pistes déjà notées dans le journal : changement de mot de passe par le game master, limitation des essais de « Mes réservations » par adresse IP
3. ✅ Bonus du backlog : planning en calendrier, écran « régie », taux d'occupation et historique de maintenance (US-110, 111, 113, 114), faits le 11/12, version `v1.2` ; QR code de check-in (US-112) en attente

## Points de vigilance

| Risque | Parade |
|---|---|
| Gros volume de travail non commité | Commiter avant l'API, puis à chaque ticket |
| API qui duplique les règles | Les contrôleurs API appellent les mêmes services que le HTML (US-54) |
| `DELIMITER` refusé par PDO | Fichiers sans `DELIMITER`, envoyés en une fois par `bin/db-reset.php` (vérifié pour la procédure) |
| Trigger refusé par MySQL (erreur 1419, journal binaire) | `log_bin_trust_function_creators = 1` : option `docker run` dans le README, étape dans la CI, `SET PERSIST` pour le conteneur existant |
| Vues qui cassent les pages existantes | Brancher une vue à la fois, en gardant `composer test` vert |
| Débordement de jeudi sur vendredi | Couper l'extension en premier, jamais l'incident ni la recette |
