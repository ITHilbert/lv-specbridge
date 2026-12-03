<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Console;

use Illuminate\Console\Command;
use ITHilbert\SpecBridge\Application\ListPageRoutes;
use ITHilbert\SpecBridge\Domain\ResolveReason;
use ITHilbert\SpecBridge\Domain\RouteSpecMatch;

final class RoutesCommand extends Command
{
    protected $signature = 'specbridge:routes
        {--missing : nur Seiten ohne (vorhandene) Spec}
        {--json : maschinenlesbare Ausgabe}';

    protected $description = 'Listet die Seiten-Routen mit ihrer Spec-Zuordnung (Grundlage der Bestandsaufnahme)';

    public function handle(ListPageRoutes $pages): int
    {
        $list = $pages((bool) $this->option('missing'));

        if ($this->option('json')) {
            $this->line((string) json_encode(
                array_map(static fn (RouteSpecMatch $m): array => $m->toArray(), $list),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            ));

            return self::SUCCESS;
        }

        if ($list === []) {
            $this->components->info($this->option('missing') ? 'Alle Seiten haben eine Spec.' : 'Keine Seiten-Routen gefunden.');

            return self::SUCCESS;
        }

        $this->table(
            ['Route', 'URI', 'Controller', 'Spec', 'Stand'],
            array_map(static fn (RouteSpecMatch $m): array => [
                (string) $m->routeName,
                $m->uri,
                (string) $m->controller,
                $m->specPath ?? '–',
                match (true) {
                    $m->reason === ResolveReason::NoMapping => 'keine Zuordnung',
                    $m->reason === ResolveReason::InvalidMapping => 'ungültig',
                    ! $m->specExists => 'Datei fehlt',
                    default => 'ok ('.$m->source?->value.')',
                },
            ], $list),
        );

        return self::SUCCESS;
    }
}
