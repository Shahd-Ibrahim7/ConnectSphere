<?php

use App\Enums\GroupCategory;
use App\Enums\GroupPrivacy;
use App\Enums\GroupRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->text('description');
            $table->string('cover_path')->nullable();
            $table->enum('category', GroupCategory::values());
            $table->enum('privacy', GroupPrivacy::values())->default(GroupPrivacy::Public->value);
            // RESTRICT: a user who created a group cannot be deleted until ownership is moved or the group is removed.
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('category');
        });

        // Group rules were a repeating list in the UI, so they get their own table (1NF).
        Schema::create('group_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('body');
            $table->unique(['group_id', 'position'], 'uq_group_rule_position');
        });

        // Associative entity for the users <-> groups M:N relationship.
        Schema::create('group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', GroupRole::values())->default(GroupRole::Member->value);
            $table->timestamp('joined_at')->useCurrent();

            $table->unique(['group_id', 'user_id'], 'uq_group_member');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_members');
        Schema::dropIfExists('group_rules');
        Schema::dropIfExists('groups');
    }
};
