<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_clubs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 60)->unique();
            $table->text('description')->nullable();
            $table->foreignId('owner_id')->constrained('users')->onDelete('cascade');
            $table->string('visibility', 20)->default('public');
            $table->foreignId('current_book_id')->nullable()->constrained('central_items')->nullOnDelete();
            $table->date('current_book_deadline')->nullable();
            $table->string('invite_code', 16)->unique();
            $table->timestamps();
        });

        Schema::create('reading_club_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reading_club_id')->constrained('reading_clubs')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('role', 20)->default('member');
            $table->timestamps();

            $table->unique(['reading_club_id', 'user_id']);
        });

        Schema::create('reading_club_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reading_club_id')->constrained('reading_clubs')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('central_item_id')->nullable()->constrained('central_items')->nullOnDelete();
            $table->text('body');
            $table->boolean('is_spoiler')->default(false);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['reading_club_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_club_posts');
        Schema::dropIfExists('reading_club_members');
        Schema::dropIfExists('reading_clubs');
    }
};
