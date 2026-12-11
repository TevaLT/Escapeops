<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/**
 * Décide si un créneau (session) est réservable par le public.
 *
 * Invariants du socle : pas de session passée, annulée ou déjà confirmée.
 * E1 : une option EN_ATTENTE encore valide bloque le créneau, une option expirée ne bloque
 * plus rien (recalculé à chaque requête, voir ReservationOption).
 * E2 (US-90) : une salle dont un équipement critique est hors service (incident ouvert et bloquant)
 * n'accepte plus de nouvelle réservation ; elle rouvre dès que l'incident est résolu (US-92).
 */
final class SlotAvailability
{
    public const LIBRE = 'LIBRE';
    public const EN_OPTION = 'EN_OPTION';
    public const COMPLET = 'COMPLET';
    public const FERME = 'FERME';
    public const SALLE_FERMEE = 'SALLE_FERMEE';

    private const STATUTS_RESERVABLES = ['PREVUE', 'PRETE'];

    /**
     * @param array{date_debut: string, statut: string, nb_confirmees: int|string|null, option_expire_le: ?string, salle_fermee?: int|string|null} $session
     */
    public static function of(array $session, DateTimeImmutable $now): string
    {
        $debut = new DateTimeImmutable($session['date_debut']);

        if ($debut <= $now || !in_array($session['statut'], self::STATUTS_RESERVABLES, true)) {
            return self::FERME;
        }

        // E2 : testé avant COMPLET et EN_OPTION, car c'est la raison pour laquelle personne ne peut réserver.
        if ((int) ($session['salle_fermee'] ?? 0) === 1) {
            return self::SALLE_FERMEE;
        }

        if ((int) ($session['nb_confirmees'] ?? 0) > 0) {
            return self::COMPLET;
        }

        // E1 (US-31, US-32) : l'option la plus tardive encore active bloque ; expirée, elle ne compte plus.
        if (ReservationOption::isActive($session['option_expire_le'] ?? null, $now)) {
            return self::EN_OPTION;
        }

        return self::LIBRE;
    }
}
