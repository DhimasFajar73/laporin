<?php

namespace Tests\Feature;

use App\Models\LaporanKerusakan;
use App\Models\NotificationDeliveryLog;
use App\Models\TelegramConnection;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use App\Models\WebPushSubscription;
use App\Models\WhatsAppNotification;
use App\Services\Laporan\RepairService;
use App\Services\Laporan\VerificationService;
use App\Services\Notifications\LaporanNotifier;
use App\Services\Notifications\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class NotificationChannelsRegressionTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $operator;

    protected User $leaderA;

    protected User $leaderB;

    protected User $teknisiA;

    protected User $teknisiB;

    protected User $inactiveTeknisi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();

        $this->operator = $this->makeUser('Operator');
        $this->leaderA = $this->makeUser('Leader Area');
        $this->leaderB = $this->makeUser('Leader Area');
        $this->teknisiA = $this->makeUser('Teknisi');
        $this->teknisiB = $this->makeUser('Teknisi');
        $this->inactiveTeknisi = $this->makeUser('Teknisi', ['status_aktif' => false]);

        $shift = $this->master['shift']->id_shift;
        $lineA = $this->master['lineA']->id_line_produksi;
        $lineB = $this->master['lineB']->id_line_produksi;

        $this->placeOperator($this->operator, $lineA, $shift);
        $this->placeLeader($this->leaderA, $lineA, $shift);
        $this->placeLeader($this->leaderB, $lineB, $shift);
        $this->placeTeknisi($this->teknisiA, $lineA, $shift);
        $this->placeTeknisi($this->teknisiB, $lineB, $shift);

        config(['notifications.dispatch_after_commit' => false]);
        Http::preventStrayRequests();
    }

    protected function configureAllExternalChannelsFailing(): void
    {
        config([
            'telegram.enabled' => true,
            'telegram.bot_token' => '123456:TEST-BOT-TOKEN',
            'telegram.bot_username' => 'LaporINTestBot',
            'telegram.webhook_secret' => 'test-webhook-secret',
            'telegram.timeout' => 5,
            'webpush.enabled' => true,
            'webpush.vapid' => [
                'subject' => 'mailto:admin@example.test',
                'public_key' => 'BPublicRegressionVapidKey',
                'private_key' => 'PRIVATE-REGRESSION-VAPID-KEY',
            ],
            'webpush.timeout' => 5,
            'services.whatsapp.enabled' => true,
            'services.whatsapp.provider' => 'fonnte',
            'services.whatsapp.endpoint' => 'https://wa.test/send',
            'services.whatsapp.token' => 'wa-secret-token',
            'services.whatsapp.sender' => '628111111111',
            'services.whatsapp.timeout' => 5,
            'services.whatsapp.queue' => 'default',
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'api.telegram.org')) {
                return Http::response([
                    'ok' => false,
                    'error_code' => 500,
                    'description' => 'Telegram down',
                ], 500);
            }

            return Http::response([
                'status' => false,
                'reason' => 'WhatsApp gateway down',
            ], 200);
        });

        $fakeWebPush = new class extends WebPushService {
            public function isConfigured(): bool
            {
                return true;
            }

            public function publicKey(): ?string
            {
                return 'BPublicRegressionVapidKey';
            }

            public function send(WebPushSubscription $subscription, array $payload): array
            {
                return [
                    'status' => 'failed',
                    'status_code' => 503,
                    'error' => 'Web Push gateway down',
                    'retryable' => false,
                ];
            }
        };

        $this->app->instance(WebPushService::class, $fakeWebPush);

        TelegramConnection::create([
            'id_user' => $this->leaderA->id_user,
            'chat_id' => '700001',
            'username' => 'leader_a',
            'connected_at' => now(),
        ]);

        WebPushSubscription::create([
            'id_user' => $this->leaderA->id_user,
            'endpoint_hash' => hash('sha256', 'https://push.example.test/leader-a'),
            'endpoint' => 'https://push.example.test/leader-a',
            'p256dh' => str_repeat('p', 80),
            'auth' => str_repeat('a', 24),
            'content_encoding' => 'aes128gcm',
        ]);
    }

    protected function createReportViaOperator(): LaporanKerusakan
    {
        $this->actingAs($this->operator)
            ->post(route('laporan.store'), [
                'id_mesin' => $this->master['mesinA']->id_mesin,
                'produk' => 'Poros Engkol',
                'deskripsi_kerusakan' => 'Mesin mengeluarkan suara kasar saat beroperasi.',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertRedirect(route('laporan.index'))
            ->assertSessionHas('success');

        return LaporanKerusakan::firstOrFail();
    }

    public function test_database_notifications_remain_primary_readable_and_not_duplicated_when_channels_fail(): void
    {
        $this->configureAllExternalChannelsFailing();

        $laporan = $this->createReportViaOperator();

        $this->assertSame(1, LaporanKerusakan::count());
        $this->assertSame(1, $this->leaderA->notifications()->count());

        $notification = $this->leaderA->notifications()->firstOrFail();
        $this->assertNull($notification->read_at);
        $this->assertSame($laporan->id_laporan_kerusakan, (int) ($notification->data['laporan_id'] ?? 0));
        $this->assertSame($laporan->nomor_tiket, $notification->data['nomor_tiket'] ?? null);
        $this->assertStringContainsString($laporan->nomor_tiket, (string) ($notification->data['pesan'] ?? ''));
        $this->assertSame(route('laporan.show', $laporan->id_laporan_kerusakan), $notification->data['url'] ?? null);

        // Kanal eksternal gagal, tetapi hanya satu log per kanal per penerima.
        $telegramLog = NotificationDeliveryLog::where('channel', 'telegram')
            ->where('id_user', $this->leaderA->id_user)
            ->firstOrFail();
        $webPushLog = NotificationDeliveryLog::where('channel', 'webpush')
            ->where('id_user', $this->leaderA->id_user)
            ->firstOrFail();

        $this->assertSame('failed', $telegramLog->status);
        $this->assertSame('failed', $webPushLog->status);
        $this->assertSame(1, NotificationDeliveryLog::where('channel', 'telegram')->count());
        $this->assertSame(1, NotificationDeliveryLog::where('channel', 'webpush')->count());
        $this->assertGreaterThanOrEqual(1, WhatsAppNotification::count());
        $this->assertStringNotContainsString('TEST-BOT-TOKEN', json_encode($telegramLog->toArray()));
        $this->assertStringNotContainsString('PRIVATE-REGRESSION-VAPID-KEY', json_encode($webPushLog->toArray()));

        // Riwayat notifikasi database tetap dapat dibaca.
        $this->actingAs($this->leaderA)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($laporan->nomor_tiket);

        $this->actingAs($this->leaderA)
            ->get(route('notifications.read', $notification->id))
            ->assertRedirect(route('laporan.show', $laporan->id_laporan_kerusakan));

        $this->assertNotNull($notification->fresh()->read_at);

        // Notifikasi baru tetap dibuat dan mark-all-read tetap bekerja.
        app(LaporanNotifier::class)->notify(
            $this->leaderA,
            $laporan,
            'Pembaruan kedua untuk ' . $laporan->nomor_tiket,
            'manual:2'
        );
        $this->assertSame(2, $this->leaderA->notifications()->count());
        $this->assertSame(1, $this->leaderA->unreadNotifications()->count());

        $this->actingAs($this->leaderA)
            ->post(route('notifications.mark-all-read'))
            ->assertRedirect();

        $this->assertSame(0, $this->leaderA->unreadNotifications()->count());
        $this->assertSame(2, $this->leaderA->notifications()->count());
    }

    public function test_business_flow_recipient_rules_and_transitions_survive_external_channel_failures(): void
    {
        $this->configureAllExternalChannelsFailing();

        $laporan = $this->createReportViaOperator();

        // Laporan baru: hanya leader yang aktif ditempatkan di line laporan.
        $this->assertSame(1, $this->leaderA->notifications()->count());
        $this->assertSame(0, $this->leaderB->notifications()->count());

        // Verifikasi awal disetujui: pelapor + seluruh Teknisi aktif (lintas line).
        $laporan = app(VerificationService::class)->verifyInitial(
            $laporan->fresh(),
            [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
                'catatan_verifikasi' => 'Lanjutkan.',
            ],
            $this->leaderA
        );

        $this->assertSame('disetujui_leader', $laporan->status_laporan);
        $this->assertSame('tinggi', $laporan->tingkat_urgensi);
        $this->assertSame(1, $this->operator->notifications()->count());
        $this->assertSame(1, $this->teknisiA->notifications()->count());
        $this->assertSame(1, $this->teknisiB->notifications()->count());
        $this->assertSame(0, $this->inactiveTeknisi->notifications()->count());
        $this->assertDatabaseHas('verifikasi_laporan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
        ]);

        // Ambil tiket oleh teknisi: pelapor dikabari, transaksi tetap jalan.
        $this->actingAs($this->teknisiA);
        $taken = app(RepairService::class)->take($laporan->fresh(), 'Password123', $this->teknisiA->id_user);
        $this->assertTrue($taken);
        $this->assertSame('diambil_teknisi', $laporan->fresh()->status_laporan);
        $this->assertSame($this->teknisiA->id_user, $laporan->fresh()->id_teknisi_aktif);
        $this->assertSame(2, $this->operator->notifications()->count());

        // Perbaikan selesai: leader aktif di line laporan (leaderA) saja.
        $laporan = app(RepairService::class)->update($laporan->fresh(), [
            'status_pekerjaan' => 'selesai',
            'tindakan' => 'Bearing diganti.',
            'catatan' => 'Siap diverifikasi.',
            'waktu_mulai' => now()->subHour()->format('Y-m-d H:i:s'),
            'waktu_selesai' => now()->format('Y-m-d H:i:s'),
        ], $this->teknisiA->id_user);

        $this->assertSame('menunggu_verifikasi_selesai', $laporan->status_laporan);
        $this->assertSame(2, $this->leaderA->notifications()->count());
        $this->assertSame(0, $this->leaderB->notifications()->count());

        // Verifikasi akhir minta perbaikan ulang: pelapor + teknisi aktif.
        $laporan = app(VerificationService::class)->verifyFinal(
            $laporan->fresh(),
            [
                'hasil_verifikasi' => 'ditolak',
                'catatan_verifikasi' => 'Perbaiki ulang.',
            ],
            $this->leaderA
        );

        $this->assertSame('perbaikan_ulang', $laporan->status_laporan);
        $this->assertSame(3, $this->operator->notifications()->count());
        $this->assertSame(2, $this->teknisiA->notifications()->count());
        $this->assertSame(1, $this->teknisiB->notifications()->count());

        // Handover: teknisi baru, teknisi lama, dan pelapor.
        $laporan = app(RepairService::class)->handover(
            $laporan->fresh(),
            $this->teknisiB->id_user,
            $this->leaderA->id_user,
            'Beban kerja teknisi.'
        );

        $this->assertSame($this->teknisiB->id_user, $laporan->id_teknisi_aktif);
        $this->assertSame(4, $this->operator->notifications()->count());
        $this->assertSame(3, $this->teknisiA->notifications()->count());
        $this->assertSame(2, $this->teknisiB->notifications()->count());
        $this->assertSame(2, $this->leaderA->notifications()->count());
        $this->assertSame(0, $this->leaderB->notifications()->count());

        // Teknisi pengganti menyelesaikan pekerjaan, lalu verifikasi akhir disetujui.
        $this->actingAs($this->teknisiB);
        $laporan = app(RepairService::class)->update($laporan->fresh(), [
            'status_pekerjaan' => 'selesai',
            'tindakan' => 'Perbaikan lanjutan selesai.',
            'waktu_mulai' => now()->subMinutes(30)->format('Y-m-d H:i:s'),
            'waktu_selesai' => now()->format('Y-m-d H:i:s'),
        ], $this->teknisiB->id_user);

        $this->assertSame('menunggu_verifikasi_selesai', $laporan->status_laporan);
        $this->assertSame(3, $this->leaderA->notifications()->count());

        $laporan = app(VerificationService::class)->verifyFinal(
            $laporan->fresh(),
            [
                'hasil_verifikasi' => 'disetujui',
                'catatan_verifikasi' => 'Selesai.',
            ],
            $this->leaderA
        );

        $this->assertSame('selesai', $laporan->status_laporan);
        $this->assertSame(5, $this->operator->notifications()->count());
        $this->assertSame(3, $this->teknisiA->notifications()->count());
        $this->assertSame(3, $this->teknisiB->notifications()->count());
        $this->assertSame(0, $this->inactiveTeknisi->notifications()->count());
        $this->assertSame(0, $this->leaderB->notifications()->count());

        // Semua kanal eksternal gagal tanpa menggagalkan transaksi bisnis.
        $this->assertGreaterThanOrEqual(2, NotificationDeliveryLog::where('channel', 'telegram')->count());
        $this->assertGreaterThanOrEqual(2, NotificationDeliveryLog::where('channel', 'webpush')->count());

        foreach (NotificationDeliveryLog::all() as $log) {
            $this->assertStringNotContainsString('TEST-BOT-TOKEN', json_encode($log->toArray()));
            $this->assertStringNotContainsString('PRIVATE-REGRESSION-VAPID-KEY', json_encode($log->toArray()));
        }

        // Idempotensi event tetap terjaga: event created leader A tidak dobel.
        $createdLogs = NotificationDeliveryLog::where('channel', 'telegram')
            ->where('event_key', 'laporan:' . $laporan->id_laporan_kerusakan
                . ':user:' . $this->leaderA->id_user
                . ':created:' . $laporan->id_laporan_kerusakan)
            ->count();
        $this->assertSame(1, $createdLogs);

        $this->assertSame(1, VerifikasiLaporan::where('id_laporan_kerusakan', $laporan->id_laporan_kerusakan)
            ->where('jenis_verifikasi', 'verifikasi_awal')->count());
    }
}
