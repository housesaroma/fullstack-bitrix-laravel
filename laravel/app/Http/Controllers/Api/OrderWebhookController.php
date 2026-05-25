<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderWebhookRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

/**
 * Приём заказов из Bitrix (Часть 2 — целевой endpoint для HTTP-запроса).
 */
class OrderWebhookController extends Controller
{
    public function store(OrderWebhookRequest $request): JsonResponse
    {
        $payload = $request->validated();

        Log::info('order.received_from_bitrix', [
            'bitrix_order_id' => $payload['bitrix_order_id'],
            'account_number' => $payload['account_number'] ?? null,
        ]);

        // Здесь: запись в локальную БД, постановка в очередь синхронизации с Bitrix24 CRM.

        return response()->json([
            'status' => 'accepted',
            'bitrix_order_id' => $payload['bitrix_order_id'],
        ], 202);
    }
}
