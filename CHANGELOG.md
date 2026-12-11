# Journal des versions — EscapeOps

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
