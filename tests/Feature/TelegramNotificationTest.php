<?php

namespace Tests\Feature;

use App\Jobs\SendTelegramNotificationJob;
use App\Models\LaporanKerusakan;
use App\Models\NotificationDeliveryLog;
use App\Models\TelegramConnection;
use App\Models\TelegramLinkToken;
use App\Models\User;
use App\Services\Notifications\LaporanNotifier;
use App\Services\Notifications\TelegramBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class TelegramNotificationTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $operator;

    protected User $leader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();

        $this->operator = $this->makeUser('Operator');
        $this->leader = $this->makeUser('Leader Area');

        $this->placeOperator($this->operator, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
        $this->placeLeader($this->leader, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        config(['notifications.dispatch_after_commit' => false]);

        Http::preventStrayRequests();
    }

    protected function configureTelegram(array $overrides = []): void
    {
        config(array_merge([
            'telegram.enabled' => true,
            'telegram.bot_token' => '123456:TEST-BOT-TOKEN',
            'telegram.bot_username' => 'LaporINTestBot',
            'telegram.webhook_secret' => 'test-webhook-secret',
            'telegram.link_ttl_minutes' => 10,
            'telegram.timeout' => 5,
            'telegram.queue' => 'default',
        ], $overrides));
    }

    protected function connect(User $user, string $chatId, ?string $username = null): TelegramConnection
    {
        return TelegramConnection::create([
            'id_user' => $user->id_user,
            'chat_id' => $chatId,
            'username' => $username,
            'connected_at' => now(),
        ]);
    }

    protected function fakeTelegramSuccess(int $messageId = 1001): void
    {
        Http::fake([
            'https://api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response([
                'ok' => true,
                'result' => ['message_id' => $messageId],
            ], 200),
        ]);
    }

    protected function webhookPayload(string $text, string|int $chatId = 987654321, string $chatType = 'private'): array
    {
        return [
            'update_id' => 1,
            'message' => [
                'message_id' => 10,
                'from' => ['id' => $chatId, 'username' => 'tester'],
                'chat' => ['id' => $chatId, 'type' => $chatType],
                'text' => $text,
            ],
        ];
    }

    protected function extractTokenFromDeepLink(string $url): string
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return (string) ($query['start'] ?? '');
    }

    public function test_authenticated_user_generates_hashed_single_use_deep_link_and_guest_cannot(): void
    {
        $this->configureTelegram();

        $response = $this->actingAs($this->leader)
            ->from(route('profile.edit'))
            ->post(route('profile.telegram.link'));

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('telegram_link_url');

        $url = (string) session('telegram_link_url');
        $this->assertStringStartsWith('https://t.me/LaporINTestBot?start=', $url);

        $token = $this->extractTokenFromDeepLink($url);
        $this->assertNotSame('', $token);

        $row = TelegramLinkToken::firstOrFail();
        $this->assertSame($this->leader->id_user, $row->id_user);
        $this->assertSame(hash('sha256', $token), $row->token_hash);
        $this->assertNotSame($token, $row->token_hash);
        $this->assertNull($row->used_at);
        $this->assertTrue($row->expires_at->between(now()->addMinutes(9), now()->addMinutes(11)));

        // Tautan baru membatalkan token lama yang belum dipakai.
        $second = $this->actingAs($this->leader)->post(route('profile.telegram.link'));
        $secondToken = $this->extractTokenFromDeepLink((string) session('telegram_link_url'));
        $this->assertNotSame($token, $secondToken);
        $this->assertSame(1, TelegramLinkToken::where('id_user', $this->leader->id_user)->count());
        $this->assertDatabaseHas('telegram_link_tokens', [
            'id_user' => $this->leader->id_user,
            'token_hash' => hash('sha256', $secondToken),
        ]);
        $this->assertDatabaseMissing('telegram_link_tokens', [
            'token_hash' => hash('sha256', $token),
        ]);

        auth()->logout();

        $this->post(route('profile.telegram.link'))->assertRedirect(route('login'));
        $this->assertSame(1, TelegramLinkToken::count());
    }

    public function test_disabled_telegram_config_does_not_create_link_token(): void
    {
        config(['telegram.enabled' => false]);

        $this->actingAs($this->leader)
            ->from(route('profile.edit'))
            ->post(route('profile.telegram.link'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('warning');

        $this->assertSame(0, TelegramLinkToken::count());
    }

    public function test_webhook_rejects_invalid_secret_and_ignores_non_private_or_non_start_updates(): void
    {
        $this->configureTelegram();

        $token = bin2hex(random_bytes(20));
        TelegramLinkToken::create([
            'id_user' => $this->leader->id_user,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(10),
        ]);

        $payload = $this->webhookPayload('/start ' . $token);

        // Header secret wajib.
        $this->postJson(route('telegram.webhook'), $payload)->assertStatus(403);
        $this->postJson(route('telegram.webhook'), $payload, [
            'X-Telegram-Bot-Api-Secret-Token' => 'salah',
        ])->assertStatus(403);

        $headers = ['X-Telegram-Bot-Api-Secret-Token' => 'test-webhook-secret'];

        // Grup bukan chat pribadi.
        $this->postJson(route('telegram.webhook'), [
            'message' => [
                'chat' => ['id' => -100123, 'type' => 'group'],
                'text' => '/start ' . $token,
            ],
        ], $headers)->assertOk();

        // Bukan command /start token.
        $this->postJson(route('telegram.webhook'), $this->webhookPayload('halo'), $headers)->assertOk();
        $this->postJson(route('telegram.webhook'), $this->webhookPayload('/start'), $headers)->assertOk();

        $this->assertSame(0, TelegramConnection::count());
        $this->assertNull(TelegramLinkToken::firstOrFail()->used_at);

        // Saat disabled webhook ditolak.
        config(['telegram.enabled' => false]);
        $this->postJson(route('telegram.webhook'), $payload, $headers)->assertStatus(403);
    }

    public function test_webhook_links_token_once_and_rejects_reused_expired_or_unknown_tokens(): void
    {
        $this->configureTelegram();

        $headers = ['X-Telegram-Bot-Api-Secret-Token' => 'test-webhook-secret'];
        $token = bin2hex(random_bytes(20));

        TelegramLinkToken::create([
            'id_user' => $this->leader->id_user,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->postJson(route('telegram.webhook'), $this->webhookPayload('/start ' . $token, 555001), $headers)
            ->assertOk();

        $connection = TelegramConnection::where('id_user', $this->leader->id_user)->firstOrFail();
        $this->assertSame('555001', $connection->chat_id);
        $this->assertSame('tester', $connection->username);

        $tokenRow = TelegramLinkToken::firstOrFail();
        $this->assertNotNull($tokenRow->used_at);
        $this->assertSame('555001', $tokenRow->used_chat_id);

        // Token yang sama tidak boleh dipakai ulang untuk chat lain.
        $this->postJson(route('telegram.webhook'), $this->webhookPayload('/start ' . $token, 555002), $headers)
            ->assertOk();
        $this->assertSame(1, TelegramConnection::count());
        $this->assertSame('555001', $connection->fresh()->chat_id);

        // Token kedaluwarsa, token tidak dikenal, dan token milik user lain tidak menautkan.
        $expiredToken = bin2hex(random_bytes(20));
        TelegramLinkToken::create([
            'id_user' => $this->leader->id_user,
            'token_hash' => hash('sha256', $expiredToken),
            'expires_at' => now()->subMinute(),
        ]);

        $this->postJson(route('telegram.webhook'), $this->webhookPayload('/start ' . $expiredToken, 555003), $headers)
            ->assertOk();
        $this->postJson(route('telegram.webhook'), $this->webhookPayload('/start ' . bin2hex(random_bytes(20)), 555004), $headers)
            ->assertOk();

        $this->assertSame(1, TelegramConnection::count());
        $this->assertSame('555001', $connection->fresh()->chat_id);
        $this->assertNull(TelegramLinkToken::where('token_hash', hash('sha256', $expiredToken))->firstOrFail()->used_at);
    }

    public function test_one_chat_cannot_link_multiple_accounts_and_relink_replaces_own_chat(): void
    {
        $this->configureTelegram();

        $otherUser = $this->makeUser('Leader Area');
        $headers = ['X-Telegram-Bot-Api-Secret-Token' => 'test-webhook-secret'];

        $this->connect($this->leader, '777001', 'pemilik_awal');

        $otherToken = bin2hex(random_bytes(20));
        TelegramLinkToken::create([
            'id_user' => $otherUser->id_user,
            'token_hash' => hash('sha256', $otherToken),
            'expires_at' => now()->addMinutes(10),
        ]);

        // Chat sudah tertaut ke akun lain: harus ditolak tanpa memindahkan kepemilikan.
        $this->postJson(route('telegram.webhook'), $this->webhookPayload('/start ' . $otherToken, 777001), $headers)
            ->assertOk();

        $this->assertSame(0, TelegramConnection::where('id_user', $otherUser->id_user)->count());
        $this->assertSame($this->leader->id_user, TelegramConnection::where('chat_id', '777001')->firstOrFail()->id_user);
        $this->assertNull(TelegramLinkToken::where('token_hash', hash('sha256', $otherToken))->firstOrFail()->used_at);

        // Pemilik yang sama dapat mengganti chat dengan token baru.
        $newToken = bin2hex(random_bytes(20));
        TelegramLinkToken::create([
            'id_user' => $this->leader->id_user,
            'token_hash' => hash('sha256', $newToken),
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->postJson(route('telegram.webhook'), $this->webhookPayload('/start ' . $newToken, 777002, 'private'), $headers)
            ->assertOk();

        $this->assertSame(1, TelegramConnection::where('id_user', $this->leader->id_user)->count());
        $this->assertSame('777002', TelegramConnection::where('id_user', $this->leader->id_user)->firstOrFail()->chat_id);
        $this->assertSame(0, TelegramConnection::where('chat_id', '777001')->count());
    }

    public function test_disconnect_removes_connection_and_stops_future_telegram_delivery(): void
    {
        $this->configureTelegram();
        $this->fakeTelegramSuccess();
        $this->connect($this->leader, '888001');
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        $this->actingAs($this->leader)
            ->from(route('profile.edit'))
            ->delete(route('profile.telegram.disconnect'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $this->assertSame(0, TelegramConnection::count());

        app(LaporanNotifier::class)->notify(
            $this->leader,
            $laporan,
            'Laporan baru masuk: ' . $laporan->nomor_tiket,
            'created:' . $laporan->id_laporan_kerusakan
        );

        $this->assertSame(0, NotificationDeliveryLog::where('channel', 'telegram')->count());
        Http::assertNothingSent();
        $this->assertSame(1, $this->leader->notifications()->count());

        // Job yang terlanjur masuk antrean sebelum disconnect harus skip.
        $log = NotificationDeliveryLog::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->leader->id_user,
            'channel' => 'telegram',
            'event_key' => 'created:old',
            'destination' => '888001',
            'idempotency_key' => hash('sha256', 'old-log'),
            'message' => 'Pesan lama',
            'status' => 'pending',
        ]);

        (new SendTelegramNotificationJob($log->id))->handle(app(TelegramBotService::class));

        $this->assertSame('skipped', $log->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_formatted_message_contains_required_summary_and_detail_link_without_sensitive_data(): void
    {
        $this->configureTelegram();

        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'nomor_tiket' => 'LPN-TG-001',
            'status_laporan' => 'disetujui_leader',
            'deskripsi_kerusakan' => 'RAHASIA-DESKRIPSI-KERUSAKAN-LENGKAP',
        ]);
        $laporan->load('user');

        $service = app(TelegramBotService::class);
        $formatted = $service->formatReportMessage(
            $laporan,
            'Laporan baru masuk: LPN-TG-001 dari Operator.',
            'created:' . $laporan->id_laporan_kerusakan
        );

        $text = $formatted['text'];
        $url = route('notifications.laporan', $laporan->id_laporan_kerusakan);

        $this->assertStringContainsString('LaporIN', $text);
        $this->assertStringContainsString('Aktivitas: Laporan baru', $text);
        $this->assertStringContainsString('Tiket: LPN-TG-001', $text);
        $this->assertStringContainsString('Status: ' . $laporan->statusLabel(), $text);
        $this->assertStringContainsString('Laporan baru masuk: LPN-TG-001 dari Operator.', $text);
        $this->assertStringContainsString('Lihat detail: ' . $url, $text);
        $this->assertSame($url, $formatted['url']);
        $this->assertStringNotContainsString('RAHASIA-DESKRIPSI-KERUSAKAN-LENGKAP', $text);
        $this->assertStringNotContainsString((string) $this->operator->email, $text);
        $this->assertStringNotContainsString((string) $this->operator->nomor_telepon, $text);
        $this->assertStringNotContainsString('TEST-BOT-TOKEN', $text);
    }

    public function test_successful_delivery_is_logged_once_and_idempotent_per_event_and_destination(): void
    {
        $this->configureTelegram();
        $this->fakeTelegramSuccess(4321);
        $this->connect($this->leader, '999001');
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        $eventKey = 'created:' . $laporan->id_laporan_kerusakan;
        $message = 'Laporan baru masuk: ' . $laporan->nomor_tiket;

        app(LaporanNotifier::class)->notify($this->leader, $laporan, $message, $eventKey);
        app(LaporanNotifier::class)->notify($this->leader, $laporan, 'Teks berbeda dengan event sama.', $eventKey);

        $logs = NotificationDeliveryLog::where('channel', 'telegram')->get();
        $this->assertCount(1, $logs);

        $log = $logs->first();
        $this->assertSame($this->leader->id_user, $log->id_user);
        $this->assertSame('999001', $log->destination);
        $this->assertSame('sent', $log->status);
        $this->assertSame(1, $log->attempts);
        $this->assertNotNull($log->sent_at);
        $this->assertNull($log->last_error);
        $this->assertStringNotContainsString('TEST-BOT-TOKEN', json_encode($log->toArray()));

        Http::assertSentCount(1);
        Http::assertSent(function ($request) use ($laporan) {
            $data = $request->data();

            return $request->url() === 'https://api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage'
                && (string) ($data['chat_id'] ?? '') === '999001'
                && str_contains((string) ($data['text'] ?? ''), $laporan->nomor_tiket)
                && ($data['reply_markup']['inline_keyboard'][0][0]['url'] ?? null)
                    === route('notifications.laporan', $laporan->id_laporan_kerusakan);
        });
    }

    public function test_http_429_respects_retry_after_and_fails_after_bounded_attempts(): void
    {
        $this->configureTelegram();
        $this->connect($this->leader, '999002');
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        Http::fake([
            'https://api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response([
                'ok' => false,
                'error_code' => 429,
                'description' => 'Too Many Requests: retry after 30',
                'parameters' => ['retry_after' => 30],
            ], 429),
        ]);

        $service = app(TelegramBotService::class);
        $direct = $service->sendMessage('999002', 'uji');
        $this->assertSame('rate_limited', $direct['status']);
        $this->assertSame(30, $direct['retry_after']);
        $this->assertTrue($direct['retryable']);

        $log = NotificationDeliveryLog::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->leader->id_user,
            'channel' => 'telegram',
            'event_key' => 'created:rate-limit',
            'destination' => '999002',
            'idempotency_key' => hash('sha256', 'rate-limit-test'),
            'message' => 'Pesan uji 429',
            'status' => 'pending',
        ]);

        $job = new SendTelegramNotificationJob($log->id);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $job->handle($service);
            $fresh = $log->fresh();

            $this->assertSame($attempt, $fresh->attempts);
            $this->assertStringContainsString('Retry setelah 30 detik', (string) $fresh->last_error);
            $this->assertNull($fresh->sent_at);

            if ($attempt < 5) {
                $this->assertSame('pending', $fresh->status);
            } else {
                $this->assertSame('failed', $fresh->status);
            }
        }
    }

    public function test_http_403_blocked_bot_is_terminal_and_token_never_leaks_in_error(): void
    {
        $this->configureTelegram();
        $this->connect($this->leader, '999003');
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        Http::fake([
            'https://api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response([
                'ok' => false,
                'error_code' => 403,
                'description' => 'Forbidden: bot was blocked by the user',
            ], 403),
        ]);

        $service = app(TelegramBotService::class);
        $result = $service->sendMessage('999003', 'uji');
        $this->assertSame('blocked', $result['status']);
        $this->assertFalse($result['retryable']);
        $this->assertStringNotContainsString('TEST-BOT-TOKEN', (string) $result['error']);

        $log = NotificationDeliveryLog::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->leader->id_user,
            'channel' => 'telegram',
            'event_key' => 'created:blocked',
            'destination' => '999003',
            'idempotency_key' => hash('sha256', 'blocked-test'),
            'message' => 'Pesan uji 403',
            'status' => 'pending',
        ]);

        (new SendTelegramNotificationJob($log->id))->handle($service);

        $this->assertSame('failed', $log->fresh()->status);
        $this->assertSame(1, $log->fresh()->attempts);
        $this->assertStringContainsString('blocked', (string) $log->fresh()->last_error);
        $this->assertNull($log->fresh()->sent_at);
        $this->assertStringNotContainsString('TEST-BOT-TOKEN', (string) $log->fresh()->last_error);
        Http::assertSentCount(2);
    }

    public function test_http_400_invalid_endpoint_or_chat_is_not_retried_and_missing_connection_skips(): void
    {
        $this->configureTelegram();
        $this->connect($this->leader, '999004');
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        Http::fake([
            'https://api.telegram.org/bot123456:TEST-BOT-TOKEN/sendMessage' => Http::response([
                'ok' => false,
                'error_code' => 400,
                'description' => 'Bad Request: chat not found',
            ], 400),
        ]);

        $service = app(TelegramBotService::class);
        $invalidChat = $service->sendMessage('bukan-chat-id', 'uji');
        $this->assertSame('failed', $invalidChat['status']);
        $this->assertFalse($invalidChat['retryable']);

        $log = NotificationDeliveryLog::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->leader->id_user,
            'channel' => 'telegram',
            'event_key' => 'created:bad-request',
            'destination' => '999004',
            'idempotency_key' => hash('sha256', 'bad-request-test'),
            'message' => 'Pesan uji 400',
            'status' => 'pending',
        ]);

        (new SendTelegramNotificationJob($log->id))->handle($service);

        $this->assertSame('failed', $log->fresh()->status);
        $this->assertSame(1, $log->fresh()->attempts);
        Http::assertSentCount(1);
    }

    public function test_one_recipient_failure_does_not_block_other_recipients_or_report_creation(): void
    {
        $this->configureTelegram();

        $secondLeader = $this->makeUser('Leader Area');
        $this->placeLeader($secondLeader, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        $this->connect($this->leader, '111001');
        $this->connect($secondLeader, '111002');

        Http::fake(function ($request) {
            $data = $request->data();
            $chatId = (string) ($data['chat_id'] ?? '');

            if ($chatId === '111001') {
                return Http::response([
                    'ok' => false,
                    'error_code' => 500,
                    'description' => 'Internal server error',
                ], 500);
            }

            return Http::response([
                'ok' => true,
                'result' => ['message_id' => 222],
            ], 200);
        });

        $this->actingAs($this->operator)
            ->post(route('laporan.store'), [
                'id_mesin' => $this->master['mesinA']->id_mesin,
                'produk' => 'Poros Engkol',
                'deskripsi_kerusakan' => 'Mesin mengeluarkan suara kasar saat beroperasi.',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertRedirect(route('laporan.index'))
            ->assertSessionHas('success');

        $laporan = LaporanKerusakan::firstOrFail();

        // Database notification tetap terkirim ke kedua leader.
        $this->assertSame(1, $this->leader->notifications()->count());
        $this->assertSame(1, $secondLeader->notifications()->count());

        $failedLog = NotificationDeliveryLog::where('channel', 'telegram')
            ->where('destination', '111001')->firstOrFail();
        $sentLog = NotificationDeliveryLog::where('channel', 'telegram')
            ->where('destination', '111002')->firstOrFail();

        $this->assertSame(1, $failedLog->attempts);
        $this->assertSame('failed', $failedLog->status);
        $this->assertStringContainsString('Internal server error', (string) $failedLog->last_error);
        $this->assertNotNull($failedLog->id_laporan_kerusakan);

        $this->assertSame('sent', $sentLog->status);
        $this->assertSame(1, $sentLog->attempts);
        $this->assertSame(1, LaporanKerusakan::count());
        Http::assertSentCount(2);
        $this->assertSame($laporan->id_laporan_kerusakan, $sentLog->id_laporan_kerusakan);
    }

    public function test_disabled_telegram_creates_no_delivery_log_or_http_request_even_when_connected(): void
    {
        config([
            'telegram.enabled' => false,
            'telegram.bot_token' => '123456:TEST-BOT-TOKEN',
            'telegram.bot_username' => 'LaporINTestBot',
            'telegram.webhook_secret' => 'test-webhook-secret',
        ]);

        $this->connect($this->leader, '999005');
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        app(LaporanNotifier::class)->notify(
            $this->leader,
            $laporan,
            'Laporan baru masuk: ' . $laporan->nomor_tiket,
            'created:' . $laporan->id_laporan_kerusakan
        );

        $this->assertSame(0, NotificationDeliveryLog::where('channel', 'telegram')->count());
        Http::assertNothingSent();
        $this->assertSame(1, $this->leader->notifications()->count());
    }
}
