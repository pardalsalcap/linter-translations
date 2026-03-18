<?php

namespace Pardalsalcap\LinterTranslations\Translations;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Spatie\TranslationLoader\LanguageLine;

class TranslationLoaderManager extends \Spatie\TranslationLoader\TranslationLoaderManager
{
    public function load($locale, $group, $namespace = null): array
    {
        try {
            $fileTranslations = parent::load($locale, $group, $namespace);
            $loaderGroup = $this->resolveLoaderGroup($group, $namespace);
            $loaderTranslations = $this->getTranslationsForTranslationLoaders($locale, $loaderGroup, $namespace);

            return array_replace_recursive($fileTranslations, $loaderTranslations);
        } catch (QueryException $exception) {
            $modelClass = config('translation-loader.model');
            $model = new $modelClass;

            if (is_a($model, LanguageLine::class) && ! Schema::hasTable($model->getTable())) {
                return parent::load($locale, $group, $namespace);
            }

            throw $exception;
        }
    }

    protected function resolveLoaderGroup(string $group, ?string $namespace): string
    {
        if ($namespace === null || $namespace === '*') {
            return $group;
        }

        return $namespace.'::'.$group;
    }
}
