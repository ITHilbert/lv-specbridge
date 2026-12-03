<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Tests\Feature;

use Illuminate\Routing\Router;
use ITHilbert\SpecBridge\Tests\TestCase;

final class WorkingCopyTest extends TestCase
{
    private string $copyDir;

    protected function adjustEnvironment($app): void
    {
        $app['config']->set('specbridge.working_copy', 'storage');
    }

    protected function defineRoutes($router): void
    {
        /** @var Router $router */
        $router->get('/neu', fn () => 'x')->name('neu.seite');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->copyDir = $this->sandbox.'/storage/app/specbridge/specs';
        $this->writeSpec('a.md', "# A\n");
    }

    public function test_first_access_creates_the_copy_and_reads_from_it(): void
    {
        $this->apiGet('spec', ['path' => 'a.md'])->assertOk()->assertJsonPath('content', "# A\n");

        self::assertFileExists($this->copyDir.'/a.md');
    }

    public function test_saving_changes_only_the_copy(): void
    {
        $this->apiSend('PUT', 'spec', ['path' => 'a.md', 'content' => "# A geändert\n", 'base_etag' => hash('sha256', "# A\n")])->assertOk();

        self::assertSame("# A\n", file_get_contents($this->specsDir.'/a.md'));
        self::assertSame("# A geändert\n", file_get_contents($this->copyDir.'/a.md'));

        $this->apiGet('status')
            ->assertJsonPath('working_copy', 'storage')
            ->assertJsonPath('working_copy_changed', 1);
    }

    public function test_changed_source_resets_the_copy_on_next_access(): void
    {
        $this->apiSend('PUT', 'spec', ['path' => 'a.md', 'content' => 'eigene Änderung', 'base_etag' => hash('sha256', "# A\n")])->assertOk();

        // Deploy bringt neue Specs ins Image
        $this->writeSpec('a.md', "# A aus dem Branch\n");
        $this->writeSpec('b.md', "# B\n");
        $this->app->forgetScopedInstances();

        $this->apiGet('spec', ['path' => 'a.md'])->assertJsonPath('content', "# A aus dem Branch\n");
        $this->apiGet('spec', ['path' => 'b.md'])->assertOk();
    }

    public function test_unchanged_source_keeps_own_changes(): void
    {
        $this->apiSend('PUT', 'spec', ['path' => 'a.md', 'content' => 'eigene Änderung', 'base_etag' => hash('sha256', "# A\n")])->assertOk();
        $this->app->forgetScopedInstances();

        $this->apiGet('spec', ['path' => 'a.md'])->assertJsonPath('content', 'eigene Änderung');
    }

    public function test_create_and_mapping_land_in_the_copy(): void
    {
        $this->apiSend('POST', 'spec', ['path' => 'neu.md', 'route' => 'neu.seite', 'map_route' => true])
            ->assertCreated()
            ->assertJsonPath('mapped', true);

        self::assertFileExists($this->copyDir.'/neu.md');
        self::assertFileExists($this->copyDir.'/routes.json');
        self::assertFileDoesNotExist($this->specsDir.'/neu.md');
        self::assertFileDoesNotExist($this->specsDir.'/routes.json');

        $this->apiGet('resolve', ['url' => 'http://localhost/neu'])->assertJsonPath('spec.path', 'neu.md')->assertJsonPath('spec.exists', true);
    }

    public function test_sync_command_resets_explicitly(): void
    {
        $this->apiSend('PUT', 'spec', ['path' => 'a.md', 'content' => 'eigene Änderung', 'base_etag' => hash('sha256', "# A\n")])->assertOk();

        $this->artisan('specbridge:sync')->assertSuccessful();

        self::assertSame("# A\n", file_get_contents($this->copyDir.'/a.md'));
    }
}
