<?php

namespace Tests\Feature;

use App\Jobs\SendWebPushNotificationJob;
use App\Models\LaporanKerusakan;
use App\Models\NotificationDeliveryLog;
use App\Models\User;
use App\Models\WebPushSubscription;
use App\Services\Notifications\LaporanNotifier;
use App\Services\Notifications\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class FakeWebPushService extends WebPushService
{
    public array $sent = [];

    public $responder = null;

    public function isConfigured(): bool
    {
        return true;
    }

    public function publicKey(): ?string
    {
        return 'BPublicVapidKeyForTestsOnly';
    }

    public function send(WebPushSubscription $subscription, array $payload): array
    {
        $this->sent[] = [
            'subscription_id' => $subscription->id,
            'endpoint' => $subscription->endpoint,
            'payload' => $payload,
        ];

        if ($this->responder) {
            return ($this->responder)($subscription, $payload);
        }

        return [
            'status' => 'sent',
            'status_code' => 201,
            'error' => null,
            'retryable' => false,
        ];
    }
}

class WebPushNotificationTest extends TestCase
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
    }

    protected function configureWebPush(array $overrides = []): void
    {
        config(array_merge([
            'webpush.enabled' => true,
            'webpush.vapid' => [
                'subject' => 'mailto:admin@example.test',
                'public_key' => 'BPublicRealVapidKeyForTests',
                'private_key' => 'PRIVATE-SECRET-VAPID-KEY',
            ],
            'webpush.timeout' => 5,
            'webpush.queue' => 'default',
            'webpush.ttl' => 3600,
            'webpush.urgency' => 'normal',
        ], $overrides));
    }

    protected function useFakeWebPush(): FakeWebPushService
    {
        $fake = new FakeWebPushService();
        $this->app->instance(WebPushService::class, $fake);

        return $fake;
    }

    protected function payload(string $device = 'a', array $overrides = []): array
    {
        return array_replace_recursive([
            'endpoint' => 'https://push.example.test/sub-' . $device,
            'keys' => [
                'p256dh' => str_repeat('p', 80),
                'auth' => str_repeat('a', 24),
            ],
            'contentEncoding' => 'aes128gcm',
        ], $overrides);
    }

    protected function makeSubscription(User $user, string $device, ?array $overrides = null): WebPushSubscription
    {
        $data = array_merge([
            'id_user' => $user->id_user,
            'endpoint' => 'https://push.example.test/sub-' . $device,
            'p256dh' => str_repeat('p', 80),
            'auth' => str_repeat('a', 24),
            'content_encoding' => 'aes128gcm',
        ], $overrides ?? []);

        $data['endpoint_hash'] = hash('sha256', $data['endpoint']);

        return WebPushSubscription::create($data);
    }

    public function test_vapid_configuration_gate_and_profile_never_exposes_private_key(): void
    {
        $realService = new WebPushService();

        config(['webpush.enabled' => false]);
        $this->assertFalse($realService->isConfigured());
        $this->assertNull($realService->publicKey());

        $this->configureWebPush(['webpush.vapid.private_key' => '']);
        $this->assertFalse($realService->isConfigured());
        $this->assertNull($realService->publicKey());

        $this->configureWebPush();
        $this->assertTrue($realService->isConfigured());
        $this->assertSame('BPublicRealVapidKeyForTests', $realService->publicKey());

        $this->actingAs($this->leader)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('BPublicRealVapidKeyForTests')
            ->assertSee('Aktifkan di Browser Ini')
            ->assertSee('data-webpush-enabled="1"', false)
            ->assertDontSee('PRIVATE-SECRET-VAPID-KEY')
            ->assertSee('notifikasi database di aplikasi tetap tersedia');

        config(['webpush.enabled' => false]);

        $this->actingAs($this->leader)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Aktifkan di Browser Ini')
            ->assertDontSee('PRIVATE-SECRET-VAPID-KEY')
            ->assertSee('Belum tersedia');
    }

    public function test_authenticated_subscription_is_tied_to_auth_user_and_ignores_frontend_user_id(): void
    {
        $other = $this->makeUser('Operator');

        $this->postJson(route('profile.webpush.store'), $this->payload())
            ->assertUnauthorized();
        $this->assertSame(0, WebPushSubscription::count());

        $response = $this->actingAs($this->leader)
            ->postJson(route('profile.webpush.store'), $this->payload('a', [
                'id_user' => $other->id_user,
            ]));

        $response->assertCreated()
            ->assertJson(['ok' => true, 'created' => true]);

        $subscription = WebPushSubscription::firstOrFail();
        $this->assertSame($this->leader->id_user, $subscription->id_user);
        $this->assertNotSame($other->id_user, $subscription->id_user);
        $this->assertSame(hash('sha256', 'https://push.example.test/sub-a'), $subscription->endpoint_hash);
        $this->assertSame(str_repeat('p', 80), $subscription->p256dh);
        $this->assertSame(str_repeat('a', 24), $subscription->auth);
    }

    public function test_subscription_validation_rejects_invalid_endpoint_and_keys(): void
    {
        $this->actingAs($this->leader)
            ->postJson(route('profile.webpush.store'), [
                'endpoint' => 'http://push.example.test/sub-a',
                'keys' => [
                    'p256dh' => 'bad key!',
                    'auth' => 'short',
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['endpoint', 'keys.p256dh', 'keys.auth']);

        $this->actingAs($this->leader)
            ->postJson(route('profile.webpush.store'), [
                'endpoint' => 'not-a-url',
                'keys' => [
                    'p256dh' => 'validkey12345678',
                    'auth' => 'validauth12345678',
                ],
                'contentEncoding' => 'unsupported',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['endpoint', 'contentEncoding']);

        $this->assertSame(0, WebPushSubscription::count());
    }

    public function test_multiple_devices_are_listed_and_duplicate_endpoint_is_upserted(): void
    {
        $this->configureWebPush();

        $this->actingAs($this->leader)
            ->postJson(route('profile.webpush.store'), $this->payload('a'))
            ->assertCreated();

        $this->actingAs($this->leader)
            ->postJson(route('profile.webpush.store'), $this->payload('b'))
            ->assertCreated();

        $this->assertSame(2, WebPushSubscription::count());

        // Endpoint sama milik user yang sama -> perbarui, bukan duplikat.
        $updatedKeys = str_repeat('q', 80);
        $response = $this->actingAs($this->leader)
            ->postJson(route('profile.webpush.store'), $this->payload('a', [
                'keys' => [
                    'p256dh' => $updatedKeys,
                    'auth' => str_repeat('z', 24),
                ],
                'contentEncoding' => 'aesgcm',
            ]));

        $response->assertOk()->assertJson(['ok' => true, 'created' => false]);
        $this->assertSame(2, WebPushSubscription::count());

        $sub = WebPushSubscription::where('endpoint_hash', hash('sha256', 'https://push.example.test/sub-a'))->firstOrFail();
        $this->assertSame($updatedKeys, $sub->p256dh);
        $this->assertSame('aesgcm', $sub->content_encoding);

        $list = $this->actingAs($this->leader)->getJson(route('profile.webpush.index'));
        $list->assertOk()->assertJsonCount(2, 'subscriptions');
        $this->assertArrayNotHasKey('endpoint', $list->json('subscriptions.0'));

        $this->actingAs($this->leader)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Perangkat #' . $sub->id);

        $other = $this->makeUser('Operator');

        $this->actingAs($other)
            ->postJson(route('profile.webpush.store'), $this->payload('a', [
                'keys' => [
                    'p256dh' => str_repeat('x', 80),
                    'auth' => str_repeat('y', 24),
                ],
            ]))
            ->assertForbidden();

        $this->assertSame($this->leader->id_user, $sub->fresh()->id_user);
        $this->assertSame($updatedKeys, $sub->fresh()->p256dh);
        $this->assertSame(2, WebPushSubscription::count());
    }

    public function test_deleting_a_device_is_scoped_to_owner_and_keeps_other_devices(): void
    {
        $subA = $this->makeSubscription($this->leader, 'a');
        $subB = $this->makeSubscription($this->leader, 'b');
        $other = $this->makeUser('Operator');

        $this->actingAs($other)
            ->deleteJson(route('profile.webpush.destroy', $subA->id))
            ->assertNotFound();

        $this->assertDatabaseHas('web_push_subscriptions', ['id' => $subA->id]);

        $this->actingAs($this->leader)
            ->deleteJson(route('profile.webpush.destroy', $subA->id))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('web_push_subscriptions', ['id' => $subA->id]);
        $this->assertDatabaseHas('web_push_subscriptions', ['id' => $subB->id]);
        $this->assertSame(1, WebPushSubscription::where('id_user', $this->leader->id_user)->count());
    }

    public function test_notification_fans_out_to_all_devices_once_per_event_key_with_safe_payload(): void
    {
        $this->configureWebPush();
        $fake = $this->useFakeWebPush();

        $subA = $this->makeSubscription($this->leader, 'a');
        $subB = $this->makeSubscription($this->leader, 'b');
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'deskripsi_kerusakan' => 'RAHASIA-DESKRIPSI-LENGKAP',
        ]);

        $eventKey = 'created:' . $laporan->id_laporan_kerusakan;
        $message = 'Laporan baru masuk: ' . $laporan->nomor_tiket;

        app(LaporanNotifier::class)->notify($this->leader, $laporan, $message, $eventKey);
        app(LaporanNotifier::class)->notify($this->leader, $laporan, 'Pesan lain event sama', $eventKey);

        $this->assertCount(2, $fake->sent);
        $this->assertSame(2, NotificationDeliveryLog::where('channel', 'webpush')->count());

        foreach (NotificationDeliveryLog::where('channel', 'webpush')->get() as $log) {
            $this->assertSame('sent', $log->status);
            $this->assertSame(1, $log->attempts);
            $this->assertNotNull($log->sent_at);
            $this->assertContains($log->destination, [(string) $subA->id, (string) $subB->id]);
            $this->assertStringNotContainsString('PRIVATE-SECRET-VAPID-KEY', json_encode($log->toArray()));
        }

        $payload = $fake->sent[0]['payload'];
        $this->assertSame(['title', 'body', 'url', 'icon', 'badge', 'tag'], array_keys($payload));
        $this->assertStringContainsString('LaporIN', $payload['title']);
        $this->assertSame($message, $payload['body']);
        $this->assertSame(route('notifications.laporan', $laporan->id_laporan_kerusakan), $payload['url']);
        $this->assertStringStartsWith('laporin-', $payload['tag']);

        $payloadJson = json_encode($payload);
        $this->assertStringNotContainsString('PRIVATE-SECRET-VAPID-KEY', $payloadJson);
        $this->assertStringNotContainsString('RAHASIA-DESKRIPSI-LENGKAP', $payloadJson);
        $this->assertStringNotContainsString((string) $this->operator->email, $payloadJson);
        $this->assertStringNotContainsString((string) $this->operator->nomor_telepon, $payloadJson);

        // Event baru mengirim lagi tepat satu kali per perangkat.
        app(LaporanNotifier::class)->notify($this->leader, $laporan, 'Laporan diverifikasi.', 'verifikasi_awal:5');
        $this->assertCount(4, $fake->sent);
        $this->assertSame(4, NotificationDeliveryLog::where('channel', 'webpush')->count());
    }

    public function test_expired_404_and_410_devices_are_removed_without_removing_valid_devices(): void
    {
        $this->configureWebPush();
        $fake = $this->useFakeWebPush();

        $sub404 = $this->makeSubscription($this->leader, 'a');
        $sub410 = $this->makeSubscription($this->leader, 'b');
        $subValid = $this->makeSubscription($this->leader, 'c');
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        $fake->responder = function (WebPushSubscription $subscription) {
            if ($subscription->endpoint === 'https://push.example.test/sub-a') {
                return [
                    'status' => 'expired',
                    'status_code' => 404,
                    'error' => 'Subscription Web Push sudah kedaluwarsa atau tidak valid.',
                    'retryable' => false,
                ];
            }

            if ($subscription->endpoint === 'https://push.example.test/sub-b') {
                return [
                    'status' => 'expired',
                    'status_code' => 410,
                    'error' => 'Subscription Web Push sudah kedaluwarsa atau tidak valid.',
                    'retryable' => false,
                ];
            }

            return [
                'status' => 'sent',
                'status_code' => 201,
                'error' => null,
                'retryable' => false,
            ];
        };

        app(LaporanNotifier::class)->notify(
            $this->leader,
            $laporan,
            'Laporan baru masuk: ' . $laporan->nomor_tiket,
            'created:' . $laporan->id_laporan_kerusakan
        );

        $this->assertDatabaseMissing('web_push_subscriptions', ['id' => $sub404->id]);
        $this->assertDatabaseMissing('web_push_subscriptions', ['id' => $sub410->id]);
        $this->assertDatabaseHas('web_push_subscriptions', ['id' => $subValid->id]);

        $failed404 = NotificationDeliveryLog::where('destination', (string) $sub404->id)->firstOrFail();
        $failed410 = NotificationDeliveryLog::where('destination', (string) $sub410->id)->firstOrFail();
        $sent = NotificationDeliveryLog::where('destination', (string) $subValid->id)->firstOrFail();

        $this->assertSame('failed', $failed404->status);
        $this->assertStringContainsString('404', (string) $failed404->last_error);
        $this->assertSame('failed', $failed410->status);
        $this->assertStringContainsString('410', (string) $failed410->last_error);
        $this->assertSame('sent', $sent->status);
        $this->assertSame(1, $sent->attempts);

        $fake->sent = [];
        app(LaporanNotifier::class)->notify(
            $this->leader,
            $laporan,
            'Laporan diverifikasi.',
            'verifikasi_awal:99'
        );

        $this->assertCount(1, $fake->sent);
        $this->assertSame($subValid->id, $fake->sent[0]['subscription_id']);
        $this->assertSame(1, WebPushSubscription::where('id_user', $this->leader->id_user)->count());
    }

    public function test_one_device_failure_or_exception_does_not_block_other_devices_or_business_flow(): void
    {
        $this->configureWebPush();
        $fake = $this->useFakeWebPush();

        $subThrow = $this->makeSubscription($this->leader, 'a');
        $subFail = $this->makeSubscription($this->leader, 'b');
        $subOk = $this->makeSubscription($this->leader, 'c');
        $leader2 = $this->makeUser('Leader Area');
        $this->placeLeader($leader2, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
        $subLeader2 = $this->makeSubscription($leader2, 'd');

        $fake->responder = function (WebPushSubscription $subscription) {
            if ($subscription->endpoint === 'https://push.example.test/sub-a') {
                throw new RuntimeException('boom pada perangkat');
            }

            if ($subscription->endpoint === 'https://push.example.test/sub-b') {
                return [
                    'status' => 'failed',
                    'status_code' => 400,
                    'error' => 'Payload ditolak.',
                    'retryable' => false,
                ];
            }

            return [
                'status' => 'sent',
                'status_code' => 201,
                'error' => null,
                'retryable' => false,
            ];
        };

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
        $this->assertSame(1, LaporanKerusakan::count());

        $this->assertSame(1, $this->leader->notifications()->count());
        $this->assertSame(1, $leader2->notifications()->count());

        $throwLog = NotificationDeliveryLog::where('destination', (string) $subThrow->id)->firstOrFail();
        $failLog = NotificationDeliveryLog::where('destination', (string) $subFail->id)->firstOrFail();
        $okLog = NotificationDeliveryLog::where('destination', (string) $subOk->id)->firstOrFail();
        $leader2Log = NotificationDeliveryLog::where('destination', (string) $subLeader2->id)->firstOrFail();

        $this->assertSame('failed', $throwLog->status);
        $this->assertSame(1, $throwLog->attempts);
        $this->assertStringContainsString('boom pada perangkat', (string) $throwLog->last_error);

        $this->assertSame('failed', $failLog->status);
        $this->assertSame(1, $failLog->attempts);
        $this->assertStringContainsString('Payload ditolak', (string) $failLog->last_error);

        $this->assertSame('sent', $okLog->status);
        $this->assertSame('sent', $leader2Log->status);
        $this->assertSame($laporan->id_laporan_kerusakan, $okLog->id_laporan_kerusakan);
    }

    public function test_retryable_failure_retries_with_bounded_attempts_and_non_retryable_fails_once(): void
    {
        $this->configureWebPush();
        $fake = $this->useFakeWebPush();
        $sub = $this->makeSubscription($this->leader, 'a');
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        $log = NotificationDeliveryLog::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->leader->id_user,
            'channel' => 'webpush',
            'event_key' => 'created:retry',
            'destination' => (string) $sub->id,
            'idempotency_key' => hash('sha256', 'webpush-retry-test'),
            'message' => 'Pesan uji retry',
            'status' => 'pending',
        ]);

        $fake->responder = fn () => [
            'status' => 'failed',
            'status_code' => 503,
            'error' => 'Push service unavailable.',
            'retryable' => true,
        ];

        $job = new SendWebPushNotificationJob($log->id);

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            try {
                $job->handle($fake);
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('Push service unavailable', $e->getMessage());
            }

            $fresh = $log->fresh();
            $this->assertSame($attempt, $fresh->attempts);
            $this->assertStringContainsString('Push service unavailable', (string) $fresh->last_error);
            $this->assertSame($attempt < 4 ? 'pending' : 'failed', $fresh->status);
            $this->assertNull($fresh->sent_at);
        }

        $log2 = NotificationDeliveryLog::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->leader->id_user,
            'channel' => 'webpush',
            'event_key' => 'created:non-retryable',
            'destination' => (string) $sub->id,
            'idempotency_key' => hash('sha256', 'webpush-nonretry-test'),
            'message' => 'Pesan uji non-retry',
            'status' => 'pending',
        ]);

        $fake->responder = fn () => [
            'status' => 'failed',
            'status_code' => 400,
            'error' => 'Bad request.',
            'retryable' => false,
        ];

        (new SendWebPushNotificationJob($log2->id))->handle($fake);

        $this->assertSame('failed', $log2->fresh()->status);
        $this->assertSame(1, $log2->fresh()->attempts);
        $this->assertStringContainsString('Bad request', (string) $log2->fresh()->last_error);
    }

    public function test_missing_subscription_skips_and_processing_guard_prevents_duplicate_send(): void
    {
        $this->configureWebPush();
        $fake = $this->useFakeWebPush();
        $sub = $this->makeSubscription($this->leader, 'a');
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        $missingLog = NotificationDeliveryLog::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->leader->id_user,
            'channel' => 'webpush',
            'event_key' => 'created:missing',
            'destination' => '999999',
            'idempotency_key' => hash('sha256', 'webpush-missing'),
            'message' => 'Pesan uji missing',
            'status' => 'pending',
        ]);

        (new SendWebPushNotificationJob($missingLog->id))->handle($fake);
        $this->assertSame('skipped', $missingLog->fresh()->status);
        $this->assertCount(0, $fake->sent);

        $log = NotificationDeliveryLog::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->leader->id_user,
            'channel' => 'webpush',
            'event_key' => 'created:processing',
            'destination' => (string) $sub->id,
            'idempotency_key' => hash('sha256', 'webpush-processing'),
            'message' => 'Pesan uji processing',
            'status' => 'processing',
        ]);

        DB::table('notification_delivery_logs')
            ->where('id', $log->id)
            ->update(['updated_at' => now()]);

        $job = new SendWebPushNotificationJob($log->id);
        $job->handle($fake);

        $this->assertCount(0, $fake->sent);
        $this->assertSame(0, $log->fresh()->attempts);
        $this->assertSame('processing', $log->fresh()->status);

        DB::table('notification_delivery_logs')
            ->where('id', $log->id)
            ->update(['updated_at' => now()->subMinutes(10)]);

        $job->handle($fake);

        $this->assertCount(1, $fake->sent);
        $this->assertSame('sent', $log->fresh()->status);
        $this->assertSame(1, $log->fresh()->attempts);

        // Setelah sent, job berikutnya tidak mengirim ulang.
        $job->handle($fake);
        $this->assertCount(1, $fake->sent);
        $this->assertSame(1, $log->fresh()->attempts);
    }

    public function test_service_worker_and_client_require_direct_click_and_offer_database_fallback(): void
    {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertIsString($sw);
        $this->assertStringContainsString("addEventListener('push'", $sw);
        $this->assertStringContainsString("addEventListener('notificationclick'", $sw);
        $this->assertStringContainsString('showNotification', $sw);
        $this->assertStringContainsString('openWindow', $sw);
        $this->assertStringContainsString('self.location.origin', $sw);
        $this->assertStringNotContainsString('PRIVATE-SECRET', $sw);

        $appJs = file_get_contents(resource_path('js/app.js'));
        $this->assertIsString($appJs);
        $this->assertStringContainsString("'serviceWorker' in navigator", $appJs);
        $this->assertStringContainsString("'PushManager' in window", $appJs);
        $this->assertStringContainsString("'Notification' in window", $appJs);
        $this->assertStringContainsString("addEventListener('click'", $appJs);
        $this->assertSame(1, substr_count($appJs, 'Notification.requestPermission'));
        $this->assertGreaterThan(
            strpos($appJs, "addEventListener('click'"),
            strpos($appJs, 'Notification.requestPermission')
        );
        $this->assertStringContainsString("register('/sw.js', { scope: '/' })", $appJs);

        $profileBlade = file_get_contents(resource_path('views/profile/edit.blade.php'));
        $this->assertIsString($profileBlade);
        $this->assertStringNotContainsString('Notification.requestPermission', $profileBlade);
        $this->assertStringContainsString('notifikasi database di aplikasi tetap tersedia', $profileBlade);
        $this->assertStringContainsString('webpush-enable-btn', $profileBlade);
    }
}
