<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1:1 with users. The FK is also the primary key, so a user can never have two profiles.
        Schema::create('profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('avatar_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('bio', 280)->nullable();
            $table->string('location', 100)->nullable();
            $table->string('job_title', 100)->nullable();
            $table->string('website')->nullable();
            $table->date('birth_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
