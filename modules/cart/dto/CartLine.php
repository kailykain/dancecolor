<?php

declare(strict_types=1);

namespace app\modules\cart\dto;

use JsonSerializable;

/**
 * Строка корзины в результате расчёта.
 */
class CartLine implements JsonSerializable
{
    public function __construct(
        public readonly int $productId,
        public readonly string $name,
        public readonly int $quantity,
        public readonly int $price,
        public readonly int $discountPercent,
        public readonly int $discountAmount,
        public readonly int $priceAfterDiscount,
        public readonly int $total,
        public readonly int|null $promotionId,
        public readonly bool $isGift,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'productId' => $this->productId,
            'name' => $this->name,
            'quantity' => $this->quantity,
            'price' => $this->price,
            'discountPercent' => $this->discountPercent,
            'discountAmount' => $this->discountAmount,
            'priceAfterDiscount' => $this->priceAfterDiscount,
            'total' => $this->total,
            'promotionId' => $this->promotionId,
            'isGift' => $this->isGift,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
