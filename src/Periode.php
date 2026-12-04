<?php

declare(strict_types=1);

namespace Kintai\Bundles\Timeoff;

use DateTimeImmutable;

/** Calculs de jours calendaires sur des périodes `Y-m-d` aux bornes incluses (pas de jours ouvrés ni fériés). */
final class Periode
{
    /** Nombre de jours calendaires, bornes incluses. */
    public static function jours(string $debut, string $fin): int
    {
        return self::date($debut)->diff(self::date($fin))->days + 1;
    }

    /** Jours de la période qui tombent dans l'année donnée. */
    public static function joursDansAnnee(string $debut, string $fin, int $annee): int
    {
        $du = max($debut, sprintf('%04d-01-01', $annee));
        $au = min($fin, sprintf('%04d-12-31', $annee));

        return $au < $du ? 0 : self::jours($du, $au);
    }

    /**
     * Années touchées par la période (une période à cheval sur deux années compte pour les deux).
     *
     * @return list<int>
     */
    public static function annees(string $debut, string $fin): array
    {
        return range((int) substr($debut, 0, 4), (int) substr($fin, 0, 4));
    }

    /** Vrai si la chaîne est une date `Y-m-d` réelle (le 31 février n'existe pas). */
    public static function valide(string $jour): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $jour);

        return $date !== false && $date->format('Y-m-d') === $jour;
    }

    private static function date(string $jour): DateTimeImmutable
    {
        return new DateTimeImmutable($jour);
    }
}
