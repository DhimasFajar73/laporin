<?php

namespace Tests\Feature;

use App\Models\DataMesinPerJam;
use App\Models\ImportUserTertunda;
use App\Models\LaporanKerusakan;
use App\Models\LineProduksi;
use App\Models\Mesin;
use App\Models\Role;
use App\Models\SesiShiftOperator;
use App\Models\User;
use App\Support\BukuExcel;
use App\Support\TanggalImpor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class ImporEksporTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private array $master;

    private User $ms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();
        $this->ms = $this->makeUser('Maintenance Support');
    }

    private function mesin(array $isi = []): array
    {
        return $isi + ['kode_mesin' => 'ASM-1', 'nama_mesin' => 'Assembly 1', 'line' => 'Line Produksi A', 'gedung' => '', 'kondisi' => '', 'tanggal_instalasi' => ''];
    }

    private function periksa(array ...$baris): array
    {
        return $this->postJson(route('mesin.import.periksa'), ['baris' => $baris])->assertOk()->json('hasil');
    }

    private function buku(TestResponse $jawaban): Spreadsheet
    {
        $berkas = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($berkas, $jawaban->assertOk()->streamedContent());

        try {
            return IOFactory::createReader('Xlsx')->load($berkas);
        } finally {
            unlink($berkas);
        }
    }

    public function test_tanggal_impor_mengenali_banyak_bentuk_dan_menolak_yang_mustahil(): void
    {
        foreach (['2025-03-17', '17/03/2025', '17.03.2025', '17 Maret 2025', '17-Mar-2025', '03/17/2025', 'March 17, 2025', '45733', '20250317', '2025-03-17 08:00:00'] as $nilai) {
            $this->assertSame('2025-03-17', TanggalImpor::baca($nilai)?->toDateString(), $nilai);
        }
        $this->assertSame('2025-05-05', TanggalImpor::baca('5 Mei 2025')->toDateString());
        $this->assertNull(TanggalImpor::baca(''));

        foreach (['31/02/2025', '2025-02-31', 'besok', '2025', '5 Foo 2025'] as $nilai) {
            try {
                TanggalImpor::baca($nilai);
                $this->fail("{$nilai} seharusnya ditolak.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_file_dibaca_sebagai_teks_tanpa_mengubah_nomor(): void
    {
        $csv = UploadedFile::fake()->createWithContent('a.csv', "Kode;Telepon;Rumus\n00123;+628123456789;=1+1\n");
        $this->actingAs($this->ms)->postJson(route('mesin.import.baca'), ['file' => $csv])
            ->assertOk()
            ->assertExactJson(['baris' => [['Kode', 'Telepon', 'Rumus'], ['00123', '+628123456789', '=1+1']]]);

        $buku = new BukuExcel();
        $buku->lembar('Isi', ['Kode', 'Tanggal', 'Nomor'], [['=A1', now()->setDate(2025, 3, 17), 81234567890123]]);
        $xlsx = UploadedFile::fake()->createWithContent('a.xlsx', TestResponse::fromBaseResponse($buku->unduh('a.xlsx'))->streamedContent());
        $this->postJson(route('mesin.import.baca'), ['file' => $xlsx])
            ->assertOk()->assertJsonPath('baris.1', ['=A1', '2025-03-17', '81234567890123']);

        $this->postJson(route('mesin.import.baca'), ['file' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])->assertJsonValidationErrorFor('file');
        $this->postJson(route('mesin.import.baca'), ['file' => UploadedFile::fake()->createWithContent('a.xlsx', 'bukan excel')])->assertJsonValidationErrorFor('file');
    }

    public function test_pemeriksaan_mesin_menjelaskan_yang_kurang(): void
    {
        LineProduksi::create(['id_gedung' => $this->master['gedungB']->id_gedung, 'kode_line' => 'LN-KEMBAR', 'nama_line_produksi' => 'Line Produksi A']);
        $arsip = $this->master['mesinC'];
        $arsip->delete();

        $this->actingAs($this->ms);
        $hasil = $this->periksa(
            $this->mesin(['kode_mesin' => '', 'nama_mesin' => '', 'line' => '']),
            $this->mesin(['line' => 'Tidak Ada', 'kondisi' => 'meledak', 'tanggal_instalasi' => '31/02/2025']),
            $this->mesin(),
            $this->mesin(['gedung' => 'gedung b']),
            $this->mesin(['line' => 'produksi b', 'gedung' => 'Gedung B']),
            $this->mesin(['kode_mesin' => strtolower($arsip->kode_mesin), 'line' => 'LN-KEMBAR']),
        );

        $this->assertSame(['kode_mesin', 'nama_mesin', 'line'], array_keys($hasil[0]['galat']));
        $this->assertSame(['line', 'kondisi', 'tanggal_instalasi'], array_keys($hasil[1]['galat']));
        $this->assertStringContainsString('Ada 2 line', $hasil[2]['galat']['line']);
        $this->assertSame([], $hasil[3]['galat']);
        $this->assertSame(['Line Produksi A', 'Gedung B'], $hasil[3]['sel'][1]);
        $this->assertStringContainsString('tidak ada di gedung', $hasil[4]['galat']['line']);
        $this->assertStringContainsString('Arsip', $hasil[5]['galat']['kode_mesin']);
    }

    public function test_simpan_menambah_dan_memperbarui_tanpa_menghapus_isi_lama(): void
    {
        $lama = $this->master['mesinA'];
        $lama->update(['tanggal_instalasi' => '2024-01-02']);
        $token = $lama->fresh()->qr_token;

        $this->actingAs($this->ms)->postJson(route('mesin.import.simpan'), ['awal' => true, 'baris' => [
            $this->mesin(['kondisi' => 'Maintenance', 'tanggal_instalasi' => '5 Mei 2025']) + ['lama' => false],
            $this->mesin(['kode_mesin' => $lama->kode_mesin, 'nama_mesin' => 'Nama Baru', 'line' => '']) + ['lama' => true],
            $this->mesin(['kode_mesin' => $this->master['mesinB']->kode_mesin, 'nama_mesin' => 'Tertimpa']) + ['lama' => false],
            $this->mesin(['kode_mesin' => 'ASM-2', 'line' => 'Tidak Ada']) + ['lama' => false],
        ]])->assertOk()
            ->assertJsonPath('hasil.0.status', 'baru')
            ->assertJsonPath('hasil.1.status', 'diperbarui')
            ->assertJsonPath('hasil.2.status', null)
            ->assertJsonPath('hasil.3.status', null);

        $baru = Mesin::where('kode_mesin', 'ASM-1')->firstOrFail();
        $this->assertSame(['maintenance', '2025-05-05'], [$baru->kondisi_mesin, $baru->tanggal_instalasi->toDateString()]);
        $this->assertNotEmpty($baru->qr_token);

        $lama->refresh();
        $this->assertSame(['Nama Baru', '2024-01-02', $token], [$lama->nama_mesin, $lama->tanggal_instalasi->toDateString(), $lama->qr_token]);
        $this->assertSame('Mesin Frais B', $this->master['mesinB']->fresh()->nama_mesin);
        $this->assertDatabaseMissing('mesin', ['kode_mesin' => 'ASM-2']);
        $this->assertDatabaseHas('audit_logs', ['subject_id' => $baru->id_mesin, 'module' => 'MESIN', 'action' => 'CREATE']);

        $this->get(route('mesin.qr.print-all', ['baru' => 1]))->assertOk()
            ->assertViewHas('daftarMesin', fn ($mesin) => $mesin->pluck('kode_mesin')->all() === ['ASM-1']);
    }

    public function test_kondisi_tidak_berubah_selama_laporan_berjalan(): void
    {
        $mesin = $this->master['mesinA'];
        $laporan = $this->makeReport($this->makeUser('Operator'), $mesin);
        $this->assertInstanceOf(LaporanKerusakan::class, $laporan);

        $this->actingAs($this->ms);
        $baris = $this->mesin(['kode_mesin' => $mesin->kode_mesin, 'nama_mesin' => '', 'line' => '', 'kondisi' => 'Rusak Berat']);
        [$hasil] = $this->periksa($baris);
        $this->assertSame([], $hasil['beda']);
        $this->assertStringContainsString('belum selesai', $hasil['catatan']);

        $this->postJson(route('mesin.import.simpan'), ['baris' => [$baris + ['lama' => true]]])->assertJsonPath('hasil.0.status', 'sama');
        $this->assertSame('baik', $mesin->fresh()->kondisi_mesin);
    }

    public function test_izin_import_dan_export_mesin(): void
    {
        $role = Role::create(['nama_role' => 'Penambah', 'hak_akses' => 'mesin.read|mesin.create']);
        $penambah = $this->makeUser('Penambah');
        $this->assertSame($role->id_role, $penambah->id_role);

        $this->actingAs($penambah);
        $this->get(route('mesin.import.create'))->assertOk()->assertSee('id="impor"', false);
        [$hasil] = $this->periksa($this->mesin(['kode_mesin' => $this->master['mesinA']->kode_mesin]));
        $this->assertStringContainsString('tidak punya izin', $hasil['galat']['kode_mesin']);

        $this->actingAs($this->makeUser('Operator'));
        $this->get(route('mesin.import.create'))->assertForbidden();
        $this->postJson(route('mesin.import.simpan'), ['baris' => [$this->mesin()]])->assertForbidden();
        $this->get(route('mesin.export'))->assertForbidden();
    }

    public function test_export_mesin_mengikuti_filter_dan_bisa_diimport_lagi(): void
    {
        $this->master['mesinA']->update(['nama_mesin' => '=HYPERLINK("x")', 'tanggal_instalasi' => '2025-03-17']);
        $this->actingAs($this->ms);

        $lembar = $this->buku($this->get(route('mesin.export', ['gedung' => $this->master['gedungA']->id_gedung])))->getSheet(0);
        $this->assertSame(3, $lembar->getHighestDataRow());
        $this->assertSame(['Kode Mesin', 'Nama Mesin', 'Line', 'Gedung', 'Kondisi', 'Tanggal Dipasang'], $lembar->rangeToArray('A1:F1')[0]);
        $this->assertFalse($lembar->getCell('B2')->isFormula());

        $isi = $this->get(route('mesin.export', ['kondisi' => 'baik']))->streamedContent();
        $baris = $this->postJson(route('mesin.import.baca'), ['file' => UploadedFile::fake()->createWithContent('m.xlsx', $isi)])->json('baris.1');
        [$hasil] = $this->periksa(array_combine(array_keys($this->mesin()), $baris));
        $this->assertSame([[], []], [$hasil['galat'], $hasil['beda']]);

        $this->get(route('mesin.export', ['search' => 'tidak-ada']))->assertRedirect(route('mesin.index', ['search' => 'tidak-ada']));
    }

    public function test_contoh_file_mesin_dan_user(): void
    {
        $mesin = $this->buku($this->actingAs($this->ms)->get(route('mesin.import.contoh')));
        $this->assertSame(['Isi di sini', 'Daftar line', 'Contoh pengisian'], $mesin->getSheetNames());
        $this->assertLessThanOrEqual(2, $mesin->getSheet(0)->getHighestDataRow());

        $user = $this->buku($this->actingAs($this->makeUser('Data Entry'))->get(route('master.users.import.contoh')));
        $this->assertSame(['Isi di sini', 'Daftar role', 'Contoh pengisian'], $user->getSheetNames());
    }

    public function test_import_user_tempelan_menyimpan_yang_lengkap_dan_menitipkan_sisanya(): void
    {
        $admin = $this->makeUser('Data Entry');
        $lama = $this->makeUser('Operator', ['nama_user' => 'Nama Lama']);
        $baris = [
            ['no' => 2, 'lama' => false, 'data' => ['nama_user' => 'Budi Contoh', 'role' => 'Operator', 'tanggal_join' => '5 Mei 2025']],
            ['no' => 3, 'lama' => true, 'data' => ['nama_user' => 'Nama Baru', 'nik' => $lama->nik]],
            ['no' => 4, 'lama' => true, 'tunda' => true, 'data' => ['nama_user' => 'Tertimpa', 'nik' => $lama->nik]],
            ['no' => 5, 'lama' => false, 'tunda' => true, 'data' => ['nama_user' => 'Rudi Contoh', 'role' => 'Kapten']],
        ];
        $kirim = ['awal' => true, 'sumber' => 'Data tempelan', 'baris' => $baris];

        $hasil = $this->actingAs($admin)->postJson(route('master.users.import.periksa'), ['baris' => $baris])->assertOk()->json('hasil');
        $this->assertSame([], $hasil[0]['galat']);
        $this->assertSame([['Nama', 'Nama Lama', 'Nama Baru']], $hasil[1]['beda']);
        $this->assertArrayHasKey('role', $hasil[3]['galat']);

        $this->postJson(route('master.users.import.simpan'), $kirim)->assertStatus(423);
        $this->assertDatabaseMissing('users', ['nama_user' => 'Budi Contoh']);

        $this->withSession(['auth.password_confirmed_at' => time()])
            ->postJson(route('master.users.import.simpan'), $kirim)
            ->assertOk()->assertExactJson(['baru' => 1, 'diperbarui' => 1, 'tertunda' => 2]);

        $this->assertSame('2025-05-05', User::where('nama_user', 'Budi Contoh')->firstOrFail()->tanggal_join->toDateString());
        $this->assertSame('Nama Baru', $lama->fresh()->nama_user);
        $this->assertSame(2, ImportUserTertunda::count());

        $this->get(route('master.users.import.create'))->assertOk()->assertViewHas('hasil', ['baru' => 1, 'diperbarui' => 1])->assertSee('Rudi Contoh');
        $this->get(route('master.users.import.create'))->assertViewHas('hasil', null);
    }

    public function test_export_hasil_produksi(): void
    {
        $leader = $this->makeUser('Leader Area');
        $this->placeLeader($leader, $this->master['lineA']->id_line_produksi);
        $operator = $this->makeUser('Operator', ['nama_user' => 'Operator Uji']);
        $mulai = now()->setTime(6, 0);
        $sesi = SesiShiftOperator::create([
            'id_user' => $operator->id_user, 'id_shift' => $this->master['shift']->id_shift, 'id_mesin' => $this->master['mesinA']->id_mesin,
            'tanggal_shift' => $mulai->toDateString(), 'shift_mulai_at' => $mulai, 'shift_selesai_at' => $mulai->copy()->addHours(8),
            'batas_check_out_at' => $mulai->copy()->addHours(9), 'check_in_at' => $mulai, 'status' => SesiShiftOperator::STATUS_SELESAI,
        ]);
        DataMesinPerJam::create([
            'id_sesi' => $sesi->id_sesi, 'id_user' => $operator->id_user, 'id_mesin' => $this->master['mesinA']->id_mesin,
            'id_line_produksi' => $this->master['lineA']->id_line_produksi, 'tanggal' => $mulai->toDateString(), 'jam_ke' => 1,
            'slot_mulai_at' => $mulai, 'slot_selesai_at' => $mulai->copy()->addHour(), 'jumlah_produksi' => 200, 'jumlah_reject' => 12,
        ]);

        $this->actingAs($leader)->get(route('leader.produksi.index'))->assertOk()
            ->assertSee('data-tingkat="tinggi"', false)
            ->assertViewHas('perMesin', fn ($mesin) => $mesin[0]['produksi'] === 200 && $mesin[0]['reject_rate'] === 6.0);

        $buku = $this->buku($this->get(route('leader.produksi.export')));
        $this->assertSame(['Per jam', 'Per mesin', 'Mesin dan operator'], $buku->getSheetNames());
        $this->assertEquals(['06:00', 200, 188, 12, 0.06], $buku->getSheet(0)->rangeToArray('A2:E2', null, false, false)[0]);

        $harian = $this->buku($this->get(route('leader.produksi.export', ['dari' => now()->subDay()->toDateString(), 'sampai' => now()->toDateString(), 'bagian' => 'waktu'])));
        $this->assertSame(['Per hari'], $harian->getSheetNames());
        $this->assertSame(now()->subDay()->toDateString(), $harian->getSheet(0)->getCell('A2')->getFormattedValue());

        $this->get(route('leader.produksi.export', ['line' => $this->master['lineB']->id_line_produksi]))->assertForbidden();
        $this->get(route('leader.produksi.export', ['dari' => '2020-01-01', 'sampai' => '2020-01-02']))->assertRedirect()->assertSessionHas('warning');
        $this->actingAs($operator)->get(route('leader.produksi.export'))->assertForbidden();
    }
}
