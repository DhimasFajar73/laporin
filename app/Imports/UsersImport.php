<?php

namespace App\Imports;

use App\Models\ImportUserTertunda;
use App\Models\User;
use App\Support\ImporUser;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Throwable;

/**
 * Baris yang benar langsung menjadi user. Baris yang gagal disimpan di
 * ImportUserTertunda supaya bisa dilengkapi tanpa import ulang.
 */
class UsersImport implements ToCollection, WithHeadingRow
{
    public int $inserted = 0;

    public int $updated = 0;

    public int $failed = 0;

    private ImporUser $impor;

    public function __construct(private User $pengimpor, private string $namaFile)
    {
        $this->impor = new ImporUser();
        $this->namaFile = Str::limit($namaFile, 180, '');
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $data = $this->impor->rapikan($row);

            if (implode('', $data) === '') {
                continue;
            }

            // Baris pertama Excel berisi judul kolom.
            $this->proses($data, $index + 2);
        }
    }

    private function proses(array $data, int $nomorBaris): void
    {
        if ($this->impor->periksa($data) === []) {
            try {
                $this->impor->simpan($data, $this->pengimpor->id_user) ? $this->inserted++ : $this->updated++;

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
