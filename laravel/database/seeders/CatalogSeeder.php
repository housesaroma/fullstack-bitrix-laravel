<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::query()->create([
            'name' => 'Электроника',
            'slug' => 'electronics',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'sku' => 'SKU-DEMO-001',
            'name' => 'Демо товар',
            'category_id' => $category->id,
            'price' => 2999.50,
            'is_active' => true,
        ]);

        ProductStock::query()->create([
            'product_id' => $product->id,
            'quantity' => 12,
        ]);
    }
}
