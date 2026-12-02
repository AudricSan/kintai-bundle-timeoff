<?php

declare(strict_types=1);

namespace Kintai\Bundles\Timeoff;

use Illuminate\Support\Facades\DB;
use Kintai\Contract\Absences\Absence;
use Kintai\Contract\Absences\FournisseurAbsences;
use Kintai\Contract\Demandes\Statut;

/** Les congés approuvés sont des absences bloquantes : le noyau refuse d'y planifier un shift. */
final class FournisseurConges implements FournisseurAbsences
{
    public function absences(array $utilisateurs, string $du, string $au): array
    {
        $lignes = DB::table('timeoff_demandes')
            ->where('statut', Statut::Approuvee->value)
            ->whereIn('user_id', $utilisateurs)
            ->where('debut', '<=', $au)
            ->where('fin', '>=', $du)
            ->orderBy('debut')
            ->get(['user_id', 'debut', 'fin']);

        $absences = [];

        foreach ($lignes as $ligne) {
            $absences[] = new Absence((int) $ligne->user_id, (string) $ligne->debut, (string) $ligne->fin, __('timeoff.absence'), true);
        }

        return $absences;
    }
}
