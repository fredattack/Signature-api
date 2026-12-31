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
        Schema::create('fan_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained()->cascadeOnDelete();
            // Lowercase only, so that two fans cannot differ by a capital
            $table->string('username', 20)->unique();
            $table->date('birth_date');
            $table->string('city', 80)->nullable();
            $table->string('instagram', 40)->nullable()->index();
            $table->string('tiktok', 40)->nullable()->index();
            $table->string('facebook', 60)->nullable()->index();
            $table->boolean('is_searchable')->default(true);
            // 'everyone' or 'accepted'; always 'accepted' for a minor
            $table->string('audience', 10)->default('everyone');
            // Given by the fan to those who may find them without the search
            $table->string('invite_code', 12)->unique();
            $table->unsignedInteger('rules_version')->nullable();
            $table->timestamp('rules_accepted_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('fan_posts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_id')->constrained('fan_profiles')->cascadeOnDelete();
            $table->foreignUuid('signature_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('star_name', 100);
            $table->string('star_key', 100)->index();
            $table->string('city', 80)->nullable();
            $table->string('phrase', 200)->nullable();
            $table->string('image_path');
            $table->unsignedInteger('image_width');
            $table->unsignedInteger('image_height');
            // 'pending', 'visible' or 'hidden'
            $table->string('status', 10);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at', 'id']);
        });

        // Who may see the wall of whom
        Schema::create('fan_links', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('requester_id')->constrained('fan_profiles')->cascadeOnDelete();
            $table->foreignUuid('owner_id')->constrained('fan_profiles')->cascadeOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->unique(['requester_id', 'owner_id']);
        });

        Schema::create('fan_blocks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('blocker_id')->constrained('fan_profiles')->cascadeOnDelete();
            $table->foreignUuid('blocked_id')->constrained('fan_profiles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['blocker_id', 'blocked_id']);
        });

        Schema::create('fan_claps', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('post_id')->constrained('fan_posts')->cascadeOnDelete();
            $table->foreignUuid('profile_id')->constrained('fan_profiles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['post_id', 'profile_id']);
        });

        // The empty places on the wall, waiting for a star
        Schema::create('fan_wishes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_id')->constrained('fan_profiles')->cascadeOnDelete();
            $table->string('star_name', 100);
            $table->string('star_key', 100);
            $table->string('city', 80)->nullable();
            $table->timestamp('seen_at')->nullable();
            $table->timestamps();

            $table->unique(['profile_id', 'star_key']);
        });

        // An event made by the team, a star, a city, or a hashtag made by a fan
        Schema::create('fan_groups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kind', 10);
            $table->string('name', 100);
            $table->string('key', 100);
            $table->string('city', 80)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->foreignUuid('creator_id')->nullable()->constrained('fan_profiles')->nullOnDelete();
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();

            $table->unique(['kind', 'key']);
        });

        Schema::create('fan_group_post', function (Blueprint $table) {
            $table->foreignUuid('group_id')->constrained('fan_groups')->cascadeOnDelete();
            $table->foreignUuid('post_id')->constrained('fan_posts')->cascadeOnDelete();

            $table->primary(['group_id', 'post_id']);
            $table->index('post_id');
        });

        Schema::create('fan_group_member', function (Blueprint $table) {
            $table->foreignUuid('group_id')->constrained('fan_groups')->cascadeOnDelete();
            $table->foreignUuid('profile_id')->constrained('fan_profiles')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['group_id', 'profile_id']);
            $table->index('profile_id');
        });

        // The bingo of an event. Prize and rules: one text for each language.
        Schema::create('fan_challenges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('group_id')->unique()->constrained('fan_groups')->cascadeOnDelete();
            $table->json('cells');
            $table->json('prize')->nullable();
            $table->json('rules')->nullable();
            $table->timestamps();
        });

        Schema::create('fan_challenge_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('challenge_id')->constrained('fan_challenges')->cascadeOnDelete();
            $table->foreignUuid('profile_id')->constrained('fan_profiles')->cascadeOnDelete();
            $table->timestamp('rules_accepted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('won_at')->nullable();
            $table->timestamp('refused_at')->nullable();
            $table->timestamps();

            $table->unique(['challenge_id', 'profile_id']);
        });

        Schema::create('fan_challenge_cells', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('entry_id')->constrained('fan_challenge_entries')->cascadeOnDelete();
            $table->foreignUuid('post_id')->constrained('fan_posts')->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->timestamps();

            $table->unique(['entry_id', 'position']);
            $table->unique(['entry_id', 'post_id']);
        });

        // Kept when the account that reported, or was reported, is deleted
        Schema::create('fan_reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('reporter_id')->nullable()->constrained('fan_profiles')->nullOnDelete();
            $table->foreignUuid('profile_id')->nullable()->constrained('fan_profiles')->nullOnDelete();
            $table->foreignUuid('post_id')->nullable()->constrained('fan_posts')->nullOnDelete();
            $table->foreignUuid('group_id')->nullable()->constrained('fan_groups')->nullOnDelete();
            $table->string('reason', 20);
            $table->string('details', 500)->nullable();
            $table->string('decision', 20)->nullable();
            $table->timestamp('closed_at')->nullable()->index();
            $table->timestamps();
        });

        // What was decided and why, told to the fan in the app
        Schema::create('fan_notices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('profile_id')->constrained('fan_profiles')->cascadeOnDelete();
            $table->foreignUuid('post_id')->nullable()->constrained('fan_posts')->nullOnDelete();
            $table->string('kind', 20);
            $table->string('reason', 20)->nullable();
            // The star, the event or the hashtag it is about
            $table->string('subject', 120)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('contested_at')->nullable();
            $table->timestamps();

            $table->index(['profile_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['notices', 'reports', 'challenge_cells', 'challenge_entries', 'challenges', 'group_member', 'group_post', 'groups', 'wishes', 'claps', 'blocks', 'links', 'posts', 'profiles'] as $table) {
            Schema::dropIfExists('fan_'.$table);
        }
    }
};
