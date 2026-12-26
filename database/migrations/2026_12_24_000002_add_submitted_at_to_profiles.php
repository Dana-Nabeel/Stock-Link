<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Story 14: when a registration entered the pending queue, set at email verification and again at re-application.
 * The queue is ordered by it (domain invariant 29). Existing verified registrations take their verification time.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['suppliers', 'stores'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->timestamp('submitted_at')->nullable();
            });

            DB::statement("UPDATE {$table} SET submitted_at = users.email_verified_at FROM users WHERE users.id = {$table}.user_id");
            DB::statement("CREATE INDEX {$table}_queue_index ON {$table} (submitted_at, user_id) WHERE approval_status = 'pending'");
        }
    }

    public function down(): void
    {
        foreach (['suppliers', 'stores'] as $table) {
            DB::statement("DROP INDEX IF EXISTS {$table}_queue_index");
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('submitted_at');
            });
        }
    }
};
