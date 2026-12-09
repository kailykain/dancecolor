<?php

declare(strict_types=1);

namespace app\controllers;

use app\modules\cart\forms\CartForm;
use app\modules\cart\service\CartCalculator;
use Throwable;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

/**
 * Расчёт корзины (API).
 */
class CartController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public $enableCsrfValidation = false;

    public function __construct(
        $id,
        $module,
        private readonly CartCalculator $calculator,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'calculate' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Принимает корзину и возвращает расчёт в JSON.
     *
     * @return array<string, mixed>
     */
    public function actionCalculate(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $form = CartForm::fromArray(Yii::$app->request->post());

        if (!$form->validate()) {
            Yii::$app->response->statusCode = 422;

            return [
                'success' => false,
                'errors' => $form->getErrors(),
            ];
        }

        try {
            $calculation = $this->calculator->calculate($form);
        } catch (Throwable $exception) {
            Yii::error($exception, 'cart');
            Yii::$app->response->statusCode = 500;

            return [
                'success' => false,
                'errors' => ['Не удалось выполнить расчёт корзины.'],
            ];
        }

        return [
            'success' => true,
            'data' => $calculation->toArray(),
        ];
    }
}
