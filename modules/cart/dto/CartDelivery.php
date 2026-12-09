<?php

declare(strict_types=1);

namespace app\modules\cart\dto;

use app\modules\delivery\DeliveryType;
use JsonSerializable;

/**
 * Стоимость доставки в результате расчёта.
 */
class CartDelivery implements JsonSerializable
{
    public function __construct(
        public readonly DeliveryType $type,
        public readonly int $cost,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'label' => $this->type->label(),
            'cost' => $this->cost,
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
