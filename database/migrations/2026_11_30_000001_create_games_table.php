<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The game library: one row per game, quiz or article on a shelf.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('title', 120);
            $table->string('description', 500);
            $table->string('shelf', 16)->index();       // bible, message, learning
            $table->string('type', 16)->default('classic'); // classic, quiz, article
            $table->unsignedTinyInteger('min_age')->nullable(); // null: the page gives no age
            $table->string('players', 120)->nullable();
            $table->string('picture', 16)->nullable();   // an emoji shown on its card
            $table->string('path', 191)->nullable();     // classics: the page under public/
            $table->boolean('published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
