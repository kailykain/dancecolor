<?php

declare(strict_types=1);

namespace app\modules\delivery;

/**
 * Самовывоз — всегда бесплатно.
 */
class PickupDelivery implements DeliveryMethodInterface
{
    /**
     * {@inheritdoc}
     */
    public function getType(): DeliveryType
    {
        return DeliveryType::PICKUP;
    }

    /**
     * {@inheritdoc}
     */
    public function getCost(int $orderAmountBeforeDiscounts): int
    {
        return 0;
    }
}
