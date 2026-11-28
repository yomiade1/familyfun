<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The columns of `people` the build plan names for Milestone 3, plus what the
// PIN lockout needs (five wrong PINs lock a person for 15 minutes).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->foreignId('home_id')->nullable()->constrained('homes')->nullOnDelete();
            $table->foreignId('guardian_id')->nullable()->constrained('people')->nullOnDelete();
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->unsignedSmallInteger('pin_failures')->default(0);
            $table->timestamp('locked_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropConstrainedForeignId('guardian_id');
            $table->dropConstrainedForeignId('home_id');
            $table->dropColumn(['birth_year', 'pin_failures', 'locked_until']);
        });
    }
};
