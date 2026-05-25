<?php

use Bitrix\Main\EventManager;
use Bitrix\Main\Loader;
use Local\EventHandlers\OrderExportHandler;

/**
 * Подключение автозагрузки классов из /local/php_interface/lib
 */
Loader::registerAutoLoadClasses(null, [
    OrderExportHandler::class => '/local/php_interface/lib/EventHandlers/OrderExportHandler.php',
]);

EventManager::getInstance()->addEventHandler(
    'sale',
    'OnSaleOrderSaved',
    static function ($orderId) {
        // Событие может передавать ID или объект — нормализуем.
        if (is_object($orderId) && method_exists($orderId, 'getId')) {
            $orderId = (int) $orderId->getId();
        }

        OrderExportHandler::onOrderSaved((int) $orderId);
    }
);
