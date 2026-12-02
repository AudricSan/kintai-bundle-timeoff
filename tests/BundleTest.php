<?php

declare(strict_types=1);

namespace Kintai\Bundles\Timeoff\Tests;

use Kintai\Bundles\Timeoff\Periode;
use Kintai\Bundles\Timeoff\TimeoffBundle;
use Kintai\Contract\Absences\FournisseurAbsences;
use Kintai\Contract\Demandes\TypeDeDemande;
use Kintai\Contract\Manifest;
use PHPUnit\Framework\TestCase as BaseTestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** Le bundle respecte le contrat : manifeste valide, rien de l'application importé, langues alignées, déclarations conformes. */
final class BundleTest extends BaseTestCase
{
    private const RACINE = __DIR__.'/..';

    public function test_le_manifeste_est_valide_et_compatible(): void
    {
        $manifest = Manifest::fromFile(self::RACINE.'/bundle.json');

        $this->assertSame('timeoff', $manifest->slug);
        $this->assertSame('officiel', $manifest->confiance);
        $this->assertSame(1, $manifest->contrat);
        $this->assertSame(1, $manifest->contratRevision, 'le bundle déclare la révision du contrat dont il se sert');
        $this->assertSame(TimeoffBundle::class, $manifest->classe);
        $this->assertNull($manifest->compatibleAvec('0.4.0'));
    }

    public function test_le_bundle_ne_depend_que_du_contrat_et_de_la_bibliotheque_illuminate(): void
    {
        $iterateur = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::RACINE.'/src'));

        foreach ($iterateur as $fichier) {
            if ($fichier->isFile() && $fichier->getExtension() === 'php') {
                $this->assertDoesNotMatchRegularExpression('/^use App\\\\/m', (string) file_get_contents($fichier->getPathname()), $fichier->getPathname());
            }
        }

        foreach (['routes.php', 'database/migrations/2026_12_05_000100_timeoff_create_tables.php'] as $fichier) {
            $this->assertDoesNotMatchRegularExpression('/^use App\\\\/m', (string) file_get_contents(self::RACINE.'/'.$fichier));
        }
    }

    public function test_les_declarations_sont_conformes(): void
    {
        $bundle = new TimeoffBundle;

        $this->assertSame(['timeoff' => ['request', 'approve', 'configure']], $bundle->permissions());
        $this->assertCount(1, $bundle->typesDeDemande());
        $this->assertInstanceOf(TypeDeDemande::class, $bundle->typesDeDemande()[0]);
        $this->assertInstanceOf(FournisseurAbsences::class, $bundle->fournisseursAbsences()[0]);

        // Les permissions du type sont celles que le bundle déclare.
        $cles = array_map(fn (string $action): string => 'timeoff.'.$action, $bundle->permissions()['timeoff']);
        $type = $bundle->typesDeDemande()[0];
        $this->assertContains($type->permissionDemander(), $cles);
        $this->assertContains($type->permissionApprouver(), $cles);
        $this->assertContains($bundle->navigation()[0]->permission, $cles);
    }

    public function test_les_trois_langues_ont_les_memes_cles_et_les_memes_parametres(): void
    {
        $fr = $this->langue('fr');

        foreach (['en', 'ja'] as $code) {
            $autre = $this->langue($code);
            $this->assertSame(array_keys($fr), array_keys($autre), "clés de {$code}");

            foreach ($fr as $cle => $texte) {
                preg_match_all('/:[a-z]+/', $texte, $attendus);
                preg_match_all('/:[a-z]+/', $autre[$cle], $obtenus);
                $this->assertEqualsCanonicalizing(array_unique($attendus[0]), array_unique($obtenus[0]), "paramètres de {$cle} en {$code}");
            }
        }
    }

    public function test_toute_cle_utilisee_existe(): void
    {
        $fr = $this->langue('fr');
        $sources = [...glob(self::RACINE.'/src/*.php') ?: [], ...glob(self::RACINE.'/src/Http/*.php') ?: [], self::RACINE.'/resources/views/reglages.blade.php'];

        foreach ($sources as $source) {
            preg_match_all("/'(timeoff\\.[a-z_]+|permissions\\.category\\.timeoff)'/", (string) file_get_contents($source), $trouvees);

            foreach ($trouvees[1] as $cle) {
                // Les permissions (timeoff.request...) ne sont pas des clés de langue.
                if (in_array($cle, ['timeoff.request', 'timeoff.approve', 'timeoff.configure'], true)) {
                    continue;
                }

                $this->assertArrayHasKey($cle, $fr, "{$cle} utilisée dans ".basename($source));
            }
        }

        $this->assertArrayHasKey('permissions.category.timeoff', $fr);
    }

    public function test_les_periodes(): void
    {
        $this->assertSame(1, Periode::jours('2027-06-14', '2027-06-14'));
        $this->assertSame(366, Periode::jours('2028-01-01', '2028-12-31'));
        $this->assertSame(2, Periode::joursDansAnnee('2027-12-30', '2028-01-02', 2027));
        $this->assertSame(2, Periode::joursDansAnnee('2027-12-30', '2028-01-02', 2028));
        $this->assertSame(0, Periode::joursDansAnnee('2027-12-30', '2028-01-02', 2029));
        $this->assertSame([2027, 2028], Periode::annees('2027-12-30', '2028-01-02'));
        $this->assertTrue(Periode::valide('2028-02-29'));
        $this->assertFalse(Periode::valide('2027-02-29'));
        $this->assertFalse(Periode::valide('2027-2-9'));
    }

    /** @return array<string, string> */
    private function langue(string $code): array
    {
        /** @var array<string, string> $textes */
        $textes = json_decode((string) file_get_contents(self::RACINE."/lang/{$code}.json"), true, flags: JSON_THROW_ON_ERROR);

        return $textes;
    }
}
