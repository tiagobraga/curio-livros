<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('reading_share_code', 16)->nullable()->unique()->after('phone');
            $table->boolean('is_public_readings')->default(false)->after('reading_share_code');
            $table->string('reading_bio', 255)->nullable()->after('is_public_readings');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['reading_share_code']);
            $table->dropColumn(['reading_share_code', 'is_public_readings', 'reading_bio']);
        });
    }
};
