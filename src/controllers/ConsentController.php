<?php

declare(strict_types=1);

namespace thekitchenagency\cookiemonster\controllers;

use Craft;
use craft\helpers\Json;
use craft\web\Controller;
use thekitchenagency\cookiemonster\CookieMonster;
use yii\web\Response;

/**
 * Frontend Consent API Controller.
 */
class ConsentController extends Controller
{
    protected array|int|bool $allowAnonymous = ['log'];

    public function beforeAction($action): bool
    {
        if ($action->id === 'log') {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    /**
     * POST actions/tka-cookie-monster/consent/log
     * Logs an anonymized consent decision from the frontend banner/modal.
     */
    public function actionLog(): Response
    {
        $this->requirePostRequest();

        $rawBody = Craft::$app->getRequest()->getRawBody();
        $payload = [];
        if (is_string($rawBody) && $rawBody !== '') {
            try {
                $decoded = Json::decode($rawBody);
                if (is_array($decoded)) {
                    $payload = $decoded;
                }
            } catch (\Throwable) {
                $payload = Craft::$app->getRequest()->getBodyParams();
            }
        } else {
            $payload = Craft::$app->getRequest()->getBodyParams();
        }

        $consentId = CookieMonster::getInstance()->consent->logConsent($payload);

        return $this->asJson([
            'success' => true,
            'consentId' => $consentId,
            'timestamp' => gmdate('c'),
        ]);
    }
}

