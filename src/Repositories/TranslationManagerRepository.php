<?php

namespace Pardalsalcap\LinterTranslations\Repositories;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Pardalsalcap\LinterTranslations\Models\LanguageLine;

class TranslationManagerRepository
{
    public function getAvailableLocales(): array
    {
        $configuredLocales = (array) config('linter-translations.locales', []);

        if ($configuredLocales !== []) {
            return $this->normalizeLocales($configuredLocales);
        }

        $configKey = (string) config('linter-translations.locales_config', 'linter.available_locales');

        return $this->normalizeLocales((array) config($configKey, []));
    }

    public function getModelClass(): string
    {
        return (string) config('linter-translations.model', LanguageLine::class);
    }

    public function getGroupOptions(): array
    {
        $modelClass = $this->getModelClass();

        return $modelClass::query()
            ->select('group')
            ->distinct()
            ->orderBy('group')
            ->pluck('group', 'group')
            ->all();
    }

    public function syncFromFiles(array $locales = [], bool $overwrite = false): array
    {
        $localeFilter = $locales === []
            ? array_keys($this->getAvailableLocales())
            : $locales;

        $modelClass = $this->getModelClass();

        $stats = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'files' => 0,
        ];

        foreach ($localeFilter as $locale) {
            foreach ($this->findTranslationFiles($locale) as $translationFile) {
                $stats['files']++;

                foreach ($this->extractRowsFromFile($translationFile, $locale) as $row) {
                    $line = $modelClass::query()->firstOrNew([
                        'group' => $row['group'],
                        'key' => $row['key'],
                    ]);

                    $text = $line->text;

                    if (! is_array($text)) {
                        $text = [];
                    }

                    $existingValue = $text[$locale] ?? null;

                    if (! $overwrite && $existingValue !== null && $existingValue !== '') {
                        $stats['skipped']++;

                        continue;
                    }

                    $isNewLine = ! $line->exists;
                    $text[$locale] = $row['value'];
                    $line->text = $text;
                    $line->save();

                    if ($isNewLine) {
                        $stats['created']++;

                        continue;
                    }

                    $stats['updated']++;
                }
            }
        }

        return $stats;
    }

    protected function findTranslationFiles(string $locale): array
    {
        $patterns = [
            lang_path($locale.DIRECTORY_SEPARATOR.'*.php'),
            lang_path('vendor'.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.$locale.DIRECTORY_SEPARATOR.'*.php'),
            lang_path($locale.'.json'),
        ];

        $files = [];

        foreach ($patterns as $pattern) {
            foreach (glob($pattern) ?: [] as $path) {
                if (is_file($path)) {
                    $files[] = $path;
                }
            }
        }

        sort($files);

        return array_values(array_unique($files));
    }

    protected function extractRowsFromFile(string $path, string $locale): array
    {
        if (str_ends_with($path, '.json')) {
            $translations = json_decode(File::get($path), true);

            if (! is_array($translations)) {
                return [];
            }

            return collect($translations)
                ->map(fn (mixed $value, string $key): array => [
                    'group' => '*',
                    'key' => $key,
                    'value' => is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ])
                ->values()
                ->all();
        }

        $translations = require $path;

        if (! is_array($translations)) {
            return [];
        }

        $group = $this->resolveGroupFromPath($path, $locale);
        $rows = [];

        foreach ($this->flattenTranslations($translations) as $key => $value) {
            $rows[] = [
                'group' => $group,
                'key' => $key,
                'value' => is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ];
        }

        return $rows;
    }

    protected function resolveGroupFromPath(string $path, string $locale): string
    {
        $normalizedPath = str_replace('\\', '/', $path);

        if (preg_match('#/lang/vendor/([^/]+)/'.$locale.'/([^/]+)\.php$#', $normalizedPath, $matches) === 1) {
            return $matches[1].'::'.$matches[2];
        }

        if (preg_match('#/lang/'.$locale.'/([^/]+)\.php$#', $normalizedPath, $matches) === 1) {
            return $matches[1];
        }

        return pathinfo($normalizedPath, PATHINFO_FILENAME);
    }

    protected function flattenTranslations(array $translations, string $prefix = ''): array
    {
        $flat = [];

        foreach ($translations as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            if (is_array($value)) {
                $flat = array_merge($flat, $this->flattenTranslations($value, $fullKey));

                continue;
            }

            Arr::set($flat, $fullKey, $value);
        }

        return $this->flattenLeafNodes($flat);
    }

    protected function flattenLeafNodes(array $translations, string $prefix = ''): array
    {
        $flat = [];

        foreach ($translations as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            if (is_array($value)) {
                $flat = array_merge($flat, $this->flattenLeafNodes($value, $fullKey));

                continue;
            }

            $flat[$fullKey] = $value;
        }

        return $flat;
    }

    protected function normalizeLocales(array $locales): array
    {
        if ($locales === []) {
            return [];
        }

        if (array_is_list($locales)) {
            $normalized = [];

            foreach ($locales as $locale) {
                if (! is_scalar($locale)) {
                    continue;
                }

                $locale = (string) $locale;
                $normalized[$locale] = $locale;
            }

            return $normalized;
        }

        return collect($locales)
            ->filter(fn (mixed $label, mixed $locale): bool => is_scalar($locale) && is_scalar($label))
            ->mapWithKeys(fn (mixed $label, mixed $locale): array => [(string) $locale => (string) $label])
            ->all();
    }
}
