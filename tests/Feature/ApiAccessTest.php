<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Tests\Feature;

use ITHilbert\SpecBridge\Tests\TestCase;

final class ApiAccessTest extends TestCase
{
    protected function adjustEnvironment($app): void
    {
        match ($this->name()) {
            'test_not_registered_without_explicit_activation' => $app['config']->set('specbridge.enabled', false),
            'test_not_registered_in_production' => $app['env'] = 'production',
            'test_environment_list_from_env_string' => [$app['env'] = 'staging', $app['config']->set('specbridge.environments', 'local, staging')],
            'test_token_is_required_when_configured' => $app['config']->set('specbridge.token', 'geheim-123'),
            default => null,
        };
    }

    public function test_status_answers_when_active(): void
    {
        $this->apiGet('status')
            ->assertOk()
            ->assertJsonPath('api_version', 2)
            ->assertJsonPath('working_copy', 'none')
            ->assertJsonPath('token_required', false)
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_not_registered_without_explicit_activation(): void
    {
        $this->apiGet('status')->assertNotFound();
        self::assertFalse($this->app['router']->has('specbridge.status'));
    }

    public function test_not_registered_in_production(): void
    {
        $this->apiGet('status')->assertNotFound();
    }

    public function test_environment_list_from_env_string(): void
    {
        $this->apiGet('status')->assertOk();
    }

    public function test_runtime_guard_blocks_even_if_routes_are_registered(): void
    {
        $this->app['config']->set('specbridge.enabled', false);

        $this->apiGet('status')->assertNotFound()->assertJsonPath('error.code', 'not_active');
    }

    public function test_missing_header_is_rejected(): void
    {
        $this->getJson('/_specbridge/status')->assertStatus(400)->assertJsonPath('error.code', 'missing_header');
    }

    public function test_foreign_origin_is_rejected(): void
    {
        $this->apiGet('status', [], ['Origin' => 'https://evil.example'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'origin_forbidden');
    }

    public function test_request_without_origin_is_allowed(): void
    {
        $this->withHeaders(['X-SpecBridge' => '1', 'Accept' => 'application/json'])->get('/_specbridge/status')->assertOk();
    }

    public function test_token_is_required_when_configured(): void
    {
        $this->apiGet('status')->assertUnauthorized()->assertJsonPath('error.code', 'unauthorized');
        $this->apiGet('status', [], ['Authorization' => 'Bearer falsch'])->assertUnauthorized();
        $this->apiGet('status', [], ['Authorization' => 'Bearer geheim-123'])->assertOk()->assertJsonPath('token_required', true);
    }

    public function test_request_bodies_are_not_trimmed(): void
    {
        $this->writeSpec('a.md', 'alt');

        $this->apiSend('PUT', 'spec', [
            'path' => 'a.md',
            'content' => "\n  Zeile mit Leerzeichen am Ende  \n\n",
            'base_etag' => hash('sha256', 'alt'),
        ])->assertOk();

        self::assertSame("\n  Zeile mit Leerzeichen am Ende  \n\n", file_get_contents($this->specsDir.'/a.md'));
    }
}
