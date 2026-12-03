<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Testing\TestResponse;
use ITHilbert\SpecBridge\SpecBridgeServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Basis aller Paket-Tests: eigene Testbench-App mit temporärem Spec-Verzeichnis.
 */
abstract class TestCase extends Orchestra
{
    protected string $specsDir;

    protected string $sandbox;

    protected function setUp(): void
    {
        $this->sandbox = sys_get_temp_dir().'/specbridge-test-'.bin2hex(random_bytes(6));
        $this->specsDir = $this->sandbox.'/docs/specs';
        mkdir($this->specsDir, 0775, true);

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->removeDirectory($this->sandbox);
    }

    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [SpecBridgeServiceProvider::class];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['env'] = 'local';
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('specbridge.enabled', true);
        $app['config']->set('specbridge.path', $this->specsDir);
        $app->useStoragePath($this->sandbox.'/storage');
        if (! is_dir($this->sandbox.'/storage/app')) {
            mkdir($this->sandbox.'/storage/app', 0775, true);
        }

        $this->adjustEnvironment($app);
    }

    /**
     * Hook für einzelne Tests, läuft nach den Standardwerten.
     *
     * @param  Application  $app
     */
    protected function adjustEnvironment($app): void {}

    /**
     * @param  array<string, mixed>  $query
     */
    protected function apiGet(string $uri, array $query = [], array $headers = []): TestResponse
    {
        $url = '/_specbridge/'.$uri.($query === [] ? '' : '?'.http_build_query($query));

        return $this->withHeaders($this->extensionHeaders($headers))->get($url);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function apiSend(string $method, string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->withHeaders($this->extensionHeaders($headers))->json($method, '/_specbridge/'.$uri, $data);
    }

    protected function writeSpec(string $relative, string $content): string
    {
        $file = $this->specsDir.'/'.$relative;
        if (! is_dir(dirname($file))) {
            mkdir(dirname($file), 0775, true);
        }
        file_put_contents($file, $content);

        return $file;
    }

    /**
     * @return array<string, string>
     */
    protected function extensionHeaders(array $extra = []): array
    {
        return [
            'X-SpecBridge' => '1',
            'Accept' => 'application/json',
            'Origin' => 'chrome-extension://abcdefghijklmnopabcdefghijklmnop',
            ...$extra,
        ];
    }

    private function removeDirectory(string $dir): void
    {
        if (! file_exists($dir) && ! is_link($dir)) {
            return;
        }
        if (is_link($dir) || is_file($dir)) {
            unlink($dir);

            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                $this->removeDirectory($dir.'/'.$entry);
            }
        }
        rmdir($dir);
    }
}
