<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A browser an adult has signed in on. One browser token can be remembered
// for several adults (a shared family tablet): one row for each.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->string('token_hash', 64)->index();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['token_hash', 'person_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
