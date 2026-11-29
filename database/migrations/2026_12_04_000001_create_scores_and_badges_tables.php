<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scores, the league and badges (Milestone 8).
 *
 * - `scores`: one row per person per finished game, with the league points
 *   it earned. `source` is `live` (a live quiz played to the end; `pack_id`
 *   and `live_game_id` say which) or `classic` (a classic game page reported
 *   finished; `game_id` says which). `quiz_score` is the live quiz's own
 *   score. `live_game_id` is a plain column: live games are pruned after a
 *   day, the score stays. It is unique with `person_id`, so a game is never
 *   counted twice for anyone.
 * - `badges`: the badge definitions (App\Support\Badges, seeded by
 *   BadgeSeeder). Their words are in lang/en/league.php.
 * - `badge_person`: who earned which badge, and when.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->string('source', 8);                       // live, classic
            $table->foreignId('game_id')->nullable()->constrained('games')->nullOnDelete();
            $table->foreignId('pack_id')->nullable()->constrained('packs')->nullOnDelete();
            $table->unsignedBigInteger('live_game_id')->nullable();
            $table->unsignedInteger('points');
            $table->unsignedInteger('quiz_score')->nullable();
            $table->timestamp('played_at')->index();
            $table->timestamps();
            $table->index(['person_id', 'played_at']);
            $table->unique(['live_game_id', 'person_id']);
        });

        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->string('key', 32)->unique();
            $table->string('icon', 16);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('badge_person', function (Blueprint $table) {
            $table->id();
            $table->foreignId('badge_id')->constrained('badges')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->timestamp('awarded_at')->index();
            $table->timestamps();
            $table->unique(['badge_id', 'person_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('badge_person');
        Schema::dropIfExists('badges');
        Schema::dropIfExists('scores');
    }
};
