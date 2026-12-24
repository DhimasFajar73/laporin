<?php

namespace Tests\Feature;

use App\Models\AnggotaJadwalRotasi;
use App\Models\DataMesinPerJam;
use App\Models\JadwalRotasiShift;
use App\Models\SesiShiftOperator;
use App\Models\Shift;
use App\Models\User;
use App\Support\Formatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

/** Check in, data mesin, penggunaan mesin, jadwal, dan hasil produksi dengan tampilan baru. */
class RedesignOperatorTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private array $master;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        // Shift uji berjalan pukul 06:00 sampai 14:00.
        $this->jam('08:30');
        $this->seedRoles();
        $this->master = $this->makeMasterData();
        $this->operator = $this->makeUser('Operator');
        $this->placeOperator($this->operator, $this->master['lineA']->id_line_produksi);
        $this->actingAs($this->operator);
    }

    private function jam(string $jam): void
    {
        Carbon::setTestNow("2026-12-16 {$jam}:00");
    }

    private function rotasi(array $jadwal = []): JadwalRotasiShift
    {
        $rotasi = JadwalRotasiShift::create($jadwal + [
            'nama_jadwal' => 'Rotasi Uji',
            'interval_hari' => 2,
            'jumlah_hari_libur' => 0,
            'urutan_shift' => [$this->master['shift']->id_shift],
            'hari_kerja' => [1, 2, 3, 4, 5, 6, 7],
            'tanggal_mulai' => '2026-12-16',
            'status_aktif' => true,
            'id_user_pembuat' => $this->operator->id_user,
        ]);
        AnggotaJadwalRotasi::create([
            'id_jadwal_rotasi' => $rotasi->id_jadwal_rotasi,
            'id_user' => $this->operator->id_user,
            'tanggal_mulai_rotasi' => '2026-12-16',
            'status_aktif' => true,
        ]);

        return $rotasi;
    }

    private function sesi(array $atribut = []): SesiShiftOperator
    {
        return SesiShiftOperator::create($atribut + [
            'id_user' => $this->operator->id_user,
            'id_shift' => $this->master['shift']->id_shift,
            'id_mesin' => $this->master['mesinA']->id_mesin,
            'tanggal_shift' => '2026-12-16',
            'shift_mulai_at' => '2026-12-16 06:00:00',
            'shift_selesai_at' => '2026-12-16 14:00:00',
            'batas_check_out_at' => '2026-12-16 14:30:00',
            'check_in_at' => '2026-12-16 05:55:00',
            'status' => SesiShiftOperator::STATUS_AKTIF,
        ]);
    }

    private function data(SesiShiftOperator $sesi, int $jamKe, int $produksi = 100): DataMesinPerJam
    {
        return DataMesinPerJam::create([
            'id_sesi' => $sesi->id_sesi,
            'id_user' => $sesi->id_user,
            'id_mesin' => $sesi->id_mesin,
            'id_line_produksi' => $this->master['lineA']->id_line_produksi,
            'tanggal' => '2026-12-16',
            'jam_ke' => $jamKe,
            'slot_mulai_at' => $sesi->shift_mulai_at->copy()->addHours($jamKe - 1),
            'slot_selesai_at' => $sesi->shift_mulai_at->copy()->addHours($jamKe),
            'jumlah_produksi' => $produksi,
            'jumlah_reject' => 2,
            'kondisi_mesin' => 'baik',
        ]);
    }

    public function test_check_in_page_follows_the_shift_from_open_to_finished(): void
    {
        $this->rotasi();
        $halaman = fn () => $this->get(route('operator.checkin.index'))->assertOk();

        $this->jam('04:00');
        $halaman()->assertSee('Tidak ada shift yang bisa di-check in')->assertSee('Check in dibuka pukul 05:00');

        $this->jam('05:30');
        $halaman()->assertSee('Check in sekarang')->assertSee('Mesin Bubut A')->assertSee('1 jam 30 menit')
            // Kartu shift berikutnya tidak mengulang shift yang sedang dibuka.
            ->assertSee('Kamis, 17 Desember');

        $this->jam('08:30');
        $halaman()->assertSee('Check in Shift Pagi sudah ditutup')->assertDontSee('Check in sekarang');

        $sesi = $this->sesi();
        $this->data($sesi, 1);
        $halaman()->assertSee('Sesi shift Anda sedang berjalan')->assertSee('data-belum="1"', false)
            ->assertSee('Isi data mesin')->assertSee('5 jam 30 menit');

        $this->jam('14:10');
        $halaman()->assertSee('Shift selesai, jangan lupa check out')->assertSee('Ditutup otomatis dalam');

        $this->post(route('operator.checkin.checkout'));
        $halaman()->assertSee('Shift Pagi sudah ditutup')
            ->assertSee(route('operator.machine-usage.show', $sesi));
    }

    public function test_failed_check_in_shows_the_reason(): void
    {
        $this->rotasi();

        $this->followingRedirects()
            ->post(route('operator.checkin.store'), ['id_mesin' => $this->master['mesinA']->id_mesin])
            ->assertSee('Terjadi Kesalahan');
    }

    public function test_form_moves_to_the_earliest_empty_hour_after_saving(): void
    {
        $sesi = $this->sesi();
        $this->data($sesi, 2);

        $this->get(route('operator.machine-data.index'))->assertOk()
            ->assertViewHas('slot', fn (array $slot) => $slot['jam_ke'] === 1)
            ->assertSee('Simpan data 06:00');

        $this->followingRedirects()->post(route('operator.machine-data.store'), [
            'jam_ke' => 1, 'jumlah_produksi' => 1234, 'jumlah_reject' => 0,
        ])->assertSee('Data jam 06:00 disimpan.')->assertSee('Simpan data 08:00')->assertSee('1.334');
    }

    public function test_hour_can_be_chosen_and_edited_on_the_same_page(): void
    {
        $sesi = $this->sesi();
        $data = $this->data($sesi, 1, 321);

        $this->get(route('operator.machine-data.index', ['jam' => 3]))->assertSee('Simpan data 08:00');
        // Jam yang belum mulai kembali ke jam kosong paling awal.
        $this->get(route('operator.machine-data.index', ['jam' => 6]))->assertSee('Simpan data 07:00');

        $this->get(route('operator.machine-data.edit', $data))->assertOk()
            ->assertSee('Simpan perubahan')->assertSee('value="321"', false)
            ->assertSee(route('operator.machine-data.update', $data));

        $this->followingRedirects()->from(route('operator.machine-data.edit', $data))
            ->put(route('operator.machine-data.update', $data), ['jam_ke' => 1, 'jumlah_produksi' => 5, 'jumlah_reject' => 9])
            ->assertSee('Simpan perubahan')->assertSee('value="9"', false)
            ->assertSee('Jumlah reject tidak boleh melebihi jumlah produksi.');
        $this->assertSame(321, $data->fresh()->jumlah_produksi);
    }

    public function test_duplicate_hour_shows_the_stored_values(): void
    {
        $this->data($this->sesi(), 1, 321);

        $this->followingRedirects()->from(route('operator.machine-data.index'))
            ->post(route('operator.machine-data.store'), ['jam_ke' => 1, 'jumlah_produksi' => 50, 'jumlah_reject' => 0])
            ->assertSee('Jam ini sudah diisi.')->assertSee('Simpan perubahan')->assertSee('value="321"', false);
    }

    public function test_usage_page_opens_the_right_tab(): void
    {
        $tab = fn (array $query = []) => $this->get(route('operator.machine-usage.index', $query))->assertOk()->viewData('tab');

        $this->assertSame('ini', $tab());
        $sesi = $this->sesi(['status' => SesiShiftOperator::STATUS_SELESAI, 'check_out_at' => now(), 'check_out_jenis' => 'manual']);
        $this->assertSame('lalu', $tab());
        $this->assertSame('ini', $tab(['tab' => 'ini']));
        $sesi->update(['status' => SesiShiftOperator::STATUS_AKTIF]);
        $this->assertSame('ini', $tab());
        $this->assertSame('lalu', $tab(['page' => 1]));
    }

    public function test_schedule_names_the_next_change_and_days_off(): void
    {
        $this->get(route('shift-rotation.saya'))->assertOk()->assertSee('Belum ada jadwal');

        $siang = Shift::create(['nama_shift' => 'Shift Siang', 'jam_mulai' => '14:00:00', 'jam_selesai' => '22:00:00', 'warna' => '#f59e0b', 'status_aktif' => true]);
        $rotasi = $this->rotasi(['urutan_shift' => [$this->master['shift']->id_shift, $siang->id_shift]]);
        $this->get(route('shift-rotation.saya'))->assertOk()
            ->assertSeeInOrder(['Hari ini', 'Shift Pagi', '06:00 sampai 14:00'])
            ->assertSeeInOrder(['Ganti ke', 'Shift Siang', 'mulai Jumat, 18 Desember, pukul 14:00'])
            ->assertDontSee('Shift Shift Siang');

        $rotasi->update(['jumlah_hari_libur' => 1]);
        $this->get(route('shift-rotation.saya'))->assertSeeInOrder(['Libur', 'mulai Jumat, 18 Desember'])->assertSee('1 hari setiap siklus');

        $rotasi->update(['status_aktif' => false]);
        $this->get(route('shift-rotation.saya'))->assertSee('Jadwal rotasi ini sedang nonaktif.')->assertDontSee('Tujuh hari ke depan');
    }

    public function test_production_page_formats_numbers_and_handles_empty_periods(): void
    {
        $leader = $this->makeUser('Leader Area');
        $this->placeLeader($leader, $this->master['lineA']->id_line_produksi);
        $this->actingAs($leader)->get(route('leader.produksi.index'))->assertOk()->assertSee('Belum ada data produksi');

        $this->data($this->sesi(), 1, 1300);
        $this->actingAs($leader)->get(route('leader.produksi.index'))->assertOk()
            ->assertSee('1.300')->assertSee('0,15%')->assertSee('data-grafik', false);
    }

    public function test_formatter_writes_indonesian_numbers(): void
    {
        $this->assertSame('1.234.567', Formatter::angka(1234567));
        $this->assertSame(['0%', '2,5%', '12,35%'], array_map(Formatter::persen(...), [0.0, 2.5, 12.346]));
        $this->assertSame(['Shift Pagi', 'Shift Malam', 'Shift -'], array_map(Formatter::shift(...), ['Pagi', 'Shift Malam', null]));
        $this->assertSame(['3 jam 0 menit', '1 menit', '0 menit'], array_map(Formatter::sisaWaktu(...), [now()->addHours(3), now()->addSeconds(20), now()->subHour()]));
    }
}
