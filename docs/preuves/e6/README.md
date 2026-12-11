# Preuves — extension E6 : partie interrompue (US-93 à 95)

Scénario joué le 11/12/2026 sur MySQL 8.4 avec le jeu d'essai (base remise à zéro par `composer db:reset` avant et après) : David démarre la session de 19 h 20 du Cabinet des Ombres (checklist 3/3), puis déclare un incident de gravité critique dans la salle ; la partie en cours passe automatiquement à « Interrompue » ; seul un responsable peut la reprendre ou l'annuler ; chaque changement d'état est tracé par le trigger `trg_session_history` (US-60) et affiché sur la fiche de la session.

| Capture | Compte | Ce qu'elle montre | Ticket |
|---|---|---|---|
| [00_vue_du_game_master_sans_bouton_de_reprise.png](00_vue_du_game_master_sans_bouton_de_reprise.png) | David (game master affecté) | session interrompue : bandeau d'alerte, « Aucune action possible pour vous », historique Prévue → Prête → En cours → Interrompue | US-93, US-94, US-95 |
| [01_session_interrompue_historique.png](01_session_interrompue_historique.png) | responsable | même session : boutons « Reprendre la partie » et « Annuler la session », historique des états | US-94, US-95 |
| [02_partie_reprise_par_le_responsable.png](02_partie_reprise_par_le_responsable.png) | responsable | après « Reprendre la partie » : session de nouveau En cours, ligne Interrompue → En cours ajoutée à l'historique | US-94, US-95 |

## Tests automatisés

La suite [`starter-kit/tests/extension-e6.php`](../../../starter-kit/tests/extension-e6.php) (23 vérifications : incident mineur sans effet, incident critique qui interrompt la seule partie en cours de la salle, droits de reprise et d'annulation, historique) est lancée par `composer test`. Un game master qui tente la reprise reçoit 403, et un état « Interrompue » envoyé à la main est refusé (422).
