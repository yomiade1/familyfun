<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Discover, the family encyclopedia (Milestone 10): short articles on the
// three shelves, with the same reference, review and flag fields as packs.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('starter_key', 64)->nullable()->unique(); // starter articles: their key in database/data/articles/
            $table->string('title', 120);
            $table->string('shelf', 16)->index();             // bible, message, learning
            $table->string('topic', 32)->index();              // a key from config/familyfun.php article_topics
            $table->string('summary', 200)->nullable();
            $table->text('body')->nullable();                  // simple formatting (App\Support\ArticleText)
            // Reference fields, as on questions: the article's main reference.
            $table->string('ref_scripture', 64)->nullable();
            $table->foreignId('sermon_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('ref_paragraph')->nullable();
            $table->text('quote')->nullable();
            // A Message article's quotes in order: [{sermon, paragraph, quote}]; the first is also in the fields above.
            $table->json('passages')->nullable();
            $table->foreignId('pack_id')->nullable()->constrained()->nullOnDelete(); // its quiz
            // One optional picture, resized on upload and kept on the install.
            $table->string('image', 120)->nullable();
            $table->unsignedSmallInteger('image_width')->nullable();
            $table->unsignedSmallInteger('image_height')->nullable();
            $table->string('image_alt', 160)->nullable();
            // When and where, for the timeline and the atlas.
            $table->smallInteger('year')->nullable();          // negative before Christ
            $table->boolean('year_about')->default(false);
            $table->string('place', 80)->nullable();
            $table->decimal('lat', 8, 5)->nullable();
            $table->decimal('lon', 8, 5)->nullable();
            $table->foreignId('author_id')->nullable()->constrained('people')->nullOnDelete();
            $table->string('status', 16)->default('draft')->index(); // draft, pending, approved, rejected
            $table->foreignId('approved_by')->nullable()->constrained('people')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('starter')->default(false);
            $table->json('draft')->nullable();
            // Review (content rule 3).
            $table->string('origin', 16)->default('family');
            $table->string('review_state', 16)->default('unreviewed')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('people')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
