<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/** États de régie calculés sans accès à la base. */
final class ControlRoom
{
    public const EN_COURS = 'EN_COURS';
    public const INTERROMPUE = 'INTERROMPUE';
    public const DEPASSEMENT = 'DEPASSEMENT';
    public const EN_RETARD = 'EN_RETARD';
    public const A_VENIR = 'A_VENIR';
    public const TERMINEE = 'TERMINEE';

    /** @return array{etat: string, minutes: int} */
    public static function state(array $session, DateTimeImmutable $now): array
    {
        $status = (string) $session['statut'];
        $start = new DateTimeImmutable((string) $session['date_debut']);
        $end = new DateTimeImmutable((string) $session['date_fin']);

        if ($status === 'INTERROMPUE') {
            return ['etat' => self::INTERROMPUE, 'minutes' => 0];
        }
        if ($status === 'EN_COURS') {
            if ($now <= $end) {
                return ['etat' => self::EN_COURS, 'minutes' => (int) ceil(($end->getTimestamp() - $now->getTimestamp()) / 60)];
            }

            return ['etat' => self::DEPASSEMENT, 'minutes' => (int) floor(($now->getTimestamp() - $end->getTimestamp()) / 60)];
        }
        if (in_array($status, ['PREVUE', 'PRETE'], true)) {
            if ($now >= $start) {
                return ['etat' => self::EN_RETARD, 'minutes' => (int) floor(($now->getTimestamp() - $start->getTimestamp()) / 60)];
            }

            return ['etat' => self::A_VENIR, 'minutes' => (int) ceil(($start->getTimestamp() - $now->getTimestamp()) / 60)];
        }

        return ['etat' => self::TERMINEE, 'minutes' => 0];
    }

    public static function label(string $etat): string
    {
        return [
            self::EN_COURS => 'En cours',
            self::INTERROMPUE => 'Interrompue',
            self::DEPASSEMENT => 'Dépassement',
            self::EN_RETARD => 'En retard',
            self::A_VENIR => 'À venir',
            self::TERMINEE => 'Terminée',
        ][$etat] ?? $etat;
    }
}
