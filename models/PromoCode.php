<?php

declare(strict_types=1);

namespace app\models;

use DateTimeInterface;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * Промокод.
 *
 * @property int $id
 * @property string $name
 * @property string $code
 * @property int $discount_percent
 * @property string $date_from
 * @property string $date_to
 * @property int $min_order_amount
 * @property int $is_active
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class PromoCode extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'promo_code';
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
            [['name', 'code', 'discount_percent', 'date_from', 'date_to'], 'required'],
            [['name'], 'string', 'max' => 255],
            [['code'], 'string', 'max' => 64],
            [['code'], 'unique'],
            [['discount_percent'], 'integer', 'min' => 0, 'max' => 100],
            [['date_from', 'date_to'], 'date', 'format' => 'php:Y-m-d'],
            [
                ['date_to'],
                'compare',
                'compareAttribute' => 'date_from',
                'operator' => '>=',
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
            'name' => 'Название',
            'code' => 'Код',
            'discount_percent' => 'Процент скидки',
            'date_from' => 'Действует с',
            'date_to' => 'Действует по',
            'min_order_amount' => 'Минимальная сумма заказа',
            'is_active' => 'Активен',
            'created_at' => 'Создано',
            'updated_at' => 'Обновлено',
        ];
    }

    /**
     * Применим ли промокод к заказу в указанный момент времени.
     */
    public function isApplicable(int $orderAmount, DateTimeInterface $moment): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $date = $moment->format('Y-m-d');

        if ($date < $this->date_from || $date > $this->date_to) {
            return false;
        }

        return $orderAmount >= $this->min_order_amount;
    }
}
