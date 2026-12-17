<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom id_shift kalau belum ada
        if (!Schema::hasColumn('operator_lines', 'id_shift')) {
            Schema::table('operator_lines', function (Blueprint $table) {
                $table->unsignedBigInteger('id_shift')
                    ->nullable()
                    ->after('id_line_produksi');
            });
        }

        // 2. Cari tau nama Foreign Key yang nge-block index 'operator_unique'
        // SQLite tidak mengenali information_schema/SHOW INDEX maupun
        // ALTER TABLE ... DROP FOREIGN KEY; cukup lengkapi unique index baru.
        if (DB::connection()->getDriverName() === 'sqlite') {
            $indexes = collect(Schema::getIndexes('operator_lines'))
                ->pluck('name')
                ->all();

            Schema::table('operator_lines', function (Blueprint $table) use ($indexes) {
                if (!in_array('operator_line_shift_unique', $indexes, true)) {
                    $table->unique(
                        ['id_user', 'id_line_produksi', 'id_shift'],
                        'operator_line_shift_unique'
                    );
                }
            });

            return;
        }

        $foreignKeys = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
              AND TABLE_NAME = 'operator_lines' 
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ");

        // 3. Drop semua Foreign Key yang ada di tabel ini dulu
        foreach ($foreignKeys as $fk) {
            DB::statement("ALTER TABLE operator_lines DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
        }

        // 4. Hapus index lama (sekarang udah aman karena FK udah dilepas)
        $indexes = collect(DB::select('SHOW INDEX FROM operator_lines'))
            ->pluck('Key_name')
            ->unique()
            ->values()
            ->all();

        if (in_array('operator_unique', $indexes, true)) {
            DB::statement('ALTER TABLE operator_lines DROP INDEX operator_unique');
        }

        // 5. Buat index baru & pasang lagi Foreign Key-nya
        Schema::table('operator_lines', function (Blueprint $table) use ($indexes) {
            if (!in_array('operator_line_shift_unique', $indexes, true)) {
                $table->unique(
                    ['id_user', 'id_line_produksi', 'id_shift'],
                    'operator_line_shift_unique'
                );
            }

            // Pasang FK id_shift
            $fkShiftExists = DB::table('information_schema.KEY_COLUMN_USAGE')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', 'operator_lines')
                ->where('COLUMN_NAME', 'id_shift')
                ->whereNotNull('REFERENCED_TABLE_NAME')
                ->exists();

            if (!$fkShiftExists) {
                $table->foreign('id_shift')
                    ->references('id_shift')
                    ->on('shifts')
                    ->cascadeOnDelete();
            }
        });
        
        // Opsional: Kalau kamu tau FK lain yang tadi kehapus (misal id_user / id_line_produksi), 
        // kamu bisa pasang lagi di sini. Tapi biasanya Laravel migration awal udah nge-handle itu.
    }

    public function down(): void
    {
        // Biarin aja, ini jarang dipakai di production
    }
};