<?php

namespace Tka\CookieConsent\Services;

use Tka\CookieConsent\Settings\SettingsManager;

if (!defined('WPINC')) {
    die;
}

/**
 * Cookie, Theme Template, Live URL & GTM Container Scanner Service.
 */
class ScannerService
{
    /**
     * Run a full scan across active theme files, live URLs (homepage + extra), and GTM containers.
     */
    public static function runFullScan(array $extraUrls = []): array
    {
        $registeredServices = SettingsManager::getServices();
        $registeredHandles = array_column($registeredServices, 'handle');
        $signatures = ServiceRegistry::knownSignatures();

        $detectedServices = [];
        $detectedScripts = [];
        $gtmContainers = [];

        // 1. Scan active theme & child theme files
        $themeDirs = array_unique([get_stylesheet_directory(), get_template_directory()]);
        foreach ($themeDirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if (!$file->isFile()) {
                    continue;
                }
                $path = $file->getPathname();
                if (str_contains($path, '/vendor/') || str_contains($path, '/node_modules/')) {
                    continue;
                }
                $ext = strtolower($file->getExtension());
                if (!in_array($ext, ['php', 'html', 'twig', 'js'], true)) {
                    continue;
                }

                $content = @file_get_contents($path);
                if (!is_string($content) || $content === '') {
                    continue;
                }

                $relPath = ltrim(str_replace($dir, '', $path), '/');
                self::scanContentBlock($content, 'Theme: ' . $relPath, $signatures, $registeredHandles, $detectedServices, $detectedScripts, $gtmContainers);
            }
        }

        // 2. Scan live site URLs (homepage + any extra URLs)
        $urls = array_unique(array_merge([home_url('/')], $extraUrls));
        $isLocal = self::isLocalHost();

        foreach ($urls as $url) {
            $url = esc_url_raw(trim((string) $url));
            if ($url === '') {
                continue;
            }
            $response = wp_remote_get($url, [
                'timeout' => 10,
                'sslverify' => !$isLocal,
            ]);
            if (is_wp_error($response)) {
                continue;
            }
            $html = wp_remote_retrieve_body($response);
            if (!is_string($html) || $html === '') {
                continue;
            }
            self::scanContentBlock($html, 'URL: ' . $url, $signatures, $registeredHandles, $detectedServices, $detectedScripts, $gtmContainers);
        }

        // 3. Inspect discovered GTM-* containers
        foreach (array_unique($gtmContainers) as $gtmId) {
            $gtmRes = wp_remote_get('https://www.googletagmanager.com/gtm.js?id=' . rawurlencode($gtmId), [
                'timeout' => 10,
                'sslverify' => !$isLocal,
            ]);
            if (is_wp_error($gtmRes)) {
                continue;
            }
            $gtmBody = wp_remote_retrieve_body($gtmRes);
            if (!is_string($gtmBody) || $gtmBody === '') {
                continue;
            }

            foreach ($signatures as $key => $sig) {
                $matched = false;
                if (!empty($sig['matchRegex']) && preg_match($sig['matchRegex'], $gtmBody)) {
                    $matched = true;
                }
                foreach (($sig['gtmTags'] ?? []) as $tagToken) {
                    if (str_contains($gtmBody, $tagToken)) {
                        $matched = true;
                        break;
                    }
                }
                if ($matched) {
                    if (!isset($detectedServices[$key])) {
                        $detectedServices[$key] = $sig;
                        $detectedServices[$key]['foundIn'] = [];
                        $detectedServices[$key]['isRegistered'] = in_array($sig['handle'], $registeredHandles, true);
                    }
                    $label = 'GTM Container (' . $gtmId . ')';
                    if (!in_array($label, $detectedServices[$key]['foundIn'], true)) {
                        $detectedServices[$key]['foundIn'][] = $label;
                    }
                }
            }
        }

        // 4. Known core cookies
        $detectedCookies = [
            [
                'name' => (string) SettingsManager::get('cookieName', SettingsManager::defaultCookieName()),
                'source' => 'TKA Cookie Consent (Consent State)',
                'category' => 'necessary',
                'registered' => true,
            ],
            [
                'name' => 'wp_consent_*',
                'source' => 'WP Consent API',
                'category' => 'necessary',
                'registered' => true,
            ],
        ];

        return [
            'services' => array_values($detectedServices),
            'scripts' => $detectedScripts,
            'cookies' => $detectedCookies,
            'gtmContainers' => array_values(array_unique($gtmContainers)),
            'scannedAt' => current_time('mysql'),
        ];
    }

    private static function scanContentBlock(
        string $content,
        string $sourceLabel,
        array $signatures,
        array $registeredHandles,
        array &$detectedServices,
        array &$detectedScripts,
        array &$gtmContainers
    ): void {
        foreach ($signatures as $key => $sig) {
            if (!empty($sig['matchRegex']) && preg_match($sig['matchRegex'], $content)) {
                if (!isset($detectedServices[$key])) {
                    $detectedServices[$key] = $sig;
                    $detectedServices[$key]['foundIn'] = [];
                    $detectedServices[$key]['isRegistered'] = in_array($sig['handle'], $registeredHandles, true);
                }
                if (!in_array($sourceLabel, $detectedServices[$key]['foundIn'], true)) {
                    $detectedServices[$key]['foundIn'][] = $sourceLabel;
                }
            }
        }

        if (preg_match_all('/GTM-[A-Z0-9]{4,10}/', $content, $gtmMatches)) {
            foreach ($gtmMatches[0] as $id) {
                $gtmContainers[] = $id;
            }
        }

        if (preg_match_all('/<script\b[^>]*\bsrc=["\']([^"\']+)["\'][^>]*>/i', $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $fullTag = $m[0];
                $src = $m[1];
                if (str_starts_with($src, 'http://') || str_starts_with($src, 'https://') || str_starts_with($src, '//')) {
                    $isGated = stripos($fullTag, 'data-cookie-category') !== false
                        || stripos($fullTag, 'data-tka-category') !== false
                        || stripos($fullTag, 'type="text/plain"') !== false;
                    $detectedScripts[] = [
                        'src' => $src,
                        'source' => $sourceLabel,
                        'isGated' => $isGated,
                    ];
                }
            }
        }
    }

    private static function isLocalHost(): bool
    {
        $host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
        foreach (['.local', '.localhost', '.ddev.site', '.test', 'localhost', '127.0.0.1'] as $suffix) {
            if ($host === $suffix || str_ends_with($host, $suffix)) {
                return true;
            }
        }
        return false;
    }
}
