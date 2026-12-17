<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite sudah menyimpan hak_akses sebagai TEXT sejak tabel dibuat
        // (SQLite tidak mengenal sintaks MODIFY milik MySQL).
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        DB::statement(
            'ALTER TABLE roles MODIFY hak_akses TEXT NOT NULL'
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        DB::statement(
            'ALTER TABLE roles MODIFY hak_akses VARCHAR(100) NOT NULL'
        );
    }
};