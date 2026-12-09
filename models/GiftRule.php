<?php

declare(strict_types=1);

namespace app\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * Правило подарка: какой товар и от какой суммы заказа добавляется.
 *
 * Если {@see GiftRule::$product_id} не задан, подарок выбирается случайным товаром каталога.
 *
 * @property int $id
 * @property int|null $product_id
 * @property int $min_order_amount
 * @property int $is_active
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property-read Product|null $product
 */
class GiftRule extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'gift_rule';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'value' => new Expression('NOW()'),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['product_id'], 'default', 'value' => null],
            [['product_id'], 'integer'],
            [
                ['product_id'],
                'exist',
                'targetClass' => Product::class,
                'targetAttribute' => ['product_id' => 'id'],
                'skipOnError' => true,
            ],
            [['min_order_amount'], 'integer', 'min' => 0],
            [['min_order_amount'], 'default', 'value' => 0],
            [['is_active'], 'boolean'],
            [['is_active'], 'default', 'value' => 1],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'product_id' => 'Товар-подарок',
            'min_order_amount' => 'Минимальная сумма заказа',
            'is_active' => 'Активно',
            'created_at' => 'Создано',
            'updated_at' => 'Обновлено',
        ];
    }

    /**
     * Товар-подарок (если задан явно).
     */
    public function getProduct(): ActiveQuery
    {
        return $this->hasOne(Product::class, ['id' => 'product_id']);
    }
}
