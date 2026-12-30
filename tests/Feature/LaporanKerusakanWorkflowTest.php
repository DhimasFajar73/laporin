<?php

namespace Tests\Feature;

use App\Models\Gedung;
use App\Models\LampiranLaporan;
use App\Models\LaporanKerusakan;
use App\Models\Mesin;
use App\Models\User;
use App\Models\WhatsAppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

class LaporanKerusakanWorkflowTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    protected array $master;

    protected User $operator;

    protected User $leader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->master = $this->makeMasterData();

        $this->operator = $this->makeUser('Operator');
        $this->leader = $this->makeUser('Leader Area');

        $this->placeOperator($this->operator, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
        $this->placeLeader($this->leader, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_operator_can_create_report_with_product_and_uploads(): void
    {
        $response = $this->actingAs($this->operator)->post(route('laporan.store'), [
            'id_mesin' => $this->master['mesinA']->id_mesin,
            'produk' => 'Poros Engkol',
            'deskripsi_kerusakan' => 'Mesin mengeluarkan suara kasar saat beroperasi.',
            'tingkat_urgensi' => 'tinggi',
            'lampiran' => [
                UploadedFile::fake()->create('foto.jpg', 120, 'image/jpeg'),
                UploadedFile::fake()->create('laporan.pdf', 80, 'application/pdf'),
            ],
        ]);

        $response->assertRedirect(route('laporan.index'));
        $response->assertSessionHas('success');

        $laporan = LaporanKerusakan::with('lampiran')->firstOrFail();

        $this->assertSame($this->operator->id_user, $laporan->id_user);
        $this->assertSame($this->master['mesinA']->id_mesin, $laporan->id_mesin);
        $this->assertSame($this->master['lineA']->id_line_produksi, $laporan->id_line_produksi);
        $this->assertSame('Poros Engkol', $laporan->produk);
        $this->assertSame('menunggu_verifikasi_leader', $laporan->status_laporan);
        $this->assertCount(2, $laporan->lampiran);

        foreach ($laporan->lampiran as $lampiran) {
            $this->assertStringStartsWith('laporan/kerusakan/', $lampiran->file_path);
            Storage::disk('local')->assertExists($lampiran->file_path);
        }

        // Notifikasi database untuk leader pada line terkait.
        $this->assertSame(1, $this->leader->notifications()->count());
        $this->assertStringContainsString($laporan->nomor_tiket, (string) $this->leader->notifications()->first()->data['pesan']);

        // WhatsApp tidak dikonfigurasi pada test env: tidak ada baris/log pengiriman.
        $this->assertSame(0, WhatsAppNotification::count());
    }

    public function test_report_validation_rejects_invalid_uploads_and_accepts_optional_product(): void
    {
        $endpoint = route('laporan.store');

        $base = [
            'id_mesin' => $this->master['mesinA']->id_mesin,
            'deskripsi_kerusakan' => 'Deskripsi kerusakan yang cukup panjang.',
            'tingkat_urgensi' => 'sedang',
        ];

        $tooMany = [];
        for ($i = 0; $i < 11; $i++) {
            $tooMany[] = UploadedFile::fake()->create("foto{$i}.jpg", 10, 'image/jpeg');
        }

        $this->actingAs($this->operator)
            ->from(route('laporan.create'))
            ->post($endpoint, $base + [
                'produk' => 'Produk A',
                'lampiran' => $tooMany,
            ])
            ->assertSessionHasErrors('lampiran');

        $this->actingAs($this->operator)
            ->from(route('laporan.create'))
            ->post($endpoint, $base + [
                'produk' => 'Produk A',
                'lampiran' => [UploadedFile::fake()->create('besar.jpg', 6000, 'image/jpeg')],
            ])
            ->assertSessionHasErrors('lampiran.0');

        $this->actingAs($this->operator)
            ->from(route('laporan.create'))
            ->post($endpoint, $base + [
                'produk' => 'Produk A',
                'lampiran' => [UploadedFile::fake()->create('script.exe', 10, 'application/x-msdownload')],
            ])
            ->assertSessionHasErrors('lampiran.0');

        $this->assertSame(0, LaporanKerusakan::count());
    }

    public function test_product_field_is_optional_on_create_detail_and_resubmission(): void
    {
        // Create tanpa produk sama sekali.
        $this->actingAs($this->operator)
            ->post(route('laporan.store'), [
                'id_mesin' => $this->master['mesinA']->id_mesin,
                'deskripsi_kerusakan' => 'Laporan tanpa produk yang sedang diproduksi.',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertRedirect(route('laporan.index'))
            ->assertSessionHas('success');

        $laporan = LaporanKerusakan::firstOrFail();
        $this->assertNull($laporan->produk);

        $this->actingAs($this->operator)
            ->get(route('laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Produk')
            ->assertSee('-');

        // Produk kosong saat resubmission disimpan sebagai null.
        $laporan->update(['status_laporan' => 'ditolak_leader']);

        $this->actingAs($this->operator)
            ->put(route('laporan.update', $laporan), [
                'id_mesin' => $this->master['mesinA']->id_mesin,
                'produk' => '',
                'deskripsi_kerusakan' => 'Deskripsi kerusakan yang sudah direvisi.',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertRedirect(route('laporan.index'))
            ->assertSessionHas('success');

        $this->assertNull($laporan->fresh()->produk);
        $this->assertSame('menunggu_verifikasi_leader', $laporan->fresh()->status_laporan);

        // Create dengan produk tetap menyimpan nilainya.
        $this->placeOperator($this->operator, $this->master['lineB']->id_line_produksi, $this->master['shift']->id_shift);

        $this->actingAs($this->operator)
            ->post(route('laporan.store'), [
                'id_mesin' => $this->master['mesinB']->id_mesin,
                'produk' => 'Kemasan Sachet 20g',
                'deskripsi_kerusakan' => 'Laporan dengan produk terisi.',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertRedirect(route('laporan.index'));

        $this->assertSame('Kemasan Sachet 20g', LaporanKerusakan::where('id_mesin', $this->master['mesinB']->id_mesin)->firstOrFail()->produk);
    }

    public function test_operator_cannot_report_machine_outside_accessible_line(): void
    {
        $this->actingAs($this->operator)
            ->post(route('laporan.store'), [
                'id_mesin' => $this->master['mesinC']->id_mesin,
                'produk' => 'Produk X',
                'deskripsi_kerusakan' => 'Mesin di line yang tidak dapat diakses.',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertForbidden();

        $this->assertSame(0, LaporanKerusakan::count());
    }

    public function test_form_scopes_machines_and_marks_active_machines(): void
    {
        $activeReport = $this->makeReport($this->operator, $this->master['mesinA']);
        $this->operator->operatorLines()->delete();
        $this->placeOperator($this->operator, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);
        $this->placeOperator($this->operator, $this->master['lineB']->id_line_produksi, $this->master['shift']->id_shift);

        $response = $this->actingAs($this->operator)->get(route('laporan.create', [
            'gedung' => $this->master['gedungA']->id_gedung,
        ]));

        $response->assertOk();
        $response->assertViewHas('activeMachineIds', function ($ids) {
            return in_array($this->master['mesinA']->id_mesin, $ids, true)
                && !in_array($this->master['mesinC']->id_mesin, $ids, true);
        });
        $response->assertViewHas('mesin', function ($mesin) {
            $names = $mesin->pluck('nama_mesin')->all();

            return in_array('Mesin Bubut A', $names, true)
                && in_array('Mesin Frais B', $names, true)
                && !in_array('Mesin CNC C', $names, true);
        });
        $response->assertViewHas('gedungs', function ($gedungs) {
            return $gedungs->pluck('id_gedung')->all() === [$this->master['gedungA']->id_gedung];
        });
        $response->assertSee('Masih ada laporan aktif', false);
    }

    public function test_machine_with_active_report_cannot_have_a_new_report(): void
    {
        $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'sedang_diperbaiki',
        ]);

        $this->actingAs($this->operator)
            ->from(route('laporan.create'))
            ->post(route('laporan.store'), [
                'id_mesin' => $this->master['mesinA']->id_mesin,
                'produk' => 'Produk Baru',
                'deskripsi_kerusakan' => 'Laporan kedua untuk mesin yang sama.',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertSessionHasErrors('id_mesin');

        $this->assertSame(1, LaporanKerusakan::count());

        // Setelah laporan sebelumnya selesai, mesin dapat dilaporkan lagi.
        LaporanKerusakan::query()->update(['status_laporan' => 'selesai']);

        $this->actingAs($this->operator)
            ->post(route('laporan.store'), [
                'id_mesin' => $this->master['mesinA']->id_mesin,
                'produk' => 'Produk Baru',
                'deskripsi_kerusakan' => 'Laporan baru setelah laporan lama selesai.',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertRedirect(route('laporan.index'));

        $this->assertSame(2, LaporanKerusakan::count());
    }

    public function test_rejected_report_can_be_resubmitted_preserving_ticket_and_history(): void
    {
        $originalTime = now()->subHours(5)->startOfSecond();

        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'produk' => 'Produk Lama',
            'status_laporan' => 'ditolak_leader',
            'tanggal_lapor' => $originalTime,
        ]);

        DB::table('verifikasi_laporan')->insert([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'id_leader' => $this->leader->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'ditolak',
            'catatan_verifikasi' => 'Lengkapi data produk.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Storage::disk('public')->put('laporan/kerusakan/lama-1.jpg', 'old-1');
        Storage::disk('public')->put('laporan/kerusakan/lama-2.jpg', 'old-2');

        $oldOne = LampiranLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'jenis' => 'kerusakan',
            'file_path' => 'laporan/kerusakan/lama-1.jpg',
            'file_type' => 'image/jpeg',
            'diunggah_oleh' => $this->operator->id_user,
        ]);

        $oldTwo = LampiranLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'jenis' => 'kerusakan',
            'file_path' => 'laporan/kerusakan/lama-2.jpg',
            'file_type' => 'image/jpeg',
            'diunggah_oleh' => $this->operator->id_user,
        ]);

        $oldTicket = $laporan->nomor_tiket;
        $oldDate = $laporan->tanggal_lapor->toDateTimeString();

        $this->actingAs($this->operator)
            ->get(route('laporan.edit', $laporan))
            ->assertOk()
            ->assertSee('Produk Lama')
            ->assertSee('Lampiran Tersimpan');

        $response = $this->actingAs($this->operator)->put(route('laporan.update', $laporan), [
            'id_mesin' => $this->master['mesinA']->id_mesin,
            'produk' => 'Produk Revisi',
            'deskripsi_kerusakan' => 'Deskripsi kerusakan yang sudah direvisi lengkap.',
            'tingkat_urgensi' => 'kritis',
            'lampiran_hapus' => [$oldOne->id_lampiran],
            'lampiran' => [UploadedFile::fake()->create('baru.jpg', 50, 'image/jpeg')],
        ]);

        $response->assertRedirect(route('laporan.index'));

        $fresh = $laporan->fresh(['lampiran']);
        $this->assertSame($oldTicket, $fresh->nomor_tiket);
        $this->assertSame($oldDate, $fresh->tanggal_lapor->toDateTimeString());
        $this->assertSame('Produk Revisi', $fresh->produk);
        $this->assertSame('kritis', $fresh->tingkat_urgensi);
        $this->assertSame('menunggu_verifikasi_leader', $fresh->status_laporan);
        $this->assertDatabaseHas('verifikasi_laporan', [
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'hasil_verifikasi' => 'ditolak',
        ]);

        $paths = $fresh->lampiran->pluck('file_path')->all();
        $this->assertCount(2, $paths);
        $this->assertContains('laporan/kerusakan/lama-2.jpg', $paths);
        $this->assertNotContains('laporan/kerusakan/lama-1.jpg', $paths);

        Storage::disk('public')->assertMissing('laporan/kerusakan/lama-1.jpg');
        Storage::disk('public')->assertExists('laporan/kerusakan/lama-2.jpg');
        Storage::disk('public')->assertExists($oldTwo->fresh()->file_path);
        $newPath = collect($paths)->first(fn ($path) => $path !== 'laporan/kerusakan/lama-2.jpg');
        Storage::disk('local')->assertExists($newPath);

        // Leader menerima notifikasi revisi (bukan notifikasi created).
        $this->assertSame(1, $this->leader->notifications()->count());
        $this->assertStringContainsString('revisi', strtolower((string) $this->leader->notifications()->first()->data['pesan']));
    }

    public function test_resubmission_limits_total_attachments_to_ten(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'ditolak_leader',
        ]);

        for ($i = 0; $i < 10; $i++) {
            LampiranLaporan::create([
                'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
                'jenis' => 'kerusakan',
                'file_path' => "laporan/kerusakan/old-{$i}.jpg",
                'file_type' => 'image/jpeg',
                'diunggah_oleh' => $this->operator->id_user,
            ]);
        }

        $this->actingAs($this->operator)
            ->from(route('laporan.edit', $laporan))
            ->put(route('laporan.update', $laporan), [
                'id_mesin' => $this->master['mesinA']->id_mesin,
                'produk' => 'Produk Revisi',
                'deskripsi_kerusakan' => 'Deskripsi kerusakan yang sudah direvisi.',
                'tingkat_urgensi' => 'sedang',
                'lampiran' => [UploadedFile::fake()->create('baru.jpg', 50, 'image/jpeg')],
            ])
            ->assertSessionHasErrors('lampiran');

        $this->assertSame(10, $laporan->lampiran()->count());
    }

    public function test_update_rejects_machine_with_other_active_report(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'ditolak_leader',
        ]);
        $this->placeOperator($this->operator, $this->master['lineB']->id_line_produksi, $this->master['shift']->id_shift);
        $this->makeReport($this->leader, $this->master['mesinB'], [
            'status_laporan' => 'dalam_pengecekan',
        ]);

        $this->actingAs($this->operator)
            ->from(route('laporan.edit', $laporan))
            ->put(route('laporan.update', $laporan), [
                'id_mesin' => $this->master['mesinB']->id_mesin,
                'produk' => 'Produk Revisi',
                'deskripsi_kerusakan' => 'Pindah ke mesin yang masih memiliki laporan aktif.',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertSessionHasErrors('id_mesin');

        $this->assertSame($this->master['mesinA']->id_mesin, $laporan->fresh()->id_mesin);
    }

    public function test_only_owner_can_edit_rejected_report(): void
    {
        $otherOperator = $this->makeUser('Operator');
        $this->placeOperator($otherOperator, $this->master['lineA']->id_line_produksi, $this->master['shift']->id_shift);

        $laporan = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'ditolak_leader',
        ]);

        $this->actingAs($otherOperator)
            ->get(route('laporan.edit', $laporan))
            ->assertForbidden();

        $this->actingAs($otherOperator)
            ->put(route('laporan.update', $laporan), [
                'id_mesin' => $this->master['mesinA']->id_mesin,
                'produk' => 'Diubah orang lain',
                'deskripsi_kerusakan' => 'Tidak boleh mengubah laporan milik orang lain.',
                'tingkat_urgensi' => 'sedang',
            ])
            ->assertForbidden();

        $this->assertSame('Produk Uji', $laporan->fresh()->produk);
    }

    public function test_show_and_attachment_are_scoped_to_authorized_roles(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        Storage::disk('public')->put('laporan/kerusakan/bukti.jpg', 'content');
        $lampiran = LampiranLaporan::create([
            'id_laporan_kerusakan' => $laporan->id_laporan_kerusakan,
            'jenis' => 'kerusakan',
            'file_path' => 'laporan/kerusakan/bukti.jpg',
            'file_type' => 'image/jpeg',
            'diunggah_oleh' => $this->operator->id_user,
        ]);

        $this->actingAs($this->operator)
            ->get(route('laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Produk Uji');

        $this->actingAs($this->operator)
            ->get(route('laporan.lampiran', [$laporan, $lampiran]))
            ->assertOk();

        $this->actingAs($this->leader)
            ->get(route('laporan.show', $laporan))
            ->assertOk();

        $otherOperator = $this->makeUser('Operator');
        $this->actingAs($otherOperator)
            ->get(route('laporan.show', $laporan))
            ->assertForbidden();

        $this->actingAs($otherOperator)
            ->get(route('laporan.lampiran', [$laporan, $lampiran]))
            ->assertForbidden();

        // Lampiran harus milik laporan yang sedang diakses.
        $otherReport = $this->makeReport($this->operator, $this->master['mesinB']);
        $this->actingAs($this->operator)
            ->get(route('laporan.lampiran', [$otherReport, $lampiran]))
            ->assertNotFound();
    }

    public function test_leader_initial_queue_is_cross_line_while_technician_and_non_queue_leader_access_stay_scoped(): void
    {
        $laporan = $this->makeReport($this->operator, $this->master['mesinA']);

        $leaderLineB = $this->makeUser('Leader Area');
        $this->placeLeader($leaderLineB, $this->master['lineB']->id_line_produksi, $this->master['shift']->id_shift);

        $teknisiLineB = $this->makeUser('Teknisi');
        $this->placeTeknisi($teknisiLineB, $this->master['lineB']->id_line_produksi, $this->master['shift']->id_shift);

        // Laporan pada antrean verifikasi awal boleh dibuka Leader dari line lain.
        $this->actingAs($leaderLineB)
            ->get(route('laporan.show', $laporan))
            ->assertOk();

        $this->actingAs($teknisiLineB)
            ->get(route('teknisi.laporan.show', $laporan))
            ->assertForbidden();

        // Di luar antrean verifikasi awal tanpa riwayat verifikasi, Leader
        // dari line lain tetap ditolak.
        $inProgress = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'dalam_pengecekan',
        ]);

        $this->actingAs($leaderLineB)
            ->get(route('laporan.show', $inProgress))
            ->assertForbidden();

        // Riwayat verifikasi berdasarkan id_leader membuka akses detail lintas line.
        DB::table('verifikasi_laporan')->insert([
            'id_laporan_kerusakan' => $inProgress->id_laporan_kerusakan,
            'id_leader' => $leaderLineB->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($leaderLineB)
            ->get(route('laporan.show', $inProgress))
            ->assertOk();

        // Penempatan aktif tetap berlaku untuk laporan non-antrean pada line sendiri.
        $ownLineReport = $this->makeReport($this->operator, $this->master['mesinB'], [
            'status_laporan' => 'dalam_pengecekan',
        ]);

        $this->actingAs($leaderLineB)
            ->get(route('laporan.show', $ownLineReport))
            ->assertOk();

        // Teknisi yang ditugaskan tetap dapat melihat meski penempatannya berbeda.
        $assigned = $this->makeReport($this->operator, $this->master['mesinA'], [
            'status_laporan' => 'dalam_pengecekan',
            'id_teknisi_aktif' => $teknisiLineB->id_user,
        ]);

        $this->actingAs($teknisiLineB)
            ->get(route('laporan.show', $assigned))
            ->assertOk();
    }
}
