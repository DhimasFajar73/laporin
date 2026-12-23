<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id('id_message');
            $table->unsignedBigInteger('id_conversation');
            $table->unsignedBigInteger('id_sender');
            $table->string('message_type', 20); // text | image | document
            $table->text('isi')->nullable();
            $table->timestamps();

            $table->index(['id_conversation', 'created_at'], 'chat_msg_conv_created_idx');
            $table->index(['id_conversation', 'id_message'], 'chat_msg_conv_id_idx');
            $table->index('id_sender');

            $table->foreign('id_conversation')
                ->references('id_conversation')
                ->on('chat_conversations')
                ->cascadeOnDelete();
            $table->foreign('id_sender')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
