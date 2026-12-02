<?php

declare(strict_types=1);

namespace Kintai\Bundles\Timeoff;

use Illuminate\Support\Facades\DB;

/** Réglages des congés de l'organisation courante (table du bundle `timeoff_reglages`). */
final class Reglages
{
    /** Quota annuel de jours calendaires, ou null quand l'organisation n'utilise pas de solde. */
    public static function joursParAn(): ?int
    {
        $valeur = DB::table('timeoff_reglages')->where('cle', 'jours_par_an')->value('valeur');

        return $valeur === null || $valeur === '' ? null : (int) $valeur;
    }

    public static function definirJoursParAn(?int $jours): void
    {
        DB::table('timeoff_reglages')->updateOrInsert(['cle' => 'jours_par_an'], ['valeur' => $jours === null ? null : (string) $jours]);
    }
}
