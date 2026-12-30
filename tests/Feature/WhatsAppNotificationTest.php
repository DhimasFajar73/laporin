<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Models\WhatsAppNotification;
use App\Services\Notifications\LaporanNotifier;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class WhatsAppNotificationTest extends TestCase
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
        $this->leader = $this->makeUser('Leader Area', [
            'nomor_telepon' => '0812-3456-7890',
        ]);

        $this->placeOperator($this->operator, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
        $this->placeLeader($this->leader, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        Storage::fake('public');
        Storage::fake('local');
    }

    protected function configureWhatsApp(): void
    {
        config([
            'services.whatsapp.enabled' => true,
            'services.whatsapp.provider' => 'fonnte',
            'services.whatsapp.endpoint' => 'https://wa.test/send',
            'services.whatsapp.token' => 'secret-token',
            'services.whatsapp.sender' => '628111111111',
            'services.whatsapp.timeout' => 5,
            'services.whatsapp.queue' => 'default',
        ]);
    }

    public function test_configured_gateway_sends_once_and_updates_log(): void
    {
        $this->configureWhatsApp();

        Http::fake([
            'https://wa.test/send' => Http::response(['status' => true, 'id' => 'wa-123'], 200),
        ]);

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

        // Kanal database tetap terkirim.
        $this->assertSame(1, $this->leader->notifications()->count());

        $log = WhatsAppNotification::where('id_laporan_kerusakan', $laporan->id_laporan_kerusakan)
            ->where('id_user', $this->leader->id_user)
            ->firstOrFail();

        $this->assertSame('sent', $log->status);
        $this->assertSame('6281234567890', $log->target);
        $this->assertSame('fonnte', $log->provider);
        $this->assertSame('wa-123', $log->provider_message_id);
        $this->assertSame(1, $log->attempts);
        $this->assertNotNull($log->sent_at);
        $this->assertNull($log->error);

        Http::assertSentCount(1);
        Http::assertSent(function ($request) use ($laporan) {
            return $request->url() === 'https://wa.test/send'
                && $request->hasHeader('Authorization', 'Bearer secret-token')
                && $request['target'] === '6281234567890'
                && $request['sender'] === '628111111111'
                && str_contains($request['message'], $laporan->nomor_tiket);
        });
    }

    public function test_same_event_key_is_idempotent_for_whatsapp(): void
    {
        $this->configureWhatsApp();

        Http::fake([
            'https://wa.test/send' => Http::response(['status' => true, 'id' => 'wa-1'], 200),
        ]);

        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);
        $notifier = app(LaporanNotifier::class);

        $first = $notifier->queueWhatsApp(
            $this->leader,
            $laporan,
            'Laporan baru masuk: ' . $laporan->nomor_tiket,
            'created:' . $laporan->id_laporan_kerusakan
        );

        $second = $notifier->queueWhatsApp(
            $this->leader,
            $laporan,
            'Pesan berbeda dengan event key yang sama.',
            'created:' . $laporan->id_laporan_kerusakan
        );

        $this->assertNotNull($first);
        $this->assertSame($first->id_whatsapp_notification, $second->id_whatsapp_notification);
        $this->assertSame(1, WhatsAppNotification::count());
        $this->assertSame(1, $first->fresh()->attempts);
        $this->assertSame('sent', $first->fresh()->status);
        Http::assertSentCount(1);
    }

    public function test_gateway_failure_does_not_break_report_flow(): void
    {
        $this->configureWhatsApp();

        Http::fake([
            'https://wa.test/send' => Http::response(['status' => false, 'reason' => 'Nomor tidak aktif'], 200),
        ]);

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

        // Notifikasi database tetap tercatat.
        $this->assertSame(1, $this->leader->notifications()->count());

        $log = WhatsAppNotification::firstOrFail();
        $this->assertSame('failed', $log->status);
        $this->assertSame(1, $log->attempts);
        $this->assertNull($log->sent_at);
        $this->assertStringContainsString('Nomor tidak aktif', (string) $log->error);
        $this->assertStringContainsString($laporan->nomor_tiket, (string) $this->leader->notifications()->first()->data['pesan']);
    }

    public function test_http_error_marks_log_failed_with_status_code(): void
    {
        $this->configureWhatsApp();

        Http::fake([
            'https://wa.test/send' => Http::response('gateway error', 503),
        ]);

        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        app(LaporanNotifier::class)->notify(
            $this->leader,
            $laporan,
            'Laporan baru masuk: ' . $laporan->nomor_tiket,
            'created:' . $laporan->id_laporan_kerusakan
        );

        $log = WhatsAppNotification::firstOrFail();

        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('HTTP 503', (string) $log->error);
        $this->assertNull($log->sent_at);
    }

    public function test_unconfigured_gateway_creates_no_whatsapp_records(): void
    {
        config([
            'services.whatsapp.enabled' => false,
            'services.whatsapp.endpoint' => 'https://wa.test/send',
            'services.whatsapp.token' => 'secret-token',
        ]);

        Http::fake();

        $this->actingAs($this->operator)
            ->post(route('laporan.store'), [
                'id_mesin' => $this->master['mesinA']->id_mesin,
                'produk' => 'Poros Engkol',
                'deskripsi_kerusakan' => 'Mesin mengeluarkan suara kasar saat beroperasi.',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertRedirect(route('laporan.index'));

        $this->assertSame(0, WhatsAppNotification::count());
        Http::assertNothingSent();
        $this->assertSame(1, LaporanKerusakan::count());
        $this->assertSame(1, $this->leader->notifications()->count());
    }

    public function test_enabled_without_endpoint_or_token_is_not_configured(): void
    {
        config([
            'services.whatsapp.enabled' => true,
            'services.whatsapp.endpoint' => 'https://wa.test/send',
            'services.whatsapp.token' => '',
        ]);

        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        $result = app(LaporanNotifier::class)->queueWhatsApp(
            $this->leader,
            $laporan,
            'Pesan uji',
            'manual:1'
        );

        $this->assertNull($result);
        $this->assertSame(0, WhatsAppNotification::count());
    }

    public function test_invalid_recipient_phone_is_skipped_without_record(): void
    {
        $this->configureWhatsApp();

        $leader = $this->makeUser('Leader Area', [
            'nomor_telepon' => '12ab',
        ]);
        $this->placeLeader($leader, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        $result = app(LaporanNotifier::class)->queueWhatsApp($leader, $laporan, 'Pesan uji', 'manual:2');

        $this->assertNull($result);
        $this->assertSame(0, WhatsAppNotification::count());
    }

    public function test_job_skips_fresh_processing_and_sent_logs_and_retries_stale_processing(): void
    {
        $this->configureWhatsApp();

        Http::fake([
            'https://wa.test/send' => Http::response(['status' => true, 'id' => 'wa-retry'], 200),
        ]);

        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        $log = WhatsAppNotification::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->leader->id_user,
            'event_key' => 'manual:processing',
            'target' => '6281234567890',
            'message' => 'Pesan uji',
            'status' => 'processing',
        ]);

        DB::table('whatsapp_notifications')
            ->where('id_whatsapp_notification', $log->id_whatsapp_notification)
            ->update(['updated_at' => now()]);

        $job = new SendWhatsAppNotificationJob($log->id_whatsapp_notification);
        $job->handle(app(WhatsAppService::class));

        Http::assertNothingSent();
        $this->assertSame('processing', $log->fresh()->status);
        $this->assertSame(0, $log->fresh()->attempts);

        // Jejak processing yang basi (melewati batas aman) boleh diambil alih.
        DB::table('whatsapp_notifications')
            ->where('id_whatsapp_notification', $log->id_whatsapp_notification)
            ->update(['updated_at' => Carbon::now()->subMinutes(10)]);

        $job->handle(app(WhatsAppService::class));

        $fresh = $log->fresh();
        $this->assertSame('sent', $fresh->status);
        $this->assertSame(1, $fresh->attempts);
        Http::assertSentCount(1);

        // Status sent tidak dikirim ulang.
        $job->handle(app(WhatsAppService::class));
        Http::assertSentCount(1);
        $this->assertSame(1, $log->fresh()->attempts);
    }

    public function test_phone_normalization(): void
    {
        $this->assertSame('628123456789', WhatsAppService::normalizePhone('08123456789'));
        $this->assertSame('628123456789', WhatsAppService::normalizePhone('+62 812-3456-789'));
        $this->assertSame('628123456789', WhatsAppService::normalizePhone('8123456789'));
        $this->assertNull(WhatsAppService::normalizePhone('123'));
        $this->assertNull(WhatsAppService::normalizePhone(null));
    }
}
