<?php

declare(strict_types=1);

namespace thekitchenagency\cookiemonster\controllers;

use Craft;
use craft\db\Query;
use craft\helpers\Json;
use craft\helpers\UrlHelper;
use craft\web\Controller;
use thekitchenagency\cookiemonster\CookieMonster;
use thekitchenagency\cookiemonster\migrations\Install;
use thekitchenagency\cookiemonster\models\Settings;
use yii\web\Response;

/**
 * Control Panel Controller for TKA Cookie Monster.
 */
class CpController extends Controller
{
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        $this->requireCpRequest();
        return true;
    }

    /**
     * Multi-Site Content & Overview page.
     */
    public function actionIndex(): Response
    {
        $this->requirePermission(CookieMonster::PERMISSION_MANAGE_BANNER);

        $plugin = CookieMonster::getInstance();
        $settings = $plugin->getSettings();
        $sites = Craft::$app->getSites()->getAllSites();

        $selectedSiteHandle = Craft::$app->getRequest()->getQueryParam('site') ?: Craft::$app->getSites()->getPrimarySite()->handle;
        $selectedSite = Craft::$app->getSites()->getSiteByHandle($selectedSiteHandle) ?? Craft::$app->getSites()->getPrimarySite();

        $siteConfigs = [];
        foreach ($sites as $site) {
            $siteConfigs[$site->handle] = $settings->getSiteConfig($site);
        }

        $stats = $plugin->consent->getConsentStats($selectedSite->id, 30);

        return $this->renderTemplate('tka-cookie-monster/cp/index', [
            'title' => Craft::t('tka-cookie-monster', 'Cookie Monster — Multi-Site Content'),
            'selectedSubnavItem' => 'content',
            'settings' => $settings,
            'sites' => $sites,
            'selectedSite' => $selectedSite,
            'siteConfig' => $siteConfigs[$selectedSite->handle],
            'siteConfigs' => $siteConfigs,
            'stats' => $stats,
        ]);
    }

    /**
     * Categories & Cookie / Service Registry page.
     */
    public function actionRegistry(): Response
    {
        $this->requirePermission(CookieMonster::PERMISSION_MANAGE_BANNER);

        $plugin = CookieMonster::getInstance();
        $settings = $plugin->getSettings();
        $sites = Craft::$app->getSites()->getAllSites();

        $languages = [];
        foreach ($sites as $site) {
            $code = strtolower(substr($site->language, 0, 2));
            $languages[$code] = strtoupper($code);
        }
        foreach (['en' => 'EN', 'de' => 'DE', 'fr' => 'FR', 'it' => 'IT'] as $k => $v) {
            $languages[$k] = $v;
        }

        return $this->renderTemplate('tka-cookie-monster/cp/registry', [
            'title' => Craft::t('tka-cookie-monster', 'Cookie & Service Registry'),
            'selectedSubnavItem' => 'registry',
            'settings' => $settings,
            'categories' => $settings->getCategories(),
            'services' => $settings->getServices(),
            'languages' => $languages,
        ]);
    }

    /**
     * Appearance, Layout Presets & Live Theme Customizer page.
     */
    public function actionAppearance(): Response
    {
        $this->requirePermission(CookieMonster::PERMISSION_MANAGE_BANNER);

        $plugin = CookieMonster::getInstance();
        $settings = $plugin->getSettings();

        return $this->renderTemplate('tka-cookie-monster/cp/appearance', [
            'title' => Craft::t('tka-cookie-monster', 'Appearance & Theming'),
            'selectedSubnavItem' => 'appearance',
            'settings' => $settings,
        ]);
    }

    /**
     * Cookie & Third-Party Script Scanner page.
     */
    public function actionScanner(): Response
    {
        $this->requirePermission(CookieMonster::PERMISSION_MANAGE_BANNER);

        $plugin = CookieMonster::getInstance();
        $scanResults = $plugin->scanner->runFullScan();

        return $this->renderTemplate('tka-cookie-monster/cp/scanner', [
            'title' => Craft::t('tka-cookie-monster', 'Cookie & Template Scanner'),
            'selectedSubnavItem' => 'scanner',
            'scan' => $scanResults,
            'settings' => $plugin->getSettings(),
        ]);
    }

    /**
     * Consent Audit Log & Analytics page.
     */
    public function actionAudit(): Response
    {
        $this->requirePermission(CookieMonster::PERMISSION_VIEW_AUDIT);

        $plugin = CookieMonster::getInstance();
        $request = Craft::$app->getRequest();
        $siteId = $request->getQueryParam('siteId') ? (int)$request->getQueryParam('siteId') : null;
        $searchConsentId = trim((string)$request->getQueryParam('q', ''));

        $stats = $plugin->consent->getConsentStats($siteId, 30);

        $logs = [];
        if (Craft::$app->getDb()->tableExists(Install::TABLE_CONSENTS)) {
            $query = (new Query())
                ->from(Install::TABLE_CONSENTS)
                ->orderBy(['dateCreated' => SORT_DESC])
                ->limit(100);

            if ($siteId) {
                $query->andWhere(['siteId' => $siteId]);
            }
            if ($searchConsentId !== '') {
                $query->andWhere(['like', 'consentId', $searchConsentId]);
            }

            $logs = $query->all();
            foreach ($logs as &$log) {
                if (is_string($log['categories'])) {
                    try {
                        $log['categories'] = Json::decode($log['categories']);
                    } catch (\Throwable) {
                        $log['categories'] = [];
                    }
                }
            }
            unset($log);
        }

        return $this->renderTemplate('tka-cookie-monster/cp/audit', [
            'title' => Craft::t('tka-cookie-monster', 'Consent Audit Log'),
            'selectedSubnavItem' => 'audit',
            'stats' => $stats,
            'logs' => $logs,
            'sites' => Craft::$app->getSites()->getAllSites(),
            'selectedSiteId' => $siteId,
            'searchQuery' => $searchConsentId,
            'settings' => $plugin->getSettings(),
        ]);
    }

    /**
     * Global Compliance & Technical Settings page.
     */
    public function actionSettings(): Response
    {
        $this->requirePermission(CookieMonster::PERMISSION_MANAGE_SETTINGS);

        $plugin = CookieMonster::getInstance();

        return $this->renderTemplate('tka-cookie-monster/cp/settings', [
            'title' => Craft::t('tka-cookie-monster', 'Compliance & Settings'),
            'selectedSubnavItem' => 'settings',
            'settings' => $plugin->getSettings(),
        ]);
    }

    /**
     * Saves per-site localized texts & compliance mode.
     */
    public function actionSaveSiteSettings(): ?Response
    {
        $this->requirePostRequest();
        $this->requirePermission(CookieMonster::PERMISSION_MANAGE_BANNER);

        $plugin = CookieMonster::getInstance();
        $settings = $plugin->getSettings();
        $request = Craft::$app->getRequest();

        $siteHandle = (string)$request->getRequiredBodyParam('siteHandle');
        $postedConfig = (array)$request->getBodyParam('siteConfig', []);
        $postedConfig['enabled'] = (bool)($postedConfig['enabled'] ?? false);

        $allSiteSettings = $settings->siteSettings;
        $allSiteSettings[$siteHandle] = $postedConfig;

        if (!$this->savePartialSettings($plugin, ['siteSettings' => $allSiteSettings])) {
            Craft::$app->getSession()->setError(Craft::t('tka-cookie-monster', 'Could not save site settings.'));
            return null;
        }

        Craft::$app->getSession()->setNotice(Craft::t('tka-cookie-monster', 'Site cookie banner settings saved.'));
        return $this->redirectToPostedUrl();
    }

    /**
     * Saves Categories and Services Registry.
     */
    public function actionSaveRegistry(): ?Response
    {
        $this->requirePostRequest();
        $this->requirePermission(CookieMonster::PERMISSION_MANAGE_BANNER);

        $plugin = CookieMonster::getInstance();
        $request = Craft::$app->getRequest();

        $rawCategories = (array)$request->getBodyParam('categories', []);
        $rawServices = (array)$request->getBodyParam('services', []);

        $categories = [];
        foreach ($rawCategories as $cat) {
            $handle = preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string)($cat['handle'] ?? ''))));
            if ($handle === '') {
                continue;
            }
            $gcmSignals = $cat['gcmSignals'] ?? [];
            if (is_string($gcmSignals)) {
                $gcmSignals = array_values(array_filter(array_map('trim', explode(',', $gcmSignals))));
            }
            $categories[] = [
                'handle' => $handle,
                'required' => $handle === 'necessary' || !empty($cat['required']),
                'defaultEnabled' => $handle === 'necessary' || !empty($cat['defaultEnabled']),
                'gcmSignals' => (array)$gcmSignals,
                'translations' => (array)($cat['translations'] ?? []),
            ];
        }

        $services = [];
        foreach ($rawServices as $svc) {
            $handle = preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string)($svc['handle'] ?? ''))));
            if ($handle === '') {
                continue;
            }
            $cookieNames = $svc['cookieNames'] ?? [];
            if (is_string($cookieNames)) {
                $cookieNames = array_values(array_filter(array_map('trim', explode(',', $cookieNames))));
            }
            $scriptPatterns = $svc['scriptPatterns'] ?? [];
            if (is_string($scriptPatterns)) {
                $scriptPatterns = array_values(array_filter(array_map('trim', explode(',', $scriptPatterns))));
            }
            $services[] = [
                'handle' => $handle,
                'category' => (string)($svc['category'] ?? 'necessary'),
                'provider' => trim((string)($svc['provider'] ?? '')),
                'privacyPolicyUrl' => trim((string)($svc['privacyPolicyUrl'] ?? '')),
                'cookieNames' => (array)$cookieNames,
                'scriptPatterns' => (array)$scriptPatterns,
                'duration' => trim((string)($svc['duration'] ?? '')),
                'type' => (string)($svc['type'] ?? 'http'),
                'translations' => (array)($svc['translations'] ?? []),
            ];
        }

        if (!$this->savePartialSettings($plugin, [
            'categories' => $categories,
            'services' => $services,
        ])) {
            Craft::$app->getSession()->setError(Craft::t('tka-cookie-monster', 'Could not save registry.'));
            return null;
        }

        Craft::$app->getSession()->setNotice(Craft::t('tka-cookie-monster', 'Cookie & Service registry saved.'));
        return $this->redirectToPostedUrl();
    }

    /**
     * Resets Categories & Services Registry to default presets.
     */
    public function actionResetRegistryDefaults(): Response
    {
        $this->requirePostRequest();
        $this->requirePermission(CookieMonster::PERMISSION_MANAGE_BANNER);

        $plugin = CookieMonster::getInstance();
        $this->savePartialSettings($plugin, [
            'categories' => Settings::defaultCategories(),
            'services' => Settings::defaultServices(),
        ]);

        Craft::$app->getSession()->setNotice(Craft::t('tka-cookie-monster', 'Registry reset to recommended defaults.'));
        return $this->redirect(UrlHelper::cpUrl('tka-cookie-monster/registry'));
    }

    /**
     * Adds a detected service from the Scanner into the Registry in 1 click.
     */
    public function actionAddScannedService(): Response
    {
        $this->requirePostRequest();
        $this->requirePermission(CookieMonster::PERMISSION_MANAGE_BANNER);

        $serviceKey = (string)Craft::$app->getRequest()->getRequiredBodyParam('serviceKey');
        $signatures = $plugin = CookieMonster::getInstance()->scanner::knownSignatures();

        if (!isset($signatures[$serviceKey])) {
            Craft::$app->getSession()->setError(Craft::t('tka-cookie-monster', 'Unknown service preset.'));
            return $this->redirect(UrlHelper::cpUrl('tka-cookie-monster/scanner'));
        }

        $sig = $signatures[$serviceKey];
        unset($sig['matchRegex']);

        $pluginInstance = CookieMonster::getInstance();
        $services = $pluginInstance->getSettings()->getServices();
        foreach ($services as $existing) {
            if (($existing['handle'] ?? '') === $sig['handle']) {
                Craft::$app->getSession()->setNotice(Craft::t('tka-cookie-monster', 'Service is already in the registry.'));
                return $this->redirect(UrlHelper::cpUrl('tka-cookie-monster/scanner'));
            }
        }

        $services[] = $sig;
        $this->savePartialSettings($pluginInstance, ['services' => $services]);

        Craft::$app->getSession()->setNotice(Craft::t('tka-cookie-monster', 'Added "{name}" to the Cookie Registry.', [
            'name' => $sig['translations']['en']['name'] ?? $sig['handle'],
        ]));

        return $this->redirect(UrlHelper::cpUrl('tka-cookie-monster/scanner'));
    }

    /**
     * Saves Appearance & Theme settings or Global Compliance settings.
     */
    public function actionSaveSettings(): ?Response
    {
        $this->requirePostRequest();
        $this->requirePermission(CookieMonster::PERMISSION_MANAGE_BANNER);

        $plugin = CookieMonster::getInstance();
        $postedSettings = (array)Craft::$app->getRequest()->getBodyParam('settings', []);

        if (!$this->savePartialSettings($plugin, $postedSettings)) {
            Craft::$app->getSession()->setError(Craft::t('tka-cookie-monster', 'Could not save settings.'));
            return null;
        }

        Craft::$app->getSession()->setNotice(Craft::t('tka-cookie-monster', 'Settings saved.'));
        return $this->redirectToPostedUrl();
    }

    /**
     * Exports the Consent Audit Log as a CSV file.
     */
    public function actionExportAuditCsv(): Response
    {
        $this->requirePermission(CookieMonster::PERMISSION_VIEW_AUDIT);

        $rows = [];
        if (Craft::$app->getDb()->tableExists(Install::TABLE_CONSENTS)) {
            $rows = (new Query())
                ->from(Install::TABLE_CONSENTS)
                ->orderBy(['dateCreated' => SORT_DESC])
                ->limit(10000)
                ->all();
        }

        $fp = fopen('php://temp', 'r+');
        fputcsv($fp, [
            'Consent ID',
            'Site ID',
            'Policy Version',
            'Compliance Mode',
            'Action',
            'Categories JSON',
            'GPC Signal',
            'DNT Signal',
            'Country',
            'Anonymized IP Hash',
            'Date Created (UTC)',
        ]);

        foreach ($rows as $r) {
            fputcsv($fp, [
                $r['consentId'],
                $r['siteId'],
                $r['policyVersion'],
                $r['complianceMode'],
                $r['action'],
                is_string($r['categories']) ? $r['categories'] : Json::encode($r['categories']),
                $r['gpcSignal'] ? '1' : '0',
                $r['dntSignal'] ? '1' : '0',
                $r['countryCode'] ?? '',
                $r['ipHash'] ?? '',
                $r['dateCreated'],
            ]);
        }

        rewind($fp);
        $csvContent = stream_get_contents($fp);
        fclose($fp);

        return Craft::$app->getResponse()->sendContentAsFile(
            $csvContent ?: '',
            'cookie-consent-audit-' . date('Y-m-d') . '.csv',
            ['mimeType' => 'text/csv']
        );
    }

    /**
     * Prunes expired consent audit records.
     */
    public function actionPruneAuditLogs(): Response
    {
        $this->requirePostRequest();
        $this->requirePermission(CookieMonster::PERMISSION_MANAGE_SETTINGS);

        $deleted = CookieMonster::getInstance()->consent->pruneExpiredLogs();
        Craft::$app->getSession()->setNotice(Craft::t('tka-cookie-monster', 'Pruned {count} expired consent log records.', [
            'count' => $deleted,
        ]));

        return $this->redirect(UrlHelper::cpUrl('tka-cookie-monster/audit'));
    }

    /**
     * Merges partial settings into the existing plugin settings before saving,
     * since Craft's Plugins::savePluginSettings() replaces the entire settings
     * array in Project Config with only the keys passed to it.
     */
    private function savePartialSettings(CookieMonster $plugin, array $updates): bool
    {
        $merged = array_merge($plugin->getSettings()->toArray(), $updates);
        return Craft::$app->getPlugins()->savePluginSettings($plugin, $merged);
    }
}

