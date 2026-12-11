<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\MaintenanceCheck;
use App\Repository\DashboardRepository;
use App\Repository\IncidentRepository;
use App\Repository\ReservationRepository;
use App\Repository\RoomRepository;
use App\Support\Clock;

/**
 * Tableau de bord du responsable (US-28) : prochaines sessions, incidents ouverts, disponibilité des salles.
 */
final class DashboardService
{
    public const BLOQUEE = 'BLOQUEE';
    public const EN_PARTIE = 'EN_PARTIE';
    public const DISPONIBLE = 'DISPONIBLE';

    public function __construct(
        private DashboardRepository $dashboard,
        private IncidentRepository $incidents,
        private SessionService $sessions,
        private ReservationRepository $reservations,
        private RoomRepository $rooms,
        private Clock $clock
    ) {
    }

    public function overview(): array
    {
        $rooms = [];
        foreach ($this->dashboard->roomStatus($this->clock->now()) as $room) {
            $bilan = $this->rooms->bilan((int) $room['id_salle']);
            $rooms[] = $room + [
                'etat' => self::roomState($room),
                'controle_a_prevoir' => MaintenanceCheck::isDue($bilan['terminees_depuis_controle']),
            ];
        }

        return [
            'prochaines' => $this->sessions->upcoming(8),
            'incidents' => $this->incidents->list('OUVERT'),
            'salles' => $rooms,
            // US-91 : groupes à prévenir (équipement critique hors service, ou session annulée).
            'a_recontacter' => $this->reservations->toRecontact(),
        ];
    }

    /**
     * Un incident bloquant ouvert rend la salle indisponible (est_bloquee, calculé par la vue
     * v_dashboard_exploitation) ; sinon une partie en cours l'occupe.
     */
    public static function roomState(array $room): string
    {
        if ((int) $room['est_bloquee'] === 1) {
            return self::BLOQUEE;
        }

        return (int) $room['parties_en_cours'] > 0 ? self::EN_PARTIE : self::DISPONIBLE;
    }
}
