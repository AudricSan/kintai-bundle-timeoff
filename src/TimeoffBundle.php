<?php

declare(strict_types=1);

namespace Kintai\Bundles\Timeoff;

use Kintai\Contract\Bundle;
use Kintai\Contract\Navigation;

/**
 * Bundle officiel « congés » : un type de demande (période, motif, solde annuel facultatif) et un fournisseur
 * d'absences. Il ne dépend que du contrat du noyau (`Kintai\Contract`) : le cycle de vie des demandes (statuts,
 * approbateurs, historique, notifications, écrans) est celui du moteur de demandes du noyau.
 */
final class TimeoffBundle extends Bundle
{
    public function routes(): string
    {
        return 'routes.php';
    }

    public function vues(): string
    {
        return 'resources/views';
    }

    public function langues(): string
    {
        return 'lang';
    }

    public function migrations(): string
    {
        return 'database/migrations';
    }

    /**
     * `request` : déposer une demande ; `approve` : traiter celles de son périmètre ; `configure` : régler le solde.
     *
     * @return array<string, list<string>>
     */
    public function permissions(): array
    {
        return ['timeoff' => ['request', 'approve', 'configure']];
    }

    /** @return list<Navigation> */
    public function navigation(): array
    {
        return [new Navigation('timeoff.settings_nav', 'reglages', 'timeoff.configure', 80)];
    }

    public function typesDeDemande(): array
    {
        return [new TypeConges];
    }

    public function fournisseursAbsences(): array
    {
        return [new FournisseurConges];
    }
}
