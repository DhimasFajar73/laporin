<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('qr_scan_logs')) {
            Schema::create('qr_scan_logs', function (Blueprint $table) {
                $table->id('id_scan');

                $table->unsignedBigInteger('id_mesin');
                $table->unsignedBigInteger('id_user')->nullable();
                $table->string('action', 50)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('scanned_at')->useCurrent();

                // Foreign keys
                $table->foreign('id_mesin')
                    ->references('id_mesin')
                    ->on('mesin')
                    ->onDelete('cascade');

                $table->foreign('id_user')
                    ->references('id_user')
                    ->on('users')
                    ->onDelete('set null');

                // Index untuk query analytics
                $table->index('scanned_at');
                $table->index('id_mesin');
                $table->index('id_user');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('qr_scan_logs');
    }
};