<?php

namespace Tka\CookieConsent\Services;

use Tka\CookieConsent\Settings\SettingsManager;

if (!defined('WPINC')) {
    die;
}

/**
 * Worldwide Compliance, Geo-Detection, Privacy Signals & Localized Registry Service.
 */
class ComplianceService
{
    private const STRICT_OPT_IN_COUNTRIES = [
        'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE',
        'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
        'IS', 'LI', 'NO', 'GB', 'UK', 'CH',
        'BR', 'CA', 'ZA', 'JP', 'KR',
    ];

    /**
     * Resolve effective compliance mode ('gdpr', 'revdsg', 'ccpa').
     */
    public static function resolveComplianceMode(?string $lang = null): string
    {
        $siteConfig = SettingsManager::getSiteConfig($lang);
        $mode = (string) ($siteConfig['complianceMode'] ?? 'default');

        if ($mode === 'default' || $mode === '') {
            $mode = (string) SettingsManager::get('defaultComplianceMode', 'gdpr');
        }

        if ($mode !== 'auto') {
            return in_array($mode, ['gdpr', 'revdsg', 'ccpa'], true) ? $mode : 'gdpr';
        }

        $country = self::detectCountryCode();
        if ($country === 'CH' || $country === 'LI') {
            return 'revdsg';
        }
        if ($country === 'US') {
            return 'ccpa';
        }
        if ($country !== null && in_array($country, self::STRICT_OPT_IN_COUNTRIES, true)) {
            return 'gdpr';
        }

        return 'gdpr';
    }

    /**
     * Detect 2-letter ISO country code from configured or standard CDN headers.
     */
    public static function detectCountryCode(): ?string
    {
        $headersToCheck = array_filter([
            (string) SettingsManager::get('geoCountryHeader', 'HTTP_CF_IPCOUNTRY'),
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

    public static function hasServerGpcSignal(): bool
    {
        $gpc = $_SERVER['HTTP_SEC_GPC'] ?? null;
        return $gpc === '1' || $gpc === 'true';
    }

    public static function hasServerDntSignal(): bool
    {
        $dnt = $_SERVER['HTTP_DNT'] ?? null;
        return $dnt === '1';
    }

    /**
     * Parse visitor's consent cookie from $_COOKIE if valid for current policyVersion.
     */
    public static function getServerConsent(): ?array
    {
        $cookieName = (string) SettingsManager::get('cookieName', SettingsManager::defaultCookieName());
        $policyVersion = (int) SettingsManager::get('policyVersion', 1);
        $raw = $_COOKIE[$cookieName] ?? null;

        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = json_decode(rawurldecode($raw), true);
        if (!is_array($decoded)) {
            return null;
        }

        $version = (int) ($decoded['version'] ?? 0);
        if ($version !== $policyVersion) {
            return null;
        }

        return $decoded;
    }

    /**
     * Server-side check if a category or service handle is currently consented.
     */
    public static function hasConsent(string $handle): bool
    {
        $normalized = SettingsManager::mapCategoryFromWp($handle);
        if ($normalized === 'necessary') {
            return true;
        }

        $consent = self::getServerConsent();
        if ($consent !== null) {
            if (isset($consent['services'][$handle])) {
                return (bool) $consent['services'][$handle];
            }
            if (isset($consent['categories'][$normalized])) {
                return (bool) $consent['categories'][$normalized];
            }
        }

        // Fallback to WP Consent API cookie
        $wpCat = SettingsManager::mapCategoryToWp($normalized);
        $wpCookie = 'wp_consent_' . sanitize_key($wpCat);
        if (isset($_COOKIE[$wpCookie])) {
            return $_COOKIE[$wpCookie] === 'allow';
        }

        $mode = self::resolveComplianceMode();
        if ($mode === 'ccpa') {
            if (SettingsManager::get('respectGpc', true) && self::hasServerGpcSignal()) {
                return false;
            }
            return true;
        }

        return false;
    }

    /**
     * Return categories with localized name & description and grouped services.
     */
    public static function getLocalizedCategories(?string $lang = null): array
    {
        if ($lang === null || $lang === '') {
            $lang = SettingsManager::getCurrentLanguage();
        }
        $lang = strtolower(substr($lang, 0, 2));

        $categories = SettingsManager::getCategories();
        $services = self::getLocalizedServices($lang);

        $servicesByCat = [];
        foreach ($services as $svc) {
            $catHandle = $svc['category'] ?? 'necessary';
            $servicesByCat[$catHandle][] = $svc;
        }

        $result = [];
        foreach ($categories as $cat) {
            $handle = (string) ($cat['handle'] ?? '');
            $trans = $cat['translations'][$lang] ?? $cat['translations']['en'] ?? [];
            $result[] = [
                'handle' => $handle,
                'required' => (bool) ($cat['required'] ?? false),
                'defaultEnabled' => (bool) ($cat['defaultEnabled'] ?? false),
                'gcmSignals' => $cat['gcmSignals'] ?? [],
                'tcfPurposes' => $cat['tcfPurposes'] ?? [],
                'name' => $trans['name'] ?? ucfirst($handle),
                'description' => $trans['description'] ?? '',
                'services' => $servicesByCat[$handle] ?? [],
            ];
        }

        return $result;
    }

    /**
     * Return services with localized name & purpose.
     */
    public static function getLocalizedServices(?string $lang = null): array
    {
        if ($lang === null || $lang === '') {
            $lang = SettingsManager::getCurrentLanguage();
        }
        $lang = strtolower(substr($lang, 0, 2));

        $services = SettingsManager::getServices();
        $result = [];

        foreach ($services as $svc) {
            $handle = (string) ($svc['handle'] ?? '');
            $trans = $svc['translations'][$lang] ?? $svc['translations']['en'] ?? [];
            $result[] = [
                'handle' => $handle,
                'category' => SettingsManager::mapCategoryFromWp((string) ($svc['category'] ?? 'necessary')),
                'provider' => (string) ($svc['provider'] ?? ''),
                'privacyPolicyUrl' => (string) ($svc['privacyPolicyUrl'] ?? ''),
                'cookieNames' => is_array($svc['cookieNames'] ?? null) ? $svc['cookieNames'] : [],
                'scriptPatterns' => is_array($svc['scriptPatterns'] ?? null) ? $svc['scriptPatterns'] : [],
                'duration' => (string) ($svc['duration'] ?? ''),
                'type' => (string) ($svc['type'] ?? 'http'),
                'name' => $trans['name'] ?? $handle,
                'purpose' => $trans['purpose'] ?? '',
            ];
        }

        return $result;
    }
}
