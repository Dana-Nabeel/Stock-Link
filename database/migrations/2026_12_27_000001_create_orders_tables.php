<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Story 6: submissions, orders, their lines and their timeline (domain model section 3a). The database holds domain
 * invariants 16 to 19, 22, 26 and 33 itself: one result per key, lines that belong to the order's supplier and never
 * change, unique references, and a history that is never deleted.
 */
return new class extends Migration
{
    private const string STATUSES = "('pending', 'confirmed', 'ready', 'completed', 'rejected', 'cancelled')";

    /** Spec 4.0 "Blank": anything left after whitespace, zero-width characters and tatweel. */
    private const string HAS_TEXT = "~ '[^[:space:]\\u0640\\u200b-\\u200d\\u2060\\ufeff]'";

    public function up(): void
    {
        Schema::create('order_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->string('idempotency_key', 100);
            $table->char('note_hash', 64);
            $table->timestamp('created_at');
            $table->unique(['store_id', 'idempotency_key']);
            $table->unique(['id', 'store_id']);
        });
        DB::statement("ALTER TABLE order_submissions ADD CONSTRAINT order_submissions_key_format CHECK (idempotency_key ~ '^[A-Za-z0-9_-]{8,100}$')");

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('submission_id');
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->string('reference_number', 18)->unique();
            $table->string('status', 16)->default('pending');
            $table->decimal('total_amount', 20, 2);
            $table->text('notes')->nullable();
            $table->timestamp('created_at');
            $table->foreign(['submission_id', 'store_id'])->references(['id', 'store_id'])->on('order_submissions')->restrictOnDelete();
            $table->unique(['id', 'supplier_id']);
            $table->unique(['submission_id', 'supplier_id']);
            $table->index(['store_id', 'created_at', 'id']);
            $table->index(['supplier_id', 'created_at', 'id']);
        });
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN '.self::STATUSES.')');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_reference_format CHECK (reference_number ~ '^SL-[0-9]{8}-[0-9]{6}$')");
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_total_positive CHECK (total_amount > 0)');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_notes_length CHECK (char_length(notes) <= 500)');

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('supplier_id');
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('subtotal', 18, 2);
            $table->foreign(['order_id', 'supplier_id'])->references(['id', 'supplier_id'])->on('orders')->restrictOnDelete();
            $table->foreign(['product_id', 'supplier_id'])->references(['id', 'supplier_id'])->on('products')->restrictOnDelete();
            $table->unique(['order_id', 'product_id']);
            $table->index('product_id');
        });
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_quantity_in_range CHECK (quantity > 0 AND quantity <= 1000000)');
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_unit_price_positive CHECK (unit_price > 0)');
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_subtotal_exact CHECK (subtotal = unit_price * quantity)');

        Schema::create('order_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->string('from_status', 16)->nullable();
            $table->string('to_status', 16);
            $table->foreignId('changed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reason_code', 24)->nullable();
            $table->text('reason_text')->nullable();
            $table->timestamp('changed_at');
            $table->index(['order_id', 'id']);
        });
        DB::statement('ALTER TABLE order_status_changes ADD CONSTRAINT order_status_changes_statuses_check CHECK (to_status IN '.self::STATUSES.' AND (from_status IS NULL OR from_status IN '.self::STATUSES.'))');
        DB::statement("ALTER TABLE order_status_changes ADD CONSTRAINT order_status_changes_reason_check CHECK (reason_code IS NULL OR reason_code IN ('supplier_reason', 'expired', 'supplier_deactivated', 'store_deactivated'))");
        DB::statement("ALTER TABLE order_status_changes ADD CONSTRAINT order_status_changes_reason_text_check CHECK (reason_code IS DISTINCT FROM 'supplier_reason' OR (reason_text IS NOT NULL AND reason_text ".self::HAS_TEXT.'))');

        Schema::create('order_reference_counters', function (Blueprint $table) {
            $table->date('day')->primary();
            $table->integer('last_value');
        });
        DB::statement('ALTER TABLE order_reference_counters ADD CONSTRAINT order_reference_counters_range CHECK (last_value BETWEEN 1 AND 999999)');

        // OR REPLACE: `migrate:fresh` drops tables but keeps functions.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION refuse_history_change() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION '% on % is not allowed', TG_OP, TG_TABLE_NAME;
            END $$;
            CREATE TRIGGER orders_never_deleted BEFORE DELETE ON orders FOR EACH ROW EXECUTE FUNCTION refuse_history_change();
            CREATE TRIGGER order_items_never_changed BEFORE UPDATE OR DELETE ON order_items FOR EACH ROW EXECUTE FUNCTION refuse_history_change();
            CREATE TRIGGER order_status_changes_never_changed BEFORE UPDATE OR DELETE ON order_status_changes FOR EACH ROW EXECUTE FUNCTION refuse_history_change();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('order_reference_counters');
        Schema::dropIfExists('order_status_changes');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('order_submissions');
        DB::statement('DROP FUNCTION IF EXISTS refuse_history_change()');
    }
};
