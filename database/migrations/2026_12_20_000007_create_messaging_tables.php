<?php

use App\Enums\ConversationType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ConversationType::values())->default(ConversationType::Direct->value);
            $table->string('title', 100)->nullable();
            // Guard against two direct chats between the same pair: "<lowId>-<highId>", NULL for group chats.
            $table->string('direct_key', 41)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE conversations ADD CONSTRAINT chk_conversations_type CHECK ((type = 'direct' AND direct_key IS NOT NULL AND title IS NULL) OR (type = 'group' AND direct_key IS NULL AND title IS NOT NULL))");

        Schema::create('conversation_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamp('last_read_at')->nullable();

            $table->unique(['conversation_id', 'user_id'], 'uq_conversation_participant');
            $table->index('user_id');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            // SET NULL: deleting an account keeps the conversation history for the other people.
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['conversation_id', 'created_at'], 'idx_messages_conversation_created');
        });
        DB::statement('ALTER TABLE messages ADD CONSTRAINT chk_messages_body CHECK (CHAR_LENGTH(TRIM(body)) > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversation_participants');
        Schema::dropIfExists('conversations');
    }
};
