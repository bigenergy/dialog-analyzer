<?php

namespace Tests\Unit;

use App\Providers\AppServiceProvider;
use PHPUnit\Framework\TestCase;

class TrustedProxiesTest extends TestCase
{
    public function test_parses_trusted_proxies_setting(): void
    {
        $this->assertNull(AppServiceProvider::trustedProxies(null));
        $this->assertNull(AppServiceProvider::trustedProxies('  '));
        $this->assertSame('*', AppServiceProvider::trustedProxies(' * '));
        $this->assertSame(['127.0.0.1', '172.16.0.0/12'], AppServiceProvider::trustedProxies('127.0.0.1, 172.16.0.0/12,'));
    }
}
