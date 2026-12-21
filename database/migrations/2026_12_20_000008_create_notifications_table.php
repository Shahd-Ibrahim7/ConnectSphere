<?php

use App\Enums\NotificationType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Instead of a polymorphic (type, id) pair that cannot have foreign keys, each notification points to the
 * thing it is about through explicit nullable FKs, and a CHECK makes sure the right one is filled in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();       // recipient
            $table->foreignId('actor_id')->nullable()->constrained('users')->cascadeOnDelete(); // who did it
            $table->enum('type', NotificationType::values());
            $table->foreignId('post_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('comment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('friendship_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('groups')->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at', 'created_at'], 'idx_notifications_user_read_created');
        });

        DB::statement("ALTER TABLE notifications ADD CONSTRAINT chk_notifications_subject CHECK (
            (type IN ('reaction','comment','mention') AND post_id IS NOT NULL)
            OR (type IN ('friend_request','friend_accept') AND friendship_id IS NOT NULL)
            OR (type IN ('group_invite','group_join') AND group_id IS NOT NULL)
        )");
        DB::statement('ALTER TABLE notifications ADD CONSTRAINT chk_notifications_not_self CHECK (actor_id IS NULL OR actor_id <> user_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
