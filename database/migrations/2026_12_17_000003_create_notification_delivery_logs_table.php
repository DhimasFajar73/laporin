<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_delivery_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_laporan_kerusakan')->nullable();
            $table->unsignedBigInteger('id_user');
            $table->string('channel', 20);
            $table->string('event_key', 150);
            $table->string('destination', 191);
            $table->char('idempotency_key', 64)->unique();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();

            $table->index(['channel', 'status']);
            $table->index(['id_laporan_kerusakan', 'channel']);
            $table->index(['id_user', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_delivery_logs');
    }
};
