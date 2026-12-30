<?php

namespace App\Support;

/**
 * Sebutan, ikon, dan ketergantungan izin di halaman Role & Hak Akses.
 * Daftar izin, kelompok, dan profilnya ada di config/laporin.php.
 */
class HakAkses
{
    /** kelompok => [ikon, nada, sebutan] */
    public const BAGIAN = [
        'dashboard' => ['squares-four', 'indigo', 'Dashboard'],
        'users' => ['users-three', 'violet', 'Users'],
        'roles' => ['key', 'amber', 'Role & Hak Akses'],
        'gedung' => ['buildings', 'blue', 'Gedung'],
        'line' => ['factory', 'sky', 'Line Produksi'],
        'shift' => ['clock', 'orange', 'Shift'],
        'shift_rotation' => ['arrows-clockwise', 'green', 'Rotasi Shift'],
        'mesin' => ['cpu', 'indigo', 'Mesin'],
        'maintenance' => ['wrench', 'orange', 'Perawatan berkala'],
        'laporan' => ['clipboard-text', 'red', 'Laporan kerusakan'],
        'operator' => ['fingerprint', 'green', 'Kerja Operator'],
        'audit' => ['scroll', 'netral', 'Audit Log'],
    ];

    /** Keterangan singkat tiap profil siap pakai. */
    public const PROFIL = [
        'data_entry' => 'User, gedung, line, shift, role, dan audit',
        'operator' => 'Check in, data mesin, dan lapor kerusakan',
        'leader_area' => 'Memeriksa laporan dan hasil perbaikan',
        'teknisi' => 'Antrean dan pengerjaan perbaikan',
        'maintenance_support' => 'Data mesin dan perawatan berkala',
        'ceo' => 'Analitik semua laporan dan audit',
    ];

    private const PENDEK = [
        'read' => 'Lihat',
        'create' => 'Tambah',
        'update' => 'Ubah',
        'delete' => 'Hapus',
        'shift_rotation.assign' => 'Atur anggota',
        'mesin.delete' => 'Arsipkan',
        'maintenance.create' => 'Buat jadwal',
        'maintenance.complete' => 'Tandai selesai',
        'laporan.create' => 'Buat laporan',
        'laporan.history' => 'Lihat riwayat',
        'laporan.verify' => 'Verifikasi awal',
        'laporan.final_verify' => 'Verifikasi akhir',
        'laporan.queue' => 'Lihat antrean',
        'laporan.repair' => 'Kerjakan perbaikan',
        'operator.checkin' => 'Check in dan check out',
        'operator.machine_data' => 'Isi data mesin',
        'audit.detail' => 'Lihat detail',
        'audit.export' => 'Export',
        'dashboard.view' => 'Buka dashboard',
        'dashboard.analytics' => 'Analitik semua line',
        'dashboard.user_stats' => 'Jumlah user',
        'dashboard.role_stats' => 'Jumlah role',
        'dashboard.gedung_stats' => 'Jumlah gedung',
        'dashboard.line_stats' => 'Jumlah line',
        'dashboard.machine_stats' => 'Kondisi mesin',
        'dashboard.shift_stats' => 'Jumlah shift',
        'dashboard.users_per_role' => 'User per role',
        'dashboard.recent_users' => 'User terbaru',
        'dashboard.report_stats' => 'Jumlah laporan',
        'dashboard.recent_reports' => 'Laporan terbaru',
        'dashboard.report_trend' => 'Tren laporan',
        'dashboard.report_status' => 'Laporan per status',
        'dashboard.top_machines' => 'Mesin paling sering rusak',
        'dashboard.top_lines' => 'Line paling sering rusak',
        'dashboard.machines_attention' => 'Mesin perlu perhatian',
    ];

    public static function pendek(string $izin): string
    {
        return self::PENDEK[$izin]
            ?? self::PENDEK[self::aksi($izin)]
            ?? config('laporin.permissions')[$izin]
            ?? $izin;
    }

    /** Izin yang harus ikut menyala; tanpanya izin ini tidak berguna. */
    public static function induk(string $izin): ?string
    {
        $modul = strtok($izin, '.');
        $aksi = self::aksi($izin);

        $induk = match ($modul) {
            'dashboard' => 'dashboard.view',
            'operator' => 'operator.checkin',
            'laporan' => match ($aksi) {
                'repair' => 'laporan.queue',
                'verify', 'final_verify' => 'laporan.history',
                default => null,
            },
            default => "{$modul}.read",
        };

        return $induk === $izin ? null : $induk;
    }

    /** Lengkapi izin induk dan buang izin yang sudah termasuk di profil. */
    public static function lengkapi(array $token): array
    {
        $profil = array_intersect($token, array_keys(config('laporin.access_profiles', [])));
        $dariProfil = collect($profil)->flatMap(fn ($p) => config("laporin.access_profiles.{$p}.permissions", []))->all();
        $izin = [];

        foreach (array_diff($token, $profil) as $satu) {
            for ($x = $satu; $x !== null; $x = self::induk($x)) {
                $izin[] = $x;
            }
        }

        return array_values(array_unique([...$profil, ...array_diff($izin, $dariProfil)]));
    }

    /** @return array<int, string> kelompok yang punya minimal satu dari $izin */
    public static function bagian(array $izin): array
    {
        return collect(config('laporin.permission_groups', []))
            ->filter(fn ($grup) => array_intersect($grup['permissions'], $izin) !== [])
            ->keys()
            ->all();
    }

    /** Token tersimpan menjadi kalimat, misalnya "Profil Teknisi, Mesin: lihat". */
    public static function sebutan(string $token): string
    {
        return collect(explode('|', $token))->filter()->map(function ($satu) {
            if ($profil = config("laporin.access_profiles.{$satu}.label")) {
                return "Profil {$profil}";
            }

            $grup = collect(config('laporin.permission_groups', []))->search(fn ($g) => in_array($satu, $g['permissions'], true));

            return $grup === false ? $satu : self::BAGIAN[$grup][2] . ': ' . mb_strtolower(self::pendek($satu));
        })->implode(', ');
    }

    private static function aksi(string $izin): string
    {
        return substr((string) strrchr($izin, '.'), 1);
    }
}
