<?php

namespace Tests\Feature;

use App\Models\AnggotaJadwalRotasi;
use App\Models\AuditLog;
use App\Models\JadwalRotasiShift;
use App\Models\SesiShiftOperator;
use App\Models\Shift;
use App\Models\User;
use App\Services\ShiftRotationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class RedesignJadwalTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private Shift $pagi;

    private Shift $siang;

    private User $admin;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        // Rabu.
        Carbon::setTestNow('2026-12-16 08:30:00');
        $this->seedRoles();
        $this->pagi = Shift::create(['nama_shift' => 'Shift Pagi', 'jam_mulai' => '06:00:00', 'jam_selesai' => '14:00:00', 'warna' => '#10b981', 'status_aktif' => true]);
        $this->siang = Shift::create(['nama_shift' => 'Shift Siang', 'jam_mulai' => '14:00:00', 'jam_selesai' => '22:00:00', 'warna' => '#f59e0b', 'status_aktif' => true]);
        $this->admin = $this->makeUser('Data Entry', ['nama_user' => 'Admin Data']);
        $this->operator = $this->makeUser('Operator', ['nama_user' => 'Budi Operator']);
        $this->actingAs($this->admin);
    }

    private function grup(array $atribut = []): JadwalRotasiShift
    {
        return JadwalRotasiShift::create($atribut + [
            'nama_jadwal' => 'Grup A',
            'interval_hari' => 2,
            'jumlah_hari_libur' => 1,
            'urutan_shift' => [$this->pagi->id_shift, $this->siang->id_shift],
            'tanggal_mulai' => '2026-12-16',
            'status_aktif' => true,
            'id_user_pembuat' => $this->admin->id_user,
        ]);
    }

    private function ikut(JadwalRotasiShift $grup, User $user, string $mulai = '2026-12-16'): AnggotaJadwalRotasi
    {
        return $grup->anggota()->create(['id_user' => $user->id_user, 'tanggal_mulai_rotasi' => $mulai, 'status_aktif' => true]);
    }

    private function isianShift(array $ubah = []): array
    {
        return $ubah + ['nama_shift' => 'Shift Malam', 'jam_mulai' => '22:00', 'jam_selesai' => '06:30', 'warna' => '#A16207', 'status_aktif' => '1'];
    }

    private function isianGrup(array $ubah = []): array
    {
        return $ubah + [
            'nama_jadwal' => 'Grup A',
            'interval_hari' => 6,
            'jumlah_hari_libur' => 2,
            'urutan_shift' => [$this->siang->id_shift, $this->pagi->id_shift],
            'tanggal_mulai' => '2026-12-16',
            'status_aktif' => '1',
        ];
    }

    public function test_shift_page_lists_shifts_and_opens_the_add_panel_from_the_old_address(): void
    {
        $this->grup();

        $this->get(route('master.shifts.index'))->assertOk()
            ->assertSee('2 shift aktif')->assertSee('06:00 sampai 14:00, 8 jam')->assertSee('1 grup')
            ->assertDontSee('data-langsung');
        $this->get(route('master.shifts.create'))->assertRedirect(route('master.shifts.index', ['tambah' => 1]));
        $this->get(route('master.shifts.index', ['tambah' => 1]))->assertSee('data-langsung');
    }

    public function test_shift_accepts_any_colour_and_rejects_bad_input(): void
    {
        $this->post(route('master.shifts.store'), $this->isianShift())->assertRedirect(route('master.shifts.index'));
        $malam = Shift::where('nama_shift', 'Shift Malam')->firstOrFail();
        $this->assertSame('#A16207', $malam->warna);
        $this->assertSame('8 jam 30 menit', $malam->lama());

        $this->post(route('master.shifts.store'), $this->isianShift(['jam_selesai' => '22:00', 'warna' => 'merah;x']))
            ->assertSessionHasErrors(['nama_shift', 'jam_selesai', 'warna']);
        $this->put(route('master.shifts.update', $malam), $this->isianShift(['warna' => '#10b981']))->assertSessionHasNoErrors();
        $this->assertSame('#10b981', $malam->fresh()->warna);
    }

    public function test_shift_used_by_a_group_cannot_be_removed_or_disabled(): void
    {
        $grup = $this->grup();
        $mati = $this->isianShift(['nama_shift' => 'Shift Pagi', 'status_aktif' => '0']);

        $this->delete(route('master.shifts.destroy', $this->pagi))->assertSessionHas('error', fn ($pesan) => str_contains($pesan, 'Grup A'));
        $this->put(route('master.shifts.update', $this->pagi), $mati)->assertSessionHasErrors('status_aktif');
        $this->assertTrue($this->pagi->fresh()->status_aktif);

        // Grup nonaktif tidak menahan penonaktifan, tetapi tetap menahan penghapusan.
        $grup->update(['status_aktif' => false]);
        $this->delete(route('master.shifts.destroy', $this->pagi))->assertSessionHas('error');
        $this->put(route('master.shifts.update', $this->pagi), $mati)->assertSessionHasNoErrors();
        $this->assertFalse($this->pagi->fresh()->status_aktif);
    }

    public function test_shift_with_check_in_history_is_kept(): void
    {
        $master = $this->makeMasterData();
        SesiShiftOperator::create([
            'id_user' => $this->operator->id_user,
            'id_shift' => $this->siang->id_shift,
            'id_mesin' => $master['mesinA']->id_mesin,
            'tanggal_shift' => '2026-12-15',
            'shift_mulai_at' => '2026-12-15 14:00:00',
            'shift_selesai_at' => '2026-12-15 22:00:00',
            'batas_check_out_at' => '2026-12-15 22:30:00',
            'check_in_at' => '2026-12-15 13:55:00',
            'status' => 'selesai',
        ]);

        $this->delete(route('master.shifts.destroy', $this->siang))->assertSessionHas('error', fn ($pesan) => str_contains($pesan, 'sudah pernah dipakai'));
        $this->assertModelExists($this->siang);
        $this->delete(route('master.shifts.destroy', $this->pagi))->assertSessionHas('success');
        $this->assertModelMissing($this->pagi);
        $this->get(route('master.shifts.index'))->assertSee('sudah pernah dipakai');
    }

    public function test_group_can_be_created_and_changed(): void
    {
        $this->get(route('master.shift-rotation.create'))->assertOk()->assertSee('Buat grup');
        $this->post(route('master.shift-rotation.store'), $this->isianGrup());
        $grup = JadwalRotasiShift::firstOrFail();
        $this->assertTrue($grup->status_aktif);
        $this->assertSame([$this->siang->id_shift, $this->pagi->id_shift], $grup->idShift());

        $this->get(route('master.shift-rotation.edit', $grup))->assertOk()->assertSee('Simpan jadwal');
        $this->put(route('master.shift-rotation.update', $grup), $this->isianGrup(['nama_jadwal' => 'Grup Baru', 'jumlah_hari_libur' => 0]))
            ->assertRedirect(route('master.shift-rotation.anggota', $grup));
        $this->assertSame(['Grup Baru', 0], [$grup->fresh()->nama_jadwal, $grup->fresh()->jumlah_hari_libur]);
        $this->assertSame(2, AuditLog::where('subject_id', $grup->id_jadwal_rotasi)->count());

        $this->pagi->update(['status_aktif' => false]);
        $this->put(route('master.shift-rotation.update', $grup), $this->isianGrup(['interval_hari' => 0]))
            ->assertSessionHasErrors(['urutan_shift.1', 'interval_hari']);
    }

    public function test_members_follow_the_group_from_their_own_start_date(): void
    {
        $grup = $this->grup(['tanggal_mulai' => '2026-12-14']);

        $this->post(route('master.shift-rotation.anggota.store', $grup), ['id_user' => [$this->operator->id_user], 'tanggal_mulai_rotasi' => '2026-12-18'])
            ->assertSessionHas('success');
        $anggota = $grup->anggota()->firstOrFail();
        $this->assertSame('2026-12-18', $anggota->tanggal_mulai_rotasi->toDateString());

        // Siklus grup: 14-15 pagi, 16 libur, 17-18 siang, 19 libur.
        $giliran = fn ($tanggal) => app(ShiftRotationService::class)->untukAnggota($anggota, Carbon::parse($tanggal));
        $this->assertNull($giliran('2026-12-17'));
        $this->assertTrue($giliran('2026-12-18')->is($this->siang));
        $this->assertSame('libur', $giliran('2026-12-19'));
        $this->assertTrue($giliran('2026-12-20')->is($this->pagi));

        $this->get(route('master.shift-rotation.anggota', $grup))->assertSee('Mulai 18 Des');
        $anggota->update(['tanggal_mulai_rotasi' => '2026-12-14']);
        $this->get(route('master.shift-rotation.anggota', $grup))->assertOk()
            ->assertSeeInOrder(['Hari ini', 'libur', 'Masuk Shift Siang mulai Kamis, 17 Desember.'])
            ->assertSee('<span class="u-abu">Libur</span>', false)->assertDontSee('Belum mulai');
    }

    public function test_person_can_only_be_in_one_active_group(): void
    {
        $a = $this->grup();
        $b = $this->grup(['nama_jadwal' => 'Grup B']);
        $this->ikut($a, $this->operator);
        $lain = $this->makeUser('Operator', ['nama_user' => 'Citra Operator']);
        $isi = ['id_user' => [$lain->id_user, $this->operator->id_user], 'tanggal_mulai_rotasi' => '2026-12-16'];

        $this->get(route('master.shift-rotation.anggota', $b))->assertSee('sudah di Grup A');
        $this->post(route('master.shift-rotation.anggota.store', $b), $isi)
            ->assertSessionHasErrors(['id_user' => 'Budi Operator sudah di Grup A. Keluarkan dulu dari grup itu.']);
        $this->assertSame(0, $b->anggota()->count());

        // Setelah Grup A nonaktif orangnya bebas, tetapi Grup A tidak bisa diaktifkan lagi selama ia di Grup B.
        $a->update(['status_aktif' => false]);
        $this->post(route('master.shift-rotation.anggota.store', $b), $isi)->assertSessionHasNoErrors();
        $this->put(route('master.shift-rotation.update', $a), $this->isianGrup())->assertSessionHasErrors('status_aktif');
        $this->assertFalse($a->fresh()->status_aktif);
    }

    public function test_index_names_the_state_of_each_group_and_operators_without_schedule(): void
    {
        $grup = $this->grup();
        // Hak akses gabungan tetap dikenali sebagai operator.
        $this->operator->role->update(['hak_akses' => 'operator|mesin.read']);

        $this->get(route('master.shift-rotation.index'))->assertOk()
            ->assertSee('1 operator belum punya jadwal')->assertSee('Belum ada anggota')
            ->assertSee('Libur mulai Jumat, 18 Desember.');

        $this->ikut($grup, $this->operator);
        $this->grup(['nama_jadwal' => 'Grup Nanti', 'tanggal_mulai' => '2026-12-20']);
        $this->grup(['nama_jadwal' => 'Grup Tetap', 'jumlah_hari_libur' => 0, 'urutan_shift' => [$this->pagi->id_shift]]);
        $this->siang->update(['status_aktif' => false]);
        $this->get(route('master.shift-rotation.index'))
            ->assertDontSee('belum punya jadwal')->assertSee('1 anggota')
            ->assertSee('Shift tetap sama setiap hari.')->assertSee('Ada shift yang nonaktif');
    }

    public function test_removing_members_and_groups(): void
    {
        $grup = $this->grup();
        $anggota = $this->ikut($grup, $this->operator);
        $lain = $this->grup(['nama_jadwal' => 'Grup B']);

        $this->delete(route('master.shift-rotation.anggota.destroy', [$lain, $anggota]))->assertNotFound();
        $this->delete(route('master.shift-rotation.anggota.destroy', [$grup, $anggota]))
            ->assertSessionHas('success', 'Budi Operator dikeluarkan dari Grup A.');
        $this->assertModelMissing($anggota);
        $this->delete(route('master.shift-rotation.destroy', $grup))->assertRedirect(route('master.shift-rotation.index'));
        $this->assertModelMissing($grup);
    }

    public function test_calendar_moves_between_weeks_and_finds_people(): void
    {
        $this->ikut($this->grup(), $this->operator);
        $url = fn (array $isi = []) => route('master.kalender-jadwal.index', $isi);

        $this->get($url())->assertOk()
            ->assertSee('16 Des sampai 22 Des 2026')
            ->assertSeeInOrder(['Yang masuk hari ini', 'Shift Pagi', 'Budi Operator', 'Shift Siang', 'Belum ada yang masuk di shift ini.']);
        $this->get($url(['tanggal' => '2026-12-18']))->assertSeeInOrder(['Yang masuk Jumat, 18 Desember', 'Tidak bekerja hari itu', 'Budi Operator']);
        $this->get($url(['mulai' => '2026-12-09']))->assertSee('9 Des sampai 15 Des 2026')->assertSee('Belum');
        $this->get($url(['search' => 'budi']))->assertSee('Budi Operator')->assertDontSee('Yang masuk');
        $this->get($url(['search' => 'tidak ada']))->assertSee('Tidak ada yang cocok');
        $this->get($url(['mulai' => 'ngawur', 'tanggal' => '2020-01-01']))->assertOk()->assertSee('Yang masuk hari ini');
    }

    public function test_only_roles_with_access_can_open_the_pages(): void
    {
        $grup = $this->grup();
        $this->actingAs($this->operator);

        foreach (['master.shifts.index', 'master.shift-rotation.index', 'master.shift-rotation.create', 'master.kalender-jadwal.index'] as $rute) {
            $this->get(route($rute))->assertForbidden();
        }
        $this->get(route('master.shift-rotation.anggota', $grup))->assertForbidden();
        $this->put(route('master.shift-rotation.update', $grup), $this->isianGrup())->assertForbidden();
    }
}
