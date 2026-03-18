<?php

namespace Pardalsalcap\LinterTranslations\Tests\Feature;

use Pardalsalcap\LinterTranslations\Models\LanguageLine;
use Pardalsalcap\LinterTranslations\Repositories\TranslationManagerRepository;
use Pardalsalcap\LinterTranslations\Tests\TestCase;

class SyncTranslationLinesTest extends TestCase
{
    public function test_it_syncs_php_json_and_vendor_translations_without_overwriting_existing_values(): void
    {
        LanguageLine::query()->create([
            'group' => 'messages',
            'key' => 'welcome',
            'text' => ['es' => 'Valor desde base de datos'],
        ]);

        $stats = app(TranslationManagerRepository::class)->syncFromFiles();

        $this->assertSame(6, $stats['files']);
        $this->assertSame(3, $stats['created']);
        $this->assertSame(4, $stats['updated']);
        $this->assertSame(1, $stats['skipped']);

        $welcome = LanguageLine::query()
            ->where('group', 'messages')
            ->where('key', 'welcome')
            ->firstOrFail();

        $this->assertSame('Welcome', $welcome->text['en']);
        $this->assertSame('Valor desde base de datos', $welcome->text['es']);

        $json = LanguageLine::query()
            ->where('group', '*')
            ->where('key', 'Dashboard')
            ->firstOrFail();

        $this->assertSame('Dashboard', $json->text['en']);
        $this->assertSame('Panel', $json->text['es']);

        $vendor = LanguageLine::query()
            ->where('group', 'demo::panel')
            ->where('key', 'title')
            ->firstOrFail();

        $this->assertSame('Demo title', $vendor->text['en']);
        $this->assertSame('Titulo demo', $vendor->text['es']);
    }

    public function test_it_accepts_locales_defined_as_a_simple_list(): void
    {
        config()->set('linter-translations.locales', ['en', 'es']);

        $stats = app(TranslationManagerRepository::class)->syncFromFiles();

        $this->assertSame(6, $stats['files']);

        $welcome = LanguageLine::query()
            ->where('group', 'messages')
            ->where('key', 'welcome')
            ->firstOrFail();

        $this->assertSame([
            'en' => 'Welcome',
            'es' => 'Bienvenida',
        ], $welcome->text);
    }

    public function test_it_overwrites_existing_values_when_requested(): void
    {
        LanguageLine::query()->create([
            'group' => 'messages',
            'key' => 'welcome',
            'text' => [
                'en' => 'Old value',
                'es' => 'Valor antiguo',
            ],
        ]);

        $stats = app(TranslationManagerRepository::class)->syncFromFiles(overwrite: true);

        $this->assertSame(6, $stats['files']);
        $this->assertSame(3, $stats['created']);
        $this->assertSame(5, $stats['updated']);
        $this->assertSame(0, $stats['skipped']);

        $welcome = LanguageLine::query()
            ->where('group', 'messages')
            ->where('key', 'welcome')
            ->firstOrFail();

        $this->assertSame('Welcome', $welcome->text['en']);
        $this->assertSame('Bienvenida', $welcome->text['es']);
    }
}
