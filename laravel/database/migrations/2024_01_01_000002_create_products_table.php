<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Основная таблица каталога (~1M SKU).
 *
 * Индексы под типичные фильтры из GET /api/products:
 * - category_id + price + is_active — составной для фильтрации и сортировки по цене внутри категории
 * - price — диапазон цены без категории
 * - is_active — отсечение неактивных SKU на уровне БД
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 64)->unique();
            $table->string('name', 512);
            $table->unsignedBigInteger('category_id');
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('category_id')->references('id')->on('categories');

            $table->index(['category_id', 'price', 'is_active'], 'products_category_price_active_idx');
            $table->index(['price', 'is_active'], 'products_price_active_idx');
            $table->index(['is_active', 'id'], 'products_active_id_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
