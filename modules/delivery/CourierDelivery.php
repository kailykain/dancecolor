<?php

declare(strict_types=1);

namespace app\modules\delivery;

/**
 * Доставка курьером: фиксированная стоимость, бесплатно от заданной суммы заказа.
 *
 * Стоимость зависит от суммы заказа до применения скидок.
 */
class CourierDelivery implements DeliveryMethodInterface
{
    public function __construct(
        private readonly int $cost = 300,
        private readonly int $freeFromAmount = 5000,
    ) {
    }

    /**
     * {@inheritdoc}
     */
    public function getType(): DeliveryType
    {
        return DeliveryType::COURIER;
    }

    /**
     * {@inheritdoc}
     */
    public function getCost(int $orderAmountBeforeDiscounts): int
    {
        return $orderAmountBeforeDiscounts >= $this->freeFromAmount ? 0 : $this->cost;
    }
}
