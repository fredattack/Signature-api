<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TikTok gives no email address, and is not in the first list of providers.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });

        // Postgres keeps the check of an enum when its column changes
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE oauth_providers DROP CONSTRAINT IF EXISTS oauth_providers_provider_check');
        }

        Schema::table('oauth_providers', function (Blueprint $table) {
            $table->string('provider', 20)->change();
        });
    }

    /**
     * Accounts without an address may exist: the columns stay as they are.
     */
    public function down(): void {}
};
