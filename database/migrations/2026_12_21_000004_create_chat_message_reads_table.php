<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_message_reads', function (Blueprint $table) {
            $table->id('id_read');
            $table->unsignedBigInteger('id_message');
            $table->unsignedBigInteger('id_user');
            $table->dateTime('read_at');
            $table->timestamps();

            $table->unique(['id_message', 'id_user'], 'chat_read_message_user_unique');
            $table->index(['id_user', 'id_message'], 'chat_read_user_message_idx');

            $table->foreign('id_message')
                ->references('id_message')
                ->on('chat_messages')
                ->cascadeOnDelete();
            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_message_reads');
    }
};
