<?php

declare(strict_types=1);

namespace thekitchenagency\cookiemonster\services;

use Craft;
use craft\base\Component;
use craft\helpers\FileHelper;
use thekitchenagency\cookiemonster\CookieMonster;

/**
 * Cookie & Third-Party Script Scanner Service for TKA Cookie Monster.
 */
class ScannerService extends Component
{
    /**
     * Known third-party trackers, embeds, and services signature database.
     */
    public static function knownSignatures(): array
    {
        return [
            'google_analytics' => [
                'handle' => 'google_analytics',
                'category' => 'analytics',
                'provider' => 'Google Ireland Limited / Google LLC',
                'privacyPolicyUrl' => 'https://policies.google.com/privacy',
                'cookieNames' => ['_ga', '_ga_*', '_gid', '_gat*'],
                'scriptPatterns' => ['googletagmanager.com/gtag/js', 'google-analytics.com/analytics.js'],
                'matchRegex' => '/(googletagmanager\.com\/gtag\/js|google-analytics\.com|G-[A-Z0-9]{6,12}|UA-\d+-\d+)/i',
                'duration' => '2 years (_ga) / 24 hours (_gid)',
                'type' => 'http',
                'translations' => [
                    'en' => ['name' => 'Google Analytics 4', 'purpose' => 'Measures website traffic, page views, and user interaction statistics.'],
                    'de' => ['name' => 'Google Analytics 4', 'purpose' => 'Misst Website-Traffic, Seitenaufrufe und Nutzungsstatistiken.'],
                ],
            ],
            'google_tag_manager' => [
                'handle' => 'google_tag_manager',
                'category' => 'necessary',
                'provider' => 'Google Ireland Limited / Google LLC',
                'privacyPolicyUrl' => 'https://policies.google.com/privacy',
                'cookieNames' => [],
                'scriptPatterns' => ['googletagmanager.com/gtm.js'],
                'matchRegex' => '/(googletagmanager\.com\/gtm\.js|GTM-[A-Z0-9]{4,10})/i',
                'duration' => 'Session',
                'type' => 'script',
                'translations' => [
                    'en' => ['name' => 'Google Tag Manager', 'purpose' => 'Manages website tags and triggers Consent Mode v2 signals.'],
                    'de' => ['name' => 'Google Tag Manager', 'purpose' => 'Verwaltet Website-Tags und steuert Consent Mode v2 Signale.'],
                ],
            ],
            'meta_pixel' => [
                'handle' => 'meta_pixel',
                'category' => 'marketing',
                'provider' => 'Meta Platforms Ireland Limited',
                'privacyPolicyUrl' => 'https://www.facebook.com/privacy/policy',
                'cookieNames' => ['_fbp', '_fbc', 'fr'],
                'scriptPatterns' => ['connect.facebook.net'],
                'matchRegex' => '/(connect\.facebook\.net|fbq\s*\()/i',
                'duration' => '3 months',
                'type' => 'pixel',
                'translations' => [
                    'en' => ['name' => 'Meta (Facebook) Pixel', 'purpose' => 'Tracks conversions and builds target audiences for Meta advertising.'],
                    'de' => ['name' => 'Meta (Facebook) Pixel', 'purpose' => 'Erfasst Conversions und erstellt Zielgruppen für Meta-Werbung.'],
                ],
            ],
            'linkedin_insight' => [
                'handle' => 'linkedin_insight',
                'category' => 'marketing',
                'provider' => 'LinkedIn Ireland Unlimited Company',
                'privacyPolicyUrl' => 'https://www.linkedin.com/legal/privacy-policy',
                'cookieNames' => ['bcookie', 'lidc', 'UserMatchHistory', 'AnalyticsSyncHistory'],
                'scriptPatterns' => ['snap.licdn.com'],
                'matchRegex' => '/(snap\.licdn\.com|_linkedin_partner_id)/i',
                'duration' => '30 days - 1 year',
                'type' => 'pixel',
                'translations' => [
                    'en' => ['name' => 'LinkedIn Insight Tag', 'purpose' => 'Enables campaign reporting and conversion tracking for LinkedIn ads.'],
                    'de' => ['name' => 'LinkedIn Insight Tag', 'purpose' => 'Ermöglicht Kampagnen-Reporting und Conversion-Tracking für LinkedIn-Anzeigen.'],
                ],
            ],
            'microsoft_clarity' => [
                'handle' => 'microsoft_clarity',
                'category' => 'analytics',
                'provider' => 'Microsoft Corporation',
                'privacyPolicyUrl' => 'https://privacy.microsoft.com/privacystatement',
                'cookieNames' => ['_clck', '_clsk', 'CLID', 'MR', 'MUID'],
                'scriptPatterns' => ['clarity.ms/tag'],
                'matchRegex' => '/(clarity\.ms\/tag)/i',
                'duration' => '1 year',
                'type' => 'http',
                'translations' => [
                    'en' => ['name' => 'Microsoft Clarity / UET', 'purpose' => 'Captures heatmaps and session analytics to improve website usability.'],
                    'de' => ['name' => 'Microsoft Clarity / UET', 'purpose' => 'Erstellt Heatmaps und Nutzungsanalysen zur Verbesserung der Benutzerfreundlichkeit.'],
                ],
            ],
            'hotjar' => [
                'handle' => 'hotjar',
                'category' => 'analytics',
                'provider' => 'Hotjar Ltd.',
                'privacyPolicyUrl' => 'https://www.hotjar.com/legal/policies/privacy/',
                'cookieNames' => ['_hjSessionUser_*', '_hjSession_*', '_hj*'],
                'scriptPatterns' => ['static.hotjar.com'],
                'matchRegex' => '/(static\.hotjar\.com|hjid)/i',
                'duration' => '30 minutes - 1 year',
                'type' => 'http',
                'translations' => [
                    'en' => ['name' => 'Hotjar', 'purpose' => 'Provides user behavior analytics, heatmaps, and feedback polls.'],
                    'de' => ['name' => 'Hotjar', 'purpose' => 'Bietet Analysen zum Nutzerverhalten, Heatmaps und Feedback-Umfragen.'],
                ],
            ],
            'matomo' => [
                'handle' => 'matomo',
                'category' => 'analytics',
                'provider' => 'Matomo Analytics',
                'privacyPolicyUrl' => 'https://matomo.org/privacy-policy/',
                'cookieNames' => ['_pk_id*', '_pk_ses*', '_pk_ref*'],
                'scriptPatterns' => ['matomo.js', 'piwik.js'],
                'matchRegex' => '/(matomo\.js|piwik\.js|_paq\.push)/i',
                'duration' => '13 months (_pk_id) / 30 minutes (_pk_ses)',
                'type' => 'http',
                'translations' => [
                    'en' => ['name' => 'Matomo Analytics', 'purpose' => 'Privacy-focused web analytics platform measuring visitor interactions.'],
                    'de' => ['name' => 'Matomo Analytics', 'purpose' => 'Datenschutzfreundliche Webanalyse zur Messung von Besucherinteraktionen.'],
                ],
            ],
            'youtube_embed' => [
                'handle' => 'youtube_embed',
                'category' => 'preferences',
                'provider' => 'Google Ireland Limited (YouTube)',
                'privacyPolicyUrl' => 'https://policies.google.com/privacy',
                'cookieNames' => ['YSC', 'VISITOR_INFO1_LIVE', 'PREF'],
                'scriptPatterns' => ['youtube.com/embed', 'youtube-nocookie.com/embed'],
                'matchRegex' => '/(youtube\.com\/embed|youtube-nocookie\.com\/embed|youtu\.be)/i',
                'duration' => 'Session / 6 months',
                'type' => 'iframe',
                'translations' => [
                    'en' => ['name' => 'YouTube Video Embeds', 'purpose' => 'Plays embedded YouTube videos directly on the website.'],
                    'de' => ['name' => 'YouTube Video-Einbettung', 'purpose' => 'Spielt eingebettete YouTube-Videos direkt auf der Website ab.'],
                ],
            ],
            'vimeo_embed' => [
                'handle' => 'vimeo_embed',
                'category' => 'preferences',
                'provider' => 'Vimeo.com, Inc.',
                'privacyPolicyUrl' => 'https://vimeo.com/privacy',
                'cookieNames' => ['vuid', '__cf_bm'],
                'scriptPatterns' => ['player.vimeo.com'],
                'matchRegex' => '/(player\.vimeo\.com)/i',
                'duration' => '2 years',
                'type' => 'iframe',
                'translations' => [
                    'en' => ['name' => 'Vimeo Video Embeds', 'purpose' => 'Plays embedded Vimeo videos directly on the website.'],
                    'de' => ['name' => 'Vimeo Video-Einbettung', 'purpose' => 'Spielt eingebettete Vimeo-Videos direkt auf der Website ab.'],
                ],
            ],
            'google_maps' => [
                'handle' => 'google_maps',
                'category' => 'preferences',
                'provider' => 'Google Ireland Limited',
                'privacyPolicyUrl' => 'https://policies.google.com/privacy',
                'cookieNames' => ['NID', 'CONSENT'],
                'scriptPatterns' => ['google.com/maps', 'maps.googleapis.com'],
                'matchRegex' => '/(google\.com\/maps\/embed|maps\.googleapis\.com\/maps\/api)/i',
                'duration' => '6 months',
                'type' => 'iframe',
                'translations' => [
                    'en' => ['name' => 'Google Maps', 'purpose' => 'Displays interactive maps and location directions.'],
                    'de' => ['name' => 'Google Maps', 'purpose' => 'Zeigt interaktive Karten und Routenplanungen an.'],
                ],
            ],
        ];
    }

    /**
     * Scans the project's @templates directory and live site headers for cookies, scripts, and embeds.
     */
    public function runFullScan(): array
    {
        $settings = CookieMonster::getInstance()->getSettings();
        $registeredServices = $settings->getServices();
        $registeredHandles = array_column($registeredServices, 'handle');

        $registeredCookiePatterns = [];
        foreach ($registeredServices as $svc) {
            foreach (($svc['cookieNames'] ?? []) as $cn) {
                $registeredCookiePatterns[] = strtolower(trim((string)$cn));
            }
        }

        $detectedServices = [];
        $detectedTemplateScripts = [];
        $detectedCookies = [
            [
                'name' => Craft::$app->getConfig()->getGeneral()->csrfTokenName ?: 'CRAFT_CSRF_TOKEN',
                'source' => 'Craft CMS Core (Security)',
                'category' => 'necessary',
                'registered' => true,
            ],
            [
                'name' => $settings->cookieName,
                'source' => 'TKA Cookie Monster (Consent State)',
                'category' => 'necessary',
                'registered' => true,
            ],
        ];

        $signatures = self::knownSignatures();
        $templatesPath = Craft::getAlias('@templates', false);

        if ($templatesPath && is_dir($templatesPath)) {
            $files = FileHelper::findFiles($templatesPath, [
                'only' => ['*.twig', '*.html'],
            ]);

            foreach ($files as $file) {
                $relPath = ltrim(str_replace($templatesPath, '', $file), '/\\');
                $content = @file_get_contents($file);
                if (!is_string($content) || $content === '') {
                    continue;
                }

                // Match known signatures
                foreach ($signatures as $key => $sig) {
                    if (preg_match($sig['matchRegex'], $content)) {
                        if (!isset($detectedServices[$key])) {
                            $detectedServices[$key] = $sig;
                            $detectedServices[$key]['foundIn'] = [];
                            $detectedServices[$key]['isRegistered'] = in_array($sig['handle'], $registeredHandles, true);
                        }
                        if (!in_array($relPath, $detectedServices[$key]['foundIn'], true)) {
                            $detectedServices[$key]['foundIn'][] = $relPath;
                        }
                    }
                }

                // Match external <script src="..."> tags
                if (preg_match_all('/<script\b[^>]*\bsrc=["\']([^"\']+)["\'][^>]*>/i', $content, $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $m) {
                        $fullTag = $m[0];
                        $src = $m[1];
                        if (str_starts_with($src, 'http://') || str_starts_with($src, 'https://') || str_starts_with($src, '//')) {
                            $isGated = stripos($fullTag, 'data-cookie-category') !== false || stripos($fullTag, 'type="text/plain"') !== false;
                            $detectedTemplateScripts[] = [
                                'type' => 'script',
                                'src' => $src,
                                'template' => $relPath,
                                'isGated' => $isGated,
                            ];
                        }
                    }
                }

                // Match external <iframe src="..."> tags
                if (preg_match_all('/<iframe\b[^>]*\bsrc=["\']([^"\']+)["\'][^>]*>/i', $content, $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $m) {
                        $fullTag = $m[0];
                        $src = $m[1];
                        $isGated = stripos($fullTag, 'data-cookie-category') !== false || stripos($fullTag, 'data-cm-src') !== false;
                        $detectedTemplateScripts[] = [
                            'type' => 'iframe',
                            'src' => $src,
                            'template' => $relPath,
                            'isGated' => $isGated,
                        ];
                    }
                }
            }
        }

        return [
            'scannedAt' => date('Y-m-d H:i:s'),
            'detectedServices' => array_values($detectedServices),
            'detectedTemplateScripts' => $detectedTemplateScripts,
            'detectedCookies' => $detectedCookies,
            'catalog' => array_values($signatures),
        ];
    }
}

