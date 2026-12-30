<?php

namespace Tests\Feature;

use App\Events\ChatUpdated;
use App\Jobs\SendChatPushJob;
use App\Models\User;
use App\Models\WebPushSubscription;
use App\Services\Notifications\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class ChatPushTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private User $operator;

    private User $leader;

    private int $chat;

    private object $push;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->operator = $this->makeUser('Operator');
        $this->leader = $this->makeUser('Leader Area');
        Event::fake([ChatUpdated::class]);
        Queue::fake();

        $this->push = new class extends WebPushService
        {
            public array $terkirim = [];

            public array $jawaban = ['status' => 'sent', 'status_code' => 201, 'error' => null, 'retryable' => false];

            public function isConfigured(): bool
            {
                return true;
            }

            public function send(WebPushSubscription $subscription, array $payload): array
            {
                $this->terkirim[] = $payload;

                return $this->jawaban;
            }
        };
        $this->app->instance(WebPushService::class, $this->push);

        $this->chat = $this->actingAs($this->operator)
            ->postJson('/pesan/percakapan', ['type' => 'personal', 'user_ids' => [$this->leader->id_user]])
            ->json('data.id');
    }

    private function perangkat(User $user): WebPushSubscription
    {
        $endpoint = 'https://push.example.test/' . uniqid();

        return WebPushSubscription::create([
            'id_user' => $user->id_user, 'endpoint' => $endpoint, 'endpoint_hash' => hash('sha256', $endpoint),
            'p256dh' => 'kunci-uji', 'auth' => 'auth-uji', 'content_encoding' => 'aes128gcm',
        ]);
    }

    private function tulis(User $dari, string $isi = 'Rahasia pabrik', ?int $chat = null): int
    {
        return $this->actingAs($dari)->postJson('/pesan/percakapan/' . ($chat ?? $this->chat) . '/pesan', ['isi' => $isi])->assertCreated()->json('data.id');
    }

    private function jalankan(WebPushSubscription $perangkat, ?int $chat = null): void
    {
        (new SendChatPushJob($chat ?? $this->chat, $perangkat->id))->handle($this->push);
    }

    public function test_message_schedules_push_for_other_participants_once_per_burst(): void
    {
        $milikLeader = $this->perangkat($this->leader);
        $this->perangkat($this->operator);
        $this->perangkat($this->makeUser('Teknisi'));

        $this->tulis($this->operator);
        $this->tulis($this->operator);

        Queue::assertPushed(SendChatPushJob::class, 1);
        Queue::assertPushed(SendChatPushJob::class, fn ($job) => $job->subscriptionId === $milikLeader->id && $job->delay === SendChatPushJob::JEDA);
    }

    public function test_push_names_the_sender_but_never_the_text(): void
    {
        $perangkat = $this->perangkat($this->leader);
        $this->tulis($this->operator);
        $this->jalankan($perangkat);
        $this->tulis($this->operator);
        $this->jalankan($perangkat);
        // Tidak ada pesan baru, misalnya job diulang.
        $this->jalankan($perangkat);

        [$satu, $dua] = $this->push->terkirim;
        $this->assertCount(2, $this->push->terkirim);
        $this->assertSame('Pesan baru dari ' . $this->operator->nama_user, $satu['title']);
        $this->assertSame('2 pesan baru dari ' . $this->operator->nama_user, $dua['title']);
        $this->assertStringNotContainsString('Rahasia', json_encode($this->push->terkirim));
        $this->assertSame($satu['tag'], $dua['tag']);
        $this->assertTrue($satu['renotify']);
        $this->assertFalse($dua['renotify']);
        $this->assertStringEndsWith('/pesan?c=' . $this->chat, $satu['url']);
    }

    public function test_typing_is_broadcast_to_others_only_and_never_stored_or_pushed(): void
    {
        $this->perangkat($this->leader);
        Event::fake([ChatUpdated::class]);

        $this->actingAs($this->operator)->postJson("/pesan/percakapan/{$this->chat}/mengetik")->assertNoContent();

        Event::assertDispatchedTimes(ChatUpdated::class, 1);
        Event::assertDispatched(ChatUpdated::class, fn ($event) => $event->aksi === 'typing'
            && $event->recipientIds === [(int) $this->leader->id_user]
            && $event->actorName === $this->operator->nama_user
            && $event->preview === null);
        Queue::assertNotPushed(SendChatPushJob::class);
        $this->assertDatabaseCount('chat_messages', 0);

        $this->actingAs($this->makeUser('Teknisi'))->postJson("/pesan/percakapan/{$this->chat}/mengetik")->assertForbidden();
        Event::assertDispatchedTimes(ChatUpdated::class, 1);
    }

    public function test_group_push_uses_the_group_name(): void
    {
        $grup = $this->actingAs($this->operator)
            ->postJson('/pesan/percakapan', ['type' => 'group', 'name' => 'Tim Welding', 'user_ids' => [$this->leader->id_user]])->json('data.id');
        $this->tulis($this->operator, 'Halo', $grup);
        $this->jalankan($this->perangkat($this->leader), $grup);

        $this->assertSame('Pesan baru di Tim Welding', $this->push->terkirim[0]['title']);
    }

    public function test_read_cleared_or_removed_messages_are_not_pushed(): void
    {
        $perangkat = $this->perangkat($this->leader);

        $id = $this->tulis($this->operator);
        $this->actingAs($this->leader)->postJson("/pesan/percakapan/{$this->chat}/baca", ['up_to' => $id])->assertOk();
        $this->jalankan($perangkat);

        $this->tulis($this->operator);
        $this->actingAs($this->leader)->deleteJson("/pesan/percakapan/{$this->chat}")->assertOk();
        $this->jalankan($perangkat);

        $id = $this->tulis($this->operator);
        $this->actingAs($this->operator)->deleteJson("/pesan/pesan/{$id}")->assertOk();
        $this->jalankan($perangkat);

        $this->assertSame([], $this->push->terkirim);
    }

    public function test_muted_chat_is_silent_for_that_user_only(): void
    {
        $milikLeader = $this->perangkat($this->leader);
        $milikOperator = $this->perangkat($this->operator);

        // Dibisukan setelah pesan dijadwalkan pun tetap diam.
        $this->tulis($this->operator);
        $this->actingAs($this->leader)->putJson("/pesan/percakapan/{$this->chat}/bisu", ['bisukan' => true])->assertOk();
        $this->jalankan($milikLeader);
        $this->assertSame([], $this->push->terkirim);

        $this->getJson('/pesan/belum-dibaca')->assertJsonPath('total', 1)->assertJsonPath('bisu', [$this->chat]);
        $this->getJson('/pesan/percakapan')->assertJsonPath('data.0.dibisukan', true);
        $this->actingAs($this->operator)->getJson('/pesan/percakapan')->assertJsonPath('data.0.dibisukan', false);

        Queue::fake();
        $this->tulis($this->operator);
        Queue::assertNotPushed(SendChatPushJob::class);
        $this->tulis($this->leader);
        Queue::assertPushed(SendChatPushJob::class, fn ($job) => $job->subscriptionId === $milikOperator->id);

        $this->actingAs($this->leader)->putJson("/pesan/percakapan/{$this->chat}/bisu", ['bisukan' => false])->assertOk();
        $this->jalankan($milikLeader);
        $this->assertCount(1, $this->push->terkirim);
    }

    public function test_only_participants_can_mute(): void
    {
        $this->actingAs($this->makeUser('Teknisi'))->putJson("/pesan/percakapan/{$this->chat}/bisu", ['bisukan' => true])->assertForbidden();
    }

    public function test_expired_device_is_removed_and_temporary_failure_is_retried(): void
    {
        $perangkat = $this->perangkat($this->leader);
        $this->tulis($this->operator);

        $this->push->jawaban = ['status' => 'failed', 'status_code' => 503, 'error' => 'Sibuk', 'retryable' => true];
        try {
            $this->jalankan($perangkat);
            $this->fail('Seharusnya dicoba ulang.');
        } catch (RuntimeException $e) {
            $this->assertSame('Sibuk', $e->getMessage());
        }

        $this->push->jawaban = ['status' => 'expired', 'status_code' => 410, 'error' => 'Habis', 'retryable' => false];
        $this->jalankan($perangkat);
        $this->assertNull($perangkat->fresh());
    }

    public function test_inactive_user_gets_no_push(): void
    {
        $perangkat = $this->perangkat($this->leader);
        $this->tulis($this->operator);
        $this->leader->forceFill(['status_aktif' => false])->save();
        $this->jalankan($perangkat);

        $this->assertSame([], $this->push->terkirim);
    }
}
