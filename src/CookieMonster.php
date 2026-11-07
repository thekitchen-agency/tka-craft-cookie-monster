<?php

declare(strict_types=1);

namespace thekitchenagency\cookiemonster;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterUrlRulesEvent;
use craft\events\RegisterUserPermissionsEvent;
use craft\helpers\UrlHelper;
use craft\services\UserPermissions;
use craft\web\twig\variables\CraftVariable;
use craft\web\UrlManager;
use craft\web\View;
use thekitchenagency\cookiemonster\models\Settings;
use thekitchenagency\cookiemonster\services\BannerService;
use thekitchenagency\cookiemonster\services\ConsentService;
use thekitchenagency\cookiemonster\services\ScannerService;
use thekitchenagency\cookiemonster\variables\CookieMonsterVariable;
use thekitchenagency\cookiemonster\web\twig\CookieMonsterTwigExtension;
use yii\base\Event;

/**
 * TKA Cookie Monster Plugin for Craft CMS 5.
 *
 * @property-read ConsentService $consent
 * @property-read BannerService $banner
 * @property-read ScannerService $scanner
 * @method Settings getSettings()
 */
class CookieMonster extends BasePlugin
{
    public const PERMISSION_MANAGE_BANNER = 'tkaCookieMonster:manageBanner';
    public const PERMISSION_VIEW_AUDIT = 'tkaCookieMonster:viewAudit';
    public const PERMISSION_MANAGE_SETTINGS = 'tkaCookieMonster:manageSettings';

    public string $schemaVersion = '1.0.0';
    public bool $hasCpSettings = true;
    public bool $hasCpSection = true;

    public static function config(): array
    {
        return [
            'components' => [
                'consent' => ConsentService::class,
                'banner' => BannerService::class,
                'scanner' => ScannerService::class,
            ],
        ];
    }

    public function init(): void
    {
        parent::init();

        $this->name = $this->getSettings()->pluginName ?: 'Cookie Monster';

        if (Craft::$app->getRequest()->getIsConsoleRequest()) {
            $this->controllerNamespace = 'thekitchenagency\cookiemonster\console\controllers';
        }

        $this->registerTwig();
        $this->registerCpRoutes();
        $this->registerPermissions();
        $this->registerAutoInjection();
    }

    public function getCpNavItem(): ?array
    {
        $item = parent::getCpNavItem();
        if ($item === null) {
            return null;
        }

        $user = Craft::$app->getUser()->getIdentity();
        $canManage = $user?->can(self::PERMISSION_MANAGE_BANNER) ?? false;
        $canAudit = $user?->can(self::PERMISSION_VIEW_AUDIT) ?? false;
        $canSettings = $user?->can(self::PERMISSION_MANAGE_SETTINGS) ?? false;

        $subnav = [];
        if ($canManage) {
            $subnav['content'] = [
                'label' => Craft::t('tka-cookie-monster', 'Multi-Site Content'),
                'url' => 'tka-cookie-monster',
            ];
            $subnav['registry'] = [
                'label' => Craft::t('tka-cookie-monster', 'Cookie Registry'),
                'url' => 'tka-cookie-monster/registry',
            ];
            $subnav['appearance'] = [
                'label' => Craft::t('tka-cookie-monster', 'Appearance & Theme'),
                'url' => 'tka-cookie-monster/appearance',
            ];
            $subnav['scanner'] = [
                'label' => Craft::t('tka-cookie-monster', 'Scanner'),
                'url' => 'tka-cookie-monster/scanner',
            ];
        }
        if ($canAudit) {
            $subnav['audit'] = [
                'label' => Craft::t('tka-cookie-monster', 'Consent Audit Log'),
                'url' => 'tka-cookie-monster/audit',
            ];
        }
        if ($canSettings) {
            $subnav['settings'] = [
                'label' => Craft::t('tka-cookie-monster', 'Compliance & Settings'),
                'url' => 'tka-cookie-monster/settings',
            ];
        }

        $item['subnav'] = $subnav;
        return $item;
    }

    protected function cpNavIconPath(): ?string
    {
        return __DIR__ . DIRECTORY_SEPARATOR . 'icon-mask.svg';
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    public function getSettingsResponse(): mixed
    {
        return Craft::$app->getResponse()->redirect(UrlHelper::cpUrl('tka-cookie-monster/settings'));
    }

    private function registerTwig(): void
    {
        Craft::$app->getView()->registerTwigExtension(new CookieMonsterTwigExtension());

        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            static function(Event $event) {
                /** @var CraftVariable $variable */
                $variable = $event->sender;
                $variable->set('cookieMonster', CookieMonsterVariable::class);
            }
        );
    }

    private function registerCpRoutes(): void
    {
        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            static function(RegisterUrlRulesEvent $event) {
                $event->rules['tka-cookie-monster'] = 'tka-cookie-monster/cp/index';
                $event->rules['tka-cookie-monster/registry'] = 'tka-cookie-monster/cp/registry';
                $event->rules['tka-cookie-monster/appearance'] = 'tka-cookie-monster/cp/appearance';
                $event->rules['tka-cookie-monster/scanner'] = 'tka-cookie-monster/cp/scanner';
                $event->rules['tka-cookie-monster/audit'] = 'tka-cookie-monster/cp/audit';
                $event->rules['tka-cookie-monster/settings'] = 'tka-cookie-monster/cp/settings';
            }
        );
    }

    private function registerPermissions(): void
    {
        Event::on(
            UserPermissions::class,
            UserPermissions::EVENT_REGISTER_PERMISSIONS,
            static function(RegisterUserPermissionsEvent $event) {
                $event->permissions[] = [
                    'heading' => Craft::t('tka-cookie-monster', 'TKA Cookie Monster'),
                    'permissions' => [
                        self::PERMISSION_MANAGE_BANNER => [
                            'label' => Craft::t('tka-cookie-monster', 'Manage multi-site banner content, registry, appearance, and scanner'),
                        ],
                        self::PERMISSION_VIEW_AUDIT => [
                            'label' => Craft::t('tka-cookie-monster', 'View and export consent audit logs'),
                        ],
                        self::PERMISSION_MANAGE_SETTINGS => [
                            'label' => Craft::t('tka-cookie-monster', 'Manage global compliance & technical settings'),
                        ],
                    ],
                ];
            }
        );
    }

    private function registerAutoInjection(): void
    {
        if (!Craft::$app->getRequest()->getIsSiteRequest()) {
            return;
        }

        Event::on(
            View::class,
            View::EVENT_BEGIN_BODY,
            function() {
                if ($this->getSettings()->autoInject && $this->banner->shouldRender()) {
                    $this->banner->injectHeadAssets();
                }
            }
        );

        Event::on(
            View::class,
            View::EVENT_END_BODY,
            function() {
                if (
                    $this->getSettings()->autoInject
                    && !$this->banner->hasRenderedInRequest()
                    && $this->banner->shouldRender()
                ) {
                    echo (string)$this->banner->renderBanner();
                }
            }
        );
    }
}

