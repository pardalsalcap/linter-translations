<?php

namespace Pardalsalcap\LinterTranslations\Filament\Resources;

use Filament\Actions;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Artisan;
use Pardalsalcap\LinterTranslations\Filament\Resources\LanguageLineResource\Pages;
use Pardalsalcap\LinterTranslations\Models\LanguageLine;
use Pardalsalcap\LinterTranslations\Repositories\TranslationManagerRepository;
use Throwable;

class LanguageLineResource extends Resource
{
    protected static ?string $model = null;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-language';

    protected static ?int $navigationSort = 60;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificador')
                    ->schema([
                        TextInput::make('group')
                            ->required()
                            ->disabled(fn ($record): bool => $record !== null),
                        TextInput::make('key')
                            ->required()
                            ->disabled(fn ($record): bool => $record !== null),
                    ])
                    ->columns(2),
                Section::make('Traducciones')
                    ->schema(static::translationFields()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('group')
                    ->label('Grupo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('key')
                    ->label('Clave')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('completion')
                    ->label('Completitud')
                    ->state(function ($record): string {
                        $translatedCount = static::countTranslatedLocales($record);
                        $totalLocales = count(static::getAvailableLocales());

                        if ($totalLocales === 0) {
                            return '-';
                        }

                        return $translatedCount.'/'.$totalLocales;
                    })
                    ->badge()
                    ->color(function ($record): string {
                        $translatedCount = static::countTranslatedLocales($record);
                        $totalLocales = count(static::getAvailableLocales());

                        if ($translatedCount === 0) {
                            return 'danger';
                        }

                        if ($translatedCount === $totalLocales) {
                            return 'success';
                        }

                        return 'warning';
                    })
                    ->toggleable(),
                TextColumn::make('translation_preview')
                    ->label('Texto')
                    ->state(function ($record): string {
                        $values = collect(static::getAvailableLocales())
                            ->keys()
                            ->map(function (string $locale) use ($record): ?string {
                                $value = data_get($record->text, $locale);

                                if ($value === null || $value === '') {
                                    return null;
                                }

                                return sprintf('%s: %s', $locale, $value);
                            })
                            ->filter()
                            ->values()
                            ->all();

                        if ($values === []) {
                            return '-';
                        }

                        return implode(' | ', $values);
                    })
                    ->wrap()
                    ->searchable(query: fn (Builder $query, string $search): Builder => static::applyTranslationSearch($query, $search))
                    ->toggleable(),
                ...static::translationColumns(),
                TextColumn::make('translated_locales')
                    ->label('Idiomas')
                    ->state(function ($record): string {
                        $locales = collect((array) $record->text)
                            ->filter(fn (mixed $value): bool => $value !== null && $value !== '')
                            ->keys()
                            ->implode(', ');

                        return $locales === '' ? '-' : $locales;
                    }),
            ])
            ->filters([
                SelectFilter::make('group')
                    ->options(app(TranslationManagerRepository::class)->getGroupOptions()),
                SelectFilter::make('missing_locale')
                    ->label('Falta idioma')
                    ->options(static::getAvailableLocales())
                    ->query(function (Builder $query, array $data): Builder {
                        $locale = $data['value'] ?? null;

                        if (! is_string($locale) || $locale === '') {
                            return $query;
                        }

                        return static::applyMissingLocaleFilter($query, $locale);
                    }),
                Filter::make('has_missing_translations')
                    ->label('Con textos vacíos')
                    ->query(fn (Builder $query): Builder => static::applyAnyMissingTranslationFilter($query)),
            ])
            ->actions([
                Actions\EditAction::make(),
            ])
            ->toolbarActions([
                Actions\CreateAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLanguageLines::route('/'),
            'create' => Pages\CreateLanguageLine::route('/create'),
            'edit' => Pages\EditLanguageLine::route('/{record}/edit'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return 'Traducciones';
    }

    public static function getNavigationGroup(): ?string
    {
        return __((string) config('linter-translations.navigation_group', 'linter::navigation.settings'));
    }

    public static function getModelLabel(): string
    {
        return 'traducción';
    }

    public static function getPluralModelLabel(): string
    {
        return 'traducciones';
    }

    public static function getHeaderActions(): array
    {
        return [
            Actions\Action::make('syncTranslations')
                ->label('Sincronizar desde ficheros')
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->action(function (): void {
                    try {
                        $stats = app(TranslationManagerRepository::class)->syncFromFiles();

                        Notification::make()
                            ->title(sprintf(
                                'Sincronización completada. Creadas: %d. Actualizadas: %d. Omitidas: %d.',
                                $stats['created'],
                                $stats['updated'],
                                $stats['skipped'],
                            ))
                            ->success()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            ...static::getOptionalHeaderActions(),
        ];
    }

    public static function getModel(): string
    {
        return (string) config('linter-translations.model', LanguageLine::class);
    }

    protected static function getOptionalHeaderActions(): array
    {
        if (! static::canUseExportAction()) {
            return [];
        }

        return [
            Actions\Action::make('exportTranslations')
                ->label('Exportar a ficheros')
                ->icon('heroicon-o-arrow-up-on-square')
                ->visible(fn (): bool => static::canCurrentUserExport())
                ->requiresConfirmation()
                ->action(function (): void {
                    try {
                        $command = (string) config('linter-translations.export_command');
                        Artisan::call($command);
                        $output = trim(Artisan::output());
                        $writtenFiles = preg_match_all('/^\[write\]/m', $output);
                        $modelClass = static::getModel();
                        $locales = $modelClass::query()
                            ->pluck('text')
                            ->filter(fn (mixed $text): bool => is_array($text))
                            ->flatMap(fn (array $text): array => array_keys(array_filter($text, fn (mixed $value): bool => $value !== null && $value !== '')))
                            ->unique()
                            ->values()
                            ->implode(', ');

                        Notification::make()
                            ->title('Exportación completada')
                            ->body(sprintf(
                                'Archivos actualizados: %d%s.',
                                $writtenFiles ?: 0,
                                $locales !== '' ? ' | Idiomas: '.$locales : '',
                            ))
                            ->success()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    protected static function canUseExportAction(): bool
    {
        return is_string(config('linter-translations.export_command'))
            && config('linter-translations.export_command') !== '';
    }

    protected static function canCurrentUserExport(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        $requiredRole = config('linter-translations.export_role');

        if (! is_string($requiredRole) || $requiredRole === '') {
            return true;
        }

        return method_exists($user, 'hasRole') && $user->hasRole($requiredRole);
    }

    protected static function translationFields(): array
    {
        $fields = [];

        foreach (static::getAvailableLocales() as $locale => $label) {
            $fields[] = Textarea::make("text.$locale")
                ->label($label.' ('.$locale.')')
                ->rows(4);
        }

        return $fields;
    }

    protected static function translationColumns(): array
    {
        $columns = [];

        foreach (static::getAvailableLocales() as $locale => $label) {
            $columns[] = TextColumn::make("text.$locale")
                ->label($label.' ('.$locale.')')
                ->wrap()
                ->toggleable(isToggledHiddenByDefault: true)
                ->searchable(query: function (Builder $query, string $search) use ($locale): Builder {
                    return $query->where("text->{$locale}", 'like', "%{$search}%");
                });
        }

        return $columns;
    }

    protected static function getAvailableLocales(): array
    {
        return app(TranslationManagerRepository::class)->getAvailableLocales();
    }

    protected static function countTranslatedLocales($record): int
    {
        return collect(static::getAvailableLocales())
            ->keys()
            ->filter(function (string $locale) use ($record): bool {
                $value = data_get($record->text, $locale);

                return $value !== null && $value !== '';
            })
            ->count();
    }

    protected static function applyTranslationSearch(Builder $query, string $search): Builder
    {
        return $query->where(function (Builder $query) use ($search): void {
            foreach (array_keys(static::getAvailableLocales()) as $locale) {
                $query->orWhere("text->{$locale}", 'like', "%{$search}%");
            }
        });
    }

    protected static function applyMissingLocaleFilter(Builder $query, string $locale): Builder
    {
        return $query->where(function (Builder $query) use ($locale): void {
            $query
                ->whereNull("text->{$locale}")
                ->orWhere("text->{$locale}", '');
        });
    }

    protected static function applyAnyMissingTranslationFilter(Builder $query): Builder
    {
        $locales = array_keys(static::getAvailableLocales());

        if ($locales === []) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($locales): void {
            foreach ($locales as $locale) {
                $query
                    ->orWhereNull("text->{$locale}")
                    ->orWhere("text->{$locale}", '');
            }
        });
    }
}
