<?php

declare(strict_types=1);

namespace app\modules\cart\forms;

use app\models\Product;
use yii\base\Model;

/**
 * Позиция корзины (входные данные).
 */
class CartItemForm extends Model
{
    public int|string|null $productId = null;
    public int|string|null $quantity = null;

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['productId', 'quantity'], 'required'],
            [['productId'], 'integer'],
            [
                ['productId'],
                'exist',
                'targetClass' => Product::class,
                'targetAttribute' => ['productId' => 'id'],
                'skipOnError' => true,
            ],
            [['quantity'], 'integer', 'min' => 1],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'productId' => 'Товар',
            'quantity' => 'Количество',
        ];
    }
}
