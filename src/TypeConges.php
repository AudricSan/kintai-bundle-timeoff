<?php

declare(strict_types=1);

namespace Kintai\Bundles\Timeoff;

use Illuminate\Support\Facades\DB;
use Kintai\Contract\Demandes\Champ;
use Kintai\Contract\Demandes\DemandeVue;
use Kintai\Contract\Demandes\DonneesInvalides;
use Kintai\Contract\Demandes\Statut;
use Kintai\Contract\Demandes\TypeDeDemande;

/**
 * Demande de congé : une période (début et fin incluses) et un motif facultatif. Le bundle tient sa propre table
 * (`timeoff_demandes`) à jour à chaque changement de statut : elle sert aux contrôles de chevauchement et de solde,
 * et le fournisseur d'absences n'y lit que les demandes approuvées.
 */
final class TypeConges implements TypeDeDemande
{
    /** Au-delà, la saisie est une erreur (année entière + marge). */
    private const DUREE_MAX_JOURS = 366;

    public function cle(): string
    {
        return 'conges';
    }

    public function libelle(): string
    {
        return 'timeoff.type';
    }

    public function permissionDemander(): string
    {
        return 'timeoff.request';
    }

    public function permissionApprouver(): string
    {
        return 'timeoff.approve';
    }

    public function champs(): array
    {
        return [
            new Champ('debut', Champ::DATE, 'timeoff.field_start', true),
            new Champ('fin', Champ::DATE, 'timeoff.field_end', true),
            new Champ('motif', Champ::TEXTE_LONG, 'timeoff.field_reason', false, 500),
        ];
    }

    public function valider(array $donnees, int $demandeurId, int $storeId, ?int $demandeId): array
    {
        $debut = (string) ($donnees['debut'] ?? '');
        $fin = (string) ($donnees['fin'] ?? '');

        if (! Periode::valide($debut)) {
            throw new DonneesInvalides(['debut' => __('timeoff.error_date')]);
        }

        if (! Periode::valide($fin)) {
            throw new DonneesInvalides(['fin' => __('timeoff.error_date')]);
        }

        if ($fin < $debut) {
            throw new DonneesInvalides(['fin' => __('timeoff.error_end_before_start')]);
        }

        $jours = Periode::jours($debut, $fin);

        if ($jours > self::DUREE_MAX_JOURS) {
            throw new DonneesInvalides(['fin' => __('timeoff.error_too_long', ['max' => self::DUREE_MAX_JOURS])]);
        }

        // Les demandes en attente et approuvées de cet employé (hors celle-ci) comptent ; brouillons, refusées et annulées non.
        $autres = DB::table('timeoff_demandes')
            ->where('user_id', $demandeurId)
            ->whereIn('statut', [Statut::EnAttente->value, Statut::Approuvee->value])
            ->when($demandeId !== null, fn ($q) => $q->where('demande_id', '!=', $demandeId))
            ->get(['debut', 'fin']);

        foreach ($autres as $autre) {
            if ($autre->debut <= $fin && $autre->fin >= $debut) {
                throw new DonneesInvalides(['debut' => __('timeoff.error_overlap', ['debut' => $autre->debut, 'fin' => $autre->fin])]);
            }
        }

        $quota = Reglages::joursParAn();

        if ($quota !== null) {
            foreach (Periode::annees($debut, $fin) as $annee) {
                $pris = 0;

                foreach ($autres as $autre) {
                    $pris += Periode::joursDansAnnee($autre->debut, $autre->fin, $annee);
                }

                $demandes = Periode::joursDansAnnee($debut, $fin, $annee);

                if ($pris + $demandes > $quota) {
                    throw new DonneesInvalides(['fin' => __('timeoff.error_balance', ['annee' => $annee, 'reste' => max(0, $quota - $pris), 'jours' => $demandes])]);
                }
            }
        }

        return [
            'debut' => $debut,
            'fin' => $fin,
            'jours' => $jours,
            'motif' => trim((string) ($donnees['motif'] ?? '')),
        ];
    }

    public function resume(DemandeVue $demande): string
    {
        $jours = Periode::jours((string) $demande->donnees['debut'], (string) $demande->donnees['fin']);

        return __('timeoff.summary', [
            'debut' => (string) $demande->donnees['debut'],
            'fin' => (string) $demande->donnees['fin'],
            'jours' => trans_choice('timeoff.days', $jours, ['count' => $jours]),
        ]);
    }

    public function apresChangement(DemandeVue $demande, ?Statut $ancien): void
    {
        DB::table('timeoff_demandes')->updateOrInsert(
            ['demande_id' => $demande->id],
            [
                'user_id' => $demande->demandeurId,
                'debut' => (string) $demande->donnees['debut'],
                'fin' => (string) $demande->donnees['fin'],
                'statut' => $demande->statut->value,
            ],
        );
    }
}
