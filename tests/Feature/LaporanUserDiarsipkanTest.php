<?php

namespace Tests\Feature;

use App\Models\LaporanKerusakan;
use App\Models\PengalihanTeknisi;
use App\Models\RiwayatPerbaikan;
use App\Models\VerifikasiLaporan;
use App\Notifications\LaporanStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\BuildsLaporinData;
use Tests\TestCase;

/** Laporan lama tetap menyebut orangnya walau akunnya sudah masuk arsip. */
class LaporanUserDiarsipkanTest extends TestCase
{
    use BuildsLaporinData;
    use RefreshDatabase;

    private array $data;

    private LaporanKerusakan $laporan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->data = $this->makeMasterData();

        $pelapor = $this->makeUser('Operator', ['nama_user' => 'Pelapor Lama']);
        $leader = $this->makeUser('Leader Area', ['nama_user' => 'Leader Lama']);
        $teknisiLama = $this->makeUser('Teknisi', ['nama_user' => 'Teknisi Pertama']);
        $teknisi = $this->makeUser('Teknisi', ['nama_user' => 'Teknisi Kedua']);

        $this->laporan = $this->makeReport($pelapor, $this->data['mesinA'], [
            'status_laporan' => 'selesai',
            'id_teknisi_aktif' => $teknisi->id_user,
        ]);

        $id = $this->laporan->id_laporan_kerusakan;

        VerifikasiLaporan::create([
            'id_laporan_kerusakan' => $id,
            'id_leader' => $leader->id_user,
            'jenis_verifikasi' => 'verifikasi_awal',
            'hasil_verifikasi' => 'disetujui',
        ]);
        RiwayatPerbaikan::create([
            'id_laporan_kerusakan' => $id,
            'id_user' => $teknisi->id_user,
            'status_pekerjaan' => 'selesai',
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now(),
        ]);
        PengalihanTeknisi::create([
            'id_laporan_kerusakan' => $id,
            'id_teknisi_lama' => $teknisiLama->id_user,
            'id_teknisi_baru' => $teknisi->id_user,
            'id_leader' => $leader->id_user,
            'alasan' => 'Berhalangan',
        ]);

        foreach ([$pelapor, $leader, $teknisiLama, $teknisi] as $user) {
            $user->update(['status_aktif' => false]);
            $user->delete();
        }
    }

    public function test_detail_laporan_tetap_menyebut_pelapor_teknisi_dan_leader(): void
    {
        $this->actingAs($this->makeUser('CEO'))
            ->get(route('laporan.show', $this->laporan))
            ->assertOk()
            ->assertSee('Pelapor Lama')
            ->assertSee('Leader Lama')
            ->assertSee('Teknisi dialihkan ke Teknisi Kedua');
    }

    public function test_daftar_dan_pencarian_leader_menemukan_nama_yang_diarsipkan(): void
    {
        $leader = $this->makeUser('Leader Area');
        $this->placeLeader($leader, $this->data['lineA']->id_line_produksi);
        $this->laporan->update(['status_laporan' => 'menunggu_verifikasi_leader']);

        $this->actingAs($leader)
            ->get(route('leader.laporan.index', ['search' => 'Pelapor Lama']))
            ->assertOk()
            ->assertSee($this->laporan->nomor_tiket);
    }

    public function test_excel_dan_pdf_tetap_menyebut_pelapor(): void
    {
        $this->actingAs($this->makeUser('CEO'));

        $berkas = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($berkas, $this->get(route('ceo.laporan.export.excel'))->assertOk()->streamedContent());

        try {
            $this->assertSame('Pelapor Lama', IOFactory::createReader('Xlsx')->load($berkas)->getActiveSheet()->getCell('D6')->getValue());
        } finally {
            unlink($berkas);
        }

        $isiPdf = null;
        View::composer('ceo.laporan.pdf', function ($view) use (&$isiPdf) {
            $isiPdf = $view->getData()['laporan']->first()->user?->nama_user;
        });
        $this->get(route('ceo.laporan.export.pdf'))->assertOk();
        $this->assertSame('Pelapor Lama', $isiPdf);
    }

    public function test_pelapor_yang_diarsipkan_tidak_dikabari(): void
    {
        Notification::fake();

        $leader = $this->makeUser('Leader Area');
        $this->placeLeader($leader, $this->data['lineA']->id_line_produksi);
        $this->laporan->update(['status_laporan' => 'menunggu_verifikasi_leader']);

        $this->actingAs($leader);
        $this->post(route('leader.laporan.verify', $this->laporan), [
            'hasil_verifikasi' => 'disetujui',
            'tingkat_urgensi' => 'sedang',
        ])->assertSessionHasNoErrors();

        $this->assertSame('disetujui_leader', $this->laporan->fresh()->status_laporan);
        Notification::assertNotSentTo($this->laporan->fresh()->user()->withTrashed()->first(), LaporanStatusNotification::class);
    }
}
