<?php

namespace Tests\Feature;

use App\Models\LaporanKerusakan;
use App\Models\PengalihanTeknisi;
use App\Models\RiwayatPerbaikan;
use App\Models\Shift;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

/** Daftar, detail, dan formulir laporan kerusakan dengan tampilan baru. */
class RedesignLaporanTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private array $master;

    private User $operator;

    private User $leader;

    private User $teknisi;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-16 09:00:00');
        $this->seedRoles();
        $this->master = $this->makeMasterData();
        $this->operator = $this->makeUser('Operator');
        $this->leader = $this->makeUser('Leader Area');
        $this->teknisi = $this->makeUser('Teknisi');
        $line = $this->mesin()->id_line_produksi;
        $this->placeOperator($this->operator, $line);
        $this->placeLeader($this->leader, $line);
        $this->placeTeknisi($this->teknisi, $line);
    }

    private function mesin()
    {
        return collect($this->master)->flatten()->first(fn ($item) => $item instanceof \App\Models\Mesin);
    }

    private function laporan(string $status, array $atribut = []): LaporanKerusakan
    {
        return $this->makeReport($this->operator, $this->mesin(), ['status_laporan' => $status] + $atribut);
    }

    private function jumlahTab($response): array
    {
        preg_match_all('/data-nilai="([^"]*)"[^>]*>[^<]*<small>(\d+)<\/small>/', $response->getContent(), $cocok);

        return array_combine($cocok[1], array_map('intval', $cocok[2]));
    }

    public function test_operator_history_groups_reports_by_stage(): void
    {
        $this->laporan('menunggu_verifikasi_leader');
        $this->laporan('sedang_diperbaiki');
        $ditolak = $this->laporan('ditolak_leader');

        $semua = $this->actingAs($this->operator)->get(route('laporan.index'))->assertOk();
        $this->assertSame(['' => 3, 'menunggu' => 1, 'proses' => 1, 'ditolak' => 1, 'selesai' => 0], $this->jumlahTab($semua));
        $semua->assertSee(route('laporan.edit', $ditolak), false);

        $tersaring = $this->get(route('laporan.index', ['tahap' => 'ditolak']))->assertOk()
            ->assertViewHas('laporan', fn ($daftar) => $daftar->total() === 1);
        $this->assertSame(3, $this->jumlahTab($tersaring)['']);

        $this->get(route('laporan.index', ['tahap' => 'ngawur']))->assertOk()
            ->assertViewHas('laporan', fn ($daftar) => $daftar->total() === 3);
    }

    public function test_leader_list_offers_verification_only_for_reports_he_can_decide(): void
    {
        $awal = $this->laporan('menunggu_verifikasi_leader');
        $milikLain = $this->laporan('menunggu_verifikasi_selesai');
        VerifikasiLaporan::create([
            'id_laporan_kerusakan' => $milikLain->id_laporan_kerusakan,
            'id_leader' => $this->makeUser('Leader Area')->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
        ]);

        $this->actingAs($this->leader)->get(route('leader.laporan.index'))->assertOk()
            ->assertViewHas('bisaDiverifikasi', [$awal->id_laporan_kerusakan])
            ->assertSee('1 laporan menunggu keputusan Anda');
    }

    public function test_technician_queue_shows_shift_without_query_per_report(): void
    {
        Shift::query()->update(['status_aktif' => false]);
        Shift::create(['nama_shift' => 'Shift Malam Uji', 'jam_mulai' => '22:00:00', 'jam_selesai' => '06:00:00', 'warna' => '#000000', 'status_aktif' => true]);
        $this->laporan('disetujui_leader', ['tanggal_lapor' => Carbon::parse('2026-12-16 01:30:00')]);

        $hitung = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->teknisi)->get(route('teknisi.laporan.index'))->assertOk()->assertSee('Shift Malam Uji');

            return count(DB::getQueryLog());
        };

        $satu = $hitung();
        foreach (range(1, 4) as $i) {
            $this->laporan('disetujui_leader');
        }
        $this->assertLessThanOrEqual($satu, $hitung());
    }

    public function test_handover_filter_uses_real_line_ids(): void
    {
        $line = $this->mesin()->id_line_produksi;
        $laporan = $this->laporan('sedang_diperbaiki', ['id_teknisi_aktif' => $this->teknisi->id_user]);

        $this->actingAs($this->leader)->get(route('leader.laporan.handover.index', ['line' => $line]))->assertOk()
            ->assertSee('<option value="' . $line . '" selected', false)
            ->assertSee(route('leader.laporan.handover.form', $laporan), false);
    }

    public function test_detail_shows_handover_to_placed_leader_and_in_timeline(): void
    {
        $laporan = $this->laporan('sedang_diperbaiki', ['id_teknisi_aktif' => $this->teknisi->id_user]);
        VerifikasiLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $this->leader->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
        ]);
        PengalihanTeknisi::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_teknisi_lama' => $this->makeUser('Teknisi')->id_user,
            'id_teknisi_baru' => $this->teknisi->id_user,
            'id_leader' => $this->leader->id_user,
            'alasan' => 'Berpindah shift malam',
        ]);
        $form = route('leader.laporan.handover.form', $laporan);

        $this->actingAs($this->leader)->get(route('leader.laporan.show', $laporan))->assertOk()
            ->assertSee($form, false)
            ->assertSee('Teknisi dialihkan ke ' . $this->teknisi->nama_user)
            ->assertSee('Berpindah shift malam');

        $this->actingAs($this->teknisi)->get(route('teknisi.laporan.show', $laporan))->assertOk()->assertDontSee($form, false);
    }

    public function test_edit_form_repeats_leader_rejection_note(): void
    {
        $laporan = $this->laporan('ditolak_leader');
        VerifikasiLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $this->leader->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'ditolak',
            'catatan_verifikasi' => 'Sebutkan bagian yang bocor',
        ]);

        $this->actingAs($this->operator);
        $this->get(route('laporan.edit', $laporan))->assertOk()->assertSee('Sebutkan bagian yang bocor')->assertDontSee('data-draf=', false);
        $this->get(route('laporan.show', $laporan))->assertOk()->assertSee('Sebutkan bagian yang bocor');
    }

    public function test_draft_is_cleared_only_after_report_is_stored(): void
    {
        $this->actingAs($this->operator);
        $this->get(route('laporan.create'))->assertOk()->assertSee('data-draf="laporin:draf-laporan:' . $this->operator->id_user . '"', false);
        $this->get(route('laporan.index'))->assertDontSee('data-laporan-terkirim', false);

        $this->followingRedirects()->post(route('laporan.store'), [
            'id_mesin' => $this->mesin()->id_mesin,
            'tingkat_urgensi' => 'tinggi',
            'deskripsi_kerusakan' => 'Spindle berhenti mendadak',
        ])->assertOk()->assertSee('data-laporan-terkirim', false);
    }

    public function test_ceo_can_open_archive_of_all_years_and_period_counts_match(): void
    {
        $ceo = $this->makeUser('CEO');
        $lama = $this->laporan('selesai', ['tanggal_lapor' => Carbon::parse('2025-03-02 08:00:00')]);
        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $lama->id_laporan_kerusakan,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'selesai',
            'waktu_mulai' => '2025-03-02 08:30:00',
            'waktu_selesai' => '2025-03-02 10:15:00',
        ]);
        $this->laporan('ditolak_leader');
        $this->actingAs($ceo);

        $this->get(route('ceo.laporan.history'))->assertOk()->assertViewHas('laporan', fn ($daftar) => $daftar->total() === 1);
        $this->get(route('ceo.laporan.history', ['tahun' => 'semua']))->assertOk()
            ->assertViewHas('laporan', fn ($daftar) => $daftar->total() === 2)
            ->assertSee('2j 15m');
        $this->get(route('ceo.laporan.history', ['tahun' => 'semua', 'status' => 'selesai']))->assertOk()
            ->assertViewHas('laporan', fn ($daftar) => $daftar->total() === 1);

        foreach (['hari', 'minggu', 'bulan', 'tahun', 'all'] as $periode) {
            $this->get(route('ceo.laporan.index', ['periode' => $periode]))->assertOk()
                ->assertViewHas('stats', fn ($stats) => $stats['total'] === ($periode === 'all' ? 2 : 1))
                ->assertViewHas('jumlah', fn ($jumlah) => $jumlah[$periode] === ($periode === 'all' ? 2 : 1));
        }
    }

    public static function statusProvider(): array
    {
        return collect(['menunggu_verifikasi_leader', 'disetujui_leader', 'ditolak_leader', 'diambil_teknisi', 'dalam_pengecekan', 'menunggu_sparepart',
            'sedang_diperbaiki', 'selesai_perbaikan', 'menunggu_verifikasi_selesai', 'perbaikan_ulang', 'selesai'])
            ->mapWithKeys(fn ($status) => [$status => [$status]])->all();
    }

    #[DataProvider('statusProvider')]
    public function test_detail_and_lists_render_for_every_status(string $status): void
    {
        $laporan = $this->laporan($status, ['id_teknisi_aktif' => $this->teknisi->id_user]);

        $this->actingAs($this->operator)->get(route('laporan.show', $laporan))->assertOk()->assertSee('Riwayat proses');
        $this->get(route('laporan.index'))->assertOk()->assertSee($laporan->nomor_tiket);
        $this->actingAs($this->leader)->get(route('leader.laporan.index'))->assertOk()->assertSee($laporan->nomor_tiket);
        $ceo = $this->makeUser('CEO');
        $this->actingAs($ceo)->get(route('ceo.laporan.show', $laporan))->assertOk()->assertSee('Riwayat proses');
        $this->get(route('ceo.laporan.index', ['periode' => 'all']))->assertOk()->assertSee($laporan->nomor_tiket);
    }
}
