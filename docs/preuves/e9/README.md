# Preuves — extension E9 : maintenance après dix parties (US-96 à 98)

Scénario joué le 11/12/2026 sur MySQL 8.4 ; dix sessions terminées ajoutées par SQL dans Le Laboratoire Interdit pour atteindre le seuil ; le compteur vient de la procédure stockée `sp_bilan_salle` (US-61) : seules les sessions terminées depuis le dernier contrôle comptent, les annulées et interrompues non ; enregistrer un contrôle remet le compteur à zéro.

| Capture | Compte | Ce qu'elle montre | Ticket |
|---|---|---|---|
| [01_tableau_de_bord_controle_a_prevoir.png](01_tableau_de_bord_controle_a_prevoir.png) | responsable | carte de la salle avec le badge « Contrôle à prévoir » | US-96 |
| [02_fiche_salle_10_parties.png](02_fiche_salle_10_parties.png) | responsable | bilan d'exploitation : 10 parties terminées depuis le dernier contrôle (seuil : 10), badge et formulaire « Enregistrer un contrôle » | US-96, US-97 |
| [03_controle_enregistre_compteur_a_zero.png](03_controle_enregistre_compteur_a_zero.png) | responsable | après l'enregistrement : message de confirmation, dernier contrôle daté du jour, « Encore 10 partie(s) avant le prochain contrôle » | US-97 |

## Tests automatisés

La suite [`starter-kit/tests/extension-e9.php`](../../../starter-kit/tests/extension-e9.php) (19 vérifications : 9 parties sans badge, 10 avec badge, annulées et interrompues ignorées, contrôle qui remet à zéro, droits, commentaire trop long, tableau de bord) est lancée par `composer test`. Un game master qui tente d'enregistrer un contrôle reçoit 403.
