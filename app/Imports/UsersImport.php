<?php

namespace App\Imports;

use App\Models\ImportUserTertunda;
use App\Models\User;
use App\Support\ImporUser;
use App\Support\NikGenerator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Throwable;

/**
 * Baris yang benar langsung menjadi user. Baris yang gagal disimpan di
 * ImportUserTertunda supaya bisa dilengkapi tanpa import ulang.
 */
class UsersImport implements ToCollection
{
    public int $inserted = 0;

    public int $updated = 0;

    public int $failed = 0;

    private ImporUser $impor;

    /** @var list<array{no: int, data: array<string, string>}> */
    private array $baris = [];

    public function __construct(private User $pengimpor, private string $namaFile)
    {
        $this->impor = new ImporUser();
        $this->namaFile = Str::limit($namaFile, 180, '');
    }

    public function collection(Collection $rows): void
    {
        $judul = fn ($baris) => $baris->map(fn ($sel) => Str::slug((string) $sel, '_'));
        $dikenal = array_keys(ImporUser::KOLOM);

        // Hasil export punya kepala di atas tabel, jadi judul kolom tidak selalu di baris pertama.
        $letak = $rows->take(6)->search(fn ($baris) => $judul($baris)->intersect($dikenal)->count() >= 2) ?: 0;
        $kunci = $judul($rows->get($letak, new Collection()));

        foreach ($rows->slice($letak + 1) as $index => $row) {
            $data = $this->impor->rapikan($kunci->combine($row));

            if (implode('', $data) !== '') {
                $this->baris[] = ['no' => $index + 1, 'data' => $data];
            }
        }
    }

    /**
     * Dipanggil setelah berkas selesai dibaca. Semua password diacak dulu, baru
     * satu berkas disimpan sekaligus, jadi giliran orang lain hanya tertahan sebentar.
     */
    public function simpan(): void
    {
        $siap = [];
        $nikDiBerkas = [];

        foreach ($this->baris as $i => ['data' => $data]) {
            // NIK yang berulang di berkas bergantung pada baris sebelumnya, jadi disiapkan saat disimpan.
            $berulang = $data['nik'] !== '' && isset($nikDiBerkas[$data['nik']]);
            $nikDiBerkas[$data['nik']] = true;

            if (!$berulang && $this->impor->periksa($data) === []) {
                $siap[$i] = $this->impor->siapkan($data);
            }
        }

        NikGenerator::bergiliran(function () use ($siap) {
            foreach ($this->baris as $i => ['no' => $no, 'data' => $data]) {
                $this->proses($data, $no, $siap[$i] ?? null);
            }
        });
    }

    private function proses(array $data, int $nomorBaris, ?array $siap): void
    {
        if ($this->impor->periksa($data) === []) {
            try {
                $this->impor->simpan($data, $this->pengimpor->id_user, $siap) ? $this->inserted++ : $this->updated++;

                return;
            } catch (Throwable $e) {
                Log::error('Gagal menyimpan user dari import.', ['baris' => $nomorBaris, 'message' => $e->getMessage()]);
            }
        }

        $this->failed++;

        // File yang sama diimpor lagi: baris lama diganti, tidak menumpuk.
        ImportUserTertunda::updateOrCreate(
            ['created_by' => $this->pengimpor->id_user, 'nama_file' => $this->namaFile, 'nomor_baris' => $nomorBaris],
            ['data' => $data]
        );
    }
}
