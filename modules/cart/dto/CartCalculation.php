<?php

declare(strict_types=1);

namespace app\modules\cart\dto;

use JsonSerializable;

/**
 * Итог расчёта корзины.
 */
class CartCalculation implements JsonSerializable
{
    /**
     * @param CartLine[] $items
     * @param CartPayment[] $payments
     */
    public function __construct(
        public readonly array $items,
        public readonly int $subtotal,
        public readonly CartDelivery $delivery,
        public readonly int $total,
        public readonly string|null $promoCode,
        public readonly array $payments,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'items' => array_map(
                static fn (CartLine $line): array => $line->toArray(),
                $this->items,
            ),
            'subtotal' => $this->subtotal,
            'delivery' => $this->delivery->toArray(),
            'total' => $this->total,
            'promoCode' => $this->promoCode,
            'payments' => array_map(
                static fn (CartPayment $payment): array => $payment->toArray(),
                $this->payments,
            ),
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
