<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Game nights (Milestone 7).
 *
 * - `game_nights`: a title, the start instant in UTC, the time zone it was
 *   entered in (a weekly night keeps that wall-clock time across a
 *   daylight-saving change), an optional weekly repeat and an optional pack.
 * - `game_night_person`: who asked to be reminded ("Remind me").
 * - `live_games.game_night_id`: the lobby a game night's host opened, so the
 *   reminder banner can offer to join it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_nights', function (Blueprint $table) {
            $table->id();
            $table->string('title', 80);
            $table->timestamp('starts_at')->index();          // UTC
            $table->string('timezone', 64);                    // the creator's, at the time of entry
            $table->string('repeat', 8)->default('none');     // none, weekly
            $table->foreignId('pack_id')->nullable()->constrained('packs')->nullOnDelete();
            $table->foreignId('created_by')->constrained('people');
            $table->timestamps();
        });

        Schema::create('game_night_person', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_night_id')->constrained('game_nights')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['game_night_id', 'person_id']);
        });

        Schema::table('live_games', function (Blueprint $table) {
            // A plain column, not a foreign key: on SQLite, adding a key would
            // rebuild live_games and its partial unique index on open codes.
            // Deleting a game night clears it (App\Models\GameNight).
            $table->unsignedBigInteger('game_night_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('live_games', function (Blueprint $table) {
            $table->dropIndex(['game_night_id']);
            $table->dropColumn('game_night_id');
        });
        Schema::dropIfExists('game_night_person');
        Schema::dropIfExists('game_nights');
    }
};
