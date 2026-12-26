<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Story 5: a store's cart, one line per product (domain invariants 14 and 31). The quantity is a whole number from 1
 * to 1,000,000 and the price seen is the product's price when the line was added (spec 4.1, AC 6.9).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->integer('quantity');
            $table->decimal('price_seen', 10, 2);
            $table->timestamps();
            $table->unique(['store_id', 'product_id']);
        });
        DB::statement('ALTER TABLE cart_items ADD CONSTRAINT cart_items_quantity_in_range CHECK (quantity > 0 AND quantity <= 1000000)');
        DB::statement('ALTER TABLE cart_items ADD CONSTRAINT cart_items_price_seen_positive CHECK (price_seen > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
