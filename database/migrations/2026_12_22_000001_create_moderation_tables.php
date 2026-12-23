<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_blocks', function (Blueprint $t) {
            $t->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->primary(['blocker_id', 'blocked_id']);
        });
        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('reported_user_id')->constrained('users')->cascadeOnDelete();
            // Nulled, not cascaded, so the moderation record outlives removed content.
            $t->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('comment_id')->nullable()->constrained()->nullOnDelete();
            $t->enum('target', ['post', 'comment', 'user']);
            $t->string('reason', 500);
            $t->enum('status', ['pending', 'resolved', 'dismissed'])->default('pending')->index();
            $t->enum('action', ['none', 'content_removed', 'account_disabled'])->default('none');
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
        Schema::dropIfExists('user_blocks');
    }
};
