<?php

use App\Enums\ReactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->text('body');
            $table->timestamps();

            $table->index(['post_id', 'created_at'], 'idx_comments_post_created');
            $table->index('user_id');

            // Lets the composite FK below point at (post_id, id).
            $table->unique(['post_id', 'id'], 'uq_comments_post_id');

            // A reply must belong to the SAME post as its parent. Deleting a parent deletes its replies.
            $table->foreign(['post_id', 'parent_id'], 'fk_comments_parent_same_post')
                ->references(['post_id', 'id'])->on('comments')->cascadeOnDelete();
        });
        DB::statement('ALTER TABLE comments ADD CONSTRAINT chk_comments_body CHECK (CHAR_LENGTH(TRIM(body)) > 0)');

        Schema::create('comment_likes', function (Blueprint $table) {
            $table->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['comment_id', 'user_id']);
            $table->index('user_id');
        });

        // One active reaction per user per post: UNIQUE(user_id, post_id). Changing a reaction = UPDATE the row.
        Schema::create('reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ReactionType::values());
            $table->timestamps();

            $table->unique(['user_id', 'post_id'], 'uq_reaction_user_post');
            $table->index(['post_id', 'type'], 'idx_reactions_post_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reactions');
        Schema::dropIfExists('comment_likes');
        Schema::dropIfExists('comments');
    }
};
