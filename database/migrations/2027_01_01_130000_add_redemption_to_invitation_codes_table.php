<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. used_at may be set by hand, when a code is given away:
     * only redeemed_at says that the code is spent.
     */
    public function up(): void
    {
        Schema::table('invitation_codes', function (Blueprint $table) {
            $table->timestamp('redeemed_at')->nullable();
            $table->foreignUuid('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invitation_codes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('redeemed_by');
            $table->dropColumn('redeemed_at');
        });
    }
};
