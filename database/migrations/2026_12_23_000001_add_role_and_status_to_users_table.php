<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Story 13: an account's role and status, with domain invariants 2 and 7 held by the database as well.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 120)->change();
            $table->string('email', 254)->change();
            $table->string('role', 16)->after('password');
            $table->string('status', 16)->default('active')->after('role');
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'supplier', 'store'))");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_status_check CHECK (status IN ('active', 'suspended'))");
        DB::statement('ALTER TABLE users ADD CONSTRAINT users_email_normalised_check CHECK (email = lower(btrim(email)))');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_email_normalised_check');
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_status_check');
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_role_check');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'status']);
            $table->string('name')->change();
            $table->string('email')->change();
        });
    }
};
