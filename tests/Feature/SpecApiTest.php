<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Tests\Feature;

use Illuminate\Routing\Router;
use ITHilbert\SpecBridge\Tests\TestCase;

final class SpecApiTest extends TestCase
{
    private const LISTE = <<<'MD'
<!-- spec-status: ungeprueft -->
# Kundenliste

## Aktionen

### Kunde löschen
<!-- spec-action: customers.delete -->

- Sicherheitsabfrage
MD;

    protected function defineRoutes($router): void
    {
        /** @var Router $router */
        $router->get('/kunden', fn () => 'liste')->name('customers.index')->spec('features/kunden/liste.md');
        $router->get('/kunden/neu', [DemoCustomerController::class, 'create'])->name('customers.create');
        $router->get('/kunden/{customer}/bearbeiten', fn () => 'x')->name('customers.edit')->spec('features/kunden/bearbeiten.md');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->writeSpec('features/kunden/liste.md', self::LISTE);
    }

    public function test_show_returns_content_html_structure_level_and_status(): void
    {
        $this->apiGet('spec', ['path' => 'features/kunden/liste.md'])
            ->assertOk()
            ->assertJsonPath('path', 'features/kunden/liste.md')
            ->assertJsonPath('title', 'Kundenliste')
            ->assertJsonPath('status', 'ungeprueft')
            ->assertJsonPath('kind', 'feature')
            ->assertJsonPath('outside', false)
            ->assertJsonPath('links', [])
            ->assertJsonPath('content', self::LISTE)
            ->assertJsonPath('etag', hash('sha256', self::LISTE))
            ->assertJsonPath('actions.0.id', 'customers.delete')
            ->assertJsonPath('actions.0.heading', 'Kunde löschen')
            ->assertJsonPath('headings.2.actions.0', 'customers.delete');
    }

    public function test_show_missing_and_invalid_paths(): void
    {
        $this->apiGet('spec', ['path' => 'fehlt.md'])->assertNotFound()->assertJsonPath('error.code', 'spec_not_found');

        foreach (['../.env', '/etc/passwd.md', 'a\\b.md', '.git/config.md', 'x.php'] as $path) {
            $this->apiGet('spec', ['path' => $path])->assertStatus(422)->assertJsonPath('error.code', 'invalid_path');
        }
    }

    public function test_update_and_conflict(): void
    {
        $etag = hash('sha256', self::LISTE);

        $this->apiSend('PUT', 'spec', ['path' => 'features/kunden/liste.md', 'content' => '# Neu', 'base_etag' => $etag])
            ->assertOk()
            ->assertJsonPath('etag', hash('sha256', '# Neu'));

        $this->apiSend('PUT', 'spec', ['path' => 'features/kunden/liste.md', 'content' => '# Meine', 'base_etag' => $etag])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'spec_conflict')
            ->assertJsonPath('error.details.content', '# Neu')
            ->assertJsonPath('error.details.etag', hash('sha256', '# Neu'));

        self::assertSame('# Neu', file_get_contents($this->specsDir.'/features/kunden/liste.md'));
    }

    public function test_empty_content_is_allowed_and_size_is_limited(): void
    {
        $etag = hash('sha256', self::LISTE);
        $this->apiSend('PUT', 'spec', ['path' => 'features/kunden/liste.md', 'content' => '', 'base_etag' => $etag])->assertOk();
        self::assertSame('', file_get_contents($this->specsDir.'/features/kunden/liste.md'));

        $this->app['config']->set('specbridge.max_bytes', 10);
        $this->apiSend('PUT', 'spec', ['path' => 'features/kunden/liste.md', 'content' => str_repeat('x', 11), 'base_etag' => hash('sha256', '')])
            ->assertStatus(413)
            ->assertJsonPath('error.code', 'content_too_large');
    }

    public function test_create_page_from_template_with_route_actions_and_mapping(): void
    {
        $this->apiSend('POST', 'spec', [
            'path' => 'features/kunden/neu.md',
            'title' => 'Kunde anlegen',
            'route' => 'customers.create',
            'actions' => [
                ['id' => 'customers.store', 'label' => 'Kunde speichern'],
                ['id' => 'customers.delete', 'label' => 'Kunde löschen'],
            ],
            'map_route' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('path', 'features/kunden/neu.md')
            ->assertJsonPath('mapped', true)
            ->assertJsonPath('skipped_actions.0.id', 'customers.delete')
            ->assertJsonPath('skipped_actions.0.path', 'features/kunden/liste.md');

        $content = (string) file_get_contents($this->specsDir.'/features/kunden/neu.md');
        self::assertStringStartsWith("# Kunde anlegen\n", $content);
        self::assertStringContainsString('| `customers.create` | GET | `/kunden/neu` | `DemoCustomerController@create` |', $content);
        self::assertStringContainsString("### Kunde speichern\n<!-- spec-action: customers.store -->", $content);
        self::assertStringNotContainsString('spec-action: customers.delete', $content);
        self::assertStringContainsString('## Akzeptanzkriterien', $content);

        self::assertSame(['customers.create' => 'features/kunden/neu.md'], json_decode((string) file_get_contents($this->specsDir.'/routes.json'), true));
    }

    public function test_create_never_maps_a_route_with_macro_and_never_overwrites(): void
    {
        $this->apiSend('POST', 'spec', ['path' => 'features/kunden/bearbeiten.md', 'route' => 'customers.edit', 'map_route' => true])
            ->assertCreated()
            ->assertJsonPath('mapped', false);
        self::assertFileDoesNotExist($this->specsDir.'/routes.json');

        $this->apiSend('POST', 'spec', ['path' => 'features/kunden/bearbeiten.md', 'content' => 'anders'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'spec_exists');
    }

    public function test_create_uses_the_template_of_the_kind(): void
    {
        $this->apiSend('POST', 'spec', ['path' => 'domain/vertrag.md'])->assertCreated()->assertJsonPath('kind', 'domain');
        $domain = (string) file_get_contents($this->specsDir.'/domain/vertrag.md');
        self::assertStringStartsWith("# Vertrag\n", $domain);
        self::assertStringContainsString('| Feld | Pflicht | Bedeutung und Regeln |', $domain);
        self::assertStringContainsString('## Zustände', $domain);
        self::assertStringContainsString('## Beziehungen', $domain);

        $this->apiSend('POST', 'spec', ['path' => 'global/layout.md', 'title' => 'Layout'])->assertCreated()->assertJsonPath('kind', 'global');
        self::assertStringContainsString('## Regeln', (string) file_get_contents($this->specsDir.'/global/layout.md'));

        $this->apiSend('POST', 'spec', ['path' => 'features/rechnungen/stellen.md', 'title' => 'Rechnung stellen'])
            ->assertCreated()
            ->assertJsonPath('kind', 'feature')
            ->assertJsonPath('links', []);
        $feature = (string) file_get_contents($this->specsDir.'/features/rechnungen/stellen.md');
        foreach (['## Zweck', '## Daten', '`[Kunde](../../domain/kunde.md)`', '## Regeln', '## Aktionen', '## Akzeptanzkriterien', '## Offene Punkte'] as $part) {
            self::assertStringContainsString($part, $feature);
        }
    }

    public function test_spec_reports_links_and_outside(): void
    {
        $this->writeSpec('domain/kunde.md', "# Kunde\n");
        $this->writeSpec('features/kunden/verwalten.md', "# Verwalten\n\nText\n\n- [Kunde](../../domain/kunde.md)\n- [fehlt](../../domain/vertrag.md)\n- [zu weit](../../../x.md)\n");
        $this->writeSpec('kunden/_modul.md', "# Alt\n");

        $this->apiGet('spec', ['path' => 'features/kunden/verwalten.md'])
            ->assertOk()
            ->assertJsonPath('links', [
                ['path' => 'domain/kunde.md', 'exists' => true, 'line' => 5],
                ['path' => 'domain/vertrag.md', 'exists' => false, 'line' => 6],
            ]);

        $this->apiGet('spec', ['path' => 'kunden/_modul.md'])
            ->assertOk()
            ->assertJsonPath('kind', 'feature')
            ->assertJsonPath('outside', true);
    }

    public function test_template_endpoint_suggests_path_without_writing(): void
    {
        $this->apiSend('POST', 'template', ['route' => 'customers.create', 'actions' => [['id' => 'customers.store', 'label' => 'Speichern']]])
            ->assertOk()
            ->assertJsonPath('suggested_path', 'features/customers/create.md')
            ->assertJsonPath('skipped_actions', []);

        self::assertFileDoesNotExist($this->specsDir.'/features/customers/create.md');
    }

    public function test_actions_lookup(): void
    {
        $this->writeSpec('global/layout.md', "# Layout\n\n## Menü\n<!-- spec-action: customers.delete -->\n");

        $this->apiGet('actions/customers.delete', ['spec' => 'features/kunden/liste.md'])
            ->assertOk()
            ->assertJsonPath('path', 'features/kunden/liste.md')
            ->assertJsonPath('ambiguous', true)
            ->assertJsonCount(2, 'candidates');

        $this->apiGet('actions/gibt.es.nicht')->assertNotFound()->assertJsonPath('error.code', 'action_not_found');
    }

    public function test_actions_lookup_for_many_ids(): void
    {
        $this->writeSpec('global/layout.md', "# Layout\n\n## Menü\n<!-- spec-action: global.menu -->\n");

        $actions = $this->apiGet('actions', ['ids' => 'customers.delete, global.menu,unbekannt,customers.delete'])
            ->assertOk()
            ->json('actions');

        self::assertSame(['customers.delete', 'global.menu', 'unbekannt'], array_keys($actions));
        self::assertSame('features/kunden/liste.md', $actions['customers.delete']['path']);
        self::assertSame('Kunde löschen', $actions['customers.delete']['heading']);
        self::assertSame('global/layout.md', $actions['global.menu']['path']);
        self::assertNull($actions['unbekannt']);

        $this->apiGet('actions', ['ids' => 'gut,<script>'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'validation_failed');

        $this->apiGet('actions', ['ids' => implode(',', array_map(static fn (int $i): string => 'a'.$i, range(1, 201)))])
            ->assertStatus(422);

        $this->apiGet('actions')->assertStatus(422);
    }

    public function test_list_preview_and_status(): void
    {
        $this->writeSpec('global/layout.md', "# Layout\n");

        $this->apiGet('specs')
            ->assertOk()
            ->assertJsonPath('specs.0.path', 'features/kunden/liste.md')
            ->assertJsonPath('specs.0.kind', 'feature')
            ->assertJsonPath('specs.0.outside', false)
            ->assertJsonPath('specs.0.status', 'ungeprueft')
            ->assertJsonPath('specs.1.path', 'global/layout.md')
            ->assertJsonPath('specs.1.kind', 'global');

        $this->apiSend('POST', 'preview', ['content' => "# T\n\n<script>alert(1)</script>\n"])
            ->assertOk()
            ->assertJsonPath('headings.0.text', 'T')
            ->assertJsonMissingPath('error');

        self::assertStringNotContainsString('<script', (string) $this->apiSend('POST', 'preview', ['content' => '<script>x</script>'])->json('html'));
    }
}

final class DemoCustomerController
{
    public function create(): string
    {
        return 'create';
    }
}
