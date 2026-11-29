<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Village (Milestone 9).
 *
 * - `notes`: left at a home's door. `kind` is `note` (an adult's words in
 *   `text`, up to 280 characters, or a ready-made phrase's key in
 *   `phrase_key`; children only ever have a phrase) or `knock` (a knock that
 *   found someone in that home away from the Village: the marker they see
 *   later). `read_at` is set when someone who lives there opens the inbox.
 * - `people.village_x`, `village_y`: where the person last stood in the
 *   Village picture; `village_seen_ms` when the Village last heard from them
 *   (they count as there for 25 seconds); `village_moved_ms` when their last
 *   step was passed on (at most four a second).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_id')->nullable()->constrained('people')->nullOnDelete();
            $table->foreignId('home_id')->constrained('homes')->cascadeOnDelete();
            $table->string('kind', 8)->default('note');     // note, knock
            $table->string('text', 280)->nullable();
            $table->string('phrase_key', 32)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['home_id', 'read_at']);
            $table->index('created_at');
        });

        Schema::table('people', function (Blueprint $table) {
            $table->unsignedSmallInteger('village_x')->nullable();
            $table->unsignedSmallInteger('village_y')->nullable();
            $table->unsignedBigInteger('village_seen_ms')->nullable();
            $table->unsignedBigInteger('village_moved_ms')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn(['village_x', 'village_y', 'village_seen_ms', 'village_moved_ms']);
        });
        Schema::dropIfExists('notes');
    }
};
