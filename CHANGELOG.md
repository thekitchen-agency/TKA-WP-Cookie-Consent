# Changelog

All notable changes to the TKA Cookie Consent plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [2.0.0] - 2026-12-12

### Added
- **Modular Architecture & Templates**:
  - Separated frontend rendering into `includes/Frontend/Renderer.php` and customizable templates (`templates/frontend/banner.php`, `templates/frontend/cookie-table.php`, `templates/frontend/embed.php`).
  - Added `includes/Settings/SettingsManager.php` and `includes/Migration/Migrator.php` for structured settings management and upgrades.
- **Compliance, Audit Log & Scanner Services**:
  - Added `includes/Services/AuditLogService.php` for consent audit logging.
  - Added `includes/Services/ComplianceService.php` for multi-framework compliance handling (GDPR, revDSG, CCPA, GCM v2, WP Consent API).
  - Extracted script/GTM scanning into `includes/Services/ScannerService.php` and expanded `ServiceRegistry.php`.
- **Gutenberg Cookie Policy Block**:
  - Added `includes/Blocks/CookiePolicyBlock.php` and `assets/js/blocks.js` for inserting the Cookie Policy / Declaration via the block editor.
- **Admin UI & WPML**:
  - Added `assets/css/admin.css` and updated `wpml-config.xml` for expanded multilingual string configuration.

### Changed
- Updated `tka-cookie-consent.php` plugin version to `2.0.0` and refactored `Plugin.php`, `AdminSettings.php`, `HtmlBlocker.php`, `PolicyGenerator.php`, `banner.css`, and `banner.js`.

---

## [1.2.0] - 2026-11-17

### Added
- **Auto Cookie Policy Generator (`PolicyGenerator.php`)**:
  - Added `[tka_cookie_policy]` (and `[tka_cookie_table]`) shortcodes to render a grouped, accessible Cookie Declaration table covering essential WordPress/WooCommerce cookies, detected services, and custom scripts, complete with a **Manage Cookie Preferences** button.
  - Added one-click **Create Draft Cookie Policy Page** action in wp-admin and direct link to edit an existing policy page.
  - Enriched `ServiceRegistry` with `provider`, `privacy_url`, `retention`, `gtm_tags`, and `get_essential_services()`.
- **Google Tag Manager Container Inspection**: Script Scanner now detects `GTM-*` container IDs, fetches the published `gtm.js` bundle, and identifies embedded services and built-in GTM tag templates (`__googtag`, `__gaawc`, `__awct`, `__hjtc`, `__bzi`, `__pinit`).
- **Multi-URL Script Scanner**: Added optional additional URLs input to scan multiple site pages alongside the homepage.
- **Page Cache Compatibility Mode**: Added `cache_compatible` setting (enabled by default) so HTML is always blocked server-side and unlocked client-side, preventing full-page caches from serving unblocked scripts.
- **GTM Advanced Consent Mode Toggle**: Added `gtm_advanced_mode` setting to optionally allow `googletagmanager.com/gtm.js` to load before consent using Consent Mode v2 signals.
- **Consent Versioning & Revocation Cleanup**:
  - Added `consent_version` setting and `tka_consent_version` cookie to re-prompt visitors when incremented.
  - Automatically clears known third-party cookies and reloads the page when a previously allowed category is revoked.
- **Tabbed Admin UI & Support Tab**: Reorganized Settings into clean tabs (**Banner & General**, **Blocking & Consent Mode**, **Custom Scripts**, **Scanner & Cookie Policy**, **Support**, **License**), made the built-in service catalog collapsible, and added frontend documentation in the **Support** tab.
- **Dedicated Button & Link CSS Variables**: Added `--tka-cb-btn-primary-*`, `--tka-cb-btn-secondary-*`, `--tka-cb-btn-link-*`, and `--tka-cb-link-*` custom properties in `banner.css`.

### Fixed
- Fixed `src=` attribute regex in `HtmlBlocker` and `Plugin` using a negative lookbehind so existing `data-src` attributes are not corrupted.
- Unified `ajax_scan_scripts()` to use `ServiceRegistry::match_service()` and `ServiceRegistry::get_compiled_signatures()` instead of a hardcoded subset.
- Escaped all dynamic values in `admin.js` scanner results to prevent XSS in wp-admin.
- Restricted `sslverify => false` in `ajax_scan_scripts()` to local environments only.
- Removed `gstatic.com` from default `blocked_statistics` and removed redundant built-in defaults from custom blocking fields.
- Improved dialog accessibility: added focus management, Tab focus trapping, `Escape` key handling, `aria-expanded` updates, and `:focus-visible` outlines.
- Made privacy policy link detection in the banner language-agnostic (`<a ` / `href=` check).

---

## [1.1.0] - 2026-10-10

### Added
- **Zero-Code Full-Page Output Buffer Blocker (`HtmlBlocker.php`)**: Intercepts, parses, and defers tracking scripts and embedded media directly from the rendered HTML output without requiring manual template code wrapping.
- **Google Consent Mode v2 & dataLayer Integration**:
  - Automatically declares Consent Mode defaults (`ad_storage`, `ad_user_data`, `ad_personalization`, `analytics_storage`) in `<head>` at priority 1 before GTM or tracking containers execute.
  - Dynamically dispatches `gtag('consent', 'update')` and pushes `tka_consent_update` events to `window.dataLayer` upon user choice.
- **Built-in Enterprise Service Catalog (`ServiceRegistry.php`)**: Pre-configured automatic detection signatures for 14+ services including Google Analytics 4, GTM, Meta Pixel, Google Ads, Hotjar, Microsoft Clarity, LinkedIn Insight, TikTok, HubSpot, YouTube, Vimeo, and Google Maps.
- **Third-Party Iframe Blocker**:
  - Automatically blocks third-party iframes (YouTube, Vimeo, Google Maps) before consent.
  - Renders a responsive visual placeholder with a lock icon, explanation, and an interactive **"Allow & Load Content"** button that unlocks content immediately in-place.
- **Sequential Script Execution Engine**: Promise-based external script loader in `banner.js` ensuring external SDKs finish loading before dependent inline scripts run, preventing race conditions.
- **Enterprise Settings UI in Admin**: Toggles for Output Buffer Blocker, Consent Mode v2, and Iframe Blocker, plus a visual table of recognized enterprise services.
- **Comprehensive Developer Documentation**: Detailed `README.md` covering architecture, script integration, edge-case handling, and API events.

### Changed
- **WordPress 6.7+ JIT Compatibility**:
  - Moved `load_plugin_textdomain` to the `init` action hook.
  - Removed early translation calls from internal registries to prevent `_load_textdomain_just_in_time` notices.
- **Standardized Button Hierarchy & Layout**:
  - Reorganized action buttons: `Accept All` and `Reject All` grouped on the left, `Cookie Preferences` on the right.
  - Removed legacy keyword override from `banner.js` that was hijacking customize button clicks.
  - Standardized default labels across code and database options.

---

## [1.0.5] - 2026-10-08

### Added
- Environment variable support for license keys (`.env` / constant).
- Domain whitelisting for automatic activation on approved environments.
- Manual "Check for Updates" trigger button in admin panel.

### Changed
- Refined domain detection logic for local development bypasses.
- Improved license status reporting and admin notices.

---

## [1.0.4] - 2026-07-14

### Added
- WPML translation configuration (`wpml-config.xml`).
- Multilingual `.po` and `.mo` language files (de_DE, de_CH, it_IT, fr_FR).

### Fixed
- CSS variable inheritance and z-index positioning for banner container.

---

## [1.0.0] - 2026-05-10

- Initial release of TKA Cookie Consent with WP Consent API compatibility.
