<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Story 12: categories with an Arabic and an English name, unique per language after normalisation (domain
 * invariant 11). Products (domain model) are created here because AC 12.3 and 12.4 need them; Story 3 adds their
 * use cases and routes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar', 80);
            $table->string('name_en', 80);
            $table->string('name_ar_key', 80)->unique();
            $table->string('name_en_key', 80)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_names_not_blank CHECK (btrim(name_ar) <> '' AND btrim(name_en) <> '')");

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('unit', 30);
            $table->decimal('price', 10, 2);
            $table->integer('stock_quantity');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['id', 'supplier_id']);
            $table->index(['supplier_id', 'name']);
        });
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_positive CHECK (price > 0)');
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_stock_not_negative CHECK (stock_quantity >= 0 AND stock_quantity <= 1000000)');
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_name_and_unit_not_blank CHECK (btrim(name) <> '' AND btrim(unit) <> '')");
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
