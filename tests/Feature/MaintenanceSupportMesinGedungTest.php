<?php

namespace Tests\Feature;

use App\Models\Gedung;
use App\Models\LineProduksi;
use App\Models\Mesin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class MaintenanceSupportMesinGedungTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $support;

    protected User $operator;

    protected User $leader;

    protected User $teknisi;

    protected User $ceo;

    protected User $dataEntry;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();

        $this->support = $this->makeUser('Maintenance Support');
        $this->operator = $this->makeUser('Operator');
        $this->leader = $this->makeUser('Leader Area');
        $this->teknisi = $this->makeUser('Teknisi');
        $this->ceo = $this->makeUser('CEO');
        $this->dataEntry = $this->makeUser('Data Entry');
    }

    private function makeMesin(
        LineProduksi $line,
        string $kode,
        string $nama,
        string $kondisi = 'baik'
    ): Mesin {
        return Mesin::create([
            'id_line_produksi' => $line->id_line_produksi,
            'kode_mesin' => $kode,
            'nama_mesin' => $nama,
            'kondisi_mesin' => $kondisi,
        ]);
    }

    public function test_index_shows_gedung_column_and_names(): void
    {
        $response = $this->actingAs($this->support)
            ->get(route('mesin.index'))
            ->assertOk();

        $response->assertSeeInOrder([
            '<th scope="col">Mesin</th>',
            '<th scope="col">Line</th>',
            '<th scope="col">Kondisi</th>',
            '<th scope="col">Dipasang</th>',
            'Aksi',
        ], false);

        $mesinA = $this->master['mesinA'];
        $response->assertSeeInOrder([
            '<tbody>',
            $mesinA->nama_mesin,
            $mesinA->kode_mesin,
            $this->master['lineA']->nama_line_produksi,
            $this->master['gedungA']->nama_gedung,
        ], false);

        $mesinC = $this->master['mesinC'];
        $response->assertSeeInOrder([
            '<tbody>',
            $mesinC->nama_mesin,
            $mesinC->kode_mesin,
            $this->master['lineC']->nama_line_produksi,
            $this->master['gedungB']->nama_gedung,
        ], false);
    }

    public function test_machine_without_gedung_renders_dash_without_error(): void
    {
        $line = new LineProduksi([
            'id_gedung' => 1,
            'kode_line' => 'LINE-TANPA-GDG',
            'nama_line_produksi' => 'Line Tanpa Gedung',
        ]);
        $line->id_line_produksi = 9001;
        $line->setRelation('gedung', null);

        $mesinDenganLine = new Mesin([
            'id_line_produksi' => 9001,
            'kode_mesin' => 'MC-TANPA-GDG',
            'nama_mesin' => 'Mesin Tanpa Gedung',
            'kondisi_mesin' => 'baik',
        ]);
        $mesinDenganLine->id_mesin = 9001;
        $mesinDenganLine->setRelation('line', $line);

        $mesinTanpaLine = new Mesin([
            'kode_mesin' => 'MC-TANPA-LINE',
            'nama_mesin' => 'Mesin Tanpa Line',
            'kondisi_mesin' => 'baik',
        ]);
        $mesinTanpaLine->id_mesin = 9002;
        $mesinTanpaLine->setRelation('line', null);

        $paginator = new LengthAwarePaginator(
            collect([$mesinDenganLine, $mesinTanpaLine]),
            2,
            12,
            1,
            ['path' => route('mesin.index')]
        );

        $response = $this->withViewErrors([])
            ->actingAs($this->support)
            ->view('mesin.index', [
                'mesin' => $paginator,
                'gedungs' => collect(),
            ]);

        $response->assertSee('MC-TANPA-GDG')
            ->assertSee('Mesin Tanpa Gedung')
            ->assertSeeInOrder(['<td>Line Tanpa Gedung<small>-</small></td>', 'Baik'], false)
            ->assertSeeInOrder(['Mesin Tanpa Line', 'MC-TANPA-LINE', '<td>-<small>-</small></td>'], false);
    }

    public function test_index_gedung_dropdown_uses_actual_gedung_data(): void
    {
        $gedungC = Gedung::create([
            'kode_gedung' => 'GDG-C',
            'nama_gedung' => 'Gedung C',
            'lokasi' => 'Area 3',
        ]);

        $response = $this->actingAs($this->support)
            ->get(route('mesin.index'))
            ->assertOk();

        $response->assertSee('name="gedung"', false)
            ->assertSee('Semua gedung')
            ->assertSee('Gedung A')
            ->assertSee('Gedung B')
            ->assertSee($gedungC->nama_gedung)
            ->assertSee('value="' . $this->master['gedungA']->id_gedung . '"', false)
            ->assertSee('value="' . $this->master['gedungB']->id_gedung . '"', false)
            ->assertSee('value="' . $gedungC->id_gedung . '"', false);
    }

    public function test_index_filter_gedung_only_shows_machines_from_selected_gedung(): void
    {
        $response = $this->actingAs($this->support)
            ->get(route('mesin.index', [
                'gedung' => $this->master['gedungA']->id_gedung,
            ]))
            ->assertOk();

        $response->assertSee($this->master['mesinA']->nama_mesin)
            ->assertSee($this->master['mesinB']->nama_mesin)
            ->assertDontSee($this->master['mesinC']->nama_mesin)
            ->assertSee(
                'value="' . $this->master['gedungA']->id_gedung . '" selected',
                false
            );
    }

    public function test_index_filter_gedung_combines_with_search_and_kondisi(): void
    {
        $fraisGedungB = $this->makeMesin(
            $this->master['lineC'],
            'MC-FRAIS-D',
            'Mesin Frais D',
            'rusak_ringan'
        );

        $response = $this->actingAs($this->support)
            ->get(route('mesin.index', [
                'search' => 'Frais',
                'kondisi' => 'rusak_ringan',
                'gedung' => $this->master['gedungA']->id_gedung,
            ]))
            ->assertOk();

        $response->assertSee($this->master['mesinB']->nama_mesin)
            ->assertDontSee($this->master['mesinA']->nama_mesin)
            ->assertDontSee($this->master['mesinC']->nama_mesin)
            ->assertDontSee($fraisGedungB->nama_mesin)
            ->assertSee('value="Frais"', false)
            ->assertSee('value="rusak_ringan" selected', false)
            ->assertSee(
                'value="' . $this->master['gedungA']->id_gedung . '" selected',
                false
            );
    }

    public function test_index_pagination_keeps_gedung_and_search_filters(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->makeMesin(
                $this->master['lineA'],
                'MC-PAG-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'Mesin PAGINASI ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT)
            );
        }

        $mesinGedungB = $this->makeMesin(
            $this->master['lineC'],
            'MC-PAG-B',
            'Mesin PAGINASI Gedung B'
        );

        $response = $this->actingAs($this->support)
            ->get(route('mesin.index', [
                'search' => 'PAGINASI',
                'gedung' => $this->master['gedungA']->id_gedung,
            ]))
            ->assertOk();

        $paginator = $response->viewData('mesin');
        $this->assertSame(13, $paginator->total());
        $this->assertTrue($paginator->hasMorePages());
        $this->assertStringContainsString(
            'gedung=' . $this->master['gedungA']->id_gedung,
            $paginator->nextPageUrl()
        );
        $this->assertStringContainsString(
            'search=PAGINASI',
            $paginator->nextPageUrl()
        );

        $pageTwo = $this->actingAs($this->support)
            ->get($paginator->nextPageUrl())
            ->assertOk()
            ->assertSee('Mesin PAGINASI 13')
            ->assertDontSee($mesinGedungB->nama_mesin);

        $pageTwo->assertSee(
            'value="' . $this->master['gedungA']->id_gedung . '" selected',
            false
        );
    }

    public function test_index_reset_filter_returns_all_machines(): void
    {
        $urlWithFilter = route('mesin.index', [
            'search' => 'Bubut',
            'kondisi' => 'baik',
            'gedung' => $this->master['gedungA']->id_gedung,
        ]);

        $filtered = $this->actingAs($this->support)
            ->get($urlWithFilter)
            ->assertOk()
            ->assertSee($this->master['mesinA']->nama_mesin)
            ->assertDontSee($this->master['mesinC']->nama_mesin)
            ->assertSee('aria-label="Hapus filter Gedung: Gedung A"', false)
            ->assertSee('href="' . e(route('mesin.index', ['search' => 'Bubut', 'kondisi' => 'baik'])) . '"', false);

        $reset = $this->actingAs($this->support)
            ->get(route('mesin.index'))
            ->assertOk()
            ->assertDontSee('Hapus filter');

        foreach (['mesinA', 'mesinB', 'mesinC'] as $key) {
            $reset->assertSee($this->master[$key]->nama_mesin);
        }
    }

    public function test_arsip_shows_gedung_filter_from_archived_machines_only(): void
    {
        $gedungC = Gedung::create([
            'kode_gedung' => 'GDG-C',
            'nama_gedung' => 'Gedung C',
            'lokasi' => 'Area 3',
        ]);

        $this->master['mesinA']->delete();
        $this->master['mesinC']->delete();

        $response = $this->actingAs($this->support)
            ->get(route('mesin.arsip'))
            ->assertOk();

        $response->assertSee('name="gedung"', false)
            ->assertSee('Semua gedung')
            ->assertSee('Gedung A')
            ->assertSee('Gedung B')
            ->assertDontSee($gedungC->nama_gedung)
            ->assertSee($this->master['mesinA']->nama_mesin)
            ->assertSee($this->master['mesinC']->nama_mesin)
            ->assertDontSee($this->master['mesinB']->nama_mesin);
    }

    public function test_arsip_filter_gedung_only_shows_archived_machines_from_selected_gedung(): void
    {
        $this->master['mesinA']->delete();
        $this->master['mesinC']->delete();

        $response = $this->actingAs($this->support)
            ->get(route('mesin.arsip', [
                'gedung' => $this->master['gedungB']->id_gedung,
            ]))
            ->assertOk();

        $response->assertSee($this->master['mesinC']->nama_mesin)
            ->assertDontSee($this->master['mesinA']->nama_mesin)
            ->assertDontSee($this->master['mesinB']->nama_mesin)
            ->assertSee(
                'value="' . $this->master['gedungB']->id_gedung . '" selected',
                false
            );
    }

    public function test_arsip_filter_gedung_combines_with_search_and_excludes_active_machines(): void
    {
        $arsipTarget = $this->makeMesin(
            $this->master['lineC'],
            'MC-ARSIP-TARGET-B',
            'Arsip Filter Target B'
        );
        $arsipTarget->delete();

        $arsipGedungA = $this->makeMesin(
            $this->master['lineA'],
            'MC-ARSIP-TARGET-A',
            'Arsip Filter Target A'
        );
        $arsipGedungA->delete();

        $aktifTarget = $this->makeMesin(
            $this->master['lineC'],
            'MC-AKTIF-TARGET-B',
            'Arsip Filter Target B Aktif'
        );

        $response = $this->actingAs($this->support)
            ->get(route('mesin.arsip', [
                'search' => 'Filter Target',
                'gedung' => $this->master['gedungB']->id_gedung,
            ]))
            ->assertOk();

        $response->assertSee($arsipTarget->nama_mesin)
            ->assertDontSee($arsipGedungA->nama_mesin)
            ->assertDontSee($aktifTarget->nama_mesin)
            ->assertSee('value="Filter Target"', false)
            ->assertSee(
                'value="' . $this->master['gedungB']->id_gedung . '" selected',
                false
            );
    }

    public function test_arsip_pagination_keeps_filters_and_reset_returns_initial_state(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $mesin = $this->makeMesin(
                $this->master['lineC'],
                'MC-ARSIP-PAG-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'Arsip ARSIPFILTER ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT)
            );
            $mesin->delete();
            Mesin::withTrashed()
                ->whereKey($mesin->id_mesin)
                ->update(['deleted_at' => now()->subMinutes($i + 5)]);
        }

        $arsipGedungA = $this->makeMesin(
            $this->master['lineA'],
            'MC-ARSIP-PAG-A',
            'Arsip ARSIPFILTER Gedung A'
        );
        $arsipGedungA->delete();

        $aktifGedungB = $this->makeMesin(
            $this->master['lineC'],
            'MC-AKTIF-PAG-B',
            'Arsip ARSIPFILTER Aktif'
        );

        $response = $this->actingAs($this->support)
            ->get(route('mesin.arsip', [
                'search' => 'ARSIPFILTER',
                'gedung' => $this->master['gedungB']->id_gedung,
            ]))
            ->assertOk();

        $paginator = $response->viewData('mesin');
        $this->assertSame(12, $paginator->total());
        $this->assertTrue($paginator->hasMorePages());
        $this->assertStringContainsString(
            'gedung=' . $this->master['gedungB']->id_gedung,
            $paginator->nextPageUrl()
        );
        $this->assertStringContainsString(
            'search=ARSIPFILTER',
            $paginator->nextPageUrl()
        );

        $this->actingAs($this->support)
            ->get($paginator->nextPageUrl())
            ->assertOk()
            ->assertSee('Arsip ARSIPFILTER 12')
            ->assertDontSee($arsipGedungA->nama_mesin)
            ->assertDontSee($aktifGedungB->nama_mesin)
            ->assertSee(
                'value="' . $this->master['gedungB']->id_gedung . '" selected',
                false
            );

        $response->assertSee('aria-label="Hapus filter Gedung: Gedung B"', false)
            ->assertSee('href="' . route('mesin.arsip', ['search' => 'ARSIPFILTER']) . '"', false);

        $reset = $this->actingAs($this->support)
            ->get(route('mesin.arsip'))
            ->assertOk()
            ->assertDontSee('Hapus filter')
            ->assertSee('Arsip ARSIPFILTER 01')
            ->assertSee($arsipGedungA->nama_mesin)
            ->assertDontSee($aktifGedungB->nama_mesin);

        $this->assertStringNotContainsString(
            'gedung=',
            route('mesin.arsip')
        );
        $this->assertSame(13, $reset->viewData('mesin')->total());
    }

    public function test_access_control_for_mesin_pages_is_unchanged(): void
    {
        $this->master['mesinA']->delete();

        foreach (['mesin.index', 'mesin.arsip'] as $routeName) {
            $this->actingAs($this->support)
                ->get(route($routeName))
                ->assertOk();

            foreach ([$this->operator, $this->leader, $this->teknisi, $this->ceo, $this->dataEntry] as $user) {
                $this->actingAs($user)
                    ->get(route($routeName))
                    ->assertForbidden();
            }

            auth()->logout();
            $this->get(route($routeName))
                ->assertRedirect(route('login'));
        }
    }
}
