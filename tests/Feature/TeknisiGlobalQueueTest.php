<?php

namespace Tests\Feature;

use App\Models\LaporanKerusakan;
use App\Models\LeaderLine;
use App\Models\PengalihanTeknisi;
use App\Models\RiwayatPerbaikan;
use App\Models\Role;
use App\Models\Shift;
use App\Models\TeknisiLine;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class TeknisiGlobalQueueTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $operatorLineA;

    protected User $operatorLineB;

    protected User $leaderLineA;

    protected User $leaderLineB;

    protected User $teknisiLineA;

    protected User $teknisiLineB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();

        $this->operatorLineA = $this->makeUser('Operator');
        $this->operatorLineB = $this->makeUser('Operator');
        $this->leaderLineA = $this->makeUser('Leader Area');
        $this->leaderLineB = $this->makeUser('Leader Area');
        $this->teknisiLineA = $this->makeUser('Teknisi');
        $this->teknisiLineB = $this->makeUser('Teknisi');

        $shift = $this->master['shift']->id_shift;

        $this->placeOperator($this->operatorLineA, $this->master['lineA']->id_line_produksi, $shift);
        $this->placeOperator($this->operatorLineB, $this->master['lineB']->id_line_produksi, $shift);
        $this->placeLeader($this->leaderLineA, $this->master['lineA']->id_line_produksi, $shift);
        $this->placeLeader($this->leaderLineB, $this->master['lineB']->id_line_produksi, $shift);
        $this->placeTeknisi($this->teknisiLineA, $this->master['lineA']->id_line_produksi, $shift);
        $this->placeTeknisi($this->teknisiLineB, $this->master['lineB']->id_line_produksi, $shift);
    }

    protected function makeQueueReport(
        User $operator,
        string $mesinKey,
        array $attributes = []
    ): LaporanKerusakan {
        return $this->makeReport($operator, $this->master[$mesinKey], array_merge([
            'status_laporan' => 'disetujui_leader',
        ], $attributes));
    }

    protected function queueIds($response): array
    {
        return $response->viewData('laporan')
            ->getCollection()
            ->pluck('id_laporan_kerusakan')
            ->all();
    }

    protected function moveTeknisiPlacement(
        User $teknisi,
        int $fromLineId,
        int $toLineId
    ): void {
        TeknisiLine::where('id_user', $teknisi->id_user)
            ->where('id_line_produksi', $fromLineId)
            ->update([
                'tanggal_berakhir' => now()->subDay()->toDateString(),
            ]);

        $this->placeTeknisi(
            $teknisi,
            $toLineId,
            $this->master['shift']->id_shift
        );
    }

    protected function approveInitial(
        LaporanKerusakan $laporan,
        User $leader
    ): void {
        VerifikasiLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $leader->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
            'catatan_verifikasi' => 'Disetujui untuk diproses.',
        ]);
    }

    public function test_global_queue_shows_all_approved_reports_from_all_lines(): void
    {
        $reportA = $this->makeQueueReport($this->operatorLineA, 'mesinA');
        $reportB = $this->makeQueueReport($this->operatorLineB, 'mesinB');
        $reportC = $this->makeQueueReport($this->operatorLineB, 'mesinC');

        $notQueue = $this->makeReport($this->operatorLineB, $this->master['mesinB'], [
            'status_laporan' => 'menunggu_verifikasi_leader',
        ]);

        $response = $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index'))
            ->assertOk();

        $ids = $this->queueIds($response);
        $this->assertContains($reportA->id_laporan_kerusakan, $ids);
        $this->assertContains($reportB->id_laporan_kerusakan, $ids);
        $this->assertContains($reportC->id_laporan_kerusakan, $ids);
        $this->assertNotContains($notQueue->id_laporan_kerusakan, $ids);

        $response->assertSee($reportA->nomor_tiket)
            ->assertSee($reportB->nomor_tiket)
            ->assertSee($reportC->nomor_tiket)
            ->assertDontSee($notQueue->nomor_tiket);

        // Detail antrean global lintas line dapat dibuka teknisi.
        $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.show', $reportB))
            ->assertOk()
            ->assertSee($reportB->nomor_tiket);
    }

    public function test_queue_orders_active_placement_then_unassigned_other_lines_then_existing_sort(): void
    {
        $activeLow = $this->makeQueueReport($this->operatorLineA, 'mesinA', [
            'tingkat_urgensi' => 'rendah',
        ]);
        $otherKritis = $this->makeQueueReport($this->operatorLineB, 'mesinB', [
            'tingkat_urgensi' => 'kritis',
        ]);
        $otherSedang = $this->makeQueueReport($this->operatorLineB, 'mesinC', [
            'tingkat_urgensi' => 'sedang',
        ]);
        $ownOther = $this->makeReport($this->operatorLineB, $this->master['mesinC'], [
            'status_laporan' => 'dalam_pengecekan',
            'id_teknisi_aktif' => $this->teknisiLineA->id_user,
            'tingkat_urgensi' => 'kritis',
        ]);

        DB::table('laporan_kerusakan')->where('id_laporan_kerusakan', $activeLow->id_laporan_kerusakan)
            ->update(['updated_at' => now()->subDays(5)]);
        DB::table('laporan_kerusakan')->where('id_laporan_kerusakan', $otherKritis->id_laporan_kerusakan)
            ->update(['updated_at' => now()->subDay()]);
        DB::table('laporan_kerusakan')->where('id_laporan_kerusakan', $otherSedang->id_laporan_kerusakan)
            ->update(['updated_at' => now()->subDays(2)]);
        DB::table('laporan_kerusakan')->where('id_laporan_kerusakan', $ownOther->id_laporan_kerusakan)
            ->update(['updated_at' => now()->subDays(3)]);

        $prioritas = $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index', ['sort' => 'prioritas']))
            ->assertOk();
        $this->assertSame([
            $activeLow->id_laporan_kerusakan,
            $otherKritis->id_laporan_kerusakan,
            $otherSedang->id_laporan_kerusakan,
            $ownOther->id_laporan_kerusakan,
        ], $this->queueIds($prioritas));

        $terlama = $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index', ['sort' => 'terlama']))
            ->assertOk();
        $this->assertSame([
            $activeLow->id_laporan_kerusakan,
            $otherSedang->id_laporan_kerusakan,
            $otherKritis->id_laporan_kerusakan,
            $ownOther->id_laporan_kerusakan,
        ], $this->queueIds($terlama));

        $default = $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index'))
            ->assertOk();
        $this->assertSame([
            $activeLow->id_laporan_kerusakan,
            $otherKritis->id_laporan_kerusakan,
            $otherSedang->id_laporan_kerusakan,
            $ownOther->id_laporan_kerusakan,
        ], $this->queueIds($default));
    }

    public function test_multiple_active_placements_do_not_duplicate_queue_rows(): void
    {
        $secondShift = Shift::create([
            'nama_shift' => 'Malam',
            'jam_mulai' => '22:00:00',
            'jam_selesai' => '06:00:00',
            'warna' => '#6366f1',
            'status_aktif' => true,
        ]);

        // Dua penempatan aktif pada line yang sama (shift berbeda) dan satu
        // penempatan aktif pada line lain.
        $this->placeTeknisi(
            $this->teknisiLineA,
            $this->master['lineA']->id_line_produksi,
            $secondShift->id_shift
        );
        $this->placeTeknisi(
            $this->teknisiLineA,
            $this->master['lineC']->id_line_produksi,
            $this->master['shift']->id_shift
        );

        $reportA = $this->makeQueueReport($this->operatorLineA, 'mesinA');
        $reportC = $this->makeQueueReport($this->operatorLineB, 'mesinC');
        $reportB = $this->makeQueueReport($this->operatorLineB, 'mesinB');

        $response = $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index', ['sort' => 'prioritas']))
            ->assertOk();

        $ids = $this->queueIds($response);
        $this->assertSame(3, count($ids));
        $this->assertSame(1, collect($ids)->where(fn ($id) => $id === $reportA->id_laporan_kerusakan)->count());
        $this->assertSame(1, collect($ids)->where(fn ($id) => $id === $reportC->id_laporan_kerusakan)->count());
        $this->assertSame(1, collect($ids)->where(fn ($id) => $id === $reportB->id_laporan_kerusakan)->count());
        $this->assertSame([
            $reportA->id_laporan_kerusakan,
            $reportC->id_laporan_kerusakan,
            $reportB->id_laporan_kerusakan,
        ], $ids);
    }

    public function test_technician_without_placement_sees_global_queue_without_placement_priority(): void
    {
        $unplaced = $this->makeUser('Teknisi');

        $low = $this->makeQueueReport($this->operatorLineA, 'mesinA', [
            'tingkat_urgensi' => 'rendah',
        ]);
        $tinggi = $this->makeQueueReport($this->operatorLineB, 'mesinB', [
            'tingkat_urgensi' => 'tinggi',
        ]);
        $kritis = $this->makeQueueReport($this->operatorLineB, 'mesinC', [
            'tingkat_urgensi' => 'kritis',
        ]);

        $response = $this->actingAs($unplaced)
            ->get(route('teknisi.laporan.index', ['sort' => 'prioritas']))
            ->assertOk();

        $this->assertSame([
            $kritis->id_laporan_kerusakan,
            $tinggi->id_laporan_kerusakan,
            $low->id_laporan_kerusakan,
        ], $this->queueIds($response));
        $response->assertDontSee('Tugas di Line Anda');
    }

    public function test_cross_line_take_requires_password_and_creates_responsibility_without_placement_change(): void
    {
        $reportB = $this->makeQueueReport($this->operatorLineB, 'mesinB');
        $ticket = $reportB->nomor_tiket;

        $this->actingAs($this->teknisiLineA)
            ->from(route('teknisi.laporan.index'))
            ->post(route('teknisi.laporan.take', $reportB), ['password' => 'salah'])
            ->assertSessionHasErrors('laporan');

        $this->assertSame('disetujui_leader', $reportB->fresh()->status_laporan);
        $this->assertSame(0, RiwayatPerbaikan::count());

        $this->actingAs($this->teknisiLineA)
            ->from(route('teknisi.laporan.index'))
            ->post(route('teknisi.laporan.take', $reportB), ['password' => 'Password123'])
            ->assertSessionHas('success');

        $fresh = $reportB->fresh();
        $this->assertSame('diambil_teknisi', $fresh->status_laporan);
        $this->assertSame($this->teknisiLineA->id_user, $fresh->id_teknisi_aktif);
        $this->assertSame($ticket, $fresh->nomor_tiket);
        $this->assertDatabaseHas('riwayat_perbaikan', [
            'id_laporan_kerusakan' => $reportB->id_laporan_kerusakan,
            'id_user' => $this->teknisiLineA->id_user,
            'status_pekerjaan' => 'pending',
        ]);

        $teknisiLines = TeknisiLine::where('id_user', $this->teknisiLineA->id_user)->get();
        $this->assertSame(1, $teknisiLines->count());
        $this->assertSame($this->master['lineA']->id_line_produksi, $teknisiLines->first()->id_line_produksi);
    }

    public function test_responsibility_follows_technician_after_placement_move_and_isolates_other_technician(): void
    {
        $reportB = $this->makeQueueReport($this->operatorLineB, 'mesinB');
        $ticket = $reportB->nomor_tiket;

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.take', $reportB), ['password' => 'Password123'])
            ->assertSessionHas('success');

        // Pindahkan penempatan teknisi dari Line A ke Line C.
        $this->moveTeknisiPlacement(
            $this->teknisiLineA,
            $this->master['lineA']->id_line_produksi,
            $this->master['lineC']->id_line_produksi
        );

        $this->assertSame($this->teknisiLineA->id_user, $reportB->fresh()->id_teknisi_aktif);

        // Teknisi A tetap melihat tiket lintas line pada daftar pekerjaan.
        $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index'))
            ->assertOk()
            ->assertSee($ticket);

        $this->actingAs($this->teknisiLineA)
            ->get(route('laporan.show', $reportB))
            ->assertOk()
            ->assertSee('Update Status Perbaikan')
            ->assertSee('name="status_pekerjaan"', false);

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.update', $reportB), [
                'status_pekerjaan' => 'dalam_pengecekan',
                'tindakan' => 'Pengecekan lintas line setelah pindah penempatan.',
            ])
            ->assertSessionHas('success');

        $this->assertSame('dalam_pengecekan', $reportB->fresh()->status_laporan);
        $this->assertSame($this->teknisiLineA->id_user, $reportB->fresh()->id_teknisi_aktif);

        // Teknisi B yang ditempatkan pada line laporan tidak dapat mengakses
        // atau mengubah tiket yang menjadi tanggung jawab Teknisi A.
        $this->actingAs($this->teknisiLineB)
            ->get(route('laporan.show', $reportB))
            ->assertForbidden();

        $this->actingAs($this->teknisiLineB)
            ->get(route('teknisi.laporan.index'))
            ->assertOk()
            // Nomor tiket boleh ada di notifikasi header, tetapi tidak di daftar.
            ->assertViewHas('laporan', fn ($daftar) => !$daftar->contains('nomor_tiket', $ticket));

        $this->actingAs($this->teknisiLineB)
            ->post(route('teknisi.laporan.update', $reportB), [
                'status_pekerjaan' => 'sedang_diperbaiki',
            ])
            ->assertForbidden();

        $this->assertSame('dalam_pengecekan', $reportB->fresh()->status_laporan);
    }

    public function test_legacy_responsibility_uses_latest_history_only_and_work_history_is_consistent(): void
    {
        // id_teknisi_aktif terisi: riwayat lama milik teknisi lain tidak
        // memberi akses maupun kepemilikan.
        $primaryReport = $this->makeQueueReport($this->operatorLineA, 'mesinA', [
            'status_laporan' => 'dalam_pengecekan',
            'id_teknisi_aktif' => $this->teknisiLineA->id_user,
        ]);

        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $primaryReport->id_laporan_kerusakan,
            'id_user' => $this->teknisiLineB->id_user,
            'status_pekerjaan' => 'pending',
            'waktu_mulai' => now()->subHours(3),
        ]);

        // Legacy NULL: hanya riwayat terakhir yang menentukan penanggung jawab.
        $legacyReport = $this->makeQueueReport($this->operatorLineB, 'mesinB', [
            'status_laporan' => 'perbaikan_ulang',
            'id_teknisi_aktif' => null,
        ]);

        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $legacyReport->id_laporan_kerusakan,
            'id_user' => $this->teknisiLineB->id_user,
            'status_pekerjaan' => 'pending',
            'tindakan' => 'Riwayat lama milik Teknisi B.',
            'waktu_mulai' => now()->subHours(2),
        ]);
        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $legacyReport->id_laporan_kerusakan,
            'id_user' => $this->teknisiLineA->id_user,
            'status_pekerjaan' => 'selesai',
            'tindakan' => 'Riwayat terbaru milik Teknisi A.',
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->subMinutes(30),
        ]);

        // Teknisi B tidak boleh mengakses/mengubah kedua tiket, dan riwayat
        // laporannya tidak menampilkan tiket yang bukan tanggung jawabnya.
        $this->actingAs($this->teknisiLineB)
            ->get(route('teknisi.laporan.index'))
            ->assertOk()
            ->assertDontSee($primaryReport->nomor_tiket)
            ->assertDontSee($legacyReport->nomor_tiket);

        $historyB = $this->actingAs($this->teknisiLineB)
            ->get(route('laporan.index'))
            ->assertOk();
        $historyB->assertDontSee($primaryReport->nomor_tiket)
            ->assertDontSee($legacyReport->nomor_tiket);

        foreach ([$primaryReport, $legacyReport] as $report) {
            $this->actingAs($this->teknisiLineB)
                ->get(route('laporan.show', $report))
                ->assertForbidden();

            $this->actingAs($this->teknisiLineB)
                ->post(route('teknisi.laporan.update', $report), [
                    'status_pekerjaan' => 'dalam_pengecekan',
                ])
                ->assertForbidden();
        }

        // Teknisi A adalah penanggung jawab kedua tiket (primary + fallback).
        $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index'))
            ->assertOk()
            ->assertSee($primaryReport->nomor_tiket)
            ->assertSee($legacyReport->nomor_tiket);

        $historyA = $this->actingAs($this->teknisiLineA)
            ->get(route('laporan.index'))
            ->assertOk();
        $historyA->assertSee($primaryReport->nomor_tiket)
            ->assertSee($legacyReport->nomor_tiket);

        $this->actingAs($this->teknisiLineA)
            ->get(route('laporan.show', $legacyReport))
            ->assertOk()
            ->assertSee('Update Status Perbaikan');

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.update', $legacyReport), [
                'status_pekerjaan' => 'dalam_pengecekan',
                'tindakan' => 'Melanjutkan perbaikan legacy.',
            ])
            ->assertSessionHas('success');

        $freshLegacy = $legacyReport->fresh();
        $this->assertSame('dalam_pengecekan', $freshLegacy->status_laporan);
        $this->assertSame($this->teknisiLineA->id_user, $freshLegacy->id_teknisi_aktif);
    }

    public function test_waiting_final_verification_stays_in_responsibility_list_without_update_form(): void
    {
        $reportB = $this->makeQueueReport($this->operatorLineB, 'mesinB');
        $ticket = $reportB->nomor_tiket;

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.take', $reportB), ['password' => 'Password123'])
            ->assertSessionHas('success');

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.update', $reportB), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Perbaikan selesai.',
                'waktu_mulai' => now()->subMinutes(20)->format('Y-m-d H:i:s'),
                'waktu_selesai' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHas('success');

        $fresh = $reportB->fresh();
        $this->assertSame('menunggu_verifikasi_selesai', $fresh->status_laporan);
        $this->assertSame($this->teknisiLineA->id_user, $fresh->id_teknisi_aktif);

        $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index'))
            ->assertOk()
            ->assertSee($ticket);

        $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index', ['status' => 'dikerjakan']))
            ->assertOk()
            ->assertSee($ticket);

        $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index', ['status' => 'perbaikan_ulang']))
            ->assertOk()
            ->assertDontSee($ticket);

        $this->actingAs($this->teknisiLineA)
            ->get(route('laporan.show', $reportB))
            ->assertOk()
            ->assertSee($ticket)
            ->assertDontSee('Update Status Perbaikan')
            ->assertDontSee('name="status_pekerjaan"', false);

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.update', $reportB), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Perbaikan selesai.',
            ])
            ->assertStatus(422);

        $this->actingAs($this->teknisiLineB)
            ->get(route('laporan.show', $reportB))
            ->assertForbidden();

        $this->actingAs($this->teknisiLineB)
            ->post(route('teknisi.laporan.update', $reportB), [
                'status_pekerjaan' => 'dalam_pengecekan',
            ])
            ->assertStatus(422);

        $this->assertSame('menunggu_verifikasi_selesai', $reportB->fresh()->status_laporan);
        $this->assertSame(2, RiwayatPerbaikan::where('id_laporan_kerusakan', $reportB->id_laporan_kerusakan)->count());
    }

    public function test_leader_rejection_restores_rework_same_technician_and_form(): void
    {
        $reportB = $this->makeQueueReport($this->operatorLineB, 'mesinB');
        $ticket = $reportB->nomor_tiket;

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.take', $reportB), ['password' => 'Password123'])
            ->assertSessionHas('success');

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.update', $reportB), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Perbaikan tahap awal.',
                'waktu_mulai' => now()->subMinutes(20)->format('Y-m-d H:i:s'),
                'waktu_selesai' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHas('success');

        $this->approveInitial($reportB, $this->leaderLineA);

        $this->actingAs($this->leaderLineA)
            ->post(route('leader.laporan.finalVerify', $reportB), [
                'hasil_verifikasi' => 'ditolak',
                'tingkat_urgensi' => 'sedang',
                'catatan_verifikasi' => 'Masih bergetar, perbaiki ulang.',
            ])
            ->assertSessionHas('success');

        $fresh = $reportB->fresh();
        $this->assertSame('perbaikan_ulang', $fresh->status_laporan);
        $this->assertSame($this->teknisiLineA->id_user, $fresh->id_teknisi_aktif);
        $this->assertSame($ticket, $fresh->nomor_tiket);

        $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index', ['status' => 'perbaikan_ulang']))
            ->assertOk()
            ->assertSee($ticket);

        $this->actingAs($this->teknisiLineA)
            ->get(route('laporan.show', $reportB))
            ->assertOk()
            ->assertSee('Update Status Perbaikan')
            ->assertSee('Masih bergetar, perbaiki ulang.');

        $this->actingAs($this->teknisiLineB)
            ->get(route('laporan.show', $reportB))
            ->assertForbidden();

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.update', $reportB), [
                'status_pekerjaan' => 'dalam_pengecekan',
                'tindakan' => 'Pengecekan ulang.',
                'waktu_mulai' => now()->subMinutes(10)->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHas('success');

        $this->assertSame('dalam_pengecekan', $reportB->fresh()->status_laporan);
        $this->assertSame($this->teknisiLineA->id_user, $reportB->fresh()->id_teknisi_aktif);
        $this->assertSame(3, RiwayatPerbaikan::where('id_laporan_kerusakan', $reportB->id_laporan_kerusakan)->count());
    }

    public function test_leader_approval_finishes_responsibility_while_preserving_history(): void
    {
        $reportB = $this->makeQueueReport($this->operatorLineB, 'mesinB');
        $ticket = $reportB->nomor_tiket;

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.take', $reportB), ['password' => 'Password123'])
            ->assertSessionHas('success');

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.update', $reportB), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Perbaikan selesai final.',
                'sparepart_diganti' => 'Bearing 6204',
                'waktu_mulai' => now()->subMinutes(20)->format('Y-m-d H:i:s'),
                'waktu_selesai' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHas('success');

        $this->approveInitial($reportB, $this->leaderLineA);

        $this->actingAs($this->leaderLineA)
            ->post(route('leader.laporan.finalVerify', $reportB), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertSessionHas('success');

        $fresh = $reportB->fresh();
        $this->assertSame('selesai', $fresh->status_laporan);
        $this->assertSame($ticket, $fresh->nomor_tiket);
        $this->assertSame(2, RiwayatPerbaikan::where('id_laporan_kerusakan', $reportB->id_laporan_kerusakan)->count());
        $this->assertDatabaseHas('riwayat_perbaikan', [
            'id_laporan_kerusakan' => $reportB->id_laporan_kerusakan,
            'id_user' => $this->teknisiLineA->id_user,
            'tindakan' => 'Perbaikan selesai final.',
        ]);

        $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index'))
            ->assertOk()
            // Nomor tiket boleh ada di notifikasi header, tetapi tidak di daftar.
            ->assertViewHas('laporan', fn ($daftar) => !$daftar->contains('nomor_tiket', $ticket));

        $this->actingAs($this->teknisiLineA)
            ->get(route('laporan.show', $reportB))
            ->assertOk()
            ->assertDontSee('Update Status Perbaikan')
            ->assertDontSee('name="status_pekerjaan"', false);

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.update', $reportB), [
                'status_pekerjaan' => 'dalam_pengecekan',
            ])
            ->assertStatus(422);

        $this->assertSame(2, RiwayatPerbaikan::where('id_laporan_kerusakan', $reportB->id_laporan_kerusakan)->count());
    }

    public function test_handover_moves_responsibility_cross_line_and_revokes_old_technician_access(): void
    {
        $recipient = $this->makeUser('Teknisi');
        $this->placeTeknisi(
            $recipient,
            $this->master['lineC']->id_line_produksi,
            $this->master['shift']->id_shift
        );

        $reportB = $this->makeReport($this->operatorLineB, $this->master['mesinB'], [
            'status_laporan' => 'dalam_pengecekan',
            'id_teknisi_aktif' => $this->teknisiLineA->id_user,
        ]);
        $ticket = $reportB->nomor_tiket;

        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $reportB->id_laporan_kerusakan,
            'id_user' => $this->teknisiLineA->id_user,
            'status_pekerjaan' => 'dalam_pengecekan',
            'tindakan' => 'Riwayat lama Teknisi A harus tetap ada.',
            'waktu_mulai' => now()->subHour(),
        ]);

        // Form pengalihan menampilkan teknisi aktif lintas line yang memiliki
        // permission laporan.repair dan tidak menampilkan penanggung jawab lama.
        $this->actingAs($this->leaderLineB)
            ->get(route('leader.laporan.handover.form', $reportB))
            ->assertOk()
            ->assertViewHas('teknisi', function ($teknisi) use ($recipient) {
                $ids = $teknisi->pluck('id_user')->all();

                return in_array($recipient->id_user, $ids, true)
                    && !in_array($this->teknisiLineA->id_user, $ids, true);
            });

        $this->actingAs($this->leaderLineB)
            ->post(route('leader.laporan.handover', $reportB), [
                'id_teknisi_baru' => $recipient->id_user,
                'alasan' => 'Perpindahan tanggung jawab lintas line.',
            ])
            ->assertRedirect(route('leader.laporan.show', $reportB->id_laporan_kerusakan))
            ->assertSessionHas('success');

        $fresh = $reportB->fresh();
        $this->assertSame($recipient->id_user, $fresh->id_teknisi_aktif);
        $this->assertSame('dalam_pengecekan', $fresh->status_laporan);
        $this->assertSame(1, PengalihanTeknisi::count());
        $this->assertDatabaseHas('pengalihan_teknisi', [
            'id_laporan_kerusakan' => $reportB->id_laporan_kerusakan,
            'id_teknisi_lama' => $this->teknisiLineA->id_user,
            'id_teknisi_baru' => $recipient->id_user,
            'id_leader' => $this->leaderLineB->id_user,
        ]);
        $this->assertDatabaseHas('riwayat_perbaikan', [
            'id_laporan_kerusakan' => $reportB->id_laporan_kerusakan,
            'id_user' => $this->teknisiLineA->id_user,
            'tindakan' => 'Riwayat lama Teknisi A harus tetap ada.',
        ]);
        $this->assertDatabaseHas('riwayat_perbaikan', [
            'id_laporan_kerusakan' => $reportB->id_laporan_kerusakan,
            'id_user' => $recipient->id_user,
            'status_pekerjaan' => 'pending',
        ]);

        // Teknisi lama kehilangan akses daftar, detail, dan update.
        $this->actingAs($this->teknisiLineA)
            ->get(route('teknisi.laporan.index'))
            ->assertOk()
            // Nomor tiket boleh ada di notifikasi header, tetapi tidak di daftar.
            ->assertViewHas('laporan', fn ($daftar) => !$daftar->contains('nomor_tiket', $ticket));

        $this->actingAs($this->teknisiLineA)
            ->get(route('laporan.show', $reportB))
            ->assertForbidden();

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.update', $reportB), [
                'status_pekerjaan' => 'sedang_diperbaiki',
            ])
            ->assertForbidden();

        // Teknisi penerima dapat bekerja lintas line meski ditempatkan di Line C.
        $this->actingAs($recipient)
            ->get(route('teknisi.laporan.index'))
            ->assertOk()
            ->assertSee($ticket);

        $this->actingAs($recipient)
            ->get(route('laporan.show', $reportB))
            ->assertOk()
            ->assertSee('Update Status Perbaikan');

        $this->actingAs($recipient)
            ->post(route('teknisi.laporan.update', $reportB), [
                'status_pekerjaan' => 'sedang_diperbaiki',
                'tindakan' => 'Dilanjutkan oleh penerima pengalihan.',
            ])
            ->assertSessionHas('success');

        $this->assertSame('sedang_diperbaiki', $reportB->fresh()->status_laporan);
        $this->assertSame($recipient->id_user, $reportB->fresh()->id_teknisi_aktif);
        $this->assertSame(3, RiwayatPerbaikan::where('id_laporan_kerusakan', $reportB->id_laporan_kerusakan)->count());
    }

    public function test_handover_rejects_inactive_and_unauthorized_recipients_and_non_authorized_leader(): void
    {
        $reportB = $this->makeReport($this->operatorLineB, $this->master['mesinB'], [
            'status_laporan' => 'sedang_diperbaiki',
            'id_teknisi_aktif' => $this->teknisiLineA->id_user,
        ]);

        $inactiveTeknisi = $this->makeUser('Teknisi', ['status_aktif' => false]);
        $this->actingAs($this->leaderLineB)
            ->post(route('leader.laporan.handover', $reportB), [
                'id_teknisi_baru' => $inactiveTeknisi->id_user,
                'alasan' => 'Tidak valid.',
            ])
            ->assertStatus(422);

        $operator = $this->makeUser('Operator');
        $this->actingAs($this->leaderLineB)
            ->post(route('leader.laporan.handover', $reportB), [
                'id_teknisi_baru' => $operator->id_user,
                'alasan' => 'Tidak valid.',
            ])
            ->assertStatus(422);

        // Leader di line lain tidak berwenang mengalihkan laporan Line B.
        $this->actingAs($this->leaderLineA)
            ->post(route('leader.laporan.handover', $reportB), [
                'id_teknisi_baru' => $this->teknisiLineB->id_user,
                'alasan' => 'Tidak berwenang.',
            ])
            ->assertForbidden();

        $this->assertSame($this->teknisiLineA->id_user, $reportB->fresh()->id_teknisi_aktif);
        $this->assertSame(0, PengalihanTeknisi::count());
    }

    public function test_double_take_race_leaves_single_responsible_technician_and_history(): void
    {
        $reportB = $this->makeQueueReport($this->operatorLineB, 'mesinB');

        $this->actingAs($this->teknisiLineA)
            ->post(route('teknisi.laporan.take', $reportB), ['password' => 'Password123'])
            ->assertSessionHas('success');

        $this->actingAs($this->teknisiLineB)
            ->post(route('teknisi.laporan.take', $reportB), ['password' => 'Password123'])
            ->assertStatus(422);

        $fresh = $reportB->fresh();
        $this->assertSame('diambil_teknisi', $fresh->status_laporan);
        $this->assertSame($this->teknisiLineA->id_user, $fresh->id_teknisi_aktif);
        $this->assertSame(1, RiwayatPerbaikan::where('id_laporan_kerusakan', $reportB->id_laporan_kerusakan)->count());
        $this->assertDatabaseMissing('riwayat_perbaikan', [
            'id_laporan_kerusakan' => $reportB->id_laporan_kerusakan,
            'id_user' => $this->teknisiLineB->id_user,
        ]);
    }

    public function test_role_security_and_active_permission_are_enforced_on_technician_endpoints(): void
    {
        $reportB = $this->makeQueueReport($this->operatorLineB, 'mesinB');

        // Tahap di luar antrean/tanggung jawab teknisi tetap ditolak meski
        // teknisi ditempatkan pada line laporan.
        $waitingInitial = $this->makeReport($this->operatorLineA, $this->master['mesinA'], [
            'status_laporan' => 'menunggu_verifikasi_leader',
        ]);
        $rejectedInitial = $this->makeReport($this->operatorLineA, $this->master['mesinA'], [
            'status_laporan' => 'ditolak_leader',
        ]);

        foreach ([$waitingInitial, $rejectedInitial] as $disallowed) {
            $this->actingAs($this->teknisiLineA)
                ->get(route('laporan.show', $disallowed))
                ->assertForbidden();

            $this->actingAs($this->teknisiLineA)
                ->get(route('teknisi.laporan.show', $disallowed))
                ->assertForbidden();
        }

        foreach ([$this->operatorLineA, $this->leaderLineA] as $actor) {
            $this->actingAs($actor)
                ->get(route('teknisi.laporan.index'))
                ->assertForbidden();

            $this->actingAs($actor)
                ->get(route('teknisi.laporan.show', $reportB))
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('teknisi.laporan.take', $reportB), ['password' => 'Password123'])
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('teknisi.laporan.update', $reportB), [
                    'status_pekerjaan' => 'dalam_pengecekan',
                ])
                ->assertForbidden();
        }

        // Role dengan token permission queue saja dapat melihat antrean/detail,
        // tetapi tidak dapat mengambil/memperbarui tiket.
        $queueOnlyRole = Role::create([
            'nama_role' => 'Teknisi Queue Only',
            'hak_akses' => 'laporan.queue',
            'deskripsi' => 'Hanya antrean',
        ]);
        $queueOnlyUser = $this->makeUser('Teknisi');
        $queueOnlyUser->update(['id_role' => $queueOnlyRole->id_role]);

        $this->actingAs($queueOnlyUser)
            ->get(route('teknisi.laporan.index'))
            ->assertOk()
            ->assertSee($reportB->nomor_tiket);

        $this->actingAs($queueOnlyUser)
            ->get(route('teknisi.laporan.show', $reportB))
            ->assertOk();

        $this->actingAs($queueOnlyUser)
            ->post(route('teknisi.laporan.take', $reportB), ['password' => 'Password123'])
            ->assertForbidden();

        $this->actingAs($queueOnlyUser)
            ->post(route('teknisi.laporan.update', $reportB), [
                'status_pekerjaan' => 'dalam_pengecekan',
            ])
            ->assertForbidden();

        // Akun nonaktif ditolak dan diarahkan ke login.
        $inactiveTeknisi = $this->makeUser('Teknisi', ['status_aktif' => false]);
        $this->actingAs($inactiveTeknisi)
            ->get(route('teknisi.laporan.index'))
            ->assertRedirect(route('login'));

        $this->assertSame('disetujui_leader', $reportB->fresh()->status_laporan);
        $this->assertNull($reportB->fresh()->id_teknisi_aktif);
    }
}
