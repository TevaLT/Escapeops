<?php

declare(strict_types=1);

/**
 * Bonus B4 « Taux d'occupation » et B5 « Historique de maintenance ».
 * Critères : validation des périodes et calcul du pourcentage (OccupancyRate) · droits d'accès
 * · exclusion des sessions annulées et des options EN_ATTENTE · fenêtre glissante (30 / 90 jours)
 * · salle sans session et total · historique des contrôles trié du plus récent au plus ancien.
 */

use App\Domain\OccupancyRate;
use App\Repository\RoomRepository;
use App\Service\RoomService;
use App\Support\FixedClock;

require __DIR__ . '/support/bootstrap.php';

['admin' => $admin, 'responsable' => $responsable, 'camille' => $camille] = testUsers();
$database = testDatabase();
$clock = new FixedClock(new DateTimeImmutable('2026-11-24 12:00:00'));

$roomRepository = new RoomRepository($database);
$rooms = new RoomService($roomRepository, $clock);

// --- Règles pures (OccupancyRate) ------------------------------------------------------
check('OccupancyRate : days("7") = 7', 7, OccupancyRate::days('7'));
check('OccupancyRate : days(90) = 90', 90, OccupancyRate::days(90));
check('OccupancyRate : days("15") = 30', 30, OccupancyRate::days('15'));
check('OccupancyRate : days(null) = 30', 30, OccupancyRate::days(null));
check('OccupancyRate : days(["x"]) = 30', 30, OccupancyRate::days(['x']));
check('OccupancyRate : percent(0, 0) = null', null, OccupancyRate::percent(0, 0));
check('OccupancyRate : percent(1, 3) = 33', 33, OccupancyRate::percent(1, 3));
check('OccupancyRate : percent(2, 3) = 67', 67, OccupancyRate::percent(2, 3));
check('OccupancyRate : percent(4, 4) = 100', 100, OccupancyRate::percent(4, 4));

// --- B4 : droits d'accès au taux d'occupation ------------------------------------------
check('B4 game master : accès refusé', 'AccessDeniedException', outcome(fn () => $rooms->occupancy($camille, 30)));
check('B4 anonyme : accès refusé', 'AccessDeniedException', outcome(fn () => $rooms->occupancy(null, 30)));

// --- B4 : sessions et réservations de test ---------------------------------------------
// Salle 1 : 4 sessions dans la fenêtre de 30 jours (2026-10-26 → 2026-11-24) :
// 1 annulée, 2 avec réservation CONFIRMEE, 1 avec seulement une option EN_ATTENTE.
$sConfirmed1 = addSession($database, 1, '2026-11-20 14:00:00', '2026-11-20 15:00:00', 'TERMINEE');
$sConfirmed2 = addSession($database, 1, '2026-11-24 18:00:00', '2026-11-24 19:00:00', 'PRETE');
$sOptionOnly = addSession($database, 1, '2026-11-22 10:00:00', '2026-11-22 11:00:00', 'PREVUE');
$sCancelled = addSession($database, 1, '2026-11-21 10:00:00', '2026-11-21 11:00:00', 'ANNULEE');
// Session plus vieille que 30 jours (incluse à 90 jours, exclue à 30 jours)
$sOld = addSession($database, 1, '2026-10-10 14:00:00', '2026-10-10 15:00:00', 'TERMINEE');
// Session future (demain) : hors fenêtre [from, demain 00:00[
addSession($database, 1, '2026-11-25 10:00:00', '2026-11-25 11:00:00', 'PREVUE');

$database->insert('reservation', [
    'id_session' => $sConfirmed1,
    'nom_groupe' => 'Équipe Alpha',
    'contact' => 'alpha@example.test',
    'nb_joueurs' => 4,
    'statut' => 'CONFIRMEE',
    'date_creation' => '2026-11-19 10:00:00',
]);
$database->insert('reservation', [
    'id_session' => $sConfirmed2,
    'nom_groupe' => 'Équipe Bêta',
    'contact' => 'beta@example.test',
    'nb_joueurs' => 5,
    'statut' => 'CONFIRMEE',
    'date_creation' => '2026-11-23 10:00:00',
]);
$database->insert('reservation', [
    'id_session' => $sOptionOnly,
    'nom_groupe' => 'Option Gamma',
    'contact' => 'gamma@example.test',
    'nb_joueurs' => 3,
    'statut' => 'EN_ATTENTE',
    'date_creation' => '2026-11-21 10:00:00',
    'date_expiration' => '2026-11-21 10:15:00',
]);
$database->insert('reservation', [
    'id_session' => $sCancelled,
    'nom_groupe' => 'Annulée Delta',
    'contact' => 'delta@example.test',
    'nb_joueurs' => 4,
    'statut' => 'CONFIRMEE',
    'date_creation' => '2026-11-20 09:00:00',
]);
$database->insert('reservation', [
    'id_session' => $sOld,
    'nom_groupe' => 'Ancienne Epsilon',
    'contact' => 'epsilon@example.test',
    'nb_joueurs' => 4,
    'statut' => 'CONFIRMEE',
    'date_creation' => '2026-10-09 10:00:00',
]);

$occ30 = $rooms->occupancy($responsable, null);
check('B4 30 jours : bornes du/au', ['2026-10-26', '2026-11-24', 30], [$occ30['du'], $occ30['au'], $occ30['jours']]);
check(
    'B4 30 jours salle 1 : 3 offertes, 2 réservées, taux 67 %',
    [1, 3, 2, 67],
    [$occ30['salles'][0]['id_salle'], $occ30['salles'][0]['offertes'], $occ30['salles'][0]['reservees'], $occ30['salles'][0]['taux']]
);
check(
    'B4 30 jours salle 2 sans session : 0 offerte, 0 réservée, taux null',
    [2, 0, 0, null],
    [$occ30['salles'][1]['id_salle'], $occ30['salles'][1]['offertes'], $occ30['salles'][1]['reservees'], $occ30['salles'][1]['taux']]
);
check('B4 30 jours total : 3 offertes, 2 réservées, taux 67 %', ['offertes' => 3, 'reservees' => 2, 'taux' => 67], $occ30['total']);

$occ90 = $rooms->occupancy($admin, '90');
check(
    'B4 90 jours salle 1 : la session ancienne est incluse (4 offertes, 3 réservées, taux 75 %)',
    [4, 3, 75],
    [$occ90['salles'][0]['offertes'], $occ90['salles'][0]['reservees'], $occ90['salles'][0]['taux']]
);
check('B4 90 jours total : 4 offertes, 3 réservées, taux 75 %', ['offertes' => 4, 'reservees' => 3, 'taux' => 75], $occ90['total']);

// --- B5 : historique de maintenance (controls) -----------------------------------------
check('B5 game master : accès refusé', 'AccessDeniedException', outcome(fn () => $rooms->controls($camille, 1)));
check('B5 anonyme : accès refusé', 'AccessDeniedException', outcome(fn () => $rooms->controls(null, 1)));
check('B5 salle inconnue : introuvable', 'NotFoundException', outcome(fn () => $rooms->controls($responsable, 999)));
check('B5 liste vide au départ', [], $rooms->controls($responsable, 1));

$rooms->recordControl($responsable, 1, ['commentaire' => 'Vérification des serrures']);
$clock->advance('+2 hours');
$rooms->recordControl($admin, 1, ['commentaire' => 'Remplacement du capteur magnétique']);

$controls = $rooms->controls($responsable, 1);
check('B5 deux contrôles enregistrés', 2, count($controls));
check(
    'B5 le plus récent est en premier avec responsable et commentaire',
    ['2026-11-24 14:00:00', 'Alice', 'Admin', 'Remplacement du capteur magnétique'],
    [$controls[0]['date_controle'], $controls[0]['prenom'], $controls[0]['nom'], $controls[0]['commentaire']]
);
check(
    'B5 le plus ancien est en second avec responsable et commentaire',
    ['2026-11-24 12:00:00', 'Bastien', 'Moreau', 'Vérification des serrures'],
    [$controls[1]['date_controle'], $controls[1]['prenom'], $controls[1]['nom'], $controls[1]['commentaire']]
);

finish('des bonus occupation et maintenance');
