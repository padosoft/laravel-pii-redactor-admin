<?php

declare(strict_types=1);

namespace Padosoft\PiiRedactorAdmin\Tests\Feature;

use Composer\InstalledVersions;
use Orchestra\Testbench\TestCase as Orchestra;
use Padosoft\PiiRedactor\PiiRedactorServiceProvider;
use Padosoft\PiiRedactor\Strategies\RedactionStrategyFactory;
use Padosoft\PiiRedactorAdmin\PiiRedactorAdminServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            PiiRedactorServiceProvider::class,
            PiiRedactorAdminServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $app['config']->set('pii-redactor-admin.middleware', ['web']);
        $app['config']->set('pii-redactor-admin.abilities.view', '');
        $app['config']->set('pii-redactor-admin.abilities.detokenise', '');
        $app['config']->set('pii-redactor-admin.abilities.raw_samples', '');
        $app['config']->set('pii-redactor.salt', 'testing-admin-salt');
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
    }

    protected function corePackageVersion(): string
    {
        return InstalledVersions::getPrettyVersion('padosoft/laravel-pii-redactor') ?? 'dev-main';
    }

    protected function coreIsAtLeast(string $version): bool
    {
        $installed = InstalledVersions::getVersion('padosoft/laravel-pii-redactor');
        if (! is_string($installed) || $installed === '') {
            return false;
        }

        return version_compare($installed, $version, '>=');
    }

    /**
     * @return list<string>
     */
    protected function advertisedStrategies(): array
    {
        return array_values(array_map('strval', $this->app->make(RedactionStrategyFactory::class)->names()));
    }
}
