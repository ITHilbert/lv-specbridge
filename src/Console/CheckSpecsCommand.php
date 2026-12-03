<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Console;

use Illuminate\Console\Command;
use ITHilbert\SpecBridge\Application\CheckSpecs;
use ITHilbert\SpecBridge\Domain\CheckFinding;
use ITHilbert\SpecBridge\Domain\FindingLevel;

final class CheckSpecsCommand extends Command
{
    protected $signature = 'specbridge:check {--ungeprueft : zusätzlich Specs aus der Bestandsaufnahme auflisten, die noch nicht geprüft sind}';

    protected $description = 'Prüft Zuordnungen Route → Spec, routes.json und Aktions-IDs auf Konsistenz';

    public function handle(CheckSpecs $check): int
    {
        $findings = $check((bool) $this->option('ungeprueft'));

        if ($findings === []) {
            $this->components->info('Alle Zuordnungen und Aktions-IDs sind in Ordnung.');

            return self::SUCCESS;
        }

        $this->table(
            ['Stufe', 'Betrifft', 'Befund'],
            array_map(static fn (CheckFinding $f): array => [
                match ($f->level) {
                    FindingLevel::Error => 'Fehler',
                    FindingLevel::Warning => 'Warnung',
                    FindingLevel::Notice => 'Hinweis',
                },
                $f->subject,
                $f->message,
            ], $findings),
        );

        $errors = count(array_filter($findings, static fn (CheckFinding $f): bool => $f->level === FindingLevel::Error));

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}
