<?php

declare(strict_types=1);

namespace thekitchenagency\cookiemonster\models;

use Craft;
use craft\base\Model;
use craft\models\Site;

/**
 * Settings model for TKA Cookie Monster.
 */
class Settings extends Model
{
    // General & Injection
    public string $pluginName = 'Cookie Monster';
    public bool $enabled = true;
    public bool $autoInject = true;
    public bool $hideForLoggedInAdmins = false;
    public bool $hideForBots = true;
    public string $templateOverridePath = '_tka-cookie-monster';

    // Cookie Storage
    public string $cookieName = '';
    public int $cookieExpiryDays = 180;
    public int $cookieRejectedExpiryDays = 180;
    public string $cookieDomain = '';
    public string $cookiePath = '/';
    public string $cookieSameSite = 'Lax';
    public int $policyVersion = 1;

    // Worldwide Compliance & Signals
    public string $defaultComplianceMode = 'gdpr'; // 'gdpr', 'revdsg', 'ccpa', 'auto'
    public string $geoCountryHeader = 'HTTP_CF_IPCOUNTRY'; // Fallback to HTTP_X_COUNTRY_CODE
    public bool $equalButtonProminence = true;
    public bool $respectGpc = true;
    public bool $respectDnt = false;
    public bool $autoBlockScripts = true;
    public bool $clearCookiesOnRevoke = true;

    // Consent Integrations
    public bool $googleConsentModeV2 = true;
    public int $gcmWaitForUpdate = 500;
    public bool $gcmUrlPassthrough = false;
    public bool $gcmAdsDataRedaction = true;
    public bool $microsoftUetConsentMode = true;
    public bool $iabTcfV2 = false;
    public int $iabCmpId = 999;
    public int $iabCmpVersion = 1;

    // Server-side Audit Log
    public bool $enableAuditLog = true;
    public int $auditLogRetentionDays = 365;

    // Appearance & Theming
    public string $layoutPreset = 'card-bottom-right'; // 'bar-bottom', 'bar-top', 'card-bottom-left', 'card-bottom-right', 'modal-center'
    public string $colorScheme = 'auto'; // 'auto', 'light', 'dark'
    public bool $showFloatingWidget = true;
    public string $floatingWidgetPosition = 'bottom-left'; // 'bottom-left', 'bottom-right'
    public bool $backdropOverlay = false;
    public bool $backdropBlur = true;
    public int $zIndex = 2147483000;
    public string $borderRadius = '14px';
    public string $fontFamily = 'inherit';

    // Theme Color Tokens (Light & Dark)
    public string $lightBg = '#ffffff';
    public string $lightSurface = '#f8fafc';
    public string $lightText = '#0f172a';
    public string $lightTextMuted = '#475569';
    public string $lightPrimary = '#0f172a';
    public string $lightPrimaryText = '#ffffff';
    public string $lightSecondary = '#f1f5f9';
    public string $lightSecondaryText = '#0f172a';
    public string $lightBorder = '#e2e8f0';
    public string $lightAccent = '#2563eb';

    public string $darkBg = '#0f172a';
    public string $darkSurface = '#1e293b';
    public string $darkText = '#f8fafc';
    public string $darkTextMuted = '#94a3b8';
    public string $darkPrimary = '#f8fafc';
    public string $darkPrimaryText = '#0f172a';
    public string $darkSecondary = '#1e293b';
    public string $darkSecondaryText = '#f8fafc';
    public string $darkBorder = '#334155';
    public string $darkAccent = '#3b82f6';

    public string $customCss = '';

    // Global Registry & Multi-Site Overrides
    public array $categories = [];
    public array $services = [];
    public array $siteSettings = [];

    public function init(): void
    {
        parent::init();

        if ($this->cookieName === '' || $this->cookieName === 'tka_cookie_monster') {
            $this->cookieName = self::defaultCookieName();
        }
    }

    /**
     * Generates a default cookie name from the primary site name (e.g. `wellershoff_cookie`).
     */
    public static function defaultCookieName(): string
    {
        $siteName = '';
        try {
            $primarySite = Craft::$app?->getSites()?->getPrimarySite();
            $siteName = $primarySite ? (string)$primarySite->getName() : '';
            if ($siteName === '') {
                $siteName = (string)Craft::$app?->getSystemName();
            }
        } catch (\Throwable) {
            $siteName = '';
        }

        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '_', $siteName), '_'));
        if ($slug === '') {
            $slug = 'site';
        }

        return $slug . '_cookie';
    }

    public function defineRules(): array
    {
        return [
            [
                [
                    'pluginName',
                    'templateOverridePath',
                    'cookieName',
                    'cookieDomain',
                    'cookiePath',
                    'cookieSameSite',
                    'defaultComplianceMode',
                    'geoCountryHeader',
                    'layoutPreset',
                    'colorScheme',
                    'floatingWidgetPosition',
                    'borderRadius',
                    'fontFamily',
                    'lightBg',
                    'lightSurface',
                    'lightText',
                    'lightTextMuted',
                    'lightPrimary',
                    'lightPrimaryText',
                    'lightSecondary',
                    'lightSecondaryText',
                    'lightBorder',
                    'lightAccent',
                    'darkBg',
                    'darkSurface',
                    'darkText',
                    'darkTextMuted',
                    'darkPrimary',
                    'darkPrimaryText',
                    'darkSecondary',
                    'darkSecondaryText',
                    'darkBorder',
                    'darkAccent',
                    'customCss',
                ],
                'string',
            ],
            [
                [
                    'enabled',
                    'autoInject',
                    'hideForLoggedInAdmins',
                    'hideForBots',
                    'equalButtonProminence',
                    'respectGpc',
                    'respectDnt',
                    'autoBlockScripts',
                    'clearCookiesOnRevoke',
                    'googleConsentModeV2',
                    'gcmUrlPassthrough',
                    'gcmAdsDataRedaction',
                    'microsoftUetConsentMode',
                    'iabTcfV2',
                    'enableAuditLog',
                    'showFloatingWidget',
                    'backdropOverlay',
                    'backdropBlur',
                ],
                'boolean',
            ],
            [
                [
                    'cookieExpiryDays',
                    'cookieRejectedExpiryDays',
                    'policyVersion',
                    'gcmWaitForUpdate',
                    'iabCmpId',
                    'iabCmpVersion',
                    'auditLogRetentionDays',
                    'zIndex',
                ],
                'integer',
            ],
            [['categories', 'services', 'siteSettings'], 'safe'],
        ];
    }

    /**
     * Returns all configured categories, falling back to rich world-wide defaults.
     */
    public function getCategories(): array
    {
        if (!empty($this->categories)) {
            return array_values($this->categories);
        }

        return self::defaultCategories();
    }

    /**
     * Returns all configured services/cookies, falling back to sensible defaults.
     */
    public function getServices(): array
    {
        if (!empty($this->services)) {
            return array_values($this->services);
        }

        return self::defaultServices();
    }

    /**
     * Returns localized site settings for a specific Craft Site (by handle or ID).
     */
    public function getSiteConfig(?Site $site = null): array
    {
        if ($site === null) {
            $site = Craft::$app->getSites()->getCurrentSite();
        }

        $handle = $site->handle;
        $langPrefix = strtolower(substr($site->language, 0, 2));
        $defaults = self::defaultSiteStrings($langPrefix);

        $stored = $this->siteSettings[$handle] ?? $this->siteSettings[(string)$site->id] ?? [];

        return array_merge($defaults, array_filter($stored, static fn($v) => $v !== null && $v !== ''));
    }

    /**
     * Default cookie categories with DE/EN/FR/IT translations and Google Consent Mode v2 mappings.
     */
    public static function defaultCategories(): array
    {
        return [
            [
                'handle' => 'necessary',
                'required' => true,
                'defaultEnabled' => true,
                'gcmSignals' => ['security_storage'],
                'tcfPurposes' => [1],
                'translations' => [
                    'en' => [
                        'name' => 'Strictly Necessary',
                        'description' => 'Essential cookies required for basic site functionality, security, CSRF protection, and storing your privacy preferences. These cannot be disabled.',
                    ],
                    'de' => [
                        'name' => 'Technisch notwendig',
                        'description' => 'Essenzielle Cookies, die für die grundlegende Funktionalität der Website, Sicherheit, CSRF-Schutz und das Speichern Ihrer Datenschutzeinstellungen erforderlich sind.',
                    ],
                    'fr' => [
                        'name' => 'Strictement nécessaires',
                        'description' => 'Cookies essentiels requis pour le fonctionnement de base du site, la sécurité et la sauvegarde de vos préférences de confidentialité.',
                    ],
                    'it' => [
                        'name' => 'Strettamente necessari',
                        'description' => 'Cookie essenziali richiesti per le funzionalità di base del sito, la sicurezza e il salvataggio delle preferenze sulla privacy.',
                    ],
                ],
            ],
            [
                'handle' => 'preferences',
                'required' => false,
                'defaultEnabled' => false,
                'gcmSignals' => ['functionality_storage', 'personalization_storage'],
                'tcfPurposes' => [5, 6],
                'translations' => [
                    'en' => [
                        'name' => 'Preferences & Functional',
                        'description' => 'Allow the website to remember choices you make (such as language, region, or interactive media embeds like YouTube, Vimeo, and Maps).',
                    ],
                    'de' => [
                        'name' => 'Präferenzen & Funktional',
                        'description' => 'Ermöglichen es der Website, sich Ihre Auswahl zu merken (z. B. Sprache, Region oder eingebettete Medien wie YouTube, Vimeo und Karten).',
                    ],
                    'fr' => [
                        'name' => 'Préférences & Fonctionnels',
                        'description' => 'Permettent au site de mémoriser vos choix (langue, région ou médias intégrés comme YouTube, Vimeo et Maps).',
                    ],
                    'it' => [
                        'name' => 'Preferenze & Funzionali',
                        'description' => 'Consentono al sito di ricordare le scelte effettuate (come lingua, regione o contenuti multimediali incorporati).',
                    ],
                ],
            ],
            [
                'handle' => 'analytics',
                'required' => false,
                'defaultEnabled' => false,
                'gcmSignals' => ['analytics_storage'],
                'tcfPurposes' => [7, 8, 9],
                'translations' => [
                    'en' => [
                        'name' => 'Analytics & Statistics',
                        'description' => 'Help us understand how visitors interact with our website by collecting and reporting usage information anonymously.',
                    ],
                    'de' => [
                        'name' => 'Analyse & Statistik',
                        'description' => 'Helfen uns zu verstehen, wie Besucher mit unserer Website interagieren, indem Informationen anonym gesammelt und ausgewertet werden.',
                    ],
                    'fr' => [
                        'name' => 'Analyse & Statistiques',
                        'description' => 'Nous aident à comprendre comment les visiteurs interagissent avec notre site en collectant des informations de manière anonyme.',
                    ],
                    'it' => [
                        'name' => 'Analisi & Statistiche',
                        'description' => 'Ci aiutano a capire come i visitatori interagiscono con il sito raccogliendo informazioni in forma anonima.',
                    ],
                ],
            ],
            [
                'handle' => 'marketing',
                'required' => false,
                'defaultEnabled' => false,
                'gcmSignals' => ['ad_storage', 'ad_user_data', 'ad_personalization'],
                'tcfPurposes' => [2, 3, 4, 10],
                'translations' => [
                    'en' => [
                        'name' => 'Marketing & Advertising',
                        'description' => 'Used to track visitors across websites to display relevant advertisements and measure campaign effectiveness.',
                    ],
                    'de' => [
                        'name' => 'Marketing & Werbung',
                        'description' => 'Werden verwendet, um Besuchern auf Websites relevante Werbung anzuzeigen und die Wirksamkeit von Kampagnen zu messen.',
                    ],
                    'fr' => [
                        'name' => 'Marketing & Publicité',
                        'description' => 'Utilisés pour suivre les visiteurs sur les sites Web afin d’afficher des publicités pertinentes et de mesurer l’efficacité des campagnes.',
                    ],
                    'it' => [
                        'name' => 'Marketing & Pubblicità',
                        'description' => 'Utilizzati per monitorare i visitatori sui siti web al fine di mostrare annunci pertinenti e misurare l’efficacia delle campagne.',
                    ],
                ],
            ],
        ];
    }

    /**
     * Default services & cookies registry.
     */
    public static function defaultServices(): array
    {
        return [
            [
                'handle' => 'craft_essential',
                'category' => 'necessary',
                'provider' => 'First-Party (Website)',
                'privacyPolicyUrl' => '',
                'cookieNames' => ['CRAFT_CSRF_TOKEN', 'CraftSessionId', self::defaultCookieName()],
                'scriptPatterns' => [],
                'duration' => 'Session / 6 months',
                'type' => 'http',
                'translations' => [
                    'en' => [
                        'name' => 'Security & Consent Storage',
                        'purpose' => 'Protects forms against Cross-Site Request Forgery (CSRF), maintains session security, and stores your cookie consent decision.',
                    ],
                    'de' => [
                        'name' => 'Sicherheits- & Einwilligungsspeicher',
                        'purpose' => 'Schützt Formulare vor CSRF-Angriffen, gewährleistet die Sitzungssicherheit und speichert Ihre Cookie-Auswahl.',
                    ],
                    'fr' => [
                        'name' => 'Sécurité & Stockage du consentement',
                        'purpose' => 'Protège les formulaires contre les attaques CSRF et enregistre vos préférences de consentement.',
                    ],
                    'it' => [
                        'name' => 'Sicurezza & Archiviazione del consenso',
                        'purpose' => 'Protegge i moduli dagli attacchi CSRF e memorizza le preferenze sui cookie.',
                    ],
                ],
            ],
            [
                'handle' => 'google_analytics',
                'category' => 'analytics',
                'provider' => 'Google Ireland Limited / Google LLC',
                'privacyPolicyUrl' => 'https://policies.google.com/privacy',
                'cookieNames' => ['_ga', '_ga_*', '_gid', '_gat*'],
                'scriptPatterns' => ['googletagmanager.com/gtag/js', 'google-analytics.com/analytics.js'],
                'duration' => '2 years (_ga) / 24 hours (_gid)',
                'type' => 'http',
                'translations' => [
                    'en' => [
                        'name' => 'Google Analytics 4',
                        'purpose' => 'Measures website traffic, page views, and user interaction statistics.',
                    ],
                    'de' => [
                        'name' => 'Google Analytics 4',
                        'purpose' => 'Misst Website-Traffic, Seitenaufrufe und Nutzungsstatistiken.',
                    ],
                    'fr' => [
                        'name' => 'Google Analytics 4',
                        'purpose' => 'Mesure le trafic du site Web, les pages vues et les statistiques d’interaction.',
                    ],
                    'it' => [
                        'name' => 'Google Analytics 4',
                        'purpose' => 'Misura il traffico del sito web, le visualizzazioni di pagina e le statistiche di interazione.',
                    ],
                ],
            ],
            [
                'handle' => 'external_media',
                'category' => 'preferences',
                'provider' => 'YouTube / Vimeo / Google Maps',
                'privacyPolicyUrl' => 'https://policies.google.com/privacy',
                'cookieNames' => ['YSC', 'VISITOR_INFO1_LIVE', 'vuid', 'NID'],
                'scriptPatterns' => ['youtube.com/embed', 'youtube-nocookie.com/embed', 'player.vimeo.com', 'google.com/maps/embed'],
                'duration' => 'Session / 6 months',
                'type' => 'iframe',
                'translations' => [
                    'en' => [
                        'name' => 'External Video & Map Embeds',
                        'purpose' => 'Displays embedded videos (YouTube, Vimeo) and interactive maps directly on the page.',
                    ],
                    'de' => [
                        'name' => 'Externe Video- & Karten-Einbettungen',
                        'purpose' => 'Zeigt eingebettete Videos (YouTube, Vimeo) und interaktive Karten direkt auf der Seite an.',
                    ],
                    'fr' => [
                        'name' => 'Vidéos & Cartes externes',
                        'purpose' => 'Affiche des vidéos intégrées (YouTube, Vimeo) et des cartes interactives sur la page.',
                    ],
                    'it' => [
                        'name' => 'Video & Mappe esterne',
                        'purpose' => 'Mostra video incorporati (YouTube, Vimeo) e mappe interattive direttamente sulla pagina.',
                    ],
                ],
            ],
        ];
    }

    /**
     * Localized UI text defaults by 2-letter language code.
     */
    public static function defaultSiteStrings(string $lang = 'en'): array
    {
        $catalog = [
            'de' => [
                'enabled' => true,
                'complianceMode' => 'default',
                'bannerTitle' => 'Wir respektieren Ihre Privatsphäre',
                'bannerDescription' => 'Wir verwenden Cookies und ähnliche Technologien, um die Funktionalität unserer Website zu gewährleisten, Zugriffe zu analysieren und Inhalte zu personalisieren. Sie können selbst entscheiden, welche Kategorien Sie zulassen möchten.',
                'acceptAllLabel' => 'Alle akzeptieren',
                'rejectAllLabel' => 'Nur notwendige',
                'customizeLabel' => 'Einstellungen',
                'savePreferencesLabel' => 'Auswahl speichern',
                'doNotSellLabel' => 'Meine persönlichen Daten nicht verkaufen oder teilen',
                'privacyPolicyUrl' => '/datenschutz',
                'privacyPolicyLabel' => 'Datenschutzerklärung',
                'imprintUrl' => '/impressum',
                'imprintLabel' => 'Impressum',
                'floatingWidgetLabel' => 'Cookie-Einstellungen',
                'modalTitle' => 'Datenschutz- & Cookie-Einstellungen',
                'modalDescription' => 'Hier können Sie Ihre Einwilligungen pro Kategorie oder Dienst jederzeit detailliert verwalten und widerrufen.',
                'cookieDetailsLabel' => 'Cookie-Details anzeigen',
                'alwaysActiveLabel' => 'Immer aktiv',
                'gpcHonoredLabel' => 'Global Privacy Control (GPC) Signal erkannt & aktiviert',
                'embedBlockedTitle' => 'Externer Inhalt blockiert',
                'embedBlockedDescription' => 'Dieser Inhalt wird von einem externen Anbieter bereitgestellt. Mit dem Laden akzeptieren Sie die Datenschutzbestimmungen des Anbieters.',
                'embedLoadOnceLabel' => 'Inhalt einmalig laden',
                'embedAlwaysAllowLabel' => 'Immer erlauben',
            ],
            'fr' => [
                'enabled' => true,
                'complianceMode' => 'default',
                'bannerTitle' => 'Nous respectons votre vie privée',
                'bannerDescription' => 'Nous utilisons des cookies et des technologies similaires pour assurer le bon fonctionnement de notre site, mesurer l’audience et personnaliser les contenus.',
                'acceptAllLabel' => 'Tout accepter',
                'rejectAllLabel' => 'Tout refuser',
                'customizeLabel' => 'Personnaliser',
                'savePreferencesLabel' => 'Enregistrer mes choix',
                'doNotSellLabel' => 'Ne pas vendre ni partager mes données personnelles',
                'privacyPolicyUrl' => '/confidentialite',
                'privacyPolicyLabel' => 'Politique de confidentialité',
                'imprintUrl' => '/mentions-legales',
                'imprintLabel' => 'Mentions légales',
                'floatingWidgetLabel' => 'Gestion des cookies',
                'modalTitle' => 'Paramètres de confidentialité et des cookies',
                'modalDescription' => 'Vous pouvez modifier vos préférences de consentement par catégorie à tout moment.',
                'cookieDetailsLabel' => 'Voir les détails des cookies',
                'alwaysActiveLabel' => 'Toujours actif',
                'gpcHonoredLabel' => 'Signal Global Privacy Control (GPC) détecté et respecté',
                'embedBlockedTitle' => 'Contenu externe bloqué',
                'embedBlockedDescription' => 'Ce contenu est fourni par un service tiers. En l’affichant, vous acceptez ses conditions de confidentialité.',
                'embedLoadOnceLabel' => 'Charger une fois',
                'embedAlwaysAllowLabel' => 'Toujours autoriser',
            ],
            'it' => [
                'enabled' => true,
                'complianceMode' => 'default',
                'bannerTitle' => 'Rispettiamo la tua privacy',
                'bannerDescription' => 'Utilizziamo cookie e tecnologie simili per garantire il funzionamento del sito, analizzare il traffico e personalizzare i contenuti.',
                'acceptAllLabel' => 'Accetta tutti',
                'rejectAllLabel' => 'Rifiuta non necessari',
                'customizeLabel' => 'Personalizza',
                'savePreferencesLabel' => 'Salva preferenze',
                'doNotSellLabel' => 'Non vendere o condividere i miei dati personali',
                'privacyPolicyUrl' => '/privacy',
                'privacyPolicyLabel' => 'Informativa sulla privacy',
                'imprintUrl' => '/note-legali',
                'imprintLabel' => 'Note legali',
                'floatingWidgetLabel' => 'Impostazioni cookie',
                'modalTitle' => 'Impostazioni privacy e cookie',
                'modalDescription' => 'Gestisci le tue preferenze di consenso per ciascuna categoria in qualsiasi momento.',
                'cookieDetailsLabel' => 'Mostra dettagli cookie',
                'alwaysActiveLabel' => 'Sempre attivo',
                'gpcHonoredLabel' => 'Segnale Global Privacy Control (GPC) rilevato e applicato',
                'embedBlockedTitle' => 'Contenuto esterno bloccato',
                'embedBlockedDescription' => 'Questo contenuto è fornito da una terza parte. Caricandolo accetti l’informativa sulla privacy del fornitore.',
                'embedLoadOnceLabel' => 'Carica una volta',
                'embedAlwaysAllowLabel' => 'Consenti sempre',
            ],
            'en' => [
                'enabled' => true,
                'complianceMode' => 'default',
                'bannerTitle' => 'We value your privacy',
                'bannerDescription' => 'We use cookies and similar technologies to ensure essential site functionality, analyze traffic, and personalize content. You can accept all cookies, reject non-essential ones, or customize your preferences at any time.',
                'acceptAllLabel' => 'Accept All',
                'rejectAllLabel' => 'Reject Non-Essential',
                'customizeLabel' => 'Customize',
                'savePreferencesLabel' => 'Save Preferences',
                'doNotSellLabel' => 'Do Not Sell or Share My Personal Information',
                'privacyPolicyUrl' => '/privacy-policy',
                'privacyPolicyLabel' => 'Privacy Policy',
                'imprintUrl' => '/imprint',
                'imprintLabel' => 'Imprint',
                'floatingWidgetLabel' => 'Cookie Settings',
                'modalTitle' => 'Privacy & Cookie Preferences',
                'modalDescription' => 'Manage your consent preferences by category or service below. You can withdraw or change your consent at any time.',
                'cookieDetailsLabel' => 'Show cookie details',
                'alwaysActiveLabel' => 'Always Active',
                'gpcHonoredLabel' => 'Global Privacy Control (GPC) signal detected & honored',
                'embedBlockedTitle' => 'External Content Blocked',
                'embedBlockedDescription' => 'This content is hosted by an external provider. By loading it, you accept the provider’s privacy policy and cookies.',
                'embedLoadOnceLabel' => 'Load once',
                'embedAlwaysAllowLabel' => 'Always allow',
            ],
        ];

        return $catalog[$lang] ?? $catalog['en'];
    }
}

