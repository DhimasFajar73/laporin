<?php

namespace Tests\Feature;

use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Support\DataSitus;
use App\Support\Demo\Ruang;
use App\Support\Demo\Skenario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class SitusTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private const KONTAK = ['nama' => 'Budi', 'perusahaan' => 'PT Contoh', 'email' => 'budi@contoh.test', 'telepon' => '0812-3456-7890', 'mesin' => '21-50', 'pesan' => '=1+1'];

    private const MASUKAN = ['kategori' => 'revisi', 'puas' => 4, 'minat' => 'ya', 'peran' => 'leader', 'pesan' => 'Tombolnya kurang besar.'];

    private string $simpanan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->simpanan = sys_get_temp_dir() . '/laporin-situs-' . Str::random(8);
        $this->app->useStoragePath($this->simpanan);
        config(['situs.demo' => false, 'situs.sandi' => '', 'situs.koneksi' => null]);
    }

    protected function tearDown(): void
    {
        DB::purge('demo');
        File::deleteDirectory($this->simpanan);
        parent::tearDown();
    }

    /** Di server, konfigurasi kembali seperti semula di setiap permintaan. Di sini harus dikembalikan sendiri. */
    private function buka(string $cara, string $alamat, array $isi = [])
    {
        $semula = config()->all();
        $jawaban = $this->call($cara, $alamat, $isi);
        config($semula);
        DB::purge('demo');
        $this->app['auth']->forgetGuards();

        return $jawaban;
    }

    public function test_landing_shows_demo_only_when_enabled_and_has_search_metadata(): void
    {
        $this->get('/')->assertOk()->assertSee('Mesin ngadat? Laporin aja.')->assertDontSee('id="demo"', false)
            ->assertSee('rel="canonical"', false)->assertSee('name="description"', false)->assertSee('application/ld+json', false);

        config(['situs.demo' => true]);
        $this->get('/')->assertOk()->assertSee('id="demo"', false)->assertSee(route('demo.mulai', 'operator'), false);

        $this->get('/privasi')->assertOk()->assertSee(DataSitus::BULAN_SIMPAN . ' bulan');
        $peta = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent();
        $this->assertCount(2, simplexml_load_string($peta)->url);
    }

    public function test_landing_still_opens_before_its_tables_exist(): void
    {
        foreach (['kontak', 'masukan', 'uji', 'kunjungan'] as $tabel) Schema::drop("situs_{$tabel}");

        $this->get('/')->assertOk();
    }

    public function test_test_results_stay_hidden_until_there_are_enough_testers(): void
    {
        $uji = fn (int $n) => array_map(fn () => ['pengunjung' => (string) Str::uuid(), 'peran' => 'operator', 'langkah' => 3, 'mulai_pada' => now(), 'selesai_pada' => now()], range(1, $n));
        DataSitus::tabel('uji')->insert($uji(19));
        DataSitus::tabel('masukan')->insert(array_fill(0, 10, self::MASUKAN + ['dikirim_pada' => now()]));
        $this->assertNull($this->get('/')->viewData('hasil'));

        DataSitus::tabel('uji')->insert($uji(1));
        $hasil = $this->get('/')->assertOk()->viewData('hasil');
        $this->assertSame([20, 100, 10, 4.0, 100], [$hasil['penguji'], $hasil['berhasil'], $hasil['jawaban'], $hasil['puas'], $hasil['minat']]);
    }

    public function test_visitor_is_counted_once_per_day(): void
    {
        $kode = $this->postJson('/mampir')->assertOk()->assertJson(['total' => 1, 'hariIni' => 1])->assertJsonCount(7, 'hari')->getCookie('pengunjung')->getValue();
        $this->withCredentials()->withCookie('pengunjung', $kode)->postJson('/mampir')->assertJson(['total' => 1, 'hariIni' => 1]);
        $this->withCredentials()->withCookie('pengunjung', 'bukan-uuid')->postJson('/mampir')->assertJson(['total' => 2]);
    }

    public function test_contact_and_feedback_are_validated_and_ignore_bots(): void
    {
        $this->postJson('/kontak', ['email' => 'salah', 'telepon' => 'abc'] + self::KONTAK)->assertStatus(422)->assertJsonValidationErrors(['email', 'telepon']);
        $this->postJson('/kontak', self::KONTAK + ['situs_web' => 'http://spam.test'])->assertOk();
        $this->postJson('/masukan', ['puas' => 9, 'pesan' => 'ya'] + self::MASUKAN)->assertStatus(422)->assertJsonValidationErrors(['puas', 'pesan']);
        $this->assertSame([0, 0], [DataSitus::tabel('kontak')->count(), DataSitus::tabel('masukan')->count()]);

        $this->postJson('/kontak', self::KONTAK)->assertOk();
        $this->postJson('/masukan', self::MASUKAN)->assertOk();
        $this->assertDatabaseHas('situs_kontak', self::KONTAK);
        $this->assertDatabaseHas('situs_masukan', self::MASUKAN);
    }

    public function test_team_page_needs_its_password_and_exports_text_not_formulas(): void
    {
        $this->get('/tim')->assertNotFound();
        $this->post('/tim/masuk', ['sandi' => ''])->assertNotFound();

        config(['situs.sandi' => 'rahasia-uji']);
        DataSitus::tabel('kontak')->insert(self::KONTAK + ['dikirim_pada' => now()]);
        DataSitus::tabel('masukan')->insert(self::MASUKAN + ['dikirim_pada' => now()]);
        $this->get('/tim')->assertOk()->assertDontSee('PT Contoh');
        $this->get('/tim/ekspor')->assertForbidden();
        $this->post('/tim/masuk', ['sandi' => 'salah'])->assertSessionHasErrors('sandi');
        $this->post('/tim/masuk', ['sandi' => ['rahasia-uji']])->assertSessionHasErrors('sandi');

        $this->post('/tim/masuk', ['sandi' => 'rahasia-uji'])->assertRedirect(route('situs.tim'));
        $this->get('/tim')->assertOk()->assertSee('PT Contoh');
        $this->get('/tim?lihat=masukan&jenis=revisi&cari=tombol')->assertOk()->assertSee(self::MASUKAN['pesan']);
        $this->get('/tim?lihat=masukan&jenis=positif')->assertOk()->assertDontSee(self::MASUKAN['pesan']);

        $berkas = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($berkas, $this->get('/tim/ekspor')->assertOk()->streamedContent());
        $sel = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx')->load($berkas)->getActiveSheet()->getCell('G6');
        unlink($berkas);
        $this->assertSame(['=1+1', 's'], [$sel->getValue(), $sel->getDataType()]);
        $this->get('/tim/ekspor?lihat=masukan')->assertOk();

        $this->post('/tim/keluar');
        $this->get('/tim')->assertDontSee('PT Contoh');
    }

    public function test_cleanup_removes_entries_past_the_retention_period(): void
    {
        foreach ([13, 11] as $bulan) {
            DataSitus::tabel('kontak')->insert(self::KONTAK + ['dikirim_pada' => now()->subMonths($bulan)]);
            DataSitus::tabel('masukan')->insert(self::MASUKAN + ['dikirim_pada' => now()->subMonths($bulan)]);
        }
        $this->artisan('situs:bersihkan')->assertSuccessful();

        $this->assertSame([1, 1], [DataSitus::tabel('kontak')->count(), DataSitus::tabel('masukan')->count()]);
    }

    public function test_demo_cannot_start_when_disabled(): void
    {
        $this->post('/demo/operator')->assertNotFound();
        $this->assertGuest();
    }

    public function test_demo_works_in_its_own_room_without_touching_company_data(): void
    {
        config(['situs.demo' => true]);
        $this->seedRoles();
        $asli = $this->makeUser('CEO', ['nama_user' => 'Karyawan Asli']);
        $this->assertSame(1, $asli->id_user, 'Id-nya sengaja sama dengan akun Operator di demo.');

        $this->buka('POST', '/demo/tidak-ada')->assertNotFound();
        $this->buka('POST', '/demo/operator')->assertRedirect(route('dashboard'));
        $ruang = session('demo.ruang');
        $this->assertTrue(Ruang::ada($ruang));
        $this->buka('GET', '/dashboard')->assertOk()->assertSee('Andi Saputra')->assertDontSee('Karyawan Asli');

        // Langkah dihitung dari halaman yang benar-benar terbuka, dan dicatat di database asli.
        $this->buka('GET', '/laporan/buat')->assertOk();
        $this->assertSame(1, DataSitus::tabel('uji')->value('langkah'));

        // Pindah role tetap memakai ruang yang sama.
        foreach (['leader', 'teknisi', 'ms', 'data-entry', 'ceo'] as $peran) {
            $this->buka('POST', "/demo/{$peran}")->assertRedirect(route('dashboard'));
            $this->assertSame($ruang, session('demo.ruang'));
            $this->buka('GET', '/dashboard')->assertOk()->assertSee(Skenario::PERAN[$peran]['orang'])->assertDontSee('Karyawan Asli');
        }
        $this->buka('POST', '/master/line', []); // Tulisan yang ditolak pun tidak boleh sampai ke data asli.
        $this->assertSame([1, 0], [User::count(), LaporanKerusakan::count()]);

        // Ruangnya hilang: session dibuang, bukan jatuh ke akun asli dengan id yang sama.
        File::deleteDirectory(Ruang::akar("ruang/{$ruang}"));
        $this->buka('GET', '/dashboard')->assertRedirect('/#demo');
        $this->buka('GET', '/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_demo_session_ends_when_demo_is_turned_off_and_rooms_are_limited(): void
    {
        config(['situs.demo' => true, 'situs.maks_ruang' => 1]);
        $this->buka('POST', '/demo/leader')->assertRedirect(route('dashboard'));
        $this->flushSession();
        $this->buka('POST', '/demo/leader')->assertRedirect('/#demo')->assertSessionHas('kabar');

        // Ruang yang ditinggalkan dua jam dihapus, lalu tempatnya bisa dipakai lagi.
        foreach (glob(Ruang::akar('ruang/*/data.sqlite')) as $data) touch($data, time() - 7201);
        $this->buka('POST', '/demo/leader')->assertRedirect(route('dashboard'));
        $this->assertCount(1, glob(Ruang::akar('ruang/*')));

        config(['situs.demo' => false]);
        $this->buka('GET', '/dashboard')->assertRedirect('/#demo');
        $this->assertGuest();
    }
}
