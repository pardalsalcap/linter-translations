<?php

namespace Pardalsalcap\LinterTranslations\Filament\Resources\LanguageLineResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Pardalsalcap\LinterTranslations\Filament\Resources\LanguageLineResource;

class ListLanguageLines extends ListRecords
{
    protected static string $resource = LanguageLineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...LanguageLineResource::getHeaderActions(),
        ];
    }
}
