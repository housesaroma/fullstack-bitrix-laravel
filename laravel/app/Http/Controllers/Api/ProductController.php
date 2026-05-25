<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIndexRequest;
use App\Http\Resources\ProductResource;
use App\Services\ProductCatalogService;
use Illuminate\Http\JsonResponse;
use Throwable;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductCatalogService $catalogService,
    ) {}

    public function index(ProductIndexRequest $request): JsonResponse
    {
        try {
            $paginator = $this->catalogService->list($request->validated());

            return response()->json([
                'data' => ProductResource::collection($paginator->items())->resolve(),
                'meta' => [
                    'per_page' => $paginator->perPage(),
                    'current_page' => method_exists($paginator, 'currentPage')
                        ? $paginator->currentPage()
                        : null,
                    'has_more' => $paginator->hasMorePages(),
                    'next_cursor' => method_exists($paginator, 'nextCursor') && $paginator->nextCursor()
                        ? $paginator->nextCursor()->encode()
                        : null,
                    'prev_cursor' => method_exists($paginator, 'previousCursor') && $paginator->previousCursor()
                        ? $paginator->previousCursor()->encode()
                        : null,
                    'path' => $request->url(),
                ],
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Не удалось получить каталог. Повторите запрос позже.',
            ], 500);
        }
    }
}
