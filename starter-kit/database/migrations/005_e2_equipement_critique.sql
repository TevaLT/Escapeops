-- EscapeOps — 005 : extension E2 « Le mécanisme critique est hors service » (US-90 à US-92)
-- MySQL 8.4. Les deux vues de 002 sont redéfinies avec une colonne de plus ; leurs autres colonnes ne changent pas.
--
-- Règle (US-90) : une salle est fermée à la réservation tant qu'elle a un incident OUVERT, bloquant,
-- qui touche un équipement CRITIQUE. Un incident bloquant sur un équipement non critique, ou sans
-- équipement, ne ferme pas les réservations (il garde son effet sur le tableau de bord : est_bloquee).
-- Le blocage est calculé, jamais écrit : résoudre l'incident rouvre la salle tout de suite (US-92).
-- Même condition dans IncidentRepository::ROOM_CLOSED_SQL (fiche salle, formulaire de réservation).

-- v_planning_detaille + salle_fermee (1 si la salle de la session est fermée à la réservation).
-- Utilisée par GET /api/sessions : un créneau à venir de cette salle y est SALLE_FERMEE.
CREATE OR REPLACE VIEW v_planning_detaille AS
SELECT s.id_session,
       s.id_salle,
       s.id_game_master,
       s.date_debut,
       s.date_fin,
       s.statut,
       sa.nom AS salle,
       gm.prenom AS gm_prenom,
       gm.nom AS gm_nom,
       (SELECT r.nom_groupe FROM reservation r
         WHERE r.id_session = s.id_session AND r.statut = 'CONFIRMEE'
         LIMIT 1) AS groupe,
       (SELECT r.nom_groupe FROM reservation r
         WHERE r.id_session = s.id_session AND r.statut = 'EN_ATTENTE'
         ORDER BY r.date_expiration DESC LIMIT 1) AS option_groupe,
       (SELECT MAX(r.date_expiration) FROM reservation r
         WHERE r.id_session = s.id_session AND r.statut = 'EN_ATTENTE') AS option_expire_le,
       CASE WHEN EXISTS (SELECT 1 FROM incident i
                           JOIN equipement e ON e.id_equipement = i.id_equipement
                          WHERE i.id_salle = s.id_salle AND i.statut = 'OUVERT'
                            AND i.est_bloquant = 1 AND e.est_critique = 1)
            THEN 1 ELSE 0 END AS salle_fermee
  FROM session s
  JOIN salle sa ON sa.id_salle = s.id_salle
  LEFT JOIN utilisateur gm ON gm.id_utilisateur = s.id_game_master;

-- v_dashboard_exploitation + salle_fermee + a_recontacter : nombre de réservations confirmées de la salle
-- marquées « à recontacter » et pas encore traitées (US-91 ; une session annulée par le responsable
-- marque aussi son groupe, voir SessionService). La liste détaillée vient de ReservationRepository::toRecontact().
CREATE OR REPLACE VIEW v_dashboard_exploitation AS
SELECT sa.id_salle,
       sa.nom,
       (SELECT COUNT(*) FROM incident i
         WHERE i.id_salle = sa.id_salle AND i.statut = 'OUVERT') AS incidents_ouverts,
       (SELECT COUNT(*) FROM incident i
         WHERE i.id_salle = sa.id_salle AND i.statut = 'OUVERT' AND i.est_bloquant = 1) AS incidents_bloquants,
       (SELECT COUNT(*) FROM session s
         WHERE s.id_salle = sa.id_salle AND s.statut = 'EN_COURS') AS parties_en_cours,
       CASE WHEN EXISTS (SELECT 1 FROM incident i
                          WHERE i.id_salle = sa.id_salle AND i.statut = 'OUVERT' AND i.est_bloquant = 1)
            THEN 1 ELSE 0 END AS est_bloquee,
       CASE WHEN EXISTS (SELECT 1 FROM incident i
                           JOIN equipement e ON e.id_equipement = i.id_equipement
                          WHERE i.id_salle = sa.id_salle AND i.statut = 'OUVERT'
                            AND i.est_bloquant = 1 AND e.est_critique = 1)
            THEN 1 ELSE 0 END AS salle_fermee,
       (SELECT COUNT(*) FROM reservation r
          JOIN session s ON s.id_session = r.id_session
         WHERE s.id_salle = sa.id_salle AND r.statut = 'CONFIRMEE' AND r.a_recontacter = 1) AS a_recontacter
  FROM salle sa;
