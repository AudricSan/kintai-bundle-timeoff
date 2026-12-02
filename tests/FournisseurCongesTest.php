<?php

declare(strict_types=1);

namespace Kintai\Bundles\Timeoff\Tests;

use Illuminate\Support\Facades\DB;
use Kintai\Bundles\Timeoff\FournisseurConges;

final class FournisseurCongesTest extends TestCase
{
    private function ligne(int $demande, int $employe, string $statut, string $debut, string $fin): void
    {
        DB::table('timeoff_demandes')->insert(['demande_id' => $demande, 'user_id' => $employe, 'statut' => $statut, 'debut' => $debut, 'fin' => $fin]);
    }

    public function test_seuls_les_conges_approuves_sont_des_absences_bloquantes(): void
    {
        $this->ligne(1, 7, 'approuvee', '2027-03-30', '2027-03-31');
        $this->ligne(2, 7, 'en_attente', '2027-04-02', '2027-04-03');
        $this->ligne(3, 7, 'refusee', '2027-04-05', '2027-04-06');
        $this->ligne(4, 7, 'annulee', '2027-04-07', '2027-04-08');
        $this->ligne(5, 7, 'brouillon', '2027-04-09', '2027-04-10');

        $absences = (new FournisseurConges)->absences([7], '2027-03-01', '2027-04-30');

        $this->assertCount(1, $absences);
        $this->assertSame(7, $absences[0]->utilisateurId);
        $this->assertSame(['2027-03-30', '2027-03-31', 'Congé', true], [$absences[0]->debut, $absences[0]->fin, $absences[0]->libelle, $absences[0]->bloquante]);
    }

    public function test_filtre_par_employe_et_par_fenetre(): void
    {
        $this->ligne(1, 7, 'approuvee', '2027-03-30', '2027-03-31');
        $this->ligne(2, 8, 'approuvee', '2027-03-30', '2027-03-31');

        $fournisseur = new FournisseurConges;

        $this->assertCount(1, $fournisseur->absences([8], '2027-03-29', '2027-04-04'));
        $this->assertCount(2, $fournisseur->absences([7, 8], '2027-03-31', '2027-03-31'));
        $this->assertSame([], $fournisseur->absences([7], '2027-04-01', '2027-04-30'));
        $this->assertSame([], $fournisseur->absences([9], '2027-03-01', '2027-04-30'));
        $this->assertSame([], $fournisseur->absences([], '2027-03-01', '2027-04-30'));
    }

    public function test_le_libelle_suit_la_langue(): void
    {
        $this->ligne(1, 7, 'approuvee', '2027-03-30', '2027-03-31');
        $this->langue('ja');

        $this->assertSame('休暇', (new FournisseurConges)->absences([7], '2027-03-01', '2027-04-30')[0]->libelle);
    }
}
