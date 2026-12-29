<?php

namespace Tests\Feature;

use App\Models\AnggotaJadwalRotasi;
use App\Models\JadwalRotasiShift;
use App\Models\SesiShiftOperator;
use App\Models\User;
use App\Services\DashboardInsightService;
use App\Support\Formatter;
use App\Support\Navigation;
use App\Support\Phosphor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

/** Navigasi, kartu, dan warna status pada kerangka dan dashboard baru. */
class RedesignDashboardTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private array $master;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-16 09:00:00');
        $this->seedRoles();
        $this->master = $this->makeMasterData();
    }

    public static function tabProvider(): array
    {
        return [
            'operator' => ['Operator', ['dashboard', 'checkin', 'machine-data', 'report-create']],
            'leader' => ['Leader Area', ['dashboard', 'verify', 'verify-history', 'chat']],
            'teknisi' => ['Teknisi', ['dashboard', 'queue', 'report-history', 'chat']],
            'maintenance' => ['Maintenance Support', ['dashboard', 'machines', 'machine-history', 'chat']],
            'data entry' => ['Data Entry', ['dashboard', 'users', 'schedule-calendar', 'chat']],
            'ceo' => ['CEO', ['dashboard', 'ceo-analytics', 'ceo-history', 'chat']],
        ];
    }

    #[DataProvider('tabProvider')]
    public function test_bottom_navbar_follows_role_and_is_rendered(string $role, array $expected): void
    {
        $user = $this->makeUser($role);

        $this->assertSame($expected, array_keys(Navigation::for($user)['tabs']));

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('class="tabbar"', false)
            ->assertSee('id="sb-toggle"', false)
            ->assertSee('id="tabbar-menu"', false);
    }

    public function test_every_menu_icon_exists_in_the_bundled_set(): void
    {
        foreach (['Operator', 'Leader Area', 'Teknisi', 'Maintenance Support', 'Data Entry', 'CEO'] as $role) {
            foreach (Navigation::for($this->makeUser($role))['groups'] as $group) {
                foreach ($group['items'] as $item) {
                    $this->assertNotSame('', Phosphor::body($item['icon'], 'regular'));
                    $this->assertNotSame('', Phosphor::body($item['icon'], 'fill'));
                }
            }
        }
    }

    public function test_each_report_status_has_its_own_color(): void
    {
        $statuses = array_keys(config('laporin.report_statuses'));

        foreach (['class', 'dot', 'hex'] as $part) {
            $values = array_map(fn ($status) => Formatter::statusLaporanBadge($status)[$part], $statuses);
            $this->assertSame($values, array_values(array_unique($values)), "Warna {$part} dipakai dua status.");
        }
    }

    public function test_technician_only_gets_links_to_reports_they_may_open(): void
    {
        $operator = $this->makeUser('Operator');
        $teknisi = $this->makeUser('Teknisi');
        $this->placeTeknisi($teknisi, $this->master['lineA']->id_line_produksi);

        $boleh = $this->makeReport($operator, $this->master['mesinA'], ['status_laporan' => 'disetujui_leader']);
        $tidak = $this->makeReport($operator, $this->master['mesinA'], ['status_laporan' => 'ditolak_leader']);

        $this->actingAs($teknisi)->get(route('dashboard'))->assertOk()
            ->assertSee($tidak->nomor_tiket)
            ->assertSee('href="' . route('teknisi.laporan.show', $boleh) . '"', false)
            ->assertDontSee('href="' . route('teknisi.laporan.show', $tidak) . '"', false);

        $this->get(route('teknisi.laporan.show', $boleh))->assertOk();
        $this->get(route('teknisi.laporan.show', $tidak))->assertForbidden();
    }

    public function test_technician_queue_puts_own_line_first_then_urgency(): void
    {
        $operator = $this->makeUser('Operator');
        $teknisi = $this->makeUser('Teknisi');
        $this->placeTeknisi($teknisi, $this->master['lineA']->id_line_produksi);

        $kritisLain = $this->makeReport($operator, $this->master['mesinB'], ['status_laporan' => 'disetujui_leader', 'tingkat_urgensi' => 'kritis']);
        $rendah = $this->makeReport($operator, $this->master['mesinA'], ['status_laporan' => 'disetujui_leader', 'tingkat_urgensi' => 'rendah']);
        $tinggi = $this->makeReport($operator, $this->master['mesinA'], ['status_laporan' => 'disetujui_leader', 'tingkat_urgensi' => 'tinggi']);
        $this->makeReport($operator, $this->master['mesinA'], ['status_laporan' => 'sedang_diperbaiki']);

        $queue = $this->insights()->technicianQueue($teknisi);

        $this->assertSame(3, $queue->total);
        $this->assertSame(1, $queue->kritis);
        $this->assertSame(
            [$tinggi->getKey(), $rendah->getKey(), $kritisLain->getKey()],
            $queue->items->modelKeys()
        );
    }

    public function test_report_summary_separates_current_state_from_this_month(): void
    {
        $operator = $this->makeUser('Operator');
        $mesin = $this->master['mesinA'];
        $lama = now()->subMonths(2);

        $this->makeReport($operator, $mesin, ['status_laporan' => 'menunggu_verifikasi_leader', 'tingkat_urgensi' => 'kritis']);
        $this->makeReport($operator, $mesin, ['status_laporan' => 'menunggu_sparepart']);
        $this->makeReport($operator, $mesin, ['status_laporan' => 'sedang_diperbaiki', 'tanggal_lapor' => $lama]);
        $this->makeReport($operator, $mesin, ['status_laporan' => 'ditolak_leader']);
        $this->makeReport($operator, $mesin, ['status_laporan' => 'selesai']);
        $this->makeReport($operator, $mesin, ['status_laporan' => 'selesai', 'tanggal_lapor' => $lama]);

        $this->assertSame([
            'aktif' => 3,
            'aktif_kritis' => 1,
            'proses' => 2,
            'bulan' => ['total' => 4, 'menunggu' => 1, 'proses' => 1, 'ditolak' => 1, 'selesai' => 1],
        ], $this->insights()->reportSummary(\App\Models\LaporanKerusakan::query()));
    }

    public function test_operator_shift_card_covers_every_state_without_changing_the_session(): void
    {
        $operator = $this->makeUser('Operator');
        // Nama yang sudah diawali "Shift" tidak boleh tampil sebagai "Shift Shift Isya".
        $this->master['shift']->update(['nama_shift' => 'Shift Isya']);

        $this->assertShift($operator, '2026-12-16 09:00', 'kosong', 'Belum ada jadwal dalam 7 hari ke depan');

        $jadwal = JadwalRotasiShift::create([
            'nama_jadwal' => 'Rotasi Uji',
            'interval_hari' => 7,
            'jumlah_hari_libur' => 0,
            'urutan_shift' => [$this->master['shift']->id_shift],
            'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
            'tanggal_mulai' => '2026-12-01',
            'status_aktif' => true,
            'id_user_pembuat' => $operator->id_user,
        ]);
        AnggotaJadwalRotasi::create([
            'id_jadwal_rotasi' => $jadwal->getKey(),
            'id_user' => $operator->id_user,
            'tanggal_mulai_rotasi' => '2026-12-01',
            'status_aktif' => true,
        ]);

        $this->assertShift($operator, '2026-12-16 05:30', 'buka', 'Shift Isya, check in sampai 07:00');
        $this->assertShift($operator, '2026-12-16 20:00', 'jadwal', 'Shift Isya, Kamis 17 Desember');

        $sesi = SesiShiftOperator::create([
            'id_user' => $operator->id_user,
            'id_shift' => $this->master['shift']->id_shift,
            'id_mesin' => $this->master['mesinA']->id_mesin,
            'id_jadwal_rotasi' => $jadwal->getKey(),
            'tanggal_shift' => '2026-12-16',
            'shift_mulai_at' => '2026-12-16 06:00:00',
            'shift_selesai_at' => '2026-12-16 14:00:00',
            'batas_check_out_at' => '2026-12-16 14:30:00',
            'check_in_at' => '2026-12-16 06:00:00',
            'status' => 'aktif',
        ]);

        $this->assertShift($operator, '2026-12-16 09:30', 'aktif', 'Sisa shift Isya');
        $this->assertShift($operator, '2026-12-16 14:10', 'lewat', 'Shift Isya berakhir, silakan check out');

        // Sesi kedaluwarsa tidak lagi ditampilkan, tetapi dashboard tidak menutupnya.
        $this->assertShift($operator, '2026-12-16 15:00', 'jadwal', 'Shift berikutnya');
        $this->assertSame('aktif', $sesi->fresh()->status);
    }

    private function assertShift(User $user, string $at, string $state, string $text): void
    {
        Carbon::setTestNow($at . ':00');

        $this->assertSame($state, $this->insights()->operatorShift($user)['state'], "Pukul {$at}");
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee($text)->assertDontSee('hift Shift');
    }

    private function insights(): DashboardInsightService
    {
        return app(DashboardInsightService::class);
    }
}
