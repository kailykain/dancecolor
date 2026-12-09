<?php

declare(strict_types=1);

namespace app\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * Категория каталога (категории и подкатегории).
 *
 * @property int $id
 * @property string $name
 * @property int|null $parent_id
 * @property int $is_active
 * @property int $priority
 * @property string|null $created_at
 * @property string|null $updated_at
 *
 * @property-read Category|null $parent
 * @property-read Category[] $children
 * @property-read Product[] $products
 * @property-read Promotion[] $promotions
 */
class Category extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return 'category';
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
            [['name'], 'required'],
            [['name'], 'string', 'max' => 255],
            [['parent_id'], 'default', 'value' => null],
            [['parent_id'], 'integer'],
            [
                ['parent_id'],
                'exist',
                'targetClass' => self::class,
                'targetAttribute' => ['parent_id' => 'id'],
                'skipOnError' => true,
            ],
            [['parent_id'], 'validateParent'],
            [['is_active'], 'boolean'],
            [['is_active'], 'default', 'value' => 1],
            [['priority'], 'integer'],
            [['priority'], 'default', 'value' => 0],
            [
                ['name'],
                'unique',
                'targetAttribute' => ['parent_id', 'name'],
            ],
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
            'parent_id' => 'Родительская категория',
            'is_active' => 'Видимость',
            'priority' => 'Приоритет',
            'created_at' => 'Создано',
            'updated_at' => 'Обновлено',
        ];
    }

    /**
     * Родительская категория.
     */
    public function getParent(): ActiveQuery
    {
        return $this->hasOne(self::class, ['id' => 'parent_id']);
    }

    /**
     * Дочерние категории.
     */
    public function getChildren(): ActiveQuery
    {
        return $this->hasMany(self::class, ['parent_id' => 'id']);
    }

    /**
     * Товары, привязанные к категории.
     */
    public function getProducts(): ActiveQuery
    {
        return $this->hasMany(Product::class, ['id' => 'product_id'])
            ->viaTable('product_category', ['category_id' => 'id']);
    }

    /**
     * Акции, привязанные к категории.
     */
    public function getPromotions(): ActiveQuery
    {
        return $this->hasMany(Promotion::class, ['id' => 'promotion_id'])
            ->viaTable('category_promotion', ['category_id' => 'id']);
    }

    /**
     * Возвращает идентификаторы всех родительских категорий (подъём по дереву).
     *
     * @return int[]
     */
    public function getAncestorIds(): array
    {
        $ids = [];
        $parentId = $this->parent_id;

        while ($parentId !== null) {
            $parentId = (int) $parentId;

            if (in_array($parentId, $ids, true)) {
                break;
            }

            $ids[] = $parentId;

            $parent = self::find()
                ->select(['parent_id'])
                ->where(['id' => $parentId])
                ->one();
            $parentId = $parent?->parent_id;
        }

        return $ids;
    }

    /**
     * Проверяет, что родителем не выбрана сама категория или её потомок.
     */
    public function validateParent(string $attribute): void
    {
        if ($this->parent_id === null) {
            return;
        }

        $parentId = (int) $this->parent_id;

        if ($parentId === (int) $this->id) {
            $this->addError($attribute, 'Категория не может быть родителем самой себе.');

            return;
        }

        $parent = self::findOne($parentId);

        if ($parent !== null && in_array((int) $this->id, $parent->getAncestorIds(), true)) {
            $this->addError($attribute, 'Нельзя выбрать вложенную категорию в качестве родителя.');
        }
    }
}
