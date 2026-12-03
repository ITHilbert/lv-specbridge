<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Console;

use Illuminate\Console\Command;
use ITHilbert\SpecBridge\Infrastructure\WorkingCopy;
use ITHilbert\SpecBridge\SpecBridgeConfig;

final class SyncCommand extends Command
{
    protected $signature = 'specbridge:sync {--status : nur den Stand der Arbeitskopie anzeigen}';

    protected $description = 'Setzt die Arbeitskopie (SPECBRIDGE_WORKING_COPY=storage) auf den Stand der Specs im Repo/Image zurück';

    public function handle(SpecBridgeConfig $config, WorkingCopy $workingCopy): int
    {
        if (! $config->usesWorkingCopy()) {
            $this->components->info('Keine Arbeitskopie konfiguriert (SPECBRIDGE_WORKING_COPY=none): gearbeitet wird direkt in '.$config->relativeSourcePath().'.');

            return self::SUCCESS;
        }

        if (! $this->option('status')) {
            $workingCopy->reset();
            $this->components->info('Arbeitskopie auf den Stand von '.$config->relativeSourcePath().' zurückgesetzt.');
        }

        $status = $workingCopy->status();
        $this->components->twoColumnDetail('Zuletzt zurückgesetzt', $status->syncedAt ?? 'noch nie');
        $this->components->twoColumnDetail('Quelle seitdem geändert', $status->sourceChanged ? 'ja (wird beim nächsten Zugriff zurückgesetzt)' : 'nein');
        $this->components->twoColumnDetail('Abweichende Dateien', (string) count($status->changedPaths));
        foreach ($status->changedPaths as $path) {
            $this->line('  · '.$path);
        }

        return self::SUCCESS;
    }
}
