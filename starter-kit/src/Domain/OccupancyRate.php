<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * B4 — Calcul du taux d'occupation des salles sur une période donnée.
 */
final class OccupancyRate
{
    public const PERIODS = [7, 30, 90];
    public const DEFAULT_DAYS = 30;

    /**
     * Renvoie le nombre de jours demandé s'il fait partie des périodes autorisées, sinon 30.
     */
    public static function days(mixed $input): int
    {
        if (is_int($input) || (is_string($input) && preg_match('/^[0-9]{1,9}$/', $input) === 1)) {
            $days = (int) $input;
            if (in_array($days, self::PERIODS, true)) {
                return $days;
            }
        }

        return self::DEFAULT_DAYS;
    }

    /**
     * Pourcentage arrondi à l'entier le plus proche, ou null si aucune session n'est proposée.
     */
    public static function percent(int $booked, int $offered): ?int
    {
        if ($offered <= 0) {
            return null;
        }

        return (int) round(100 * $booked / $offered);
    }
}
