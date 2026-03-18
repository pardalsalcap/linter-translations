<?php

namespace Pardalsalcap\LinterTranslations;

use Illuminate\Translation\Translator;
use Pardalsalcap\LinterTranslations\Console\Commands\SyncTranslationLinesCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Spatie\TranslationLoader\TranslationLoaders\Db;
use Spatie\TranslationLoader\TranslationServiceProvider;

class LinterTranslationsServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('linter-translations')
            ->hasConfigFile()
            ->hasMigration('create_language_lines_table')
            ->hasCommand(SyncTranslationLinesCommand::class);
    }

    public function register(): void
    {
        parent::register();

        $this->app->register(TranslationServiceProvider::class);

        config()->set('translation-loader.translation_loaders', config('translation-loader.translation_loaders', [
            Db::class,
        ]));
        config()->set('translation-loader.model', config('linter-translations.model'));
        config()->set('translation-loader.translation_manager', config('linter-translations.translation_manager'));

        $this->registerTranslationBindings();
    }

    public function boot(): void
    {
        parent::boot();

        $this->registerTranslationBindings();
    }

    protected function registerTranslationBindings(): void
    {
        $this->app->forgetInstance('translation.loader');
        $this->app->forgetInstance('translator');

        $translationLoaderResolver = function ($loader, $app) {
            $class = config('translation-loader.translation_manager');

            return new $class($app['files'], $app['path.lang']);
        };

        if ($this->app->bound('translation.loader')) {
            $this->app->extend('translation.loader', $translationLoaderResolver);
        } else {
            $this->app->singleton('translation.loader', fn ($app) => $translationLoaderResolver(null, $app));
        }

        $translatorResolver = function ($translator, $app) {
            $translator = new Translator($app['translation.loader'], $app->getLocale());
            $translator->setFallback($app->getFallbackLocale());

            return $translator;
        };

        if ($this->app->bound('translator')) {
            $this->app->extend('translator', $translatorResolver);
        } else {
            $this->app->singleton('translator', fn ($app) => $translatorResolver(null, $app));
        }
    }
}
