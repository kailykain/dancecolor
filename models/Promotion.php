<?php

declare(strict_types=1);

namespace app\models;

use DateTimeInterface;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * Акция каталога.
 *
 * @property int $id
 * @property string $name
 * @property int $discount_percent
 * @property string $date_from
 * @property string $date_to
 * @property int $is_active
 * @property int $priority
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property-read Category[] $categories
 */
class Promotion extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'promotion';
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
            [['name', 'discount_percent', 'date_from', 'date_to'], 'required'],
            [['name'], 'string', 'max' => 255],
            [['discount_percent'], 'integer', 'min' => 0, 'max' => 100],
            [['date_from', 'date_to'], 'date', 'format' => 'php:Y-m-d'],
            [
                ['date_to'],
                'compare',
                'compareAttribute' => 'date_from',
                'operator' => '>=',
            ],
            [['is_active'], 'boolean'],
            [['is_active'], 'default', 'value' => 1],
            [['priority'], 'integer'],
            [['priority'], 'default', 'value' => 0],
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
            'discount_percent' => 'Процент скидки',
            'date_from' => 'Действует с',
            'date_to' => 'Действует по',
            'is_active' => 'Активна',
            'priority' => 'Приоритет',
            'created_at' => 'Создано',
            'updated_at' => 'Обновлено',
        ];
    }

    /**
     * Категории, к которым привязана акция.
     */
    public function getCategories(): ActiveQuery
    {
        return $this->hasMany(Category::class, ['id' => 'category_id'])
            ->viaTable('category_promotion', ['promotion_id' => 'id']);
    }

    /**
     * Действует ли акция в указанный момент времени.
     */
    public function isActiveAt(DateTimeInterface $moment): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $date = $moment->format('Y-m-d');

        return $date >= $this->date_from && $date <= $this->date_to;
    }
}
