<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id('id_conversation');
            $table->string('conversation_type', 20); // personal | group
            $table->string('name', 150)->nullable();
            $table->string('avatar', 255)->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('personal_user_one_id')->nullable();
            $table->unsignedBigInteger('personal_user_two_id')->nullable();
            $table->timestamps();

            $table->index('conversation_type');
            $table->index('created_by');
            $table->unique(['personal_user_one_id', 'personal_user_two_id'], 'chat_conv_personal_pair_unique');

            $table->foreign('created_by')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete();
            $table->foreign('personal_user_one_id')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete();
            $table->foreign('personal_user_two_id')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete();
        });

        // SQLite (dipakai saat testing) tidak mendukung ALTER TABLE ... ADD CONSTRAINT.
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // MySQL 8.0.16+ enforces CHECK constraints. Guards data integrity for personal/group rows.
        DB::statement("ALTER TABLE chat_conversations ADD CONSTRAINT chat_conv_type_check CHECK (conversation_type IN ('personal','group'))");
        DB::statement("ALTER TABLE chat_conversations ADD CONSTRAINT chat_conv_personal_pair_check CHECK ((conversation_type = 'personal' AND personal_user_one_id IS NOT NULL AND personal_user_two_id IS NOT NULL AND personal_user_one_id < personal_user_two_id) OR (conversation_type = 'group' AND personal_user_one_id IS NULL AND personal_user_two_id IS NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_conversations');
    }
};
