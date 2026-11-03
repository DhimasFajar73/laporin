<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom mungkin sudah dibuat sebelum migration gagal.
        if (!Schema::hasColumn('operator_lines', 'id_shift')) {
            Schema::table('operator_lines', function (Blueprint $table) {
                $table->unsignedBigInteger('id_shift')
                    ->nullable()
                    ->after('id_line_produksi');
            });
        }

        // Ambil daftar indeks yang benar-benar tersedia.
        $indexes = collect(DB::select('SHOW INDEX FROM operator_lines'))
            ->pluck('Key_name')
            ->unique()
            ->values()
            ->all();

        // Hapus indeks lama hanya jika memang tersedia.
        if (in_array('operator_unique', $indexes, true)) {
            // MATIKAN pengecekan foreign key sementara
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            
            Schema::table('operator_lines', function (Blueprint $table) {
                $table->dropUnique('operator_unique');
            });

            // NYALAKAN kembali
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        Schema::table('operator_lines', function (Blueprint $table) use ($indexes) {
            // Buat indeks unik kombinasi user, line, dan shift.
            if (!in_array('operator_line_shift_unique', $indexes, true)) {
                $table->unique(
                    ['id_user', 'id_line_produksi', 'id_shift'],
                    'operator_line_shift_unique'
                );
            }

            // Tambahkan foreign key hanya jika belum ada.
            $foreignKeyExists = DB::table('information_schema.KEY_COLUMN_USAGE')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', 'operator_lines')
                ->where('COLUMN_NAME', 'id_shift')
                ->whereNotNull('REFERENCED_TABLE_NAME')
                ->exists();

            if (!$foreignKeyExists) {
                $table->foreign('id_shift')
                    ->references('id_shift')
                    ->on('shifts')
                    ->cascadeOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('operator_lines', function (Blueprint $table) {
            $indexes = collect(DB::select('SHOW INDEX FROM operator_lines'))
                ->pluck('Key_name')
                ->unique()
                ->values()
                ->all();

            if (in_array('operator_line_shift_unique', $indexes, true)) {
                $table->dropUnique('operator_line_shift_unique');
            }

            $foreignKeyExists = DB::table('information_schema.KEY_COLUMN_USAGE')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', 'operator_lines')
                ->where('COLUMN_NAME', 'id_shift')
                ->whereNotNull('REFERENCED_TABLE_NAME')
                ->exists();

            if ($foreignKeyExists) {
                $table->dropForeign(['id_shift']);
            }

            if (Schema::hasColumn('operator_lines', 'id_shift')) {
                $table->dropColumn('id_shift');
            }
        });
    }
};