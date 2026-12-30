<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AuditLogPresenter
{
    private static array $relationCache = [];

    /** aksi => [ikon, nada] */
    private const TAMPILAN = [
        'CREATE' => ['plus', 'green'],
        'UPDATE' => ['pencil-simple', 'blue'],
        'DELETE' => ['trash', 'red'],
        'ARCHIVE' => ['archive', 'orange'],
        'RESTORE' => ['arrow-counter-clockwise', 'green'],
        'LOGIN' => ['sign-in', 'netral'],
        'LOGOUT' => ['sign-out', 'netral'],
        'LOGIN_FAILED' => ['x-circle', 'red'],
        'ACCOUNT_LOCKED' => ['lock-key', 'red'],
        'APPROVE' => ['check-circle', 'green'],
        'REJECT' => ['x-circle', 'orange'],
        'ASSIGN' => ['wrench', 'blue'],
        'HANDOVER' => ['user-switch', 'violet'],
        'CHECK_IN' => ['fingerprint', 'green'],
        'CHECK_OUT' => ['fingerprint', 'netral'],
        'SCAN_QR' => ['qr-code', 'sky'],
        'LOOKUP' => ['magnifying-glass', 'sky'],
        'REGENERATE_QR' => ['qr-code', 'amber'],
        'EXPORT' => ['download-simple', 'violet'],
        'IMPORT' => ['upload-simple', 'violet'],
        'ATTACHMENT_ADD' => ['image', 'green'],
        'ATTACHMENT_DELETE' => ['image', 'red'],
        'PASSWORD_CHANGE' => ['lock-key', 'amber'],
        'PASSWORD_RESET' => ['lock-key', 'amber'],
        'PASSWORD_RESET_REQUEST' => ['lock-key', 'amber'],
        'PASSWORD_CONFIRM' => ['lock-key', 'netral'],
        'PASSWORD_CONFIRM_FAILED' => ['lock-key', 'red'],
        'PROFILE_UPDATE' => ['user', 'blue'],
        'PHOTO_UPDATE' => ['camera', 'blue'],
        'PHOTO_DELETE' => ['camera', 'red'],
        'PRINT' => ['printer', 'netral'],
        'COMPLETE' => ['check-circle', 'green'],
    ];

    /** Aksi yang selalu utuh tanpa menyebut datanya. */
    private const KATA_UTUH = [
        'LOGIN' => 'masuk ke aplikasi',
        'LOGOUT' => 'keluar dari aplikasi',
        'LOGIN_FAILED' => 'gagal login',
        'ACCOUNT_LOCKED' => 'dikunci karena terlalu banyak percobaan login',
        'PASSWORD_CHANGE' => 'mengganti password sendiri',
        'PASSWORD_RESET_REQUEST' => 'meminta reset password',
        'PASSWORD_CONFIRM' => 'mengonfirmasi password',
        'PASSWORD_CONFIRM_FAILED' => 'gagal mengonfirmasi password',
        'PROFILE_UPDATE' => 'memperbarui profil sendiri',
        'PHOTO_UPDATE' => 'mengganti foto profil',
        'PHOTO_DELETE' => 'menghapus foto profil',
    ];

    /** aksi => [diikuti nama data, tanpa nama data] */
    private const KATA = [
        'CREATE' => ['menambahkan', 'menambahkan data'],
        'UPDATE' => ['mengubah', 'mengubah data'],
        'DELETE' => ['menghapus', 'menghapus data'],
        'ARCHIVE' => ['mengarsipkan', 'mengarsipkan data'],
        'RESTORE' => ['memulihkan', 'memulihkan data'],
        'APPROVE' => ['menyetujui', 'menyetujui laporan'],
        'REJECT' => ['menolak', 'menolak laporan'],
        'ASSIGN' => ['mengambil', 'mengambil laporan'],
        'HANDOVER' => ['mengalihkan', 'mengalihkan teknisi'],
        'CHECK_IN' => ['check in di', 'check in'],
        'CHECK_OUT' => ['check out dari', 'check out'],
        'SCAN_QR' => ['memindai QR', 'memindai QR mesin'],
        'LOOKUP' => ['mencari', 'mencari mesin'],
        'REGENERATE_QR' => ['membuat QR baru untuk', 'membuat QR baru'],
        'EXPORT' => ['mengekspor', 'mengekspor data'],
        'IMPORT' => ['mengimpor', 'mengimpor data'],
        'ATTACHMENT_ADD' => ['menambah lampiran di', 'menambah lampiran'],
        'ATTACHMENT_DELETE' => ['menghapus lampiran di', 'menghapus lampiran'],
        'PASSWORD_RESET' => ['mereset password', 'mereset password user'],
        'PRINT' => ['mencetak', 'mencetak'],
        'COMPLETE' => ['menyelesaikan', 'menyelesaikan'],
    ];

    /** @return array{0: string, 1: string} ikon Phosphor dan nada warnanya */
    public static function tampilan(?string $action): array
    {
        return self::TAMPILAN[$action] ?? ['scroll', 'netral'];
    }

    /** @return array{0: string, 1: ?string} kata kerja dan nama data, dibaca setelah nama pelakunya */
    public static function kalimat(AuditLog $log): array
    {
        if (isset(self::KATA_UTUH[$log->action])) {
            return [self::KATA_UTUH[$log->action], null];
        }

        [$dengan, $tanpa] = self::KATA[$log->action] ?? [mb_strtolower(self::actionLabel($log->action)), mb_strtolower(self::actionLabel($log->action))];

        if ($log->action === 'CREATE' && $log->module === 'LAPORAN') {
            $dengan = 'membuat laporan';
        }

        $objek = self::namaObjek($log);

        if ($objek !== null) {
            return [$dengan, $objek];
        }

        return [$tanpa, str_ends_with($tanpa, 'data') ? self::moduleLabel($log->module) : null];
    }

    /** Peramban dan sistem dari user agent, misalnya "Chrome di Android". */
    public static function perangkat(?string $agen): ?string
    {
        $cari = fn (array $pola) => collect($pola)->first(fn ($nama, $kunci) => str_contains((string) $agen, $kunci));
        $peramban = $cari(['Edg' => 'Edge', 'OPR/' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Safari' => 'Safari']);
        $sistem = $cari(['Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Windows' => 'Windows', 'Mac OS' => 'Mac', 'Linux' => 'Linux']);

        return implode(' di ', array_filter([$peramban, $sistem])) ?: null;
    }

    public static function rentang(?string $mulai, ?string $akhir): string
    {
        $tanggal = fn ($nilai) => Carbon::parse($nilai)->locale('id')->isoFormat('D MMM YYYY');

        return match (true) {
            $mulai && $akhir => "{$tanggal($mulai)} sampai {$tanggal($akhir)}",
            (bool) $mulai => "Sejak {$tanggal($mulai)}",
            (bool) $akhir => "Sampai {$tanggal($akhir)}",
            default => 'Pilih tanggal',
        };
    }

    /** baru, hapus, atau ubah; menentukan apakah nilai sebelumnya perlu ditampilkan. */
    public static function jenisPerubahan(AuditLog $log): string
    {
        return match (true) {
            empty($log->old_values) => 'baru',
            empty($log->new_values) => 'hapus',
            default => 'ubah',
        };
    }

    /** Ringkasan jumlah isian yang berubah untuk daftar, tanpa menerjemahkan nilainya. */
    public static function jumlahPerubahan(AuditLog $log): ?string
    {
        $jumlah = count(self::isianBerubah($log));

        return $jumlah ? "{$jumlah} data " . ['baru' => 'dicatat', 'hapus' => 'dihapus', 'ubah' => 'berubah'][self::jenisPerubahan($log)] : null;
    }

    /** Metadata tambahan yang berguna dibaca, misalnya jumlah baris import. */
    public static function rincian(AuditLog $log): array
    {
        $rincian = [];

        foreach ((array) $log->metadata as $kunci => $nilai) {
            if (is_scalar($nilai) && $nilai !== '' && !in_array($kunci, ['request_method', 'route', 'process', 'subject_label'], true)) {
                $rincian[] = ['label' => self::fieldLabel((string) $kunci), 'nilai' => self::formatValue((string) $kunci, $nilai)];
            }
        }

        return $rincian;
    }

    public static function actionLabel(?string $action): string
    {
        $action = (string) $action;

        return [
            'CREATE' => 'Membuat',
            'UPDATE' => 'Memperbarui',
            'DELETE' => 'Menghapus',
            'ARCHIVE' => 'Mengarsipkan',
            'RESTORE' => 'Memulihkan',
            'LOGIN' => 'Login',
            'LOGOUT' => 'Logout',
            'LOGIN_FAILED' => 'Login gagal',
            'ACCOUNT_LOCKED' => 'Akun terkunci',
            'APPROVE' => 'Menyetujui',
            'REJECT' => 'Menolak',
            'ASSIGN' => 'Menugaskan',
            'HANDOVER' => 'Mengalihkan',
            'CHECK_IN' => 'Check In',
            'CHECK_OUT' => 'Check Out',
            'SCAN_QR' => 'Pemindaian QR',
            'LOOKUP' => 'Pencarian manual',
            'REGENERATE_QR' => 'Regenerasi QR',
            'EXPORT' => 'Ekspor',
            'IMPORT' => 'Impor',
            'ATTACHMENT_ADD' => 'Menambah lampiran',
            'ATTACHMENT_DELETE' => 'Menghapus lampiran',
            'PASSWORD_CHANGE' => 'Mengubah password',
            'PASSWORD_RESET' => 'Reset password',
            'PASSWORD_RESET_REQUEST' => 'Permintaan lupa password',
            'PROFILE_UPDATE' => 'Memperbarui profil',
            'PHOTO_UPDATE' => 'Memperbarui foto profil',
            'PHOTO_DELETE' => 'Menghapus foto profil',
            'PASSWORD_CONFIRM' => 'Konfirmasi password',
            'PASSWORD_CONFIRM_FAILED' => 'Konfirmasi password gagal',
            'PRINT' => 'Mencetak',
            'COMPLETE' => 'Menyelesaikan',
        ][$action] ?? ($action !== '' ? $action : '-');
    }

    public static function moduleLabel(?string $module): string
    {
        $module = (string) $module;

        return [
            'AUTH' => 'Autentikasi',
            'USER' => 'Pengguna',
            'ROLE' => 'Role',
            'PERMISSION' => 'Permission',
            'MESIN' => 'Mesin',
            'QR' => 'QR Code',
            'LAPORAN' => 'Laporan Kerusakan',
            'VERIFIKASI' => 'Verifikasi Leader',
            'TEKNISI' => 'Aktivitas Teknisi',
            'HANDOVER' => 'Pengalihan Teknisi',
            'CHECK_IN' => 'Check In / Out',
            'DATA_MESIN' => 'Data Mesin per Jam',
            'GEDUNG' => 'Gedung',
            'LINE' => 'Line Produksi',
            'SHIFT' => 'Shift',
            'ROTASI_SHIFT' => 'Rotasi Shift',
            'AUDIT' => 'Audit Log',
            'SYSTEM' => 'Sistem',
        ][$module] ?? ($module !== '' ? $module : '-');
    }

    public static function statusLabel(?string $status): string
    {
        return $status === 'failed' ? 'Gagal' : 'Berhasil';
    }

    public static function actorTypeLabel(?string $type): string
    {
        return $type === 'system' ? 'Sistem' : 'Pengguna';
    }

    public static function subjectLabel(AuditLog $log): string
    {
        return self::namaObjek($log)
            ?? ($log->subject_id ? self::moduleLabel($log->module) . ' #' . $log->subject_id : '-');
    }

    /** Nama data yang dicatat, atau null bila hanya nomornya yang diketahui. */
    private static function namaObjek(AuditLog $log): ?string
    {
        if (
            is_array($log->metadata)
            && !empty($log->metadata['subject_label'])
            && is_scalar($log->metadata['subject_label'])
        ) {
            return (string) $log->metadata['subject_label'];
        }

        foreach ([$log->new_values, $log->old_values] as $values) {
            if (!is_array($values)) {
                continue;
            }

            foreach ([
                'nomor_tiket',
                'kode_mesin',
                'nama_mesin',
                'nama_user',
                'nama_role',
                'nama_gedung',
                'nama_line_produksi',
                'nama_shift',
                'nama_jadwal',
            ] as $key) {
                if (!empty($values[$key]) && is_scalar($values[$key])) {
                    $label = (string) $values[$key];

                    if ($key === 'kode_mesin' && !empty($values['nama_mesin'])) {
                        return $label . ' — ' . $values['nama_mesin'];
                    }

                    return $label;
                }
            }
        }

        return null;
    }

    /**
     * @return array<int, array{key: string, label: string, old: mixed, new: mixed}>
     */
    public static function changes(AuditLog $log): array
    {
        $changes = [];

        foreach (self::isianBerubah($log) as $key => [$old, $new]) {
            $changes[] = [
                'key' => $key,
                'label' => self::fieldLabel($key),
                'old' => self::formatValue($key, $old),
                'new' => self::formatValue($key, $new),
            ];
        }

        usort($changes, fn ($a, $b) => strcmp($a['label'], $b['label']));

        return $changes;
    }

    /** @return array<string, array{0: mixed, 1: mixed}> isian => [sebelum, sesudah] */
    private static function isianBerubah(AuditLog $log): array
    {
        $old = is_array($log->old_values) ? $log->old_values : [];
        $new = is_array($log->new_values) ? $log->new_values : [];
        $berubah = [];

        foreach (array_keys($old + $new) as $key) {
            $pair = [$old[$key] ?? null, $new[$key] ?? null];

            if (!self::isIgnoredField((string) $key) && !self::sameValue(...$pair)) {
                $berubah[$key] = $pair;
            }
        }

        return $berubah;
    }

    public static function fieldLabel(string $key): string
    {
        $labels = [
            'id_user' => 'Pengguna',
            'user_id' => 'Pengguna',
            'id_role' => 'Role',
            'nama_user' => 'Nama Pengguna',
            'nik' => 'NIK',
            'email' => 'Email',
            'nomor_telepon' => 'Nomor Telepon',
            'tanggal_lahir' => 'Tanggal Lahir',
            'kota_lahir' => 'Kota Lahir',
            'status_aktif' => 'Status Aktif',
            'alasan_nonaktif' => 'Alasan Nonaktif',
            'tanggal_nonaktif' => 'Tanggal Nonaktif',
            'tanggal_join' => 'Tanggal Join',
            'tanggal_berakhir_join' => 'Tanggal Berakhir Join',
            'wajib_ganti_password' => 'Wajib Ganti Password',
            'foto_profil' => 'Foto Profil',
            'nama_role' => 'Nama Role',
            'hak_akses' => 'Hak Akses',
            'deskripsi' => 'Deskripsi',
            'nama_gedung' => 'Nama Gedung',
            'kode_gedung' => 'Kode Gedung',
            'lokasi' => 'Lokasi',
            'kode_line' => 'Kode Line',
            'nama_line_produksi' => 'Nama Line Produksi',
            'id_line_produksi' => 'Line Produksi',
            'id_gedung' => 'Gedung',
            'nama_shift' => 'Nama Shift',
            'jam_mulai' => 'Jam Mulai',
            'jam_selesai' => 'Jam Selesai',
            'warna' => 'Warna',
            'nama_jadwal' => 'Nama Jadwal',
            'interval_hari' => 'Interval Hari',
            'jumlah_hari_libur' => 'Jumlah Hari Libur',
            'urutan_shift' => 'Urutan Shift',
            'hari_kerja' => 'Hari Kerja',
            'tanggal_mulai' => 'Tanggal Mulai',
            'id_user_pembuat' => 'Pembuat Jadwal',
            'kode_mesin' => 'Kode Mesin',
            'nama_mesin' => 'Nama Mesin',
            'kondisi_mesin' => 'Kondisi Mesin',
            'qr_token' => 'Token QR',
            'nomor_tiket' => 'Nomor Tiket',
            'status_laporan' => 'Status Laporan',
            'tingkat_urgensi' => 'Tingkat Urgensi',
            'deskripsi_kerusakan' => 'Deskripsi Kerusakan',
            'tanggal_lapor' => 'Tanggal Lapor',
            'id_teknisi_aktif' => 'Teknisi Aktif',
            'id_teknisi_lama' => 'Teknisi Lama',
            'id_teknisi_baru' => 'Teknisi Baru',
            'id_leader' => 'Leader',
            'id_leader_verifikasi' => 'Leader Verifikasi',
            'alasan' => 'Alasan',
            'catatan' => 'Catatan',
            'catatan_verifikasi' => 'Catatan Verifikasi',
            'hasil_verifikasi' => 'Hasil Verifikasi',
            'status_pekerjaan' => 'Status Pekerjaan',
            'tindakan' => 'Tindakan Perbaikan',
            'sparepart_diganti' => 'Sparepart Diganti',
            'waktu_mulai' => 'Waktu Mulai',
            'waktu_selesai' => 'Waktu Selesai',
            'id_sesi' => 'ID Sesi',
            'id_shift' => 'Shift',
            'id_jadwal_rotasi' => 'Grup Rotasi',
            'tanggal_mulai_rotasi' => 'Tanggal Mulai Rotasi',
            'id_mesin' => 'Mesin',
            'id_mesin_kode' => 'Kode Mesin',
            'shift_mulai_at' => 'Shift Mulai',
            'shift_selesai_at' => 'Shift Selesai',
            'batas_check_out_at' => 'Batas Check Out',
            'check_in_at' => 'Waktu Check In',
            'check_out_at' => 'Waktu Check Out',
            'check_out_jenis' => 'Jenis Check Out',
            'tanggal_shift' => 'Tanggal Shift',
            'status' => 'Status',
            'jam_ke' => 'Jam Ke',
            'jumlah_produksi' => 'Jumlah Produksi',
            'jumlah_reject' => 'Jumlah Reject',
            'slot_mulai_at' => 'Slot Mulai',
            'slot_selesai_at' => 'Slot Selesai',
            'tanggal' => 'Tanggal',
            'jumlah_penempatan' => 'Jumlah Penempatan',
            'jumlah_penempatan_ditutup' => 'Jumlah Penempatan Ditutup',
            'tanggal_berakhir_baru' => 'Tanggal Berakhir Baru',
            'tanggal_berakhir' => 'Tanggal Berakhir',
            'tanggal_bergabung' => 'Tanggal Bergabung',
            'status_qr' => 'Status QR',
            'qr_token_status' => 'Status Token QR',
        ];

        return $labels[$key]
            ?? ucwords(str_replace('_', ' ', $key));
    }

    private static function formatValue(string $key, mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return 'Kosong';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if ($key === 'hak_akses' && is_string($value)) {
            return HakAkses::sebutan($value);
        }

        // Waktu dari toArray() berformat ISO dalam UTC.
        if (is_string($value) && preg_match('/^\d{4}-\d\d-\d\d(?:[T ]\d\d:\d\d:\d\d.*)?$/', $value)) {
            $waktu = Carbon::parse($value)->setTimezone(config('app.timezone'))->locale('id');

            return $waktu->isoFormat($waktu->format('H:i:s') === '00:00:00' ? 'D MMM YYYY' : 'D MMM YYYY, HH:mm');
        }

        if ($key === 'urutan_shift' && is_array($value)) {
            return array_map(fn ($id) => self::resolveRelation(self::relationFor('id_shift'), $id) ?? $id, $value);
        }

        $relation = self::relationFor($key);

        if ($relation !== null && is_scalar($value)) {
            $resolved = self::resolveRelation($relation, $value);

            if ($resolved !== null) {
                return $resolved;
            }
        }

        return $value;
    }

    private static function relationFor(string $key): ?array
    {
        return [
            'id_user' => ['users', 'id_user', 'nama_user'],
            'user_id' => ['users', 'id_user', 'nama_user'],
            'id_user_pembuat' => ['users', 'id_user', 'nama_user'],
            'id_teknisi_aktif' => ['users', 'id_user', 'nama_user'],
            'id_teknisi_lama' => ['users', 'id_user', 'nama_user'],
            'id_teknisi_baru' => ['users', 'id_user', 'nama_user'],
            'id_leader' => ['users', 'id_user', 'nama_user'],
            'id_leader_verifikasi' => ['users', 'id_user', 'nama_user'],
            'id_role' => ['roles', 'id_role', 'nama_role'],
            'id_line_produksi' => ['line_produksi', 'id_line_produksi', 'nama_line_produksi'],
            'id_gedung' => ['gedung', 'id_gedung', 'nama_gedung'],
            'id_mesin' => ['mesin', 'id_mesin', 'nama_mesin'],
            'id_shift' => ['shifts', 'id_shift', 'nama_shift'],
            'id_jadwal_rotasi' => ['jadwal_rotasi_shift', 'id_jadwal_rotasi', 'nama_jadwal'],
            'id_laporan_kerusakan' => ['laporan_kerusakan', 'id_laporan_kerusakan', 'nomor_tiket'],
        ][$key] ?? null;
    }

    private static function resolveRelation(array $relation, mixed $id): ?string
    {
        [$table, $key, $label] = $relation;
        $cacheKey = $table . ':' . (string) $id;

        if (array_key_exists($cacheKey, self::$relationCache)) {
            return self::$relationCache[$cacheKey];
        }

        try {
            $value = DB::table($table)->where($key, $id)->value($label);
        } catch (\Throwable) {
            $value = null;
        }

        return self::$relationCache[$cacheKey] = $value !== null
            ? (string) $value
            : null;
    }

    private static function isIgnoredField(string $key): bool
    {
        return in_array($key, [
            'id_log',
            'created_at',
            'updated_at',
            'deleted_at',
            'password',
            'remember_token',
            'qr_token',
        ], true);
    }

    private static function sameValue(mixed $old, mixed $new): bool
    {
        if (is_array($old) || is_array($new)) {
            return json_encode($old) === json_encode($new);
        }

        return (string) ($old ?? '') === (string) ($new ?? '');
    }
}
