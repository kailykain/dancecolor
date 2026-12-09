<?php

declare(strict_types=1);

namespace app\tests\Functional;

use app\models\LegalEntity;
use app\models\Product;
use app\tests\Support\FunctionalTester;
use JsonException;

/**
 * Тесты эндпоинта POST cart/calculate.
 */
final class CartControllerCest
{
    private int $_legalEntityId = 0;
    private int $_productId = 0;

    public function _before(FunctionalTester $I): void
    {
        $legalEntity = new LegalEntity(['name' => 'Cest Юрлицо ' . uniqid('', true)]);
        $legalEntity->save(false);
        $this->_legalEntityId = (int) $legalEntity->id;

        $product = new Product([
            'name' => 'Cest Товар ' . uniqid('', true),
            'price' => 1000,
            'legal_entity_id' => $this->_legalEntityId,
        ]);
        $product->save(false);
        $this->_productId = (int) $product->id;
    }

    public function _after(FunctionalTester $I): void
    {
        Product::deleteAll(['id' => $this->_productId]);
        LegalEntity::deleteAll(['id' => $this->_legalEntityId]);
    }

    public function calculateReturnsCalculation(FunctionalTester $I): void
    {
        $I->sendAjaxPostRequest('cart/calculate', [
            'items' => [['productId' => $this->_productId, 'quantity' => 2]],
            'deliveryType' => 'pickup',
        ]);

        $I->seeResponseCodeIs(200);

        $payload = $this->decodeResponse($I);
        $I->assertTrue($payload['success']);

        /** @var array<string, mixed> $result */
        $result = $payload['data'];
        $I->assertSame(2000, $result['subtotal']);
        $I->assertSame(2000, $result['total']);
        $I->assertNull($result['promoCode']);

        /** @var array<string, mixed> $delivery */
        $delivery = $result['delivery'];
        $I->assertSame('pickup', $delivery['type']);
        $I->assertSame(0, $delivery['cost']);

        /** @var array<int, array<string, mixed>> $payments */
        $payments = $result['payments'];
        $I->assertCount(1, $payments);
        $I->assertSame($this->_legalEntityId, $payments[0]['legalEntityId']);
        $I->assertSame(2000, $payments[0]['total']);

        /** @var array<int, array<string, mixed>> $items */
        $items = $result['items'];
        $I->assertCount(1, $items);
        $I->assertSame($this->_productId, $items[0]['productId']);
        $I->assertSame(2, $items[0]['quantity']);
        $I->assertSame(1000, $items[0]['price']);
        $I->assertSame(2000, $items[0]['total']);
    }

    public function calculateValidatesInput(FunctionalTester $I): void
    {
        $I->sendAjaxPostRequest('cart/calculate', []);

        $I->seeResponseCodeIs(422);

        $payload = $this->decodeResponse($I);
        $I->assertFalse($payload['success']);

        /** @var array<string, mixed> $errors */
        $errors = $payload['errors'];
        $I->assertArrayHasKey('items', $errors);
        $I->assertArrayHasKey('deliveryType', $errors);
    }

    public function calculateRejectsUnknownDeliveryType(FunctionalTester $I): void
    {
        $I->sendAjaxPostRequest('cart/calculate', [
            'items' => [['productId' => $this->_productId, 'quantity' => 1]],
            'deliveryType' => 'teleport',
        ]);

        $I->seeResponseCodeIs(422);

        $payload = $this->decodeResponse($I);
        $I->assertFalse($payload['success']);
    }

    public function calculateRejectsUnknownProduct(FunctionalTester $I): void
    {
        $I->sendAjaxPostRequest('cart/calculate', [
            'items' => [['productId' => 99999999, 'quantity' => 1]],
            'deliveryType' => 'pickup',
        ]);

        $I->seeResponseCodeIs(422);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws JsonException
     */
    private function decodeResponse(FunctionalTester $I): array
    {
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($I->grabPageSource(), true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
