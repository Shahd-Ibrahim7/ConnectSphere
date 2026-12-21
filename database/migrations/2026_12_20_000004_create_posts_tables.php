<?php

use App\Enums\Visibility;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('groups')->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->enum('visibility', Visibility::values())->default(Visibility::Public->value);
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'idx_posts_user_created');
            $table->index(['group_id', 'created_at'], 'idx_posts_group_created');
            $table->index(['visibility', 'created_at'], 'idx_posts_visibility_created');

            // Only members can post in a group: (group_id, user_id) must exist in group_members.
            // MATCH SIMPLE: the check is skipped when group_id is NULL (a normal profile post).
            $table->foreign(['group_id', 'user_id'], 'fk_posts_group_member')
                ->references(['group_id', 'user_id'])->on('group_members')->cascadeOnDelete();
        });

        // Group posts must use the 'group' visibility; normal posts must be public or friends-only.
        DB::statement("ALTER TABLE posts ADD CONSTRAINT chk_posts_visibility_group CHECK ((group_id IS NULL AND visibility IN ('public','friends')) OR (group_id IS NOT NULL AND visibility = 'group'))");

        Schema::create('post_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('alt_text')->nullable();
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['post_id', 'position'], 'uq_post_image_position');
        });
        DB::statement('ALTER TABLE post_images ADD CONSTRAINT chk_post_images_position CHECK (position < 10)');

        Schema::create('hashtags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->timestamps();
        });

        Schema::create('hashtag_post', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hashtag_id')->constrained()->cascadeOnDelete();
            $table->primary(['post_id', 'hashtag_id']);
            $table->index('hashtag_id');
        });

        Schema::create('post_shares', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['post_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('bookmarks', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'post_id']);
            $table->index('post_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
        Schema::dropIfExists('post_shares');
        Schema::dropIfExists('hashtag_post');
        Schema::dropIfExists('hashtags');
        Schema::dropIfExists('post_images');
        Schema::dropIfExists('posts');
    }
};
