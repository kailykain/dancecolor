<?php

declare(strict_types=1);

namespace app\modules\delivery;

use Yii;

/**
 * Способы доставки, доступные для выбора в корзине.
 */
enum DeliveryType: string
{
    case PICKUP = 'pickup';
    case COURIER = 'courier';
    case EXPRESS = 'express';

    /**
     * Человекочитаемое название способа доставки.
     */
    public function label(): string
    {
        return match ($this) {
            self::PICKUP => 'Самовывоз',
            self::COURIER => 'Доставка курьером',
            self::EXPRESS => 'Экспресс-доставка',
        };
    }

    /**
     * Все значения способов доставки.
     *
     * @return string[]
     */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }

    /**
     * Класс реализации способа доставки.
     *
     * @return class-string<DeliveryMethodInterface>
     */
    public function getImplementationClass(): string
    {
        return match ($this) {
            self::PICKUP => PickupDelivery::class,
            self::COURIER => CourierDelivery::class,
            self::EXPRESS => ExpressDelivery::class,
        };
    }

    /**
     * Создаёт реализацию способа доставки через DI-контейнер.
     */
    public function createMethod(): DeliveryMethodInterface
    {
        /** @var DeliveryMethodInterface $method */
        $method = Yii::createObject($this->getImplementationClass());

        return $method;
    }
}
