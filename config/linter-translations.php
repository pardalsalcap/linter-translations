<?php

use Pardalsalcap\LinterTranslations\Models\LanguageLine;
use Pardalsalcap\LinterTranslations\Translations\TranslationLoaderManager;

return [
    'locales' => [],

    'locales_config' => 'linter.available_locales',

    'navigation_group' => 'linter::navigation.settings',

    'export_command' => null,

    'export_role' => 'super-admin',

    'model' => LanguageLine::class,

    'translation_manager' => TranslationLoaderManager::class,
];
