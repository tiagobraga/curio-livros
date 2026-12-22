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
        Schema::table('user_readings', function (Blueprint $table) {
            $table->string('source', 30)->nullable()->after('status');
            $table->string('source_note', 140)->nullable()->after('source');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_readings', function (Blueprint $table) {
            $table->dropColumn(['source', 'source_note']);
        });
    }
};
