# Bitrix — Часть 2

## Установка

1. Скопируйте содержимое `bitrix/local/` в корень сайта: `/local/` вашего Bitrix-проекта.
2. В админке или через `Option::set` задайте:
   - `local.order_export` → `laravel_webhook_url` = `https://your-api.example/api/orders/webhook`
   - `local.order_export` → `laravel_api_token` = секрет для заголовка `Authorization` (опционально)
3. Убедитесь, что модуль `sale` подключён.

## Поведение

- При сохранении заказа срабатывает `OnSaleOrderSaved`.
- Обработчик собирает payload и вызывает Laravel API.
- Любая ошибка HTTP/таймаут **логируется**, заказ в Bitrix **уже сохранён**, пользователю ошибка **не показывается**.

## Фоновая отправка (рекомендация для прода)

В `OrderExportHandler::onOrderSaved` вместо прямого `sendToLaravel()`:

1. Записать `{order_id, payload, attempts, next_retry_at}` в HL-блок или таблицу `b_order_export_queue`.
2. Агент Bitrix (`\CAgent::AddAgent`) раз в минуту вызывает метод, который забирает пачку задач и дергает API.
3. При 5xx/таймауте — увеличить `attempts`, отложить `next_retry_at` (backoff), не трогать заказ в CRM.

Так checkout не ждёт внешний сервис, а интеграция остаётся eventually consistent.
