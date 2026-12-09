<?php

declare(strict_types=1);

use yii\db\Migration;

/**
 * Заполняет базу тестовыми данными для проверки сервиса расчёта корзины.
 *
 * 2 юрлица, 7 категорий (до 3 уровней), 15 товаров, 5 акций,
 * 3 промокода, 2 правила подарка.
 */
class m251209_194800_seed_catalog_data extends Migration
{
    private const DATE_FROM = '2020-01-01';
    private const DATE_TO = '2035-12-31';

    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        $now = date('Y-m-d H:i:s');

        $this->seedLegalEntities($now);
        $this->seedCategories($now);
        $this->seedProducts($now);
        $this->seedProductCategories();
        $this->seedPromotions($now);
        $this->seedCategoryPromotions();
        $this->seedPromoCodes($now);
        $this->seedGiftRules($now);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown(): void
    {
        $this->delete('product_category', ['product_id' => range(1, 15)]);
        $this->delete('category_promotion', ['promotion_id' => range(1, 5)]);
        $this->delete('gift_rule', ['id' => [1, 2]]);
        $this->delete('promo_code', ['id' => [1, 2, 3]]);
        $this->delete('promotion', ['id' => range(1, 5)]);
        $this->delete('product', ['id' => range(1, 15)]);
        $this->delete('category', ['id' => range(1, 7)]);
        $this->delete('legal_entity', ['id' => [1, 2]]);
    }

    private function seedLegalEntities(string $now): void
    {
        $this->batchInsert('legal_entity', ['id', 'name', 'created_at', 'updated_at'], [
            [1, 'ООО «Спортпит»', $now, $now],
            [2, 'ИП Иванов И.И.', $now, $now],
        ]);
    }

    private function seedCategories(string $now): void
    {
        // 3 уровня: Спортивное питание -> Протеины -> Сывороточный протеин.
        // Категория «Мерч» скрыта (is_active = 0) — её акция применяться не должна.
        $this->batchInsert(
            'category',
            ['id', 'name', 'parent_id', 'is_active', 'priority', 'created_at', 'updated_at'],
            [
                [1, 'Спортивное питание', null, 1, 0, $now, $now],
                [2, 'Протеины', 1, 1, 0, $now, $now],
                [3, 'Сывороточный протеин', 2, 1, 0, $now, $now],
                [4, 'Гейнеры', 1, 1, 0, $now, $now],
                [5, 'Витамины', null, 1, 0, $now, $now],
                [6, 'Спортивная одежда', null, 1, 0, $now, $now],
                [7, 'Мерч', null, 0, 0, $now, $now],
            ],
        );
    }

    private function seedProducts(string $now): void
    {
        // Товары 1-10 — юрлицо 1, товары 11-15 — юрлицо 2.
        $this->batchInsert(
            'product',
            ['id', 'name', 'price', 'legal_entity_id', 'is_active', 'created_at', 'updated_at'],
            [
                [1, 'Протеин Whey Gold', 3200, 1, 1, $now, $now],
                [2, 'Протеин Isolate Pro', 4500, 1, 1, $now, $now],
                [3, 'Протеин Casein Night', 3800, 1, 1, $now, $now],
                [4, 'Гейнер Mass Gainer 5 кг', 2900, 1, 1, $now, $now],
                [5, 'Гейнер Super Mass', 3400, 1, 1, $now, $now],
                [6, 'Витамин D3', 900, 1, 1, $now, $now],
                [7, 'Омега-3', 1200, 1, 1, $now, $now],
                [8, 'Креатин моногидрат', 1500, 1, 1, $now, $now],
                [9, 'BCAA 2:1:1', 2100, 1, 1, $now, $now],
                [10, 'L-карнитин', 1300, 1, 1, $now, $now],
                [11, 'Худи оверсайз', 3500, 2, 1, $now, $now],
                [12, 'Шорты тренировочные', 2200, 2, 1, $now, $now],
                [13, 'Кепка', 1200, 2, 1, $now, $now],
                [14, 'Шейкер 700 мл', 700, 2, 1, $now, $now],
                [15, 'Бинты для запястий', 1600, 2, 1, $now, $now],
            ],
        );
    }

    private function seedProductCategories(): void
    {
        $this->batchInsert('product_category', ['product_id', 'category_id'], [
            [1, 3],
            [2, 3],
            [3, 2],
            [4, 4],
            [5, 4],
            [6, 5],
            [7, 5],
            [8, 2],
            [9, 2],
            [10, 2],
            [11, 6],
            [12, 6],
            [13, 7],
            [14, 7],
            [15, 6],
        ]);
    }

    private function seedPromotions(string $now): void
    {
        // Акция 2 (приоритет 20) должна выигрывать у акции 1 (приоритет 10)
        // для товаров категории «Сывороточный протеин».
        // Акция 5 привязана к скрытой категории «Мерч» и применяться не должна.
        $this->batchInsert(
            'promotion',
            [
                'id',
                'name',
                'discount_percent',
                'date_from',
                'date_to',
                'is_active',
                'priority',
                'created_at',
                'updated_at',
            ],
            [
                [1, 'Скидка на протеины 10%', 10, self::DATE_FROM, self::DATE_TO, 1, 10, $now, $now],
                [2, 'Скидка на сывороточный протеин 12%', 12, self::DATE_FROM, self::DATE_TO, 1, 20, $now, $now],
                [3, 'Скидка на гейнеры 15%', 15, self::DATE_FROM, self::DATE_TO, 1, 10, $now, $now],
                [4, 'Скидка на витамины 7%', 7, self::DATE_FROM, self::DATE_TO, 1, 10, $now, $now],
                [5, 'Скидка на мерч 50%', 50, self::DATE_FROM, self::DATE_TO, 1, 10, $now, $now],
            ],
        );
    }

    private function seedCategoryPromotions(): void
    {
        $this->batchInsert('category_promotion', ['category_id', 'promotion_id'], [
            [2, 1],
            [3, 2],
            [4, 3],
            [5, 4],
            [7, 5],
        ]);
    }

    private function seedPromoCodes(string $now): void
    {
        // EXPIRED активен, но срок истёк — не должен применяться.
        $this->batchInsert(
            'promo_code',
            [
                'id',
                'name',
                'code',
                'discount_percent',
                'date_from',
                'date_to',
                'min_order_amount',
                'is_active',
                'created_at',
                'updated_at',
            ],
            [
                [1, 'Летняя скидка', 'SALE5', 5, self::DATE_FROM, self::DATE_TO, 0, 1, $now, $now],
                [2, 'Крупная скидка', 'BIG10', 10, self::DATE_FROM, self::DATE_TO, 5000, 1, $now, $now],
                [3, 'Просроченный промокод', 'EXPIRED', 20, '2020-01-01', '2020-12-31', 0, 1, $now, $now],
            ],
        );
    }

    private function seedGiftRules(string $now): void
    {
        // Подарок один: выбирается правило с максимально доступным порогом.
        // При сумме от 8000 — случайный товар, от 3000 — «Шейкер 700 мл».
        $this->batchInsert(
            'gift_rule',
            ['id', 'product_id', 'min_order_amount', 'is_active', 'created_at', 'updated_at'],
            [
                [1, 14, 3000, 1, $now, $now],
                [2, null, 8000, 1, $now, $now],
            ],
        );
    }
}
