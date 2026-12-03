<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Tests\Feature;

use Illuminate\Routing\Router;
use ITHilbert\SpecBridge\Tests\TestCase;

final class ResolveTest extends TestCase
{
    public static bool $controllerRan = false;

    protected function defineRoutes($router): void
    {
        /** @var Router $router */
        $router->get('/kunden', fn () => 'liste')->name('customers.index')->spec('features/kunden/liste.md');
        $router->get('/kunden/{customer}/bearbeiten', fn () => 'edit')->name('customers.edit')->spec('features/kunden/bearbeiten.md');
        $router->delete('/kunden/{customer}', function () {
            ResolveTest::$controllerRan = true;

            return 'gelöscht';
        })->name('customers.destroy');
        $router->get('/ohne', fn () => 'x')->name('ohne.spec');
        $router->get('/kaputt', fn () => 'x')->name('kaputt')->spec('../../.env');
        $router->get('/datei', fn () => 'x')->name('aus.datei');
        $router->get('/beides', fn () => 'x')->name('beides')->spec('makro.md');
        $router->get('/docs/{spec}', fn (string $spec) => 'param:'.$spec)->name('docs.show')->spec('docs.md');
    }

    protected function setUp(): void
    {
        parent::setUp();
        self::$controllerRan = false;
        $this->writeSpec('features/kunden/liste.md', "# Kundenliste\n");
        $this->writeSpec('features/kunden/bearbeiten.md', "# Kunde bearbeiten\n");
        $this->writeSpec('domain/kunde.md', "# Kunde\n");
        $this->writeSpec('global/layout.md', "# Layout\n");
        $this->writeSpec('global/bedienung.md', "# Bedienung\n");
        $this->writeSpec('routes.json', json_encode(['aus.datei' => 'datei.md', 'beides' => 'datei.md']));
    }

    public function test_dynamic_routes_share_the_same_spec(): void
    {
        foreach (['http://localhost/kunden/1/bearbeiten', 'http://localhost/kunden/456/bearbeiten'] as $url) {
            $this->apiGet('resolve', ['url' => $url])
                ->assertOk()
                ->assertJsonPath('route.name', 'customers.edit')
                ->assertJsonPath('route.uri', '/kunden/{customer}/bearbeiten')
                ->assertJsonPath('spec.path', 'features/kunden/bearbeiten.md')
                ->assertJsonPath('spec.exists', true)
                ->assertJsonPath('spec.source', 'route')
                ->assertJsonPath('reason', 'mapped');
        }
    }

    public function test_linked_domain_specs_and_global_specs_are_included(): void
    {
        $this->writeSpec('features/kunden/liste.md', "# Kundenliste\n\n## Daten\n- [Kunde](../../domain/kunde.md)\n- [Vertrag](../../domain/vertrag.md#felder)\n- nochmal [Kunde](../../domain/kunde.md)\n- [Layout](../../global/layout.md), [extern](https://example.com/x.md)\n\n```\n[im Code](../../domain/code.md)\n```\n");

        $response = $this->apiGet('resolve', ['url' => 'http://localhost/kunden'])->assertOk();

        $response->assertJsonCount(2, 'domains')
            ->assertJsonPath('domains.0.path', 'domain/kunde.md')
            ->assertJsonPath('domains.0.title', 'Kunde')
            ->assertJsonPath('domains.0.exists', true)
            ->assertJsonPath('domains.1.path', 'domain/vertrag.md')
            ->assertJsonPath('domains.1.title', null)
            ->assertJsonPath('domains.1.exists', false)
            ->assertJsonPath('global.0.path', 'global/bedienung.md')
            ->assertJsonPath('global.1.title', 'Layout')
            ->assertJsonMissingPath('module');
    }

    public function test_route_without_mapping(): void
    {
        $this->apiGet('resolve', ['url' => 'http://localhost/ohne'])
            ->assertOk()
            ->assertJsonPath('reason', 'no_mapping')
            ->assertJsonPath('route.name', 'ohne.spec')
            ->assertJsonPath('spec', null)
            ->assertJsonPath('domains', []);
    }

    public function test_invalid_mapping_is_reported_without_reading(): void
    {
        $this->apiGet('resolve', ['url' => 'http://localhost/kaputt'])
            ->assertOk()
            ->assertJsonPath('reason', 'invalid_mapping')
            ->assertJsonPath('spec.path', '../../.env');
    }

    public function test_mapping_from_routes_json_and_macro_precedence(): void
    {
        $this->apiGet('resolve', ['url' => 'http://localhost/datei'])
            ->assertJsonPath('spec.path', 'datei.md')
            ->assertJsonPath('spec.source', 'file')
            ->assertJsonPath('spec.exists', false);

        $this->apiGet('resolve', ['url' => 'http://localhost/beides'])
            ->assertJsonPath('spec.path', 'makro.md')
            ->assertJsonPath('spec.source', 'route');
    }

    public function test_unknown_url(): void
    {
        $this->apiGet('resolve', ['url' => 'http://localhost/gibt/es/nicht'])
            ->assertNotFound()
            ->assertJsonPath('error.code', 'route_not_found');
    }

    public function test_resolving_never_runs_the_controller(): void
    {
        $this->apiGet('resolve', ['url' => 'http://localhost/kunden/5', 'method' => 'DELETE'])
            ->assertOk()
            ->assertJsonPath('route.name', 'customers.destroy');

        self::assertFalse(self::$controllerRan);
    }

    public function test_macro_does_not_shadow_a_real_spec_parameter(): void
    {
        $this->get('/docs/echt')->assertOk()->assertSeeText('param:echt');
    }

    public function test_macro_value_lives_in_the_route_action(): void
    {
        $route = $this->app['router']->getRoutes()->getByName('customers.index');

        self::assertSame('features/kunden/liste.md', $route->getAction('specbridge_spec'));
        self::assertArrayNotHasKey('spec', $route->defaults);
    }

    public function test_url_must_be_http(): void
    {
        $this->apiGet('resolve', ['url' => 'file:///etc/passwd'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'validation_failed');
    }
}
