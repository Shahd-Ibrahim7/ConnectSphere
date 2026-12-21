<?php

use App\Enums\FriendshipStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Recursive many-to-many on users. ONE row per unordered pair:
 *   - user_one_id < user_two_id is enforced by a CHECK, so (A,B) and (B,A) can never both exist
 *     and a user can never befriend themselves;
 *   - UNIQUE(user_one_id, user_two_id) blocks duplicates;
 *   - requester_id records who sent the request (must be one of the two users).
 * Request, acceptance and decline are the same row moving through `status`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('friendships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_one_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_two_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', FriendshipStatus::values())->default(FriendshipStatus::Pending->value);
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['user_one_id', 'user_two_id'], 'uq_friendship_pair');
            $table->index(['user_two_id', 'status'], 'idx_friendship_two_status');
            $table->index(['user_one_id', 'status'], 'idx_friendship_one_status');
            $table->index(['requester_id', 'status'], 'idx_friendship_requester_status');
        });

        DB::statement('ALTER TABLE friendships ADD CONSTRAINT chk_friendship_order CHECK (user_one_id < user_two_id)');
        DB::statement('ALTER TABLE friendships ADD CONSTRAINT chk_friendship_requester CHECK (requester_id = user_one_id OR requester_id = user_two_id)');
        DB::statement("ALTER TABLE friendships ADD CONSTRAINT chk_friendship_responded CHECK ((status = 'pending' AND responded_at IS NULL) OR (status <> 'pending' AND responded_at IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('friendships');
    }
};
