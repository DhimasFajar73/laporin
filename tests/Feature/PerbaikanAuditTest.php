<?php

namespace Tests\Feature;

use App\Events\LaporanUpdated;
use App\Models\AuditLog;
use App\Models\LaporanKerusakan;
use App\Models\LeaderLine;
use App\Models\Role;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class PerbaikanAuditTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $operator;

    protected User $pemilik;

    protected User $rekan;

    protected User $leaderLain;

    protected User $teknisi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();
        $lineA = $this->master['lineA']->id_line_produksi;

        $this->operator = $this->makeUser('Operator');
        $this->pemilik = $this->makeUser('Leader Area');
        $this->rekan = $this->makeUser('Leader Area');
        $this->leaderLain = $this->makeUser('Leader Area');
        $this->teknisi = $this->makeUser('Teknisi');

        $this->placeLeader($this->pemilik, $lineA);
        $this->placeLeader($this->rekan, $lineA);
        $this->placeLeader($this->leaderLain, $this->master['lineB']->id_line_produksi);
    }

    private function laporanMenungguAkhir(?User $pemilik = null): LaporanKerusakan
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'menunggu_verifikasi_selesai',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);

        VerifikasiLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => ($pemilik ?? $this->pemilik)->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
        ]);

        return $laporan;
    }

    private function tutup(User $leader, LaporanKerusakan $laporan, string $hasil = 'disetujui')
    {
        return $this->actingAs($leader)->post(route('leader.laporan.finalVerify', $laporan), [
            'hasil_verifikasi' => $hasil,
            'tingkat_urgensi' => 'sedang',
            'catatan_verifikasi' => 'Catatan uji.',
        ]);
    }

    private function setujuiAwal(LaporanKerusakan $laporan, string $urgensi, string $hasil = 'disetujui'): void
    {
        $this->actingAs($this->pemilik)->post(route('leader.laporan.verify', $laporan), [
            'hasil_verifikasi' => $hasil,
            'tingkat_urgensi' => $urgensi,
            'catatan_verifikasi' => 'Catatan uji.',
        ])->assertSessionHas('success');
    }

    private function kondisi(): string
    {
        return $this->master['mesinA']->fresh()->kondisi_mesin;
    }

    /* ---------- Password sementara ---------- */

    public function test_password_sementara_menutup_semua_halaman_sampai_diganti(): void
    {
        $user = $this->makeUser('Operator', ['wajib_ganti_password' => true]);
        $this->actingAs($user);

        foreach (['dashboard', 'laporan.index', 'profile.edit'] as $rute) {
            $this->get(route($rute))->assertRedirect(route('profile.password'));
        }

        $this->getJson(route('dashboard'))->assertForbidden()->assertJson(['success' => false]);
        $this->get(route('profile.password'))->assertOk();

        $this->post(route('profile.password.update'), [
            'password_lama' => 'Password123',
            'password' => 'PasswordBaru456!',
            'password_confirmation' => 'PasswordBaru456!',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_user_dengan_password_sementara_tetap_bisa_logout(): void
    {
        $this->actingAs($this->makeUser('Operator', ['wajib_ganti_password' => true]))
            ->post(route('logout'));

        $this->assertGuest();
    }

    /* ---------- Verifikasi akhir ---------- */

    public static function pemilikTidakAda(): array
    {
        return [
            'nonaktif' => [fn (User $u) => $u->forceFill(['status_aktif' => false])->save()],
            'lewat tanggal keluar' => [fn (User $u) => $u->forceFill(['tanggal_berakhir_join' => now()->toDateString()])->save()],
            'diarsipkan' => [fn (User $u) => $u->delete()],
            'ganti role' => [fn (User $u) => $u->forceFill(['id_role' => Role::where('nama_role', 'Operator')->value('id_role')])->save()],
            'pindah line' => [fn (User $u) => LeaderLine::where('id_user', $u->id_user)->update(['tanggal_berakhir' => now()->subDay()->toDateString()])],
        ];
    }

    #[DataProvider('pemilikTidakAda')]
    public function test_leader_di_line_yang_sama_menggantikan_pemilik(\Closure $hilangkan): void
    {
        $laporan = $this->laporanMenungguAkhir();
        $hilangkan($this->pemilik);

        $this->assertSame(1, LaporanKerusakan::menungguVerifikasiOleh($this->rekan)->count());
        $this->assertSame(0, LaporanKerusakan::menungguVerifikasiOleh($this->leaderLain)->count());

        $this->tutup($this->leaderLain, $laporan)->assertForbidden();

        $this->actingAs($this->rekan)->get(route('leader.laporan.show', $laporan))
            ->assertOk()
            ->assertSee(route('leader.laporan.finalVerify', $laporan), false);

        $this->tutup($this->rekan, $laporan)->assertSessionHas('success');

        $this->assertSame('selesai', $laporan->fresh()->status_laporan);
        $this->assertDatabaseHas('verifikasi_laporan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $this->rekan->id_user,
            'jenis_verifikasi' => 'verifikasi_akhir',
        ]);
    }

    public function test_pemilik_yang_masih_ada_tidak_bisa_digantikan(): void
    {
        $laporan = $this->laporanMenungguAkhir();

        $this->tutup($this->rekan, $laporan)->assertForbidden();
        $this->tutup($this->pemilik, $laporan)->assertSessionHas('success');
    }

    public function test_pemilik_dari_line_lain_tidak_dianggap_pindah(): void
    {
        $laporan = $this->laporanMenungguAkhir($this->leaderLain);

        $this->tutup($this->rekan, $laporan)->assertForbidden();
        $this->tutup($this->leaderLain, $laporan)->assertSessionHas('success');
    }

    public function test_pemilik_yang_pindah_tetap_bisa_menutup_laporannya(): void
    {
        $laporan = $this->laporanMenungguAkhir();
        LeaderLine::where('id_user', $this->pemilik->id_user)
            ->update(['tanggal_berakhir' => now()->subDay()->toDateString()]);

        $this->tutup($this->pemilik, $laporan)->assertSessionHas('success');
    }

    public function test_kabar_verifikasi_akhir_hanya_ke_leader_yang_bisa_menutup(): void
    {
        $selesaikan = function (): void {
            $laporan = $this->laporanMenungguAkhir();
            $laporan->update(['status_laporan' => 'sedang_diperbaiki']);

            $this->actingAs($this->teknisi)->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'selesai',
                'tindakan' => 'Perbaikan selesai.',
                'waktu_mulai' => now()->subMinutes(15)->format('Y-m-d H:i:s'),
                'waktu_selesai' => now()->format('Y-m-d H:i:s'),
            ])->assertSessionHas('success');
        };

        $selesaikan();
        $this->assertSame(1, $this->pemilik->notifications()->count());
        $this->assertSame(0, $this->rekan->notifications()->count());

        $this->pemilik->forceFill(['status_aktif' => false])->save();

        $selesaikan();
        $this->assertSame(1, $this->pemilik->notifications()->count());
        $this->assertSame(1, $this->rekan->notifications()->count());
        $this->assertSame(0, $this->leaderLain->notifications()->count());
    }

    /* ---------- Kondisi mesin ---------- */

    #[DataProvider('urgensiDanKondisi')]
    public function test_kondisi_mesin_mengikuti_urgensi_saat_disetujui(string $urgensi, string $kondisi): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);
        $this->assertSame('baik', $this->kondisi());

        $this->setujuiAwal($laporan, $urgensi);

        $this->assertSame($kondisi, $this->kondisi());

        $log = AuditLog::where('subject_type', 'mesin')->latest('id')->first();
        $this->assertSame('UPDATE', $log->action);
        $this->assertStringContainsString($laporan->nomor_tiket, $log->description);
    }

    public static function urgensiDanKondisi(): array
    {
        return [
            ['rendah', 'rusak_ringan'],
            ['sedang', 'rusak_ringan'],
            ['tinggi', 'rusak_berat'],
            ['kritis', 'rusak_berat'],
        ];
    }

    public function test_laporan_ditolak_tidak_mengubah_kondisi_mesin(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);
        $this->setujuiAwal($laporan, 'kritis', 'ditolak');

        $this->assertSame('ditolak_leader', $laporan->fresh()->status_laporan);
        $this->assertSame('baik', $this->kondisi());
    }

    public function test_rusak_berat_tidak_diturunkan_laporan_ringan(): void
    {
        $this->master['mesinA']->update(['kondisi_mesin' => 'rusak_berat']);
        $this->setujuiAwal($this->makeReport($this->operator, $this->master['mesinA']), 'rendah');

        $this->assertSame('rusak_berat', $this->kondisi());
    }

    public function test_mesin_kembali_baik_hanya_setelah_laporan_selesai(): void
    {
        $this->master['mesinA']->update(['kondisi_mesin' => 'rusak_berat']);

        $ulang = $this->laporanMenungguAkhir();
        $this->tutup($this->pemilik, $ulang, 'ditolak')->assertSessionHas('success');
        $this->assertSame('perbaikan_ulang', $ulang->fresh()->status_laporan);
        $this->assertSame('rusak_berat', $this->kondisi());

        // Laporan lain pada mesin yang sama masih diperbaiki.
        $this->tutup($this->pemilik, $this->laporanMenungguAkhir())->assertSessionHas('success');
        $this->assertSame('rusak_berat', $this->kondisi());

        $ulang->fresh()->update(['status_laporan' => 'menunggu_verifikasi_selesai']);
        $this->tutup($this->pemilik, $ulang)->assertSessionHas('success');
        $this->assertSame('baik', $this->kondisi());
    }

    public function test_ubah_urgensi_menyesuaikan_kondisi_kecuali_sudah_diubah_manual(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);
        $ubah = fn (string $urgensi) => $this->actingAs($this->pemilik)
            ->put(route('leader.laporan.urgency.update', $laporan), ['tingkat_urgensi' => $urgensi])
            ->assertSessionHas('success');

        // Belum disetujui, kondisi belum ikut.
        $ubah('tinggi');
        $this->assertSame('baik', $this->kondisi());

        $this->setujuiAwal($laporan, 'sedang');
        $ubah('kritis');
        $this->assertSame('rusak_berat', $this->kondisi());

        $this->master['mesinA']->update(['kondisi_mesin' => 'maintenance']);
        $ubah('rendah');
        $this->assertSame('maintenance', $this->kondisi());
    }

    /* ---------- Penyelesaian, mesin terarsip, dan popup ---------- */

    public function test_tindakan_wajib_hanya_saat_perbaikan_selesai(): void
    {
        $laporan = $this->laporanMenungguAkhir();
        $laporan->update(['status_laporan' => 'sedang_diperbaiki']);
        $kirim = fn (array $data) => $this->actingAs($this->teknisi)
            ->post(route('teknisi.laporan.update', $laporan), $data);

        $kirim(['status_pekerjaan' => 'selesai', 'tindakan' => '   '])->assertSessionHasErrors('tindakan');
        $this->assertSame('sedang_diperbaiki', $laporan->fresh()->status_laporan);

        $kirim(['status_pekerjaan' => 'menunggu_sparepart'])->assertSessionHasNoErrors();
        $kirim(['status_pekerjaan' => 'selesai', 'tindakan' => 'Bearing diganti.'])->assertSessionHasNoErrors();
        $this->assertSame('menunggu_verifikasi_selesai', $laporan->fresh()->status_laporan);
    }

    public function test_mesin_dengan_laporan_berjalan_tidak_bisa_diarsipkan(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);
        $admin = $this->makeUser('Maintenance Support');
        $admin->role->update(['hak_akses' => $admin->role->hak_akses . '|mesin.delete']);

        $this->actingAs($admin)->delete(route('mesin.destroy', $this->master['mesinA']))->assertSessionHas('error');
        $this->assertNotSoftDeleted($this->master['mesinA']);

        $laporan->update(['status_laporan' => 'selesai']);

        $this->actingAs($admin)->delete(route('mesin.destroy', $this->master['mesinA']))->assertSessionHas('success');
        $this->assertSoftDeleted($this->master['mesinA']);

        // Laporan lama tetap menyebut mesinnya.
        $this->actingAs($this->operator)->get(route('laporan.index'))
            ->assertOk()->assertSee($this->master['mesinA']->nama_mesin);
    }

    public function test_kabar_realtime_menyebut_pelakunya(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);
        $this->actingAs($this->pemilik);

        $this->assertSame($this->pemilik->id_user, (new LaporanUpdated($laporan))->broadcastWith()['id_pelaku']);
    }

    /* ---------- Temuan 4, 5, 7, 8 ---------- */

    public function test_waktu_mulai_mengikuti_pekerjaan_yang_berjalan(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], ['status_laporan' => 'disetujui_leader']);
        $this->travelTo('2026-12-20 08:00:00');
        $this->actingAs($this->teknisi)->post(route('teknisi.laporan.take', $laporan), ['password' => 'Password123']);

        $this->travelTo('2026-12-20 10:30:00');
        $this->get(route('laporan.show', $laporan))->assertSee('value="2026-12-20T08:00"', false);
        $this->post(route('teknisi.laporan.update', $laporan), ['status_pekerjaan' => 'selesai', 'tindakan' => 'Ganti bearing.'])
            ->assertSessionHasNoErrors();

        $riwayat = $laporan->riwayatPerbaikan()->orderByDesc('id_riwayat')->first();
        $this->assertSame('08:00 10:30', $riwayat->waktu_mulai->format('H:i') . ' ' . $riwayat->waktu_selesai->format('H:i'));

        // Perbaikan ulang dihitung sejak Leader menolak hasilnya.
        $this->travelTo('2026-12-20 11:00:00');
        VerifikasiLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $this->pemilik->id_user,
            'jenis_verifikasi' => 'verifikasi_akhir',
            'hasil_verifikasi' => 'ditolak',
        ]);
        $this->travelTo('2026-12-20 13:00:00');
        $this->assertSame('11:00', $laporan->fresh()->mulaiPerbaikan()->format('H:i'));
    }

    public function test_user_yang_lewat_tanggal_keluar_dinonaktifkan_dan_tidak_dikabari(): void
    {
        $this->pemilik->forceFill(['tanggal_berakhir_join' => now()->subDays(3)->toDateString()])->save();
        LeaderLine::where('id_user', $this->pemilik->id_user)->update(['tanggal_bergabung' => now()->subMonth()->toDateString()]);
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        app(\App\Services\Notifications\LaporanNotifier::class)->notify($this->pemilik->fresh(), $laporan, 'Uji', 'uji');
        $this->assertSame(0, $this->pemilik->notifications()->count());

        $this->artisan('user:nonaktifkan-keluar')->expectsOutput('1 user dinonaktifkan.')->assertSuccessful();

        $this->assertFalse($this->pemilik->fresh()->status_aktif);
        $this->assertTrue($this->rekan->fresh()->status_aktif);
        $this->assertSame(
            now()->subDays(3)->toDateString(),
            LeaderLine::where('id_user', $this->pemilik->id_user)->first()->tanggal_berakhir->toDateString()
        );
        $this->assertSame(1, AuditLog::where('description', 'like', 'Menonaktifkan user otomatis%')->count());
    }

    public function test_daftar_user_menunjukkan_status_benar_tanpa_scheduler(): void
    {
        $this->pemilik->forceFill(['tanggal_berakhir_join' => now()->toDateString()])->save();

        $this->actingAs($this->makeUser('Data Entry'))->get(route('master.users.index'))->assertOk();

        $this->assertFalse($this->pemilik->fresh()->status_aktif);
    }

    private function ubahUser(User $user, array $data)
    {
        return $this->actingAs($this->makeUser('Data Entry'))
            ->withSession(['auth.password_confirmed_at' => time()])
            ->put(route('master.users.update', $user), $data + ['id_role' => $user->id_role, 'status_aktif' => 1])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
    }

    public function test_ganti_role_menutup_penempatan_role_lama(): void
    {
        LeaderLine::where('id_user', $this->pemilik->id_user)->update(['tanggal_bergabung' => now()->subMonth()->toDateString()]);

        // Role lain dengan tugas yang sama tidak mengeluarkan user dari line.
        $senior = Role::create(['nama_role' => 'Leader Senior', 'hak_akses' => 'leader_area']);
        $this->ubahUser($this->pemilik, ['id_role' => $senior->id_role]);
        $this->assertNull(LeaderLine::where('id_user', $this->pemilik->id_user)->first()->tanggal_berakhir);

        $this->ubahUser($this->pemilik->fresh(), ['id_role' => Role::where('nama_role', 'Teknisi')->value('id_role')]);
        $this->assertSame(
            now()->subDay()->toDateString(),
            LeaderLine::where('id_user', $this->pemilik->id_user)->first()->tanggal_berakhir->toDateString()
        );
    }

    public function test_menonaktifkan_user_menghapus_penempatan_yang_belum_mulai(): void
    {
        $nanti = LeaderLine::create([
            'id_user' => $this->pemilik->id_user,
            'id_line_produksi' => $this->master['lineB']->id_line_produksi,
            'tanggal_bergabung' => now()->addWeek()->toDateString(),
        ]);

        $this->ubahUser($this->pemilik, ['status_aktif' => 0, 'alasan_nonaktif' => 'Keluar.']);

        $this->assertModelMissing($nanti);
        $lama = LeaderLine::where('id_user', $this->pemilik->id_user)->sole();
        $this->assertSame(now()->toDateString(), $lama->tanggal_berakhir->toDateString());
        $this->assertSame(1, AuditLog::where('description', 'Menghapus penempatan yang belum mulai')->count());
    }

    public function test_kata_line_di_sapaan_dashboard_tidak_dobel(): void
    {
        foreach (['Line Assembly' => 'Line Assembly', 'PCB Assembly' => 'Line PCB Assembly', 'Lineal' => 'Line Lineal'] as $nama => $label) {
            $this->master['lineA']->update(['nama_line_produksi' => $nama]);

            $this->actingAs($this->pemilik)->get(route('dashboard'))
                ->assertSee($label)->assertDontSee('Line Line ');
        }
    }

    public function test_notifikasi_kesalahan_tanpa_titik(): void
    {
        $this->actingAs($this->operator)->withSession(['error' => 'Pesan uji.'])->get(route('dashboard'))
            ->assertSee('Pesan uji.')->assertDontSee('list-disc', false);
    }

    public function test_waktu_perbaikan_tidak_boleh_mustahil(): void
    {
        $this->travelTo('2026-12-20 08:00:30');
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'diambil_teknisi',
            'id_teknisi_aktif' => $this->teknisi->id_user,
        ]);
        $this->travelTo('2026-12-20 10:00:20');
        $this->actingAs($this->teknisi);
        $kirim = fn (string $mulai, ?string $selesai) => $this->from(route('laporan.show', $laporan))
            ->post(route('teknisi.laporan.update', $laporan), [
                'status_pekerjaan' => 'selesai', 'tindakan' => 'Ganti bearing.', 'waktu_mulai' => $mulai, 'waktu_selesai' => $selesai,
            ]);

        // Salah bulan, salah hari, dan mulai yang belum terjadi.
        $kirim('2026-12-20T08:10', '2027-12-20T09:00')->assertSessionHasErrors(['waktu_selesai' => 'Waktu selesai belum terjadi. Periksa lagi tanggal dan jamnya.']);
        $kirim('2026-12-19T08:10', '2026-12-19T09:00')->assertSessionHasErrors(['waktu_selesai' => 'Waktu selesai tidak boleh sebelum laporan dibuat, 20 Des 2026, 08:00.']);
        $kirim('2026-12-21T08:10', null)->assertSessionHasErrors('waktu_mulai');
        $this->assertSame('diambil_teknisi', $laporan->fresh()->status_laporan);

        // Menit yang sama dengan sekarang, dan pengerjaan yang dimulai sebelum laporannya ditulis, tetap boleh.
        $kirim('2026-12-20T07:50', '2026-12-20T10:00')->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame('menunggu_verifikasi_selesai', $laporan->fresh()->status_laporan);
    }
}
