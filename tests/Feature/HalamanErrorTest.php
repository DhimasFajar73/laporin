<?php

namespace Tests\Feature;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class HalamanErrorTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
        $this->seedRoles();
        $this->withHeader('Accept', 'text/html');
    }

    private function rute(string $alamat, \Closure $isi): void
    {
        Route::middleware('web')->any($alamat, $isi);
    }

    public function test_alamat_salah_tampil_di_dalam_aplikasi_bagi_yang_sudah_login(): void
    {
        $this->actingAs($this->makeUser('Operator'));

        $this->get('/alamat/yang/tidak/ada')
            ->assertNotFound()
            ->assertSee('Waduh, halamannya tidak ketemu')
            ->assertSee('id="sidebar"', false)
            ->assertSee(route('dashboard'));
    }

    public function test_alamat_salah_berdiri_sendiri_bagi_tamu_dan_user_nonaktif(): void
    {
        $this->get('/alamat/yang/tidak/ada')
            ->assertNotFound()
            ->assertSee('Ke halaman login')
            ->assertDontSee('id="sidebar"', false);

        $this->actingAs($this->makeUser('Operator', ['status_aktif' => false]));
        $this->get('/alamat/yang/tidak/ada')->assertNotFound()->assertDontSee('id="sidebar"', false);
    }

    public function test_gambar_hilang_tidak_memuat_kerangka_dan_json_tetap_json(): void
    {
        $this->actingAs($this->makeUser('Operator'));

        $this->withHeader('Accept', 'image/webp,*/*')->get('/images/tidak-ada.png')
            ->assertNotFound()->assertDontSee('id="sidebar"', false);
        $this->getJson('/alamat/yang/tidak/ada')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }

    public function test_403_karena_role_menyebut_nama_role(): void
    {
        $this->actingAs($this->makeUser('Operator'));

        $this->get(route('master.users.index'))
            ->assertForbidden()
            ->assertSee('Eits, halaman ini bukan untuk role Anda')
            ->assertSee('Role Operator tidak punya izin membukanya')
            ->assertSee('id="sidebar"', false);
    }

    public function test_403_dengan_pesan_khusus_menampilkan_pesannya_dan_tidak_menyalahkan_role(): void
    {
        $this->actingAs($this->makeUser('Operator'));
        $this->rute('/uji/khusus', fn () => abort(403, 'Anda bukan peserta <percakapan> ini.'));
        $this->rute('/uji/polos', fn () => throw new AuthorizationException);

        $this->get('/uji/khusus')->assertForbidden()
            ->assertSee('Anda bukan peserta <percakapan> ini.')
            ->assertDontSee('bukan untuk role Anda');
        $this->get('/uji/polos')->assertForbidden()
            ->assertSee('orang yang berkepentingan')
            ->assertDontSee('This action is unauthorized');
    }

    public function test_404_data_hilang_tidak_membocorkan_nama_model(): void
    {
        $this->actingAs($this->makeUser('Operator'));
        $this->rute('/uji/model', fn () => \App\Models\Mesin::query()->findOrFail(999999));
        $this->rute('/uji/pesan', fn () => abort(404, 'Mesin tidak ditemukan.'));

        $this->get('/uji/model')->assertNotFound()->assertDontSee('No query results')->assertDontSee('App\\Models');
        $this->get('/uji/pesan')->assertNotFound()->assertSee('Mesin tidak ditemukan.');
    }

    public function test_419_kembali_ke_halaman_form_dan_mengabaikan_alamat_luar(): void
    {
        $this->rute('/uji/form', fn () => throw new TokenMismatchException);

        $this->from(url('/login'))->post('/uji/form')
            ->assertStatus(419)
            ->assertSee('Formnya sudah ketiduran')
            ->assertSee('href="'.url('/login').'"', false);

        foreach (['https://jahat.test/login', url('/').'.jahat.test/'] as $asal) {
            $this->withHeader('Referer', $asal)->post('/uji/form')->assertStatus(419)->assertDontSee('jahat.test');
        }
    }

    public function test_429_memakai_waktu_tunggu_yang_sebenarnya(): void
    {
        Route::middleware(['web', 'throttle:1,1'])->get('/uji/sering', fn () => 'ok');

        $this->get('/uji/sering')->assertOk();
        $isi = $this->get('/uji/sering')->assertStatus(429)->assertSee('Pelan-pelan dulu, ya')->getContent();

        $this->assertMatchesRegularExpression('/data-detik="(5\d|60)"/', $isi);
    }

    public function test_500_dan_503_tampil_tanpa_menyentuh_database_dan_tanpa_rincian_galat(): void
    {
        $this->rute('/uji/rusak', fn () => throw new RuntimeException('rahasia-galat'));
        $this->rute('/uji/tutup', fn () => abort(503));
        $kueri = 0;
        DB::listen(function () use (&$kueri) { $kueri++; });

        $this->get('/uji/rusak')->assertStatus(500)
            ->assertSee('Aduh, servernya sedang sakit')
            ->assertSee('WIB')
            ->assertDontSee('rahasia-galat')
            ->assertDontSee('/build/', false);
        $this->get('/uji/tutup')->assertStatus(503)
            ->assertSee('Sebentar, sedang dirapikan')
            ->assertSee('data-detik="30"', false)
            ->assertDontSee('/build/', false);
        $this->assertSame(0, $kueri);
    }

    public function test_robot_tersedia_untuk_semua_kode(): void
    {
        foreach (['403', '404', '419', '429', '500', '503'] as $kode) {
            $this->rute("/uji/kode/{$kode}", fn () => abort((int) $kode));
            $this->get("/uji/kode/{$kode}")->assertStatus((int) $kode)
                ->assertSee("aria-label=\"Kode {$kode}\"", false)
                ->assertSee('class="rb3 utama"', false);
        }
    }

    public function test_kode_lain_memakai_halaman_sendiri_tanpa_database(): void
    {
        $kueri = 0;
        DB::listen(function () use (&$kueri) { $kueri++; });
        $this->rute('/uji/besar', fn () => throw new \Illuminate\Http\Exceptions\PostTooLargeException('The POST data is too large.'));
        $this->rute('/uji/berubah', fn () => abort(422, 'Status laporan telah berubah. Muat ulang halaman.'));

        $this->post('/uji/besar')->assertStatus(413)
            ->assertSee('Berkasnya kebesaran')->assertDontSee('POST data')->assertDontSee('/build/', false);
        $this->get('/uji/berubah')->assertStatus(422)->assertSee('Status laporan telah berubah. Muat ulang halaman.');

        foreach ([400, 405, 409, 413, 422, 502, 504] as $kode) {
            $this->rute("/uji/lain/{$kode}", fn () => abort($kode));
            $this->get("/uji/lain/{$kode}")->assertStatus($kode)
                ->assertSee("aria-label=\"Kode {$kode}\"", false)->assertSee('class="rb3 utama"', false);
        }
        $this->assertSame(0, $kueri);
    }
}
