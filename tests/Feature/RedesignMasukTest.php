<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class RedesignMasukTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function masuk(string $nik, string $password)
    {
        return $this->from(route('login'))->followingRedirects()->post(route('login.store'), ['nik' => $nik, 'password' => $password]);
    }

    public function test_login_shows_error_keeps_nik_and_locks_after_repeated_failures(): void
    {
        $user = $this->makeUser('Operator');

        $this->get(route('login'))->assertOk()->assertSee('masuk-pabrik.webp')->assertDontSee('data-kunci=', false)->assertDontSee('unpkg.com/lucide', false);
        $this->masuk($user->nik, 'salah')->assertOk()->assertSee('NIK atau password salah.')->assertSee('value="' . $user->nik . '"', false);

        foreach (range(1, 4) as $ulang) {
            $jawaban = $this->masuk($user->nik, 'salah');
        }
        $jawaban->assertSee('Terlalu banyak percobaan')->assertSee('data-kunci=', false)->assertDontSee('NIK atau password salah.');
    }

    public function test_forgot_password_shows_same_steps_for_known_and_unknown_nik(): void
    {
        $user = $this->makeUser('Operator');
        $isi = fn (string $nik) => $this->from(route('password.forgot'))->followingRedirects()
            ->post(route('password.forgot.store'), ['nik' => $nik])->assertOk()->assertSee('Temui Data Entry')->assertDontSee($nik);

        $isi($user->nik);
        $isi('TIDAKADA99');
        $this->get(route('password.forgot'))->assertSee('Kirim permintaan')->assertDontSee('Temui Data Entry');
    }

    public function test_temporary_password_page_shows_the_account_without_link_home(): void
    {
        $user = $this->makeUser('Operator', ['wajib_ganti_password' => true]);

        $this->actingAs($user)->get(route('profile.password'))->assertOk()
            ->assertSee($user->nama_user)->assertSee('Simpan dan lanjutkan')->assertSee(route('logout'))
            ->assertDontSee('ke halaman depan');
    }
}
