<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Story 13: single-use email links (domain invariant 8). Only a SHA-256 hash of the token is stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('purpose', 16);
            $table->char('token_hash', 64)->unique();
            $table->timestamp('sent_at');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->index(['user_id', 'purpose']);
        });

        DB::statement("ALTER TABLE email_links ADD CONSTRAINT email_links_purpose_check CHECK (purpose IN ('verify_email', 'reapply'))");
        DB::statement('ALTER TABLE email_links ADD CONSTRAINT email_links_expiry_check CHECK (expires_at > sent_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('email_links');
    }
};
