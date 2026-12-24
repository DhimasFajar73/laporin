<?php

namespace App\Support;

use App\Models\PengaturanNik;
use App\Models\Role;
use App\Models\TemporaryUserPassword;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Satu baris user dari Excel: dirapikan, diperiksa, lalu disimpan.
 * Dipakai saat import dan saat melengkapi baris yang gagal.
 *
 * Aturan:
 * - Nama wajib. Role wajib untuk user baru; kosong pada user lama berarti tetap.
 * - NIK kosong, sama dengan awalan, atau "EPE" dibuatkan nomor otomatis.
 * - Password kosong pada user baru dibuatkan password sementara.
 * - Kolom opsional yang kosong tidak menghapus data user lama.
 */
class ImporUser
{
    /** Kunci kolom => [judul di Excel, keterangan]. Urutannya dipakai di panduan. */
    public const KOLOM = [
        'nama_user' => ['Nama User', 'Nama lengkap. Judul "Nama" juga dikenali.'],
        'role' => ['Role', 'Sama dengan nama role yang terdaftar. Boleh kosong untuk user lama.'],
        'nik' => ['NIK', 'Kosongkan supaya dibuat otomatis. Isi NIK yang sudah terdaftar untuk memperbarui user lama.'],
        'password' => ['Password', 'Minimal 8 karakter. Kosong pada user baru: sistem membuat password sementara. Kosong pada user lama: password tidak berubah.'],
        'wajib_ganti_password' => ['Wajib Ganti Password', 'Ya atau Tidak.'],
        'email' => ['Email', 'Kosong pada user lama tidak menghapus isinya.'],
        'nomor_telepon' => ['Nomor Telepon', 'Contoh: 081234567890.'],
        'tanggal_lahir' => ['Tanggal Lahir', 'Contoh: 1998-10-11.'],
        'kota_lahir' => ['Kota Lahir', 'Contoh: Batam.'],
        'tanggal_join' => ['Tanggal Join', 'Contoh: 2026-10-11.'],
        'tanggal_berakhir_join' => ['Tanggal Keluar', 'Tidak boleh sebelum Tanggal Join. Judul "Tanggal Berakhir Join" juga dikenali.'],
        'status' => ['Status', 'Aktif atau Nonaktif. Kosong berarti Aktif untuk user baru.'],
        'alasan_nonaktif' => ['Alasan Nonaktif', 'Wajib kalau statusnya Nonaktif.'],
    ];

    public const KOLOM_TANGGAL = ['tanggal_lahir', 'tanggal_join', 'tanggal_berakhir_join'];

    private const JUDUL_LAIN = [
        'nama' => 'nama_user',
        'tanggal_keluar' => 'tanggal_berakhir_join',
    ];

    private const PANJANG = [
        'nik' => ['NIK', 20],
        'nama_user' => ['Nama', 120],
        'email' => ['Email', 150],
        'nomor_telepon' => ['Nomor telepon', 30],
        'kota_lahir' => ['Kota lahir', 50],
        'alasan_nonaktif' => ['Alasan nonaktif', 500],
    ];

    private const YA = ['aktif', 'active', '1', 'true', 'yes', 'ya', 'on'];

    private const TIDAK = ['nonaktif', 'non aktif', 'inactive', '0', 'false', 'no', 'tidak', 'off'];

    private ?Collection $roles = null;

    /** Semua kolom sebagai teks, dengan judul lain disamakan dan tanggal menjadi Y-m-d. */
    public function rapikan(iterable $baris): array
    {
        $baris = collect($baris)->map(fn ($nilai) => $this->teks($nilai));

        foreach (self::JUDUL_LAIN as $lain => $kunci) {
            if (($baris[$kunci] ?? '') === '') {
                $baris[$kunci] = $baris[$lain] ?? '';
            }
        }

        $data = [];

        foreach (array_keys(self::KOLOM) as $kunci) {
            $data[$kunci] = $baris[$kunci] ?? '';
        }

        foreach (self::KOLOM_TANGGAL as $kunci) {
            try {
                $data[$kunci] = $this->tanggal($data[$kunci])?->toDateString() ?? '';
            } catch (InvalidArgumentException) {
                // Biarkan apa adanya; periksa() yang melaporkan salahnya.
            }
        }

        $data['nik'] = mb_strtoupper($data['nik']);
        $data['email'] = mb_strtolower($data['email']);

        return $data;
    }

    /** Kunci kolom => pesan. Kosong berarti baris siap disimpan. */
    public function periksa(array $data): array
    {
        $galat = [];
        $user = $this->userLama($data);

        foreach (self::PANJANG as $kunci => [$label, $maksimal]) {
            if (mb_strlen($data[$kunci]) > $maksimal) {
                $galat[$kunci] = "{$label} maksimal {$maksimal} karakter.";
            }
        }

        if ($data['nama_user'] === '') {
            $galat['nama_user'] = 'Nama kosong.';
        }

        if ($data['role'] !== '') {
            if (!$this->role($data['role'])) {
                $galat['role'] = 'Role "' . Str::limit($data['role'], 40) . '" tidak terdaftar.';
            }
        } elseif (!$user) {
            $galat['role'] = 'Role kosong.';
        }

        if ($data['email'] !== '' && !isset($galat['email'])) {
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $galat['email'] = 'Format email tidak valid.';
            } elseif ($this->emailTerpakai($data['email'], $user)) {
                $galat['email'] = 'Email sudah dipakai user lain.';
            }
        }

        if ($data['password'] !== '' && mb_strlen($data['password']) < 8) {
            $galat['password'] = 'Password minimal 8 karakter.';
        }

        $tanggal = [];

        foreach (self::KOLOM_TANGGAL as $kunci) {
            try {
                $tanggal[$kunci] = $this->tanggal($data[$kunci]);
            } catch (InvalidArgumentException $e) {
                $galat[$kunci] = $e->getMessage();
            }
        }

        if (
            isset($tanggal['tanggal_join'], $tanggal['tanggal_berakhir_join'])
            && $tanggal['tanggal_berakhir_join']->lt($tanggal['tanggal_join'])
        ) {
            $galat['tanggal_berakhir_join'] = 'Tanggal keluar tidak boleh sebelum tanggal masuk.';
        }

        foreach (['status' => 'Isi Aktif atau Nonaktif.', 'wajib_ganti_password' => 'Isi Ya atau Tidak.'] as $kunci => $pesan) {
            try {
                $this->pilihan($data[$kunci]);
            } catch (InvalidArgumentException) {
                $galat[$kunci] = $pesan;
            }
        }

        if (
            !isset($galat['status'])
            && $this->pilihan($data['status']) === false
            && $data['alasan_nonaktif'] === ''
            && blank($user?->alasan_nonaktif)
        ) {
            $galat['alasan_nonaktif'] = 'Alasan nonaktif kosong.';
        }

        return $galat;
    }

    /**
     * Simpan baris yang sudah lolos periksa(). Password sementara ikut dalam
     * transaksi yang sama supaya tidak ada akun yang passwordnya hilang.
     *
     * @return bool true untuk user baru, false untuk user lama yang diperbarui
     */
    public function simpan(array $data, int $dibuatOleh): bool
    {
        return DB::transaction(function () use ($data, $dibuatOleh) {
            $user = $this->userLama($data);
            $baru = !$user;
            $sebelum = $user ? $this->snapshot($user) : null;
            $sementara = null;

            if ($baru) {
                $user = new User();
                $user->nik = $this->nikOtomatis($data['nik']) ? NikGenerator::next() : $data['nik'];
                $sementara = $data['password'] === '' ? $this->passwordSementara() : null;
            }

            $wajibGanti = $this->pilihan($data['wajib_ganti_password']);

            if ($sementara !== null) {
                $user->password = $sementara;
                $user->wajib_ganti_password = true;
            } elseif ($data['password'] !== '') {
                $user->password = $data['password'];
                // Password baru untuk user lama wajib diganti, kecuali Excel menyebut Tidak.
                $user->wajib_ganti_password = $wajibGanti ?? !$baru;
            } elseif ($wajibGanti !== null) {
                $user->wajib_ganti_password = $wajibGanti;
            }

            if ($data['role'] !== '') {
                $user->id_role = $this->role($data['role'])->id_role;
            }

            $user->nama_user = $data['nama_user'];

            foreach (['email', 'nomor_telepon', 'kota_lahir'] as $kunci) {
                if ($data[$kunci] !== '') {
                    $user->{$kunci} = $data[$kunci];
                }
            }

            foreach (self::KOLOM_TANGGAL as $kunci) {
                if ($data[$kunci] !== '') {
                    $user->{$kunci} = $this->tanggal($data[$kunci]);
                }
            }

            $this->isiStatus($user, $data, $baru);

            if ($user->exists && $user->trashed()) {
                $user->restore();
            }

            $user->save();

            if ($sementara !== null) {
                TemporaryUserPassword::updateOrCreate(
                    ['id_user' => $user->id_user, 'created_by' => $dibuatOleh],
                    ['password_encrypted' => Crypt::encryptString($sementara)]
                );
            }

            $this->catatAudit($user, $sebelum);

            return $baru;
        });
    }

    /** User yang akan diperbarui oleh baris ini, atau null bila membuat user baru. */
    public function userLama(array $data): ?User
    {
        if ($this->nikOtomatis($data['nik'])) {
            return null;
        }

        return User::withTrashed()->whereRaw('UPPER(nik) = ?', [$data['nik']])->first();
    }

    public function role(string $nama): ?Role
    {
        $this->roles ??= Role::query()->get()->keyBy(fn ($role) => mb_strtolower(trim($role->nama_role)));

        return $this->roles->get(mb_strtolower($nama));
    }

    private function isiStatus(User $user, array $data, bool $baru): void
    {
        $status = $this->pilihan($data['status']) ?? ($baru ? true : null);

        if ($status === true) {
            $user->status_aktif = true;
            $user->alasan_nonaktif = null;
            $user->tanggal_nonaktif = null;
        } elseif ($status === false) {
            $user->status_aktif = false;
            $user->alasan_nonaktif = $data['alasan_nonaktif'] ?: $user->alasan_nonaktif;
            $user->tanggal_nonaktif ??= now();
        } elseif ($data['alasan_nonaktif'] !== '' && !$user->status_aktif) {
            $user->alasan_nonaktif = $data['alasan_nonaktif'];
        }
    }

    private function nikOtomatis(string $nik): bool
    {
        return in_array($nik, ['', 'EPE', mb_strtoupper(trim((string) PengaturanNik::current()->prefix))], true);
    }

    /** Email user di arsip tetap dianggap terpakai karena bisa dikembalikan. */
    private function emailTerpakai(string $email, ?User $user): bool
    {
        return User::withTrashed()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->when($user, fn ($query) => $query->whereKeyNot($user->id_user))
            ->exists();
    }

    private function teks(mixed $nilai): string
    {
        return match (true) {
            $nilai instanceof \DateTimeInterface => $nilai->format('Y-m-d'),
            is_bool($nilai) => $nilai ? '1' : '0',
            is_scalar($nilai) => trim((string) $nilai),
            default => '',
        };
    }

    private function tanggal(string $nilai): ?Carbon
    {
        if ($nilai === '') {
            return null;
        }

        // Angka polos berarti nomor seri tanggal Excel.
        if (is_numeric($nilai)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $nilai));
            } catch (Throwable) {
                // Lanjut ke format teks.
            }
        }

        foreach (['Y-m-d', 'Y/m/d', 'd-m-Y', 'd/m/Y', 'm-d-Y', 'm/d/Y'] as $format) {
            try {
                $tanggal = Carbon::createFromFormat('!' . $format, $nilai);

                if ($tanggal && $tanggal->format($format) === $nilai) {
                    return $tanggal;
                }
            } catch (Throwable) {
                // Coba format berikutnya.
            }
        }

        try {
            return Carbon::parse($nilai);
        } catch (Throwable) {
            throw new InvalidArgumentException('Tanggal "' . Str::limit($nilai, 30) . '" tidak dikenali.');
        }
    }

    /** null berarti kolomnya kosong, bukan Tidak. */
    private function pilihan(string $nilai): ?bool
    {
        $nilai = mb_strtolower($nilai);

        return match (true) {
            $nilai === '' => null,
            in_array($nilai, self::YA, true) => true,
            in_array($nilai, self::TIDAK, true) => false,
            default => throw new InvalidArgumentException('Pilihan tidak dikenali.'),
        };
    }

    private function passwordSementara(): string
    {
        return Str::upper(Str::random(3)) . Str::lower(Str::random(3)) . random_int(10, 99) . '!';
    }

    private function snapshot(User $user): array
    {
        return collect($user->toArray())->except(['password', 'remember_token'])->all();
    }

    private function catatAudit(User $user, ?array $sebelum): void
    {
        AuditLogger::record(
            action: 'IMPORT',
            module: 'USER',
            description: ($sebelum === null ? 'Import User Baru: ' : 'Import Update User: ') . $user->nama_user . '.',
            subjectType: 'users',
            subjectId: $user->id_user,
            old: $sebelum,
            new: $this->snapshot($user),
            metadata: [
                'sumber' => 'import_excel',
                'jenis' => $sebelum === null ? 'user_baru' : 'update_user',
            ],
        );
    }
}
