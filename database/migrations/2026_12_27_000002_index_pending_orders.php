<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/* Story 7: the expiry job looks for old `pending` orders every minute; this index holds only those. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("CREATE INDEX orders_pending_created_at ON orders (created_at, id) WHERE status = 'pending'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS orders_pending_created_at');
    }
};
