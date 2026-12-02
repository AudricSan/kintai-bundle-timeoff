<?php

declare(strict_types=1);

namespace Kintai\Bundles\Timeoff\Tests;

use Illuminate\Support\Facades\DB;
use Kintai\Bundles\Timeoff\Reglages;
use Kintai\Bundles\Timeoff\TypeConges;
use Kintai\Contract\Demandes\Champ;
use Kintai\Contract\Demandes\DemandeVue;
use Kintai\Contract\Demandes\DonneesInvalides;
use Kintai\Contract\Demandes\Statut;
use PHPUnit\Framework\Attributes\DataProvider;

final class TypeCongesTest extends TestCase
{
    private TypeConges $type;

    protected function setUp(): void
    {
        parent::setUp();

        $this->type = new TypeConges;
    }

    /** @param  array<string, mixed>  $donnees */
    private function vue(int $id, Statut $statut, array $donnees, int $employe = 1): DemandeVue
    {
        return new DemandeVue($id, 'timeoff.conges', $employe, 1, $statut, $donnees);
    }

    private function enregistrer(int $id, Statut $statut, string $debut, string $fin, int $employe = 1): void
    {
        $this->type->apresChangement($this->vue($id, $statut, ['debut' => $debut, 'fin' => $fin], $employe), null);
    }

    /** @return array<string, string> */
    private function erreurs(string $debut, string $fin, ?int $demandeId = null, int $employe = 1): array
    {
        try {
            $this->type->valider(['debut' => $debut, 'fin' => $fin], $employe, 1, $demandeId);
        } catch (DonneesInvalides $e) {
            return $e->erreurs;
        }

        return [];
    }

    public function test_la_declaration_du_type(): void
    {
        $this->assertSame('conges', $this->type->cle());
        $this->assertSame('timeoff.request', $this->type->permissionDemander());
        $this->assertSame('timeoff.approve', $this->type->permissionApprouver());
        $this->assertSame(['debut', 'fin', 'motif'], array_map(fn (Champ $c): string => $c->nom, $this->type->champs()));
        $this->assertSame([true, true, false], array_map(fn (Champ $c): bool => $c->requis, $this->type->champs()));
    }

    public function test_une_periode_valide_est_normalisee(): void
    {
        $donnees = $this->type->valider(['debut' => '2027-06-14', 'fin' => '2027-06-16', 'motif' => '  Vacances '], 1, 1, null);

        $this->assertSame(['debut' => '2027-06-14', 'fin' => '2027-06-16', 'jours' => 3, 'motif' => 'Vacances'], $donnees);
        $this->assertSame(1, $this->type->valider(['debut' => '2027-06-14', 'fin' => '2027-06-14'], 1, 1, null)['jours']);
    }

    /** @return array<string, array{string, string, string}> */
    public static function periodesInvalides(): array
    {
        return [
            'fin avant début' => ['2027-06-16', '2027-06-14', 'fin'],
            'jour inexistant' => ['2027-02-31', '2027-03-02', 'debut'],
            'fin mal formée' => ['2027-06-14', '14/06/2027', 'fin'],
            'plus d\'un an' => ['2027-01-01', '2028-01-05', 'fin'],
        ];
    }

    #[DataProvider('periodesInvalides')]
    public function test_les_periodes_invalides_sont_refusees(string $debut, string $fin, string $champ): void
    {
        $this->assertArrayHasKey($champ, $this->erreurs($debut, $fin));
    }

    public function test_un_chevauchement_avec_une_demande_en_attente_ou_approuvee_est_refuse(): void
    {
        $this->enregistrer(10, Statut::EnAttente, '2027-06-14', '2027-06-16');
        $this->enregistrer(11, Statut::Approuvee, '2027-07-01', '2027-07-03');

        $this->assertArrayHasKey('debut', $this->erreurs('2027-06-16', '2027-06-20'));
        $this->assertArrayHasKey('debut', $this->erreurs('2027-06-10', '2027-06-14'));
        $this->assertArrayHasKey('debut', $this->erreurs('2027-06-01', '2027-07-30'));
        $this->assertArrayHasKey('debut', $this->erreurs('2027-07-02', '2027-07-02'));
        $this->assertSame([], $this->erreurs('2027-06-17', '2027-06-30'));
        $this->assertSame([], $this->erreurs('2027-06-01', '2027-06-13'));
    }

    public function test_brouillon_refusee_annulee_et_autres_employes_ne_comptent_pas(): void
    {
        $this->enregistrer(10, Statut::Brouillon, '2027-06-14', '2027-06-16');
        $this->enregistrer(11, Statut::Refusee, '2027-06-14', '2027-06-16');
        $this->enregistrer(12, Statut::Annulee, '2027-06-14', '2027-06-16');
        $this->enregistrer(13, Statut::Approuvee, '2027-06-14', '2027-06-16', employe: 2);

        $this->assertSame([], $this->erreurs('2027-06-14', '2027-06-16'));
    }

    public function test_la_demande_elle_meme_est_exclue_du_controle(): void
    {
        $this->enregistrer(10, Statut::EnAttente, '2027-06-14', '2027-06-16');

        $this->assertSame([], $this->erreurs('2027-06-14', '2027-06-16', demandeId: 10));
        $this->assertArrayHasKey('debut', $this->erreurs('2027-06-14', '2027-06-16', demandeId: 99));
    }

    public function test_sans_quota_aucun_solde(): void
    {
        $this->enregistrer(10, Statut::Approuvee, '2027-01-01', '2027-12-31');

        $this->assertNull(Reglages::joursParAn());
        $this->assertSame([], $this->erreurs('2028-01-01', '2028-12-31'));
    }

    public function test_le_quota_limite_les_jours_demandes_dans_l_annee(): void
    {
        Reglages::definirJoursParAn(10);
        $this->enregistrer(10, Statut::Approuvee, '2027-03-01', '2027-03-06'); // 6 jours
        $this->enregistrer(11, Statut::Brouillon, '2027-09-01', '2027-09-20'); // ignoré

        $this->assertSame([], $this->erreurs('2027-05-01', '2027-05-04'), '6 + 4 = 10 : le quota est atteint, pas dépassé');
        $erreurs = $this->erreurs('2027-05-01', '2027-05-05');
        $this->assertArrayHasKey('fin', $erreurs);
        $this->assertStringContainsString('4', $erreurs['fin']);
    }

    public function test_une_demande_a_cheval_sur_deux_annees_est_comptee_pour_chacune(): void
    {
        Reglages::definirJoursParAn(5);
        $this->enregistrer(10, Statut::Approuvee, '2027-12-20', '2027-12-24'); // 5 jours en 2027

        // 28-31 décembre : 4 jours de plus en 2027, soit 9 > 5.
        $this->assertArrayHasKey('fin', $this->erreurs('2027-12-28', '2028-01-02'));
        // Entièrement en 2028 : le quota 2027 n'est pas touché.
        $this->assertSame([], $this->erreurs('2028-01-01', '2028-01-05'));
    }

    public function test_la_modification_d_une_demande_ne_se_compte_pas_deux_fois(): void
    {
        Reglages::definirJoursParAn(5);
        $this->enregistrer(10, Statut::EnAttente, '2027-03-01', '2027-03-05');

        $this->assertSame([], $this->erreurs('2027-03-01', '2027-03-05', demandeId: 10));
    }

    public function test_le_hook_tient_la_table_a_jour_a_chaque_statut(): void
    {
        $this->enregistrer(10, Statut::Brouillon, '2027-06-14', '2027-06-16');
        $this->enregistrer(10, Statut::EnAttente, '2027-06-14', '2027-06-17');
        $this->enregistrer(10, Statut::Approuvee, '2027-06-14', '2027-06-17');

        $lignes = DB::table('timeoff_demandes')->get();
        $this->assertCount(1, $lignes);
        $this->assertSame('approuvee', $lignes[0]->statut);
        $this->assertSame('2027-06-17', $lignes[0]->fin);

        $this->enregistrer(10, Statut::Annulee, '2027-06-14', '2027-06-17');
        $this->assertSame('annulee', DB::table('timeoff_demandes')->value('statut'));
    }

    public function test_le_resume_est_traduit_dans_les_trois_langues(): void
    {
        $vue = $this->vue(1, Statut::EnAttente, ['debut' => '2027-06-14', 'fin' => '2027-06-16']);

        $this->assertSame('2027-06-14 → 2027-06-16 (3 jours)', $this->type->resume($vue));
        $this->assertSame('2027-06-14 → 2027-06-14 (1 jour)', $this->type->resume($this->vue(1, Statut::EnAttente, ['debut' => '2027-06-14', 'fin' => '2027-06-14'])));

        $this->langue('en');
        $this->assertSame('2027-06-14 → 2027-06-16 (3 days)', $this->type->resume($vue));

        $this->langue('ja');
        $this->assertSame('2027-06-14 → 2027-06-16（3日）', $this->type->resume($vue));
    }
}
