# Тестовое задание: Fullstack (Bitrix + Laravel)

Репозиторий для отправки работодателю: **Часть 1** (Laravel API), **Часть 2** (Bitrix), **Часть 3** ([ARCHITECTURE.md](./ARCHITECTURE.md)).

## Структура


| Путь              | Описание                                    |
| ----------------- | ------------------------------------------- |
| `laravel/`        | REST API: каталог и приём заказов из Bitrix |
| `bitrix/`         | Обработчик `OnSaleOrderSaved` (D7)          |
| `ARCHITECTURE.md` | Текстовые ответы по архитектуре             |


## Часть 1 — Laravel

### Эндпоинт

`GET /api/products`


| Параметр                 | Тип    | Описание                                                 |
| ------------------------ | ------ | -------------------------------------------------------- |
| `page`                   | int    | Страница (offset-пагинация)                              |
| `per_page`               | int    | 1–100, по умолчанию 20                                   |
| `cursor`                 | string | Keyset-пагинация (предпочтительно при больших смещениях) |
| `category_id`            | int    | Фильтр по категории                                      |
| `price_min`, `price_max` | number | Диапазон цены                                            |
| `in_stock`               | bool   | Наличие на складе (`quantity > 0`)                       |


### Пример

```http
GET /api/products?category_id=12&price_min=1000&price_max=50000&in_stock=1&per_page=20&cursor=eyJpZCI6MTAwMH0
```

### Запуск (локально)

Требуется PHP 8.2+ и Composer. На Windows без глобального PHP можно использовать portable-инструменты из `tools/` (см. скрипт `scripts/setup-windows.ps1` в репозитории).

```bash
cd laravel
composer install
cp .env.example .env   # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan test
php artisan serve
```

По умолчанию используется SQLite (`database/database.sqlite`). Для MySQL — измените `DB_*` в `.env`.

### Ключевые решения

- **Eloquent** в `ProductCatalogService` — явные связи и `with()` против N+1; узкий `select()` по колонкам.
- **Индексы** — в миграциях `products` и `product_stocks` под фильтры задания.
- **Cursor pagination** — опционально, чтобы не сканировать миллионы строк при больших `OFFSET`.
- **Валидация** — `ProductIndexRequest`, ответ 422 в JSON.
- **Тесты** — `tests/Feature/ProductApiTest.php`.

### Приём заказов (связь с Частью 2)

`POST /api/orders/webhook` — тело JSON с `bitrix_order_id`, позициями и суммой.

---

## Часть 2 — Bitrix

См. [bitrix/README.md](./bitrix/README.md).

Файлы для копирования в проект: `bitrix/local/php_interface/`.

---

## Часть 3

[ARCHITECTURE.md](./ARCHITECTURE.md)

---

## Что установить на Windows перед проверкой

На машине разработки нужны [PHP 8.2+](https://windows.php.net/download/) и [Composer](https://getcomposer.org/download/), затем команды из раздела «Запуск».