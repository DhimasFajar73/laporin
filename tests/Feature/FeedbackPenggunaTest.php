<?php

namespace Tests\Feature;

use App\Models\LaporanKerusakan;
use App\Models\Role;
use App\Models\User;
use App\Models\VerifikasiLaporan;
use App\Models\RiwayatPerbaikan;
use App\Rules\StrongPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

/**
 * Perbaikan dari dokumen "Feedback Pengguna" (Desember 2026).
 */
class FeedbackPenggunaTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);

        $this->seedRoles();
        $this->master = $this->makeMasterData();
        $this->support = $this->makeUser('Maintenance Support');
    }

    public function test_weak_password_lists_every_missing_requirement_at_once(): void
    {
        $pesan = validator(['p' => 'abcdefg'], ['p' => new StrongPassword()])->errors()->all();

        $this->assertCount(1, $pesan);
        $this->assertStringContainsString('minimal 8 karakter', $pesan[0]);
        $this->assertStringContainsString('huruf besar', $pesan[0]);
        $this->assertStringContainsString('angka', $pesan[0]);
        $this->assertStringNotContainsString('huruf kecil', $pesan[0]);

        $this->assertTrue(validator(['p' => 'Abcdefg1'], ['p' => new StrongPassword()])->passes());
    }

    public function test_email_needs_full_domain_and_phone_needs_ten_digits(): void
    {
        $kirim = fn (string $email, string $telepon) => $this->actingAs($this->makeUser('Data Entry'))
            ->from(route('master.users.create'))
            ->post(route('master.users.store'), [
                'nama_user' => 'User Baru',
                'id_role' => Role::where('nama_role', 'Operator')->value('id_role'),
                'email' => $email,
                'nomor_telepon' => $telepon,
                'password' => 'PasswordKuat9',
                'password_confirmation' => 'PasswordKuat9',
                'status_aktif' => '1',
            ]);

        $kirim('ayang@gmail', '08888888')->assertSessionHasErrors(['email', 'nomor_telepon']);
        $kirim('ayang@gmail.com', '081234567')->assertSessionHasErrors('nomor_telepon');
        $kirim('ayang@gmail.com', '0812345678')->assertSessionHasNoErrors();
        $kirim('', '')->assertSessionHasNoErrors();

        $this->actingAs($this->makeUser('Operator'))
            ->put(route('profile.update'), ['email' => 'ayang@kantor'])
            ->assertSessionHasErrors('email');
    }

    public function test_rejected_report_no_longer_locks_the_machine(): void
    {
        $pelapor = $this->makeUser('Operator');
        $lain = $this->makeUser('Operator');
        $this->placeOperator($pelapor, $this->master['lineA']->id_line_produksi);
        $this->placeOperator($lain, $this->master['lineA']->id_line_produksi);

        $ditolak = $this->makeReport($pelapor, $this->master['mesinA'], [
            'status_laporan' => 'ditolak_leader',
        ]);

        $isi = [
            'id_mesin' => $this->master['mesinA']->id_mesin,
            'deskripsi_kerusakan' => 'Mesin berhenti saat memproses material.',
            'tingkat_urgensi' => 'sedang',
        ];

        $this->actingAs($lain)
            ->get(route('laporan.create'))
            ->assertViewHas('activeMachineIds', []);

        $this->actingAs($lain)
            ->post(route('laporan.store'), $isi)
            ->assertRedirect(route('laporan.index'))
            ->assertSessionHasNoErrors();

        // Laporan lama tidak boleh aktif lagi selama ada laporan lain yang berjalan.
        $this->actingAs($pelapor)
            ->put(route('laporan.update', $ditolak), $isi)
            ->assertSessionHasErrors('id_mesin');

        $this->assertSame('ditolak_leader', $ditolak->fresh()->status_laporan);
    }

    public function test_rework_notifies_technician_from_history_when_active_reference_is_missing(): void
    {
        $leader = $this->makeUser('Leader Area');
        $teknisi = $this->makeUser('Teknisi');
        $laporan = $this->makeReport($this->makeUser('Operator'), $this->master['mesinA'], [
            'status_laporan' => 'menunggu_verifikasi_selesai',
            'id_teknisi_aktif' => null,
        ]);

        VerifikasiLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $leader->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
        ]);
        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_user' => $teknisi->id_user,
            'status_pekerjaan' => 'selesai',
            'waktu_mulai' => now(),
        ]);

        $this->actingAs($leader)
            ->post(route('leader.laporan.finalVerify', $laporan), [
                'hasil_verifikasi' => 'ditolak',
                'catatan_verifikasi' => 'Mesin masih bermasalah, mohon diperiksa lagi.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('perbaikan_ulang', $laporan->fresh()->status_laporan);
        $this->assertSame(1, $teknisi->notifications()->count());
    }

    public function test_machine_form_and_archive_show_gedung(): void
    {
        $this->actingAs($this->support)
            ->get(route('mesin.create'))
            ->assertOk()
            ->assertSeeInOrder(['<optgroup label="Gedung A">', '<optgroup label="Gedung B">', $this->master['lineC']->nama_line_produksi], false);

        $this->actingAs($this->support)
            ->get(route('mesin.edit', $this->master['mesinC']))
            ->assertOk()
            ->assertSee('<optgroup label="Gedung B">', false);

        $this->master['mesinC']->delete();

        $this->actingAs($this->support)
            ->get(route('mesin.arsip'))
            ->assertOk()
            ->assertSeeInOrder(['<tbody>', 'Mesin CNC C', 'Gedung B', '</tbody>'], false);
    }

    public function test_damage_history_counts_reports_per_machine_within_period(): void
    {
        $operator = $this->makeUser('Operator');
        $lapor = fn (string $mesin, int $hariLalu, string $status = 'selesai'): LaporanKerusakan => $this->makeReport(
            $operator,
            $this->master[$mesin],
            ['tanggal_lapor' => now()->subDays($hariLalu), 'status_laporan' => $status]
        );

        $lapor('mesinB', 1);
        $lapor('mesinB', 3, 'sedang_diperbaiki');
        $lapor('mesinA', 2);
        $lapor('mesinA', 20);
        $lapor('mesinA', 200);
        // Laporan yang ditolak Leader bukan kerusakan yang sah.
        $lapor('mesinC', 1, 'ditolak_leader');

        $this->actingAs($this->support)
            ->get(route('mesin.riwayat', ['periode' => 7]))
            ->assertOk()
            ->assertDontSee('Mesin CNC C')
            ->assertViewHas('ringkasan', ['kerusakan' => 3, 'mesin' => 2, 'belum_selesai' => 1])
            ->assertViewHas('mesin', fn ($m) => $m->pluck('jumlah_kerusakan', 'nama_mesin')->all()
                === ['Mesin Frais B' => 2, 'Mesin Bubut A' => 1]);

        // Tanpa pilihan (atau pilihan tidak dikenal) memakai 30 hari.
        $this->actingAs($this->support)
            ->get(route('mesin.riwayat', ['periode' => 'x']))
            ->assertViewHas('periode', 30)
            ->assertViewHas('ringkasan', fn ($r) => $r['kerusakan'] === 4);

        $this->actingAs($this->support)
            ->get(route('mesin.riwayat', ['periode' => 7, 'gedung' => $this->master['gedungB']->id_gedung]))
            ->assertViewHas('ringkasan', ['kerusakan' => 0, 'mesin' => 0, 'belum_selesai' => 0]);

        $this->actingAs($operator)->get(route('mesin.riwayat'))->assertForbidden();
    }

    public function test_machine_damage_detail_lists_repairs_within_period(): void
    {
        $teknisi = $this->makeUser('Teknisi');
        $baru = $this->makeReport($this->makeUser('Operator'), $this->master['mesinA'], [
            'tanggal_lapor' => now()->subDays(2),
            'status_laporan' => 'selesai',
        ]);
        $lama = $this->makeReport($this->makeUser('Operator'), $this->master['mesinA'], [
            'tanggal_lapor' => now()->subDays(60),
        ]);
        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $baru->id_laporan_kerusakan,
            'id_user' => $teknisi->id_user,
            'status_pekerjaan' => 'selesai',
            'tindakan' => 'Ganti bearing utama',
            'sparepart_diganti' => 'Bearing 6204',
            'waktu_mulai' => now()->subDay(),
        ]);

        $this->actingAs($this->support)
            ->get(route('mesin.riwayat.show', ['mesin' => $this->master['mesinA'], 'periode' => 7]))
            ->assertOk()
            ->assertSee($baru->nomor_tiket)
            ->assertSee('Ganti bearing utama')
            ->assertSee('Bearing 6204')
            ->assertSee($teknisi->nama_user)
            ->assertDontSee($lama->nomor_tiket);
    }
}
