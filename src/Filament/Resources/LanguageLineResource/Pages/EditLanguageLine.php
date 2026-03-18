<?php

namespace Pardalsalcap\LinterTranslations\Filament\Resources\LanguageLineResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Pardalsalcap\LinterTranslations\Filament\Resources\LanguageLineResource;

class EditLanguageLine extends EditRecord
{
    protected static string $resource = LanguageLineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
