<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('chat_conversations')) {
            Schema::create('chat_conversations', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('type', 32)->default('direct')->index(); // direct, group, broadcast, bot
                $table->string('title')->nullable();
                $table->string('created_by_type', 32)->nullable();
                $table->unsignedBigInteger('created_by_id')->nullable();
                $table->text('description')->nullable();
                $table->unsignedBigInteger('last_message_id')->nullable();
                $table->timestamp('last_message_at')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('chat_participants')) {
            Schema::create('chat_participants', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('conversation_id')->index();
                $table->string('participant_type', 32)->index(); // user, company, client, bot
                $table->unsignedBigInteger('participant_id')->index();
                $table->string('display_name')->nullable();
                $table->string('avatar')->nullable();
                $table->boolean('is_admin')->default(false);
                $table->boolean('is_typing')->default(false);
                $table->timestamp('last_typing_at')->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->boolean('deleted_conversation')->default(false);
                $table->timestamp('cleared_at')->nullable();
                $table->integer('unread_count')->default(0);
                $table->unsignedBigInteger('last_read_message_id')->nullable();
                $table->timestamp('last_read_at')->nullable();
                $table->timestamps();

                $table->index(['participant_type', 'participant_id'], 'chat_part_entity_idx');
            });
        }

        if (!Schema::hasTable('chat_messages')) {
            Schema::create('chat_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('conversation_id')->index();
                $table->unsignedBigInteger('reply_to_id')->nullable()->index();
                $table->string('sender_type', 32)->index();
                $table->unsignedBigInteger('sender_id')->index();
                $table->string('sender_name')->nullable();
                $table->string('message_type', 32)->default('text');
                $table->longText('message')->nullable();
                $table->string('attachment_path')->nullable();
                $table->string('attachment_name')->nullable();
                $table->unsignedBigInteger('attachment_size')->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamp('read_at')->nullable();
                $table->boolean('is_deleted')->default(false);
                $table->string('deleted_by_type', 32)->nullable();
                $table->unsignedBigInteger('deleted_by_id')->nullable();
                $table->boolean('is_broadcast')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_participants');
        Schema::dropIfExists('chat_conversations');
    }
};
