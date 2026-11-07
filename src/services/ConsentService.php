<?php

declare(strict_types=1);

namespace thekitchenagency\cookiemonster\services;

use Craft;
use craft\base\Component;
use craft\db\Query;
use craft\helpers\DateTimeHelper;
use craft\helpers\Json;
use craft\helpers\StringHelper;
use craft\models\Site;
use DateInterval;
use DateTime;
use thekitchenagency\cookiemonster\CookieMonster;
use thekitchenagency\cookiemonster\migrations\Install;
use thekitchenagency\cookiemonster\records\ConsentRecord;

/**
 * Consent Service for TKA Cookie Monster.
 */
class ConsentService extends Component
{
    private const STRICT_OPT_IN_COUNTRIES = [
        // EU / EEA / UK / CH
        'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE',
        'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
        'IS', 'LI', 'NO', 'GB', 'UK', 'CH',
        // Additional strict opt-in jurisdictions (LGPD Brazil, PIPEDA/Law 25 Canada, POPIA ZA, APPI JP, PIPA KR)
        'BR', 'CA', 'ZA', 'JP', 'KR',
    ];

    /**
     * Resolves the effective compliance mode ('gdpr', 'revdsg', 'ccpa') for the given site & request.
     */
    public function resolveComplianceMode(?Site $site = null): string
    {
        $settings = CookieMonster::getInstance()->getSettings();
        $siteConfig = $settings->getSiteConfig($site);

        $mode = $siteConfig['complianceMode'] ?? 'default';
        if ($mode === 'default' || $mode === '') {
            $mode = $settings->defaultComplianceMode ?: 'gdpr';
        }

        if ($mode !== 'auto') {
            return in_array($mode, ['gdpr', 'revdsg', 'ccpa'], true) ? $mode : 'gdpr';
        }

        $country = $this->detectCountryCode();
        if ($country === 'CH' || $country === 'LI') {
            return 'revdsg';
        }
        if ($country === 'US') {
            return 'ccpa';
        }
        if ($country !== null && in_array($country, self::STRICT_OPT_IN_COUNTRIES, true)) {
            return 'gdpr';
        }

        // Safe worldwide default when geo header is absent
        return 'gdpr';
    }

    /**
     * Detects 2-letter ISO country code from configured or standard CDN headers.
     */
    public function detectCountryCode(): ?string
    {
        $settings = CookieMonster::getInstance()->getSettings();
        $headersToCheck = array_filter([
            $settings->geoCountryHeader,
            'HTTP_CF_IPCOUNTRY',
            'HTTP_X_COUNTRY_CODE',
            'HTTP_CLOUDFRONT_VIEWER_COUNTRY',
            'HTTP_X_VERCEL_IP_COUNTRY',
        ]);

        foreach ($headersToCheck as $serverKey) {
            $val = $_SERVER[$serverKey] ?? null;
            if (is_string($val) && strlen(trim($val)) === 2) {
                $code = strtoupper(trim($val));
                if ($code !== 'XX' && $code !== 'T1') {
                    return $code;
                }
            }
        }

        return null;
    }

    /**
     * Checks whether the browser sent the Sec-GPC: 1 HTTP header.
     */
    public function hasServerGpcSignal(): bool
    {
        $gpc = $_SERVER['HTTP_SEC_GPC'] ?? null;
        return $gpc === '1' || $gpc === 'true';
    }

    /**
     * Checks whether the browser sent the DNT: 1 HTTP header.
     */
    public function hasServerDntSignal(): bool
    {
        $dnt = $_SERVER['HTTP_DNT'] ?? null;
        return $dnt === '1';
    }

    /**
     * Parses the visitor's consent cookie from $_COOKIE if present and valid for current policyVersion.
     */
    public function getServerConsent(): ?array
    {
        $settings = CookieMonster::getInstance()->getSettings();
        $raw = $_COOKIE[$settings->cookieName] ?? null;
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        try {
            $decoded = Json::decode(rawurldecode($raw));
            if (!is_array($decoded)) {
                return null;
            }
            $version = (int)($decoded['version'] ?? 0);
            if ($version !== $settings->policyVersion) {
                return null;
            }
            return $decoded;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Server-side check if a category or service handle is currently consented.
     */
    public function hasConsent(string $handle, ?Site $site = null): bool
    {
        if ($handle === 'necessary') {
            return true;
        }

        $settings = CookieMonster::getInstance()->getSettings();
        $consent = $this->getServerConsent();

        if ($consent !== null) {
            if (isset($consent['services'][$handle])) {
                return (bool)$consent['services'][$handle];
            }
            if (isset($consent['categories'][$handle])) {
                return (bool)$consent['categories'][$handle];
            }
        }

        // If no cookie set yet, check if CCPA opt-out mode applies (and no GPC signal)
        $mode = $this->resolveComplianceMode($site);
        if ($mode === 'ccpa') {
            if ($settings->respectGpc && $this->hasServerGpcSignal() && $handle === 'marketing') {
                return false;
            }
            foreach ($settings->getCategories() as $cat) {
                if (($cat['handle'] ?? '') === $handle) {
                    return !empty($cat['defaultEnabled']) || $handle !== 'marketing';
                }
            }
        }

        return false;
    }

    /**
     * Returns categories with localized name & description for the target site, plus associated services.
     */
    public function getLocalizedCategories(?Site $site = null): array
    {
        if ($site === null) {
            $site = Craft::$app->getSites()->getCurrentSite();
        }

        $settings = CookieMonster::getInstance()->getSettings();
        $lang = strtolower(substr($site->language, 0, 2));
        $siteHandle = $site->handle;
        $services = $this->getLocalizedServices($site);

        $result = [];
        foreach ($settings->getCategories() as $cat) {
            $handle = (string)($cat['handle'] ?? '');
            if ($handle === '') {
                continue;
            }

            $translations = $cat['translations'] ?? [];
            $loc = $translations[$siteHandle]
                ?? $translations[$site->language]
                ?? $translations[$lang]
                ?? $translations['en']
                ?? reset($translations)
                ?: [];

            $catServices = array_values(array_filter(
                $services,
                static fn(array $s) => ($s['category'] ?? '') === $handle
            ));

            $result[] = [
                'handle' => $handle,
                'required' => !empty($cat['required']) || $handle === 'necessary',
                'defaultEnabled' => !empty($cat['defaultEnabled']) || !empty($cat['required']) || $handle === 'necessary',
                'gcmSignals' => $cat['gcmSignals'] ?? [],
                'tcfPurposes' => $cat['tcfPurposes'] ?? [],
                'name' => (string)($loc['name'] ?? ucfirst($handle)),
                'description' => (string)($loc['description'] ?? ''),
                'services' => $catServices,
            ];
        }

        return $result;
    }

    /**
     * Returns services/cookies with localized name & purpose for the target site.
     */
    public function getLocalizedServices(?Site $site = null): array
    {
        if ($site === null) {
            $site = Craft::$app->getSites()->getCurrentSite();
        }

        $settings = CookieMonster::getInstance()->getSettings();
        $lang = strtolower(substr($site->language, 0, 2));
        $siteHandle = $site->handle;

        $result = [];
        foreach ($settings->getServices() as $service) {
            $handle = (string)($service['handle'] ?? '');
            if ($handle === '') {
                continue;
            }

            $translations = $service['translations'] ?? [];
            $loc = $translations[$siteHandle]
                ?? $translations[$site->language]
                ?? $translations[$lang]
                ?? $translations['en']
                ?? reset($translations)
                ?: [];

            $cookieNames = $service['cookieNames'] ?? [];
            if (is_string($cookieNames)) {
                $cookieNames = array_values(array_filter(array_map('trim', explode(',', $cookieNames))));
            }

            $scriptPatterns = $service['scriptPatterns'] ?? [];
            if (is_string($scriptPatterns)) {
                $scriptPatterns = array_values(array_filter(array_map('trim', explode(',', $scriptPatterns))));
            }

            $result[] = [
                'handle' => $handle,
                'category' => (string)($service['category'] ?? 'necessary'),
                'provider' => (string)($service['provider'] ?? ''),
                'privacyPolicyUrl' => (string)($service['privacyPolicyUrl'] ?? ''),
                'cookieNames' => array_values((array)$cookieNames),
                'scriptPatterns' => array_values((array)$scriptPatterns),
                'duration' => (string)($service['duration'] ?? ''),
                'type' => (string)($service['type'] ?? 'http'),
                'name' => (string)($loc['name'] ?? $handle),
                'purpose' => (string)($loc['purpose'] ?? ''),
            ];
        }

        return $result;
    }

    /**
     * Records an anonymized consent audit log entry in the database.
     */
    public function logConsent(array $payload): string
    {
        $settings = CookieMonster::getInstance()->getSettings();
        $consentId = (string)($payload['consentId'] ?? '');
        if ($consentId === '' || strlen($consentId) > 64) {
            $consentId = StringHelper::UUID();
        }

        if (!$settings->enableAuditLog) {
            return $consentId;
        }

        if (!Craft::$app->getDb()->tableExists(Install::TABLE_CONSENTS)) {
            return $consentId;
        }

        $request = Craft::$app->getRequest();
        $siteId = (int)($payload['siteId'] ?? Craft::$app->getSites()->getCurrentSite()->id);
        $ip = $request->getUserIP() ?: '0.0.0.0';
        $ua = $request->getUserAgent() ?: 'unknown';
        $securityKey = Craft::$app->getConfig()->getGeneral()->securityKey ?: 'tka-cookie-monster-salt';

        // Anonymize IP using HMAC-SHA256 so zero PII is stored while maintaining verifiable integrity
        $ipHash = hash_hmac('sha256', $ip . '|' . date('Y-m'), $securityKey);
        $uaHash = hash_hmac('sha256', $ua, $securityKey);

        $record = ConsentRecord::findOne(['consentId' => $consentId]) ?? new ConsentRecord();
        $record->consentId = $consentId;
        $record->siteId = $siteId;
        $record->policyVersion = (int)($payload['policyVersion'] ?? $settings->policyVersion);
        $record->complianceMode = substr((string)($payload['complianceMode'] ?? $this->resolveComplianceMode()), 0, 32);
        $record->action = substr((string)($payload['action'] ?? 'custom'), 0, 32);
        $record->categories = is_array($payload['categories'] ?? null) ? $payload['categories'] : ['necessary' => true];
        $record->services = is_array($payload['services'] ?? null) ? $payload['services'] : [];
        $record->gpcSignal = !empty($payload['gpcSignal']) || $this->hasServerGpcSignal();
        $record->dntSignal = !empty($payload['dntSignal']) || $this->hasServerDntSignal();
        $record->ipHash = $ipHash;
        $record->userAgentHash = $uaHash;
        $record->countryCode = $this->detectCountryCode();

        $record->save(false);

        return $consentId;
    }

    /**
     * Returns aggregated statistics for the CP Dashboard & Audit Log.
     */
    public function getConsentStats(?int $siteId = null, int $days = 30): array
    {
        if (!Craft::$app->getDb()->tableExists(Install::TABLE_CONSENTS)) {
            return [
                'total' => 0,
                'acceptAll' => 0,
                'rejectAll' => 0,
                'custom' => 0,
                'gpcAuto' => 0,
                'acceptRate' => 0.0,
                'byCategory' => [],
            ];
        }

        $since = (new DateTime())->sub(new DateInterval('P' . max(1, $days) . 'D'))->format('Y-m-d H:i:s');

        $baseQuery = (new Query())
            ->from(Install::TABLE_CONSENTS)
            ->where(['>=', 'dateCreated', $since]);

        if ($siteId !== null && $siteId > 0) {
            $baseQuery->andWhere(['siteId' => $siteId]);
        }

        $total = (int)(clone $baseQuery)->count();
        $acceptAll = (int)(clone $baseQuery)->andWhere(['action' => 'accept_all'])->count();
        $rejectAll = (int)(clone $baseQuery)->andWhere(['action' => 'reject_all'])->count();
        $custom = (int)(clone $baseQuery)->andWhere(['action' => 'custom'])->count();
        $gpcAuto = (int)(clone $baseQuery)->andWhere(['gpcSignal' => true])->count();

        return [
            'total' => $total,
            'acceptAll' => $acceptAll,
            'rejectAll' => $rejectAll,
            'custom' => $custom,
            'gpcAuto' => $gpcAuto,
            'acceptRate' => $total > 0 ? round(($acceptAll / $total) * 100, 1) : 0.0,
        ];
    }

    /**
     * Prunes consent logs older than the configured retention period.
     */
    public function pruneExpiredLogs(?int $retentionDays = null): int
    {
        if (!Craft::$app->getDb()->tableExists(Install::TABLE_CONSENTS)) {
            return 0;
        }

        $days = $retentionDays ?? CookieMonster::getInstance()->getSettings()->auditLogRetentionDays;
        if ($days <= 0) {
            return 0;
        }

        $cutoff = (new DateTime())->sub(new DateInterval('P' . $days . 'D'))->format('Y-m-d H:i:s');

        return Craft::$app->getDb()->createCommand()
            ->delete(Install::TABLE_CONSENTS, ['<', 'dateCreated', $cutoff])
            ->execute();
    }
}

