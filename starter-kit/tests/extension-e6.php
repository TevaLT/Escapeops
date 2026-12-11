<?php

declare(strict_types=1);

/**
 * Extension E6 « Partie interrompue » (US-93 à US-95).
 * Critères : seuls les incidents critiques interrompent une session en cours ;
 * historique des états ; reprise et annulation réservées au responsable ou à l'admin.
 * Lancement : php tests/extension-e6.php
 */

use App\Domain\AccessDeniedException;
use App\Domain\SessionStatus;
use App\Domain\ValidationException;
use App\Repository\ReservationRepository;
use App\Repository\SessionRepository;
use App\Service\IncidentService;
use App\Service\ReservationService;
use App\Support\FixedClock;

require __DIR__ . '/support/bootstrap.php';

['admin' => $admin, 'responsable' => $responsable, 'camille' => $camille] = testUsers();
$database = testDatabase();
$clock = new FixedClock(new DateTimeImmutable('2026-11-24 12:00:00'));
$sessions = new SessionRepository($database);
$reservationsRepository = new ReservationRepository($database);
$sessionService = sessionService($database, $clock);
$incidents = new IncidentService(
    new App\Repository\IncidentRepository($database),
    new App\Repository\RoomRepository($database),
    new App\Repository\EquipmentRepository($database),
    $sessions,
    $reservationsRepository,
    $clock
);
$reservations = new ReservationService($sessions, $reservationsRepository, $clock);
$status = static fn (int $id): string => (string) $database->get('session', 'statut', ['id_session' => $id]);
$report = static fn (array $overrides = []): int => $incidents->report($camille, $overrides + [
    'salle' => '1', 'equipement' => '', 'session' => '', 'description' => 'Incident de test E6.',
    'gravite' => 'CRITIQUE', 'est_bloquant' => '',
]);
$assertDeniedMessage = static function (callable $action): string {
    try {
        $action();
    } catch (AccessDeniedException $exception) {
        return $exception->getMessage();
    } catch (Throwable $exception) {
        return get_class($exception);
    }

    return 'OK';
};
$deniedMessage = 'Seul un responsable ou un administrateur peut reprendre ou annuler une partie interrompue.';

$minorSession = addSession($database, 1, '2026-11-24 12:10:00', '2026-11-24 13:10:00', 'EN_COURS', 3);
$roomSession = addSession($database, 1, '2026-11-24 13:30:00', '2026-11-24 14:30:00', 'EN_COURS', 3);
$otherRoomSession = addSession($database, 2, '2026-11-24 12:10:00', '2026-11-24 13:10:00', 'EN_COURS', 4);
$plannedSession = addSession($database, 1, '2026-11-24 15:00:00', '2026-11-24 16:00:00', 'PREVUE', 3);

$report(['gravite' => 'MINEURE', 'est_bloquant' => '1']);
check('Incident mineur : la session en cours reste active', 'EN_COURS', $status($minorSession));

$report(['equipement' => '1']);
check('Incident critique : session active de la salle interrompue', 'INTERROMPUE', $status($minorSession));
check('Incident critique : les autres sessions actives de la salle interrompues', 'INTERROMPUE', $status($roomSession));
check('Incident critique : session active d’une autre salle inchangée', 'EN_COURS', $status($otherRoomSession));
check('Incident critique : session prévue de la même salle inchangée', 'PREVUE', $status($plannedSession));
$history = $sessions->history($minorSession);
check('L’historique enregistre EN_COURS vers INTERROMPUE', ['EN_COURS', 'INTERROMPUE'], [
    $history[0]['ancien_statut'], $history[0]['nouveau_statut'],
]);

check('Game master affecté refusé pour reprendre avec le message E6', $deniedMessage,
    $assertDeniedMessage(fn () => $sessionService->changeStatus($camille, $minorSession, 'EN_COURS')));
check('Game master affecté refusé pour annuler avec le message E6', $deniedMessage,
    $assertDeniedMessage(fn () => $sessionService->changeStatus($camille, $minorSession, 'ANNULEE')));
check('Anonyme refusé pour agir sur une session interrompue', 'AccessDeniedException',
    outcome(fn () => $sessionService->changeStatus(null, $minorSession, 'EN_COURS')));
check('Responsable ne peut pas déclarer directement une interruption', ['statut'],
    errorFields(fn () => $sessionService->changeStatus($responsable, $otherRoomSession, 'INTERROMPUE')));
check('Message de validation du statut INTERROMPUE', 'Une partie n\'est interrompue que par la déclaration d\'un incident critique.',
    errorMessage(fn () => $sessionService->changeStatus($responsable, $otherRoomSession, 'INTERROMPUE'), 'statut'));

check('Game master affecté : aucun bouton sur une session interrompue', [],
    $sessionService->allowedTransitions($camille, ['statut' => 'INTERROMPUE', 'id_game_master' => 3]));
check('Responsable : reprise ou annulation proposée sur une session interrompue', ['EN_COURS', 'ANNULEE'],
    $sessionService->allowedTransitions($responsable, ['statut' => 'INTERROMPUE', 'id_game_master' => 3]));
check('Game master affecté : seule la fin est proposée sur une session active', ['TERMINEE'],
    $sessionService->allowedTransitions($camille, ['statut' => 'EN_COURS', 'id_game_master' => 3]));

$sessionService->changeStatus($responsable, $minorSession, 'EN_COURS');
check('Responsable reprend : session de nouveau active', 'EN_COURS', $status($minorSession));
$history = $sessions->history($minorSession);
check('L’historique enregistre INTERROMPUE vers EN_COURS', ['INTERROMPUE', 'EN_COURS'], [
    $history[1]['ancien_statut'], $history[1]['nouveau_statut'],
]);
check('Après reprise, le game master affecté peut terminer', ['TERMINEE'],
    $sessionService->allowedTransitions($camille, ['statut' => 'EN_COURS', 'id_game_master' => 3]));

$cancelledSession = addSession($database, 1, '2026-11-24 17:00:00', '2026-11-24 18:00:00', 'EN_COURS', 3);
$database->insert('reservation', [
    'id_session' => $cancelledSession, 'nom_groupe' => 'Les Explorateurs', 'contact' => 'groupe@example.test',
    'nb_joueurs' => 4, 'statut' => 'CONFIRMEE',
]);
$report(['est_bloquant' => '', 'equipement' => '']);
check('Incident critique non bloquant sans équipement : session interrompue', 'INTERROMPUE', $status($cancelledSession));
$sessionService->changeStatus($responsable, $cancelledSession, 'ANNULEE');
check('Responsable annule une partie interrompue', 'ANNULEE', $status($cancelledSession));
check('Annulation : réservation confirmée conservée et à recontacter', ['CONFIRMEE', 1], [
    $database->get('reservation', 'statut', ['id_session' => $cancelledSession]),
    (int) $database->get('reservation', 'a_recontacter', ['id_session' => $cancelledSession]),
]);
check('Admin peut également agir sur une session interrompue', ['EN_COURS', 'ANNULEE'],
    $sessionService->allowedTransitions($admin, ['statut' => 'INTERROMPUE', 'id_game_master' => 3]));

check('Libellé d’action de reprise', 'Reprendre la partie', SessionStatus::actionLabel(SessionStatus::EN_COURS, SessionStatus::INTERROMPUE));
check('Libellé d’action de démarrage inchangé', 'Démarrer la partie', SessionStatus::actionLabel(SessionStatus::EN_COURS));

finish('E6 (partie interrompue)');
