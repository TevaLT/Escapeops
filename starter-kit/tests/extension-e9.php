<?php

declare(strict_types=1);

/**
 * Extension E9 « Maintenance après dix parties » (US-96 à US-98).
 * Critères : seuil à 10 parties terminées depuis le dernier contrôle · les annulées et interrompues
 * ne comptent pas · enregistrement d'un contrôle réservé au responsable/admin, validation du commentaire
 * · remise à zéro du compteur · reprise après contrôle · badge au tableau de bord.
 * Lancement : composer test
 */

use App\Domain\MaintenanceCheck;
use App\Repository\DashboardRepository;
use App\Repository\IncidentRepository;
use App\Repository\ReservationRepository;
use App\Repository\RoomRepository;
use App\Service\DashboardService;
use App\Service\RoomService;
use App\Support\FixedClock;

require __DIR__ . '/support/bootstrap.php';

['admin' => $admin, 'responsable' => $responsable, 'camille' => $camille] = testUsers();
$database = testDatabase();
$clock = new FixedClock(new DateTimeImmutable('2026-11-24 12:00:00'));

$roomRepository = new RoomRepository($database);
$rooms = new RoomService($roomRepository, $clock);
$dashboard = new DashboardService(
    new DashboardRepository($database),
    new IncidentRepository($database),
    sessionService($database, $clock),
    new ReservationRepository($database),
    $roomRepository,
    $clock
);

// --- Règle pure (MaintenanceCheck) -----------------------------------------------------
check('Domaine : seuil fixé à 10', 10, MaintenanceCheck::THRESHOLD);
check('Domaine : 9 parties → contrôle non dû, 1 restante', [false, 1], [MaintenanceCheck::isDue(9), MaintenanceCheck::remaining(9)]);
check('Domaine : 10 parties → contrôle dû, 0 restante', [true, 0], [MaintenanceCheck::isDue(10), MaintenanceCheck::remaining(10)]);
check('Domaine : 12 parties → contrôle dû, 0 restante', [true, 0], [MaintenanceCheck::isDue(12), MaintenanceCheck::remaining(12)]);

// --- Salle 1 sans contrôle : 9 puis 10 sessions TERMINEE (US-96) -----------------------
for ($day = 1; $day <= 9; $day++) {
    $date = sprintf('2026-11-%02d', $day);
    addSession($database, 1, $date . ' 14:00:00', $date . ' 15:00:00', 'TERMINEE');
}

$bilan = $rooms->bilan($responsable, 1);
check(
    'US-96 salle 1 avec 9 parties terminées : pas de badge, avant_controle = 1',
    [9, false, 1],
    [$bilan['terminees_depuis_controle'], $bilan['controle_a_prevoir'], $bilan['avant_controle']]
);

addSession($database, 1, '2026-11-10 14:00:00', '2026-11-10 15:00:00', 'TERMINEE');
$bilan = $rooms->bilan($responsable, 1);
check(
    'US-96 salle 1 avec 10 parties terminées : badge affiché, avant_controle = 0',
    [10, true, 0],
    [$bilan['terminees_depuis_controle'], $bilan['controle_a_prevoir'], $bilan['avant_controle']]
);

// --- Salle 2 : 9 TERMINEE + 3 ANNULEE + 1 INTERROMPUE (US-96) --------------------------
for ($day = 1; $day <= 9; $day++) {
    $date = sprintf('2026-11-%02d', $day);
    addSession($database, 2, $date . ' 14:00:00', $date . ' 15:00:00', 'TERMINEE');
}
for ($day = 10; $day <= 12; $day++) {
    $date = sprintf('2026-11-%02d', $day);
    addSession($database, 2, $date . ' 14:00:00', $date . ' 15:00:00', 'ANNULEE');
}
addSession($database, 2, '2026-11-13 14:00:00', '2026-11-13 15:00:00', 'INTERROMPUE');

$bilan2 = $rooms->bilan($responsable, 2);
check(
    'US-96 salle 2 (9 terminées + 3 annulées + 1 interrompue) : seules les terminées comptent, pas de badge',
    [9, false, 1],
    [$bilan2['terminees_depuis_controle'], $bilan2['controle_a_prevoir'], $bilan2['avant_controle']]
);

// --- Tableau de bord avant contrôle (US-98) --------------------------------------------
$badges = array_column($dashboard->overview()['salles'], 'controle_a_prevoir', 'id_salle');
check('US-98 tableau de bord : controle_a_prevoir vrai pour la salle à 10 parties, faux pour l\'autre', [true, false], [$badges[1], $badges[2]]);

// --- Droits et validation pour l'enregistrement d'un contrôle (US-97) ------------------
check('US-97 game master : enregistrement refusé', 'AccessDeniedException', outcome(fn () => $rooms->recordControl($camille, 1, [])));
check('US-97 anonyme : enregistrement refusé', 'AccessDeniedException', outcome(fn () => $rooms->recordControl(null, 1, [])));
check('US-97 salle inconnue : introuvable', 'NotFoundException', outcome(fn () => $rooms->recordControl($responsable, 999, [])));
check(
    'US-97 commentaire de 1001 caractères : erreur sur commentaire',
    ['commentaire'],
    errorFields(fn () => $rooms->recordControl($responsable, 1, ['commentaire' => str_repeat('é', 1001)]))
);
check('US-97 aucun contrôle enregistré après les refus', 0, (int) $database->count('controle_salle'));

// --- Enregistrement du contrôle et remise à zéro (US-97) -------------------------------
$rooms->recordControl($responsable, 1, ['commentaire' => '  Porte vérifiée, mécanisme graissé.  ']);

$control = $database->get('controle_salle', ['id_salle', 'id_responsable', 'date_controle', 'commentaire'], ['id_salle' => 1]);
check(
    'US-97 ligne enregistrée dans controle_salle avec responsable, horloge et commentaire',
    [1, $responsable->id, '2026-11-24 12:00:00', 'Porte vérifiée, mécanisme graissé.'],
    [(int) $control['id_salle'], (int) $control['id_responsable'], $control['date_controle'], $control['commentaire']]
);

$bilanAfter = $rooms->bilan($responsable, 1);
check(
    'US-97 après contrôle : compteur à 0, pas de badge, avant_controle = 10',
    [0, false, 10, '2026-11-24 12:00:00'],
    [$bilanAfter['terminees_depuis_controle'], $bilanAfter['controle_a_prevoir'], $bilanAfter['avant_controle'], $bilanAfter['dernier_controle']]
);

$badgesAfter = array_column($dashboard->overview()['salles'], 'controle_a_prevoir', 'id_salle');
check('US-98 tableau de bord après contrôle : badge disparu', [false, false], [$badgesAfter[1], $badgesAfter[2]]);

// --- Reprise du comptage après le contrôle (US-96) -------------------------------------
$clock->advance('+2 hours');
addSession($database, 1, '2026-11-24 12:30:00', '2026-11-24 13:30:00', 'TERMINEE');
addSession($database, 1, '2026-11-24 13:30:00', '2026-11-24 14:30:00', 'ANNULEE');

$bilanNext = $rooms->bilan($responsable, 1);
check(
    'US-96 session terminée après le contrôle : compteur = 1, avant_controle = 9',
    [1, false, 9],
    [$bilanNext['terminees_depuis_controle'], $bilanNext['controle_a_prevoir'], $bilanNext['avant_controle']]
);

// --- Admin avec commentaire vide → NULL (US-97) ----------------------------------------
$rooms->recordControl($admin, 2, ['commentaire' => '   ']);
$control2 = $database->get('controle_salle', ['id_responsable', 'date_controle', 'commentaire'], ['id_salle' => 2]);
check(
    'US-97 admin avec commentaire vide : enregistré avec commentaire NULL',
    [$admin->id, '2026-11-24 14:00:00', null],
    [(int) $control2['id_responsable'], $control2['date_controle'], $control2['commentaire']]
);
check(
    'US-97 salle 2 remise à zéro après contrôle',
    [0, false, 10],
    [$rooms->bilan($admin, 2)['terminees_depuis_controle'], $rooms->bilan($admin, 2)['controle_a_prevoir'], $rooms->bilan($admin, 2)['avant_controle']]
);

finish('E9 (maintenance après dix parties)');
