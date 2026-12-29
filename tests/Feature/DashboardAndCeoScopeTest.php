<?php

namespace Tests\Feature;

use App\Models\LaporanKerusakan;
use App\Models\RiwayatPerbaikan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class DashboardAndCeoScopeTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $operator;

    protected User $operatorOther;

    protected User $leader;

    protected User $teknisi;

    protected User $ceo;

    protected LaporanKerusakan $reportA;

    protected LaporanKerusakan $reportB;

    protected LaporanKerusakan $reportC;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();

        $this->operator = $this->makeUser('Operator');
        $this->operatorOther = $this->makeUser('Operator');
        $this->leader = $this->makeUser('Leader Area');
        $this->teknisi = $this->makeUser('Teknisi');
        $this->ceo = $this->makeUser('CEO');

        $this->placeOperator($this->operator, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
        $this->placeOperator($this->operatorOther, $this->master['lineB']->id_line_produksi, $this->master['shift']->id_shift);
        $this->placeLeader($this->leader, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
        $this->placeTeknisi($this->teknisi, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        $this->reportA = $this->makeReport($this->operator, $this->master['mesinA'], [
            'produk' => 'Poros Spesial',
            'status_laporan' => 'selesai',
            'tingkat_urgensi' => 'tinggi',
            'tanggal_lapor' => now(),
        ]);

        $this->reportB = $this->makeReport($this->operatorOther, $this->master['mesinB'], [
            'produk' => 'Roda B',
            'status_laporan' => 'ditolak_leader',
            'tingkat_urgensi' => 'sedang',
            'tanggal_lapor' => now()->subDays(10),
        ]);

        $this->reportC = $this->makeReport($this->operatorOther, $this->master['mesinC'], [
            'produk' => 'Bodi C',
            'status_laporan' => 'dalam_pengecekan',
            'tingkat_urgensi' => 'rendah',
            'tanggal_lapor' => now(),
        ]);

        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $this->reportA->id_laporan_kerusakan,
            'id_user' => $this->teknisi->id_user,
            'status_pekerjaan' => 'selesai',
            'tindakan' => 'Bearing diganti.',
            'penyebab' => 'Bearing aus.',
            'downtime_menit' => 45,
            'waktu_mulai' => now()->subHours(2),
            'waktu_selesai' => now()->subHour(),
        ]);
    }

    public function test_ceo_dashboard_uses_global_data_and_date_filters(): void
    {
        $response = $this->actingAs($this->ceo)
            ->get(route('dashboard'))
            ->assertOk();

        $response->assertViewHas('canReportStats', true);
        $response->assertViewHas('reportStats', function ($stats) {
            return $stats['total_laporan'] === 3
                && $stats['selesai'] === 1
                && $stats['sedang_proses'] === 1;
        });
        $response->assertViewHas('recentReports', function ($reports) {
            return $reports->pluck('id_laporan_kerusakan')->sort()->values()->all()
                === collect([
                    $this->reportA->id_laporan_kerusakan,
                    $this->reportB->id_laporan_kerusakan,
                    $this->reportC->id_laporan_kerusakan,
                ])->sort()->values()->all();
        });
        $response->assertViewHas('statusData', function ($data) {
            return array_sum($data) === 3 && count($data) === 3;
        });
        $response->assertViewHas('trendData', function ($data) {
            return array_sum($data) === 3;
        });

        // Filter tanggal: hanya laporan hari ini.
        $today = now()->toDateString();
        $filtered = $this->actingAs($this->ceo)
            ->get(route('dashboard', ['start_date' => $today, 'end_date' => $today]))
            ->assertOk();

        $filtered->assertViewHas('reportStats', function ($stats) {
            return $stats['total_laporan'] === 2;
        });
        $filtered->assertViewHas('recentReports', function ($reports) {
            return $reports->pluck('id_laporan_kerusakan')->sort()->values()->all()
                === collect([
                    $this->reportA->id_laporan_kerusakan,
                    $this->reportC->id_laporan_kerusakan,
                ])->sort()->values()->all();
        });
    }

    public function test_ceo_report_list_history_and_detail_show_product_and_repair_details(): void
    {
        $index = $this->actingAs($this->ceo)
            ->get(route('ceo.laporan.index', ['periode' => 'all']))
            ->assertOk();

        $index->assertSee('Poros Spesial');
        $index->assertSee('Roda B');
        $index->assertSee('Bodi C');

        // Pencarian produk.
        $this->actingAs($this->ceo)
            ->get(route('ceo.laporan.index', ['periode' => 'all', 'search' => 'Poros Spesial']))
            ->assertOk()
            ->assertSee('Poros Spesial')
            ->assertDontSee('Roda B');

        // Pencarian kode mesin.
        $this->actingAs($this->ceo)
            ->get(route('ceo.laporan.index', [
                'periode' => 'all',
                'search' => $this->master['mesinB']->kode_mesin,
            ]))
            ->assertOk()
            ->assertSee('Roda B')
            ->assertDontSee('Poros Spesial');

        // Filter gedung & line.
        $this->actingAs($this->ceo)
            ->get(route('ceo.laporan.index', [
                'periode' => 'all',
                'id_gedung' => $this->master['gedungB']->id_gedung,
            ]))
            ->assertOk()
            ->assertSee('Bodi C')
            ->assertDontSee('Poros Spesial');

        $this->actingAs($this->ceo)
            ->get(route('ceo.laporan.index', [
                'periode' => 'all',
                'id_line_produksi' => $this->master['lineA']->id_line_produksi,
            ]))
            ->assertOk()
            ->assertSee('Poros Spesial')
            ->assertDontSee('Roda B');

        // Riwayat selesai/ditolak dengan pencarian produk dan mesin.
        $this->actingAs($this->ceo)
            ->get(route('ceo.laporan.history', ['tahun' => now()->year]))
            ->assertOk()
            ->assertSee('Poros Spesial')
            ->assertSee('Roda B')
            ->assertDontSee('Bodi C');

        $this->actingAs($this->ceo)
            ->get(route('ceo.laporan.history', [
                'tahun' => now()->year,
                'search' => 'Poros Spesial',
            ]))
            ->assertOk()
            ->assertSee('Poros Spesial')
            ->assertDontSee('Roda B');

        $this->actingAs($this->ceo)
            ->get(route('ceo.laporan.history', [
                'tahun' => now()->year,
                'search' => $this->master['mesinB']->kode_mesin,
            ]))
            ->assertOk()
            ->assertSee('Roda B')
            ->assertDontSee('Poros Spesial');

        // Detail menampilkan produk dan riwayat penyebab/downtime.
        $this->actingAs($this->ceo)
            ->get(route('ceo.laporan.show', $this->reportA))
            ->assertOk()
            ->assertSee('Poros Spesial')
            ->assertSee('Bearing aus.')
            ->assertSee('45 menit');
    }

    public function test_leader_dashboard_and_pages_are_scoped_to_active_placement(): void
    {
        $response = $this->actingAs($this->leader)
            ->get(route('dashboard'))
            ->assertOk();

        $response->assertViewHas('isLeader', true);
        $response->assertViewHas('reportStats', function ($stats) {
            return $stats['total_laporan'] === 1
                && $stats['selesai'] === 1;
        });
        $response->assertViewHas('recentReports', function ($reports) {
            return $reports->pluck('id_laporan_kerusakan')->all()
                === [$this->reportA->id_laporan_kerusakan];
        });
        $response->assertViewHas('leaderExtras', function ($extras) {
            return $extras->assignedLines->count() === 1;
        });

        // Verifikasi awal tidak dibatasi penempatan line aktif. Laporan line lain
        // yang sudah melewatinya (B dan C) tidak bisa dibuka, jadi tidak didaftar.
        $menunggu = $this->makeReport($this->operatorOther, $this->master['mesinB'], [
            'status_laporan' => 'menunggu_verifikasi_leader',
        ]);
        $list = $this->actingAs($this->leader)
            ->get(route('leader.laporan.index'))
            ->assertOk();

        $list->assertViewHas('laporan', function ($laporan) use ($menunggu) {
            return $laporan->pluck('id_laporan_kerusakan')->sort()->values()->all()
                === collect([
                    $this->reportA->id_laporan_kerusakan,
                    $menunggu->id_laporan_kerusakan,
                ])->sort()->values()->all();
        });

        // Filter di luar rentang data menampilkan empty state tanpa error.
        $empty = $this->actingAs($this->leader)
            ->get(route('dashboard', [
                'start_date' => now()->subDays(200)->toDateString(),
                'end_date' => now()->subDays(190)->toDateString(),
            ]))
            ->assertOk();

        $empty->assertViewHas('reportStats', function ($stats) {
            return $stats['total_laporan'] === 0;
        });
        $empty->assertSee('Belum ada laporan dalam cakupan akses Anda.');
    }

    public function test_expired_leader_placement_loses_dashboard_scope_but_keeps_verification_queue_access(): void
    {
        $this->leader->leaderLines()->update([
            'tanggal_berakhir' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($this->leader)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('reportStats', function ($stats) {
                return $stats['total_laporan'] === 0;
            });

        // Verifikasi awal tetap dapat diakses tanpa penempatan line aktif.
        $menunggu = $this->makeReport($this->operatorOther, $this->master['mesinB'], [
            'status_laporan' => 'menunggu_verifikasi_leader',
        ]);
        $this->actingAs($this->leader)
            ->get(route('leader.laporan.index'))
            ->assertOk()
            ->assertViewHas('laporan', function ($laporan) use ($menunggu) {
                return $laporan->pluck('id_laporan_kerusakan')->all() === [$menunggu->id_laporan_kerusakan];
            });
    }

    public function test_technician_dashboard_and_queue_are_scoped(): void
    {
        $this->actingAs($this->teknisi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('reportStats', function ($stats) {
                return $stats['total_laporan'] === 1;
            })
            ->assertViewHas('recentReports', function ($reports) {
                return $reports->pluck('id_laporan_kerusakan')->all()
                    === [$this->reportA->id_laporan_kerusakan];
            });

        // Pastikan pengurutan prioritas portabel (tidak memakai FIELD() MySQL).
        $this->actingAs($this->teknisi)
            ->get(route('teknisi.laporan.index', ['sort' => 'prioritas']))
            ->assertOk()
            ->assertDontSee('Roda B');

        $this->actingAs($this->teknisi)
            ->get(route('teknisi.laporan.index', ['search' => 'Poros Spesial']))
            ->assertOk();
    }

    public function test_operator_dashboard_and_history_only_show_own_reports(): void
    {
        $this->actingAs($this->operator)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('reportStats', function ($stats) {
                return $stats['total_laporan'] === 1;
            })
            ->assertViewHas('recentReports', function ($reports) {
                return $reports->pluck('id_laporan_kerusakan')->all()
                    === [$this->reportA->id_laporan_kerusakan];
            });

        $this->actingAs($this->operator)
            ->get(route('laporan.index', ['search' => 'Poros Spesial']))
            ->assertOk()
            ->assertSee($this->reportA->nomor_tiket)
            ->assertDontSee($this->reportB->nomor_tiket);

        $this->actingAs($this->operator)
            ->get(route('laporan.index', ['search' => 'Roda B']))
            ->assertOk()
            ->assertDontSee($this->reportB->nomor_tiket);
    }

    public function test_maintenance_support_and_data_entry_dashboards_show_only_permitted_sections(): void
    {
        $support = $this->makeUser('Maintenance Support');
        $supportDashboard = $this->actingAs($support)
            ->get(route('dashboard'))
            ->assertOk();

        $supportDashboard->assertViewHas('machineStats', function ($stats) {
            return $stats['total_mesin'] === 3 && $stats['mesin_rusak'] === 2;
        });
        $supportDashboard->assertViewHas('machinesAttention', function ($machines) {
            return $machines->pluck('id_mesin')->sort()->values()->all()
                === collect([$this->master['mesinB']->id_mesin, $this->master['mesinC']->id_mesin])->sort()->values()->all();
        });
        $supportDashboard->assertViewHas('reportStats', null);
        $supportDashboard->assertViewHas('canReportTrend', false);

        $dataEntry = $this->makeUser('Data Entry');
        $dataEntryDashboard = $this->actingAs($dataEntry)
            ->get(route('dashboard'))
            ->assertOk();

        $dataEntryDashboard->assertViewHas('userStats', function ($stats) {
            return $stats['total_user'] >= 6;
        });
        $dataEntryDashboard->assertViewHas('reportStats', null);
        $dataEntryDashboard->assertViewHas('machineStats', null);
        $dataEntryDashboard->assertViewHas('canReportStatus', false);
    }

    public function test_dashboard_without_data_renders_empty_chart_state(): void
    {
        $freshOperator = $this->makeUser('Operator');
        $this->placeOperator($freshOperator, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        $this->actingAs($freshOperator)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada laporan dalam cakupan akses Anda.')
            ->assertSee('Belum ada data', false);
    }

    public function test_ceo_exports_include_optional_product(): void
    {
        $emptyProduct = $this->makeReport($this->operator, $this->master['mesinA'], [
            'produk' => null,
            'status_laporan' => 'selesai',
        ]);

        $export = new \App\Exports\LaporanExport(
            collect([$this->reportA, $emptyProduct])
        );

        $headings = $export->headings();
        $this->assertContains('Produk', $headings);
        $productIndex = array_search('Produk', $headings, true);

        $firstRow = $export->map($this->reportA);
        $secondRow = $export->map($emptyProduct);

        $this->assertSame('Poros Spesial', $firstRow[$productIndex]);
        $this->assertSame('-', $secondRow[$productIndex]);
        $this->assertSame(1, $firstRow[0]);
        $this->assertSame(2, $secondRow[0]);

        // PDF view menampilkan produk terisi dan '-' bila kosong.
        $html = view('ceo.laporan.pdf', [
            'laporan' => collect([$this->reportA, $emptyProduct]),
            'total' => 302,
            'filters' => ['periode' => 'all'],
            'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('Produk', $html);
        $this->assertStringContainsString('Poros Spesial', $html);
        $this->assertStringContainsString('PDF ini memuat 2 laporan terbaru.', $html);

        $this->actingAs($this->ceo)
            ->get(route('ceo.laporan.export.pdf', ['periode' => 'all']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->ceo)
            ->get(route('ceo.laporan.export.excel', ['periode' => 'all']))
            ->assertOk();
    }
}
