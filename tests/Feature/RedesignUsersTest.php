<?php

namespace Tests\Feature;

use App\Exports\UsersExport;
use App\Models\ImportUserTertunda;
use App\Models\Role;
use App\Models\TemporaryUserPassword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class RedesignUsersTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);

        $this->seedRoles();
        $this->master = $this->makeMasterData();
        $this->admin = $this->makeUser('Data Entry', ['nama_user' => 'Admin Data']);
    }

    private function impor(string $isi, string $nama = 'karyawan.csv')
    {
        return $this->actingAs($this->admin)
            ->post(route('master.users.import'), ['file' => UploadedFile::fake()->createWithContent($nama, $isi)]);
    }

    private function idRole(string $nama): int
    {
        return Role::where('nama_role', $nama)->value('id_role');
    }

    public function test_tab_counts_and_unplaced_filter(): void
    {
        $ditempatkan = $this->makeUser('Operator', ['nama_user' => 'Sudah Ada Line']);
        $this->placeOperator($ditempatkan, $this->master['lineA']->id_line_produksi);
        $this->makeUser('Operator', ['nama_user' => 'Tanpa Line']);
        $this->makeUser('Operator', ['nama_user' => 'Sudah Berhenti', 'status_aktif' => false, 'alasan_nonaktif' => 'Kontrak selesai']);

        $response = $this->actingAs($this->admin)
            ->get(route('master.users.index', ['role_id' => $this->idRole('Operator')]))
            ->assertOk()
            ->assertSee('Line Produksi A');

        $this->assertSame(
            ['' => 3, 'aktif' => 2, 'belum' => 1, 'nonaktif' => 1],
            collect($response->viewData('tab')['opsi'])->pluck('jumlah', 'nilai')->all()
        );

        $this->actingAs($this->admin)
            ->get(route('master.users.index', ['status' => 'belum', 'role_id' => $this->idRole('Operator')]))
            ->assertOk()
            ->assertSee('Tanpa Line')
            ->assertDontSee('Sudah Ada Line')
            ->assertDontSee('Sudah Berhenti');
    }

    public function test_import_accepts_file_with_only_name_and_role(): void
    {
        $this->impor("Nama,Role\nBudi Santoso,Operator\nSiti Aminah,Teknisi\n")
            ->assertRedirect(route('master.users.import.create'))
            ->assertSessionHas('hasil_import', ['baru' => 2, 'diperbarui' => 0]);

        $budi = User::where('nama_user', 'Budi Santoso')->firstOrFail();
        $this->assertTrue($budi->status_aktif);
        $this->assertTrue($budi->wajib_ganti_password);
        $this->assertNotEmpty($budi->nik);
        $this->assertSame(2, TemporaryUserPassword::where('created_by', $this->admin->id_user)->count());
        $this->assertSame(0, ImportUserTertunda::count());

        $this->actingAs($this->admin)
            ->get(route('master.users.index'))
            ->assertOk()
            ->assertSee('2 password sementara belum dibagikan');
    }

    public function test_import_reads_exit_date_column(): void
    {
        $this->impor("Nama User,Role,Tanggal Join,Tanggal Keluar\nBudi Santoso,Operator,2026-01-05,2030-06-30\n");

        $this->assertSame('2030-06-30', User::where('nama_user', 'Budi Santoso')->firstOrFail()->tanggal_berakhir_join->toDateString());
    }

    public function test_incomplete_rows_are_kept_encrypted_and_can_be_completed(): void
    {
        $this->impor("Nama,Role,Password\nBudi Santoso,,RahasiaBudi1\nSiti Aminah,Teknisi,\nRudi,Kapten,\n")
            ->assertSessionHas('warning', '1 user masuk. 2 baris perlu dilengkapi.');

        $this->assertStringNotContainsString('RahasiaBudi1', implode('', DB::table('import_user_tertunda')->pluck('data')->all()));

        // File yang sama diimpor lagi tidak menumpuk baris.
        $this->impor("Nama,Role,Password\nBudi Santoso,,RahasiaBudi1\n,,\nRudi,Kapten,\n");
        $this->assertSame(2, ImportUserTertunda::count());

        $this->actingAs($this->admin)
            ->get(route('master.users.import.create'))
            ->assertOk()
            ->assertSee('Role kosong.')
            ->assertSee('Role &quot;Kapten&quot; tidak terdaftar.', false)
            ->assertDontSee('RahasiaBudi1');

        [$budi, $rudi] = ImportUserTertunda::orderBy('nomor_baris')->get()->all();

        $this->actingAs($this->admin)
            ->post(route('master.users.import.lengkapi'), ['baris' => [
                $budi->id => ['nama_user' => 'Budi Santoso', 'role' => 'Operator'],
                $rudi->id => ['nama_user' => 'Rudi Hartono', 'role' => ''],
            ]])
            ->assertRedirect(route('master.users.import.create'));

        $tersimpan = User::where('nama_user', 'Budi Santoso')->firstOrFail();
        $this->assertTrue(password_verify('RahasiaBudi1', $tersimpan->password));
        $this->assertSame('Rudi Hartono', $rudi->fresh()->data['nama_user']);

        $this->actingAs($this->admin)
            ->post(route('master.users.import.lengkapi'), ['baris' => [$rudi->id => ['nama_user' => 'Rudi Hartono', 'role' => 'Leader Area']]])
            ->assertRedirect(route('master.users.index'));

        $this->assertDatabaseHas('users', ['nama_user' => 'Rudi Hartono', 'id_role' => $this->idRole('Leader Area')]);
        $this->assertSame(0, ImportUserTertunda::count());
    }

    public function test_pending_rows_belong_to_the_importer(): void
    {
        $this->impor("Nama,Role\nBudi Santoso,\n");
        $baris = ImportUserTertunda::firstOrFail();
        $lain = $this->makeUser('Data Entry');

        $this->actingAs($lain)->get(route('master.users.import.create'))->assertOk()->assertDontSee('Budi Santoso');
        $this->actingAs($lain)->deleteJson(route('master.users.import.destroy', $baris->id))->assertNotFound();
        $this->actingAs($lain)
            ->post(route('master.users.import.lengkapi'), ['baris' => [$baris->id => ['nama_user' => 'Diambil', 'role' => 'Operator']]]);
        $this->assertDatabaseMissing('users', ['nama_user' => 'Diambil']);

        $this->actingAs($this->admin)
            ->deleteJson(route('master.users.import.destroy', $baris->id))
            ->assertOk()
            ->assertExactJson(['sisa' => 0]);
        $this->assertModelMissing($baris);
    }

    public function test_import_without_recognized_columns_reports_error(): void
    {
        $this->impor("Kode,Harga\nA1,5000\n")->assertSessionHasErrors('file');
        $this->assertSame(0, ImportUserTertunda::count());
    }

    public function test_exit_date_is_saved_when_adding_user(): void
    {
        $isian = [
            'nik_cara' => 'otomatis',
            'nik' => 'DIABAIKAN',
            'nama_user' => 'Operator Kontrak',
            'id_role' => $this->idRole('Operator'),
            'password' => 'PasswordKuat9',
            'password_confirmation' => 'PasswordKuat9',
            'status_aktif' => '1',
            'tanggal_join' => now()->toDateString(),
            'tanggal_berakhir_join' => now()->addYear()->toDateString(),
        ];

        $response = $this->actingAs($this->admin)->post(route('master.users.store'), $isian);
        $user = User::where('nama_user', 'Operator Kontrak')->firstOrFail();
        $response->assertRedirect(route('master.users.edit', $user));
        $this->assertSame($isian['tanggal_berakhir_join'], $user->tanggal_berakhir_join->toDateString());
        $this->assertNotSame('DIABAIKAN', $user->nik);

        $this->actingAs($this->admin)
            ->post(route('master.users.store'), ['nama_user' => 'Sudah Lewat', 'tanggal_join' => '2020-01-01', 'tanggal_berakhir_join' => '2020-02-01'] + $isian)
            ->assertSessionHasErrors('tanggal_berakhir_join');

        $this->actingAs($this->admin)
            ->post(route('master.users.store'), ['nama_user' => 'Tanpa Nik', 'nik_cara' => 'sendiri', 'nik' => ''] + $isian)
            ->assertSessionHasErrors('nik');
    }

    public function test_user_page_shows_placement_panel_and_history(): void
    {
        $user = $this->makeUser('Operator', ['nama_user' => 'Budi Santoso']);
        $this->placeOperator($user, $this->master['lineA']->id_line_produksi);

        $this->actingAs($this->admin)
            ->get(route('master.users.edit', $user))
            ->assertOk()
            ->assertSee('Pindahkan line')
            ->assertSee('Line sekarang')
            ->assertSee('Hapus penempatan Line Produksi A')
            ->assertSee('id="reset-password"', false);

        // CEO tidak ditempatkan di line.
        $this->actingAs($this->admin)
            ->get(route('master.users.edit', $this->makeUser('CEO')))
            ->assertOk()
            ->assertDontSee('Penempatan line')
            ->assertSee('Role CEO tidak bisa diubah.');

        $this->actingAs($this->admin)
            ->get(route('master.users.edit', $this->admin))
            ->assertOk()
            ->assertSee('Anda tidak bisa mengarsipkan akun sendiri.');
    }

    public function test_archive_is_reachable_from_menu_and_searchable(): void
    {
        $this->makeUser('Operator', ['nama_user' => 'Mantan Operator', 'status_aktif' => false])->delete();
        $this->makeUser('Teknisi', ['nama_user' => 'Mantan Teknisi', 'status_aktif' => false])->delete();

        $this->actingAs($this->admin)
            ->get(route('master.users.index'))
            ->assertOk()
            ->assertSee(route('master.users.arsip'), false)
            ->assertDontSee('Mantan Operator');

        $this->actingAs($this->admin)
            ->get(route('master.users.arsip', ['search' => 'Operator']))
            ->assertOk()
            ->assertSee('Mantan Operator')
            ->assertDontSee('Mantan Teknisi')
            ->assertSee('Kembalikan');
    }

    public function test_export_follows_filters(): void
    {
        Excel::fake();
        $this->makeUser('Operator', ['nama_user' => 'Tanpa Line']);
        $this->makeUser('Teknisi', ['nama_user' => 'Bukan Operator']);
        $this->makeUser('Operator', ['nama_user' => 'Di Arsip', 'status_aktif' => false])->delete();

        $this->actingAs($this->admin)
            ->get(route('master.users.export', ['role_id' => $this->idRole('Operator')]))
            ->assertOk();

        $berkas = collect((fn () => $this->downloads)->call(Excel::getFacadeRoot()))->keys()->first();
        Excel::assertDownloaded($berkas, function (UsersExport $export) {
            $nama = $export->query()->pluck('nama_user')->all();

            return $nama === ['Tanpa Line'];
        });
    }

    public function test_nik_preview_continues_numbering_and_validates(): void
    {
        $this->makeUser('Operator', ['nik' => 'ABC0007']);

        $this->actingAs($this->admin)
            ->getJson(route('master.pengaturan-nik.pratinjau', ['prefix' => 'ABC', 'jumlah_digit' => 4]))
            ->assertOk()
            ->assertExactJson(['ABC0008', 'ABC0009', 'ABC0010']);

        $this->actingAs($this->admin)
            ->getJson(route('master.pengaturan-nik.pratinjau', ['prefix' => 'ABC-', 'jumlah_digit' => 4]))
            ->assertUnprocessable();

        $this->actingAs($this->admin)->get(route('master.pengaturan-nik.index'))->assertOk()->assertSee('User berikutnya mendapat NIK');
    }

    public function test_operator_cannot_open_user_pages(): void
    {
        $operator = $this->makeUser('Operator');

        foreach (['master.users.index', 'master.users.import.create', 'master.users.arsip', 'master.pengaturan-nik.pratinjau'] as $rute) {
            $this->assertNotSame(200, $this->actingAs($operator)->get(route($rute))->status(), $rute);
        }
    }
}
