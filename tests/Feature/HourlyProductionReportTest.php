<?php

namespace Tests\Feature;

use App\Models\DataMesinPerJam;
use App\Models\SesiShiftOperator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class HourlyProductionReportTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $operator;

    protected SesiShiftOperator $sesi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();

        $this->operator = $this->makeUser('Operator');
        $this->placeOperator($this->operator, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        $mulai = now()->subMinutes(90)->startOfMinute();

        $this->sesi = SesiShiftOperator::create([
            'id_user' => $this->operator->id_user,
            'id_shift' => $this->master['shift']->id_shift,
            'id_mesin' => $this->master['mesinA']->id_mesin,
            'tanggal_shift' => $mulai->toDateString(),
            'shift_mulai_at' => $mulai,
            'shift_selesai_at' => $mulai->copy()->addHours(8),
            'batas_check_out_at' => $mulai->copy()->addHours(8)->addMinutes(30),
            'check_in_at' => $mulai,
            'status' => SesiShiftOperator::STATUS_AKTIF,
        ]);
    }

    public function test_operator_can_input_hourly_production_data_with_validation_and_duplicate_guard(): void
    {
        $this->actingAs($this->operator)
            ->get(route('operator.machine-data.index'))
            ->assertOk();

        $this->actingAs($this->operator)
            ->post(route('operator.machine-data.store'), [
                'jam_ke' => 1,
                'jumlah_produksi' => 120,
                'jumlah_reject' => 4,
                'kondisi_mesin' => 'baik',
                'catatan' => 'Produksi berjalan normal.',
            ])
            ->assertRedirect(route('operator.machine-data.index'))
            ->assertSessionHas('success');

        $record = DataMesinPerJam::firstOrFail();

        $this->assertSame($this->sesi->id_sesi, $record->id_sesi);
        $this->assertSame($this->operator->id_user, $record->id_user);
        $this->assertSame($this->master['mesinA']->id_mesin, $record->id_mesin);
        $this->assertSame($this->master['lineA']->id_line_produksi, $record->id_line_produksi);
        $this->assertSame(1, $record->jam_ke);
        $this->assertSame(120, $record->jumlah_produksi);
        $this->assertSame(4, $record->jumlah_reject);
        $this->assertSame('baik', $record->kondisi_mesin);
        $this->assertSame($this->sesi->shift_mulai_at->toDateTimeString(), $record->slot_mulai_at->toDateTimeString());

        // Jam yang sama tidak boleh diinput dua kali.
        $this->actingAs($this->operator)
            ->from(route('operator.machine-data.index'))
            ->post(route('operator.machine-data.store'), [
                'jam_ke' => 1,
                'jumlah_produksi' => 50,
                'jumlah_reject' => 0,
            ])
            ->assertSessionHasErrors('jam_ke');

        $this->assertSame(1, DataMesinPerJam::count());

        // Reject tidak boleh melebihi produksi.
        $this->actingAs($this->operator)
            ->from(route('operator.machine-data.index'))
            ->post(route('operator.machine-data.store'), [
                'jam_ke' => 2,
                'jumlah_produksi' => 10,
                'jumlah_reject' => 11,
            ])
            ->assertSessionHasErrors('jumlah_reject');

        // Jam di luar slot shift ditolak.
        $this->actingAs($this->operator)
            ->from(route('operator.machine-data.index'))
            ->post(route('operator.machine-data.store'), [
                'jam_ke' => 10,
                'jumlah_produksi' => 10,
                'jumlah_reject' => 0,
            ])
            ->assertSessionHasErrors('jam_ke');

        // Update data milik sesi sendiri.
        $this->actingAs($this->operator)
            ->put(route('operator.machine-data.update', $record), [
                'jumlah_produksi' => 130,
                'jumlah_reject' => 5,
                'kondisi_mesin' => 'rusak_ringan',
                'catatan' => 'Ada getaran halus.',
            ])
            ->assertRedirect(route('operator.machine-data.index'))
            ->assertSessionHas('success');

        $fresh = $record->fresh();
        $this->assertSame(130, $fresh->jumlah_produksi);
        $this->assertSame(5, $fresh->jumlah_reject);
        $this->assertSame('rusak_ringan', $fresh->kondisi_mesin);
    }

    public function test_other_operator_cannot_modify_records_from_another_session(): void
    {
        $record = DataMesinPerJam::create([
            'id_sesi' => $this->sesi->id_sesi,
            'id_user' => $this->operator->id_user,
            'id_mesin' => $this->master['mesinA']->id_mesin,
            'id_line_produksi' => $this->master['lineA']->id_line_produksi,
            'tanggal' => $this->sesi->tanggal_shift->toDateString(),
            'jam_ke' => 1,
            'slot_mulai_at' => $this->sesi->shift_mulai_at,
            'slot_selesai_at' => $this->sesi->shift_mulai_at->copy()->addHour(),
            'jumlah_produksi' => 100,
            'jumlah_reject' => 2,
        ]);

        $other = $this->makeUser('Operator');
        $this->placeOperator($other, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        SesiShiftOperator::create([
            'id_user' => $other->id_user,
            'id_shift' => $this->master['shift']->id_shift,
            'id_mesin' => $this->master['mesinA']->id_mesin,
            'tanggal_shift' => now()->toDateString(),
            'shift_mulai_at' => now()->subMinutes(30),
            'shift_selesai_at' => now()->addHours(7),
            'batas_check_out_at' => now()->addHours(8),
            'check_in_at' => now()->subMinutes(30),
            'status' => SesiShiftOperator::STATUS_AKTIF,
        ]);

        $this->actingAs($other)
            ->put(route('operator.machine-data.update', $record), [
                'jumlah_produksi' => 1,
                'jumlah_reject' => 0,
            ])
            ->assertForbidden();

        $this->assertSame(100, $record->fresh()->jumlah_produksi);
    }
}
