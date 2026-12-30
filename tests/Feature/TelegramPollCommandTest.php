<?php

namespace Tests\Feature;

use App\Models\TelegramConnection;
use App\Models\TelegramLinkToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class TelegramPollCommandTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private const API = 'https://api.telegram.org/bot123456:TEST-BOT-TOKEN/';

    protected User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->operator = $this->makeUser('Operator');

        config([
            'telegram.enabled' => true,
            'telegram.bot_token' => '123456:TEST-BOT-TOKEN',
            'telegram.bot_username' => 'LaporINTestBot',
            // Polling harus bekerja tanpa secret webhook.
            'telegram.webhook_secret' => null,
        ]);

        Http::preventStrayRequests();
        Sleep::fake();
    }

    private function makeToken(User $user): string
    {
        $token = bin2hex(random_bytes(20));

        TelegramLinkToken::create([
            'id_user' => $user->id_user,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(10),
        ]);

        return $token;
    }

    private function update(int $id, string $text, int $chatId = 555001, string $type = 'private'): array
    {
        return [
            'update_id' => $id,
            'message' => [
                'message_id' => $id,
                'from' => ['id' => $chatId, 'username' => 'tester'],
                'chat' => ['id' => $chatId, 'type' => $type],
                'text' => $text,
            ],
        ];
    }

    private function ok(mixed $result)
    {
        return Http::response(['ok' => true, 'result' => $result]);
    }

    private function error(int $status, string $description)
    {
        return Http::response([
            'ok' => false,
            'error_code' => $status,
            'description' => $description,
        ], $status);
    }

    public function test_once_links_account_and_confirms_processed_updates(): void
    {
        $token = $this->makeToken($this->operator);

        Http::fake([
            self::API . 'getWebhookInfo' => $this->ok(['url' => '']),
            self::API . 'getUpdates' => Http::sequence()
                ->push(['ok' => true, 'result' => [
                    $this->update(41, 'halo'),
                    $this->update(42, '/start ' . $token),
                ]])
                ->push(['ok' => true, 'result' => []]),
        ]);

        $this->artisan('telegram:poll', ['--once' => true])->assertSuccessful();

        $this->assertDatabaseHas('telegram_connections', [
            'id_user' => $this->operator->id_user,
            'chat_id' => '555001',
            'username' => 'tester',
        ]);
        $this->assertNotNull(TelegramLinkToken::first()->used_at);

        // Tanpa konfirmasi, Telegram mengirim ulang pesan yang sama.
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/getUpdates')
            && ($r['offset'] ?? null) === 43);
    }

    public function test_group_chat_and_reused_token_are_not_linked(): void
    {
        $token = $this->makeToken($this->operator);

        Http::fake([
            self::API . 'getWebhookInfo' => $this->ok(['url' => '']),
            self::API . 'getUpdates' => Http::sequence()
                ->push(['ok' => true, 'result' => [
                    $this->update(1, '/start ' . $token, 700, 'group'),
                    $this->update(2, '/start ' . $token, 701),
                    $this->update(3, '/start ' . $token, 702),
                ]])
                ->push(['ok' => true, 'result' => []]),
        ]);

        $this->artisan('telegram:poll', ['--once' => true])->assertSuccessful();

        $this->assertSame(['701'], TelegramConnection::pluck('chat_id')->map(fn ($id) => (string) $id)->all());
    }

    public function test_active_webhook_is_kept_unless_removal_is_requested(): void
    {
        Http::fake([
            self::API . 'getWebhookInfo' => $this->ok(['url' => 'https://example.test/telegram/webhook']),
            self::API . 'deleteWebhook' => $this->ok(true),
            self::API . 'getUpdates' => $this->ok([]),
        ]);

        $this->artisan('telegram:poll', ['--once' => true])
            ->expectsOutputToContain('--delete-webhook')
            ->assertFailed();
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/deleteWebhook')
            || str_ends_with($r->url(), '/getUpdates'));

        $this->artisan('telegram:poll', ['--once' => true, '--delete-webhook' => true])
            ->assertSuccessful();
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/deleteWebhook')
            && $r['drop_pending_updates'] === false);
    }

    public function test_temporary_error_is_retried_and_conflict_stops_the_command(): void
    {
        Http::fake([
            self::API . 'getWebhookInfo' => $this->ok(['url' => '']),
            self::API . 'getUpdates' => Http::sequence()
                ->push(['ok' => false, 'error_code' => 502, 'description' => 'Bad Gateway'], 502)
                ->push(['ok' => true, 'result' => []])
                ->push(['ok' => false, 'error_code' => 409, 'description' => 'Conflict'], 409),
        ]);

        $this->artisan('telegram:poll')->assertFailed();

        Sleep::assertSleptTimes(1);
        Http::assertSentCount(4);
    }

    public function test_invalid_token_or_disabled_telegram_fails_without_polling(): void
    {
        Http::fake([
            self::API . 'getWebhookInfo' => $this->error(401, 'Unauthorized'),
        ]);

        $this->artisan('telegram:poll')->assertFailed();
        Http::assertSentCount(1);

        config(['telegram.enabled' => false]);
        $this->artisan('telegram:poll')->assertFailed();
        Http::assertSentCount(1);
    }
}
