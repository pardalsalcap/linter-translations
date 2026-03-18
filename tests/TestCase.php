<?php

namespace Pardalsalcap\LinterTranslations\Tests;

use Illuminate\Support\Facades\Artisan;
use Orchestra\Testbench\TestCase as Orchestra;
use Pardalsalcap\LinterTranslations\LinterTranslationsServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Fixtures/database/migrations');
    }

    protected function getPackageProviders($app): array
    {
        return [
            LinterTranslationsServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app->useLangPath(__DIR__.'/Fixtures/lang');

        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('linter.available_locales', [
            'en' => 'English',
            'es' => 'Spanish',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate');
    }
}
