<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_notifications', function (Blueprint $table) {
            $table->id('id_whatsapp_notification');

            $table->unsignedBigInteger('id_laporan_kerusakan')->nullable();
            $table->unsignedBigInteger('id_user')->nullable();

            // Kunci unik untuk mencegah pengiriman ganda pada event yang sama.
            $table->string('event_key', 191)->unique();

            $table->string('target', 30);
            $table->text('message');
            $table->string('status', 20)->default('pending');
            $table->string('provider', 50)->nullable();
            $table->string('provider_message_id', 191)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('error')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();

            $table->index(['id_laporan_kerusakan', 'status'], 'wa_notif_laporan_status');
            $table->index(['id_user', 'status'], 'wa_notif_user_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_notifications');
    }
};
