<?php

declare(strict_types=1);

namespace app\modules\cart\forms;

use app\modules\delivery\DeliveryType;
use yii\base\Model;

/**
 * Корзина (входные данные расчёта).
 */
class CartForm extends Model
{
    /** @var CartItemForm[] */
    public array $items = [];
    public string|null $promoCode = null;
    public string|null $deliveryType = null;
    public bool $isRegisteredUser = false;

    /**
     * Создаёт форму из массива входных данных запроса.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $form = new self();

        $form->promoCode = isset($data['promoCode']) && $data['promoCode'] !== ''
            ? (string) $data['promoCode']
            : null;
        $form->deliveryType = isset($data['deliveryType']) && $data['deliveryType'] !== ''
            ? (string) $data['deliveryType']
            : null;
        $form->isRegisteredUser = (bool) ($data['isRegisteredUser'] ?? false);

        $rawItems = $data['items'] ?? [];
        if (is_array($rawItems)) {
            foreach ($rawItems as $rawItem) {
                if (!is_array($rawItem)) {
                    continue;
                }
                $item = new CartItemForm();
                $item->load($rawItem, '');
                $form->items[] = $item;
            }
        }

        return $form;
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['items'], 'required'],
            [['items'], 'validateItems'],
            [['promoCode'], 'string', 'max' => 64],
            [['deliveryType'], 'required'],
            [['deliveryType'], 'in', 'range' => DeliveryType::values()],
            [['isRegisteredUser'], 'boolean'],
            [['isRegisteredUser'], 'default', 'value' => false],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'items' => 'Позиции корзины',
            'promoCode' => 'Промокод',
            'deliveryType' => 'Способ доставки',
            'isRegisteredUser' => 'Зарегистрированный пользователь',
        ];
    }

    /**
     * Выбранный способ доставки.
     */
    public function getDeliveryType(): DeliveryType|null
    {
        return $this->deliveryType === null ? null : DeliveryType::tryFrom($this->deliveryType);
    }

    /**
     * Валидирует позиции корзины.
     */
    public function validateItems(string $attribute): void
    {
        foreach ($this->items as $index => $item) {
            if ($item->validate()) {
                continue;
            }

            foreach ($item->getErrors() as $errors) {
                foreach ($errors as $error) {
                    $this->addError($attribute, "Позиция #{$index}: {$error}");
                }
            }
        }
    }
}
