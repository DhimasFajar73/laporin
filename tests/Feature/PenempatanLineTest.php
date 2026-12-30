<?php

namespace Tests\Feature;

use App\Models\Mesin;
use App\Models\OperatorLine;
use App\Models\User;
use App\Support\Penempatan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class PenempatanLineTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private array $master;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);

        $this->seedRoles();
        $this->master = $this->makeMasterData();
        $this->admin = $this->makeUser('Data Entry');
    }

    public static function roleBerline(): array
    {
        return array_map(fn ($role) => [$role], ['Operator', 'Leader Area', 'Teknisi', 'Maintenance Support', 'Data Entry']);
    }

    #[DataProvider('roleBerline')]
    public function test_user_bisa_kembali_ke_line_lamanya(string $role): void
    {
        $user = $this->makeUser($role);
        $a = $this->master['lineA']->id_line_produksi;
        $b = $this->master['lineB']->id_line_produksi;

        foreach ([[$a, 20], [$b, 10], [$a, 0]] as [$line, $hariLalu]) {
            $this->actingAs($this->admin)
                ->post(route('master.users.penempatan.store', $user), [
                    'id_line_produksi' => $line,
                    'tanggal_bergabung' => now()->subDays($hariLalu)->toDateString(),
                ])
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }

        $riwayat = Penempatan::model(Penempatan::jenis($user->role))::where('id_user', $user->id_user)->orderBy('id')->get();
        $this->assertEquals([$a, $b, $a], $riwayat->pluck('id_line_produksi')->all());
        $this->assertSame(['lewat', 'lewat', 'kini'], $riwayat->map(fn ($p) => Penempatan::keadaan($p))->all());
    }

    #[DataProvider('roleBerline')]
    public function test_pindah_line_lewat_ubah_penempatan_bisa_kembali(string $role): void
    {
        $user = $this->makeUser($role);
        $a = $this->master['lineA']->id_line_produksi;
        $b = $this->master['lineB']->id_line_produksi;
        $model = Penempatan::model(Penempatan::jenis($user->role));

        $model::create(['id_user' => $user->id_user, 'id_line_produksi' => $a, 'tanggal_bergabung' => now()->subDays(20)->toDateString()]);

        foreach ([[$b, 10], [$a, 0]] as [$line, $hariLalu]) {
            $this->actingAs($this->admin)
                ->put(route('master.users.penempatan.update', [$user, $model::where('id_user', $user->id_user)->max('id')]), [
                    'id_line_produksi' => $line,
                    'tanggal_bergabung' => now()->subDays($hariLalu)->toDateString(),
                ])
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(3, $model::where('id_user', $user->id_user)->count());
        $this->assertSame(1, $model::where('id_user', $user->id_user)->whereNull('tanggal_berakhir')->count());
    }

    public function test_kode_yang_baru_dipakai_orang_lain_kembali_ke_form(): void
    {
        // Orang lain menyimpan kode yang sama tepat setelah pemeriksaan form lolos.
        Mesin::creating(function (Mesin $mesin) {
            if ($mesin->nama_mesin === 'Punya Saya') {
                DB::table('mesin')->insert([
                    'id_line_produksi' => $mesin->id_line_produksi,
                    'kode_mesin' => $mesin->kode_mesin,
                    'nama_mesin' => 'Punya Orang Lain',
                    'qr_token' => 'token-orang-lain',
                ]);
            }
        });

        $this->actingAs($this->makeUser('Maintenance Support'))
            ->from(route('mesin.create'))
            ->post(route('mesin.store'), [
                'id_line_produksi' => $this->master['lineA']->id_line_produksi,
                'kode_mesin' => 'MC-BENTROK',
                'nama_mesin' => 'Punya Saya',
                'kondisi_mesin' => 'baik',
            ])
            ->assertRedirect(route('mesin.create'))
            ->assertSessionHasErrors('bentrok')
            ->assertSessionHasInput('nama_mesin', 'Punya Saya');

        $this->assertDatabaseMissing('mesin', ['nama_mesin' => 'Punya Saya']);
    }

    /** Operator di line A sampai lusa, lalu pindah ke line B. */
    private function operatorTerjadwalPindah(): User
    {
        $user = $this->makeUser('Operator');

        foreach ([['lineA', -20, 2], ['lineB', 3, null]] as [$line, $mulai, $akhir]) {
            OperatorLine::create([
                'id_user' => $user->id_user,
                'id_line_produksi' => $this->master[$line]->id_line_produksi,
                'tanggal_bergabung' => $this->hari($mulai),
                'tanggal_berakhir' => $this->hari($akhir),
            ]);
        }

        return $user;
    }

    private function hari(?int $selisih): ?string
    {
        return $selisih === null ? null : today()->addDays($selisih)->toDateString();
    }

    private function ubahTanggalKeluar(User $user, ?int $selisih, string $lewat): void
    {
        $this->actingAs($this->admin);

        if ($lewat === 'import') {
            $this->postJson(route('master.users.import.simpan'), [
                'awal' => true,
                'sumber' => 'Data tempelan',
                'baris' => [['no' => 2, 'lama' => true, 'data' => [
                    'nama_user' => $user->nama_user, 'nik' => $user->nik, 'tanggal_berakhir_join' => $this->hari($selisih),
                ]]],
            ])->assertOk()->assertJson(['diperbarui' => 1]);

            return;
        }

        $this->put(route('master.users.update', $user), [
            'id_role' => $user->id_role, 'status_aktif' => 1, 'tanggal_berakhir_join' => $this->hari($selisih),
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
    }

    private function assertAkhir(array $selisih, User $user): void
    {
        $this->assertSame(
            array_map(fn ($hari) => $this->hari($hari), $selisih),
            OperatorLine::where('id_user', $user->id_user)->orderBy('tanggal_bergabung')->get()
                ->map(fn ($p) => $p->tanggal_berakhir?->toDateString())->all()
        );
    }

    public static function jalurUbahUser(): array
    {
        return [['form'], ['import']];
    }

    #[DataProvider('jalurUbahUser')]
    public function test_tanggal_keluar_tidak_menimpa_jadwal_pindah_line(string $lewat): void
    {
        $user = $this->operatorTerjadwalPindah();

        $this->ubahTanggalKeluar($user, 30, $lewat);
        $this->assertAkhir([2, 30], $user);

        // Diperpanjang: hanya yang berakhir karena tanggal keluar yang ikut.
        $this->ubahTanggalKeluar($user->fresh(), 60, $lewat);
        $this->assertAkhir([2, 60], $user);

        // Dimajukan sampai sebelum pindah: line B tidak pernah terjadi.
        $this->ubahTanggalKeluar($user->fresh(), 1, $lewat);
        $this->assertAkhir([1], $user);
    }

    public function test_mengosongkan_tanggal_keluar_tidak_membuka_jadwal_yang_sudah_ada_akhirnya(): void
    {
        $user = $this->operatorTerjadwalPindah();

        $this->ubahTanggalKeluar($user, 30, 'form');
        $this->ubahTanggalKeluar($user->fresh(), null, 'form');
        $this->assertAkhir([2, null], $user);
    }

    public function test_tanggal_keluar_lewat_di_import_tidak_membuat_penempatan_mundur(): void
    {
        $user = $this->operatorTerjadwalPindah();

        $this->ubahTanggalKeluar($user, -5, 'import');
        $this->get(route('master.users.index'))->assertOk();

        $this->assertFalse($user->fresh()->status_aktif);
        $this->assertAkhir([-5], $user);
    }

    private function hapusPenempatan(User $user, string $line): void
    {
        $id = OperatorLine::where('id_user', $user->id_user)
            ->where('id_line_produksi', $this->master[$line]->id_line_produksi)->value('id');

        $this->actingAs($this->admin)
            ->delete(route('master.users.penempatan.destroy', [$user, $id]))
            ->assertSessionHasNoErrors()->assertSessionHas('success');
    }

    public function test_membatalkan_pindah_line_mengembalikan_line_sebelumnya(): void
    {
        // Masih terjadwal.
        $user = $this->operatorTerjadwalPindah();
        $this->actingAs($this->admin)->get(route('master.users.edit', $user))
            ->assertSee('data-kembali="' . $this->master['lineA']->nama_line_produksi . '"', false);
        $this->hapusPenempatan($user, 'lineB');
        $this->assertAkhir([null], $user);

        // Sudah berjalan sejak hari ini, dan user punya tanggal keluar.
        $user = $this->makeUser('Operator', ['tanggal_berakhir_join' => $this->hari(40)]);
        $this->placeOperator($user, $this->master['lineA']->id_line_produksi);
        $this->actingAs($this->admin)->post(route('master.users.penempatan.store', $user), [
            'id_line_produksi' => $this->master['lineB']->id_line_produksi,
            'tanggal_bergabung' => $this->hari(0),
        ])->assertSessionHasNoErrors();
        $this->assertAkhir([-1, 40], $user);
        $this->hapusPenempatan($user, 'lineB');
        $this->assertAkhir([40], $user);
        $this->assertSame([$this->master['lineA']->id_line_produksi], $user->fresh()->accessibleOperatorLineIds());
    }

    public function test_line_sebelumnya_tidak_menimpa_jadwal_berikutnya(): void
    {
        $user = $this->operatorTerjadwalPindah();
        OperatorLine::where('id_user', $user->id_user)->whereNull('tanggal_berakhir')->update(['tanggal_berakhir' => $this->hari(9)]);
        OperatorLine::create([
            'id_user' => $user->id_user,
            'id_line_produksi' => $this->master['lineC']->id_line_produksi,
            'tanggal_bergabung' => $this->hari(10),
        ]);

        $this->hapusPenempatan($user, 'lineB');
        $this->assertAkhir([9, null], $user);
    }

    public function test_menghapus_riwayat_atau_line_user_nonaktif_tidak_membuka_line_lama(): void
    {
        $lama = $this->makeUser('Operator');
        $nonaktif = $this->makeUser('Operator', ['status_aktif' => false]);
        $jeda = $this->makeUser('Operator');

        foreach ([[$lama, [[-20, -10], [-9, -5]]], [$nonaktif, [[-20, -1], [0, 0]]], [$jeda, [[-20, -10], [-2, null]]]] as [$user, $rentang]) {
            foreach ($rentang as $i => [$mulai, $akhir]) {
                OperatorLine::create([
                    'id_user' => $user->id_user,
                    'id_line_produksi' => $this->master[$i === 0 ? 'lineA' : 'lineB']->id_line_produksi,
                    'tanggal_bergabung' => $this->hari($mulai),
                    'tanggal_berakhir' => $this->hari($akhir),
                ]);
            }

            $this->hapusPenempatan($user, 'lineB');
            $this->assertAkhir([$rentang[0][1]], $user);
        }
    }
}
