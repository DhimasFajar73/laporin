<?php

return [
    /* Permission yang tersedia di aplikasi. */
    'permissions' => [
        // Dashboard dan komponen dashboard
        'dashboard.view' => 'Melihat halaman dashboard',
        'dashboard.analytics' => 'Akses analitik global dan dashboard CEO/Supervisor',
        'dashboard.user_stats' => 'Melihat statistik pengguna',
        'dashboard.role_stats' => 'Melihat statistik role',
        'dashboard.gedung_stats' => 'Melihat statistik gedung',
        'dashboard.line_stats' => 'Melihat statistik line produksi',
        'dashboard.machine_stats' => 'Melihat statistik kondisi mesin',
        'dashboard.shift_stats' => 'Melihat statistik shift',
        'dashboard.users_per_role' => 'Melihat distribusi pengguna per role',
        'dashboard.recent_users' => 'Melihat daftar pengguna terbaru',
        'dashboard.report_stats' => 'Melihat statistik laporan sesuai cakupan data akun',
        'dashboard.recent_reports' => 'Melihat daftar laporan terbaru sesuai cakupan data akun',
        'dashboard.report_trend' => 'Melihat tren laporan sesuai cakupan data akun',
        'dashboard.report_status' => 'Melihat grafik laporan per status sesuai cakupan data akun',
        'dashboard.top_machines' => 'Melihat mesin dengan laporan terbanyak sesuai cakupan data akun',
        'dashboard.top_lines' => 'Melihat line dengan laporan terbanyak sesuai cakupan data akun',
        'dashboard.machines_attention' => 'Melihat daftar mesin yang perlu perhatian',

        // Users
        'user.read' => 'Melihat data user',
        'user.create' => 'Menambah user',
        'user.update' => 'Mengubah data user dan pengaturan NIK',
        'user.delete' => 'Menonaktifkan atau menghapus user',

        // Roles
        'role.read' => 'Melihat role',
        'role.create' => 'Menambah role',
        'role.update' => 'Mengubah role dan hak akses',
        'role.delete' => 'Menghapus role',

        // Gedung
        'gedung.read' => 'Melihat gedung',
        'gedung.create' => 'Menambah gedung',
        'gedung.update' => 'Mengubah gedung',
        'gedung.delete' => 'Menghapus gedung',

        // Line Produksi
        'line.read' => 'Melihat line produksi',
        'line.create' => 'Menambah line produksi',
        'line.update' => 'Mengubah line produksi',
        'line.delete' => 'Menghapus line produksi',

        // Shift
        'shift.read' => 'Melihat shift',
        'shift.create' => 'Membuat shift',
        'shift.update' => 'Mengubah shift',
        'shift.delete' => 'Menghapus shift',

        // Rotasi Shift
        'shift_rotation.read' => 'Melihat jadwal rotasi shift',
        'shift_rotation.create' => 'Membuat jadwal rotasi shift',
        'shift_rotation.update' => 'Mengubah jadwal rotasi shift',
        'shift_rotation.assign' => 'Menetapkan anggota rotasi shift',
        'shift_rotation.delete' => 'Menghapus jadwal rotasi shift',

        // Mesin
        'mesin.read' => 'Melihat mesin',
        'mesin.create' => 'Menambah mesin',
        'mesin.update' => 'Mengubah mesin',
        'mesin.delete' => 'Mengarsipkan mesin',

        // Preventive Maintenance
        'maintenance.read' => 'Melihat jadwal preventive maintenance',
        'maintenance.create' => 'Membuat jadwal preventive maintenance',
        'maintenance.complete' => 'Menandai preventive maintenance selesai',

        // Laporan Kerusakan
        'laporan.create' => 'Membuat laporan kerusakan',
        'laporan.history' => 'Melihat riwayat laporan',
        'laporan.verify' => 'Verifikasi awal laporan oleh Leader',
        'laporan.final_verify' => 'Verifikasi akhir hasil perbaikan',
        'laporan.queue' => 'Melihat antrean laporan teknisi',
        'laporan.repair' => 'Mengelola proses perbaikan',

        // Operator: Check In / Check Out dan data mesin per jam
        'operator.checkin' => 'Melakukan check in dan check out shift operator',
        'operator.machine_data' => 'Mengisi data mesin per jam selama sesi shift aktif',

        // Audit
        'audit.read' => 'Melihat audit log',
        'audit.detail' => 'Melihat detail audit log',
        'audit.export' => 'Mengekspor audit log CSV',
    ],

    /* Kelompok untuk tampilan form role. */
    'permission_groups' => [
        'dashboard' => [
            'label' => 'Dashboard dan Analitik',
            'description' => 'Atur komponen dashboard yang boleh ditampilkan. Akses data laporan tetap mengikuti cakupan akun.',
            'permissions' => [
                'dashboard.view',
                'dashboard.analytics',
                'dashboard.user_stats',
                'dashboard.role_stats',
                'dashboard.gedung_stats',
                'dashboard.line_stats',
                'dashboard.machine_stats',
                'dashboard.shift_stats',
                'dashboard.users_per_role',
                'dashboard.recent_users',
                'dashboard.report_stats',
                'dashboard.recent_reports',
                'dashboard.report_trend',
                'dashboard.report_status',
                'dashboard.top_machines',
                'dashboard.top_lines',
                'dashboard.machines_attention',
            ],
        ],

        'users' => [
            'label' => 'Manajemen User',
            'description' => 'Pengelolaan data pengguna dan pengaturan NIK.',
            'permissions' => [
                'user.read',
                'user.create',
                'user.update',
                'user.delete',
            ],
        ],

        'roles' => [
            'label' => 'Role dan Hak Akses',
            'description' => 'Pengelolaan role dan permission.',
            'permissions' => [
                'role.read',
                'role.create',
                'role.update',
                'role.delete',
            ],
        ],

        'gedung' => [
            'label' => 'Master Gedung',
            'description' => 'Pengelolaan data gedung.',
            'permissions' => [
                'gedung.read',
                'gedung.create',
                'gedung.update',
                'gedung.delete',
            ],
        ],

        'line' => [
            'label' => 'Master Line Produksi',
            'description' => 'Pengelolaan data line produksi.',
            'permissions' => [
                'line.read',
                'line.create',
                'line.update',
                'line.delete',
            ],
        ],

        'shift' => [
            'label' => 'Master Shift',
            'description' => 'Pengelolaan jadwal shift.',
            'permissions' => [
                'shift.read',
                'shift.create',
                'shift.update',
                'shift.delete',
            ],
        ],

        'shift_rotation' => [
            'label' => 'Rotasi Shift',
            'description' => 'Pengelolaan jadwal rotasi shift.',
            'permissions' => [
                'shift_rotation.read',
                'shift_rotation.create',
                'shift_rotation.update',
                'shift_rotation.assign',
                'shift_rotation.delete',
            ],
        ],

        'mesin' => [
            'label' => 'Master Mesin',
            'description' => 'Melihat, menambah, mengubah, dan mengarsipkan data mesin.',
            'permissions' => [
                'mesin.read',
                'mesin.create',
                'mesin.update',
                'mesin.delete',
            ],
        ],

        'maintenance' => [
            'label' => 'Preventive Maintenance',
            'description' => 'Pengelolaan jadwal dan pencatatan pelaksanaan preventive maintenance.',
            'permissions' => [
                'maintenance.read',
                'maintenance.create',
                'maintenance.complete',
            ],
        ],

        'laporan' => [
            'label' => 'Laporan Kerusakan',
            'description' => 'Pelaporan, verifikasi, antrean, dan perbaikan.',
            'permissions' => [
                'laporan.create',
                'laporan.history',
                'laporan.verify',
                'laporan.final_verify',
                'laporan.queue',
                'laporan.repair',
            ],
        ],

        'operator' => [
            'label' => 'Operator Produksi',
            'description' => 'Check in/out shift dan pengisian data mesin per jam.',
            'permissions' => [
                'operator.checkin',
                'operator.machine_data',
            ],
        ],

        'audit' => [
            'label' => 'Audit dan Aktivitas',
            'description' => 'Akses terhadap catatan aktivitas sistem.',
            'permissions' => [
                'audit.read',
                'audit.detail',
                'audit.export',
            ],
        ],
    ],

    /* Profil siap pakai. Token profil dikembangkan oleh model Role. */
    'access_profiles' => [
        'data_entry' => [
            'label' => 'Data Entry',
            'permissions' => [
                'dashboard.view',
                'dashboard.user_stats',
                'dashboard.role_stats',
                'dashboard.gedung_stats',
                'dashboard.line_stats',
                'dashboard.machine_stats',
                'dashboard.shift_stats',
                'dashboard.users_per_role',
                'dashboard.recent_users',
                'user.read',
                'user.create',
                'user.update',
                'role.read',
                'role.create',
                'role.update',
                'role.delete',
                'gedung.read',
                'gedung.create',
                'gedung.update',
                'gedung.delete',
                'line.read',
                'line.create',
                'line.update',
                'line.delete',
                'shift.read',
                'shift.create',
                'shift.update',
                'shift.delete',
                'shift_rotation.read',
                'shift_rotation.create',
                'shift_rotation.update',
                'shift_rotation.assign',
                'shift_rotation.delete',
                'audit.read',
                'audit.detail',
                'audit.export',
            ],
        ],

        'operator' => [
            'label' => 'Operator Production',
            'permissions' => [
                'dashboard.view',
                'dashboard.report_stats',
                'dashboard.recent_reports',
                'laporan.create',
                'laporan.history',
                'operator.checkin',
                'operator.machine_data',
            ],
        ],

        'leader_area' => [
            'label' => 'Leader Area',
            'permissions' => [
                'dashboard.view',
                'dashboard.report_stats',
                'dashboard.recent_reports',
                'laporan.history',
                'laporan.verify',
                'laporan.final_verify',
            ],
        ],

        'teknisi' => [
            'label' => 'Teknisi',
            'permissions' => [
                'dashboard.view',
                'dashboard.report_stats',
                'dashboard.recent_reports',
                'laporan.history',
                'laporan.queue',
                'laporan.repair',
            ],
        ],

        'maintenance_support' => [
            'label' => 'Maintenance Support',
            'permissions' => [
                'dashboard.view',
                'dashboard.machine_stats',
                'dashboard.machines_attention',
                'mesin.read',
                'mesin.create',
                'mesin.update',
                'maintenance.read',
                'maintenance.create',
                'maintenance.complete',
            ],
        ],

        'ceo' => [
            'label' => 'CEO/Supervisor',
            'permissions' => [
                'dashboard.view',
                'dashboard.analytics',
                'dashboard.report_stats',
                'dashboard.report_trend',
                'dashboard.report_status',
                'dashboard.top_machines',
                'dashboard.top_lines',
                'dashboard.recent_reports',
                'audit.read',
                'audit.detail',
                'audit.export',
            ],
        ],
    ],

    'urgencies' => [
        'rendah' => 'Rendah',
        'sedang' => 'Sedang',
        'tinggi' => 'Tinggi',
        'kritis' => 'Kritis',
    ],

    'report_statuses' => [
        'menunggu_verifikasi_leader' => 'Menunggu Verifikasi Leader',
        'disetujui_leader' => 'Disetujui Leader',
        'ditolak_leader' => 'Ditolak Leader',
        'diambil_teknisi' => 'Diambil Teknisi',
        'dalam_pengecekan' => 'Dalam Pengecekan',
        'menunggu_sparepart' => 'Menunggu Sparepart',
        'sedang_diperbaiki' => 'Sedang Diperbaiki',
        'selesai_perbaikan' => 'Selesai Perbaikan',
        'menunggu_verifikasi_selesai' => 'Menunggu Verifikasi Selesai',
        'perbaikan_ulang' => 'Perbaikan Ulang',
        'selesai' => 'Selesai',
    ],

    'machine_conditions' => [
        'baik' => 'Baik',
        'rusak_ringan' => 'Rusak Ringan',
        'rusak_berat' => 'Rusak Berat',
        'maintenance' => 'Maintenance',
    ],

    'repair_statuses' => [
        'pending' => 'Pending',
        'dalam_pengecekan' => 'Dalam Pengecekan',
        'menunggu_sparepart' => 'Menunggu Sparepart',
        'sedang_diperbaiki' => 'Sedang Diperbaiki',
        'selesai' => 'Selesai',
    ],

    /*
    | Status yang boleh dipilih teknisi saat memperbarui pekerjaan.
    | "pending" hanya status sistem untuk riwayat pengambilan/pengalihan
    | dan tidak boleh dikirim lewat form update.
    */
    'repair_update_statuses' => [
        'dalam_pengecekan' => 'Dalam Pengecekan',
        'menunggu_sparepart' => 'Menunggu Sparepart',
        'sedang_diperbaiki' => 'Sedang Diperbaiki',
        'selesai' => 'Selesai',
    ],

    /*
    |--------------------------------------------------------------------------
    | Operator Check In / Check Out
    |--------------------------------------------------------------------------
    |
    | checkin_open_before_minutes:
    |   Operator boleh check in mulai sekian menit sebelum shift dimulai.
    |
    | checkin_close_after_minutes:
    |   Batas check in setelah shift dimulai. Mencegah operator check in
    |   ke shift yang sudah lama berjalan saat shift berikutnya dibuka.
    |
    | checkout_grace_minutes:
    |   Toleransi setelah shift selesai. Jika operator belum check out sampai
    |   batas ini, sistem melakukan check out otomatis melalui scheduler.
    |
    */

    'operator_shift' => [
        'checkin_open_before_minutes' => 60,
        'checkin_close_after_minutes' => 60,
        'checkout_grace_minutes' => 30,
    ],
];
