<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use ITHilbert\SpecBridge\SpecBridgeConfig;

final class InstallCommand extends Command
{
    protected $signature = 'specbridge:install';

    protected $description = 'Legt das Spec-Verzeichnis an und zeigt die nötigen .env-Einträge';

    public function handle(SpecBridgeConfig $config, Filesystem $files): int
    {
        $path = $config->sourcePath();

        if ($files->isDirectory($path)) {
            $this->components->info("Spec-Verzeichnis vorhanden: {$config->relativeSourcePath()}");
        } else {
            $files->makeDirectory($path, 0775, true);
            $this->components->info("Spec-Verzeichnis angelegt: {$config->relativeSourcePath()}");
        }

        $this->newLine();
        $this->line('In die .env der lokalen Entwicklung eintragen:');
        $this->line('  SPECBRIDGE_ENABLED=true');
        $this->newLine();
        $this->line('Route zuordnen:');
        $this->line("  Route::get('/kunden', [CustomerController::class, 'index'])->name('customers.index')->spec('customers/index.md');");
        $this->newLine();
        $this->line('Projekt in der Chrome-Erweiterung hinzufügen (Optionen → Projekt hinzufügen).');

        return self::SUCCESS;
    }
}
