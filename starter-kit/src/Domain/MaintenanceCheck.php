<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * E9 — « Maintenance après dix parties » (US-96 à US-98).
 *
 * Après 10 sessions terminées depuis le dernier contrôle d'une salle, un contrôle
 * est à prévoir (badge CONTROLE_A_PREVOIR). Les sessions annulées ou interrompues
 * ne comptent pas.
 */
final class MaintenanceCheck
{
    public const THRESHOLD = 10;
    public const BADGE = 'CONTROLE_A_PREVOIR';

    public static function isDue(int $finishedSinceControl): bool
    {
        return $finishedSinceControl >= self::THRESHOLD;
    }

    public static function remaining(int $finishedSinceControl): int
    {
        return max(0, self::THRESHOLD - $finishedSinceControl);
    }
}
