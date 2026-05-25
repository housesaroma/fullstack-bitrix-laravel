<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

/**
 * Слой выборки каталога.
 *
 * Почему Eloquent, а не «голый» Query Builder:
 * - Явные связи category/stock и eager loading защищают от N+1 без ручных JOIN в каждом месте.
 * - Для hot-path при 1M SKU можно заменить тело buildQuery() на DB::table() — индексы и план запроса те же.
 * - Eloquent здесь не тянет лишние сущности: select() ограничивает колонки, with() — только нужные поля связей.
 */
class ProductCatalogService
{
    private const DEFAULT_PER_PAGE = 20;

    private const MAX_PER_PAGE = 100;

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator|CursorPaginator
     */
    public function list(array $filters): LengthAwarePaginator|CursorPaginator
    {
        $query = $this->buildQuery($filters);

        $perPage = min(
            (int) ($filters['per_page'] ?? self::DEFAULT_PER_PAGE),
            self::MAX_PER_PAGE
        );

        if (! empty($filters['cursor'])) {
            return $query->cursorPaginate($perPage, ['*'], 'cursor', $filters['cursor']);
        }

        $page = max(1, (int) ($filters['page'] ?? 1));

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function buildQuery(array $filters): Builder
    {
        $query = Product::query()
            ->select([
                'products.id',
                'products.sku',
                'products.name',
                'products.category_id',
                'products.price',
                'products.is_active',
            ])
            ->where('products.is_active', true)
            ->with([
                'category:id,name,slug',
                'stock:product_id,quantity',
            ])
            ->orderBy('products.id');

        if ($categoryId = Arr::get($filters, 'category_id')) {
            $query->where('products.category_id', $categoryId);
        }

        if (Arr::has($filters, 'price_min')) {
            $query->where('products.price', '>=', $filters['price_min']);
        }

        if (Arr::has($filters, 'price_max')) {
            $query->where('products.price', '<=', $filters['price_max']);
        }

        if (array_key_exists('in_stock', $filters) && $filters['in_stock'] !== null) {
            $query->whereHas('stock', function (Builder $stockQuery) use ($filters) {
                if ($filters['in_stock']) {
                    $stockQuery->where('quantity', '>', 0);
                } else {
                    $stockQuery->where('quantity', '=', 0);
                }
            });
        }

        return $query;
    }
}
