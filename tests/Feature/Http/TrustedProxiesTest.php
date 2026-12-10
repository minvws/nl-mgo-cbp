<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

use function config;

class TrustedProxiesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_test/ip', static fn (Request $request): string => (string) $request->ip());
    }

    public function testForwardedForIsIgnoredWhenNoProxiesAreTrusted(): void
    {
        config()->set('trustedproxy.proxies', null);

        $this->requestIp()->assertSee('10.0.0.1');
    }

    public function testForwardedForIsUsedWhenProxyIsTrusted(): void
    {
        config()->set('trustedproxy.proxies', '10.0.0.0/8');

        $this->requestIp()->assertSee('203.0.113.7');
    }

    private function requestIp(): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->get('/_test/ip', ['X-Forwarded-For' => '203.0.113.7']);
    }
}
