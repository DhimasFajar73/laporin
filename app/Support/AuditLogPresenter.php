<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class AuditLogPresenter
{
    private static array $relationCache = [];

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

        if (!$log->subject_id) {
            return '-';
        }

        return self::moduleLabel($log->module) . ' #' . $log->subject_id;
    }

    /**
     * @return array<int, array{key: string, label: string, old: mixed, new: mixed}>
     */
    public static function changes(AuditLog $log): array
    {
        $old = is_array($log->old_values) ? $log->old_values : [];
        $new = is_array($log->new_values) ? $log->new_values : [];

        $keys = array_values(array_unique(array_merge(
            array_keys($old),
            array_keys($new)
        )));

        $changes = [];

        foreach ($keys as $key) {
            if (self::isIgnoredField($key)) {
                continue;
            }

            $oldValue = $old[$key] ?? null;
            $newValue = $new[$key] ?? null;

            if (self::sameValue($oldValue, $newValue)) {
                continue;
            }

            $changes[] = [
                'key' => $key,
                'label' => self::fieldLabel($key),
                'old' => self::formatValue($key, $oldValue),
                'new' => self::formatValue($key, $newValue),
            ];
        }

        usort($changes, fn ($a, $b) => strcmp($a['label'], $b['label']));

        return $changes;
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
