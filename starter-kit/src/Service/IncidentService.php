<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Authorization;
use App\Domain\CurrentUser;
use App\Domain\Field;
use App\Domain\NotFoundException;
use App\Domain\ValidationException;
use App\Repository\EquipmentRepository;
use App\Repository\IncidentRepository;
use App\Repository\ReservationRepository;
use App\Repository\RoomRepository;
use App\Repository\SessionRepository;
use App\Support\Clock;

/**
 * Incidents (US-26) : tout le personnel déclare, le responsable ou l'admin résout.
 *
 * E2 « Le mécanisme critique est hors service » (US-90 à US-92) :
 *  - un incident bloquant sur un équipement le passe HORS_SERVICE ;
 *  - si l'équipement est critique, la salle n'accepte plus de réservation (calculé : SlotAvailability)
 *    et les réservations confirmées à venir de la salle passent « à recontacter », sans être supprimées ;
 *  - résoudre l'incident rend l'équipement DISPONIBLE (s'il n'a plus d'incident bloquant ouvert)
 *    et la salle rouvre d'elle-même. Les groupes restent à recontacter jusqu'à ce que le responsable
 *    les ait joints : il a pu leur annoncer l'annulation entre-temps.
 */
final class IncidentService
{
    public const GRAVITIES = ['MINEURE', 'CRITIQUE'];
    public const MAX_DESCRIPTION = 2000;

    public function __construct(
        private IncidentRepository $incidents,
        private RoomRepository $rooms,
        private EquipmentRepository $equipment,
        private SessionRepository $sessions,
        private ReservationRepository $reservations,
        private Clock $clock
    ) {
    }

    public function list(?string $status = null): array
    {
        return $this->incidents->list($status);
    }

    public function open(): array
    {
        return $this->incidents->list('OUVERT');
    }

    /** Salles et équipements de chaque salle, pour le formulaire. */
    public function formOptions(): array
    {
        $rooms = [];
        foreach ($this->rooms->all() as $room) {
            $rooms[] = $room + ['equipements' => $this->equipment->forRoom((int) $room['id_salle'])];
        }

        return $rooms;
    }

    /**
     * @param array<string, mixed> $input salle, equipement, session, description, gravite, est_bloquant
     * @throws \App\Domain\AccessDeniedException|ValidationException
     */
    public function report(?CurrentUser $user, array $input): int
    {
        Authorization::denyUnlessStaff($user);

        $errors = [];

        $roomId = Field::positiveInt($input['salle'] ?? null);
        $room = $roomId === null ? null : $this->rooms->find($roomId);
        if ($room === null) {
            $errors['salle'] = 'Choisissez la salle concernée.';
        }

        // Équipement facultatif, mais s'il est indiqué il doit être installé dans cette salle.
        $equipmentId = null;
        if (Field::text($input['equipement'] ?? null) !== '') {
            $equipmentId = Field::positiveInt($input['equipement']);
            if ($equipmentId === null || $room === null || !$this->equipment->isAssigned($roomId, $equipmentId)) {
                $errors['equipement'] = 'Cet équipement n\'est pas installé dans la salle choisie.';
            }
        }

        // Session facultative, mais elle doit avoir lieu dans cette salle.
        $sessionId = null;
        if (Field::text($input['session'] ?? null) !== '') {
            $sessionId = Field::positiveInt($input['session']);
            $session = $sessionId === null ? null : $this->sessions->find($sessionId);
            if ($session === null || $room === null || (int) $session['id_salle'] !== $roomId) {
                $errors['session'] = 'Cette session n\'a pas lieu dans la salle choisie.';
            }
        }

        $description = Field::text($input['description'] ?? null);
        if ($description === '' || mb_strlen($description) > self::MAX_DESCRIPTION) {
            $errors['description'] = 'Décrivez le problème (' . self::MAX_DESCRIPTION . ' caractères au plus).';
        }

        $gravity = $input['gravite'] ?? null;
        if (!in_array($gravity, self::GRAVITIES, true)) {
            $errors['gravite'] = 'Choisissez une gravité : mineure ou critique.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $blocking = Field::checked($input['est_bloquant'] ?? null);
        $now = $this->clock->now();

        // L'incident et ses effets E2 sont enregistrés ensemble, ou pas du tout.
        return $this->reservations->transaction(function () use ($roomId, $equipmentId, $sessionId, $user, $description, $gravity, $blocking, $now): int {
            $id = $this->incidents->insert([
                'id_salle' => $roomId,
                'id_equipement' => $equipmentId,
                'id_session' => $sessionId,
                'id_declarant' => $user->id,   // le déclarant vient de la session, jamais du formulaire
                'description' => $description,
                'gravite' => $gravity,
                'est_bloquant' => $blocking,
                'statut' => 'OUVERT',
                'date_declaration' => $now->format('Y-m-d H:i:s'),
            ]);

            if ($gravity === 'CRITIQUE') {
                // E6 (US-93) : la partie en cours dans la salle s'arrête ; le trigger US-60 trace le changement.
                foreach ($this->sessions->inProgressForRoom($roomId) as $runningId) {
                    $this->sessions->updateStatus($runningId, 'INTERROMPUE');
                }
            }

            if ($blocking && $equipmentId !== null) {
                $this->equipment->setStatus($equipmentId, 'HORS_SERVICE');
                // US-91 : seulement pour un équipement critique (US-90 : non critique, pas de blocage).
                if ((int) ($this->equipment->find($equipmentId)['est_critique'] ?? 0) === 1) {
                    $this->reservations->flagUpcomingConfirmedInRoom($roomId, $now);
                }
            }

            return $id;
        });
    }

    /** @throws \App\Domain\AccessDeniedException|NotFoundException|ValidationException */
    public function resolve(?CurrentUser $user, int $id): void
    {
        Authorization::denyUnlessCanManagePlanning($user);

        $incident = $this->incidents->find($id);
        if ($incident === null) {
            throw new NotFoundException('Incident introuvable.');
        }
        if ($incident['statut'] !== 'OUVERT') {
            throw new ValidationException(['statut' => 'Cet incident est déjà résolu.']);
        }

        $this->reservations->transaction(function () use ($id, $incident): void {
            $this->incidents->resolve($id, $this->clock->now());

            // US-92 : l'équipement repart s'il n'a plus aucun incident bloquant ouvert ; la salle,
            // dont la fermeture est calculée à partir des incidents ouverts, rouvre d'elle-même.
            $equipmentId = $incident['id_equipement'] !== null ? (int) $incident['id_equipement'] : null;
            if ($equipmentId !== null && !$this->incidents->equipmentStillDown($equipmentId)) {
                $this->equipment->setStatus($equipmentId, 'DISPONIBLE');
            }
        });
    }

    /**
     * US-91 : le responsable a joint le groupe d'une réservation « à recontacter ».
     *
     * @throws \App\Domain\AccessDeniedException|NotFoundException
     */
    public function markContacted(?CurrentUser $user, int $reservationId): void
    {
        Authorization::denyUnlessCanManagePlanning($user);

        if (!$this->reservations->markContacted($reservationId)) {
            throw new NotFoundException('Aucune réservation à recontacter avec ce numéro.');
        }
    }
}
