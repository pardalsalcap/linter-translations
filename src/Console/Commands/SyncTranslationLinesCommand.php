<?php

namespace Pardalsalcap\LinterTranslations\Console\Commands;

use Illuminate\Console\Command;
use Pardalsalcap\LinterTranslations\Repositories\TranslationManagerRepository;
use Throwable;

class SyncTranslationLinesCommand extends Command
{
    protected $signature = 'linter-translations:sync
                            {--locale=* : Limita la sincronización a uno o varios idiomas}
                            {--overwrite : Sobrescribe también valores ya existentes en language_lines}';

    protected $description = 'Sincroniza language_lines a partir de los ficheros lang/*.php y lang/*.json';

    protected function configure(): void
    {
        parent::configure();

        $this->setAliases(['app:translations-sync']);
    }

    public function __construct(
        protected TranslationManagerRepository $translationManagerRepository
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $stats = $this->translationManagerRepository->syncFromFiles(
                locales: array_filter((array) $this->option('locale')),
                overwrite: (bool) $this->option('overwrite'),
            );

            $this->info(sprintf(
                'Sincronización completada. Ficheros: %d. Creadas: %d. Actualizadas: %d. Omitidas: %d.',
                $stats['files'],
                $stats['created'],
                $stats['updated'],
                $stats['skipped'],
            ));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
