<?php

namespace Local\EventHandlers;

use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Diag\Logger;
use Bitrix\Main\Web\HttpClient;
use Bitrix\Main\Web\Json;
use Bitrix\Sale\Order;

/**
 * Часть 2: обработчик сохранения заказа в Bitrix → HTTP в Laravel API.
 *
 * Подключение (D7, ядро Bitrix):
 * В /local/php_interface/init.php:
 *
 * use Bitrix\Main\EventManager;
 * use Local\EventHandlers\OrderExportHandler;
 *
 * EventManager::getInstance()->addEventHandler(
 *     'sale',
 *     'OnSaleOrderSaved',
 *     [OrderExportHandler::class, 'onOrderSaved']
 * );
 *
 * Фоновая отправка (не блокировать пользователя):
 * 1. В onOrderSaved только пишем задачу в HL-блок / очередь (ID заказа + payload hash).
 * 2. Агент Bitrix (\CAgent) или cron каждые N секунд читает очередь и вызывает sendToLaravel().
 * 3. При недоступности API — экспоненциальный backoff, заказ в Bitrix уже сохранён.
 * Альтернатива: RabbitMQ/Redis queue + воркер на стороне Laravel, Bitrix только enqueue.
 */
final class OrderExportHandler
{
    private const MODULE_ID = 'local.order_export';

    private const LOG_FILE = 'order_export.log';

    /**
     * @param  int  $orderId  ID заказа после сохранения
     */
    public static function onOrderSaved(int $orderId): void
    {
        if ($orderId <= 0) {
            return;
        }

        try {
            $payload = self::buildPayload($orderId);
            if ($payload === null) {
                return;
            }

            // Синхронный вариант для тестового задания — ошибки глотаем, пользователю не показываем.
            // В проде: self::enqueue($orderId, $payload); return;
            self::sendToLaravel($payload);
        } catch (\Throwable $exception) {
            self::logError('onOrderSaved failed', $orderId, $exception);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function buildPayload(int $orderId): ?array
    {
        if (! class_exists(Order::class)) {
            return null;
        }

        $order = Order::load($orderId);
        if (! $order) {
            return null;
        }

        $items = [];
        $basket = $order->getBasket();
        if ($basket) {
            foreach ($basket->getBasketItems() as $item) {
                $items[] = [
                    'product_id' => (int) $item->getProductId(),
                    'quantity' => (float) $item->getQuantity(),
                    'price' => (float) $item->getPrice(),
                ];
            }
        }

        return [
            'bitrix_order_id' => $orderId,
            'account_number' => $order->getField('ACCOUNT_NUMBER'),
            'status_id' => $order->getField('STATUS_ID'),
            'price' => (float) $order->getPrice(),
            'currency' => $order->getCurrency(),
            'user_id' => (int) $order->getUserId(),
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function sendToLaravel(array $payload): bool
    {
        $endpoint = Option::get(self::MODULE_ID, 'laravel_webhook_url', '');
        $token = Option::get(self::MODULE_ID, 'laravel_api_token', '');

        if ($endpoint === '') {
            self::logError('Laravel endpoint is not configured', (int) ($payload['bitrix_order_id'] ?? 0));

            return false;
        }

        $client = new HttpClient([
            'socketTimeout' => 3,
            'streamTimeout' => 5,
            'redirect' => false,
        ]);

        if ($token !== '') {
            $client->setHeader('Authorization', 'Bearer '.$token);
        }
        $client->setHeader('Content-Type', 'application/json');

        $body = Json::encode($payload);
        $success = $client->post($endpoint, $body);
        $status = (int) $client->getStatus();

        if (! $success || $status < 200 || $status >= 300) {
            self::logError(
                'Laravel API unavailable or returned error',
                (int) ($payload['bitrix_order_id'] ?? 0),
                null,
                ['http_status' => $status, 'response' => $client->getResult()]
            );

            return false;
        }

        return true;
    }

    private static function logError(
        string $message,
        int $orderId,
        ?\Throwable $exception = null,
        array $context = []
    ): void {
        $logger = Logger::create(self::LOG_FILE);
        $logger->error($message, array_merge([
            'order_id' => $orderId,
            'exception' => $exception?->getMessage(),
        ], $context));

        if (class_exists(Application::class)) {
            Application::getInstance()->getExceptionHandler()->writeToLog($exception);
        }
    }
}
