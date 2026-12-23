<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Story 13: one profile per applicant (domain invariant 6). Suppliers must keep a licence number; a store may leave it
 * empty (invariant 7). A rejection always has a reason, and every decision names who made it and when.
 */
return new class extends Migration
{
    /** Spec 4.0 "Blank": anything left after whitespace, zero-width characters and tatweel. */
    private const string HAS_TEXT = "~ '[^[:space:]\\u0640\\u200b-\\u200d\\u2060\\ufeff]'";

    public function up(): void
    {
        foreach (['suppliers', 'stores'] as $table) {
            Schema::create($table, function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users');
                $table->string('business_name', 150);
                $table->string('license_number', 50)->nullable();
                $table->string('phone', 20);
                $table->string('approval_status', 16)->default('pending');
                $table->text('rejection_reason')->nullable();
                $table->foreignId('decided_by')->nullable()->constrained('users');
                $table->timestamp('decided_at')->nullable();
                $table->ipAddress('registered_ip');
                $table->timestamps();
                $table->index(['approval_status', 'created_at', 'id']);
            });

            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_approval_status_check CHECK (approval_status IN ('pending', 'approved', 'rejected'))");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_business_name_check CHECK (business_name ".self::HAS_TEXT.')');
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_phone_check CHECK (phone ".self::HAS_TEXT.')');
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_license_number_check CHECK (license_number IS NULL OR license_number ".self::HAS_TEXT.')');
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_rejection_reason_check CHECK (approval_status <> 'rejected' OR (rejection_reason IS NOT NULL AND rejection_reason ".self::HAS_TEXT.'))');
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_decision_check CHECK ((approval_status = 'pending') = (decided_by IS NULL AND decided_at IS NULL))");
        }

        DB::statement('ALTER TABLE suppliers ALTER COLUMN license_number SET NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
        Schema::dropIfExists('suppliers');
    }
};
