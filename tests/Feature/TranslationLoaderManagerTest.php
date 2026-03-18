<?php

namespace Pardalsalcap\LinterTranslations\Tests\Feature;

use Pardalsalcap\LinterTranslations\Models\LanguageLine;
use Pardalsalcap\LinterTranslations\Repositories\TranslationManagerRepository;
use Pardalsalcap\LinterTranslations\Tests\TestCase;
use Pardalsalcap\LinterTranslations\Translations\TranslationLoaderManager;

class TranslationLoaderManagerTest extends TestCase
{
    public function test_database_values_override_file_translations_at_runtime(): void
    {
        app(TranslationManagerRepository::class)->syncFromFiles();

        LanguageLine::query()
            ->where('group', 'messages')
            ->where('key', 'welcome')
            ->firstOrFail()
            ->update([
                'text' => [
                    'en' => 'Database welcome',
                    'es' => 'Bienvenida desde BD',
                ],
            ]);

        $translator = $this->refreshTranslator();
        $loader = app('translation.loader');

        $this->assertSame(TranslationLoaderManager::class, $loader::class);
        $this->assertSame('Database welcome', data_get($loader->load('en', 'messages'), 'welcome'));

        $this->assertSame('Database welcome', $translator->get('messages.welcome', [], 'en'));
        $this->assertSame('Bienvenida desde BD', $translator->get('messages.welcome', [], 'es'));
    }

    public function test_database_values_override_vendor_namespaced_translations_at_runtime(): void
    {
        app(TranslationManagerRepository::class)->syncFromFiles();

        LanguageLine::query()
            ->where('group', 'demo::panel')
            ->where('key', 'title')
            ->firstOrFail()
            ->update([
                'text' => [
                    'en' => 'Database vendor title',
                    'es' => 'Titulo vendor desde BD',
                ],
            ]);

        $translator = $this->refreshTranslator([
            'demo' => lang_path('vendor/demo'),
        ]);
        $loader = app('translation.loader');

        $this->assertSame(TranslationLoaderManager::class, $loader::class);
        $this->assertSame('Database vendor title', data_get($loader->load('en', 'panel', 'demo'), 'title'));

        $this->assertSame('Database vendor title', $translator->get('demo::panel.title', [], 'en'));
        $this->assertSame('Titulo vendor desde BD', $translator->get('demo::panel.title', [], 'es'));
    }

    protected function refreshTranslator(array $namespaces = [])
    {
        app()->forgetInstance('translator');
        app()->forgetInstance('translation.loader');

        $loader = app('translation.loader');

        foreach ($namespaces as $namespace => $path) {
            $loader->addNamespace($namespace, $path);
        }

        return app('translator');
    }
}
