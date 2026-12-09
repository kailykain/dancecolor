<?php

declare(strict_types=1);

namespace app\modules\cart\service;

use app\models\GiftRule;
use app\models\LegalEntity;
use app\models\Product;
use app\models\PromoCode;
use app\models\Promotion;
use app\modules\cart\dto\CartCalculation;
use app\modules\cart\dto\CartDelivery;
use app\modules\cart\dto\CartLine;
use app\modules\cart\dto\CartPayment;
use app\modules\cart\forms\CartForm;
use app\modules\delivery\DeliveryType;
use DateTimeImmutable;
use DateTimeInterface;
use yii\db\Expression;

/**
 * Сервис расчёта корзины.
 */
class CartCalculator
{
    private const REGISTERED_USER_DISCOUNT = 5;

    /**
     * Рассчитывает корзину.
     */
    public function calculate(CartForm $cart, DateTimeInterface|null $now = null): CartCalculation
    {
        $now ??= new DateTimeImmutable();

        $products = $this->loadProducts($cart);
        $baseSubtotal = $this->calculateBaseSubtotal($cart, $products);

        [$promoCode, $promoPercent] = $this->resolvePromoCode($cart, $baseSubtotal, $now);

        $linesWithEntity = $this->buildLines($cart, $products, $promoPercent, $now);

        $gift = $this->resolveGift($baseSubtotal);
        if ($gift !== null) {
            $linesWithEntity[] = $gift;
        }

        $items = array_map(
            static fn (array $entry): CartLine => $entry['line'],
            $linesWithEntity,
        );

        $subtotal = 0;
        foreach ($items as $line) {
            $subtotal += $line->total;
        }

        $deliveryType = $cart->getDeliveryType() ?? DeliveryType::PICKUP;
        $deliveryCost = $deliveryType->createMethod()->getCost($baseSubtotal);

        return new CartCalculation(
            items: $items,
            subtotal: $subtotal,
            delivery: new CartDelivery($deliveryType, $deliveryCost),
            total: $subtotal + $deliveryCost,
            promoCode: $promoCode,
            payments: $this->buildPayments($linesWithEntity),
        );
    }

    /**
     * Загружает активные товары корзины, индексированные по id.
     *
     * @return array<int, Product>
     */
    private function loadProducts(CartForm $cart): array
    {
        $ids = [];
        foreach ($cart->items as $item) {
            $ids[] = (int) $item->productId;
        }

        if ($ids === []) {
            return [];
        }

        /** @var array<int, Product> $products */
        $products = Product::find()
            ->with('categories')
            ->where(['id' => $ids, 'is_active' => 1])
            ->indexBy('id')
            ->all();

        return $products;
    }

    /**
     * Сумма заказа до применения скидок.
     *
     * @param array<int, Product> $products
     */
    private function calculateBaseSubtotal(CartForm $cart, array $products): int
    {
        $subtotal = 0;
        foreach ($cart->items as $item) {
            $product = $products[(int) $item->productId] ?? null;
            if ($product === null) {
                continue;
            }

            $subtotal += $product->price * (int) $item->quantity;
        }

        return $subtotal;
    }

    /**
     * Подбирает применимый промокод.
     *
     * @return array{0: string|null, 1: int}
     */
    private function resolvePromoCode(CartForm $cart, int $baseSubtotal, DateTimeInterface $now): array
    {
        if ($cart->promoCode === null || $cart->promoCode === '') {
            return [null, 0];
        }

        $promoCode = PromoCode::find()->where(['code' => $cart->promoCode])->one();
        if ($promoCode === null || !$promoCode->isApplicable($baseSubtotal, $now)) {
            return [null, 0];
        }

        return [$promoCode->code, $promoCode->discount_percent];
    }

    /**
     * Формирует строки корзины с учётом скидок.
     *
     * @param array<int, Product> $products
     *
     * @return array<int, array{line: CartLine, legalEntityId: int}>
     */
    private function buildLines(CartForm $cart, array $products, int $promoPercent, DateTimeInterface $now): array
    {
        $result = [];

        foreach ($cart->items as $item) {
            $product = $products[(int) $item->productId] ?? null;
            if ($product === null) {
                continue;
            }

            $quantity = (int) $item->quantity;
            $price = $product->price;

            [$promotion, $promotionPercent] = $this->resolvePromotion($product, $now);

            $discountPercent = $promotionPercent + $promoPercent;
            if ($promotionPercent === 0 && $cart->isRegisteredUser) {
                $discountPercent += self::REGISTERED_USER_DISCOUNT;
            }
            $discountPercent = min($discountPercent, 100);

            $discountPerUnit = (int) round($price * $discountPercent / 100);
            $priceAfterDiscount = $price - $discountPerUnit;

            $result[] = [
                'line' => new CartLine(
                    productId: $product->id,
                    name: $product->name,
                    quantity: $quantity,
                    price: $price,
                    discountPercent: $discountPercent,
                    discountAmount: $discountPerUnit * $quantity,
                    priceAfterDiscount: $priceAfterDiscount,
                    total: $priceAfterDiscount * $quantity,
                    promotionId: $promotion?->id,
                    isGift: false,
                ),
                'legalEntityId' => $product->legal_entity_id,
            ];
        }

        return $result;
    }

    /**
     * Подбирает акцию для товара с учётом его категорий и родительских категорий.
     *
     * @return array{0: Promotion|null, 1: int}
     */
    private function resolvePromotion(Product $product, DateTimeInterface $now): array
    {
        $categoryIds = [];
        foreach ($product->categories as $category) {
            $categoryIds[] = $category->id;
            foreach ($category->getAncestorIds() as $ancestorId) {
                $categoryIds[] = $ancestorId;
            }
        }
        $categoryIds = array_values(array_unique($categoryIds));

        if ($categoryIds === []) {
            return [null, 0];
        }

        $date = $now->format('Y-m-d');
        $promotion = Promotion::find()
            ->innerJoin('category_promotion', 'category_promotion.promotion_id = promotion.id')
            ->innerJoin('category', 'category.id = category_promotion.category_id')
            ->where(['category_promotion.category_id' => $categoryIds])
            ->andWhere(['category.is_active' => 1])
            ->andWhere(['promotion.is_active' => 1])
            ->andWhere(['<=', 'promotion.date_from', $date])
            ->andWhere(['>=', 'promotion.date_to', $date])
            ->orderBy(['promotion.priority' => SORT_DESC, 'promotion.id' => SORT_ASC])
            ->one();

        if ($promotion === null) {
            return [null, 0];
        }

        return [$promotion, $promotion->discount_percent];
    }

    /**
     * Подбирает товар-подарок, если достигнут порог суммы заказа (до скидок).
     *
     * @return array{line: CartLine, legalEntityId: int}|null
     */
    private function resolveGift(int $baseSubtotal): array|null
    {
        $rules = GiftRule::find()
            ->where(['is_active' => 1])
            ->orderBy(['min_order_amount' => SORT_DESC])
            ->all();

        foreach ($rules as $rule) {
            if ($baseSubtotal < $rule->min_order_amount) {
                continue;
            }

            $giftProduct = $this->findGiftProduct($rule);
            if ($giftProduct === null) {
                return null;
            }

            return [
                'line' => new CartLine(
                    productId: $giftProduct->id,
                    name: $giftProduct->name,
                    quantity: 1,
                    price: 0,
                    discountPercent: 0,
                    discountAmount: 0,
                    priceAfterDiscount: 0,
                    total: 0,
                    promotionId: null,
                    isGift: true,
                ),
                'legalEntityId' => $giftProduct->legal_entity_id,
            ];
        }

        return null;
    }

    /**
     * Товар-подарок: заданный в правиле или случайный из каталога.
     */
    private function findGiftProduct(GiftRule $rule): Product|null
    {
        if ($rule->product_id !== null) {
            return Product::findOne(['id' => $rule->product_id, 'is_active' => 1]);
        }

        return Product::find()
            ->where(['is_active' => 1])
            ->orderBy(new Expression('RAND()'))
            ->one();
    }

    /**
     * Разбивает строки корзины на платежи по юрлицам.
     *
     * @param array<int, array{line: CartLine, legalEntityId: int}> $linesWithEntity
     *
     * @return CartPayment[]
     */
    private function buildPayments(array $linesWithEntity): array
    {
        $groups = [];
        foreach ($linesWithEntity as $entry) {
            $groups[$entry['legalEntityId']][] = $entry['line'];
        }

        if ($groups === []) {
            return [];
        }

        /** @var array<int, LegalEntity> $legalEntities */
        $legalEntities = LegalEntity::find()
            ->where(['id' => array_keys($groups)])
            ->indexBy('id')
            ->all();

        $payments = [];
        foreach ($groups as $legalEntityId => $lines) {
            $total = 0;
            foreach ($lines as $line) {
                $total += $line->total;
            }

            $payments[] = new CartPayment(
                legalEntityId: (int) $legalEntityId,
                legalEntityName: isset($legalEntities[$legalEntityId]) ? $legalEntities[$legalEntityId]->name : '',
                total: $total,
            );
        }

        return $payments;
    }
}
