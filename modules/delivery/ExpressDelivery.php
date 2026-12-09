<?php

declare(strict_types=1);

namespace app\modules\delivery;

/**
 * Экспресс-доставка: всегда фиксированная стоимость.
 */
class ExpressDelivery implements DeliveryMethodInterface
{
    public function __construct(private readonly int $cost = 500)
    {
    }

    /**
     * {@inheritdoc}
     */
    public function getType(): DeliveryType
    {
        return DeliveryType::EXPRESS;
    }

    /**
     * {@inheritdoc}
     */
    public function getCost(int $orderAmountBeforeDiscounts): int
    {
        return $this->cost;
    }
}
