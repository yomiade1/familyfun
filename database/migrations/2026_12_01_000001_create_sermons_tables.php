<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The sermon catalogue (seeded on every install) and the optional full text,
// which a steward installs from the steward screens.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sermons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();        // for example 47-0412 or 65-1127B
            $table->string('title', 191);
            $table->string('date_text', 64)->nullable(); // the date as the library writes it
            $table->date('date')->nullable();            // parsed, when it can be
            $table->string('location', 120)->nullable();
            $table->string('building', 191)->nullable();
            $table->string('file', 191)->nullable();     // the sermon's file in the library
            $table->timestamps();
            $table->index('date');
        });

        Schema::create('sermon_paragraphs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sermon_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->text('text');
            $table->unique(['sermon_id', 'number']);
        });

        // A full-text index on the paragraphs.
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("CREATE VIRTUAL TABLE sermon_paragraphs_fts USING fts5(text, content='sermon_paragraphs', content_rowid='id')");
        } elseif (DB::getDriverName() === 'pgsql') {
            DB::statement("CREATE INDEX sermon_paragraphs_text_fts ON sermon_paragraphs USING gin (to_tsvector('english', text))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP TABLE IF EXISTS sermon_paragraphs_fts');
        }
        Schema::dropIfExists('sermon_paragraphs');
        Schema::dropIfExists('sermons');
    }
};
