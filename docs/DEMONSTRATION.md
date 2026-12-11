# Scénario de démonstration personnelle

**Sujet :** EscapeOps, gestion des sessions d'un escape game pour le client fictif « Les Archives Obscures »
**Étudiant :** TevaLT
**Trois règles contractuelles :** E1 option exclusive de 15 minutes · E5 pas de double affectation d'un game master · E10 checklist d'ouverture complète avant le démarrage

Avant de commencer : `composer db:reset` (les dates du jeu d'essai partent du jour courant), puis `composer serve`. Ouvrir trois fenêtres : une privée (client), une connectée en responsable, une connectée en game master (David). Mot de passe des comptes : `EscapeOps2026!`. Si le port 8080 est déjà pris, lancer `php -S 127.0.0.1:8099 -t public public/router.php`.

## Démo de 5–7 minutes

### 1. Client / besoin (40 secondes)
Les Archives Obscures gèrent 3 salles. Le besoin : publier les créneaux, laisser un groupe poser une option sans compte, affecter les game masters sans conflit, et ne jamais ouvrir une salle non préparée.

### 2. Maquette / architecture / MCD-MLD (50 secondes)
`Maquette-EscapeOps.pdf`, `MCD_EscapeOps.png`, `docs/MLD.md`. Architecture en couches : Repository (SQL) → Domain (règles pures) → Service (droits puis validation) → Controller → template. Une règle n'est écrite qu'une fois, dans le Domain ou le Service, et sert au HTML comme à l'API.

### 3. Parcours fonctionnel (1 minute)
Vitrine → fiche d'une salle (bilan calculé par la procédure `sp_bilan_salle`) → créneaux du jour → tableau de bord `/gestion` du responsable (vue `v_dashboard_exploitation`).

### 4. Règle E1 — succès / refus (30 secondes)
Fenêtre client : réserver la session de 18 h 30 de « La Crypte du Scribe » → option posée, page de suivi avec le code. Deuxième fenêtre privée : réserver le même créneau → refus 409 « option jusqu'à … : réessayez après cette heure ». (Recette T02, T03.)

### 5. Règle E5 — succès / refus (30 secondes)
Responsable, session de 18 h 30 de « La Crypte du Scribe » : affecter Camille → refus, le message nomme sa session de 18 h 00 au « Cabinet des Ombres ». Session de 19 h 20 du « Cabinet des Ombres » : affecter David → accepté. (T05, T06.)

### 6. Règle E10 — succès / refus (30 secondes)
David, session de 19 h 20 : cocher 2 points sur 3 → refus, la session reste « prévue ». Démarrer → refus « salle non prête ». Cocher les 3 points → « prête », puis démarrer → « en cours ». (T08 à T12.)

### 7. API / HTTP / sécurité (1 minute)
`GET /api/sessions?roomId=1` (disponibilité calculée par E1). `POST /api/reservations` sur un créneau sous option → 409, la même règle que le formulaire. `POST /api/incidents` sans connexion → 401. Un game master sur `/gestion` → 403. Formulaires protégés par jeton CSRF, affichage échappé par `e()` (essai `<script>` dans le nom du groupe : affiché en texte).

### 8. Évolution / incident et tests (1 minute)
EV-TEV-01 (issue #8) : checklist et game master obligatoires. INC-TEV-01 (issue #13) : rapport `docs/incidents/INC-TEV-01.md`, test `tests/incident-inc-tev-01.php`. Extension E2 : un incident bloquant sur la porte secrète (équipement critique) ferme la salle aux réservations, le groupe confirmé apparaît « à recontacter », la résolution par le responsable rouvre la salle (T14 à T18). Lancer `composer test` : 16 suites vertes.

### 9. Déploiement / limites (30 secondes)
Section « Déploiement » du README : `.env` hors de Git, sauvegarde `mysqldump` et restauration testées (T24). Limites : pas de migration incrémentale, `db:reset` destructif, essais de « Mes réservations » limités par session et non par adresse IP.

## Préparation des données

| Étape | Compte de démonstration | Données nécessaires | Résultat attendu |
|---|---|---|---|
| E1 | Aucun (fenêtres privées) | Session 6, La Crypte du Scribe, 18 h 30, libre | Option puis refus 409 du second groupe |
| E5 | responsable@escapeops.test | Camille sur la session 2 (18 h 00) | Refus pour la session 6, David accepté sur la session 3 |
| E10 | david@escapeops.test | Session 3 affectée à David | 2/3 refusé, 3/3 « prête », démarrage |
| E2 | camille@escapeops.test puis responsable | Porte secrète (critique) du Cabinet des Ombres | Salle fermée, groupe à recontacter, réouverture |
| Client | martin@example.test + `MART-6789` | Jeu d'essai | « Mes réservations » |

## Preuves
- Maquettes : `Maquette-EscapeOps.pdf`
- Modélisation : `MCD_EscapeOps.png`, `docs/MLD.md`, `docs/cas-utilisation.md`
- API : `starter-kit/docs/API.md`, `tests/api.php`
- Tests : `composer test` (20 suites), `docs/RECETTE.md` (essais sur MySQL)
- Extensions (bonus, v1.1) : E6 partie interrompue (`docs/preuves/e6/`), E9 contrôle après dix parties (`docs/preuves/e9/`)
- Bonus (v1.2) : calendrier, régie, taux d'occupation, historique de maintenance (`docs/preuves/bonus/`)
- Git/issue : PR #1, #4, #5 ; issues #8 (EV-TEV-01) et #13 (INC-TEV-01)
- Maintenance : `docs/incidents/INC-TEV-01.md`, `docs/preuves/US-65.md`, `docs/SECURITE.md`
- URL / release : tag `v1.0`

## Plan de secours
Si le serveur local ne démarre pas : captures de `docs/preuves/`, sortie de `composer test` (fonctionne sans MySQL, base SQLite en mémoire) et le tableau de `docs/RECETTE.md`.
