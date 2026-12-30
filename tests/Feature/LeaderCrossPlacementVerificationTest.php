<?php

namespace Tests\Feature;

use App\Models\LaporanKerusakan;
use App\Models\LeaderLine;
use App\Models\RiwayatPerbaikan;
use App\Models\Role;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class LeaderCrossPlacementVerificationTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $operatorLineB;

    protected User $leaderA;

    protected User $leaderB;

    protected User $teknisiLineB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();

        $this->operatorLineB = $this->makeUser('Operator');
        $this->placeOperator(
            $this->operatorLineB,
            $this->master['lineB']->id_line_produksi,
            $this->master['shift']->id_shift
        );

        $this->leaderA = $this->makeUser('Leader Area');
        $this->placeLeader(
            $this->leaderA,
            $this->master['lineA']->id_line_produksi,
            $this->master['shift']->id_shift
        );

        $this->leaderB = $this->makeUser('Leader Area');
        $this->placeLeader(
            $this->leaderB,
            $this->master['lineB']->id_line_produksi,
            $this->master['shift']->id_shift
        );

        $this->teknisiLineB = $this->makeUser('Teknisi');
        $this->placeTeknisi(
            $this->teknisiLineB,
            $this->master['lineB']->id_line_produksi,
            $this->master['shift']->id_shift
        );
    }

    protected function makeLineBReport(array $attributes = []): LaporanKerusakan
    {
        return $this->makeReport(
            $this->operatorLineB,
            $this->master['mesinB'],
            $attributes
        );
    }

    protected function approveInitial(
        LaporanKerusakan $laporan,
        User $leader,
        ?string $catatan = null
    ): void {
        $this->actingAs($leader)
            ->post(route('leader.laporan.verify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
                'catatan_verifikasi' => $catatan,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    protected function moveLeaderPlacement(
        User $leader,
        int $fromLineId,
        int $toLineId
    ): void {
        LeaderLine::where('id_user', $leader->id_user)
            ->where('id_line_produksi', $fromLineId)
            ->update([
                'tanggal_berakhir' => now()->subDay()->toDateString(),
            ]);

        $this->placeLeader(
            $leader,
            $toLineId,
            $this->master['shift']->id_shift
        );
    }

    protected function completeTechnicianRepair(
        LaporanKerusakan $laporan,
        User $teknisi
    ): void {
        $fresh = $laporan->fresh();

        if ($fresh->status_laporan === 'disetujui_leader') {
            $this->actingAs($teknisi)
                ->post(route('teknisi.laporan.take', $laporan), [
                    'password' => 'Password123',
                ])
                ->assertSessionHas('success');
        } elseif ($fresh->status_laporan === 'perbaikan_ulang') {
            $this->actingAs($teknisi)
                ->post(route('teknisi.laporan.update', $laporan), [
                    'status_pekerjaan' => 'dalam_pengecekan',
                    'tindakan' => 'Pengecekan ulang setelah perbaikan ulang.',
                    'catatan' => 'Memulai penanganan tahap berikutnya.',
                    'waktu_mulai' => now()->subMinutes(20)->format('Y-m-d H:i:s'),
                ])
                ->assertSessionHas('success');
        }

        $this->actingAs($teknisi)
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Perbaikan selesai dikerjakan.',
                'sparepart_diganti' => 'Bearing 6204',
                'catatan' => 'Siap diverifikasi akhir oleh Leader.',
                'waktu_mulai' => now()->subMinutes(15)->format('Y-m-d H:i:s'),
                'waktu_selesai' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHas('success');

        $this->assertSame(
            'menunggu_verifikasi_selesai',
            $laporan->fresh()->status_laporan
        );
    }

    public function test_leader_can_view_and_initial_verify_report_from_another_line(): void
    {
        $laporan = $this->makeLineBReport();
        $ticket = $laporan->nomor_tiket;

        // Leader A ditempatkan di Line A, laporan berada di Line B.
        $this->actingAs($this->leaderA)
            ->get(route('leader.laporan.index'))
            ->assertOk()
            ->assertSee($ticket);

        $this->actingAs($this->leaderA)
            ->get(route('leader.laporan.show', $laporan))
            ->assertOk()
            ->assertSee($ticket)
            ->assertSee('Verifikasi Awal Laporan');

        $this->approveInitial($laporan, $this->leaderA, 'Laporan valid.');

        $fresh = $laporan->fresh();
        $this->assertSame('disetujui_leader', $fresh->status_laporan);
        $this->assertSame('tinggi', $fresh->tingkat_urgensi);
        $this->assertDatabaseHas('verifikasi_laporan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $this->leaderA->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
        ]);

        // Penempatan aktif tidak lagi menjadi syarat verifikasi awal.
        $this->leaderA->leaderLines()->update([
            'tanggal_berakhir' => now()->subDay()->toDateString(),
        ]);

        $laporanLain = $this->makeLineBReport();
        $this->approveInitial($laporanLain, $this->leaderA);

        $this->assertSame('disetujui_leader', $laporanLain->fresh()->status_laporan);
        $this->assertDatabaseHas('verifikasi_laporan', [
            'id_laporan_kerusakan' => $laporanLain->id_laporan_kerusakan,
            'id_leader' => $this->leaderA->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
        ]);
    }

    public function test_leader_list_only_contains_reports_the_leader_may_open(): void
    {
        $laporan = $this->makeLineBReport();
        $diverifikasi = $this->makeLineBReport();
        $this->approveInitial($diverifikasi, $this->leaderA);

        $diDaftar = fn ($leader, $item) => $this->actingAs($leader)
            ->get(route('leader.laporan.index'))
            ->assertOk()
            ->viewData('laporan')
            ->contains('id_laporan_kerusakan', $item->id_laporan_kerusakan);

        foreach (array_keys(config('laporin.report_statuses')) as $status) {
            $laporan->update(['status_laporan' => $status]);
            $menunggu = $status === 'menunggu_verifikasi_leader';

            // Leader A di Line A, Leader B di Line B, laporan di Line B.
            foreach ([[$this->leaderA, $menunggu], [$this->leaderB, true]] as [$leader, $boleh]) {
                $this->assertSame($boleh, $diDaftar($leader, $laporan), "Daftar: {$status}");
                $this->actingAs($leader)
                    ->get(route('laporan.show', $laporan))
                    ->assertStatus($boleh ? 200 : 403);
            }
        }

        // Laporan line lain yang pernah diverifikasinya tetap ada di daftar.
        $this->assertTrue($diDaftar($this->leaderA, $diverifikasi));
    }

    public function test_initial_approver_can_still_final_verify_after_placement_move(): void
    {
        $laporan = $this->makeLineBReport();

        $this->approveInitial($laporan, $this->leaderA);

        // Leader A dipindahkan dari Line A ke Line C.
        $this->moveLeaderPlacement(
            $this->leaderA,
            $this->master['lineA']->id_line_produksi,
            $this->master['lineC']->id_line_produksi
        );

        $this->completeTechnicianRepair($laporan, $this->teknisiLineB);

        $this->actingAs($this->leaderA)
            ->get(route('leader.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Verifikasi Akhir Perbaikan');

        $this->actingAs($this->leaderA)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('selesai', $laporan->fresh()->status_laporan);
        $this->assertDatabaseHas('verifikasi_laporan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $this->leaderA->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
        ]);
        $this->assertDatabaseHas('verifikasi_laporan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $this->leaderA->id_user,
            'jenis_verifikasi' => 'verifikasi_akhir',
            'hasil_verifikasi' => 'disetujui',
        ]);
        $this->assertSame(
            2,
            VerifikasiLaporan::where(
                'id_laporan_kerusakan',
                $laporan->id_laporan_kerusakan
            )->count()
        );
    }

    public function test_other_leader_placed_on_report_line_cannot_take_over_final_verification(): void
    {
        $laporan = $this->makeLineBReport();

        $this->approveInitial($laporan, $this->leaderA);
        $this->completeTechnicianRepair($laporan, $this->teknisiLineB);

        // Leader B memiliki penempatan aktif pada Line B (line laporan), tetapi
        // bukan Leader yang menyetujui verifikasi awal.
        $this->actingAs($this->leaderB)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertForbidden();

        $fresh = $laporan->fresh();
        $this->assertSame('menunggu_verifikasi_selesai', $fresh->status_laporan);
        $this->assertDatabaseMissing('verifikasi_laporan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $this->leaderB->id_user,
        ]);
        $this->assertSame(
            1,
            VerifikasiLaporan::where(
                'id_laporan_kerusakan',
                $laporan->id_laporan_kerusakan
            )->count()
        );

        // Meskipun penempatan aktif mengizinkan detail, form verifikasi akhir
        // tidak ditampilkan untuk Leader yang bukan pemilik.
        $this->actingAs($this->leaderB)
            ->get(route('leader.laporan.show', $laporan))
            ->assertOk()
            ->assertDontSee(route('leader.laporan.finalVerify', $laporan), false);

        $this->actingAs($this->leaderB)
            ->get(route('leader.laporan.history'))
            ->assertOk()
            // Nomor tiket boleh ada di notifikasi header, tetapi tidak di daftar.
            ->assertViewHas('laporan', fn ($daftar) => $daftar->total() === 0);

        // Leader tanpa penempatan pada line laporan dan tanpa riwayat
        // verifikasi tetap tidak dapat membuka laporan di luar antrean awal.
        $leaderOther = $this->makeUser('Leader Area');

        $this->actingAs($leaderOther)
            ->get(route('leader.laporan.show', $laporan))
            ->assertForbidden();

        $this->actingAs($leaderOther)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertForbidden();

        $this->assertSame('menunggu_verifikasi_selesai', $laporan->fresh()->status_laporan);
    }

    public function test_history_shows_report_once_and_displays_actual_leader_identity_after_placement_change(): void
    {
        $laporan = $this->makeLineBReport();

        $this->approveInitial($laporan, $this->leaderA);
        $this->moveLeaderPlacement(
            $this->leaderA,
            $this->master['lineA']->id_line_produksi,
            $this->master['lineC']->id_line_produksi
        );

        $history = $this->actingAs($this->leaderA)
            ->get(route('leader.laporan.history'))
            ->assertOk()
            ->assertSee($laporan->nomor_tiket)
            ->assertSee($this->leaderA->nama_user)
            ->assertSee('Verifikasi Awal');

        $history->assertViewHas('laporan', function ($laporanCollection) use ($laporan) {
            return $laporanCollection->total() === 1
                && $laporanCollection->pluck('id_laporan_kerusakan')->all()
                    === [$laporan->id_laporan_kerusakan];
        });

        // Simpan hasil perbaikan lalu lakukan verifikasi akhir oleh Leader A.
        $this->completeTechnicianRepair($laporan, $this->teknisiLineB);

        $this->actingAs($this->leaderA)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Dua catatan verifikasi (awal dan akhir) tetap satu laporan di riwayat.
        $historyAfterFinal = $this->actingAs($this->leaderA)
            ->get(route('leader.laporan.history'))
            ->assertOk()
            ->assertSee($laporan->nomor_tiket)
            ->assertSee($this->leaderA->nama_user)
            ->assertSee('Verifikasi Awal')
            ->assertSee('Verifikasi Akhir');

        $historyAfterFinal->assertViewHas('laporan', function ($laporanCollection) use ($laporan) {
            return $laporanCollection->total() === 1
                && $laporanCollection->pluck('id_laporan_kerusakan')->all()
                    === [$laporan->id_laporan_kerusakan];
        });

        $this->assertSame(
            2,
            VerifikasiLaporan::where(
                'id_laporan_kerusakan',
                $laporan->id_laporan_kerusakan
            )->where('id_leader', $this->leaderA->id_user)->count()
        );

        $this->actingAs($this->leaderA)
            ->get(route('leader.laporan.show', $laporan))
            ->assertOk()
            ->assertSee($this->leaderA->nama_user);
    }

    public function test_repeated_rework_cycles_keep_final_owner_and_append_verification_history(): void
    {
        $laporan = $this->makeLineBReport();
        $ticket = $laporan->nomor_tiket;

        $this->approveInitial($laporan, $this->leaderA);
        $this->moveLeaderPlacement(
            $this->leaderA,
            $this->master['lineA']->id_line_produksi,
            $this->master['lineC']->id_line_produksi
        );

        // Siklus 1: teknisi selesai, Leader A menolak verifikasi akhir.
        $this->completeTechnicianRepair($laporan, $this->teknisiLineB);

        $this->actingAs($this->leaderA)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'ditolak',
                'tingkat_urgensi' => 'tinggi',
                'catatan_verifikasi' => 'Masih ada getaran saat diuji.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('perbaikan_ulang', $laporan->fresh()->status_laporan);
        $this->assertSame($ticket, $laporan->fresh()->nomor_tiket);

        // Teknisi menyelesaikan perbaikan ulang.
        $this->completeTechnicianRepair($laporan, $this->teknisiLineB);

        // Leader B pada line laporan tetap tidak dapat mengambil alih.
        $this->actingAs($this->leaderB)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertForbidden();

        $this->assertSame('menunggu_verifikasi_selesai', $laporan->fresh()->status_laporan);

        // Siklus 2: Leader A kembali menolak, lalu teknisi menyelesaikan lagi.
        $this->actingAs($this->leaderA)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'ditolak',
                'tingkat_urgensi' => 'tinggi',
                'catatan_verifikasi' => 'Pengunci masih longgar.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('perbaikan_ulang', $laporan->fresh()->status_laporan);

        $this->completeTechnicianRepair($laporan, $this->teknisiLineB);

        $this->actingAs($this->leaderB)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertForbidden();

        $this->actingAs($this->leaderA)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame('selesai', $fresh->status_laporan);
        $this->assertSame($ticket, $fresh->nomor_tiket);

        // Semua riwayat verifikasi bersifat append-only dan milik Leader A.
        $verifications = VerifikasiLaporan::where(
            'id_laporan_kerusakan',
            $laporan->id_laporan_kerusakan
        )->orderBy('id_verifikasi')->get();

        $this->assertSame(4, $verifications->count());
        $this->assertSame(
            ['verifikasi_awal', 'verifikasi_akhir', 'verifikasi_akhir', 'verifikasi_akhir'],
            $verifications->pluck('jenis_verifikasi')->all()
        );
        $this->assertSame(
            ['disetujui', 'ditolak', 'ditolak', 'disetujui'],
            $verifications->pluck('hasil_verifikasi')->all()
        );
        $this->assertSame(
            [
                $this->leaderA->id_user,
                $this->leaderA->id_user,
                $this->leaderA->id_user,
                $this->leaderA->id_user,
            ],
            $verifications->pluck('id_leader')->map(fn ($id) => (int) $id)->all()
        );
        $this->assertSame(
            0,
            VerifikasiLaporan::where(
                'id_laporan_kerusakan',
                $laporan->id_laporan_kerusakan
            )->where('id_leader', $this->leaderB->id_user)->count()
        );

        // Riwayat perbaikan teknisi tetap utuh pada tiket yang sama.
        $this->assertSame(
            6,
            RiwayatPerbaikan::where(
                'id_laporan_kerusakan',
                $laporan->id_laporan_kerusakan
            )->count()
        );

        $history = $this->actingAs($this->leaderA)
            ->get(route('leader.laporan.history'))
            ->assertOk()
            ->assertSee($ticket)
            ->assertSee($this->leaderA->nama_user);

        $history->assertViewHas('laporan', function ($laporanCollection) {
            return $laporanCollection->total() === 1;
        });

        $this->actingAs($this->leaderB)
            ->get(route('leader.laporan.history'))
            ->assertOk()
            // Nomor tiket boleh ada di notifikasi header, tetapi tidak di daftar.
            ->assertViewHas('laporan', fn ($daftar) => $daftar->total() === 0);
    }

    public function test_leader_without_verify_permission_and_inactive_leader_cannot_verify(): void
    {
        $laporan = $this->makeLineBReport();

        $limitedRole = Role::create([
            'nama_role' => 'Leader Tanpa Verifikasi',
            'hak_akses' => 'dashboard.view',
            'deskripsi' => 'Hanya dashboard, tanpa hak verifikasi.',
        ]);
        $limitedLeader = $this->makeUser('Leader Tanpa Verifikasi');
        $this->placeLeader(
            $limitedLeader,
            $this->master['lineB']->id_line_produksi,
            $this->master['shift']->id_shift
        );

        $this->assertTrue($limitedRole->exists);
        $this->assertFalse($limitedLeader->hasPermission('laporan.verify'));
        $this->assertFalse($limitedLeader->hasPermission('laporan.final_verify'));

        $this->actingAs($limitedLeader)
            ->get(route('leader.laporan.index'))
            ->assertForbidden();

        $this->actingAs($limitedLeader)
            ->post(route('leader.laporan.verify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertForbidden();

        $this->actingAs($limitedLeader)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertForbidden();

        $this->assertSame('menunggu_verifikasi_leader', $laporan->fresh()->status_laporan);
        $this->assertSame(0, VerifikasiLaporan::count());

        // Akun nonaktif tidak dapat memakai hak verifikasi meski role-nya memiliki permission.
        $inactiveLeader = $this->makeUser('Leader Area', [
            'status_aktif' => false,
        ]);
        $this->placeLeader(
            $inactiveLeader,
            $this->master['lineB']->id_line_produksi,
            $this->master['shift']->id_shift
        );

        $this->actingAs($inactiveLeader)
            ->post(route('leader.laporan.verify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertRedirect(route('login'));

        $this->assertSame('menunggu_verifikasi_leader', $laporan->fresh()->status_laporan);
        $this->assertSame(0, VerifikasiLaporan::count());
    }

    public function test_technician_and_operator_cannot_access_leader_verification_endpoints(): void
    {
        $laporan = $this->makeLineBReport();

        foreach ([$this->teknisiLineB, $this->operatorLineB] as $actor) {
            $this->actingAs($actor)
                ->get(route('leader.laporan.index'))
                ->assertForbidden();

            $this->actingAs($actor)
                ->get(route('leader.laporan.history'))
                ->assertForbidden();

            $this->actingAs($actor)
                ->get(route('leader.laporan.show', $laporan))
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('leader.laporan.verify', $laporan), [
                    'hasil_verifikasi' => 'disetujui',
                    'tingkat_urgensi' => 'tinggi',
                ])
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('leader.laporan.finalVerify', $laporan), [
                    'hasil_verifikasi' => 'disetujui',
                    'tingkat_urgensi' => 'tinggi',
                ])
                ->assertForbidden();
        }

        $this->assertSame('menunggu_verifikasi_leader', $laporan->fresh()->status_laporan);
        $this->assertSame(0, VerifikasiLaporan::count());

        // Teknisi tetap dapat mengakses antrean teknisi pada line penempatannya.
        $this->actingAs($this->teknisiLineB)
            ->get(route('teknisi.laporan.index'))
            ->assertOk();
    }
}
