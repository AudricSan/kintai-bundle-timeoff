<?php

declare(strict_types=1);

namespace Kintai\Bundles\Timeoff\Http;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Kintai\Bundles\Timeoff\Reglages;

/**
 * Réglage du solde annuel de congés de l'organisation. Réservé à `timeoff.configure` (middleware de route) :
 * c'est un réglage de l'organisation, pas d'un magasin, donc la permission est détenue à l'échelle de l'organisation.
 */
final class ReglagesController
{
    public function __construct(private readonly Factory $vues) {}

    public function afficher(Request $request): View
    {
        $this->exigerDroitGlobal($request);

        return $this->vues->first(['timeoff::reglages'], ['jours' => Reglages::joursParAn()]);
    }

    public function enregistrer(Request $request): RedirectResponse
    {
        $this->exigerDroitGlobal($request);

        $donnees = $request->validate(['jours_par_an' => ['nullable', 'integer', 'min:0', 'max:366']]);
        $jours = $donnees['jours_par_an'] ?? null;

        Reglages::definirJoursParAn($jours === null ? null : (int) $jours);

        return redirect()->route('bundle.timeoff.reglages')->with('statut', __('timeoff.settings_saved'));
    }

    /** Un réglage d'organisation exige le droit à l'échelle de l'organisation : un droit limité à un magasin ne suffit pas. */
    private function exigerDroitGlobal(Request $request): void
    {
        abort_unless($request->user() !== null && $request->user()->can('timeoff.configure'), 403);
    }
}
