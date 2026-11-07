<?php

declare(strict_types=1);

namespace thekitchenagency\cookiemonster\web\twig;

use thekitchenagency\cookiemonster\CookieMonster;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

/**
 * Twig Extension for TKA Cookie Monster.
 */
class CookieMonsterTwigExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('cookieMonsterBanner', [$this, 'renderBanner'], ['is_safe' => ['html']]),
            new TwigFunction('cookieMonsterScript', [$this, 'renderScript'], ['is_safe' => ['html']]),
            new TwigFunction('cookieMonsterEmbed', [$this, 'renderEmbed'], ['is_safe' => ['html']]),
            new TwigFunction('cookieMonsterTable', [$this, 'renderCookieTable'], ['is_safe' => ['html']]),
            new TwigFunction('cookieMonsterTrigger', [$this, 'renderTrigger'], ['is_safe' => ['html']]),
            new TwigFunction('hasCookieConsent', [$this, 'hasConsent']),
        ];
    }

    public function renderBanner(array $overrides = [], bool $force = false): Markup
    {
        return CookieMonster::getInstance()->banner->renderBanner($overrides, $force);
    }

    public function renderScript(
        string $srcOrInline,
        string $category = 'analytics',
        array $attributes = [],
        ?string $service = null
    ): Markup {
        return CookieMonster::getInstance()->banner->renderScriptTag($srcOrInline, $category, $attributes, $service);
    }

    public function renderEmbed(
        string $embedUrl,
        string $category = 'preferences',
        array $options = []
    ): Markup {
        return CookieMonster::getInstance()->banner->renderEmbed($embedUrl, $category, $options);
    }

    public function renderCookieTable(?string $categoryHandle = null): Markup
    {
        return CookieMonster::getInstance()->banner->renderCookieTable($categoryHandle);
    }

    public function renderTrigger(?string $label = null, string $class = 'cm-trigger-link'): Markup
    {
        return CookieMonster::getInstance()->banner->renderTriggerButton($label, $class);
    }

    public function hasConsent(string $handle): bool
    {
        return CookieMonster::getInstance()->consent->hasConsent($handle);
    }
}

