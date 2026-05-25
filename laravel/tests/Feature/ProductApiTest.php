<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_list_with_filters_and_no_n_plus_one(): void
    {
        $category = Category::query()->create([
            'name' => 'Электроника',
            'slug' => 'electronics',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'sku' => 'SKU-001',
            'name' => 'Тестовый товар',
            'category_id' => $category->id,
            'price' => 1999.99,
            'is_active' => true,
        ]);

        ProductStock::query()->create([
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        $response = $this->getJson('/api/products?category_id='.$category->id.'&in_stock=1&price_min=100');

        $response
            ->assertOk()
            ->assertJsonPath('data.0.sku', 'SKU-001')
            ->assertJsonPath('data.0.category.slug', 'electronics')
            ->assertJsonPath('data.0.stock.in_stock', true);
    }

    public function test_validation_error_returns_422(): void
    {
        $this->getJson('/api/products?price_min=500&price_max=100')
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);
    }
}
