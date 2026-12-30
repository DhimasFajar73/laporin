<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebPushSubscription;
use App\Services\Notifications\PushDeviceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class SesiSetelahGantiPasswordTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private const BARU = 'SandiBaru#2026';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->user = $this->makeUser('CEO');
    }

    private function masuk(array $lain = [])
    {
        return $this->post(route('login'), ['nik' => $this->user->nik, 'password' => 'Password123'] + $lain)
            ->assertRedirect(route('dashboard'));
    }

    /** Permintaan berikutnya membaca user dari session lagi, seperti di browser. */
    private function bukaDashboard()
    {
        Auth::forgetGuards();

        return $this->get(route('dashboard'));
    }

    public function test_sesi_yang_masih_login_keluar_setelah_password_direset(): void
    {
        $this->masuk();
        $this->bukaDashboard()->assertOk();

        // Data Entry mereset password dari komputer lain.
        $this->user->fresh()->update(['password' => self::BARU]);

        $this->bukaDashboard()
            ->assertRedirect(route('login'))
            ->assertSessionHas('warning', 'Password akun ini sudah diganti. Masuk lagi dengan password baru.');
        $this->assertGuest();
    }

    public function test_permintaan_di_latar_mendapat_401_setelah_password_direset(): void
    {
        $this->masuk();
        $this->bukaDashboard()->assertOk();
        $this->user->fresh()->update(['password' => self::BARU]);

        Auth::forgetGuards();
        $this->getJson(route('dashboard'))->assertUnauthorized();
    }

    public function test_perangkat_yang_mengganti_password_tetap_login(): void
    {
        $this->masuk();
        $this->bukaDashboard()->assertOk();

        Auth::forgetGuards();
        $this->post(route('profile.password.update'), [
            'password_lama' => 'Password123',
            'password' => self::BARU,
            'password_confirmation' => self::BARU,
        ])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));

        $this->bukaDashboard()->assertOk();
    }

    public function test_ingat_saya_tetap_berlaku_setelah_mengganti_password_sendiri(): void
    {
        $nama = Auth::guard()->getRecallerName();
        $lama = $this->masuk(['remember' => 1])->getCookie($nama)->getValue();

        Auth::forgetGuards();
        $baru = $this->withCookie($nama, $lama)->post(route('profile.password.update'), [
            'password_lama' => 'Password123',
            'password' => self::BARU,
            'password_confirmation' => self::BARU,
        ])->assertSessionHasNoErrors()->getCookie($nama)?->getValue();

        $this->assertNotNull($baru);

        // Session habis; hanya cookie "Ingat saya" yang tersisa.
        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie($nama, $baru)->get(route('dashboard'))->assertOk();
    }

    private function perangkat(User $user, string $nama): WebPushSubscription
    {
        $alamat = "https://push.contoh.test/{$nama}";

        return WebPushSubscription::create([
            'id_user' => $user->id_user,
            'endpoint' => $alamat,
            'endpoint_hash' => hash('sha256', $alamat),
            'p256dh' => 'kunci-p256dh',
            'auth' => 'kunci-auth',
            'content_encoding' => 'aes128gcm',
        ]);
    }

    public function test_reset_password_menghentikan_notifikasi_di_semua_perangkat_user_itu(): void
    {
        $admin = $this->makeUser('Data Entry');
        $this->perangkat($this->user, 'hp-hilang');
        $lain = $this->perangkat($admin, 'komputer-admin');

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('master.users.reset-password', $this->user), ['password_baru' => self::BARU, 'password_baru_confirmation' => self::BARU])
            ->assertSessionHasNoErrors();

        $this->assertSame([$lain->id], WebPushSubscription::pluck('id')->all());
    }

    public function test_ganti_password_sendiri_hanya_menyisakan_notifikasi_di_perangkat_ini(): void
    {
        $ini = $this->perangkat($this->user, 'komputer-ini');
        $this->perangkat($this->user, 'hp-lama');

        $this->actingAs($this->user)->withCookie(PushDeviceService::COOKIE, $ini->endpoint_hash)
            ->post(route('profile.password.update'), [
                'password_lama' => 'Password123', 'password' => self::BARU, 'password_confirmation' => self::BARU,
            ])->assertSessionHasNoErrors();

        $this->assertSame([$ini->id], WebPushSubscription::pluck('id')->all());
    }
}
