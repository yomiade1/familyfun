<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Quiz packs, their questions with reference fields, and flags.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packs', function (Blueprint $table) {
            $table->id();
            $table->string('starter_key', 64)->nullable()->unique(); // starter packs: their key in database/data/packs/
            $table->string('title', 120);
            $table->string('shelf', 16)->index();            // bible, message, learning
            $table->string('cover', 16)->default('🎲');       // an emoji
            $table->unsignedSmallInteger('seconds')->default(15);
            $table->string('description', 500)->nullable();
            $table->foreignId('author_id')->nullable()->constrained('people')->nullOnDelete();
            $table->string('status', 16)->default('draft')->index(); // draft, pending, approved, rejected
            $table->foreignId('approved_by')->nullable()->constrained('people')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('starter')->default(false);
            $table->json('draft')->nullable();               // the Studio's autosaved, unpublished changes
            // Review (content rule 3).
            $table->string('origin', 16)->default('family'); // starter, family
            $table->string('review_state', 16)->default('unreviewed')->index(); // unreviewed, reviewed, flagged
            $table->foreignId('reviewed_by')->nullable()->constrained('people')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pack_id')->constrained()->cascadeOnDelete();
            $table->string('text', 255);
            $table->json('answers');                          // two to four answer texts
            $table->unsignedTinyInteger('correct');           // index into answers
            // Reference fields.
            $table->string('ref_scripture', 64)->nullable();  // for example "Daniel 6:16"
            $table->foreignId('sermon_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('ref_paragraph')->nullable();
            $table->text('quote')->nullable();                // word for word, from that paragraph
            $table->unsignedInteger('sort_order')->default(0);
            // Review.
            $table->string('origin', 16)->default('family');
            $table->string('review_state', 16)->default('unreviewed')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('people')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('flags', function (Blueprint $table) {
            $table->id();
            $table->morphs('flaggable');                      // a pack or a question
            $table->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete();
            $table->string('reason', 255);
            $table->string('resolution', 16)->nullable();     // restored, corrected, removed
            $table->foreignId('resolved_by')->nullable()->constrained('people')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flags');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('packs');
    }
};
