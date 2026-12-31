<?php

namespace Tests\Feature;

use App\Models\LampiranLaporan;
use App\Support\Demo\Ruang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class PenyimpananTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /** Pengaturan disk seperti yang dibaca aplikasi saat UNGGAHAN_S3 menyala. */
    private function pengaturanS3(): array
    {
        $semula = $_SERVER['UNGGAHAN_S3'] ?? null;
        $_SERVER['UNGGAHAN_S3'] = $_ENV['UNGGAHAN_S3'] = 'true';

        try {
            return (require config_path('filesystems.php'))['disks'];
        } finally {
            unset($_SERVER['UNGGAHAN_S3'], $_ENV['UNGGAHAN_S3']);
            if ($semula !== null) $_SERVER['UNGGAHAN_S3'] = $_ENV['UNGGAHAN_S3'] = $semula;
        }
    }

    public function test_foto_profil_hanya_bisa_dibuka_setelah_masuk(): void
    {
        Storage::fake('public');
        $user = $this->makeUser('Operator');
        $this->actingAs($user)->post('/profile/foto', ['foto_profil' => UploadedFile::fake()->image('saya.png')])->assertSessionHasNoErrors();

        $url = $user->fresh()->foto_profil_url;
        $this->assertSame(route('profile.foto', basename($user->fresh()->foto_profil)), $url);
        $respons = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame(Storage::disk('public')->get($user->fresh()->foto_profil), $respons->streamedContent());
        $this->assertStringContainsString('private', $respons->headers->get('Cache-Control'));

        $this->get('/profile/foto/tidak-ada.png')->assertNotFound();
        $this->get('/profile/foto/..%2Frahasia.png')->assertNotFound();

        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_unggahan_pindah_ke_folder_terpisah_di_s3_bila_dinyalakan(): void
    {
        $disk = $this->pengaturanS3();

        $this->assertSame(['s3', 'privat'], [$disk['local']['driver'], $disk['local']['root']]);
        $this->assertSame(['s3', 'publik'], [$disk['public']['driver'], $disk['public']['root']]);
        $this->assertArrayNotHasKey('visibility', $disk['public']);
        $this->assertSame('local', config('filesystems.disks.local.driver'));
    }

    public function test_ruang_demo_tidak_pernah_menulis_ke_s3(): void
    {
        $semula = config()->all();
        $simpanan = sys_get_temp_dir() . '/laporin-ruang-' . uniqid();
        $this->app->useStoragePath($simpanan);
        $kode = '00000000-0000-4000-8000-000000000000';
        File::ensureDirectoryExists(Ruang::akar("ruang/{$kode}"));
        config(['filesystems.disks' => $this->pengaturanS3()]);

        try {
            Ruang::pakai($kode);
            foreach (['local', 'public'] as $nama) {
                $this->assertSame('local', config("filesystems.disks.{$nama}.driver"));
                $this->assertStringStartsWith(Ruang::akar("ruang/{$kode}/berkas"), config("filesystems.disks.{$nama}.root"));
            }
        } finally {
            config($semula);
            DB::purge('demo');
            Storage::forgetDisk(['public', 'local']);
            File::deleteDirectory($simpanan);
        }
    }

    public function test_laporan_tidak_tersimpan_bila_fotonya_gagal_disimpan(): void
    {
        $data = $this->makeMasterData();
        $operator = $this->makeUser('Operator');
        $this->placeOperator($operator, $data['lineA']->id_line_produksi);
        $disk = \Mockery::mock(Storage::fake('local'))->makePartial();
        $disk->shouldReceive('putFileAs')->andReturn(false);
        Storage::set('local', $disk);

        $this->actingAs($operator)->post(route('laporan.store'), [
            'id_mesin' => $data['mesinA']->id_mesin,
            'deskripsi_kerusakan' => 'Belt putus saat mesin berjalan.',
            'tingkat_urgensi' => 'sedang',
            'lampiran' => [UploadedFile::fake()->create('bukti.jpg', 20, 'image/jpeg')],
        ])->assertSessionHasErrors('lampiran');

        $this->assertDatabaseCount('laporan_kerusakan', 0);
        $this->assertSame(0, LampiranLaporan::count());
    }

    public function test_cek_penyimpanan(): void
    {
        config(['filesystems.disks.local.root' => $akar = sys_get_temp_dir() . '/laporin-cek-' . uniqid(), 'filesystems.disks.public.root' => $akar]);
        $this->artisan('penyimpanan:cek')->expectsOutputToContain('Penyimpanan siap')->assertSuccessful();
        $this->assertSame(['.', '..'], scandir($akar));
        rmdir($akar);

        config(['filesystems.disks' => ['local' => ['bucket' => null, 'key' => 'k', 'secret' => 's', 'region' => 'r'] + $this->pengaturanS3()['local']]]);
        $this->artisan('penyimpanan:cek')->expectsOutputToContain('AWS_BUCKET')->assertFailed();
    }

    public function test_sesi_bisa_disimpan_di_database(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->makeUser('Operator');

        $this->post('/login', ['nik' => $user->nik, 'password' => 'Password123'])->assertRedirect();

        $this->assertDatabaseHas('sessions', ['user_id' => $user->id_user]);
    }
}
