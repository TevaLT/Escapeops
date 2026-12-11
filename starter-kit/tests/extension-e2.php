<?php

declare(strict_types=1);

/**
 * Extension E2 « Le mécanisme critique est hors service » (US-90 à US-92).
 * Critères : équipement non critique (pas de blocage) · équipement critique (blocage, groupes à recontacter)
 * · résolution (la salle rouvre).
 * Base de test : salle 1 avec l'équipement 1 « Mécanisme de la porte secrète » (critique)
 * et l'équipement 2 « Coffre à code » (non critique) ; salle 2 sans équipement.
 * Lancement : composer test
 */

use App\Domain\SlotAvailability;
use App\Repository\DashboardRepository;
use App\Repository\EquipmentRepository;
use App\Repository\IncidentRepository;
use App\Repository\ReservationRepository;
use App\Repository\RoomRepository;
use App\Repository\SessionRepository;
use App\Service\DashboardService;
use App\Service\IncidentService;
use App\Service\ReservationService;
use App\Service\RoomService;
use App\Support\FixedClock;

require __DIR__ . '/support/bootstrap.php';

['responsable' => $responsable, 'camille' => $camille] = testUsers();
$database = testDatabase();
$clock = new FixedClock(new DateTimeImmutable('2026-11-24 12:00:00'));

$sessionRepository = new SessionRepository($database);
$roomRepository = new RoomRepository($database);
$reservationRepository = new ReservationRepository($database);
$incidentRepository = new IncidentRepository($database);
$equipmentRepository = new EquipmentRepository($database);
$sessionService = sessionService($database, $clock);

$incidents = new IncidentService($incidentRepository, $roomRepository, $equipmentRepository, $sessionRepository, $reservationRepository, $clock);
$reservations = new ReservationService($sessionRepository, $reservationRepository, $clock);
$rooms = new RoomService($roomRepository, $clock);
$dashboard = new DashboardService(new DashboardRepository($database), $incidentRepository, $sessionService, $reservationRepository, $roomRepository, $clock);

$group = static fn (string $name): array => ['nom_groupe' => $name, 'contact' => strtolower($name) . '@example.test', 'nb_joueurs' => '4'];
$incident = static fn (array $overrides): array => $overrides + [
    'salle' => '1', 'equipement' => '', 'session' => '', 'description' => 'Panne signalée par le game master.',
    'gravite' => 'CRITIQUE', 'est_bloquant' => '1',
];
$availability = static fn (int $session): string => $reservations->slot($session)['disponibilite'];
$reservation = static fn (int $id): array => $database->get('reservation', ['statut', 'a_recontacter'], ['id_reservation' => $id]);
$equipmentStatus = static fn (int $id): string => $equipmentRepository->find($id)['statut'];
$roomLine = static function (int $roomId) use ($dashboard): array {
    foreach ($dashboard->overview()['salles'] as $room) {
        if ((int) $room['id_salle'] === $roomId) {
            return $room;
        }
    }
    return [];
};
$confirmedBooking = static function (int $session, string $name) use ($reservations, $group, $database): int {
    $option = $reservations->placeOption($session, $group($name));
    $reservations->confirm($option['jeton']);
    return (int) $database->get('reservation', 'id_reservation', ['jeton' => $option['jeton']]);
};

// Salle 1 : une session confirmée, une libre, une avec une option en cours, une passée confirmée.
$booked = addSession($database, 1, '2026-11-25 18:00:00', '2026-11-25 19:00:00');
$free = addSession($database, 1, '2026-11-25 20:00:00', '2026-11-25 21:00:00');
$pending = addSession($database, 1, '2026-11-26 18:00:00', '2026-11-26 19:00:00');
$past = addSession($database, 1, '2026-11-24 09:00:00', '2026-11-24 10:00:00', 'TERMINEE');
// Salle 2 : une session confirmée, une libre.
$otherBooked = addSession($database, 2, '2026-11-25 18:00:00', '2026-11-25 19:00:00');
$otherFree = addSession($database, 2, '2026-11-25 20:00:00', '2026-11-25 21:00:00');

$bookedId = $confirmedBooking($booked, 'Alpha');
$otherBookedId = $confirmedBooking($otherBooked, 'Gamma');
$pendingOption = $reservations->placeOption($pending, $group('Beta'));
$database->insert('reservation', [
    'id_session' => $past, 'nom_groupe' => 'Passe', 'contact' => 'passe@example.test', 'nb_joueurs' => 3,
    'statut' => 'CONFIRMEE', 'date_creation' => '2026-11-23 10:00:00',
]);
$pastId = (int) $database->id();

check('Départ : salle 1 réservable', SlotAvailability::LIBRE, $availability($free));

// --- Équipement non critique : pas de blocage (US-90) --------------------------------
$minor = $incidents->report($camille, $incident(['equipement' => '2', 'description' => 'Le coffre à code ne s\'ouvre plus.']));
check('Non critique : le créneau libre reste réservable', SlotAvailability::LIBRE, $availability($free));
check('Non critique : aucun groupe à recontacter', 0, (int) $reservation($bookedId)['a_recontacter']);
check('Non critique : l\'équipement est hors service', 'HORS_SERVICE', $equipmentStatus(2));
check('Non critique : salle signalée bloquée au tableau de bord (US-28 inchangé)', 1, (int) $roomLine(1)['est_bloquee']);
check('Non critique : réservations non fermées au tableau de bord', 0, (int) $roomLine(1)['salle_fermee']);
$incidents->resolve($responsable, $minor);
check('Non critique résolu : l\'équipement est de nouveau disponible', 'DISPONIBLE', $equipmentStatus(2));

// Incident critique mais non bloquant, ou bloquant sans équipement : pas de fermeture non plus.
$notBlocking = $incidents->report($camille, $incident(['equipement' => '1', 'est_bloquant' => '']));
$noEquipment = $incidents->report($camille, $incident([]));
check('Équipement critique, incident non bloquant : réservable', SlotAvailability::LIBRE, $availability($free));
check('Incident bloquant sans équipement : réservable', SlotAvailability::LIBRE, $availability($free));
check('Incident non bloquant : l\'équipement reste disponible', 'DISPONIBLE', $equipmentStatus(1));
$incidents->resolve($responsable, $notBlocking);
$incidents->resolve($responsable, $noEquipment);

// --- Équipement critique : la salle est fermée à la réservation (US-90) -------------
$critical = $incidents->report($camille, $incident(['equipement' => '1', 'description' => 'Le mécanisme de la porte secrète est cassé.']));

check('Critique : le créneau libre est fermé', SlotAvailability::SALLE_FERMEE, $availability($free));
check('Critique : le motif explique la panne', true, str_contains($reservations->slot($free)['motif'], 'hors service'));
check('Critique : poser une option est refusé', 'SlotUnavailableException', outcome(fn () => $reservations->placeOption($free, $group('Delta'))));
check('Critique : aucune option enregistrée', 0, $database->count('reservation', ['id_session' => $free]));
check('Critique : confirmer une option déjà posée est refusé', 'ReservationStateException', outcome(fn () => $reservations->confirm($pendingOption['jeton'])));
check('Critique : l\'option refusée reste EN_ATTENTE', 'EN_ATTENTE', $database->get('reservation', 'statut', ['jeton' => $pendingOption['jeton']]));
check('Critique : fiche publique de la salle, tous les créneaux fermés', [SlotAvailability::SALLE_FERMEE],
    array_values(array_unique(array_column($rooms->get(1)['sessions'], 'disponibilite'))));
$apiSlots = array_column($sessionService->publicSlots(1), 'disponibilite', 'id');
check('Critique : API (GET /api/sessions), créneau libre fermé', SlotAvailability::SALLE_FERMEE, $apiSlots[$free]);
check('Critique : une session passée reste FERME', SlotAvailability::FERME, $apiSlots[$past]);
check('Critique : l\'autre salle reste réservable', SlotAvailability::LIBRE, $availability($otherFree));
check('Critique : l\'équipement est hors service', 'HORS_SERVICE', $equipmentStatus(1));

// --- Réservations confirmées « à recontacter », sans être supprimées (US-91) --------
check('US-91 : la réservation confirmée est gardée', ['statut' => 'CONFIRMEE', 'a_recontacter' => 1], array_map(
    static fn ($value) => is_numeric($value) ? (int) $value : $value,
    $reservation($bookedId)
));
check('US-91 : session passée, pas de recontact', 0, (int) $reservation($pastId)['a_recontacter']);
check('US-91 : autre salle, pas de recontact', 0, (int) $reservation($otherBookedId)['a_recontacter']);
check('US-91 : aucune réservation supprimée', 4, $database->count('reservation'));
$overview = $dashboard->overview();
check('US-91 : liste du tableau de bord', ['Alpha'], array_column($overview['a_recontacter'], 'nom_groupe'));
check('US-91 : la liste donne le contact', 'alpha@example.test', $overview['a_recontacter'][0]['contact']);
check('US-91 : compteur de la vue v_dashboard_exploitation', 1, (int) $roomLine(1)['a_recontacter']);
check('US-91 : réservations fermées au tableau de bord', 1, (int) $roomLine(1)['salle_fermee']);
check('US-91 : salle bloquée au tableau de bord', 'BLOQUEE', $roomLine(1)['etat']);

// Second incident critique sur le même équipement : la réservation déjà marquée ne l'est pas deux fois.
$second = $incidents->report($camille, $incident(['equipement' => '1', 'description' => 'Le mécanisme lâche encore.']));
check('Second incident : toujours 1 groupe à recontacter', 1, count($dashboard->overview()['a_recontacter']));

// --- Résolution : la salle rouvre (US-92) -------------------------------------------
$incidents->resolve($responsable, $critical);
check('Un incident critique encore ouvert : salle toujours fermée', SlotAvailability::SALLE_FERMEE, $availability($free));
check('Un incident critique encore ouvert : équipement toujours hors service', 'HORS_SERVICE', $equipmentStatus(1));

$incidents->resolve($responsable, $second);
check('US-92 : résolu, le créneau est de nouveau réservable', SlotAvailability::LIBRE, $availability($free));
check('US-92 : résolu, l\'équipement est disponible', 'DISPONIBLE', $equipmentStatus(1));
check('US-92 : résolu, réservations rouvertes au tableau de bord', 0, (int) $roomLine(1)['salle_fermee']);
check('US-92 : l\'option en cours peut être confirmée', 'OK', outcome(fn () => $reservations->confirm($pendingOption['jeton'])));
check('US-92 : une nouvelle option est acceptée', 'OK', outcome(fn () => $reservations->placeOption($free, $group('Delta'))));
check('US-92 : le groupe reste à recontacter tant que le responsable ne l\'a pas joint', 1, (int) $reservation($bookedId)['a_recontacter']);

// --- « Recontacté » (US-91) ---------------------------------------------------------
check('Recontacté : refusé à un game master', 'AccessDeniedException', outcome(fn () => $incidents->markContacted($camille, $bookedId)));
check('Recontacté : refusé sans connexion', 'AccessDeniedException', outcome(fn () => $incidents->markContacted(null, $bookedId)));
check('Recontacté : accepté pour le responsable', 'OK', outcome(fn () => $incidents->markContacted($responsable, $bookedId)));
check('Recontacté : la liste est vide', [], $dashboard->overview()['a_recontacter']);
check('Recontacté : la réservation reste confirmée', 'CONFIRMEE', $reservation($bookedId)['statut']);
check('Recontacté deux fois : introuvable', 'NotFoundException', outcome(fn () => $incidents->markContacted($responsable, $bookedId)));
check('Recontacté : réservation qui n\'était pas à recontacter', 'NotFoundException', outcome(fn () => $incidents->markContacted($responsable, $otherBookedId)));

finish('E2 (équipement critique hors service)');
