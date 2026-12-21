<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('media_path');
            $table->string('caption', 150)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('expires_at')->useCurrent();

            $table->index(['user_id', 'expires_at'], 'idx_stories_user_expires');
            $table->index('expires_at');
        });
        DB::statement('ALTER TABLE stories ADD CONSTRAINT chk_stories_expiry CHECK (expires_at > created_at)');

        Schema::create('story_views', function (Blueprint $table) {
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('viewed_at')->useCurrent();
            $table->primary(['story_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_views');
        Schema::dropIfExists('stories');
    }
};
