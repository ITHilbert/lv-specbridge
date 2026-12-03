<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Domain\RouteSpecMatch;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\Domain\TemplateAction;

/**
 * Vorlagen für neue Specs je Art (spec-format.md#vorlagen). Reine Textbausteine,
 * ohne Dateizugriff.
 */
final class SpecTemplates
{
    /**
     * @param  list<TemplateAction>  $actions
     */
    public function feature(string $title, SpecPath $path, ?RouteSpecMatch $route, array $actions): string
    {
        $lines = ['# '.$this->oneLine($title), ''];

        if ($route !== null) {
            $lines[] = '| Route | Methoden | URI | Controller |';
            $lines[] = '|---|---|---|---|';
            $lines[] = sprintf(
                '| `%s` | %s | `%s` | `%s` |',
                $route->routeName ?? '–',
                implode(', ', $route->methods),
                $route->uri,
                $route->controller ?? '–',
            );
            $lines[] = '';
        }

        $toRoot = str_repeat('../', substr_count($path->value, '/'));

        array_push($lines,
            '## Zweck',
            'Was soll die Funktion leisten, wer nutzt sie?',
            '',
            '## Daten',
            'Geschäftsobjekte, mit denen die Funktion arbeitet, als Links, z. B. `[Kunde]('.$toRoot.'domain/kunde.md)`.',
            '',
            '## Regeln',
            'Fachliche Regeln und Validierungen, die für alle Teilfunktionen gelten.',
            '',
            '## Aktionen',
            '',
        );

        foreach ($actions as $action) {
            array_push($lines, '### '.$this->oneLine($action->label), '<!-- spec-action: '.$action->id.' -->', '', '- …', '');
        }

        array_push($lines,
            '## Akzeptanzkriterien',
            '- Angenommen …, wenn …, dann …',
            '',
            '## Offene Punkte',
            '',
        );

        return implode("\n", $lines);
    }

    public function domain(string $title): string
    {
        return implode("\n", [
            '# '.$this->oneLine($title), '',
            '## Felder', '',
            '| Feld | Pflicht | Bedeutung und Regeln |',
            '|---|---|---|',
            '| … | … | … |', '',
            '## Zustände', '',
            '| Zustand | Bedeutung | Übergänge |',
            '|---|---|---|', '',
            '## Beziehungen', '',
            '- …', '',
            '## Offene Punkte', '',
        ]);
    }

    public function global(string $title): string
    {
        return implode("\n", [
            '# '.$this->oneLine($title), '',
            '## Regeln', '',
            '- …', '',
            '## Offene Punkte', '',
        ]);
    }

    /**
     * Pfadvorschlag für die Feature-Spec einer Route: features/<bereich>/<name>.md.
     * Bereich aus dem Controller-Namespace (Module\<Modul>\…), sonst aus dem
     * ersten Teil des Routennamens ("customers.edit" → "features/customers/edit.md").
     */
    public function suggestPath(?string $routeName, ?string $controllerClass): string
    {
        $area = null;
        if ($controllerClass !== null && preg_match('/^Module\\\\([A-Za-z0-9]+)\\\\/', $controllerClass, $m) === 1) {
            $area = strtolower($m[1]);
        }

        $parts = $routeName === null ? ['neue-funktion'] : array_values(array_filter(
            explode('.', strtolower(preg_replace('/[^A-Za-z0-9._-]+/', '-', $routeName) ?? '')),
            static fn (string $p): bool => $p !== '' && $p !== '-',
        ));
        if ($parts === []) {
            $parts = ['neue-funktion'];
        }

        if ($area !== null) {
            return 'features/'.$area.'/'.end($parts).'.md';
        }

        return count($parts) === 1
            ? 'features/'.$parts[0].'.md'
            : 'features/'.$parts[0].'/'.implode('-', array_slice($parts, 1)).'.md';
    }

    public function titleForPath(SpecPath $path): string
    {
        return ucfirst(str_replace(['-', '_'], ' ', ltrim(basename($path->value, '.md'), '_')));
    }

    private function oneLine(string $text): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return $text === '' ? '…' : mb_substr($text, 0, 200);
    }
}
