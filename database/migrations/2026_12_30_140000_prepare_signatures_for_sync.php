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
        Schema::table('signatures', function (Blueprint $table) {
            $table->string('celebrity_name', 100)->nullable()->change();
            $table->string('color', 7)->nullable()->change();
            $table->string('client_id', 64)->nullable();
            $table->string('photo_path')->nullable();
            $table->json('drawing')->nullable();

            $table->unique(['user_id', 'client_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('signatures', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'client_id']);
            $table->dropColumn(['client_id', 'photo_path', 'drawing']);
        });
    }
};
