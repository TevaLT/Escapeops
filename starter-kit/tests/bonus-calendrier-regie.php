<?php

declare(strict_types=1);

use App\Domain\AccessDeniedException;
use App\Domain\ControlRoom;
use App\Domain\WeekCalendar;
use App\Repository\SessionRepository;
use App\Support\FixedClock;

require __DIR__ . '/support/bootstrap.php';

$today = new DateTimeImmutable('2026-11-25 16:42:00');
check('Calendrier : mercredi renvoie le lundi de la même semaine', '2026-11-23 00:00:00', WeekCalendar::mondayOf('2026-11-25', $today)->format('Y-m-d H:i:s'));
check('Calendrier : dimanche renvoie le lundi précédent', '2026-11-23 00:00:00', WeekCalendar::mondayOf('2026-11-29', $today)->format('Y-m-d H:i:s'));
check('Calendrier : date impossible utilise la semaine actuelle', '2026-11-23', WeekCalendar::mondayOf('2026-02-30', $today)->format('Y-m-d'));
check('Calendrier : texte invalide utilise la semaine actuelle', '2026-11-23', WeekCalendar::mondayOf('abc', $today)->format('Y-m-d'));
check('Calendrier : valeur nulle utilise la semaine actuelle', '2026-11-23', WeekCalendar::mondayOf(null, $today)->format('Y-m-d'));
$days = WeekCalendar::days(new DateTimeImmutable('2026-11-23 17:00:00'));
check('Calendrier : sept jours du lundi au dimanche', ['2026-11-23', '2026-11-24', '2026-11-25', '2026-11-26', '2026-11-27', '2026-11-28', '2026-11-29'], array_map(static fn (DateTimeImmutable $day): string => $day->format('Y-m-d'), $days));

['admin' => $admin, 'responsable' => $responsable, 'camille' => $camille] = testUsers();
$database = testDatabase();
$clock = new FixedClock($today);
$service = sessionService($database, $clock);
check('Calendrier : game master refusé', 'AccessDeniedException', outcome(fn () => $service->week($camille, '2026-11-25')));
check('Calendrier : utilisateur anonyme refusé', 'AccessDeniedException', outcome(fn () => $service->week(null, '2026-11-25')));
$mondaySession = addSession($database, 1, '2026-11-23 09:00:00', '2026-11-23 10:00:00', 'PREVUE', 3);
$wednesdaySession = addSession($database, 1, '2026-11-25 11:00:00', '2026-11-25 12:00:00', 'PRETE', 4);
$cancelledSession = addSession($database, 1, '2026-11-29 15:00:00', '2026-11-29 16:00:00', 'ANNULEE');
addSession($database, 1, '2026-11-30 09:00:00', '2026-11-30 10:00:00');
$week = $service->week($responsable, '2026-11-25');
check('Calendrier : début et navigation hebdomadaire', ['2026-11-23', '2026-11-16', '2026-11-30', '2026-11-25'], [$week['lundi'], $week['precedente'], $week['suivante'], $week['aujourdhui']]);
check('Calendrier : sessions rangées dans leurs jours et annulation incluse', [[$mondaySession], [$wednesdaySession], [$cancelledSession]], [
    array_column($week['jours'][0]['sessions'], 'id_session'),
    array_column($week['jours'][2]['sessions'], 'id_session'),
    array_column($week['jours'][6]['sessions'], 'id_session'),
]);
check('Calendrier : lundi suivant exclu', [$mondaySession, $wednesdaySession, $cancelledSession], array_merge(...array_map(static fn (array $day): array => array_column($day['sessions'], 'id_session'), $week['jours'])));
check('Calendrier : sept colonnes journalières renvoyées', 7, count($week['jours']));
$database->update('session', ['statut' => 'TERMINEE'], ['id_session' => $wednesdaySession]);

$now = new DateTimeImmutable('2026-11-25 12:00:00');
$state = static fn (string $status, string $start, string $end, ?DateTimeImmutable $at = null): array => ControlRoom::state([
    'statut' => $status, 'date_debut' => $start, 'date_fin' => $end,
], $at ?? $now);
check('Régie : session en cours', ['etat' => ControlRoom::EN_COURS, 'minutes' => 30], $state('EN_COURS', '2026-11-25 11:00:00', '2026-11-25 12:30:00'));
check('Régie : interruption', ['etat' => ControlRoom::INTERROMPUE, 'minutes' => 0], $state('INTERROMPUE', '2026-11-25 11:00:00', '2026-11-25 12:30:00'));
check('Régie : dépassement arrondi à la minute inférieure', ['etat' => ControlRoom::DEPASSEMENT, 'minutes' => 2], $state('EN_COURS', '2026-11-25 11:00:00', '2026-11-25 11:57:30'));
check('Régie : retard arrondi à la minute inférieure', ['etat' => ControlRoom::EN_RETARD, 'minutes' => 5], $state('PREVUE', '2026-11-25 11:54:30', '2026-11-25 12:30:00'));
check('Régie : attente arrondie à la minute supérieure', ['etat' => ControlRoom::A_VENIR, 'minutes' => 41], $state('PRETE', '2026-11-25 12:40:01', '2026-11-25 13:30:00'));
check('Régie : états terminée et annulée', [['etat' => ControlRoom::TERMINEE, 'minutes' => 0], ['etat' => ControlRoom::TERMINEE, 'minutes' => 0]], [
    $state('TERMINEE', '2026-11-25 11:00:00', '2026-11-25 12:00:00'),
    $state('ANNULEE', '2026-11-25 11:00:00', '2026-11-25 12:00:00'),
]);
check('Régie : exactement au début est en retard de zéro minute', ['etat' => ControlRoom::EN_RETARD, 'minutes' => 0], $state('PREVUE', '2026-11-25 12:00:00', '2026-11-25 13:00:00'));
check('Régie : une seconde avant donne une minute à venir', ['etat' => ControlRoom::A_VENIR, 'minutes' => 1], $state('PREVUE', '2026-11-25 12:00:01', '2026-11-25 13:00:00', new DateTimeImmutable('2026-11-25 12:00:00')));
check('Régie : exactement à la fin reste en cours avec zéro minute', ['etat' => ControlRoom::EN_COURS, 'minutes' => 0], $state('EN_COURS', '2026-11-25 11:00:00', '2026-11-25 12:00:00'));

check('Régie : anonyme refusé', 'AccessDeniedException', outcome(fn () => $service->controlRoom(null)));
$inProgressLate = addSession($database, 1, '2026-11-25 09:00:00', '2026-11-25 10:00:00', 'EN_COURS', 3);
$inProgressEarly = addSession($database, 1, '2026-11-25 12:30:00', '2026-11-25 13:30:00', 'PREVUE', 3);
addSession($database, 1, '2026-11-24 12:00:00', '2026-11-24 13:00:00', 'EN_COURS', 3);
addSession($database, 1, '2026-11-26 12:00:00', '2026-11-26 13:00:00', 'PREVUE', 3);
addSession($database, 1, '2026-11-25 14:00:00', '2026-11-25 15:00:00', 'TERMINEE', 3);
addSession($database, 1, '2026-11-25 14:30:00', '2026-11-25 15:30:00', 'ANNULEE', 3);
$control = $service->controlRoom($camille);
check('Régie : heure de référence', '2026-11-25 16:42:00', $control['maintenant']);
check('Régie : chaque salle est présente et une salle vide reste vide', [1, 2], array_column($control['salles'], 'id_salle'));
check('Régie : salle sans session du jour conservée vide', [], $control['salles'][1]['sessions']);
check('Régie : sessions actives du jour triées et sessions terminées, annulées, hier et demain exclues', [$inProgressLate, $inProgressEarly], array_column($control['salles'][0]['sessions'], 'id_session'));
check('Régie : game master accepté', 'OK', outcome(fn () => $service->controlRoom($camille)));

finish('des bonus calendrier et régie');
