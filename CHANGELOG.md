# Journal des versions — EscapeOps

## v1.2 — 11 décembre 2026 (bonus)

Quatre bonus du backlog. Aucune migration et aucune bibliothèque ajoutée : `composer db:reset` reste valable.

- **Planning en calendrier (US-110)** : `GET /gestion/sessions/calendrier?semaine=AAAA-MM-JJ`, grille de la semaine du lundi au dimanche, navigation d'une semaine à l'autre. Une date invalide ramène à la semaine courante. Responsable et admin.
- **Écran « régie » (US-111)** : `GET /espace/regie`, une carte par salle avec la session en cours ou la prochaine, puis la suivante ; temps restant, dépassement, retard ou délai avant le début ; page actualisée toutes les 30 secondes. Tout le personnel.
- **Taux d'occupation (US-113)** : `GET /gestion/occupation?jours=7|30|90`, sessions proposées (hors annulées), sessions occupées (au moins une réservation confirmée) et taux, par salle et au total. Responsable et admin.
- **Historique de maintenance (US-114)** : la fiche salle de gestion liste les contrôles enregistrés (E9), du plus récent au plus ancien.
- Non fait : QR code de check-in (US-112), en attente de l'accord pour ajouter une bibliothèque.

**Qualité**
- `composer test` : 20 suites vertes (nouvelles : `tests/bonus-calendrier-regie.php`, 27 vérifications ; `tests/bonus-occupation-maintenance.php`, 24 vérifications).
- Recette sur MySQL : essais T37 à T44 de `docs/RECETTE.md`. Captures dans `docs/preuves/bonus/`.

## v1.1 — 11 décembre 2026

Ajout des deux extensions restantes. Aucune migration : le schéma de la v1.0 suffit (`composer db:reset` reste valable).

**E6 — Partie interrompue (US-93 à 95)**
- Un incident de gravité « critique » interrompt la partie en cours dans sa salle (`EN_COURS` → `INTERROMPUE`), dans la même transaction que l'incident. Un incident mineur ne change rien.
- Seul un responsable ou un administrateur peut ensuite reprendre la partie (« Reprendre la partie ») ou l'annuler. Un game master reçoit un 403. Un état « Interrompue » envoyé à la main est refusé (422).
- La fiche d'une session affiche l'historique de ses états, écrit par le trigger `trg_session_history` (US-60).

**E9 — Maintenance après dix parties (US-96 à 98)**
- Le badge « Contrôle à prévoir » apparaît sur la fiche salle de gestion et au tableau de bord dès 10 parties terminées depuis le dernier contrôle. Le compteur vient de la procédure `sp_bilan_salle` (US-61) ; les annulées et les interrompues ne comptent pas.
- Nouveau : `POST /gestion/salles/{id}/controle`, pour enregistrer un contrôle avec un commentaire facultatif. Le compteur repart à zéro. Un game master reçoit un 403.

**Qualité**
- `composer test` : 18 suites vertes (nouvelles : `tests/extension-e6.php`, 23 vérifications ; `tests/extension-e9.php`, 19 vérifications).
- Recette sur MySQL : essais T27 à T36 de `docs/RECETTE.md`. Captures dans `docs/preuves/e6/` et `docs/preuves/e9/`.
- Captures E2 ajoutées dans `docs/preuves/e2/`.

## v1.0 — 11 décembre 2026

Première version livrée : règles contractuelles E1 (option de 15 minutes), E5 (un game master par créneau) et E10 (checklist d'ouverture), API JSON, SQL avancé (vues, procédure, trigger), évolution EV-TEV-01, incident INC-TEV-01, extension E2, recette (`docs/RECETTE.md`), revue de sécurité (`docs/SECURITE.md`), sauvegarde et restauration testées.
