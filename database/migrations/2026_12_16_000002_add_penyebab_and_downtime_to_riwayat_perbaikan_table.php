<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riwayat_perbaikan', function (Blueprint $table) {
            if (!Schema::hasColumn('riwayat_perbaikan', 'penyebab')) {
                $table->text('penyebab')->nullable()->after('tindakan');
            }

            if (!Schema::hasColumn('riwayat_perbaikan', 'downtime_menit')) {
                $table->unsignedInteger('downtime_menit')->nullable()->after('penyebab');
            }
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_perbaikan', function (Blueprint $table) {
            if (Schema::hasColumn('riwayat_perbaikan', 'penyebab')) {
                $table->dropColumn('penyebab');
            }

            if (Schema::hasColumn('riwayat_perbaikan', 'downtime_menit')) {
                $table->dropColumn('downtime_menit');
            }
        });
    }
};
