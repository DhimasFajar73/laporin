<?php

namespace App\Support;

use App\Models\LaporanKerusakan;
use App\Models\User;

/**
 * Menu sidebar dan navbar bawah, disusun dari hak akses pengguna.
 */
class Navigation
{
    /** Urutan calon isi navbar bawah: key menu => label pendek. */
    private const TABS = [
        'checkin' => 'Check In',
        'machine-data' => 'Data Mesin',
        'report-create' => 'Lapor',
        'verify' => 'Verifikasi',
        'verify-history' => 'Riwayat',
        'queue' => 'Antrean',
        'machines' => 'Mesin',
        'machine-history' => 'Kerusakan',
        'users' => 'Users',
        'schedule-calendar' => 'Jadwal',
        'ceo-analytics' => 'Analitik',
        'ceo-history' => 'Riwayat',
        'report-history' => 'Riwayat',
        'chat' => 'Pesan',
    ];

    /**
     * @return array{groups: array<int, array{title: ?string, items: array}>, tabs: array}
     */
    public static function for(User $user): array
    {
        $groups = [];

        foreach (self::definition($user) as [$title, $items]) {
            $visible = [];

            foreach ($items as [$allowed, $key, $label, $icon, $route, $active]) {
                if (!$allowed) {
                    continue;
                }

                $visible[$key] = [
                    'label' => $label,
                    'icon' => $icon,
                    'url' => route($route),
                    'active' => is_bool($active) ? $active : request()->routeIs(...(array) $active),
                    'badge' => match ($key) {
                        'verify' => LaporanKerusakan::query()->menungguVerifikasiOleh($user)->count(),
                        'queue' => LaporanKerusakan::query()->siapDiambil()->count(),
                        default => 0,
                    },
                ];
            }

            if ($visible !== []) {
                $groups[] = ['title' => $title, 'items' => $visible];
            }
        }

        return ['groups' => $groups, 'tabs' => self::tabs($groups)];
    }

    /** Dashboard, lalu paling banyak tiga menu lain. Tombol Menu ditambahkan di layout. */
    private static function tabs(array $groups): array
    {
        $items = array_merge(...array_column($groups, 'items'));
        $tabs = ['dashboard' => $items['dashboard']];

        foreach (self::TABS as $key => $shortLabel) {
            if (count($tabs) === 4) {
                break;
            }

            if (isset($items[$key])) {
                $tabs[$key] = ['label' => $shortLabel] + $items[$key];
            }
        }

        return $tabs;
    }

    private static function definition(User $user): array
    {
        $can = fn (string $permission) => $user->hasPermission($permission);
        $isCeo = $user->role?->hak_akses === 'ceo';
        $isLeader = $user->role?->hak_akses === 'leader_area';
        $machineActive = request()->routeIs('mesin.*')
            && !request()->routeIs('mesin.arsip', 'mesin.riwayat', 'mesin.riwayat.*');

        $usersActive = request()->routeIs('master.users.*') && !request()->routeIs('master.users.arsip');

        // [boleh tampil, key, label, ikon, route tujuan, route aktif]
        return [
            [null, [
                [true, 'dashboard', 'Dashboard', 'squares-four', 'dashboard', 'dashboard'],
                [true, 'my-schedule', 'Jadwal Saya', 'calendar-dots', 'shift-rotation.saya', 'shift-rotation.saya'],
                [true, 'chat', 'Pesan', 'chat-circle-dots', 'chat.index', 'chat.*'],
            ]],
            ['Operator', [
                [$can('operator.checkin'), 'checkin', 'Check In', 'fingerprint', 'operator.checkin.index', 'operator.checkin.*'],
                [$can('operator.machine_data'), 'machine-data', 'Data Mesin', 'clipboard-text', 'operator.machine-data.index', 'operator.machine-data.*'],
                [$can('operator.machine_data'), 'machine-usage', 'Penggunaan Mesin', 'gauge', 'operator.machine-usage.index', 'operator.machine-usage.*'],
            ]],
            ['Laporan', [
                [$isCeo, 'ceo-analytics', 'Laporan & Analitik', 'chart-line-up', 'ceo.laporan.index', ['ceo.laporan.index', 'ceo.laporan.show']],
                [$isCeo, 'ceo-history', 'Riwayat Laporan', 'archive', 'ceo.laporan.history', 'ceo.laporan.history'],
                [$can('laporan.create'), 'report-create', 'Buat Laporan', 'file-plus', 'laporan.create', 'laporan.create'],
                [$can('laporan.verify'), 'verify', 'Verifikasi', 'shield-check', 'leader.laporan.index', ['leader.laporan.index', 'leader.laporan.verify', 'leader.laporan.finalVerify', 'leader.laporan.show']],
                [$can('laporan.verify'), 'verify-history', 'Riwayat Verifikasi', 'clock-counter-clockwise', 'leader.laporan.history', 'leader.laporan.history'],
                [$can('laporan.verify'), 'handover', 'Pengalihan Teknisi', 'user-switch', 'leader.laporan.handover.index', 'leader.laporan.handover.*'],
                [$can('laporan.verify'), 'production', 'Hasil Produksi', 'chart-bar', 'leader.produksi.index', 'leader.produksi.*'],
                [$can('laporan.queue'), 'queue', 'Antrean Teknisi', 'wrench', 'teknisi.laporan.index', 'teknisi.laporan.*'],
                [$can('laporan.history') && !$isLeader, 'report-history', 'Riwayat Laporan', 'clock-counter-clockwise', 'laporan.index', 'laporan.index'],
            ]],
            ['Mesin', [
                [$can('mesin.read'), 'machines', 'Mesin', 'cpu', 'mesin.index', $machineActive],
                [$can('mesin.read'), 'machine-history', 'Riwayat Kerusakan', 'clock-counter-clockwise', 'mesin.riwayat', ['mesin.riwayat', 'mesin.riwayat.*']],
                [$can('mesin.read'), 'machine-archive', 'Arsip Mesin', 'archive', 'mesin.arsip', 'mesin.arsip'],
            ]],
            ['Master Data', [
                [$can('user.read'), 'users', 'Users', 'users-three', 'master.users.index', $usersActive],
                [$can('user.read'), 'user-archive', 'Arsip User', 'archive', 'master.users.arsip', 'master.users.arsip'],
                [$can('user.update'), 'nik', 'Pengaturan NIK', 'sliders-horizontal', 'master.pengaturan-nik.index', 'master.pengaturan-nik.*'],
                [$can('role.read'), 'roles', 'Role & Hak Akses', 'key', 'master.roles.index', 'master.roles.*'],
                [$can('gedung.read'), 'buildings', 'Gedung', 'buildings', 'master.gedung.index', 'master.gedung.*'],
                [$can('line.read'), 'lines', 'Line Produksi', 'factory', 'master.line.index', 'master.line.*'],
                [$can('shift.read'), 'shifts', 'Shift', 'clock', 'master.shifts.index', 'master.shifts.*'],
                [$can('shift_rotation.read'), 'shift-rotation', 'Rotasi Shift', 'arrows-clockwise', 'master.shift-rotation.index', 'master.shift-rotation.*'],
                [$can('shift_rotation.read'), 'schedule-calendar', 'Kalender Jadwal', 'calendar-check', 'master.kalender-jadwal.index', 'master.kalender-jadwal.*'],
            ]],
            ['Sistem & Keamanan', [
                [$can('audit.read'), 'audit', 'Audit Log', 'scroll', 'system.audit-log.index', 'system.audit-log.*'],
            ]],
        ];
    }
}
