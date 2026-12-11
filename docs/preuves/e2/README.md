# Preuves — extension E2 : équipement critique hors service (US-90 à 92)

Scénario joué le 11/12/2026 sur MySQL 8.4 avec le jeu d'essai, base remise à zéro par `composer db:reset` avant et après : un incident bloquant sur un équipement `CRITIQUE` ferme la salle aux nouvelles réservations, les réservations confirmées passent « à recontacter » sans être supprimées, et la résolution rouvre la salle (la fermeture est calculée, jamais écrite en base).

| Capture | Compte | Ce qu'elle montre | Ticket |
|---|---|---|---|
| [01_declaration_incident_critique.png](01_declaration_incident_critique.png) | Camille (game master) | formulaire rempli : salle Le Cabinet des Ombres, équipement « Mécanisme de la porte secrète » (critique), gravité critique, bloquant | US-90 |
| [02_incident_declare.png](02_incident_declare.png) | Camille | incident enregistré dans la liste | US-90 |
| [03_fiche_salle_fermee.png](03_fiche_salle_fermee.png) | visiteur | fiche publique de la salle : créneaux fermés à la réservation | US-90 |
| [04_reservation_impossible.png](04_reservation_impossible.png) | visiteur | page de réservation d'un créneau de la salle : réservation impossible | US-90 |
| [05_api_salle_fermee.png](05_api_salle_fermee.png) | visiteur | `GET /api/sessions?roomId=1` : `disponibilite` `SALLE_FERMEE` | US-90 |
| [06_tableau_de_bord_a_recontacter.png](06_tableau_de_bord_a_recontacter.png) | responsable | tableau de bord : réservations fermées, groupe confirmé à recontacter avec son contact | US-91 |
| [07_incident_a_resoudre.png](07_incident_a_resoudre.png) | responsable | liste des incidents avec le bouton de résolution | US-92 |
| [08_incident_resolu.png](08_incident_resolu.png) | responsable | incident passé à résolu | US-92 |
| [09_tableau_de_bord_apres_resolution.png](09_tableau_de_bord_apres_resolution.png) | responsable | salle rouverte, le groupe reste à recontacter tant qu'il n'a pas été joint | US-91, US-92 |
| [10_groupe_recontacte.png](10_groupe_recontacte.png) | responsable | après le bouton « Recontacté » : liste vide, réservation toujours confirmée | US-91 |
| [11_fiche_salle_rouverte.png](11_fiche_salle_rouverte.png) | visiteur | fiche publique : créneaux de nouveau réservables | US-92 |
| [12_api_salle_rouverte.png](12_api_salle_rouverte.png) | visiteur | API : `disponibilite` redevenue `LIBRE` pour le créneau libre | US-92 |

## Tests automatisés

La suite [`starter-kit/tests/extension-e2.php`](../../../starter-kit/tests/extension-e2.php) (46 vérifications : équipement non critique, critique, résolution) est lancée par `composer test`.
