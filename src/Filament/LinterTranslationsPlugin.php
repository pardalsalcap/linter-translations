<?php

namespace Pardalsalcap\LinterTranslations\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Pardalsalcap\LinterTranslations\Filament\Resources\LanguageLineResource;

class LinterTranslationsPlugin implements Plugin
{
    public function getId(): string
    {
        return 'linter-translations';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            LanguageLineResource::class,
        ]);
    }

    public function boot(Panel $panel): void {}
}
