<?php

declare(strict_types=1);

namespace app\modules\delivery;

/**
 * Способ доставки заказа.
 */
interface DeliveryMethodInterface
{
    /**
     * Тип способа доставки.
     */
    public function getType(): DeliveryType;

    /**
     * Стоимость доставки в рублях для указанной суммы заказа.
     *
     * @param int $orderAmountBeforeDiscounts сумма заказа до применения скидок
     */
    public function getCost(int $orderAmountBeforeDiscounts): int;
}
