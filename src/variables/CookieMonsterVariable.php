<?php

declare(strict_types=1);

namespace thekitchenagency\cookiemonster\variables;

use craft\models\Site;
use thekitchenagency\cookiemonster\CookieMonster;
use Twig\Markup;

/**
 * Twig Variable (`craft.cookieMonster`) for TKA Cookie Monster.
 */
class CookieMonsterVariable
{
    public function render(array $overrides = [], bool $force = false): Markup
    {
        return CookieMonster::getInstance()->banner->renderBanner($overrides, $force);
    }

    public function script(
        string $srcOrInline,
        string $category = 'analytics',
        array $attributes = [],
        ?string $service = null
    ): Markup {
        return CookieMonster::getInstance()->banner->renderScriptTag($srcOrInline, $category, $attributes, $service);
    }

    public function embed(
        string $embedUrl,
        string $category = 'preferences',
        array $options = []
    ): Markup {
        return CookieMonster::getInstance()->banner->renderEmbed($embedUrl, $category, $options);
    }

    public function cookieTable(?string $categoryHandle = null): Markup
    {
        return CookieMonster::getInstance()->banner->renderCookieTable($categoryHandle);
    }

    public function triggerButton(?string $label = null, string $class = 'cm-trigger-link'): Markup
    {
        return CookieMonster::getInstance()->banner->renderTriggerButton($label, $class);
    }

    public function hasConsent(string $handle): bool
    {
        return CookieMonster::getInstance()->consent->hasConsent($handle);
    }

    public function getCategories(?Site $site = null): array
    {
        return CookieMonster::getInstance()->consent->getLocalizedCategories($site);
    }

    public function getServices(?Site $site = null): array
    {
        return CookieMonster::getInstance()->consent->getLocalizedServices($site);
    }

    public function getComplianceMode(?Site $site = null): string
    {
        return CookieMonster::getInstance()->consent->resolveComplianceMode($site);
    }
}

