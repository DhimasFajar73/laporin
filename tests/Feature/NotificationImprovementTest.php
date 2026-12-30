<?php

namespace Tests\Feature;

use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use App\Models\WebPushSubscription;
use App\Notifications\LaporanStatusNotification;
use App\Services\Notifications\PushDeviceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class NotificationImprovementTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $operator;

    protected User $leader;

    protected User $teknisi;

    protected User $teknisiLain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();

        $this->operator = $this->makeUser('Operator');
        $this->leader = $this->makeUser('Leader Area');
        $this->teknisi = $this->makeUser('Teknisi');
        $this->teknisiLain = $this->makeUser('Teknisi');

        $line = $this->master['lineA']->id_line_produksi;
        $shift = $this->master['shift']->id_shift;

        $this->placeOperator($this->operator, $line, $shift);
        $this->placeLeader($this->leader, $line, $shift);

        config(['notifications.dispatch_after_commit' => false]);
    }

    private function report(string $status, ?User $teknisi = null): LaporanKerusakan
    {
        return $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => $status,
            'id_teknisi_aktif' => $teknisi?->id_user,
            'tingkat_urgensi' => 'sedang',
        ]);
    }

    private function pesanTerakhir(User $user): string
    {
        return (string) $user->notifications()->sole()->data['pesan'];
    }

    public function test_reporter_is_told_when_a_technician_takes_the_ticket(): void
    {
        $laporan = $this->report('disetujui_leader');

        $this->actingAs($this->teknisi)
            ->post(route('teknisi.laporan.take', $laporan), ['password' => 'Password123'])
            ->assertSessionHasNoErrors();

        $this->assertSame('diambil_teknisi', $laporan->fresh()->status_laporan);
        $this->assertStringContainsString($this->teknisi->nama_user, $this->pesanTerakhir($this->operator));
        $this->assertSame(0, $this->teknisi->notifications()->count());
    }

    public function test_reporter_is_told_once_when_repair_starts_waiting_for_spare_parts(): void
    {
        $laporan = $this->report('dalam_pengecekan', $this->teknisi);

        foreach (['Menunggu bearing.', 'Bearing masih dipesan.'] as $catatan) {
            $this->actingAs($this->teknisi)
                ->post(route('teknisi.laporan.update', $laporan), [
                    'status_pekerjaan' => 'menunggu_sparepart',
                    'tindakan' => 'Pemeriksaan bearing.',
                    'catatan' => $catatan,
                    'waktu_mulai' => now()->subHour()->format('Y-m-d H:i:s'),
                ])
                ->assertSessionHasNoErrors();
        }

        $this->assertSame('menunggu_sparepart', $laporan->fresh()->status_laporan);
        $this->assertStringContainsString('menunggu sparepart', $this->pesanTerakhir($this->operator));
    }

    public function test_responsible_technician_is_told_only_when_urgency_really_changes(): void
    {
        $laporan = $this->report('sedang_diperbaiki', $this->teknisi);

        foreach (['sedang', 'kritis', 'kritis'] as $urgensi) {
            $this->actingAs($this->leader)
                ->put(route('leader.laporan.urgency.update', $laporan), ['tingkat_urgensi' => $urgensi])
                ->assertSessionHas('success');
        }

        $this->assertStringContainsString('Kritis', $this->pesanTerakhir($this->teknisi));
        $this->assertSame(0, $this->teknisiLain->notifications()->count());
    }

    public function test_urgency_change_on_finished_work_does_not_notify_the_technician(): void
    {
        $laporan = $this->report('selesai', $this->teknisi);

        $this->actingAs($this->leader)
            ->put(route('leader.laporan.urgency.update', $laporan), ['tingkat_urgensi' => 'kritis'])
            ->assertSessionHas('success');

        $this->assertSame(0, $this->teknisi->notifications()->count());
    }

    public function test_responsible_technician_is_told_when_the_repair_is_approved(): void
    {
        $laporan = $this->report('menunggu_verifikasi_selesai', $this->teknisi);
        VerifikasiLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $this->leader->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
        ]);

        $this->actingAs($this->leader)
            ->post(route('leader.laporan.finalVerify', $laporan), ['hasil_verifikasi' => 'disetujui'])
            ->assertSessionHas('success');

        $this->assertStringContainsString('disetujui', $this->pesanTerakhir($this->teknisi));
        $this->assertSame(0, $this->teknisiLain->notifications()->count());
    }

    public function test_notification_of_a_report_no_longer_accessible_explains_instead_of_403(): void
    {
        $laporan = $this->report('diambil_teknisi', $this->teknisi);
        $this->teknisiLain->notify(new LaporanStatusNotification($laporan, 'Antrean baru.'));
        $notification = $this->teknisiLain->notifications()->sole();

        $this->actingAs($this->teknisiLain)
            ->get(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('warning');

        $this->assertNotNull($notification->fresh()->read_at);

        // Batas akses halaman detail sendiri tidak dilonggarkan.
        $this->actingAs($this->teknisiLain)
            ->get(route('laporan.show', $laporan))
            ->assertForbidden();
    }

    public function test_external_link_marks_only_own_notifications_of_that_report_as_read(): void
    {
        $laporan = $this->report('diambil_teknisi', $this->teknisi);
        $laporanLain = $this->report('sedang_diperbaiki', $this->teknisi);

        $this->teknisi->notify(new LaporanStatusNotification($laporan, 'A'));
        $this->teknisi->notify(new LaporanStatusNotification($laporanLain, 'B'));
        $this->operator->notify(new LaporanStatusNotification($laporan, 'C'));

        $this->actingAs($this->teknisi)
            ->get(route('notifications.laporan', $laporan->id_laporan_kerusakan))
            ->assertRedirect(route('laporan.show', $laporan));

        $this->assertSame(1, $this->teknisi->unreadNotifications()->count());
        $this->assertSame(1, $this->operator->unreadNotifications()->count());

        foreach ([$laporan->id_laporan_kerusakan, 999999] as $id) {
            $this->actingAs($this->teknisiLain)
                ->get(route('notifications.laporan', $id))
                ->assertRedirect(route('notifications.index'))
                ->assertSessionHas('warning');
        }
    }

    public function test_notification_page_link_ignores_stored_url_and_bell_is_cleared_by_mark_all_read(): void
    {
        $laporan = $this->report('diambil_teknisi', $this->teknisi);
        $this->teknisi->notify(new LaporanStatusNotification($laporan, 'Pesan lama.'));
        $notification = $this->teknisi->notifications()->sole();
        $notification->update(['data' => array_merge($notification->data, [
            'url' => 'https://alamat-lama.example.test/laporan/1',
        ])]);

        $this->actingAs($this->teknisi)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('alamat-lama.example.test')
            ->assertSee(route('notifications.read', $notification->id))
            ->assertSee('id="toast-root"', false);

        // Lonceng hanya tampil di halaman yang memakai topbar, seperti dashboard.
        $this->actingAs($this->teknisi)
            ->get(route('dashboard'))
            ->assertSee('1 Baru');

        $this->actingAs($this->teknisi)
            ->post(route('notifications.mark-all-read'))
            ->assertSessionHas('success');

        $this->actingAs($this->teknisi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('1 Baru');
    }

    private function subscribe(User $user, string $device): WebPushSubscription
    {
        $endpoint = 'https://push.example.test/' . $device;

        return WebPushSubscription::create([
            'id_user' => $user->id_user,
            'endpoint_hash' => hash('sha256', $endpoint),
            'endpoint' => $endpoint,
            'p256dh' => str_repeat('p', 80),
            'auth' => str_repeat('a', 24),
            'content_encoding' => 'aes128gcm',
        ]);
    }

    public function test_enabling_push_remembers_this_browser(): void
    {
        $endpoint = 'https://push.example.test/tablet';

        $this->actingAs($this->operator)
            ->postJson(route('profile.webpush.store'), [
                'endpoint' => $endpoint,
                'keys' => ['p256dh' => str_repeat('p', 80), 'auth' => str_repeat('a', 24)],
            ])
            ->assertCreated()
            ->assertCookie(PushDeviceService::COOKIE, hash('sha256', $endpoint));
    }

    public function test_logout_stops_push_on_this_browser_only(): void
    {
        $tablet = $this->subscribe($this->operator, 'tablet');
        $ponsel = $this->subscribe($this->operator, 'ponsel');

        $this->actingAs($this->operator)
            ->withCookie(PushDeviceService::COOKIE, $tablet->endpoint_hash)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertModelMissing($tablet);
        $this->assertModelExists($ponsel);
    }

    public function test_login_removes_push_left_behind_by_another_account(): void
    {
        $tertinggal = $this->subscribe($this->operator, 'tablet');
        $perangkatLain = $this->subscribe($this->operator, 'ponsel');

        $this->withCookie(PushDeviceService::COOKIE, $tertinggal->endpoint_hash)
            ->post(route('login.store'), ['nik' => $this->teknisi->nik, 'password' => 'Password123']);

        $this->assertAuthenticatedAs($this->teknisi);
        $this->assertModelMissing($tertinggal);
        $this->assertModelExists($perangkatLain);
    }

    public function test_same_account_logging_in_again_keeps_its_push(): void
    {
        $milikSendiri = $this->subscribe($this->operator, 'tablet');

        $this->withCookie(PushDeviceService::COOKIE, $milikSendiri->endpoint_hash)
            ->post(route('login.store'), ['nik' => $this->operator->nik, 'password' => 'Password123']);

        $this->assertAuthenticatedAs($this->operator);
        $this->assertModelExists($milikSendiri);
    }
}
