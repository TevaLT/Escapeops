# Preuves — bonus de la v1.2 (US-110, 111, 113, 114)

Captures prises le 11/12/2026 vers 11 h, sur MySQL 8.4 avec le jeu d'essai remis à zéro (`composer db:reset`). Ce sont des pages en lecture seule : la base n'a pas été modifiée pendant les captures. Elles ont été faites avec Chrome sans fenêtre, piloté par le protocole DevTools.

| Capture | Compte | Ce qu'elle montre | Ticket |
|---|---|---|---|
| [b1_01_calendrier_semaine.png](b1_01_calendrier_semaine.png) | responsable | semaine du lundi 7 décembre, jour courant encadré, sessions rangées par jour, session annulée barrée | US-110 |
| [b1_02_calendrier_semaine_suivante.png](b1_02_calendrier_semaine_suivante.png) | responsable | lien « Semaine suivante → » : semaine du 14 décembre | US-110 |
| [b2_01_regie_game_master.png](b2_01_regie_game_master.png) | game master | écran régie : heure en grand, une carte par salle, « Prochaine » puis « Ensuite », délai avant le début, actualisation toutes les 30 s | US-111 |
| [b4_01_taux_occupation_90_jours.png](b4_01_taux_occupation_90_jours.png) | responsable | taux d'occupation sur 90 jours : Cabinet des Ombres 2 sessions occupées sur 3 (67 %), total 40 % | US-113 |
| [b4_02_occupation_refusee_au_game_master.png](b4_02_occupation_refusee_au_game_master.png) | game master | page « Accès refusé » (403) | US-113 |
| [b5_01_fiche_salle_historique_maintenance.png](b5_01_fiche_salle_historique_maintenance.png) | responsable | fiche salle : section « Historique de maintenance » (date, responsable, commentaire) sous le formulaire de contrôle | US-114 |

## Tests automatisés

- [`starter-kit/tests/bonus-calendrier-regie.php`](../../../starter-kit/tests/bonus-calendrier-regie.php) : 27 vérifications (semaine, droits, états de la régie et minutes aux bornes).
- [`starter-kit/tests/bonus-occupation-maintenance.php`](../../../starter-kit/tests/bonus-occupation-maintenance.php) : 24 vérifications (périodes, taux, annulées et options exclues, historique trié, droits).

Les deux suites sont lancées par `composer test`. La recette HTTP correspondante figure dans [`docs/RECETTE.md`](../../RECETTE.md) (T37 à T44).
