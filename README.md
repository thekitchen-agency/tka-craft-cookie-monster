# TKA Cookie Monster for Craft CMS 5

World-wide compliant, multi-site, themable Cookie Consent & Privacy Management plugin for Craft CMS 5.

## Features

- **Worldwide Compliance Modes**:
  - **GDPR / ePrivacy** (EU/EEA/UK): Strict opt-in, granular category & service controls, equal-prominence Accept/Reject buttons, 1-click consent withdrawal widget.
  - **Swiss revDSG / nDSG**: Transparent provider/cookie disclosure, opt-in gating, and multi-language defaults (DE, FR, IT, EN).
  - **CCPA / CPRA** (US): Opt-out mode with "Do Not Sell or Share My Personal Information" action and automatic **Global Privacy Control (`Sec-GPC: 1` / `navigator.globalPrivacyControl`)** support.
  - **Auto-Detection**: Automatically select the regional framework from CDN geo headers (`CF-IPCountry`, `X-Country-Code`, `CloudFront-Viewer-Country`).
- **Google Consent Mode v2, Microsoft UET & IAB TCF v2.2**:
  - Synchronous `<head>` initialization of `ad_storage`, `ad_user_data`, `ad_personalization`, `analytics_storage`, `functionality_storage`, `personalization_storage`, and `security_storage`.
- **Multi-Site & Multi-Language Ready**:
  - Global categories & service registry stored in Craft Project Config (`project.yaml`), with per-site localized UI strings, legal links, and regional compliance mode overrides.
- **Script Gating, Auto-Blocker & Two-Click Media Embeds**:
  - Twig helpers for `<script type="text/plain" data-cookie-category="...">`, two-click YouTube/Vimeo/Google Maps placeholders, semantic Cookie Declaration tables, and `MutationObserver` auto-blocking.
- **Themable & Overridable**:
  - 5 layout presets (`card-bottom-right`, `card-bottom-left`, `bar-bottom`, `bar-top`, `modal-center`), native `<dialog>` modal, Light/Dark/Auto themes via `--cm-*` CSS Custom Properties, and site template overrides in `templates/_tka-cookie-monster/`.
- **Anonymized Consent Audit Log**:
  - Stores HMAC-SHA256 anonymized consent proof with UUID Consent IDs, policy versions, and CSV export.

## Twig Usage

```twig
{# Automatic injection is enabled by default! Or render manually: #}
{{ craft.cookieMonster.render() }}

{# Gate a script until 'analytics' category is consented: #}
{{ craft.cookieMonster.script('https://www.googletagmanager.com/gtag/js?id=G-XXXXXX', 'analytics', { async: true }, 'google_analytics') }}

{# Two-click placeholder for YouTube / Vimeo / Maps: #}
{{ craft.cookieMonster.embed('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'preferences', { provider: 'YouTube' }) }}

{# Render the full Cookie Declaration Table on your Privacy Policy page: #}
{{ craft.cookieMonster.cookieTable() }}

{# Render a button to re-open the Cookie Preferences modal in your footer: #}
{{ craft.cookieMonster.triggerButton('Cookie Settings', 'footer-link') }}
```

# tka-craft-cookie-monster
