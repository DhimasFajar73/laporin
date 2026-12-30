<?php

namespace Tests\Feature;

use App\Models\LaporanKerusakan;
use App\Models\Mesin;
use App\Models\PengalihanTeknisi;
use App\Models\RiwayatPerbaikan;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class RepairAndVerificationWorkflowTest extends TestCase
{
    use BuildsLaporinData {
        makeReport as private buatLaporan;
    }
    use RefreshDatabase;

    protected array $master;

    protected User $operator;

    protected User $leader;

    protected User $teknisi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();

        $this->operator = $this->makeUser('Operator');
        $this->leader = $this->makeUser('Leader Area');
        $this->teknisi = $this->makeUser('Teknisi');

        $this->placeOperator($this->operator, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
        $this->placeLeader($this->leader, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
        $this->placeTeknisi($this->teknisi, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
    }

    /** Waktu perbaikan di tes ini memakai 16 Desember, jadi laporannya dibuat pagi itu. */
    protected function makeReport(User $user, Mesin $mesin, array $attributes = []): LaporanKerusakan
    {
        return $this->buatLaporan($user, $mesin, $attributes + ['tanggal_lapor' => '2026-12-16 07:00:00']);
    }

    protected function seedApprovedInitialVerification(
        LaporanKerusakan $laporan,
        User $leader
    ): VerifikasiLaporan {
        return VerifikasiLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $leader->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
            'catatan_verifikasi' => 'Disetujui untuk diproses.',
        ]);
    }

    public function test_leader_initial_verification_notifies_reporter_and_technicians(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'tingkat_urgensi' => 'sedang',
        ]);

        $response = $this->actingAs($this->leader)->post(route('leader.laporan.verify', $laporan), [
            'hasil_verifikasi' => 'disetujui',
            'tingkat_urgensi' => 'tinggi',
            'catatan_verifikasi' => 'Lanjutkan penanganan.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame('disetujui_leader', $fresh->status_laporan);
        $this->assertSame('tinggi', $fresh->tingkat_urgensi);
        $this->assertDatabaseHas('verifikasi_laporan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $this->leader->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
        ]);

        $this->assertSame(1, $this->operator->notifications()->count());
        $this->assertSame(1, $this->teknisi->notifications()->count());
    }

    public function test_leader_initial_verification_allows_cross_placement_and_reject_requires_note(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        $this->actingAs($this->leader)
            ->from(route('leader.laporan.index'))
            ->post(route('leader.laporan.verify', $laporan), [
                'hasil_verifikasi' => 'ditolak',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertSessionHasErrors('catatan_verifikasi');

        $this->assertSame('menunggu_verifikasi_leader', $laporan->fresh()->status_laporan);

        $otherLeader = $this->makeUser('Leader Area');
        $this->placeLeader($otherLeader, $this->master['lineB']->id_line_produksi, $this->master['shift']->id_shift);

        $this->actingAs($otherLeader)
            ->post(route('leader.laporan.verify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('disetujui_leader', $laporan->fresh()->status_laporan);
        $this->assertSame('tinggi', $laporan->fresh()->tingkat_urgensi);
        $this->assertDatabaseHas('verifikasi_laporan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $otherLeader->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
        ]);
    }

    /** Semua pesan notifikasi laporan milik user ini. */
    private function pesan(User $user): array
    {
        return $user->notifications()->get()->pluck('data.pesan')->all();
    }

    public function test_leader_dikabari_saat_teknisi_berhenti_di_tengah_perbaikan(): void
    {
        $leaderLain = $this->makeUser('Leader Area');
        $this->placeLeader($leaderLain, $this->master['lineB']->id_line_produksi, $this->master['shift']->id_shift);
        $teknisi = fn () => ['id_teknisi_aktif' => $this->teknisi->id_user];

        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], $teknisi() + ['status_laporan' => 'sedang_diperbaiki']);
        $this->makeReport($this->operator, $this->master['mesinA'], $teknisi() + ['status_laporan' => 'selesai']);

        $kabar = "Teknisi {$this->teknisi->nama_user} tidak bisa melanjutkan laporan {$laporan->nomor_tiket}. Alihkan ke teknisi lain.";
        $daftar = fn () => $this->actingAs($this->leader)->get(route('leader.laporan.handover.index'))->assertOk();
        $daftar()->assertDontSee('Tidak bertugas lagi');

        $ubah = fn (array $data) => $this->actingAs($this->makeUser('Data Entry'))
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->put(route('master.users.update', $this->teknisi), $data + ['id_role' => $this->teknisi->id_role, 'status_aktif' => 1])
            ->assertSessionHasNoErrors();

        // Perubahan yang tidak menghentikan pekerjaannya tidak perlu dikabarkan.
        $ubah(['tanggal_join' => '2026-01-01']);
        $this->assertSame([], $this->pesan($this->leader));

        $ubah(['status_aktif' => 0, 'alasan_nonaktif' => 'Keluar']);
        $this->assertSame([$kabar], $this->pesan($this->leader));
        $this->assertSame([], $this->pesan($leaderLain));

        $daftar()->assertSee('Tidak bertugas lagi');
        $this->get(route('leader.laporan.show', $laporan))->assertSee('sudah tidak bertugas sebagai teknisi');
        $this->get(route('notifications.index'))->assertSee('Laporan perlu teknisi baru');

        // Aktif lagi, lalu pindah role: pekerjaannya berhenti juga.
        $ubah(['status_aktif' => 1]);
        $ubah(['id_role' => $this->operator->id_role]);
        $this->assertSame([$kabar, $kabar], $this->pesan($this->leader));
    }

    public function test_leader_dikabari_saat_perbaikan_ulang_tidak_punya_teknisi(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'menunggu_verifikasi_selesai',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);
        $this->seedApprovedInitialVerification($laporan, $this->leader);
        $this->teknisi->update(['status_aktif' => false]);

        $this->actingAs($this->leader)->post(route('leader.laporan.finalVerify', $laporan), [
            'hasil_verifikasi' => 'ditolak',
            'catatan_verifikasi' => 'Masih bergetar.',
        ])->assertSessionHas('success');

        $this->assertSame(
            ["Teknisi {$this->teknisi->nama_user} tidak bisa melanjutkan laporan {$laporan->nomor_tiket}. Alihkan ke teknisi lain."],
            $this->pesan($this->leader)
        );
    }

    public function test_technician_take_requires_password_and_sets_pending_history(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'disetujui_leader',
        ]);

        $this->actingAs($this->teknisi)
            ->from(route('teknisi.laporan.index'))
            ->post(route('teknisi.laporan.take', $laporan), ['password' => 'salah'])
            ->assertSessionHasErrors('laporan');

        $this->assertSame('disetujui_leader', $laporan->fresh()->status_laporan);
        $this->assertSame(0, RiwayatPerbaikan::count());

        $this->actingAs($this->teknisi)
            ->from(route('teknisi.laporan.index'))
            ->post(route('teknisi.laporan.take', $laporan), ['password' => 'Password123'])
            ->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame('diambil_teknisi', $fresh->status_laporan);
        $this->assertSame($this->teknisi->id_user, $fresh->id_teknisi_aktif);
        $this->assertDatabaseHas('riwayat_perbaikan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'pending',
        ]);
    }

    public function test_technician_repair_update_rejects_pending_and_persists_repair_fields(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'disetujui_leader',
        ]);

        $this->actingAs($this->teknisi)
            ->post(route('teknisi.laporan.take', $laporan), ['password' => 'Password123'])
            ->assertSessionHas('success');

        $this->actingAs($this->teknisi)
            ->from(route('laporan.show', $laporan))
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'pending',
            ])
            ->assertSessionHasErrors('status_pekerjaan');

        $this->assertSame(1, RiwayatPerbaikan::count());

        $this->actingAs($this->teknisi)
            ->from(route('laporan.show', $laporan))
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'dalam_pengecekan',
                'tindakan' => 'Pemeriksaan awal komponen.',
                'catatan' => 'Menunggu pengecekan lanjutan.',
                'penyebab' => 'Bearing aus.',
                'downtime_menit' => 35,
            ])
            ->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame('dalam_pengecekan', $fresh->status_laporan);
        $this->assertDatabaseHas('riwayat_perbaikan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'status_pekerjaan' => 'dalam_pengecekan',
            'tindakan' => 'Pemeriksaan awal komponen.',
            'catatan' => 'Menunggu pengecekan lanjutan.',
        ]);

        // Field tambahan yang tidak ada pada form awal tidak disimpan.
        $riwayatProgres = RiwayatPerbaikan::latest('id_riwayat')->firstOrFail();
        $this->assertNull($riwayatProgres->penyebab);
        $this->assertNull($riwayatProgres->downtime_menit);

        // Waktu selesai lebih awal dari waktu mulai ditolak oleh validasi.
        $this->actingAs($this->teknisi)
            ->from(route('laporan.show', $laporan))
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'selesai',
                'waktu_mulai' => '2026-12-16 10:00:00',
                'waktu_selesai' => '2026-12-16 09:00:00',
            ])
            ->assertSessionHasErrors('waktu_selesai');

        $this->actingAs($this->teknisi)
            ->from(route('laporan.show', $laporan))
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Bearing diganti.',
                'sparepart_diganti' => 'Bearing 6204',
                'waktu_mulai' => '2026-12-16 08:00:00',
                'waktu_selesai' => '2026-12-16 08:45:00',
            ])
            ->assertSessionHas('success');

        $this->assertSame('menunggu_verifikasi_selesai', $laporan->fresh()->status_laporan);

        $riwayatSelesai = RiwayatPerbaikan::where('id_laporan_kerusakan', $laporan->id_laporan_kerusakan)
            ->where('status_pekerjaan', 'selesai')
            ->firstOrFail();

        $this->assertSame('Bearing diganti.', $riwayatSelesai->tindakan);
        $this->assertSame('Bearing 6204', $riwayatSelesai->sparepart_diganti);
        $this->assertNull($riwayatSelesai->downtime_menit);
        $this->assertSame(1, $this->leader->notifications()->count());
    }

    public function test_non_assigned_technician_cannot_update_report(): void
    {
        $otherTeknisi = $this->makeUser('Teknisi');
        $this->placeTeknisi($otherTeknisi, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'diambil_teknisi',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);
        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'pending',
            'waktu_mulai' => now(),
        ]);

        $this->actingAs($otherTeknisi)
            ->get(route('laporan.show', $laporan))
            ->assertForbidden();

        $this->actingAs($otherTeknisi)
            ->from(route('laporan.show', $laporan))
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'dalam_pengecekan',
                'tindakan' => 'Upaya dari teknisi lain.',
            ])
            ->assertForbidden();

        $this->assertSame('diambil_teknisi', $laporan->fresh()->status_laporan);
        $this->assertSame(1, RiwayatPerbaikan::count());
    }

    public function test_active_technician_reference_takes_priority_over_latest_history(): void
    {
        $otherTeknisi = $this->makeUser('Teknisi');
        $this->placeTeknisi($otherTeknisi, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'dalam_pengecekan',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);
        $ticket = $laporan->nomor_tiket;

        // Riwayat terakhir sengaja milik teknisi lain, tetapi id_teknisi_aktif
        // tetap menjadi acuan utama penanggung jawab.
        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $otherTeknisi->id_user,
            'status_pekerjaan' => 'dalam_pengecekan',
            'tindakan' => 'Riwayat terakhir milik teknisi lain.',
            'waktu_mulai' => now()->subHour(),
        ]);

        $this->actingAs($otherTeknisi)
            ->get(route('laporan.show', $laporan))
            ->assertForbidden();

        $this->actingAs($otherTeknisi)
            ->get(route('teknisi.laporan.index'))
            ->assertOk()
            // Nomor tiket boleh ada di notifikasi header, tetapi tidak di daftar.
            ->assertViewHas('laporan', fn ($daftar) => !$daftar->contains('nomor_tiket', $ticket));

        $this->actingAs($otherTeknisi)
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'dalam_pengecekan',
            ])
            ->assertForbidden();

        $this->actingAs($this->teknisi)
            ->get(route('laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Update Status Perbaikan');

        $this->actingAs($this->teknisi)
            ->get(route('teknisi.laporan.index'))
            ->assertOk()
            ->assertSee($ticket);

        $this->actingAs($this->teknisi)
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Penanganan oleh teknisi aktif.',
                'waktu_mulai' => '2026-12-16 11:00:00',
                'waktu_selesai' => '2026-12-16 11:15:00',
            ])
            ->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame('menunggu_verifikasi_selesai', $fresh->status_laporan);
        $this->assertSame($this->teknisi->id_user, $fresh->id_teknisi_aktif);
        $this->assertSame(2, RiwayatPerbaikan::count());
    }

    public function test_final_verification_reject_then_repair_then_approve(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'menunggu_verifikasi_selesai',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);
        $this->seedApprovedInitialVerification($laporan, $this->leader);

        $this->actingAs($this->leader)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'ditolak',
                'tingkat_urgensi' => 'sedang',
                'catatan_verifikasi' => 'Masih ada getaran.',
            ])
            ->assertSessionHas('success');

        $this->assertSame('perbaikan_ulang', $laporan->fresh()->status_laporan);
        $this->assertSame(1, $this->teknisi->notifications()->count());
        $this->assertSame(1, $this->operator->notifications()->count());

        $this->actingAs($this->teknisi)
            ->from(route('laporan.show', $laporan))
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Perbaikan selesai.',
                'waktu_mulai' => '2026-12-16 09:00:00',
                'waktu_selesai' => '2026-12-16 09:20:00',
            ])
            ->assertSessionHas('success');

        $this->assertSame('menunggu_verifikasi_selesai', $laporan->fresh()->status_laporan);

        $this->actingAs($this->leader)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertSessionHas('success');

        $this->assertSame('selesai', $laporan->fresh()->status_laporan);
    }

    public function test_leader_handover_updates_active_technician_and_preserves_history(): void
    {
        $newTeknisi = $this->makeUser('Teknisi');
        $this->placeTeknisi($newTeknisi, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'dalam_pengecekan',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);

        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'dalam_pengecekan',
            'tindakan' => 'Riwayat lama tetap ada.',
            'waktu_mulai' => now()->subHour(),
        ]);

        $response = $this->actingAs($this->leader)->post(route('leader.laporan.handover', $laporan), [
            'id_teknisi_baru' => $newTeknisi->id_user,
            'alasan' => 'Shift berganti.',
        ]);

        $response->assertRedirect(route('leader.laporan.show', $laporan->id_laporan_kerusakan));

        $fresh = $laporan->fresh();
        $this->assertSame($newTeknisi->id_user, $fresh->id_teknisi_aktif);
        $this->assertSame('dalam_pengecekan', $fresh->status_laporan);

        $this->assertDatabaseHas('pengalihan_teknisi', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_teknisi_lama' => $this->teknisi->id_user,
            'id_teknisi_baru' => $newTeknisi->id_user,
            'id_leader' => $this->leader->id_user,
        ]);
        $this->assertSame(1, PengalihanTeknisi::count());
        $this->assertSame(2, RiwayatPerbaikan::count());
        $this->assertDatabaseHas('riwayat_perbaikan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'dalam_pengecekan',
        ]);
        $this->assertDatabaseHas('riwayat_perbaikan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $newTeknisi->id_user,
            'status_pekerjaan' => 'pending',
        ]);

        $this->assertSame(1, $newTeknisi->notifications()->count());
        $this->assertSame(1, $this->teknisi->notifications()->count());
        $this->assertSame(1, $this->operator->notifications()->count());
    }

    public function test_handover_allows_active_technician_without_placement_on_report_line(): void
    {
        $unplacedTeknisi = $this->makeUser('Teknisi');

        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'sedang_diperbaiki',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);

        $this->actingAs($this->leader)
            ->post(route('leader.laporan.handover', $laporan), [
                'id_teknisi_baru' => $unplacedTeknisi->id_user,
                'alasan' => 'Pengalihan lintas penempatan.',
            ])
            ->assertRedirect(route('leader.laporan.show', $laporan->id_laporan_kerusakan))
            ->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame($unplacedTeknisi->id_user, $fresh->id_teknisi_aktif);
        $this->assertSame('sedang_diperbaiki', $fresh->status_laporan);
        $this->assertDatabaseHas('pengalihan_teknisi', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_teknisi_lama' => $this->teknisi->id_user,
            'id_teknisi_baru' => $unplacedTeknisi->id_user,
            'id_leader' => $this->leader->id_user,
        ]);
        $this->assertDatabaseHas('riwayat_perbaikan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $unplacedTeknisi->id_user,
            'status_pekerjaan' => 'pending',
        ]);
    }

    public function test_final_approval_closes_ticket_and_preserves_history(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'menunggu_verifikasi_selesai',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);
        $this->seedApprovedInitialVerification($laporan, $this->leader);
        $ticket = $laporan->nomor_tiket;

        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'selesai',
            'tindakan' => 'Perbaikan selesai.',
            'penyebab' => 'Bearing aus.',
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now(),
        ]);

        $this->actingAs($this->leader)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame('selesai', $fresh->status_laporan);
        $this->assertSame($ticket, $fresh->nomor_tiket);
        $this->assertSame(1, RiwayatPerbaikan::where('id_laporan_kerusakan', $laporan->id_laporan_kerusakan)->count());
        $this->assertDatabaseHas('verifikasi_laporan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'jenis_verifikasi' => 'verifikasi_akhir',
            'hasil_verifikasi' => 'disetujui',
        ]);
        $this->assertSame(1, $this->teknisi->notifications()->count());
        $this->assertSame(1, $this->operator->notifications()->count());

        // Tiket selesai tidak lagi muncul pada antrean aktif teknisi.
        $this->actingAs($this->teknisi)
            ->get(route('teknisi.laporan.index'))
            ->assertOk()
            // Nomor tiket boleh ada di notifikasi header, tetapi tidak di daftar.
            ->assertViewHas('laporan', fn ($daftar) => !$daftar->contains('nomor_tiket', $ticket));

        // Teknisi tidak dapat mengubah laporan yang sudah selesai.
        $this->actingAs($this->teknisi)
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'dalam_pengecekan',
            ])
            ->assertStatus(422);

        $this->actingAs($this->teknisi)
            ->get(route('laporan.show', $laporan))
            ->assertOk()
            ->assertDontSee('Update Status Perbaikan')
            ->assertDontSee('name="status_pekerjaan"', false);

        $this->assertSame('selesai', $laporan->fresh()->status_laporan);
        $this->assertSame(1, RiwayatPerbaikan::count());
    }

    public function test_rework_cycle_updates_status_resubmits_and_reverifies_same_ticket(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'menunggu_verifikasi_selesai',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);
        $this->seedApprovedInitialVerification($laporan, $this->leader);
        $ticket = $laporan->nomor_tiket;

        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'selesai',
            'tindakan' => 'Perbaikan awal.',
            'catatan' => 'Riwayat awal harus tetap tersimpan.',
            'waktu_mulai' => now()->subHours(2),
            'waktu_selesai' => now()->subHour(),
        ]);

        // Leader meminta perbaikan ulang.
        $this->actingAs($this->leader)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'ditolak',
                'tingkat_urgensi' => 'sedang',
                'catatan_verifikasi' => 'Masih ada getaran saat diuji.',
            ])
            ->assertSessionHas('success');

        $this->assertSame('perbaikan_ulang', $laporan->fresh()->status_laporan);
        $this->assertSame($ticket, $laporan->fresh()->nomor_tiket);

        // Tiket kembali terlihat di daftar pekerjaan dan detail teknisi.
        $this->actingAs($this->teknisi)
            ->get(route('teknisi.laporan.index', ['status' => 'perbaikan_ulang']))
            ->assertOk()
            ->assertSee($ticket);

        $this->actingAs($this->teknisi)
            ->get(route('laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Update Status Perbaikan')
            ->assertSee('Masih ada getaran saat diuji.');

        // Teknisi memperbarui status setelah pengembalian.
        $this->actingAs($this->teknisi)
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'dalam_pengecekan',
                'tindakan' => 'Pengecekan ulang setelah perbaikan ulang.',
                'catatan' => 'Pengecekan tahap dua.',
                'waktu_mulai' => now()->subMinutes(30),
            ])
            ->assertSessionHas('success');

        $this->assertSame('dalam_pengecekan', $laporan->fresh()->status_laporan);

        $this->actingAs($this->teknisi)
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Baut dikencangkan dan dikunci.',
                'catatan' => 'Siap diverifikasi ulang Leader.',
                'waktu_mulai' => '2026-12-16 09:00:00',
                'waktu_selesai' => '2026-12-16 09:30:00',
            ])
            ->assertSessionHas('success');

        $this->assertSame('menunggu_verifikasi_selesai', $laporan->fresh()->status_laporan);
        $this->assertSame($ticket, $laporan->fresh()->nomor_tiket);

        // Riwayat lama tetap ada dan setiap siklus tercatat.
        $riwayat = RiwayatPerbaikan::where('id_laporan_kerusakan', $laporan->id_laporan_kerusakan)
            ->orderBy('id_riwayat')
            ->get();
        $this->assertSame(3, $riwayat->count());
        $this->assertSame('Perbaikan awal.', $riwayat->first()->tindakan);
        $this->assertSame('dalam_pengecekan', $riwayat[1]->status_pekerjaan);
        $this->assertSame('Pengecekan tahap dua.', $riwayat[1]->catatan);
        $this->assertSame('selesai', $riwayat[2]->status_pekerjaan);
        $this->assertSame('Baut dikencangkan dan dikunci.', $riwayat[2]->tindakan);
        $this->assertNull($riwayat[2]->downtime_menit);

        // Leader memverifikasi ulang.
        $this->actingAs($this->leader)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertSessionHas('success');

        $this->assertSame('selesai', $laporan->fresh()->status_laporan);
        $this->assertSame($ticket, $laporan->fresh()->nomor_tiket);
        $this->assertSame(2, \App\Models\VerifikasiLaporan::where(
            'id_laporan_kerusakan',
            $laporan->id_laporan_kerusakan
        )->where('jenis_verifikasi', 'verifikasi_akhir')->count());
    }

    public function test_leader_final_verification_rejects_report_outside_final_stage(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'dalam_pengecekan',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);

        $this->actingAs($this->leader)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertStatus(422);

        // Verifikasi awal juga tidak boleh dilakukan di luar tahapnya.
        $this->actingAs($this->leader)
            ->post(route('leader.laporan.verify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertStatus(422);

        $this->assertSame('dalam_pengecekan', $laporan->fresh()->status_laporan);
        $this->assertDatabaseMissing('verifikasi_laporan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
        ]);
    }

    public function test_technician_cannot_update_while_waiting_final_verification(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'menunggu_verifikasi_selesai',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);

        $this->actingAs($this->teknisi)
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Perbaikan selesai.',
            ])
            ->assertStatus(422);

        $this->actingAs($this->teknisi)
            ->get(route('laporan.show', $laporan))
            ->assertOk()
            ->assertDontSee('Update Status Perbaikan')
            ->assertDontSee('name="status_pekerjaan"', false);

        $this->assertSame('menunggu_verifikasi_selesai', $laporan->fresh()->status_laporan);
        $this->assertSame(0, RiwayatPerbaikan::count());
    }

    public function test_rework_form_and_update_work_with_legacy_null_active_technician(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'perbaikan_ulang',
            'id_teknisi_aktif' => null,
        ]);
        $this->seedApprovedInitialVerification($laporan, $this->leader);
        $ticket = $laporan->nomor_tiket;

        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'pending',
            'waktu_mulai' => now()->subHours(3),
        ]);

        $riwayatLama = RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'selesai',
            'tindakan' => 'Perbaikan awal yang harus dipertahankan.',
            'penyebab' => 'Bearing aus.',
            'catatan' => 'Riwayat lama tidak boleh hilang.',
            'waktu_mulai' => now()->subHours(2),
            'waktu_selesai' => now()->subHour(),
        ]);

        \App\Models\VerifikasiLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $this->leader->id_user,
            'jenis_verifikasi' => 'verifikasi_akhir',
            'hasil_verifikasi' => 'ditolak',
            'catatan_verifikasi' => 'Masih ada getaran saat diuji ulang.',
        ]);

        // Antrean dan halaman detail tetap mengenali teknisi dari riwayat
        // terakhir meski id_teknisi_aktif data lama bernilai NULL.
        $this->actingAs($this->teknisi)
            ->get(route('teknisi.laporan.index', ['status' => 'perbaikan_ulang']))
            ->assertOk()
            ->assertSee($ticket);

        $this->actingAs($this->teknisi)
            ->get(route('laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Update Status Perbaikan')
            ->assertSee('Perbarui progres pekerjaan Anda.')
            ->assertSee('Status Pekerjaan')
            ->assertSee('name="status_pekerjaan"', false)
            ->assertSee('value="dalam_pengecekan"', false)
            ->assertDontSee('value="pending"', false)
            ->assertSee('Tindakan yang Dilakukan')
            ->assertSee('name="tindakan"', false)
            ->assertSee('Sparepart yang Diganti')
            ->assertSee('name="sparepart_diganti"', false)
            ->assertSee('Waktu Mulai')
            ->assertSee('name="waktu_mulai"', false)
            ->assertSee('Waktu Selesai')
            ->assertSee('name="waktu_selesai"', false)
            ->assertSee('Catatan Tambahan')
            ->assertSee('name="catatan"', false)
            ->assertSee('Kembali')
            ->assertSee('Simpan Update')
            ->assertSee('verifikasi akhir')
            ->assertDontSee('Penyebab Kerusakan')
            ->assertDontSee('Downtime (Menit)')
            ->assertDontSee('name="penyebab"', false)
            ->assertDontSee('name="downtime_menit"', false)
            ->assertSee('Masih ada getaran saat diuji ulang.');

        // Teknisi penanggung jawab menyimpan progres pertama.
        $this->actingAs($this->teknisi)
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'dalam_pengecekan',
                'tindakan' => 'Pengecekan ulang setelah ditolak.',
                'catatan' => 'Mulai pengecekan tahap dua.',
                'waktu_mulai' => '2026-12-16 09:00:00',
            ])
            ->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame('dalam_pengecekan', $fresh->status_laporan);
        $this->assertSame($this->teknisi->id_user, $fresh->id_teknisi_aktif);
        $this->assertSame($ticket, $fresh->nomor_tiket);
        $this->assertSame(3, RiwayatPerbaikan::where(
            'id_laporan_kerusakan',
            $laporan->id_laporan_kerusakan
        )->count());
        $this->assertDatabaseHas('riwayat_perbaikan', [
            'id_riwayat' => $riwayatLama->id_riwayat,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'selesai',
            'tindakan' => 'Perbaikan awal yang harus dipertahankan.',
        ]);

        // Simpan hasil akhir dan kirim kembali ke Leader.
        $this->actingAs($this->teknisi)
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Baut dikencangkan dan dikunci.',
                'sparepart_diganti' => 'Bearing 6204',
                'catatan' => 'Siap diverifikasi ulang.',
                'waktu_mulai' => '2026-12-16 09:00:00',
                'waktu_selesai' => '2026-12-16 09:45:00',
            ])
            ->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame('menunggu_verifikasi_selesai', $fresh->status_laporan);
        $this->assertSame($this->teknisi->id_user, $fresh->id_teknisi_aktif);
        $this->assertSame($ticket, $fresh->nomor_tiket);
        $this->assertSame(4, RiwayatPerbaikan::where(
            'id_laporan_kerusakan',
            $laporan->id_laporan_kerusakan
        )->count());
        $this->assertDatabaseHas('riwayat_perbaikan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'selesai',
            'tindakan' => 'Baut dikencangkan dan dikunci.',
            'sparepart_diganti' => 'Bearing 6204',
            'catatan' => 'Siap diverifikasi ulang.',
        ]);

        // Saat menunggu verifikasi akhir, form tidak tampil.
        $this->actingAs($this->teknisi)
            ->get(route('laporan.show', $laporan))
            ->assertOk()
            ->assertDontSee('Update Status Perbaikan');

        // Leader menolak lagi: form harus muncul kembali dengan alasan baru.
        $this->actingAs($this->leader)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'ditolak',
                'tingkat_urgensi' => 'sedang',
                'catatan_verifikasi' => 'Cek ulang bagian pengunci.',
            ])
            ->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame('perbaikan_ulang', $fresh->status_laporan);
        $this->assertSame($this->teknisi->id_user, $fresh->id_teknisi_aktif);
        $this->assertSame($ticket, $fresh->nomor_tiket);

        $this->actingAs($this->teknisi)
            ->get(route('laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Update Status Perbaikan')
            ->assertSee('Cek ulang bagian pengunci.');

        // Siklus kedua dikirim ulang lalu disetujui Leader.
        $this->actingAs($this->teknisi)
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Pengunci diperiksa dan dikencangkan.',
                'waktu_mulai' => '2026-12-16 10:00:00',
                'waktu_selesai' => '2026-12-16 10:10:00',
            ])
            ->assertSessionHas('success');

        $this->assertSame('menunggu_verifikasi_selesai', $laporan->fresh()->status_laporan);

        $this->actingAs($this->leader)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'disetujui',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame('selesai', $fresh->status_laporan);
        $this->assertSame($ticket, $fresh->nomor_tiket);
        $this->assertSame(5, RiwayatPerbaikan::where(
            'id_laporan_kerusakan',
            $laporan->id_laporan_kerusakan
        )->count());
        $this->assertSame(3, \App\Models\VerifikasiLaporan::where(
            'id_laporan_kerusakan',
            $laporan->id_laporan_kerusakan
        )->where('jenis_verifikasi', 'verifikasi_akhir')->count());

        $this->actingAs($this->teknisi)
            ->get(route('laporan.show', $laporan))
            ->assertOk()
            ->assertDontSee('Update Status Perbaikan');

        $this->actingAs($this->teknisi)
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'dalam_pengecekan',
            ])
            ->assertStatus(422);
    }

    public function test_rework_form_is_hidden_and_update_forbidden_for_other_technician_when_reference_is_missing(): void
    {
        $otherTeknisi = $this->makeUser('Teknisi');
        $this->placeTeknisi($otherTeknisi, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'perbaikan_ulang',
            'id_teknisi_aktif' => null,
        ]);

        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'selesai',
            'tindakan' => 'Riwayat teknisi berhak.',
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now(),
        ]);

        $this->actingAs($otherTeknisi)
            ->get(route('laporan.show', $laporan))
            ->assertForbidden();

        $this->actingAs($otherTeknisi)
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'dalam_pengecekan',
                'tindakan' => 'Tidak boleh tersimpan.',
            ])
            ->assertForbidden();

        $this->assertSame('perbaikan_ulang', $laporan->fresh()->status_laporan);
        $this->assertNull($laporan->fresh()->id_teknisi_aktif);
        $this->assertSame(1, RiwayatPerbaikan::count());
    }

    public function test_technician_without_active_placement_can_take_global_queue_ticket(): void
    {
        $unplacedTeknisi = $this->makeUser('Teknisi');

        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'disetujui_leader',
        ]);

        $this->actingAs($unplacedTeknisi)
            ->post(route('teknisi.laporan.take', $laporan), ['password' => 'Password123'])
            ->assertSessionHas('success');

        $fresh = $laporan->fresh();
        $this->assertSame('diambil_teknisi', $fresh->status_laporan);
        $this->assertSame($unplacedTeknisi->id_user, $fresh->id_teknisi_aktif);
        $this->assertDatabaseHas('riwayat_perbaikan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $unplacedTeknisi->id_user,
            'status_pekerjaan' => 'pending',
        ]);
    }

    public function test_realtime_event_only_targets_authorized_recipients(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'dalam_pengecekan',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);

        $leaderLineB = $this->makeUser('Leader Area');
        $this->placeLeader($leaderLineB, $this->master['lineB']->id_line_produksi, $this->master['shift']->id_shift);

        $teknisiLineB = $this->makeUser('Teknisi');
        $this->placeTeknisi($teknisiLineB, $this->master['lineB']->id_line_produksi, $this->master['shift']->id_shift);

        $ceo = $this->makeUser('CEO');
        $maintenance = $this->makeUser('Maintenance Support');

        $channels = collect((new \App\Events\LaporanUpdated($laporan, 'test'))->broadcastOn())
            ->map(fn ($channel) => $channel->name)
            ->all();

        $this->assertContains('private-laporin.user.' . $this->operator->id_user, $channels);
        $this->assertContains('private-laporin.user.' . $this->leader->id_user, $channels);
        $this->assertContains('private-laporin.user.' . $this->teknisi->id_user, $channels);
        $this->assertContains('private-laporin.user.' . $ceo->id_user, $channels);
        $this->assertNotContains('private-laporin.user.' . $leaderLineB->id_user, $channels);
        $this->assertNotContains('private-laporin.user.' . $teknisiLineB->id_user, $channels);
        $this->assertNotContains('private-laporin.user.' . $maintenance->id_user, $channels);
    }
}
