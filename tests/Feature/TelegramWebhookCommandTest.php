<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramWebhookCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'https://laporin.example.test/',
            'telegram.enabled' => true,
            'telegram.bot_token' => '123456:TOKEN-UJI',
            'telegram.bot_username' => 'laporin_uji_bot',
            'telegram.webhook_secret' => 'kunci_Uji-1',
        ]);
        Http::preventStrayRequests();
    }

    private function balas(mixed $hasil, int $status = 200, bool $ok = true): void
    {
        Http::fake(['api.telegram.org/*' => Http::response($ok ? ['ok' => true, 'result' => $hasil] : ['ok' => false, 'description' => $hasil], $status)]);
    }

    public function test_memasang_webhook_ke_app_url_dengan_kunci_rahasia(): void
    {
        $this->balas(true);

        $this->artisan('telegram:webhook')
            ->expectsOutputToContain('https://laporin.example.test/telegram/webhook')
            ->doesntExpectOutputToContain('kunci_Uji-1')
            ->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/setWebhook')
            && $r['url'] === 'https://laporin.example.test/telegram/webhook'
            && $r['secret_token'] === 'kunci_Uji-1'
            && $r['allowed_updates'] === ['message']);
    }

    public function test_ditolak_bila_pengaturan_belum_lengkap(): void
    {
        Http::fake();

        foreach ([
            ['telegram.enabled' => false],
            ['telegram.webhook_secret' => null],
            ['telegram.webhook_secret' => 'ada spasi'],
            ['app.url' => 'http://192.168.1.8:8000'],
        ] as $ubah) {
            $semula = array_map(fn ($k) => config($k), array_combine(array_keys($ubah), array_keys($ubah)));
            config($ubah);
            $this->artisan('telegram:webhook')->assertFailed();
            config($semula);
        }

        Http::assertNothingSent();
    }

    public function test_kegagalan_dari_telegram_dilaporkan_tanpa_token(): void
    {
        $this->balas('Unauthorized', 401, false);

        $this->artisan('telegram:webhook')
            ->expectsOutputToContain('Unauthorized')
            ->doesntExpectOutputToContain('TOKEN-UJI')
            ->assertFailed();
    }

    public function test_status_hanya_membaca(): void
    {
        $this->balas(['url' => 'https://laporin.example.test/telegram/webhook', 'pending_update_count' => 2, 'last_error_date' => 1798600000, 'last_error_message' => 'Wrong response: 403']);

        $this->artisan('telegram:webhook', ['--status' => true])
            ->expectsOutputToContain('Pesan menunggu: 2')
            ->expectsOutputToContain('Wrong response: 403')
            ->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/getWebhookInfo'));
    }

    public function test_menghapus_webhook(): void
    {
        $this->balas(true);

        $this->artisan('telegram:webhook', ['--delete' => true])->assertSuccessful();

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/deleteWebhook'));
    }
}
