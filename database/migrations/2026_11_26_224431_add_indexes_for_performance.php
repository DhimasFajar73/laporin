<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // LAPORAN KERUSAKAN
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->index(['status_laporan', 'tanggal_lapor'], 'idx_laporan_status_tanggal');
            $table->index('id_line_produksi', 'idx_laporan_line');
            $table->index('id_user', 'idx_laporan_user');
            $table->index('tingkat_urgensi', 'idx_laporan_urgensi');
            $table->index('nomor_tiket', 'idx_laporan_tiket');
            $table->index('created_at', 'idx_laporan_created');
        });

        // RIWAYAT PERBAIKAN
        Schema::table('riwayat_perbaikan', function (Blueprint $table) {
            $table->index(['id_laporan_kerusakan', 'status_pekerjaan'], 'idx_riwayat_laporan_status');
            $table->index('id_user', 'idx_riwayat_user');
            $table->index('waktu_selesai', 'idx_riwayat_selesai');
        });

        // VERIFIKASI LAPORAN
        Schema::table('verifikasi_laporan', function (Blueprint $table) {
            $table->index(['id_laporan_kerusakan', 'jenis_verifikasi'], 'idx_verif_laporan_jenis');
            $table->index('id_leader', 'idx_verif_leader');
        });

        // NOTIFIKASI
        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'idx_notif_user_read');
        });

        // AUDIT LOG — kolom sesuai skema DB kamu
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->index(['id_user', 'created_at'], 'idx_audit_user_time');
            $table->index('tabel', 'idx_audit_tabel');
            $table->index('aksi', 'idx_audit_aksi');
            $table->index('record_id', 'idx_audit_record');
        });

        // USERS
        Schema::table('users', function (Blueprint $table) {
            $table->index('nik', 'idx_users_nik');
            $table->index('id_role', 'idx_users_role');
            $table->index('status_aktif', 'idx_users_status');
        });

        // MESIN
        Schema::table('mesin', function (Blueprint $table) {
            $table->index('id_line_produksi', 'idx_mesin_line');
            $table->index('kondisi_mesin', 'idx_mesin_kondisi');
            $table->index('kode_mesin', 'idx_mesin_kode');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->dropIndex('idx_laporan_status_tanggal');
            $table->dropIndex('idx_laporan_line');
            $table->dropIndex('idx_laporan_user');
            $table->dropIndex('idx_laporan_urgensi');
            $table->dropIndex('idx_laporan_tiket');
            $table->dropIndex('idx_laporan_created');
        });

        Schema::table('riwayat_perbaikan', function (Blueprint $table) {
            $table->dropIndex('idx_riwayat_laporan_status');
            $table->dropIndex('idx_riwayat_user');
            $table->dropIndex('idx_riwayat_selesai');
        });

        Schema::table('verifikasi_laporan', function (Blueprint $table) {
            $table->dropIndex('idx_verif_laporan_jenis');
            $table->dropIndex('idx_verif_leader');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('idx_notif_user_read');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex('idx_audit_user_time');
            $table->dropIndex('idx_audit_tabel');
            $table->dropIndex('idx_audit_aksi');
            $table->dropIndex('idx_audit_record');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_nik');
            $table->dropIndex('idx_users_role');
            $table->dropIndex('idx_users_status');
        });

        Schema::table('mesin', function (Blueprint $table) {
            $table->dropIndex('idx_mesin_line');
            $table->dropIndex('idx_mesin_kondisi');
            $table->dropIndex('idx_mesin_kode');
        });
    }
};