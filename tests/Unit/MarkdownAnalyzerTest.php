<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Tests\Unit;

use ITHilbert\SpecBridge\Markdown\MarkdownAnalyzer;
use PHPUnit\Framework\TestCase;

final class MarkdownAnalyzerTest extends TestCase
{
    private const SPEC = <<<'MD'
<!-- spec-action: page.intro -->
# Kundenübersicht

## Kunden anzeigen
Beschreibung

## Kunde löschen
<!-- spec-action: customers.delete -->
<!-- spec-action: customers.bulk-delete -->

- Sicherheitsabfrage anzeigen

```markdown
<!-- spec-action: nur.beispiel -->
```

## Tabelle

| Feld | Pflicht |
|---|---|
| Name | ja |
MD;

    public function test_assigns_markers_to_preceding_heading(): void
    {
        $result = (new MarkdownAnalyzer)->analyze(self::SPEC);

        $ids = array_map(static fn ($a) => $a->id, $result->actions);
        self::assertSame(['page.intro', 'customers.delete', 'customers.bulk-delete'], $ids);

        self::assertNull($result->actions[0]->headingId);
        self::assertSame('sb-h-3', $result->actions[1]->headingId);
        self::assertSame('Kunde löschen', $result->actions[1]->headingText);
        self::assertSame(8, $result->actions[1]->line);
        self::assertSame(['customers.delete', 'customers.bulk-delete'], $result->headings[2]->actions);
    }

    public function test_ignores_markers_in_code_blocks(): void
    {
        $result = (new MarkdownAnalyzer)->analyze(self::SPEC);

        foreach ($result->actions as $action) {
            self::assertNotSame('nur.beispiel', $action->id);
        }
    }

    public function test_renders_heading_ids_actions_and_tables(): void
    {
        $html = (new MarkdownAnalyzer)->analyze(self::SPEC)->html;

        self::assertStringContainsString('<h2 id="sb-h-3" data-line="7" data-spec-actions="customers.delete customers.bulk-delete">Kunde löschen</h2>', $html);
        self::assertStringContainsString('<table>', $html);
        self::assertStringContainsString('<pre><code class="language-markdown">', $html);
    }

    public function test_never_outputs_raw_html_or_unsafe_links(): void
    {
        $html = (new MarkdownAnalyzer)->analyze(
            "# T\n\n<script>alert(1)</script>\n\n<img src=x onerror=alert(1)>\n\n[a](javascript:alert(1)) [b](data:text/html;base64,xx) <span onclick=\"x()\">c</span>\n"
        )->html;

        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringNotContainsString('onerror', $html);
        self::assertStringNotContainsString('onclick', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringNotContainsString('data:text/html', $html);
    }

    public function test_title_is_first_h1(): void
    {
        self::assertSame('Kundenübersicht', (new MarkdownAnalyzer)->analyze(self::SPEC)->title());
        self::assertNull((new MarkdownAnalyzer)->analyze('nur Text')->title());
    }
}
