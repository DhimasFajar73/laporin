<?php

namespace Tests\Feature;

use Tests\TestCase;

class HttpsLokalTest extends TestCase
{
    public function test_tautan_memakai_https_lewat_proxy_di_komputer_yang_sama(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('http://pabrik.test/scan', ['X-Forwarded-Proto' => 'https'])
            ->assertRedirect('https://pabrik.test/login');
    }

    public function test_kiriman_dari_luar_tidak_bisa_mengaku_sebagai_proxy(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->get('http://pabrik.test/scan', ['X-Forwarded-Host' => 'jahat.test', 'X-Forwarded-For' => '10.0.0.1']);

        $this->assertSame('203.0.113.9', request()->ip());
        $this->assertSame('pabrik.test', request()->getHost());
    }

    public function test_proxy_hosting_dipercaya_bila_diatur(): void
    {
        // TRUSTED_PROXIES=* di hosting yang selalu memakai proxy.
        config(['trustedproxy.proxies' => '*']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.1.2.3'])
            ->get('http://pabrik.test/scan', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.9'])
            ->assertRedirect('https://pabrik.test/login');

        $this->assertSame('203.0.113.9', request()->ip());
        $this->assertTrue(request()->isSecure());
    }

    public function test_perintah_ditolak_di_luar_komputer_pengembangan(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('https:lokal')->assertFailed();
    }
}
