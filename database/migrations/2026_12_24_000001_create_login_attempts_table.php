<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Story 1: consecutive failed logins per normalised email, with or without an account (domain invariant 4). The row
 * is locked for the length of one login, so parallel guesses are counted one after the other.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->string('email', 255)->primary();
            $table->unsignedSmallInteger('failed_count')->default(0);
            $table->timestamp('locked_until')->nullable();
        });

        DB::statement('ALTER TABLE login_attempts ADD CONSTRAINT login_attempts_count_check CHECK (failed_count >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};
