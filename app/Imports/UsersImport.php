<?php

namespace App\Imports;

use App\Models\PengaturanNik;
use App\Models\Role;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\NikGenerator;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class UsersImport implements ToCollection, WithHeadingRow
{
    public int $inserted = 0;

    public int $updated = 0;

    public int $failed = 0;

    public array $errors = [];

    /**
     * Daftar password sementara untuk user baru.
     *
     * Format:
     * [
     *     [
     *         'nik' => 'SAYANG0001',
     *         'nama_user' => 'Nama User',
     *         'password' => 'password-asli-sementara',
     *     ],
     * ]
     */
    public array $temporaryPasswords = [];

    /**
     * Memproses seluruh baris dari Excel.
     */
    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            // Baris pertama Excel merupakan heading.
            $excelRow = $index + 2;

            // Lewati baris yang semua kolomnya kosong.
            $isEmptyRow = $row->every(function ($value) {
                return $value === null
                    || trim((string) $value) === '';
            });

            if ($isEmptyRow) {
                continue;
            }

            try {
                // Data tambahan dicatat setelah transaksi berhasil.
                $result = DB::transaction(function () use ($row, $excelRow) {
                    return $this->processRow($row, $excelRow);
                });

                if (!empty($result['temporary_password'])) {
                    $this->temporaryPasswords[] =
                        $result['temporary_password'];
                }

                if ($result['is_new']) {
                    $this->inserted++;
                } else {
                    $this->updated++;
                }
            } catch (\Throwable $e) {
                $this->failed++;

                $this->errors[] =
                    'Baris ' . $excelRow . ': ' . $e->getMessage();

                Log::error('Gagal import user', [
                    'baris' => $excelRow,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Memproses satu baris Excel.
     *
     * Aturan:
     * - Nama User wajib diisi.
     * - Role wajib untuk user baru.
     * - Role kosong pada user lama mempertahankan role sebelumnya.
     * - Password kosong pada user baru dibuatkan password sementara.
     * - Password kosong pada user lama mempertahankan password lama.
     * - Email, telepon, tanggal lahir, dan kota lahir opsional.
     * - Kolom opsional kosong pada user lama tidak menghapus data lama.
     */
    private function processRow($row, int $excelRow): array
    {
        /*
        |--------------------------------------------------------------------------
        | AMBIL DATA EXCEL
        |--------------------------------------------------------------------------
        */

        $nik = strtoupper(trim((string) ($row['nik'] ?? '')));

        $nama = trim((string) ($row['nama_user'] ?? ''));

        $email = strtolower(trim((string) ($row['email'] ?? '')));

        $roleName = trim((string) ($row['role'] ?? ''));

        $nomorTelepon = trim(
            (string) ($row['nomor_telepon'] ?? '')
        );

        $kotaLahir = trim(
            (string) ($row['kota_lahir'] ?? '')
        );

        $passwordInput = trim(
            (string) ($row['password'] ?? '')
        );

        $tanggalLahir = $this->parseDate(
            $row['tanggal_lahir'] ?? null
        );

        $tanggalJoin = $this->parseDate(
            $row['tanggal_join'] ?? null
        );

        $tanggalBerakhirJoin = $this->parseDate(
            $row['tanggal_berakhir_join'] ?? null
        );

        $statusInput = $this->parseOptionalBoolean(
            $row['status'] ?? null,
            'Status'
        );

        $wajibGantiInput = $this->parseOptionalBoolean(
            $row['wajib_ganti_password'] ?? null,
            'Wajib Ganti Password'
        );

        $alasanNonaktifInput = trim(
            (string) ($row['alasan_nonaktif'] ?? '')
        );

        /*
        |--------------------------------------------------------------------------
        | VALIDASI NAMA
        |--------------------------------------------------------------------------
        */

        if ($nama === '') {
            throw new \Exception('Nama User wajib diisi.');
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI PANJANG DATA
        |--------------------------------------------------------------------------
        */

        if (mb_strlen($nik) > 20) {
            throw new \Exception('NIK maksimal 20 karakter.');
        }

        if (mb_strlen($nama) > 120) {
            throw new \Exception('Nama User maksimal 120 karakter.');
        }

        if ($email !== '' && mb_strlen($email) > 150) {
            throw new \Exception('Email maksimal 150 karakter.');
        }

        if (
            $nomorTelepon !== ''
            && mb_strlen($nomorTelepon) > 30
        ) {
            throw new \Exception(
                'Nomor Telepon maksimal 30 karakter.'
            );
        }

        if ($kotaLahir !== '' && mb_strlen($kotaLahir) > 50) {
            throw new \Exception('Kota Lahir maksimal 50 karakter.');
        }

        if (mb_strlen($alasanNonaktifInput) > 500) {
            throw new \Exception(
                'Alasan Nonaktif maksimal 500 karakter.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI FORMAT FIELD OPSIONAL
        |--------------------------------------------------------------------------
        */

        if (
            $email !== ''
            && !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            throw new \Exception('Format email tidak valid.');
        }

        if (
            $passwordInput !== ''
            && mb_strlen($passwordInput) < 8
        ) {
            throw new \Exception('Password minimal 8 karakter.');
        }

        if (
            $tanggalJoin !== null
            && $tanggalBerakhirJoin !== null
            && $tanggalBerakhirJoin->lt($tanggalJoin)
        ) {
            throw new \Exception(
                'Tanggal Berakhir Join tidak boleh lebih awal dari Tanggal Join.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | GENERATE NIK OTOMATIS
        |--------------------------------------------------------------------------
        |
        | NIK otomatis apabila:
        | - Kosong.
        | - Sama dengan prefix yang dikonfigurasi.
        | - Menggunakan penanda lama "EPE".
        |
        */

        $pengaturanNik = PengaturanNik::current();

        $prefixNik = strtoupper(
            trim((string) ($pengaturanNik?->prefix ?? ''))
        );

        if (
            $nik === ''
            || $nik === 'EPE'
            || ($prefixNik !== '' && $nik === $prefixNik)
        ) {
            $nik = strtoupper(
                trim((string) NikGenerator::next())
            );
        }

        if ($nik === '') {
            throw new \Exception(
                'NIK tidak berhasil dibuat. Periksa Pengaturan NIK.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | CARI USER BERDASARKAN NIK
        |--------------------------------------------------------------------------
        */

        $user = User::withTrashed()
            ->whereRaw('UPPER(nik) = ?', [strtoupper($nik)])
            ->first();

        $isNew = !$user;

        $nilaiSebelum = $user
            ? $this->auditSnapshot($user)
            : null;

        /*
        |--------------------------------------------------------------------------
        | VALIDASI ROLE
        |--------------------------------------------------------------------------
        |
        | User baru wajib mempunyai role.
        | User lama yang role-nya kosong mempertahankan role lama.
        |
        */

        $role = null;

        if ($roleName !== '') {
            $role = Role::query()
                ->whereRaw('LOWER(nama_role) = ?', [
                    strtolower($roleName),
                ])
                ->first();

            if (!$role) {
                throw new \Exception(
                    'Role "' . $roleName . '" tidak ditemukan.'
                );
            }
        } elseif ($isNew) {
            throw new \Exception(
                'Role wajib diisi untuk user baru.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | CEK EMAIL DUPLIKAT
        |--------------------------------------------------------------------------
        |
        | Email boleh kosong. Namun, jika diisi, email tidak boleh
        | digunakan user lain, termasuk user yang soft deleted.
        |
        */

        if ($email !== '') {
            $emailExists = User::withTrashed()
                ->whereRaw('LOWER(email) = ?', [
                    strtolower($email),
                ])
                ->when($user, function ($query) use ($user) {
                    $query->where(
                        'id_user',
                        '!=',
                        $user->id_user
                    );
                })
                ->exists();

            if ($emailExists) {
                throw new \Exception(
                    'Email "' . $email . '" sudah digunakan oleh user lain.'
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | PASSWORD SEMENTARA UNTUK USER BARU
        |--------------------------------------------------------------------------
        |
        | User baru:
        | - Password diisi: gunakan password dari Excel.
        | - Password kosong: buat password sementara otomatis.
        |
        | User lama:
        | - Password diisi: ubah password.
        | - Password kosong: pertahankan password lama.
        |
        */

        $passwordSementara = null;

        $passwordUntukDisimpan = $passwordInput;

        if ($isNew && $passwordInput === '') {
            $passwordSementara = $this->generateTemporaryPassword();

            $passwordUntukDisimpan = $passwordSementara;
        }

        /*
        |--------------------------------------------------------------------------
        | BUAT USER BARU ATAU UPDATE USER LAMA
        |--------------------------------------------------------------------------
        */

        if ($isNew) {
            $user = new User();

            $user->nik = strtoupper($nik);

            // Role sudah divalidasi wajib untuk user baru.
            $user->id_role = $role->id_role;

            // Password database disimpan dalam bentuk hash.
            $user->password = Hash::make(
                $passwordUntukDisimpan
            );

            /*
             * Password sementara yang dibuat otomatis mewajibkan
             * user mengganti password saat login.
             *
             * Jika password diisi manual, default mengikuti form:
             * checkbox tidak dicentang.
             */
            $user->wajib_ganti_password =
                $passwordSementara !== null
                    ? true
                    : ($wajibGantiInput ?? false);
        } else {
            // Role kosong tidak mengubah role user lama.
            if ($role !== null) {
                $user->id_role = $role->id_role;
            }

            // Password hanya berubah jika kolom Excel diisi.
            if ($passwordInput !== '') {
                $user->password = Hash::make($passwordInput);

                // Jika kolom checkbox diisi, ikuti nilainya.
                // Jika kosong, password baru mewajibkan ganti password.
                $user->wajib_ganti_password =
                    $wajibGantiInput ?? true;
            } elseif ($wajibGantiInput !== null) {
                $user->wajib_ganti_password = $wajibGantiInput;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | DATA UTAMA USER
        |--------------------------------------------------------------------------
        */

        $user->nama_user = $nama;

        /*
         * Field opsional yang kosong:
         * - User baru: disimpan sebagai null.
         * - User lama: data sebelumnya dipertahankan.
         */

        if ($email !== '') {
            $user->email = $email;
        } elseif ($isNew) {
            $user->email = null;
        }

        if ($nomorTelepon !== '') {
            $user->nomor_telepon = $nomorTelepon;
        } elseif ($isNew) {
            $user->nomor_telepon = null;
        }

        if ($tanggalLahir !== null) {
            $user->tanggal_lahir = $tanggalLahir;
        } elseif ($isNew) {
            $user->tanggal_lahir = null;
        }

        if ($kotaLahir !== '') {
            $user->kota_lahir = $kotaLahir;
        } elseif ($isNew) {
            $user->kota_lahir = null;
        }

        /*
        |--------------------------------------------------------------------------
        | TANGGAL JOIN
        |--------------------------------------------------------------------------
        */

        if ($tanggalJoin !== null) {
            $user->tanggal_join = $tanggalJoin;
        } elseif ($isNew) {
            $user->tanggal_join = null;
        }

        if ($tanggalBerakhirJoin !== null) {
            $user->tanggal_berakhir_join = $tanggalBerakhirJoin;
        } elseif ($isNew) {
            $user->tanggal_berakhir_join = null;
        }

        /*
        |--------------------------------------------------------------------------
        | STATUS AKUN
        |--------------------------------------------------------------------------
        |
        | User baru tanpa status akan otomatis Aktif.
        | Jika status Nonaktif, alasan wajib tersedia.
        |
        */

        if ($statusInput !== null) {
            $user->status_aktif = $statusInput;

            if ($statusInput === false) {
                $alasan = $alasanNonaktifInput;

                // Untuk update user lama, alasan lama boleh dipertahankan.
                if ($alasan === '') {
                    $alasan = trim(
                        (string) ($user->alasan_nonaktif ?? '')
                    );
                }

                if ($alasan === '') {
                    throw new \Exception(
                        'Alasan Nonaktif wajib diisi jika Status adalah Nonaktif.'
                    );
                }

                $user->alasan_nonaktif = $alasan;

                $user->tanggal_nonaktif =
                    $user->tanggal_nonaktif ?? now();
            } else {
                $user->alasan_nonaktif = null;
                $user->tanggal_nonaktif = null;
            }
        } elseif ($isNew) {
            // Status default untuk user baru adalah Aktif.
            $user->status_aktif = true;
            $user->alasan_nonaktif = null;
            $user->tanggal_nonaktif = null;
        } elseif (
            $alasanNonaktifInput !== ''
            && !(bool) $user->status_aktif
        ) {
            // Perbarui alasan tanpa mengubah status yang sudah Nonaktif.
            $user->alasan_nonaktif = $alasanNonaktifInput;
        }

        /*
        |--------------------------------------------------------------------------
        | RESTORE USER SOFT DELETED
        |--------------------------------------------------------------------------
        */

        if (
            $user->exists
            && method_exists($user, 'trashed')
            && $user->trashed()
        ) {
            $user->restore();
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN USER
        |--------------------------------------------------------------------------
        */

        $user->save();

        /*
        |--------------------------------------------------------------------------
        | AUDIT LOG
        |--------------------------------------------------------------------------
        */

        $nilaiSesudah = $this->auditSnapshot($user);

        $this->createAuditLog(
            user: $user,
            action: $isNew
                ? 'Import User Baru'
                : 'Import Update User',
            nilaiSebelum: $nilaiSebelum,
            nilaiSesudah: $nilaiSesudah,
        );

        /*
        |--------------------------------------------------------------------------
        | SIAPKAN PASSWORD SEMENTARA
        |--------------------------------------------------------------------------
        |
        | Password plaintext hanya diteruskan melalui properti
        | temporaryPasswords agar bisa diproses oleh UserController.
        | Password database tetap dalam bentuk hash.
        |
        */

        $temporaryPasswordData = null;

        if ($passwordSementara !== null) {
            $temporaryPasswordData = [
                'nik' => $user->nik,
                'nama_user' => $nama,
                'password' => $passwordSementara,
            ];
        }

        return [
            'is_new' => $isNew,
            'temporary_password' => $temporaryPasswordData,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATE PASSWORD SEMENTARA
    |--------------------------------------------------------------------------
    */

    private function generateTemporaryPassword(): string
    {
        return Str::upper(Str::random(3))
            . Str::lower(Str::random(3))
            . random_int(10, 99)
            . '!';
    }

    /*
    |--------------------------------------------------------------------------
    | AUDIT SNAPSHOT
    |--------------------------------------------------------------------------
    */

    private function auditSnapshot(User $user): array
    {
        $snapshot = $user->toArray();

        // Password dan remember token tidak dimasukkan ke audit log.
        unset(
            $snapshot['password'],
            $snapshot['remember_token']
        );

        return $snapshot;
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE AUDIT LOG
    |--------------------------------------------------------------------------
    */

    private function createAuditLog(
        User $user,
        string $action,
        ?array $nilaiSebelum,
        array $nilaiSesudah
    ): void {
        try {
            AuditLogger::record(
                action: 'IMPORT',
                module: 'USER',
                description: $action . ': ' . ($user->nama_user ?? 'Pengguna') . '.',
                subjectType: 'users',
                subjectId: $user->id_user,
                old: $nilaiSebelum,
                new: $nilaiSesudah,
                metadata: [
                    'sumber' => 'import_excel',
                    'jenis' => $nilaiSebelum === null ? 'user_baru' : 'update_user',
                ],
            );
        } catch (\Throwable $e) {
            // Kegagalan audit tidak boleh menggagalkan import user.
            Log::error('Gagal membuat audit log import user', [
                'id_user' => $user->id_user,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PARSE DATE
    |--------------------------------------------------------------------------
    */

    private function parseDate($value): ?Carbon
    {
        if (
            $value === null
            || trim((string) $value) === ''
        ) {
            return null;
        }

        // Jika nilai sudah berupa objek tanggal.
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value);
        }

        // Format serial tanggal Excel.
        if (is_numeric($value)) {
            try {
                return Carbon::instance(
                    ExcelDate::excelToDateTimeObject(
                        (float) $value
                    )
                );
            } catch (\Throwable $e) {
                // Lanjutkan ke parser format string.
            }
        }

        $value = trim((string) $value);

        $formats = [
            'Y-m-d',
            'Y/m/d',
            'd-m-Y',
            'd/m/Y',
            'm-d-Y',
            'm/d/Y',
        ];

        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat(
                    '!' . $format,
                    $value
                );

                if (
                    $date !== false
                    && $date->format($format) === $value
                ) {
                    return $date;
                }
            } catch (\Throwable $e) {
                // Coba format berikutnya.
            }
        }

        // Fallback untuk format tanggal lain yang valid.
        try {
            return Carbon::parse($value);
        } catch (\Throwable $e) {
            throw new \Exception(
                'Format tanggal tidak valid: ' . $value
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PARSE BOOLEAN OPSIONAL
    |--------------------------------------------------------------------------
    |
    | null berarti kolom Excel kosong, bukan nilai false.
    |
    */

    private function parseOptionalBoolean(
        $value,
        string $label
    ): ?bool {
        if (
            $value === null
            || trim((string) $value) === ''
        ) {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        $value = strtolower(trim((string) $value));

        if (in_array($value, [
            'aktif',
            'active',
            '1',
            'true',
            'yes',
            'ya',
            'on',
        ], true)) {
            return true;
        }

        if (in_array($value, [
            'nonaktif',
            'non aktif',
            'inactive',
            '0',
            'false',
            'no',
            'tidak',
            'off',
        ], true)) {
            return false;
        }

        throw new \Exception(
            $label
            . ' harus bernilai Aktif/Nonaktif, Ya/Tidak, atau 1/0.'
        );
    }
}