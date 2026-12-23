<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_participants', function (Blueprint $table) {
            $table->id('id_participant');
            $table->unsignedBigInteger('id_conversation');
            $table->unsignedBigInteger('id_user');
            $table->string('role_in_conversation', 20)->default('member'); // member | admin
            $table->dateTime('joined_at');
            $table->timestamps();

            $table->unique(['id_conversation', 'id_user'], 'chat_participant_conv_user_unique');
            $table->index(['id_user', 'id_conversation'], 'chat_participant_user_conv_idx');

            $table->foreign('id_conversation')
                ->references('id_conversation')
                ->on('chat_conversations')
                ->cascadeOnDelete();
            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_participants');
    }
};
