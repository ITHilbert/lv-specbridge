<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Tests\Feature;

use Illuminate\Routing\Router;
use ITHilbert\SpecBridge\Tests\TestCase;

final class CommandsTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        /** @var Router $router */
        $router->get('/kunden', fn () => 'x')->name('customers.index')->spec('kunden/liste.md');
        $router->get('/kunden/{id}', fn () => 'x')->name('customers.show');
        $router->get('/api/kunden', fn () => 'x')->name('api.customers');
        $router->post('/kunden', fn () => 'x')->name('customers.store');
    }

    public function test_check_is_green_for_a_consistent_project(): void
    {
        $this->writeSpec('kunden/liste.md', "# Liste\n\n| Route | Methoden | URI | Controller |\n|---|---|---|---|\n| `customers.index` | GET | `/kunden` | `Closure` |\n");

        $this->artisan('specbridge:check')->assertSuccessful();
    }

    public function test_check_reports_errors_and_fails(): void
    {
        $this->writeSpec('a.md', "# A\n<!-- spec-action: doppelt -->\n");
        $this->writeSpec('b.md', "# B\n<!-- spec-action: doppelt -->\n");
        $this->writeSpec('routes.json', '{"gibt.es.nicht": "x.md"}');

        $this->artisan('specbridge:check')
            ->expectsOutputToContain('kunden/liste.md')
            ->expectsOutputToContain('mehrfach vergeben')
            ->expectsOutputToContain('gibt.es.nicht')
            ->assertFailed();
    }

    public function test_check_warns_about_stale_route_tables_and_lists_unreviewed(): void
    {
        $this->writeSpec('kunden/liste.md', "<!-- spec-status: ungeprueft -->\n# Liste\n\n| Route | Methoden | URI | Controller |\n|---|---|---|---|\n| `customers.index` | GET | `/customers` | `Closure` |\n");

        $this->artisan('specbridge:check --ungeprueft')
            ->expectsOutputToContain('/customers')
            ->expectsOutputToContain('noch nicht geprüft')
            ->assertSuccessful();
    }

    public function test_check_reports_broken_routes_json(): void
    {
        $this->writeSpec('kunden/liste.md', "# Liste\n");
        $this->writeSpec('routes.json', '{kaputt');

        $this->artisan('specbridge:check')->expectsOutputToContain('kein gültiges JSON')->assertFailed();
    }

    public function test_routes_lists_pages_only(): void
    {
        $this->writeSpec('kunden/liste.md', "# Liste\n");

        $this->artisan('specbridge:routes --missing --json')
            ->expectsOutputToContain('customers.show')
            ->doesntExpectOutputToContain('customers.index')
            ->doesntExpectOutputToContain('api.customers')
            ->doesntExpectOutputToContain('customers.store')
            ->doesntExpectOutputToContain('specbridge.')
            ->assertSuccessful();
    }

    public function test_install_creates_directory(): void
    {
        $this->app['config']->set('specbridge.path', $this->sandbox.'/neu/specs');

        $this->artisan('specbridge:install')->assertSuccessful();

        self::assertDirectoryExists($this->sandbox.'/neu/specs');
    }

    public function test_blade_directive_only_renders_when_active(): void
    {
        $blade = '<button @specAction(\'customers.delete\')>Löschen</button>';

        self::assertSame('<button data-spec-action="customers.delete">Löschen</button>', $this->blade($blade)->__toString());

        $this->app['config']->set('specbridge.enabled', false);
        self::assertSame('<button >Löschen</button>', $this->blade($blade)->__toString());
    }
}
