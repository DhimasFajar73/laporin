<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class KonfirmasiPasswordTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->admin = $this->makeUser('Data Entry', ['password' => 'Password123']);
        $this->operator = $this->makeUser('Operator', ['password' => 'Password123']);
        $this->actingAs($this->admin);
    }

    private function konfirmasi(string $password = 'Password123')
    {
        return $this->postJson(route('password.confirm'), ['password' => $password]);
    }

    private function resetPassword()
    {
        return $this->from(route('master.users.edit', $this->operator))
            ->post(route('master.users.reset-password', $this->operator), ['password_baru' => 'PasswordBaru9', 'password_baru_confirmation' => 'PasswordBaru9']);
    }

    private function ubahUser(array $isian)
    {
        return $this->from(route('master.users.edit', $this->operator))
            ->put(route('master.users.update', $this->operator), $isian + ['id_role' => $this->operator->id_role, 'status_aktif' => 1]);
    }

    public function test_reset_password_ditolak_sebelum_konfirmasi_dan_isian_rahasia_tidak_disimpan(): void
    {
        $this->resetPassword()
            ->assertRedirect(route('master.users.edit', $this->operator))
            ->assertSessionHas('error')
            ->assertSessionHas('sandi_diminta')
            ->assertSessionMissing('_old_input.password_baru');
        $this->assertTrue(Hash::check('Password123', $this->operator->fresh()->password));

        $this->get(route('master.users.edit', $this->operator))->assertSee('data-wajib', false);

        $this->konfirmasi()->assertOk()->assertJson(['berlaku' => 900]);
        $this->resetPassword()->assertSessionHas('success');
        $this->assertTrue(Hash::check('PasswordBaru9', $this->operator->fresh()->password));
    }

    public function test_konfirmasi_habis_setelah_15_menit(): void
    {
        $this->konfirmasi()->assertOk();

        $this->travel(14)->minutes();
        $this->resetPassword()->assertSessionHas('success');

        $this->travel(2)->minutes();
        $this->resetPassword()->assertSessionHas('error');
    }

    public function test_tiga_kali_salah_mengunci_60_detik_walau_password_benar(): void
    {
        $this->konfirmasi('salah')->assertStatus(422)->assertJson(['message' => 'Password salah. Sisa 2 percobaan.', 'tunggu' => 0]);
        $this->konfirmasi('salah')->assertStatus(422);
        $terkunci = $this->konfirmasi('salah')->assertStatus(429);
        $this->assertGreaterThan(50, $terkunci->json('tunggu'));

        $this->konfirmasi()->assertStatus(429);
        $this->resetPassword()->assertSessionHas('error');
        $this->assertSame(3, AuditLog::where('action', 'PASSWORD_CONFIRM_FAILED')->count());

        $this->travel(61)->seconds();
        $this->konfirmasi()->assertOk();

        // Berhasil mengembalikan jatah percobaan.
        $this->konfirmasi('salah')->assertJson(['message' => 'Password salah. Sisa 2 percobaan.']);
    }

    public function test_ubah_user_hanya_meminta_password_untuk_role_dan_nonaktif(): void
    {
        $this->ubahUser(['tanggal_join' => '2026-01-05'])->assertSessionMissing('error');
        $this->assertSame('2026-01-05', $this->operator->fresh()->tanggal_join->toDateString());

        $leader = Role::where('nama_role', 'Leader Area')->value('id_role');
        $this->ubahUser(['id_role' => $leader])->assertSessionHas('sandi_diminta');
        $this->ubahUser(['status_aktif' => 0, 'alasan_nonaktif' => 'Keluar'])->assertSessionHas('sandi_diminta');
        $this->assertNotEquals($leader, $this->operator->fresh()->id_role);
        $this->assertTrue((bool) $this->operator->fresh()->status_aktif);

        $this->konfirmasi();
        $this->ubahUser(['id_role' => $leader]);
        $this->assertEquals($leader, $this->operator->fresh()->id_role);
    }

    public function test_ubah_role_hanya_meminta_password_bila_izinnya_berubah(): void
    {
        $role = Role::create(['nama_role' => 'Gudang', 'hak_akses' => 'gedung.read|line.read']);
        $ubah = fn (array $izin, string $nama) => $this->put(route('master.roles.update', $role), ['nama_role' => $nama, 'hak_akses' => $izin]);

        $ubah(['line.read', 'gedung.read'], 'Gudang Barat')->assertSessionHas('success');
        $ubah(['line.read', 'gedung.read', 'user.read'], 'Gudang Barat')->assertSessionHas('sandi_diminta');
        $this->assertStringNotContainsString('user.read', $role->fresh()->hak_akses);

        $this->konfirmasi();
        $ubah(['line.read', 'gedung.read', 'user.read'], 'Gudang Barat')->assertSessionHas('success');
        $this->assertStringContainsString('user.read', $role->fresh()->hak_akses);
    }

    public function test_semua_tindakan_berisiko_dijaga_dan_halamannya_membawa_popup(): void
    {
        foreach (['users.store', 'users.import', 'users.import.lengkapi', 'users.destroy', 'users.reset-password', 'roles.store', 'roles.destroy'] as $nama) {
            $this->assertContains('password.confirm', Route::getRoutes()->getByName("master.{$nama}")->gatherMiddleware(), $nama);
        }

        $role = Role::where('nama_role', 'Operator')->firstOrFail();
        foreach ([route('master.users.create'), route('master.users.edit', $this->operator), route('master.users.import.create'), route('master.roles.create'), route('master.roles.edit', $role)] as $url) {
            $this->get($url)->assertOk()->assertSee('id="konfirmasi-sandi"', false)->assertSee('data-sisa="0"', false);
        }

        $this->postJson(route('master.users.store'), [])->assertStatus(423);
    }

    public function test_tanpa_hak_akses_tetap_ditolak_lebih_dulu(): void
    {
        $this->actingAs($this->operator)->post(route('master.users.reset-password', $this->admin), [])->assertForbidden();
    }
}
