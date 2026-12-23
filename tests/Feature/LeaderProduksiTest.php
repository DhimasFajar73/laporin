<?php

namespace Tests\Feature;

use App\Models\DataMesinPerJam;
use App\Models\Mesin;
use App\Models\SesiShiftOperator;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class LeaderProduksiTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $leader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();
        $this->leader = $this->makeUser('Leader Area');
    }

    protected function catatProduksi(Mesin $mesin, CarbonInterface $tanggal, array $perJam): User
    {
        $operator = $this->makeUser('Operator');
        $mulai = $tanggal->copy()->setTime(6, 0);

        $sesi = SesiShiftOperator::create([
            'id_user' => $operator->id_user,
            'id_shift' => $this->master['shift']->id_shift,
            'id_mesin' => $mesin->id_mesin,
            'tanggal_shift' => $mulai->toDateString(),
            'shift_mulai_at' => $mulai,
            'shift_selesai_at' => $mulai->copy()->addHours(8),
            'batas_check_out_at' => $mulai->copy()->addHours(9),
            'check_in_at' => $mulai,
            'status' => SesiShiftOperator::STATUS_SELESAI,
        ]);

        foreach ($perJam as $i => [$produksi, $reject]) {
            DataMesinPerJam::create([
                'id_sesi' => $sesi->id_sesi,
                'id_user' => $operator->id_user,
                'id_mesin' => $mesin->id_mesin,
                'id_line_produksi' => $mesin->id_line_produksi,
                'tanggal' => $mulai->toDateString(),
                'jam_ke' => $i + 1,
                'slot_mulai_at' => $mulai->copy()->addHours($i),
                'slot_selesai_at' => $mulai->copy()->addHours($i + 1),
                'jumlah_produksi' => $produksi,
                'jumlah_reject' => $reject,
            ]);
        }

        return $operator;
    }

    public function test_leader_only_sees_totals_from_assigned_lines(): void
    {
        $this->placeLeader($this->leader, $this->master['lineA']->id_line_produksi);

        $operator = $this->catatProduksi($this->master['mesinA'], now(), [[100, 4], [150, 6]]);
        $this->catatProduksi($this->master['mesinA'], now(), [[50, 0]]);
        $this->catatProduksi($this->master['mesinB'], now(), [[999, 9]]);

        $this->actingAs($this->leader)
            ->get(route('leader.produksi.index'))
            ->assertOk()
            ->assertSee($operator->nama_user)
            ->assertDontSee('Mesin Frais B')
            ->assertViewHas('ringkasan', [
                'produksi' => 300,
                'baik' => 290,
                'reject' => 10,
                'reject_rate' => 3.33,
            ])
            // Jam yang sama dari dua operator dijumlahkan.
            ->assertViewHas('tren', [
                'labels' => ['06:00', '07:00'],
                'baik' => [146, 144],
                'reject' => [4, 6],
            ]);
    }

    public function test_date_range_is_grouped_per_day_and_empty_days_are_zero(): void
    {
        $this->placeLeader($this->leader, $this->master['lineA']->id_line_produksi);

        $this->catatProduksi($this->master['mesinA'], now()->subDays(2), [[100, 10]]);
        $this->catatProduksi($this->master['mesinA'], now(), [[40, 0]]);
        $this->catatProduksi($this->master['mesinA'], now()->subDays(5), [[777, 0]]);

        $this->actingAs($this->leader)
            ->get(route('leader.produksi.index', [
                'dari' => now()->subDays(2)->toDateString(),
                'sampai' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertViewHas('tren', fn (array $tren) => $tren['baik'] === [90, 0, 40]
                && $tren['reject'] === [10, 0, 0]);
    }

    public function test_line_filter_only_accepts_assigned_lines(): void
    {
        $this->placeLeader($this->leader, $this->master['lineA']->id_line_produksi);
        $this->placeLeader($this->leader, $this->master['lineB']->id_line_produksi);

        $this->catatProduksi($this->master['mesinA'], now(), [[100, 0]]);
        $this->catatProduksi($this->master['mesinB'], now(), [[25, 0]]);

        $this->actingAs($this->leader)
            ->get(route('leader.produksi.index', ['line' => $this->master['lineB']->id_line_produksi]))
            ->assertOk()
            ->assertViewHas('ringkasan', fn (array $r) => $r['produksi'] === 25);

        $this->actingAs($this->leader)
            ->get(route('leader.produksi.index', ['line' => $this->master['lineC']->id_line_produksi]))
            ->assertForbidden();
    }

    public function test_invalid_range_is_rejected(): void
    {
        $this->actingAs($this->leader)
            ->get(route('leader.produksi.index', ['dari' => '2026-12-10', 'sampai' => '2026-12-01']))
            ->assertSessionHasErrors('sampai');

        $this->actingAs($this->leader)
            ->get(route('leader.produksi.index', ['dari' => '2026-01-01', 'sampai' => '2026-12-01']))
            ->assertSessionHasErrors('sampai');
    }

    public function test_leader_without_placement_sees_empty_state_and_operator_is_forbidden(): void
    {
        $this->catatProduksi($this->master['mesinA'], now(), [[100, 0]]);

        $this->actingAs($this->leader)
            ->get(route('leader.produksi.index'))
            ->assertOk()
            ->assertSee('belum memiliki penempatan line')
            ->assertViewHas('ringkasan', fn (array $r) => $r['produksi'] === 0);

        $this->actingAs($this->makeUser('Operator'))
            ->get(route('leader.produksi.index'))
            ->assertForbidden();
    }
}
