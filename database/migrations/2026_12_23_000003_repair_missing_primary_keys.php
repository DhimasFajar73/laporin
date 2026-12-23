<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Database yang pernah dipindahkan lewat ekspor/impor SQL dapat kehilangan
 * primary key dan auto-increment pada tabel bawaan Laravel. Akibatnya antrean
 * (jobs) menolak data baru dan notifikasi gagal dikirim.
 *
 * Hanya melengkapi yang hilang. Database yang strukturnya sudah benar
 * tidak berubah, dan tidak ada baris data yang dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach ([
            'notifications' => 'id',
            'cache' => 'key',
            'cache_locks' => 'key',
            'job_batches' => 'id',
            'jobs' => 'id',
            'failed_jobs' => 'id',
        ] as $table => $column) {
            if (Schema::hasTable($table) && ! $this->hasPrimaryKey($table)) {
                DB::statement("ALTER TABLE `{$table}` ADD PRIMARY KEY (`{$column}`)");
            }
        }

        foreach (['jobs', 'failed_jobs'] as $table) {
            if (Schema::hasTable($table) && ! $this->isAutoIncrement($table)) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT");
            }
        }

        if (Schema::hasTable('jobs') && ! Schema::hasIndex('jobs', ['queue'])) {
            Schema::table('jobs', fn ($table) => $table->index('queue'));
        }

        if (Schema::hasTable('failed_jobs') && ! Schema::hasIndex('failed_jobs', ['uuid'], 'unique')) {
            Schema::table('failed_jobs', fn ($table) => $table->unique('uuid'));
        }
    }

    public function down(): void
    {
        // Sengaja kosong: menghapus primary key akan merusak antrean lagi.
    }

    private function hasPrimaryKey(string $table): bool
    {
        return collect(Schema::getIndexes($table))->contains('primary', true);
    }

    private function isAutoIncrement(string $table): bool
    {
        return (bool) collect(Schema::getColumns($table))->firstWhere('name', 'id')['auto_increment'];
    }
};
