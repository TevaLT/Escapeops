<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/** Calculs purs pour la navigation hebdomadaire du planning. */
final class WeekCalendar
{
    public static function mondayOf(mixed $input, DateTimeImmutable $today): DateTimeImmutable
    {
        $date = null;
        if (is_string($input)) {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $input);
            $errors = DateTimeImmutable::getLastErrors();
            if ($parsed !== false
                && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
                && $parsed->format('Y-m-d') === $input) {
                $date = $parsed;
            }
        }

        $date ??= $today;
        return $date->modify('monday this week')->setTime(0, 0);
    }

    /** @return list<DateTimeImmutable> */
    public static function days(DateTimeImmutable $monday): array
    {
        $first = $monday->setTime(0, 0);
        $days = [];
        for ($offset = 0; $offset < 7; $offset++) {
            $days[] = $first->modify('+' . $offset . ' days');
        }

        return $days;
    }
}
