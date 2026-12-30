<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Gedung;
use App\Models\LineProduksi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class RedesignMasterTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private User $admin;

    private array $data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);

        Carbon::setTestNow('2026-12-16 08:30:00');
        $this->seedRoles();
        $this->data = $this->makeMasterData();
        $this->admin = $this->makeUser('Data Entry', ['nama_user' => 'Admin Data']);
        $this->actingAs($this->admin);
    }

    /** User dengan role buatan sendiri. */
    private function denganIzin(string ...$izin): User
    {
        Role::create(['nama_role' => 'Khusus', 'hak_akses' => implode('|', $izin)]);

        return $this->makeUser('Khusus');
    }

    private function catat(array $atribut = []): AuditLog
    {
        $waktu = $atribut['created_at'] ?? now();
        $log = new AuditLog();
        $log->forceFill($atribut + [
            'user_id' => $this->admin->id_user,
            'actor_type' => 'user',
            'actor_role' => 'Data Entry',
            'action' => 'UPDATE',
            'module' => 'GEDUNG',
            'status' => 'success',
            'created_at' => $waktu,
        ])->save();

        return $log;
    }

    public function test_halaman_gedung_dan_line_memakai_panel(): void
    {
        $this->get(route('master.gedung.index'))->assertOk()
            ->assertSee('Gedung A')->assertSee('Line Produksi C')->assertSee('data-buka-panel', false);
        $this->get(route('master.gedung.index', ['search' => 'Produksi C']))->assertOk()
            ->assertSee('Line Produksi C')->assertDontSee('Line Produksi A');

        $this->get(route('master.line.index', ['gedung' => $this->data['gedungB']->id_gedung]))->assertOk()
            ->assertSee('Line Produksi C')->assertDontSee('Line Produksi A');

        $this->get(route('master.gedung.create'))->assertRedirect(route('master.gedung.index', ['tambah' => 1]));
        $this->get(route('master.line.create'))->assertRedirect(route('master.line.index', ['tambah' => 1]));
        $this->get(route('master.line.index', ['tambah' => 1]))->assertOk()->assertSee('data-langsung', false);
    }

    public function test_gedung_dan_line_bisa_ditambah_diubah_dan_panel_terbuka_lagi_saat_galat(): void
    {
        $this->post(route('master.gedung.store'), ['nama_gedung' => 'Gedung Baru', 'kode_gedung' => ' gd-9 '])
            ->assertRedirect(route('master.gedung.index'))->assertSessionHas('success');
        $gedung = Gedung::where('kode_gedung', 'GD-9')->firstOrFail();

        $isi = ['id_gedung' => $gedung->id_gedung, 'nama_line_produksi' => 'Line Baru', 'kode_line' => 'l-9'];
        $this->post(route('master.line.store'), $isi + ['_dari' => 'gedung'])->assertRedirect(route('master.gedung.index'));
        $line = LineProduksi::where('kode_line', 'L-9')->firstOrFail();

        $this->put(route('master.line.update', $line), ['nama_line_produksi' => 'Line Ganti'] + $isi)
            ->assertRedirect(route('master.line.index'));
        $this->assertSame('Line Ganti', $line->fresh()->nama_line_produksi);

        $html = $this->get(route('master.gedung.index'))->getContent();
        preg_match('/name="_panel" value="([^"]+)"/', $html, $cocok);
        $this->from(route('master.gedung.index'))->followingRedirects()
            ->post(route('master.gedung.store'), ['_panel' => $cocok[1], 'nama_gedung' => 'Kembar', 'kode_gedung' => 'gd-9'])
            ->assertOk()->assertSee('Kode ini sudah dipakai gedung lain.')->assertSee('data-langsung', false);
    }

    public function test_line_yang_masih_dipakai_tidak_bisa_dihapus(): void
    {
        $kosong = LineProduksi::create(['id_gedung' => $this->data['gedungB']->id_gedung, 'kode_line' => 'L-K', 'nama_line_produksi' => 'Line Kosong']);
        $operator = $this->makeUser('Operator');
        $penempatan = $this->placeOperator($operator, $kosong->id_line_produksi);

        $this->delete(route('master.line.destroy', $kosong))->assertSessionHas('error');
        $this->assertModelExists($kosong);

        // Penempatan yang sudah selesai adalah riwayat, jadi tetap ditahan.
        $penempatan->update(['tanggal_berakhir' => now()->subDay()->toDateString()]);
        $this->delete(route('master.line.destroy', $kosong))->assertSessionHas('error');
        $this->assertModelExists($penempatan);

        $penempatan->delete();
        $this->delete(route('master.line.destroy', $kosong))->assertSessionHas('success');
        $this->assertModelMissing($kosong);

        $this->delete(route('master.line.destroy', $this->data['lineA']))->assertSessionHas('error');
        $this->delete(route('master.gedung.destroy', $this->data['gedungA']))->assertSessionHas('error');
        $this->assertModelExists($this->data['gedungA']);
    }

    public function test_izin_baca_tidak_melihat_tombol_ubah(): void
    {
        $this->actingAs($this->denganIzin('gedung.read', 'line.read', 'role.read'));

        $this->get(route('master.gedung.index'))->assertOk()->assertDontSee('Tambah gedung')->assertDontSee('Tambah line');
        $this->get(route('master.line.index'))->assertOk()->assertDontSee('Tambah line');
        $this->get(route('master.roles.index'))->assertOk()->assertDontSee('Tambah role')->assertDontSee('/edit"', false);
        $this->post(route('master.gedung.store'), [])->assertForbidden();
    }

    public function test_izin_induk_ikut_menyala_dan_profil_tidak_digandakan(): void
    {
        $this->post(route('master.roles.store'), ['nama_role' => 'Gudang', 'hak_akses' => ['gedung.delete', 'laporan.repair']])->assertSessionHas('success');
        $this->assertEqualsCanonicalizing(
            ['gedung.delete', 'gedung.read', 'laporan.repair', 'laporan.queue'],
            explode('|', Role::where('nama_role', 'Gudang')->value('hak_akses')),
        );

        $this->post(route('master.roles.store'), ['nama_role' => 'Admin dua', 'hak_akses' => ['data_entry', 'gedung.read', 'dashboard.view']]);
        $this->assertStringStartsWith('data_entry', Role::where('nama_role', 'Admin dua')->value('hak_akses'));
        $this->assertStringNotContainsString('gedung.read', Role::where('nama_role', 'Admin dua')->value('hak_akses'));

        $this->post(route('master.roles.store'), ['nama_role' => 'Hampa'])->assertSessionHasErrors('hak_akses');
        $this->post(route('master.roles.store'), ['nama_role' => 'Asing', 'hak_akses' => ['bukan.izin']])->assertSessionHasErrors('hak_akses.0');
    }

    public function test_form_role_membawa_izin_awal_dan_jumlah_user(): void
    {
        $this->makeUser('Teknisi');
        $role = Role::where('nama_role', 'Teknisi')->firstOrFail();

        $this->get(route('master.roles.index'))->assertOk()->assertSee('Teknisi');
        $this->get(route('master.roles.create'))->assertOk()->assertSee('Tambah role');
        $this->get(route('master.roles.edit', $role))->assertOk()
            ->assertSee('data-user="1"', false)->assertSee('data-awal=', false)->assertSee('tidak bisa dihapus');

        $this->delete(route('master.roles.destroy', $role))->assertSessionHas('error');
        $this->assertModelExists($role);
    }

    public function test_role_sendiri_terkunci_dan_role_arsip_tetap_ditahan(): void
    {
        $sendiri = $this->admin->role;
        $this->get(route('master.roles.edit', $sendiri))->assertOk()->assertSee('Ini role yang sedang Anda pakai')->assertDontSee('Simpan role');
        $this->put(route('master.roles.update', $sendiri), ['nama_role' => 'X', 'hak_akses' => ['ceo']])->assertSessionHas('error');
        $this->assertSame('Data Entry', $sendiri->fresh()->nama_role);

        $this->makeUser('CEO')->delete();
        $ceo = Role::where('nama_role', 'CEO')->firstOrFail();
        $this->delete(route('master.roles.destroy', $ceo))->assertSessionHas('error');
        $this->assertModelExists($ceo);
    }

    public function test_audit_log_terbaru_dulu_dan_bisa_disaring(): void
    {
        AuditLog::query()->delete();
        $lama = $this->catat(['created_at' => '2026-12-01 10:00:00']);
        $baru = $this->catat(['status' => 'failed']);
        $ids = fn (array $filter) => $this->get(route('system.audit-log.index', $filter))->assertOk()->viewData('logs')->pluck('id_log')->all();

        $this->assertSame([$baru->id_log, $lama->id_log], $ids(['sort' => 'created_at', 'direction' => 'asc']));
        $this->assertSame([$baru->id_log], $ids(['waktu' => '1']));
        $this->assertSame([$baru->id_log], $ids(['status' => 'failed']));
        $this->assertSame([$lama->id_log], $ids(['waktu' => 'x', 'start_date' => '2026-12-01', 'end_date' => '2026-12-02']));
        $this->assertSame([], $ids(['user_id' => 'sistem']));
        $this->assertSame([$baru->id_log, $lama->id_log], $ids(['user_id' => $this->admin->id_user]));
        // Nilai yang tidak dikenal tidak boleh menggagalkan halaman.
        $ids(['waktu' => 'x', 'start_date' => 'bukan-tanggal', 'status' => ['a'], 'module' => ['b'], 'user_id' => 'abc']);
    }

    public function test_detail_audit_log_menampilkan_yang_berubah(): void
    {
        $gedung = $this->data['gedungA'];
        $this->put(route('master.gedung.update', $gedung), ['nama_gedung' => 'Gedung Ganti', 'kode_gedung' => $gedung->kode_gedung, 'lokasi' => '']);
        $log = AuditLog::query()->where('module', 'GEDUNG')->latest('id_log')->firstOrFail();

        $perubahan = collect($this->getJson(route('system.audit-log.show', $log))->assertOk()
            ->assertJsonPath('jenis', 'ubah')->assertJsonPath('actor.user_id', $this->admin->id_user)
            ->json('changes'))->keyBy('key');
        $this->assertSame(['Gedung A', 'Gedung Ganti'], [$perubahan['nama_gedung']['old'], $perubahan['nama_gedung']['new']]);
        $this->assertSame('Kosong', $perubahan['lokasi']['new']);
        $this->assertArrayNotHasKey('kode_gedung', $perubahan->all());

        $this->assertStringContainsString('Gedung Ganti', $this->get(route('system.audit-log.export'))->assertOk()->streamedContent());
    }

    public function test_audit_tanpa_izin_detail_tidak_bisa_dibuka(): void
    {
        $log = $this->catat();
        $this->actingAs($this->denganIzin('audit.read'));

        $this->get(route('system.audit-log.index'))->assertOk()->assertDontSee('data-log=', false)->assertDontSee('Export');
        $this->getJson(route('system.audit-log.show', $log))->assertForbidden();
    }
}
