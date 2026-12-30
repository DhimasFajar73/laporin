<?php

namespace Tests\Feature;

use App\Models\AnggotaJadwalRotasi;
use App\Models\AuditLog;
use App\Models\JadwalRotasiShift;
use App\Models\LeaderLine;
use App\Models\OperatorLine;
use App\Models\Role;
use App\Models\SesiShiftOperator;
use App\Models\TemporaryUserPassword;
use App\Models\User;
use App\Notifications\PasswordResetRequestNotification;
use App\Support\ImporUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

/** Aturan ganti role dan menonaktifkan user sama di form dan di import. */
class AturanUbahUserTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private array $master;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->master = $this->makeMasterData();
        $this->admin = $this->makeUser('Data Entry');
        $this->actingAs($this->admin)->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);
    }

    private function ubah(User $user, array $data)
    {
        return $this->from(route('master.users.edit', $user))
            ->put(route('master.users.update', $user), $data + ['id_role' => $user->id_role, 'status_aktif' => 1]);
    }

    private function impor(User $user, array $data)
    {
        return $this->postJson(route('master.users.import.simpan'), [
            'awal' => true,
            'sumber' => 'Data tempelan',
            'baris' => [['no' => 2, 'lama' => true, 'data' => $data + ['nama_user' => $user->nama_user, 'nik' => $user->nik]]],
        ])->assertOk();
    }

    private function periksa(User $user, array $data): array
    {
        return $this->postJson(route('master.users.import.periksa'), [
            'baris' => [['no' => 2, 'data' => $data + ['nama_user' => $user->nama_user, 'nik' => $user->nik]]],
        ])->assertOk()->json('hasil.0');
    }

    private function anggotaRotasi(User $user): AnggotaJadwalRotasi
    {
        $jadwal = JadwalRotasiShift::create([
            'nama_jadwal' => 'Rotasi Uji',
            'interval_hari' => 7,
            'jumlah_hari_libur' => 0,
            'urutan_shift' => [$this->master['shift']->id_shift],
            'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'status_aktif' => true,
            'id_user_pembuat' => $this->admin->id_user,
        ]);

        return AnggotaJadwalRotasi::create([
            'id_jadwal_rotasi' => $jadwal->id_jadwal_rotasi,
            'id_user' => $user->id_user,
            'tanggal_mulai_rotasi' => now()->subDay()->toDateString(),
            'status_aktif' => true,
        ]);
    }

    private function idRole(string $nama): int
    {
        return Role::where('nama_role', $nama)->value('id_role');
    }

    public function test_role_sendiri_tidak_bisa_diganti_lewat_form(): void
    {
        $this->ubah($this->admin, ['id_role' => $this->idRole('CEO')])->assertSessionHasErrors('id_role');
        $this->assertSame($this->idRole('Data Entry'), $this->admin->fresh()->id_role);
    }

    public function test_akun_sendiri_tidak_bisa_dinonaktifkan_lewat_form(): void
    {
        $this->ubah($this->admin, ['status_aktif' => 0, 'alasan_nonaktif' => 'Coba.'])->assertSessionHasErrors('status_aktif');
        $this->assertTrue($this->admin->fresh()->status_aktif);
    }

    public function test_masa_kerja_sendiri_tetap_bisa_diubah(): void
    {
        $this->get(route('master.users.edit', $this->admin))->assertOk()->assertSee('Anda tidak bisa mengubah role sendiri.');

        // Pilihan role terkunci, jadi peramban tidak mengirimnya.
        $this->put(route('master.users.update', $this->admin), ['status_aktif' => 1, 'tanggal_join' => '2025-05-05'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame('2025-05-05', $this->admin->fresh()->tanggal_join->toDateString());
        $this->assertSame($this->idRole('Data Entry'), $this->admin->fresh()->id_role);
    }

    public function test_import_mengikuti_larangan_yang_sama(): void
    {
        $ceo = $this->makeUser('CEO');

        $this->assertArrayHasKey('role', $this->periksa($ceo, ['role' => 'Operator'])['galat']);
        $this->assertArrayHasKey('role', $this->periksa($this->admin, ['role' => 'CEO'])['galat']);
        $this->assertArrayHasKey('status', $this->periksa($this->admin, ['status' => 'Nonaktif', 'alasan_nonaktif' => 'Coba'])['galat']);

        $this->impor($ceo, ['role' => 'Operator'])->assertJson(['diperbarui' => 0, 'tertunda' => 1]);
        $this->impor($this->admin, ['role' => 'CEO'])->assertJson(['diperbarui' => 0, 'tertunda' => 1]);
        $this->assertSame($this->idRole('CEO'), $ceo->fresh()->id_role);
        $this->assertSame($this->idRole('Data Entry'), $this->admin->fresh()->id_role);

        // Hasil export menyebut role yang sama; itu bukan perubahan.
        $this->impor($ceo, ['role' => 'CEO', 'status' => 'Aktif', 'kota_lahir' => 'Batam'])->assertJson(['diperbarui' => 1]);
        $this->impor($this->admin, ['role' => 'data entry', 'status' => 'Aktif'])->assertJson(['diperbarui' => 1]);
    }

    public function test_import_nonaktif_mengeluarkan_user_dari_line_dan_shift(): void
    {
        $operator = $this->makeUser('Operator');
        $this->placeOperator($operator, $this->master['lineA']->id_line_produksi);
        $anggota = $this->anggotaRotasi($operator);

        $data = ['status' => 'Nonaktif', 'alasan_nonaktif' => 'Kontrak berakhir'];
        $this->assertContains(['Penempatan line', '', 'ditutup'], $this->periksa($operator, $data)['beda']);
        $this->impor($operator, $data)->assertJson(['diperbarui' => 1]);

        $this->assertFalse($operator->fresh()->status_aktif);
        $this->assertSame(now()->toDateString(), OperatorLine::where('id_user', $operator->id_user)->sole()->tanggal_berakhir?->toDateString());
        $this->assertFalse((bool) $anggota->fresh()->status_aktif);
    }

    public function test_import_ganti_role_menutup_penempatan_role_lama(): void
    {
        $leader = $this->makeUser('Leader Area');
        $tempat = LeaderLine::create([
            'id_user' => $leader->id_user,
            'id_line_produksi' => $this->master['lineA']->id_line_produksi,
            'tanggal_bergabung' => now()->subMonth()->toDateString(),
        ]);

        // Role yang sama tidak mengeluarkan user dari line.
        $this->assertNotContains(['Penempatan line', '', 'ditutup'], $this->periksa($leader, ['role' => 'Leader Area'])['beda']);
        $this->impor($leader, ['role' => 'Leader Area'])->assertJson(['diperbarui' => 1]);
        $this->assertNull($tempat->fresh()->tanggal_berakhir);

        $this->assertContains(['Penempatan line', '', 'ditutup'], $this->periksa($leader, ['role' => 'Teknisi'])['beda']);
        $this->impor($leader, ['role' => 'Teknisi'])->assertJson(['diperbarui' => 1]);
        $this->assertSame(now()->subDay()->toDateString(), $tempat->fresh()->tanggal_berakhir?->toDateString());
    }

    public function test_larangan_akun_sendiri_hanya_untuk_yang_sedang_login(): void
    {
        $lain = $this->makeUser('Data Entry');

        $this->assertSame([], (new ImporUser())->periksa((new ImporUser())->rapikan([
            'nama_user' => $lain->nama_user, 'nik' => $lain->nik, 'role' => 'Operator',
        ])));
        $this->ubah($lain, ['id_role' => $this->idRole('Operator')])->assertSessionHasNoErrors();
        $this->assertSame($this->idRole('Operator'), $lain->fresh()->id_role);
    }

    public function test_import_menolak_password_lemah_seperti_form(): void
    {
        $user = $this->makeUser('Operator');

        foreach (['12345678', 'passwordsaja', 'Pendek1', 'Aa1' . str_repeat('x', 70)] as $lemah) {
            $this->assertArrayHasKey('password', $this->periksa($user, ['password' => $lemah])['galat'], $lemah);
        }

        $this->assertSame(
            'Password harus mengandung huruf besar, mengandung huruf kecil.',
            $this->periksa($user, ['password' => '12345678'])['galat']['password']
        );
        $this->impor($user, ['password' => '12345678'])->assertJson(['diperbarui' => 0, 'tertunda' => 1]);
        $this->assertTrue(Hash::check('Password123', $user->fresh()->password));
        $this->impor($user, ['password' => 'PasswordKuat9'])->assertJson(['diperbarui' => 1]);
        $this->assertTrue(Hash::check('PasswordKuat9', $user->fresh()->password));
    }

    public function test_password_dari_import_menggantikan_password_sementara_lama(): void
    {
        $user = $this->makeUser('Operator');
        TemporaryUserPassword::create([
            'id_user' => $user->id_user, 'created_by' => $this->admin->id_user, 'password_encrypted' => Crypt::encryptString('LamaLama1!'),
        ]);
        $this->admin->notify(new PasswordResetRequestNotification($user));

        // Import tanpa password tidak menyentuhnya.
        $this->impor($user, ['kota_lahir' => 'Batam']);
        $this->assertSame(1, TemporaryUserPassword::count());

        $this->impor($user, ['password' => 'PasswordKuat9']);
        $this->assertSame(0, TemporaryUserPassword::count());
        $this->assertSame(0, $this->admin->unreadNotifications()->count());
    }

    public function test_mengarsipkan_user_tercatat_di_audit_log(): void
    {
        $user = $this->makeUser('Operator', ['status_aktif' => false]);

        $this->delete(route('master.users.destroy', $user))->assertSessionHas('success');

        $catatan = AuditLog::where('description', 'Mengarsipkan user')->sole();
        $this->assertEquals($user->id_user, $catatan->subject_id);
        $this->assertSame('ARCHIVE', $catatan->action);
        $this->assertStringNotContainsString((string) $user->password, json_encode($catatan->toArray()));
    }

    private function sesiBerjalan(User $operator): SesiShiftOperator
    {
        $this->placeOperator($operator, $this->master['lineA']->id_line_produksi);

        return SesiShiftOperator::create([
            'id_user' => $operator->id_user,
            'id_shift' => $this->master['shift']->id_shift,
            'id_mesin' => $this->master['mesinA']->id_mesin,
            'tanggal_shift' => '2026-12-16',
            'shift_mulai_at' => '2026-12-16 06:00:00',
            'shift_selesai_at' => '2026-12-16 14:00:00',
            'batas_check_out_at' => '2026-12-16 14:30:00',
            'check_in_at' => '2026-12-16 05:55:00',
            'status' => SesiShiftOperator::STATUS_AKTIF,
        ]);
    }

    public function test_sesi_shift_ditutup_saat_operator_dinonaktifkan_atau_ganti_role(): void
    {
        $this->travelTo('2026-12-16 09:00:00');
        $this->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);
        $leader = Role::where('nama_role', 'Leader Area')->value('id_role');

        $perubahan = [
            fn (User $u) => $this->ubah($u, ['status_aktif' => 0, 'alasan_nonaktif' => 'Mengundurkan diri'])->assertSessionHasNoErrors(),
            fn (User $u) => $this->ubah($u, ['id_role' => $leader])->assertSessionHasNoErrors(),
            fn (User $u) => $this->impor($u, ['status' => 'Nonaktif', 'alasan_nonaktif' => 'Kontrak berakhir']),
            fn (User $u) => $this->impor($u, ['role' => 'Leader Area']),
        ];

        foreach ($perubahan as $i => $ubah) {
            $operator = $this->makeUser('Operator');
            $sesi = $this->sesiBerjalan($operator);
            $ubah($operator);
            $sesi->refresh();

            $this->assertSame([SesiShiftOperator::STATUS_SELESAI, '2026-12-16 09:00:00', SesiShiftOperator::CHECKOUT_OTOMATIS],
                [$sesi->status, $sesi->check_out_at?->toDateTimeString(), $sesi->check_out_jenis], "Perubahan ke-{$i}");
        }

        $this->assertSame(4, AuditLog::where('action', 'CHECK_OUT')->count());

        // Perubahan lain tidak mengganggu shift yang sedang berjalan.
        $operator = $this->makeUser('Operator');
        $sesi = $this->sesiBerjalan($operator);
        $this->ubah($operator, ['tanggal_join' => '2026-01-05'])->assertSessionHasNoErrors();
        $this->assertTrue($sesi->fresh()->isAktif());
    }

    public function test_sesi_shift_ditutup_saat_masa_kerja_berakhir(): void
    {
        $operator = $this->makeUser('Operator', ['tanggal_berakhir_join' => '2026-12-17']);
        $sesi = $this->sesiBerjalan($operator);
        $sesi->update(['batas_check_out_at' => '2026-12-17 06:30:00']);

        $this->travelTo('2026-12-17 00:05:00');
        $this->artisan('user:nonaktifkan-keluar')->assertSuccessful();

        $this->assertSame('2026-12-17 00:05:00', $sesi->fresh()->check_out_at?->toDateTimeString());
    }
}
