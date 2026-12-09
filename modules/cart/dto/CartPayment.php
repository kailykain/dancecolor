<?php

declare(strict_types=1);

namespace app\modules\cart\dto;

use JsonSerializable;

/**
 * Платёж по юрлицу в результате расчёта.
 */
class CartPayment implements JsonSerializable
{
    public function __construct(
        public readonly int $legalEntityId,
        public readonly string $legalEntityName,
        public readonly int $total,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'legalEntityId' => $this->legalEntityId,
            'legalEntityName' => $this->legalEntityName,
            'total' => $this->total,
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
