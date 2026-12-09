<?php

declare(strict_types=1);

namespace app\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * Товар каталога.
 *
 * @property int $id
 * @property string $name
 * @property int $price
 * @property int $legal_entity_id
 * @property int $is_active
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property-read LegalEntity|null $legalEntity
 * @property-read Category[] $categories
 */
class Product extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'product';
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
            [['name', 'price', 'legal_entity_id'], 'required'],
            [['name'], 'string', 'max' => 255],
            [['price'], 'integer', 'min' => 0],
            [['legal_entity_id'], 'integer'],
            [
                ['legal_entity_id'],
                'exist',
                'targetClass' => LegalEntity::class,
                'targetAttribute' => ['legal_entity_id' => 'id'],
                'skipOnError' => true,
            ],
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
            'price' => 'Цена',
            'legal_entity_id' => 'Юрлицо',
            'is_active' => 'Активен',
            'created_at' => 'Создано',
            'updated_at' => 'Обновлено',
        ];
    }

    /**
     * Юрлицо, которому принадлежит товар.
     */
    public function getLegalEntity(): ActiveQuery
    {
        return $this->hasOne(LegalEntity::class, ['id' => 'legal_entity_id']);
    }

    /**
     * Категории, к которым относится товар.
     */
    public function getCategories(): ActiveQuery
    {
        return $this->hasMany(Category::class, ['id' => 'category_id'])
            ->viaTable('product_category', ['product_id' => 'id']);
    }
}
