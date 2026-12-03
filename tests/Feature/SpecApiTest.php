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
        $router->get('/kunden', fn () => 'liste')->name('customers.index')->spec('kunden/liste.md');
        $router->get('/kunden/neu', [DemoCustomerController::class, 'create'])->name('customers.create');
        $router->get('/kunden/{customer}/bearbeiten', fn () => 'x')->name('customers.edit')->spec('kunden/bearbeiten.md');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->writeSpec('kunden/liste.md', self::LISTE);
    }

    public function test_show_returns_content_html_structure_level_and_status(): void
    {
        $this->apiGet('spec', ['path' => 'kunden/liste.md'])
            ->assertOk()
            ->assertJsonPath('path', 'kunden/liste.md')
            ->assertJsonPath('title', 'Kundenliste')
            ->assertJsonPath('status', 'ungeprueft')
            ->assertJsonPath('level', 'seite')
            ->assertJsonPath('module', 'kunden')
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

        $this->apiSend('PUT', 'spec', ['path' => 'kunden/liste.md', 'content' => '# Neu', 'base_etag' => $etag])
            ->assertOk()
            ->assertJsonPath('etag', hash('sha256', '# Neu'));

        $this->apiSend('PUT', 'spec', ['path' => 'kunden/liste.md', 'content' => '# Meine', 'base_etag' => $etag])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'spec_conflict')
            ->assertJsonPath('error.details.content', '# Neu')
            ->assertJsonPath('error.details.etag', hash('sha256', '# Neu'));

        self::assertSame('# Neu', file_get_contents($this->specsDir.'/kunden/liste.md'));
    }

    public function test_empty_content_is_allowed_and_size_is_limited(): void
    {
        $etag = hash('sha256', self::LISTE);
        $this->apiSend('PUT', 'spec', ['path' => 'kunden/liste.md', 'content' => '', 'base_etag' => $etag])->assertOk();
        self::assertSame('', file_get_contents($this->specsDir.'/kunden/liste.md'));

        $this->app['config']->set('specbridge.max_bytes', 10);
        $this->apiSend('PUT', 'spec', ['path' => 'kunden/liste.md', 'content' => str_repeat('x', 11), 'base_etag' => hash('sha256', '')])
            ->assertStatus(413)
            ->assertJsonPath('error.code', 'content_too_large');
    }

    public function test_create_page_from_template_with_route_actions_and_mapping(): void
    {
        $this->apiSend('POST', 'spec', [
            'path' => 'kunden/neu.md',
            'title' => 'Kunde anlegen',
            'route' => 'customers.create',
            'actions' => [
                ['id' => 'customers.store', 'label' => 'Kunde speichern'],
                ['id' => 'customers.delete', 'label' => 'Kunde löschen'],
            ],
            'map_route' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('path', 'kunden/neu.md')
            ->assertJsonPath('mapped', true)
            ->assertJsonPath('skipped_actions.0.id', 'customers.delete')
            ->assertJsonPath('skipped_actions.0.path', 'kunden/liste.md');

        $content = (string) file_get_contents($this->specsDir.'/kunden/neu.md');
        self::assertStringStartsWith("# Kunde anlegen\n", $content);
        self::assertStringContainsString('| `customers.create` | GET | `/kunden/neu` | `DemoCustomerController@create` |', $content);
        self::assertStringContainsString("### Kunde speichern\n<!-- spec-action: customers.store -->", $content);
        self::assertStringNotContainsString('spec-action: customers.delete', $content);
        self::assertStringContainsString('## Akzeptanzkriterien', $content);

        self::assertSame(['customers.create' => 'kunden/neu.md'], json_decode((string) file_get_contents($this->specsDir.'/routes.json'), true));
    }

    public function test_create_never_maps_a_route_with_macro_and_never_overwrites(): void
    {
        $this->apiSend('POST', 'spec', ['path' => 'kunden/bearbeiten.md', 'route' => 'customers.edit', 'map_route' => true])
            ->assertCreated()
            ->assertJsonPath('mapped', false);
        self::assertFileDoesNotExist($this->specsDir.'/routes.json');

        $this->apiSend('POST', 'spec', ['path' => 'kunden/bearbeiten.md', 'content' => 'anders'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'spec_exists');
    }

    public function test_create_module_and_data_templates(): void
    {
        $this->apiSend('POST', 'spec', ['path' => 'kunden/_modul.md'])->assertCreated()->assertJsonPath('level', 'modul');
        $modul = (string) file_get_contents($this->specsDir.'/kunden/_modul.md');
        self::assertStringStartsWith("# Kunden\n", $modul);
        self::assertStringContainsString('- [Kundenliste](liste.md)', $modul);

        $this->apiSend('POST', 'spec', ['path' => 'kunden/_daten.md'])->assertCreated();
        self::assertStringContainsString('| Feld | Pflicht | Bedeutung und Regeln |', (string) file_get_contents($this->specsDir.'/kunden/_daten.md'));

        $this->apiSend('POST', 'spec', ['path' => 'global/layout.md', 'title' => 'Layout'])->assertCreated()->assertJsonPath('level', 'global');
    }

    public function test_template_endpoint_suggests_path_without_writing(): void
    {
        $this->apiSend('POST', 'template', ['route' => 'customers.create', 'actions' => [['id' => 'customers.store', 'label' => 'Speichern']]])
            ->assertOk()
            ->assertJsonPath('suggested_path', 'customers/create.md')
            ->assertJsonPath('skipped_actions', []);

        self::assertFileDoesNotExist($this->specsDir.'/customers/create.md');
    }

    public function test_actions_lookup(): void
    {
        $this->writeSpec('global/layout.md', "# Layout\n\n## Menü\n<!-- spec-action: customers.delete -->\n");

        $this->apiGet('actions/customers.delete', ['spec' => 'kunden/liste.md'])
            ->assertOk()
            ->assertJsonPath('path', 'kunden/liste.md')
            ->assertJsonPath('ambiguous', true)
            ->assertJsonCount(2, 'candidates');

        $this->apiGet('actions/gibt.es.nicht')->assertNotFound()->assertJsonPath('error.code', 'action_not_found');
    }

    public function test_list_preview_and_status(): void
    {
        $this->writeSpec('global/layout.md', "# Layout\n");

        $this->apiGet('specs')
            ->assertOk()
            ->assertJsonPath('specs.0.path', 'global/layout.md')
            ->assertJsonPath('specs.0.level', 'global')
            ->assertJsonPath('specs.1.module', 'kunden')
            ->assertJsonPath('specs.1.status', 'ungeprueft');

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
