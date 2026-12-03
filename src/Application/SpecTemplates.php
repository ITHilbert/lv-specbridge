<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Domain\RouteSpecMatch;
use ITHilbert\SpecBridge\Domain\SpecLevel;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\Domain\TemplateAction;

/**
 * Vorlagen für neue Specs (spec-format.md#vorlagen). Reine Textbausteine,
 * ohne Dateizugriff.
 */
final class SpecTemplates
{
    /**
     * @param  list<TemplateAction>  $actions
     */
    public function page(string $title, ?RouteSpecMatch $route, array $actions): string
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

        array_push($lines,
            '## Zweck',
            'Wozu dient die Seite, wer nutzt sie?',
            '',
            '## Verhalten',
            'Was zeigt die Seite, wie läuft die Bedienung ab?',
            '',
            '## Felder und Inhalte',
            'Welche Felder aus [_daten.md](_daten.md) die Seite zeigt oder bearbeitet, und was hier abweicht.',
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

    /**
     * @param  list<array{path: string, title: ?string}>  $pages  Seiten-Specs des Moduls
     */
    public function module(string $title, array $pages): string
    {
        $lines = [
            '# '.$this->oneLine($title), '',
            '## Zweck', 'Wozu dient das Modul, wer nutzt es?', '',
            '## Begriffe', 'Fachbegriffe des Moduls (ergänzend zu [global/begriffe.md](../global/begriffe.md)).', '',
            '## Regeln', 'Fachliche Regeln, die für alle Seiten des Moduls gelten.', '',
            '## Abläufe', 'Abläufe über mehrere Seiten.', '',
            '## Seiten',
        ];

        if ($pages === []) {
            $lines[] = '- …';
        }
        foreach ($pages as $page) {
            $lines[] = sprintf('- [%s](%s)', $this->oneLine($page['title'] ?? basename($page['path'], '.md')), basename($page['path']));
        }

        array_push($lines, '', '## Akzeptanzkriterien', '', '## Offene Punkte', '');

        return implode("\n", $lines);
    }

    public function data(string $moduleTitle): string
    {
        return implode("\n", [
            '# '.$this->oneLine($moduleTitle).' – Daten', '',
            'Fachliches Datenmodell: was die Daten bedeuten und welche Regeln gelten, keine Spaltentypen.', '',
            '## Entität', '',
            '| Feld | Pflicht | Bedeutung und Regeln |',
            '|---|---|---|',
            '| … | … | … |', '',
            '### Zustände', '',
            '| Zustand | Bedeutung | Übergänge |',
            '|---|---|---|', '',
            '### Beziehungen', '',
            '- …', '',
        ]);
    }

    public function generic(string $title): string
    {
        return '# '.$this->oneLine($title)."\n\n";
    }

    /**
     * Pfadvorschlag für die Seiten-Spec einer Route: Modul aus dem Controller-Namespace
     * (Module\<Modul>\…), sonst aus dem Routennamen ("customers.edit" → "customers/edit.md").
     */
    public function suggestPath(?string $routeName, ?string $controllerClass): string
    {
        $module = null;
        if ($controllerClass !== null && preg_match('/^Module\\\\([A-Za-z0-9]+)\\\\/', $controllerClass, $m) === 1) {
            $module = strtolower($m[1]);
        }

        $parts = $routeName === null ? ['neue-seite'] : array_values(array_filter(
            explode('.', strtolower(preg_replace('/[^A-Za-z0-9._-]+/', '-', $routeName) ?? '')),
            static fn (string $p): bool => $p !== '' && $p !== '-',
        ));
        if ($parts === []) {
            $parts = ['neue-seite'];
        }

        if ($module !== null) {
            return $module.'/'.end($parts).'.md';
        }

        return count($parts) === 1 ? $parts[0].'.md' : $parts[0].'/'.implode('-', array_slice($parts, 1)).'.md';
    }

    public function titleForPath(SpecPath $path): string
    {
        $name = basename($path->value, '.md');
        $module = SpecLevel::moduleOf($path);

        return match (true) {
            $name === '_modul' && $module !== null => ucfirst($module),
            $name === '_daten' && $module !== null => ucfirst($module),
            default => ucfirst(str_replace(['-', '_'], ' ', ltrim($name, '_'))),
        };
    }

    private function oneLine(string $text): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');

        return $text === '' ? '…' : mb_substr($text, 0, 200);
    }
}
