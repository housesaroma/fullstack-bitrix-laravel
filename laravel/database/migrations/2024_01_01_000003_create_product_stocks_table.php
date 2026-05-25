<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Остатки вынесены в отдельную 1:1 таблицу — фильтр «в наличии» через JOIN без раздувания products.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_stocks', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->primary();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamp('updated_at')->nullable();

            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->index(['quantity', 'product_id'], 'product_stocks_qty_product_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_stocks');
    }
};
