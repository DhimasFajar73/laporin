<?php

namespace Tests\Feature;

use App\Models\AnggotaJadwalRotasi;
use App\Models\JadwalRotasiShift;
use App\Models\LaporanKerusakan;
use App\Models\Mesin;
use App\Models\QrScanLog;
use App\Models\User;
use App\Support\Formatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class QrMesinTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected Mesin $mesin;

    protected User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();
        $this->mesin = Mesin::where('id_line_produksi', $this->master['lineA']->id_line_produksi)->firstOrFail();
        $this->operator = $this->makeUser('Operator');
        $this->placeOperator($this->operator, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
    }

    private function qrPath(?Mesin $mesin = null): string
    {
        return '/qr/' . ($mesin ?? $this->mesin)->qr_token;
    }

    private function laporkan(string $status = 'menunggu_verifikasi_leader'): LaporanKerusakan
    {
        return LaporanKerusakan::create([
            'nomor_tiket' => 'LPN-UJI-QR',
            'id_user' => $this->operator->id_user,
            'id_mesin' => $this->mesin->id_mesin,
            'id_line_produksi' => $this->mesin->id_line_produksi,
            'deskripsi_kerusakan' => 'Uji QR.',
            'tingkat_urgensi' => 'sedang',
            'status_laporan' => $status,
            'tanggal_lapor' => now(),
        ]);
    }

    public function test_qr_address_follows_app_url_not_the_browser_address(): void
    {
        config(['app.url' => 'https://laporin.example.test/']);
        $expected = 'https://laporin.example.test' . $this->qrPath();

        $this->actingAs($this->makeUser('Maintenance Support'))
            ->get('http://127.0.0.1:8000/mesin/' . $this->mesin->id_mesin . '/qr/print')
            ->assertOk()
            ->assertSee($expected)
            ->assertDontSee('hanya bisa dibuka dari komputer ini');

        config(['app.url' => 'http://127.0.0.1:8000']);
        $this->get(route('mesin.qr.print', $this->mesin))
            ->assertOk()
            ->assertSee('hanya bisa dibuka dari komputer ini');
    }

    public function test_guest_sees_machine_and_login_to_report(): void
    {
        $this->get($this->qrPath())
            ->assertOk()
            ->assertSee($this->mesin->kode_mesin)
            ->assertSee('Masuk ke LaporIN')
            ->assertSee('Untuk check in atau melaporkan kerusakan')
            ->assertDontSee('Kerusakan sudah dilaporkan');

        $this->assertSame(1, QrScanLog::where('hasil', QrScanLog::HASIL_BERHASIL)->count());
    }

    public function test_guest_sees_running_report_status_without_its_details(): void
    {
        $laporan = $this->laporkan();

        $this->get($this->qrPath())
            ->assertOk()
            ->assertSee('Kerusakan sudah dilaporkan')
            ->assertSee($laporan->statusLabel())
            ->assertSee(Formatter::tanggal($laporan->tanggal_lapor))
            ->assertSee('Masuk ke LaporIN')
            ->assertDontSee('Untuk check in atau melaporkan kerusakan')
            ->assertDontSee('LPN-UJI-QR')
            ->assertDontSee('Uji QR.')
            ->assertDontSee($this->operator->nama_user)
            ->assertDontSee(route('laporan.show', $laporan->id_laporan_kerusakan));

        foreach (['selesai', 'ditolak_leader'] as $status) {
            $laporan->update(['status_laporan' => $status]);

            $this->get($this->qrPath())
                ->assertSee('Untuk check in atau melaporkan kerusakan')
                ->assertDontSee('Kerusakan sudah dilaporkan');
        }
    }

    public function test_operator_can_report_and_check_in_from_own_line(): void
    {
        $this->travelTo(now()->setTime(7, 0));
        $checkInUrl = route('operator.checkin.index', ['qr_token' => $this->mesin->qr_token]);

        // Tanpa jadwal shift, check in pasti ditolak sehingga tombol disembunyikan.
        $this->actingAs($this->operator)->get($this->qrPath())
            ->assertOk()
            ->assertSee(route('laporan.create', ['mesin' => $this->mesin->id_mesin]))
            ->assertDontSee('Check in di mesin ini');

        $jadwal = JadwalRotasiShift::create([
            'nama_jadwal' => 'Rotasi Uji',
            'interval_hari' => 7,
            'jumlah_hari_libur' => 0,
            'urutan_shift' => [$this->master['shift']->id_shift],
            'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'status_aktif' => true,
            'id_user_pembuat' => $this->operator->id_user,
        ]);
        AnggotaJadwalRotasi::create([
            'id_jadwal_rotasi' => $jadwal->id_jadwal_rotasi,
            'id_user' => $this->operator->id_user,
            'tanggal_mulai_rotasi' => now()->subDay()->toDateString(),
            'status_aktif' => true,
        ]);

        $this->get($this->qrPath())
            ->assertSee($checkInUrl)
            ->assertSee('ditutup pukul')
            ->assertDontSee('Isi data mesin');
        $this->get($checkInUrl)->assertOk()->assertSee('Mesin hasil scan QR berhasil dipilih');

        $this->post(route('operator.checkin.store'), ['id_mesin' => $this->mesin->id_mesin])
            ->assertSessionHasNoErrors();
        $this->get($this->qrPath())
            ->assertDontSee('Check in di mesin ini')
            ->assertSee('Isi data mesin')
            ->assertSee(route('operator.machine-data.index'));
    }

    public function test_running_report_replaces_report_button(): void
    {
        $laporan = $this->laporkan();

        $this->actingAs($this->operator)->get($this->qrPath())
            ->assertOk()
            ->assertSee('Kerusakan sudah dilaporkan')
            ->assertSee($laporan->statusLabel())
            ->assertSee(route('laporan.show', $laporan->id_laporan_kerusakan))
            ->assertDontSee('Laporkan kerusakan');

        // Data Entry tidak berhak membuka laporan, jadi hanya melihat status.
        $this->actingAs($this->makeUser('Data Entry'))->get($this->qrPath())
            ->assertSee('Kerusakan sudah dilaporkan')
            ->assertDontSee('LPN-UJI-QR');

        $laporan->update(['status_laporan' => 'selesai']);
        $this->actingAs($this->operator)->get($this->qrPath())
            ->assertSee('Laporkan kerusakan')
            ->assertDontSee('Kerusakan sudah dilaporkan');
    }

    public function test_operator_from_another_line_gets_explanation_instead_of_buttons(): void
    {
        $other = $this->makeUser('Operator');
        $this->placeOperator($other, $this->master['lineB']->id_line_produksi, $this->master['shift']->id_shift);

        $this->actingAs($other)->get($this->qrPath())
            ->assertOk()
            ->assertSee('Mesin ini di luar line Anda')
            ->assertDontSee('Laporkan kerusakan')
            ->assertDontSee('Check in di mesin ini');
    }

    public function test_manual_lookup_opens_machine_and_is_logged_once(): void
    {
        $response = $this->actingAs($this->operator)
            ->post(route('qr.handle.manual'), ['kode_mesin' => strtolower($this->mesin->kode_mesin)]);

        $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee($this->mesin->kode_mesin);

        $this->assertSame(1, QrScanLog::count());
        $this->assertSame(QrScanLog::ACTION_MANUAL_LOOKUP, QrScanLog::first()->action);
    }

    public function test_unknown_archived_and_regenerated_qr_are_not_found(): void
    {
        $this->get('/qr/' . Str::uuid())->assertNotFound();

        $oldPath = $this->qrPath();
        $this->actingAs($this->makeUser('Maintenance Support'))
            ->post(route('mesin.qr.regenerate', $this->mesin))
            ->assertRedirect();
        $this->get($oldPath)->assertNotFound();
        $this->get($this->qrPath($this->mesin->fresh()))->assertOk();

        $this->mesin->fresh()->delete();
        $this->get($this->qrPath($this->mesin))->assertNotFound();
    }

    public function test_bulk_print_follows_filters_and_requires_permission(): void
    {
        $otherMachine = Mesin::create([
            'id_line_produksi' => $this->master['lineB']->id_line_produksi,
            'kode_mesin' => 'UJI-LINE-B',
            'nama_mesin' => 'Mesin Line B',
            'kondisi_mesin' => 'baik',
        ]);
        $support = $this->makeUser('Maintenance Support');

        $this->actingAs($support)->get(route('mesin.qr.print-all'))
            ->assertOk()
            ->assertSee($this->mesin->qr_url)
            ->assertSee($otherMachine->qr_url);

        $this->get(route('mesin.qr.print-all', ['gedung' => $this->master['lineB']->id_gedung, 'search' => 'UJI-LINE-B']))
            ->assertOk()
            ->assertSee($otherMachine->qr_url)
            ->assertDontSee($this->mesin->qr_url);

        $this->get(route('mesin.index', ['search' => 'UJI-LINE-B']))
            ->assertSee('/mesin/qr/print?search=UJI-LINE-B', false);

        $this->get(route('mesin.qr.print-all', ['search' => 'tidak-ada']))
            ->assertRedirect(route('mesin.index', ['search' => 'tidak-ada']))
            ->assertSessionHas('warning');

        $this->actingAs($this->operator)->get(route('mesin.qr.print-all'))->assertForbidden();
    }
}
