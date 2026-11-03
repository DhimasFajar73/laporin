<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'tanggal_join')) {

            Schema::table('users', function (Blueprint $table) {
                $table->date('tanggal_join')
                    ->nullable()
                    ->after('tanggal_nonaktif');
            });
        }

        if (!Schema::hasColumn('users', 'tanggal_berakhir_join')) {

            Schema::table('users', function (Blueprint $table) {
                $table->date('tanggal_berakhir_join')
                    ->nullable()
                    ->after('tanggal_join');
            });
        }
    }

    public function down(): void
    {
        $columns = [];

        if (Schema::hasColumn('users', 'tanggal_join')) {
            $columns[] = 'tanggal_join';
        }

        if (Schema::hasColumn('users', 'tanggal_berakhir_join')) {
            $columns[] = 'tanggal_berakhir_join';
        }

        if (!empty($columns)) {

            Schema::table('users', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};