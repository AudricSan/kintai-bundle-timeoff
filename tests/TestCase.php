<?php

declare(strict_types=1);

namespace Kintai\Bundles\Timeoff\Tests;

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use PHPUnit\Framework\TestCase as BaseTestCase;

/**
 * Mini-conteneur Illuminate : traducteur (langues du bundle) et base SQLite en mémoire avec les migrations du bundle,
 * sans application complète. Les facades `DB` et `Schema` et les helpers `__()` / `trans_choice()` fonctionnent.
 */
abstract class TestCase extends BaseTestCase
{
    protected Capsule $capsule;

    protected function setUp(): void
    {
        parent::setUp();

        $conteneur = new Application;
        Container::setInstance($conteneur);

        $chargeur = new FileLoader(new Filesystem, dirname(__DIR__).'/lang');
        $chargeur->addJsonPath(dirname(__DIR__).'/lang');
        $conteneur->instance('translator', new Translator($chargeur, 'fr'));

        $this->capsule = new Capsule($conteneur);
        $this->capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->capsule->setAsGlobal();
        $conteneur->instance('db', $this->capsule->getDatabaseManager());
        $conteneur->instance('db.schema', $this->capsule->getConnection()->getSchemaBuilder());

        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($conteneur);

        foreach (glob(dirname(__DIR__).'/database/migrations/*.php') ?: [] as $migration) {
            (require $migration)->up();
        }
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);

        parent::tearDown();
    }

    protected function langue(string $code): void
    {
        Container::getInstance()->make('translator')->setLocale($code);
    }
}
