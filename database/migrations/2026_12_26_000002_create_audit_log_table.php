<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Spec 4.1 "Audit records", domain invariant 34: who changed what and when, with old and new values. Rows are only
 * ever inserted; they never hold passwords, tokens or plain email addresses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('action', 60);
            $table->string('target_type', 40);
            $table->unsignedBigInteger('target_id');
            $table->jsonb('old_values');
            $table->jsonb('new_values');
            $table->timestamp('created_at');
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
    }
};
