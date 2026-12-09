<?php

namespace Tests\Feature;

use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    public function test_tunnel_preserves_https_and_the_original_host_on_redirects(): void
    {
        config(['trustedproxy.proxies' => '192.0.2.10']);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->get('http://resqhub.example/admin/dashboard', [
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'forwarded.example',
            ])
            ->assertRedirect('https://resqhub.example/login');
    }

    public function test_direct_request_cannot_override_its_scheme(): void
    {
        config(['trustedproxy.proxies' => '192.0.2.10']);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.11'])
            ->get('http://resqhub.example/admin/dashboard', ['X-Forwarded-Proto' => 'https'])
            ->assertRedirect('http://resqhub.example/login');
    }
}
