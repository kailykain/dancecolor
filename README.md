# Сервис расчёта корзины интернет-магазина

Проект представляет собой API: точка входа — HTTP-эндпоинт `POST /cart/calculate`.

- Требования задания: [`plans/Задача.txt`](plans/Задача.txt)

## О реализации

- Решения по спорным моментам задания описаны в [`plans/Задача.txt`](plans/Задача.txt) в разделе «Вопросы».
- Времени ушло примерно 4 часа.
- Практически весь код написан с помощью ИИ — что видно из [диалога разработки](docs/Диалог_разработки.md): генерация моделей, загрузчика, способов доставки, сервиса расчёта, тестов, curl-примеров и README.

Что делалось самостоятельно:

- проектирование логики расчёта корзины;
- разбор спорных мест задания и фиксация решений;
- постановка задач и уточняющих вопросов, проверка и корректировка сгенерированного кода и результатов расчёта.

## Стек

- PHP 8.2+ (в Docker-образе — 8.5), Yii 2
- MySQL 8.4
- Nginx + PHP-FPM
- Codeception 5 (тесты), PHP_CodeSniffer, PHPStan

## Требования

- Docker и Docker Compose
- Свободные порты на хосте: `8008` (приложение), `33068` (MySQL), `8003` (phpMyAdmin)

Пароли БД для этого тестового проекта уже лежат в репозитории — в `docker/secrets/db_password`
(root) и `docker/secrets/db_user_password` (пользователь `dance`), создавать их не нужно.
Секреты осознанно выложены в репозиторий, т.к. это тестовое задание. 

## Быстрый старт

### 1. Запуск контейнеров

```bash
docker compose up -d --build
```

Поднимаются сервисы:

| Сервис | Назначение | Адрес на хосте |
|---|---|---|
| `dance_test` | PHP-FPM + nginx (приложение) | http://localhost:8008 |
| `dance_db` | MySQL | localhost:33068 |
| `dance_phpmyadmin` | phpMyAdmin | http://localhost:8003 |

Приложение доступно по адресу **http://localhost:8008**.

### 2. Установка зависимостей

Установите зависимости Composer:

```bash
docker exec -w /app dance_test composer install --no-interaction
```

### 3. Применение миграций

Миграции создают схему и заполняют базу тестовыми данными:

```bash
docker exec -w /app dance_test php yii migrate --interactive=0
```

Сиды включают: 2 юрлица, 7 категорий (до 3 уровней вложенности), 15 товаров,
5 акций, 3 промокода и 2 правила подарка.

> Все PHP-команды выполняются **только внутри контейнера** `dance_test`.

## API

### `POST /cart/calculate`

Полный URL: `http://localhost:8008/cart/calculate`

**Заголовок:** `Content-Type: application/json`

**Тело запроса:**

```json
{
  "items": [
    { "productId": 1, "quantity": 2 },
    { "productId": 4, "quantity": 1 }
  ],
  "deliveryType": "courier",
  "promoCode": "SALE5",
  "isRegisteredUser": true
}
```

| Поле | Тип | Описание |
|---|---|---|
| `items` | массив | Позиции корзины, минимум 1 |
| `items[].productId` | int | id товара из каталога |
| `items[].quantity` | int | количество, минимум 1 |
| `deliveryType` | string | `pickup` / `courier` / `express` |
| `promoCode` | string\|null | код промокода (необязательно) |
| `isRegisteredUser` | bool | зарегистрирован ли пользователь (скидка 5%) |

**Успешный ответ (`200`):**

```json
{
  "success": true,
  "data": {
    "items": [
      {
        "productId": 1,
        "name": "Протеин Whey Gold",
        "quantity": 2,
        "price": 3200,
        "discountPercent": 17,
        "discountAmount": 1088,
        "priceAfterDiscount": 2656,
        "total": 5312,
        "promotionId": 2,
        "isGift": false
      }
    ],
    "subtotal": 5312,
    "delivery": { "type": "courier", "label": "Доставка курьером", "cost": 0 },
    "total": 5312,
    "promoCode": "SALE5",
    "payments": [
      { "legalEntityId": 1, "legalEntityName": "ООО «Спортпит»", "total": 5312 }
    ]
  }
}
```

**Ошибка валидации (`422`):**

```json
{
  "success": false,
  "errors": {
    "items": ["Позиции корзины cannot be blank."],
    "deliveryType": ["Способ доставки cannot be blank."]
  }
}
```

Коды ответа: `200` — успех, `422` — ошибки валидации, `405` — метод не POST, `500` — внутренняя ошибка.

**Пример через curl:**

```bash
curl -X POST http://localhost:8008/cart/calculate \
  -H 'Content-Type: application/json' \
  -d '{
    "items": [{"productId": 1, "quantity": 2}],
    "deliveryType": "courier",
    "promoCode": "SALE5",
    "isRegisteredUser": true
  }'
```

### Логика расчёта

- Акция выбирается по приоритету с учётом родительских категорий товара; скидки акций **не суммируются**. Акция скрытой категории (`is_active = 0`) не применяется.
- Скидка 5% зарегистрированному пользователю применяется **только к товарам без акции**.
- Промокод суммируется с остальными скидками и применяется, если активен, попадает в срок и сумма заказа не меньше `min_order_amount`.
- Подарок — один, по максимально доступному порогу суммы заказа (до скидок); если у правила `product_id = null`, товар выбирается случайно.
- Стоимость доставки зависит от суммы заказа **до скидок** и **не относится** ни к одному юрлицу (в ответе — отдельный блок `delivery`).
- В конце сумма разбивается на платежи по юрлицам (`payments`).

## Тесты

Тесты — Codeception. Запускаются внутри контейнера `dance_test`.

### Подготовка тестовой БД

Тесты используют отдельную БД `dance_test`. Если она ещё не создана:

```bash
# Создать БД и выдать права пользователю dance
docker exec -i dance_db sh -c 'mysql -uroot -p"$(cat /run/secrets/db_password)"' <<'SQL'
CREATE DATABASE IF NOT EXISTS dance_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON dance_test.* TO 'dance'@'%';
FLUSH PRIVILEGES;
SQL

# Накатить схему и сиды на тестовую БД
docker exec -w /app dance_test php tests/Support/bin/yii migrate --interactive=0
```

### Запуск тестов

```bash
# Сгенерировать классы тестеров (обязательно перед первым запуском)
docker exec -w /app dance_test ./vendor/bin/codecept build

# Все сьюты
docker exec -w /app dance_test ./vendor/bin/codecept run

# Отдельный сьют
docker exec -w /app dance_test ./vendor/bin/codecept run Functional
docker exec -w /app dance_test ./vendor/bin/codecept run Unit
docker exec -w /app dance_test ./vendor/bin/codecept run Acceptance

# Один тест
docker exec -w /app dance_test ./vendor/bin/codecept run Functional CartControllerCest
```

Структура тестов:

- `tests/Functional/CartControllerCest.php` — тесты эндпоинта `cart/calculate`
  (успешный расчёт, валидация, неизвестный способ доставки, несуществующий товар).
- `tests/Unit` — юнит-тесты моделей и виджетов.
- `tests/Acceptance` — смоук-тесты страниц.

> Классы тестеров Codeception генерируются командой `codecept build`. В проекте
> настроен автозапуск генерации перед статическим анализом (см. ниже).

## Проверки качества кода

```bash
# Стиль кода (PHP_CodeSniffer)
docker exec -w /app dance_test ./vendor/bin/phpcs

# Автоисправление стиля
docker exec -w /app dance_test ./vendor/bin/phpcbf

# Генерация классов тестеров + статический анализ (PHPStan)
docker exec -w /app dance_test composer static
```

## Структура проекта

```
controllers/            Контроллеры (CartController — API-эндпоинт)
models/                 ActiveRecord-модели каталога (Product, Category, LegalEntity,
                        Promotion, PromoCode, GiftRule)
modules/cart/           Модуль корзины
  forms/                Входные формы (CartForm, CartItemForm)
  dto/                  DTO ответа (CartCalculation, CartLine, CartPayment, CartDelivery)
  service/              Сервис расчёта (CartCalculator)
modules/delivery/       Способы доставки (интерфейс, enum, реализации)
migrations/             Миграции БД (схема и сиды)
config/                 Конфигурация (web.php, console.php, test.php, db.php, test_db.php)
tests/                  Тесты Codeception (Acceptance, Functional, Unit)
plans/                  Описание задания и планы
web/                    Точка входа
```

## Заметки

- Часовой пояс приложения — `Europe/Moscow`; сессионная таймзона MySQL выставлена в `+03:00`.
- Цены — в целых рублях.
- Изменения схемы БД — только через миграции (`yii migrate/create`, `yii migrate`).
