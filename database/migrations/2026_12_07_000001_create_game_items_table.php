<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The items the Bible and Message games are played from (Milestone 11): one
// row per quote, sermon, verse or journey stop, each with the plan's
// reference and review fields, so each is reviewed and flagged on its own.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('starter_key', 64)->nullable()->unique(); // starter items: their key in database/data/game-items/
            $table->json('data');                              // what the game needs beyond the references (App\Support\GameItems)
            // Reference fields, as on questions.
            $table->string('ref_scripture', 64)->nullable();
            $table->foreignId('sermon_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('ref_paragraph')->nullable();
            $table->text('quote')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('author_id')->nullable()->constrained('people')->nullOnDelete();
            // Review (content rule 3).
            $table->string('origin', 16)->default('family');   // starter, family
            $table->string('review_state', 16)->default('unreviewed')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('people')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_items');
    }
};
