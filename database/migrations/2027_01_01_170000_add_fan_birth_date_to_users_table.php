<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Kept once a fan profile is erased, until the account
     * is: a minor must not come back as an adult.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->date('fan_birth_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('fan_birth_date');
        });
    }
};
