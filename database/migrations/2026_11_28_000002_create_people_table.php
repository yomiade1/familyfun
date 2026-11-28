<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The first steward is made by first-run setup in Milestone 2. Milestone 3
// adds the remaining columns from the build plan (home_id, guardian_id,
// birth_year) in its own migration.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64);
            $table->string('avatar', 32);
            $table->string('role', 16)->index();
            $table->string('pin_hash')->nullable();
            $table->boolean('active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
