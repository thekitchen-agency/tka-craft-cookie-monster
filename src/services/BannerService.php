<?php

declare(strict_types=1);

namespace thekitchenagency\cookiemonster\services;

use Craft;
use craft\base\Component;
use craft\helpers\Html;
use craft\helpers\Json;
use craft\helpers\Template;
use craft\helpers\UrlHelper;
use craft\models\Site;
use craft\web\View;
use thekitchenagency\cookiemonster\CookieMonster;
use Twig\Markup;

/**
 * Banner & Frontend Rendering Service for TKA Cookie Monster.
 */
class BannerService extends Component
{
    private bool $renderedInRequest = false;
    private bool $headInjectedInRequest = false;

    /**
     * Checks whether the cookie banner should be active for the current web request.
     */
    public function shouldRender(?Site $site = null): bool
    {
        $request = Craft::$app->getRequest();
        if (
            $request->getIsConsoleRequest()
            || $request->getIsCpRequest()
            || $request->getIsActionRequest()
            || $request->getIsAjax()
            || $request->getIsLivePreview()
        ) {
            return false;
        }

        $settings = CookieMonster::getInstance()->getSettings();
        if (!$settings->enabled) {
            return false;
        }

        if ($site === null) {
            $site = Craft::$app->getSites()->getCurrentSite();
        }

        $siteConfig = $settings->getSiteConfig($site);
        if (isset($siteConfig['enabled']) && !$siteConfig['enabled']) {
            return false;
        }

        if ($settings->hideForLoggedInAdmins) {
            $user = Craft::$app->getUser()->getIdentity();
            if ($user !== null && $user->admin) {
                return false;
            }
        }

        if ($settings->hideForBots) {
            $ua = strtolower($request->getUserAgent() ?? '');
            if ($ua !== '' && preg_match('/(bot|crawl|spider|slurp|lighthouse|pagespeed|gtmetrix|headless)/i', $ua)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Injects the early <head> Consent Mode v2 + Auto-Blocker + CSS variables before GTM/scripts execute.
     */
    public function injectHeadAssets(?Site $site = null): void
    {
        if ($this->headInjectedInRequest || !$this->shouldRender($site)) {
            return;
        }
        $this->headInjectedInRequest = true;

        $view = Craft::$app->getView();
        $view->registerHtml($this->getHeadHtml($site), View::POS_HEAD, 'tka-cookie-monster-head');
    }

    /**
     * Returns the early <head> HTML (CSS Custom Properties + Google Consent Mode v2 + UET + TCF v2.2 + Config).
     */
    public function getHeadHtml(?Site $site = null): string
    {
        if ($site === null) {
            $site = Craft::$app->getSites()->getCurrentSite();
        }

        $settings = CookieMonster::getInstance()->getSettings();
        $consentService = CookieMonster::getInstance()->consent;

        $complianceMode = $consentService->resolveComplianceMode($site);
        $categories = $consentService->getLocalizedCategories($site);
        $services = $consentService->getLocalizedServices($site);

        // Build GCM signal mapping per category
        $gcmCategoryMap = [];
        foreach ($categories as $cat) {
            foreach (($cat['gcmSignals'] ?? []) as $signal) {
                $gcmCategoryMap[$signal] = $cat['handle'];
            }
        }

        // Build auto-block patterns & cookie patterns
        $blockRules = [];
        $cookieMap = [];
        foreach ($services as $svc) {
            foreach (($svc['scriptPatterns'] ?? []) as $pattern) {
                if ($pattern !== '') {
                    $blockRules[] = [
                        'pattern' => $pattern,
                        'category' => $svc['category'],
                        'service' => $svc['handle'],
                    ];
                }
            }
            foreach (($svc['cookieNames'] ?? []) as $cookiePattern) {
                if ($cookiePattern !== '') {
                    $cookieMap[] = [
                        'pattern' => $cookiePattern,
                        'category' => $svc['category'],
                        'service' => $svc['handle'],
                    ];
                }
            }
        }

        $clientConfig = [
            'siteId' => $site->id,
            'siteHandle' => $site->handle,
            'language' => $site->language,
            'cookieName' => $settings->cookieName,
            'cookieExpiryDays' => $settings->cookieExpiryDays,
            'cookieRejectedExpiryDays' => $settings->cookieRejectedExpiryDays,
            'cookieDomain' => $settings->cookieDomain,
            'cookiePath' => $settings->cookiePath ?: '/',
            'cookieSameSite' => $settings->cookieSameSite ?: 'Lax',
            'policyVersion' => $settings->policyVersion,
            'complianceMode' => $complianceMode,
            'respectGpc' => $settings->respectGpc,
            'respectDnt' => $settings->respectDnt,
            'serverGpc' => $consentService->hasServerGpcSignal(),
            'serverDnt' => $consentService->hasServerDntSignal(),
            'googleConsentModeV2' => $settings->googleConsentModeV2,
            'gcmWaitForUpdate' => $settings->gcmWaitForUpdate,
            'gcmUrlPassthrough' => $settings->gcmUrlPassthrough,
            'gcmAdsDataRedaction' => $settings->gcmAdsDataRedaction,
            'gcmCategoryMap' => $gcmCategoryMap,
            'microsoftUetConsentMode' => $settings->microsoftUetConsentMode,
            'iabTcfV2' => $settings->iabTcfV2,
            'iabCmpId' => $settings->iabCmpId,
            'iabCmpVersion' => $settings->iabCmpVersion,
            'autoBlockScripts' => $settings->autoBlockScripts,
            'clearCookiesOnRevoke' => $settings->clearCookiesOnRevoke,
            'enableAuditLog' => $settings->enableAuditLog,
            'logEndpoint' => UrlHelper::actionUrl('tka-cookie-monster/consent/log'),
            'categories' => array_map(static fn(array $c) => [
                'handle' => $c['handle'],
                'required' => $c['required'],
                'defaultEnabled' => $c['defaultEnabled'],
            ], $categories),
            'blockRules' => $blockRules,
            'cookieMap' => $cookieMap,
        ];

        $jsonConfig = Json::encode($clientConfig);

        // Build early inline script for synchronous Consent Mode v2 & Auto-Blocker
        $earlyJs = <<<JS
(function(){
  window.TKACookieMonsterConfig = {$jsonConfig};
  var cfg = window.TKACookieMonsterConfig;
  var saved = null;
  try {
    var m = document.cookie.match(new RegExp('(?:^|; )' + cfg.cookieName.replace(/([.\$?*|{}\\(\\)\\[\\]\\\\\\/\\+^])/g, '\\\\\$1') + '=([^;]*)'));
    if (m) {
      var parsed = JSON.parse(decodeURIComponent(m[1]));
      if (parsed && parsed.version === cfg.policyVersion) { saved = parsed; }
    }
  } catch (e) {}

  var gpc = Boolean((cfg.respectGpc && (navigator.globalPrivacyControl === true || cfg.serverGpc)) || (cfg.respectDnt && (navigator.doNotTrack === '1' || cfg.serverDnt)));
  var isOptOut = cfg.complianceMode === 'ccpa';
  var initialCats = { necessary: true };
  for (var i = 0; i < cfg.categories.length; i++) {
    var c = cfg.categories[i];
    if (c.required) { initialCats[c.handle] = true; }
    else if (saved && saved.categories && typeof saved.categories[c.handle] === 'boolean') { initialCats[c.handle] = saved.categories[c.handle]; }
    else if (isOptOut) { initialCats[c.handle] = (gpc && c.handle === 'marketing') ? false : true; }
    else { initialCats[c.handle] = false; }
  }
  window.__tkaInitialCategories = initialCats;

  if (cfg.googleConsentModeV2) {
    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function(){ window.dataLayer.push(arguments); };
    var gState = function(sig) {
      var ch = (cfg.gcmCategoryMap && cfg.gcmCategoryMap[sig]) || (sig === 'analytics_storage' ? 'analytics' : (sig === 'functionality_storage' || sig === 'personalization_storage' ? 'preferences' : 'marketing'));
      return initialCats[ch] ? 'granted' : 'denied';
    };
    window.gtag('consent', 'default', {
      ad_storage: gState('ad_storage'),
      ad_user_data: gState('ad_user_data'),
      ad_personalization: gState('ad_personalization'),
      analytics_storage: gState('analytics_storage'),
      functionality_storage: gState('functionality_storage'),
      personalization_storage: gState('personalization_storage'),
      security_storage: 'granted',
      wait_for_update: cfg.gcmWaitForUpdate || 500
    });
    if (cfg.gcmAdsDataRedaction) { window.gtag('set', 'ads_data_redaction', true); }
    if (cfg.gcmUrlPassthrough) { window.gtag('set', 'url_passthrough', true); }
  }

  if (cfg.microsoftUetConsentMode) {
    window.uetq = window.uetq || [];
    window.uetq.push('consent', 'default', { ad_storage: initialCats.marketing ? 'granted' : 'denied' });
  }

  if (cfg.iabTcfV2 && typeof window.__tcfapi !== 'function') {
    var tcfQueue = [];
    window.__tcfapi = function(cmd, version, cb, param) {
      if (cmd === 'ping') {
        if (typeof cb === 'function') cb({ gdprApplies: cfg.complianceMode !== 'ccpa', cmpLoaded: true, cmpStatus: 'loaded', displayStatus: saved ? 'hidden' : 'visible', apiVersion: '2.2', cmpVersion: cfg.iabCmpVersion, cmpId: cfg.iabCmpId });
      } else if (cmd === 'getTCData' || cmd === 'addEventListener') {
        var tcData = { tcString: '', tcfPolicyVersion: 4, cmpId: cfg.iabCmpId, cmpVersion: cfg.iabCmpVersion, gdprApplies: cfg.complianceMode !== 'ccpa', eventStatus: saved ? 'useractioncomplete' : 'tcloaded', cmpStatus: 'loaded', listenerId: tcfQueue.length + 1, purpose: { consents: { 1: true, 2: !!initialCats.marketing, 3: !!initialCats.marketing, 4: !!initialCats.marketing, 5: !!initialCats.preferences, 6: !!initialCats.preferences, 7: !!initialCats.analytics, 8: !!initialCats.analytics, 9: !!initialCats.analytics, 10: !!initialCats.marketing } } };
        if (cmd === 'addEventListener') tcfQueue.push(cb);
        if (typeof cb === 'function') cb(tcData, true);
      } else if (cmd === 'removeEventListener') {
        if (typeof cb === 'function') cb(true);
      }
    };
    window.__tkaTcfListeners = tcfQueue;
  }

  if (cfg.autoBlockScripts && cfg.blockRules && cfg.blockRules.length > 0) {
    var matchRule = function(url) {
      if (!url) return null;
      var u = String(url).toLowerCase();
      for (var j = 0; j < cfg.blockRules.length; j++) {
        var r = cfg.blockRules[j];
        if (r.pattern && u.indexOf(String(r.pattern).toLowerCase()) !== -1) return r;
      }
      return null;
    };
    var obs = new MutationObserver(function(mutations) {
      var cats = (window.TKACookieMonster && window.TKACookieMonster.getCategories) ? window.TKACookieMonster.getCategories() : window.__tkaInitialCategories;
      for (var mIdx = 0; mIdx < mutations.length; mIdx++) {
        var added = mutations[mIdx].addedNodes;
        for (var nIdx = 0; nIdx < added.length; nIdx++) {
          var node = added[nIdx];
          if (!node || node.nodeType !== 1) continue;
          if (node.tagName === 'SCRIPT' && node.src && node.getAttribute('type') !== 'text/plain' && !node.hasAttribute('data-cm-unblocked')) {
            var rule = matchRule(node.src);
            if (rule && (!cats || !cats[rule.category])) {
              node.setAttribute('data-cookie-category', rule.category);
              if (rule.service) node.setAttribute('data-cookie-service', rule.service);
              node.setAttribute('data-cm-src', node.src);
              node.setAttribute('type', 'text/plain');
              node.removeAttribute('src');
            }
          }
        }
      }
    });
    obs.observe(document.documentElement, { childList: true, subtree: true });
    window.__tkaMutationObserver = obs;
  }
})();
JS;

        $cssUrl = $this->getPublishedAssetUrl('css/cookie-monster.css');
        $jsUrl = $this->getPublishedAssetUrl('js/cookie-monster.js');
        $themeCss = $this->buildThemeCssVariables();

        $out = [];
        $out[] = '<meta name="color-scheme" content="light dark">';
        if ($cssUrl) {
            $out[] = Html::cssFile($cssUrl);
        }
        $out[] = "<style id=\"tka-cookie-monster-theme\">{$themeCss}</style>";
        $out[] = "<script id=\"tka-cookie-monster-init\">{$earlyJs}</script>";
        if ($jsUrl) {
            $out[] = Html::jsFile($jsUrl, ['defer' => true]);
        }

        return implode("\n", $out);
    }

    /**
     * Publishes frontend asset directory and returns the public URL for a relative path.
     */
    public function getPublishedAssetUrl(string $relativePath): ?string
    {
        $sourceDir = dirname(__DIR__) . '/web/assets/frontend/dist';
        if (!is_dir($sourceDir)) {
            return null;
        }

        try {
            [, $baseUrl] = Craft::$app->getAssetManager()->publish($sourceDir);
            $filePath = $sourceDir . '/' . ltrim($relativePath, '/');
            $v = is_file($filePath) ? '?v=' . filemtime($filePath) : '';
            return rtrim($baseUrl, '/') . '/' . ltrim($relativePath, '/') . $v;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Builds the CSS Custom Properties block for easy theming & light/dark mode support.
     */
    public function buildThemeCssVariables(): string
    {
        $s = CookieMonster::getInstance()->getSettings();

        $css = <<<CSS
:root {
  color-scheme: light dark;
  --cm-z-index: {$s->zIndex};
  --cm-radius: {$s->borderRadius};
  --cm-font-family: {$s->fontFamily};

  --cm-light-bg: {$s->lightBg};
  --cm-light-surface: {$s->lightSurface};
  --cm-light-text: {$s->lightText};
  --cm-light-text-muted: {$s->lightTextMuted};
  --cm-light-primary: {$s->lightPrimary};
  --cm-light-primary-text: {$s->lightPrimaryText};
  --cm-light-secondary: {$s->lightSecondary};
  --cm-light-secondary-text: {$s->lightSecondaryText};
  --cm-light-border: {$s->lightBorder};
  --cm-light-accent: {$s->lightAccent};

  --cm-dark-bg: {$s->darkBg};
  --cm-dark-surface: {$s->darkSurface};
  --cm-dark-text: {$s->darkText};
  --cm-dark-text-muted: {$s->darkTextMuted};
  --cm-dark-primary: {$s->darkPrimary};
  --cm-dark-primary-text: {$s->darkPrimaryText};
  --cm-dark-secondary: {$s->darkSecondary};
  --cm-dark-secondary-text: {$s->darkSecondaryText};
  --cm-dark-border: {$s->darkBorder};
  --cm-dark-accent: {$s->darkAccent};

  --cm-bg: var(--cm-light-bg);
  --cm-surface: var(--cm-light-surface);
  --cm-text: var(--cm-light-text);
  --cm-text-muted: var(--cm-light-text-muted);
  --cm-primary: var(--cm-light-primary);
  --cm-primary-text: var(--cm-light-primary-text);
  --cm-secondary: var(--cm-light-secondary);
  --cm-secondary-text: var(--cm-light-secondary-text);
  --cm-border: var(--cm-light-border);
  --cm-accent: var(--cm-light-accent);
}
CSS;

        if ($s->colorScheme === 'dark') {
            $css .= <<<CSS

.cm-root, dialog.cm-modal {
  color-scheme: dark;
  --cm-bg: var(--cm-dark-bg);
  --cm-surface: var(--cm-dark-surface);
  --cm-text: var(--cm-dark-text);
  --cm-text-muted: var(--cm-dark-text-muted);
  --cm-primary: var(--cm-dark-primary);
  --cm-primary-text: var(--cm-dark-primary-text);
  --cm-secondary: var(--cm-dark-secondary);
  --cm-secondary-text: var(--cm-dark-secondary-text);
  --cm-border: var(--cm-dark-border);
  --cm-accent: var(--cm-dark-accent);
}
CSS;
        } elseif ($s->colorScheme === 'auto') {
            $css .= <<<CSS

@media (prefers-color-scheme: dark) {
  :root {
    --cm-bg: var(--cm-dark-bg);
    --cm-surface: var(--cm-dark-surface);
    --cm-text: var(--cm-dark-text);
    --cm-text-muted: var(--cm-dark-text-muted);
    --cm-primary: var(--cm-dark-primary);
    --cm-primary-text: var(--cm-dark-primary-text);
    --cm-secondary: var(--cm-dark-secondary);
    --cm-secondary-text: var(--cm-dark-secondary-text);
    --cm-border: var(--cm-dark-border);
    --cm-accent: var(--cm-dark-accent);
  }
}
@supports (color: light-dark(white, black)) {
  :root {
    --cm-bg: light-dark(var(--cm-light-bg), var(--cm-dark-bg));
    --cm-surface: light-dark(var(--cm-light-surface), var(--cm-dark-surface));
    --cm-text: light-dark(var(--cm-light-text), var(--cm-dark-text));
    --cm-text-muted: light-dark(var(--cm-light-text-muted), var(--cm-dark-text-muted));
    --cm-primary: light-dark(var(--cm-light-primary), var(--cm-dark-primary));
    --cm-primary-text: light-dark(var(--cm-light-primary-text), var(--cm-dark-primary-text));
    --cm-secondary: light-dark(var(--cm-light-secondary), var(--cm-dark-secondary));
    --cm-secondary-text: light-dark(var(--cm-light-secondary-text), var(--cm-dark-secondary-text));
    --cm-border: light-dark(var(--cm-light-border), var(--cm-dark-border));
    --cm-accent: light-dark(var(--cm-light-accent), var(--cm-dark-accent));
  }
}
CSS;
        }

        if (trim($s->customCss) !== '') {
            $css .= "\n" . $s->customCss;
        }

        return $css;
    }

    /**
     * Renders the complete Cookie Banner + Modal + Floating Reopen Widget markup.
     */
    public function renderBanner(array $overrides = [], bool $force = false): Markup
    {
        $site = Craft::$app->getSites()->getCurrentSite();
        if (!$force && !$this->shouldRender($site)) {
            return Template::raw('');
        }

        $this->injectHeadAssets($site);
        $this->renderedInRequest = true;

        $settings = CookieMonster::getInstance()->getSettings();
        $consentService = CookieMonster::getInstance()->consent;

        $siteConfig = array_merge($settings->getSiteConfig($site), $overrides);
        $complianceMode = $consentService->resolveComplianceMode($site);
        $categories = $consentService->getLocalizedCategories($site);
        $services = $consentService->getLocalizedServices($site);

        $variables = [
            'settings' => $settings,
            'siteConfig' => $siteConfig,
            'complianceMode' => $complianceMode,
            'categories' => $categories,
            'services' => $services,
            'site' => $site,
            'serverGpc' => $consentService->hasServerGpcSignal(),
        ];

        $html = $this->renderOverridableTemplate('banner', $variables);
        return Template::raw($html);
    }

    /**
     * Renders a consent-gated <script type="text/plain" data-cookie-category="..."> tag.
     */
    public function renderScriptTag(
        string $srcOrInline,
        string $category = 'analytics',
        array $attributes = [],
        ?string $service = null
    ): Markup {
        $isUrl = str_starts_with($srcOrInline, 'http://')
            || str_starts_with($srcOrInline, 'https://')
            || str_starts_with($srcOrInline, '//')
            || str_starts_with($srcOrInline, '/');

        $attrs = array_merge($attributes, [
            'type' => 'text/plain',
            'data-cookie-category' => $category,
        ]);

        if ($service !== null && $service !== '') {
            $attrs['data-cookie-service'] = $service;
        }

        if ($isUrl) {
            $attrs['data-cm-src'] = $srcOrInline;
            return Template::raw(Html::tag('script', '', $attrs));
        }

        return Template::raw(Html::tag('script', $srcOrInline, $attrs));
    }

    /**
     * Renders a two-click consent placeholder for iframes (YouTube, Vimeo, Google Maps, etc.).
     */
    public function renderEmbed(
        string $embedUrl,
        string $category = 'preferences',
        array $options = []
    ): Markup {
        $site = Craft::$app->getSites()->getCurrentSite();
        $settings = CookieMonster::getInstance()->getSettings();
        $siteConfig = $settings->getSiteConfig($site);

        $providerName = $options['provider'] ?? $this->guessProviderName($embedUrl);
        $serviceHandle = $options['service'] ?? 'external_media';
        $title = $options['title'] ?? ($siteConfig['embedBlockedTitle'] . ' (' . $providerName . ')');
        $description = $options['description'] ?? $siteConfig['embedBlockedDescription'];
        $aspectRatio = $options['aspectRatio'] ?? '16 / 9';
        $iframeTitle = $options['iframeTitle'] ?? ($providerName . ' Embedded Content');

        $html = $this->renderOverridableTemplate('embed', [
            'embedUrl' => $embedUrl,
            'category' => $category,
            'service' => $serviceHandle,
            'provider' => $providerName,
            'title' => $title,
            'description' => $description,
            'aspectRatio' => $aspectRatio,
            'iframeTitle' => $iframeTitle,
            'siteConfig' => $siteConfig,
            'options' => $options,
        ]);

        return Template::raw($html);
    }

    /**
     * Renders a semantic HTML table of all cookies/services for the Privacy Policy page.
     */
    public function renderCookieTable(?string $categoryHandle = null): Markup
    {
        $site = Craft::$app->getSites()->getCurrentSite();
        $consentService = CookieMonster::getInstance()->consent;
        $categories = $consentService->getLocalizedCategories($site);

        if ($categoryHandle !== null && $categoryHandle !== '') {
            $categories = array_values(array_filter(
                $categories,
                static fn(array $c) => $c['handle'] === $categoryHandle
            ));
        }

        $html = $this->renderOverridableTemplate('cookie-table', [
            'categories' => $categories,
            'site' => $site,
        ]);

        return Template::raw($html);
    }

    /**
     * Renders a button that opens the Cookie Preferences dialog when clicked.
     */
    public function renderTriggerButton(?string $label = null, string $class = 'cm-trigger-link'): Markup
    {
        $site = Craft::$app->getSites()->getCurrentSite();
        $siteConfig = CookieMonster::getInstance()->getSettings()->getSiteConfig($site);
        $text = $label ?: ($siteConfig['floatingWidgetLabel'] ?? 'Cookie Settings');

        return Template::raw(Html::button(Html::encode($text), [
            'type' => 'button',
            'class' => $class,
            'data-cookie-monster-open' => 'true',
        ]));
    }

    public function hasRenderedInRequest(): bool
    {
        return $this->renderedInRequest;
    }

    /**
     * Renders a template from the site's override directory if it exists, otherwise from the plugin's frontend templates.
     */
    private function renderOverridableTemplate(string $templateName, array $variables): string
    {
        $view = Craft::$app->getView();
        $settings = CookieMonster::getInstance()->getSettings();
        $overridePrefix = trim($settings->templateOverridePath ?: '_tka-cookie-monster', '/');
        $siteTemplate = $overridePrefix . '/' . $templateName;

        $oldMode = $view->getTemplateMode();
        try {
            $view->setTemplateMode(View::TEMPLATE_MODE_SITE);
            if ($view->doesTemplateExist($siteTemplate)) {
                return $view->renderTemplate($siteTemplate, $variables);
            }

            $view->setTemplateMode(View::TEMPLATE_MODE_CP);
            return $view->renderTemplate('tka-cookie-monster/frontend/' . $templateName, $variables);
        } finally {
            $view->setTemplateMode($oldMode);
        }
    }

    private function guessProviderName(string $url): string
    {
        $u = strtolower($url);
        if (str_contains($u, 'youtube.com') || str_contains($u, 'youtube-nocookie.com') || str_contains($u, 'youtu.be')) {
            return 'YouTube';
        }
        if (str_contains($u, 'vimeo.com')) {
            return 'Vimeo';
        }
        if (str_contains($u, 'google.com/maps') || str_contains($u, 'maps.google')) {
            return 'Google Maps';
        }
        if (str_contains($u, 'spotify.com')) {
            return 'Spotify';
        }
        if (str_contains($u, 'soundcloud.com')) {
            return 'SoundCloud';
        }
        $host = parse_url($url, PHP_URL_HOST);
        return is_string($host) && $host !== '' ? preg_replace('/^www\./i', '', $host) : 'External Provider';
    }
}

