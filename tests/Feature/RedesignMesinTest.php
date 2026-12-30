<?php

namespace Tests\Feature;

use App\Models\Mesin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class RedesignMesinTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $support;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();
        $this->support = $this->makeUser('Maintenance Support');
    }

    public function test_condition_tabs_count_follows_search_and_building_only(): void
    {
        $this->master['mesinA']->update(['kondisi_mesin' => 'rusak_berat']);
        $gedungA = $this->master['gedungA']->id_gedung;

        $response = $this->actingAs($this->support)
            ->get(route('mesin.index', ['gedung' => $gedungA, 'kondisi' => 'rusak_berat']))
            ->assertOk()
            ->assertSee('Cetak 1 QR');

        $aktifDiGedungA = Mesin::whereHas('line', fn ($q) => $q->where('id_gedung', $gedungA))->count();
        $this->assertSame(1, $response->viewData('mesin')->total());
        $this->assertSame($aktifDiGedungA, (int) $response->viewData('jumlahKondisi')->sum());
        $this->assertSame(1, (int) $response->viewData('jumlahKondisi')['rusak_berat']);
    }

    public function test_condition_tab_is_available_in_filter_panel_and_as_chip(): void
    {
        $this->actingAs($this->support)
            ->get(route('mesin.index', ['kondisi' => 'baik']))
            ->assertOk()
            ->assertSee('<select name="kondisi" hidden aria-label="Kondisi mesin"  data-filter data-bawaan="" >', false)
            ->assertSee('aria-label="Hapus filter Kondisi mesin: Baik"', false);

        // Periode pendek, jadi tetap berupa tab dan tidak masuk panel.
        $this->actingAs($this->support)
            ->get(route('mesin.riwayat', ['periode' => 7]))
            ->assertOk()
            ->assertSee('class="l-tabs tetap"', false)
            ->assertDontSee('Hapus filter Periode');
    }

    public function test_manage_page_lists_three_latest_valid_damages(): void
    {
        $operator = $this->makeUser('Operator');
        foreach ([1 => 'Rusak terbaru', 2 => 'Rusak kedua', 3 => 'Rusak ketiga', 4 => 'Rusak keempat'] as $hari => $isi) {
            $this->makeReport($operator, $this->master['mesinA'], ['deskripsi_kerusakan' => $isi, 'tanggal_lapor' => now()->subDays($hari), 'status_laporan' => 'selesai']);
        }
        $this->makeReport($operator, $this->master['mesinA'], ['deskripsi_kerusakan' => 'Laporan ditolak', 'tanggal_lapor' => now(), 'status_laporan' => 'ditolak_leader']);

        $this->actingAs($this->support)
            ->get(route('mesin.edit', $this->master['mesinA']))
            ->assertOk()
            ->assertSeeInOrder(['Rusak terbaru', 'Rusak kedua', 'Rusak ketiga'])
            ->assertDontSee('Rusak keempat')
            ->assertDontSee('Laporan ditolak')
            ->assertSee($this->master['mesinA']->qr_url);
    }

    public function test_archive_button_requires_delete_permission(): void
    {
        $url = route('mesin.edit', $this->master['mesinA']);

        $this->actingAs($this->support)->get($url)
            ->assertSee('data-periksa="ganti-qr"', false)
            ->assertDontSee('data-periksa="arsip-mesin"', false);

        $role = $this->support->role;
        $role->update(['hak_akses' => $role->hak_akses . '|mesin.delete']);

        $this->actingAs($this->support->fresh())->get($url)
            ->assertSee('data-periksa="arsip-mesin"', false);
    }

    public function test_invalid_machine_form_keeps_input_and_shows_message(): void
    {
        $this->actingAs($this->support)
            ->from(route('mesin.create'))
            ->followingRedirects()
            ->post(route('mesin.store'), [
                'kode_mesin' => $this->master['mesinA']->kode_mesin,
                'nama_mesin' => 'Mesin Baru',
                'id_line_produksi' => $this->master['lineC']->id_line_produksi,
                'kondisi_mesin' => 'maintenance',
            ])
            ->assertSee('Kode mesin tersebut sudah digunakan.')
            ->assertSee('value="Mesin Baru"', false)
            ->assertSee('value="' . $this->master['lineC']->id_line_produksi . '" selected', false)
            ->assertSee('value="maintenance" checked', false);
    }

    public function test_archive_restores_machine_with_its_old_qr(): void
    {
        $mesin = $this->master['mesinC'];
        $token = $mesin->qr_token;
        $mesin->delete();

        $this->actingAs($this->support)->get(route('mesin.arsip'))
            ->assertSee(route('mesin.restore', $mesin->id_mesin));
        $this->put(route('mesin.restore', $mesin->id_mesin))->assertRedirect(route('mesin.arsip'));

        $this->assertSame($token, $mesin->fresh()->qr_token);
        $this->get('/qr/' . $token)->assertOk();
    }

    public function test_print_sheets_hold_six_stickers_and_only_single_prints_automatically(): void
    {
        config(['app.url' => 'https://laporin.example.test']);
        foreach (range(1, 7) as $i) {
            Mesin::create(['id_line_produksi' => $this->master['lineA']->id_line_produksi, 'kode_mesin' => "CTK-{$i}", 'nama_mesin' => "Cetak {$i}", 'kondisi_mesin' => 'baik']);
        }

        $massal = $this->actingAs($this->support)
            ->get(route('mesin.qr.print-all', ['search' => 'CTK-']))
            ->assertSee('7 stiker, 2 lembar A4.')
            ->assertDontSee('data-cetak-otomatis', false);
        $this->assertSame(2, substr_count($massal->getContent(), 'class="m-lembar"'));

        $satu = route('mesin.qr.print', $this->master['mesinA']);
        $this->get($satu)->assertSee('data-cetak-otomatis', false);

        config(['app.url' => 'http://localhost']);
        $this->get($satu)->assertDontSee('data-cetak-otomatis', false);
    }

    public function test_qr_page_offers_management_or_explains_there_is_nothing_to_do(): void
    {
        $path = '/qr/' . $this->master['mesinA']->qr_token;

        $this->actingAs($this->support)->get($path)
            ->assertSee(route('mesin.edit', $this->master['mesinA']))
            ->assertSee('Riwayat kerusakan')
            ->assertDontSee('Tidak ada tindakan untuk Anda');

        $this->actingAs($this->makeUser('Data Entry'))->get($path)
            ->assertSee('Tidak ada tindakan untuk Anda')
            ->assertDontSee('Kelola mesin');
    }

    public function test_scan_page_target_follows_context(): void
    {
        $this->actingAs($this->makeUser('Operator'));

        $this->get(route('qr.scan'))->assertOk()->assertSee('data-pindai="' . url('/qr/__TOKEN__') . '"', false);
        $this->get(route('qr.scan', ['context' => 'checkin']))
            ->assertSee('data-pindai="' . route('operator.checkin.index', ['qr_token' => '__TOKEN__']) . '"', false)
            ->assertSee('name="context" value="checkin"', false);
        $this->from(route('qr.scan'))->followingRedirects()
            ->post(route('qr.handle.manual'), ['kode_mesin' => 'TIDAK-ADA'])
            ->assertSee('Mesin dengan kode tersebut tidak ditemukan.');
    }

    public function test_form_yang_sudah_lama_terbuka_tidak_menimpa_kondisi_dari_laporan(): void
    {
        $mesin = $this->master['mesinA'];
        $isi = ['kode_mesin' => $mesin->kode_mesin, 'nama_mesin' => 'Bubut Baru', 'id_line_produksi' => $mesin->id_line_produksi, 'kondisi_awal' => 'baik'];
        $this->actingAs($this->support);

        // Sesudah form dibuka, laporan disetujui dan mesinnya jadi rusak berat.
        $mesin->update(['kondisi_mesin' => 'rusak_berat']);

        // Kondisi tidak disentuh: hanya namanya yang berubah.
        $this->put(route('mesin.update', $mesin), $isi + ['kondisi_mesin' => 'baik'])->assertSessionHasNoErrors();
        $this->assertSame(['Bubut Baru', 'rusak_berat'], [$mesin->fresh()->nama_mesin, $mesin->fresh()->kondisi_mesin]);

        // Kondisi sengaja diubah dari keadaan yang sudah basi: diminta memastikan dulu.
        $this->from(route('mesin.edit', $mesin))->put(route('mesin.update', $mesin), $isi + ['kondisi_mesin' => 'maintenance'])
            ->assertSessionHasErrors('kondisi_mesin');
        $this->assertSame('rusak_berat', $mesin->fresh()->kondisi_mesin);
        $this->get(route('mesin.edit', $mesin))->assertSee('name="kondisi_awal" value="rusak_berat"', false);

        $this->put(route('mesin.update', $mesin), ['kondisi_awal' => 'rusak_berat', 'kondisi_mesin' => 'maintenance'] + $isi)->assertSessionHasNoErrors();
        $this->assertSame('maintenance', $mesin->fresh()->kondisi_mesin);
    }
}
