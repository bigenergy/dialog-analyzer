<?php

namespace Tests\Feature;

use Illuminate\Http\Middleware\TrustProxies;
use Tests\TestCase;

class ProxyHeadersTest extends TestCase
{
    protected function tearDown(): void
    {
        TrustProxies::flushState();
        parent::tearDown();
    }

    public function test_https_from_trusted_proxy_is_respected(): void
    {
        TrustProxies::at('*');

        $this->get('/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'demo.example.com'])
            ->assertOk()
            ->assertSee('https://demo.example.com/build/', false);
    }

    public function test_forwarded_headers_are_ignored_without_trusted_proxies(): void
    {
        $this->get('/login', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'evil.example.com'])
            ->assertOk()
            ->assertDontSee('evil.example.com', false);
    }
}
