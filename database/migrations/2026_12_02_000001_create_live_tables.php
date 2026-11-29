<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The live quiz (Milestone 6): a game, its players and their answers.
 *
 * Instants the game is timed by are kept as whole milliseconds since 1970
 * (`*_ms`), so the server's fair-timing rules work the same on SQLite and
 * PostgreSQL. `version` goes up by one at every change of state; a change is
 * made only if the version is still the one it was read at, so two requests
 * can never both advance the game.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_games', function (Blueprint $table) {
            $table->id();
            $table->string('code', 6);
            $table->foreignId('pack_id')->constrained('packs');
            $table->foreignId('host_id')->constrained('people');
            $table->string('state', 10)->default('lobby'); // lobby, question, reveal, board, finished
            $table->json('question_ids');
            $table->integer('question_index')->default(-1);
            $table->unsignedInteger('seconds');
            $table->unsignedBigInteger('started_at_ms')->nullable(); // when the current question's answers open
            $table->unsignedBigInteger('state_at_ms');
            $table->unsignedBigInteger('host_seen_ms');
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('expires_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['code', 'finished_at']);
            $table->index('finished_at');
        });

        // A code is unique among unfinished games.
        DB::statement('CREATE UNIQUE INDEX live_games_open_code_unique ON live_games (code) WHERE finished_at IS NULL');

        Schema::create('live_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_game_id')->constrained('live_games')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people');
            $table->integer('score')->default(0);
            $table->unsignedInteger('streak')->default(0);
            $table->boolean('connected')->default(true);
            $table->unsignedBigInteger('seen_ms');
            $table->timestamps();
            $table->unique(['live_game_id', 'person_id']);
        });

        Schema::create('live_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_player_id')->constrained('live_players')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions');
            $table->unsignedInteger('question_index');
            $table->unsignedTinyInteger('choice');
            $table->unsignedInteger('elapsed_ms');
            $table->boolean('correct');
            $table->unsignedInteger('points');
            $table->timestamps();
            $table->unique(['live_player_id', 'question_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_answers');
        Schema::dropIfExists('live_players');
        Schema::dropIfExists('live_games');
    }
};
