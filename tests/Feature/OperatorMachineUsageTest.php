<?php

namespace Tests\Feature;

use App\Models\DataMesinPerJam;
use App\Models\RiwayatPerubahanProduksi;
use App\Models\SesiShiftOperator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class OperatorMachineUsageTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();
        $this->operator = $this->makeUser('Operator');
        $this->placeOperator($this->operator, $this->master['lineA']->id_line_produksi);
    }

    private function sesi(array $attributes = []): SesiShiftOperator
    {
        $mulai = now()->subMinutes(90)->startOfMinute();

        return SesiShiftOperator::create(array_merge([
            'id_user' => $this->operator->id_user,
            'id_shift' => $this->master['shift']->id_shift,
            'id_mesin' => $this->master['mesinA']->id_mesin,
            'tanggal_shift' => $mulai->toDateString(),
            'shift_mulai_at' => $mulai,
            'shift_selesai_at' => $mulai->copy()->addHours(8),
            'batas_check_out_at' => $mulai->copy()->addHours(8)->addMinutes(30),
            'check_in_at' => $mulai,
            'status' => SesiShiftOperator::STATUS_AKTIF,
        ], $attributes));
    }

    private function sesiSelesai(array $attributes = []): SesiShiftOperator
    {
        return $this->sesi(array_merge([
            'tanggal_shift' => now()->subDays(2)->toDateString(),
            'status' => SesiShiftOperator::STATUS_SELESAI,
            'check_out_at' => now(),
            'check_out_jenis' => SesiShiftOperator::CHECKOUT_MANUAL,
        ], $attributes));
    }

    private function data(SesiShiftOperator $sesi, int $produksi, int $reject, int $jamKe = 1): DataMesinPerJam
    {
        return DataMesinPerJam::create([
            'id_sesi' => $sesi->id_sesi,
            'id_user' => $sesi->id_user,
            'id_mesin' => $sesi->id_mesin,
            'id_line_produksi' => $this->master['lineA']->id_line_produksi,
            'tanggal' => $sesi->tanggal_shift->toDateString(),
            'jam_ke' => $jamKe,
            'slot_mulai_at' => $sesi->shift_mulai_at->copy()->addHours($jamKe - 1),
            'slot_selesai_at' => $sesi->shift_mulai_at->copy()->addHours($jamKe),
            'jumlah_produksi' => $produksi,
            'jumlah_reject' => $reject,
            'kondisi_mesin' => 'baik',
        ]);
    }

    public function test_page_without_session_points_to_check_in(): void
    {
        $this->actingAs($this->operator)
            ->get(route('operator.machine-usage.index'))
            ->assertOk()
            ->assertSee('Belum ada mesin yang dipakai')
            ->assertSee('Belum ada sesi yang selesai.')
            ->assertDontSee(route('operator.checkin.checkout'));
    }

    public function test_active_session_shows_real_totals_and_check_out_closes_it(): void
    {
        $sesi = $this->sesi();
        $this->data($sesi, 100, 4);
        $this->data($sesi, 60, 4, 2);

        $this->actingAs($this->operator)
            ->get(route('operator.machine-usage.index'))
            ->assertOk()
            ->assertViewHas('ringkasan', [
                'jam_terisi' => 2,
                'produksi' => 160,
                'reject' => 8,
                'reject_rate' => 5.0,
            ])
            ->assertSee('Mesin Bubut A')
            ->assertSee('Belum dimulai')
            ->assertSee(route('operator.checkin.checkout'));

        $this->actingAs($this->operator)->post(route('operator.checkin.checkout'));

        $this->actingAs($this->operator)
            ->get(route('operator.machine-usage.index'))
            ->assertSee('Belum ada mesin yang dipakai')
            ->assertSee(route('operator.machine-usage.show', $sesi));
    }

    public function test_every_edit_keeps_old_and_new_values_and_no_op_is_ignored(): void
    {
        $sesi = $this->sesi();
        $data = $this->data($sesi, 100, 4);

        $ubah = fn (int $produksi, int $reject) => $this->actingAs($this->operator)
            ->put(route('operator.machine-data.update', $data), [
                'jumlah_produksi' => $produksi,
                'jumlah_reject' => $reject,
                'kondisi_mesin' => 'baik',
            ])
            ->assertRedirect(route('operator.machine-data.index'));

        $ubah(100, 4);
        $this->assertSame(0, RiwayatPerubahanProduksi::count());

        $ubah(1234, 5);
        $ubah(1300, 5);

        $riwayat = RiwayatPerubahanProduksi::orderBy('id_riwayat')->get();
        $this->assertSame([100, 1234], $riwayat->pluck('produksi_sebelumnya')->all());
        $this->assertSame([1234, 1300], $riwayat->pluck('produksi_sesudahnya')->all());
        $this->assertSame($this->operator->id_user, $riwayat[0]->id_user);

        $this->actingAs($this->operator)
            ->get(route('operator.machine-usage.show', $sesi))
            ->assertOk()
            ->assertSee('Perubahan data')
            ->assertSee('Produksi: 1.234 menjadi 1.300');
    }

    public function test_history_keeps_archived_machine_and_finished_session_is_read_only(): void
    {
        $sesi = $this->sesiSelesai();
        $data = $this->data($sesi, 75, 0);
        $this->master['mesinA']->delete();

        $this->actingAs($this->operator)
            ->get(route('operator.machine-usage.index'))
            ->assertOk()
            ->assertSee('Mesin Bubut A')
            ->assertSee('75');

        $this->actingAs($this->operator)
            ->get(route('operator.machine-usage.show', $sesi))
            ->assertOk()
            ->assertSee('Mesin Bubut A')
            // Jam yang belum lewat pun tidak bisa diisi lagi setelah check out.
            ->assertSee('Tidak diisi')
            ->assertDontSee('Belum dimulai')
            ->assertDontSee(route('operator.machine-data.edit', $data));
    }

    public function test_expired_session_is_closed_when_page_opens(): void
    {
        $sesi = $this->sesi(['batas_check_out_at' => now()->subMinute()]);

        $this->actingAs($this->operator)
            ->get(route('operator.machine-usage.index'))
            ->assertSee('Belum ada mesin yang dipakai');

        $this->assertFalse($sesi->fresh()->isAktif());
    }

    public function test_access_is_limited_to_session_owner_and_operator_permission(): void
    {
        $sesi = $this->sesiSelesai();

        $this->actingAs($this->makeUser('Operator'))
            ->get(route('operator.machine-usage.show', $sesi))
            ->assertForbidden();

        $this->actingAs($this->makeUser('Teknisi'))
            ->get(route('operator.machine-usage.index'))
            ->assertForbidden();
    }
}
