<?php

use App\Models\InvitationCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COUNT = 50;

    /**
     * Run the migrations. The codes are drawn here: the repository is public.
     */
    public function up(): void
    {
        Schema::create('invitation_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        for ($i = 0; $i < self::COUNT; $i++) {
            DB::table('invitation_codes')->insert([
                'code' => InvitationCode::draw(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitation_codes');
    }
};
