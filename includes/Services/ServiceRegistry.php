<?php

namespace Tka\CookieConsent\Services;

class ServiceRegistry
{
    /**
     * Get list of known services and their detection signatures.
     * Note: String literals are stored untranslated here to prevent premature
     * _load_textdomain_just_in_time calls before WordPress 'init' hook.
     *
     * @return array
     */
    public static function get_services(): array
    {
        return [
            // --- STATISTICS ---
            'google_analytics' => [
                'name'        => 'Google Analytics 4',
                'provider'    => 'Google Ireland Ltd.',
                'privacy_url' => 'https://policies.google.com/privacy',
                'category'    => 'statistics',
                'type'        => 'script',
                'signatures'  => [
                    'google-analytics.com',
                    'googletagmanager.com/gtag/js',
                    'analytics.js',
                    'gtag(',
                ],
                'gtm_tags'    => ['__googtag', '__gaawc', '__gaawe', '__ua'],
                'cookies'     => ['_ga', '_gid', '_gat', '_ga_'],
                'retention'   => 'Up to 2 years',
                'description' => 'Google Analytics performance and usage measurement.',
            ],
            'google_tag_manager' => [
                'name'        => 'Google Tag Manager',
                'provider'    => 'Google Ireland Ltd.',
                'privacy_url' => 'https://policies.google.com/privacy',
                'category'    => 'statistics',
                'type'        => 'script',
                'signatures'  => [
                    'googletagmanager.com/gtm.js',
                ],
                'cookies'     => ['_gtm'],
                'retention'   => 'Session',
                'description' => 'Tag management container by Google.',
            ],
            'hotjar' => [
                'name'        => 'Hotjar',
                'provider'    => 'Hotjar Ltd.',
                'privacy_url' => 'https://www.hotjar.com/legal/policies/privacy/',
                'category'    => 'statistics',
                'type'        => 'script',
                'signatures'  => [
                    'static.hotjar.com',
                    'hotjar.js',
                    'hjSetting',
                ],
                'gtm_tags'    => ['__hjtc'],
                'cookies'     => ['_hjSessionUser', '_hjSession', '_hjIncludedInPageviewSample', '_hjid'],
                'retention'   => 'Up to 1 year',
                'description' => 'User behavior analytics and heatmaps.',
            ],
            'matomo' => [
                'name'        => 'Matomo (Piwik)',
                'provider'    => 'Matomo / Self-hosted',
                'privacy_url' => 'https://matomo.org/privacy-policy/',
                'category'    => 'statistics',
                'type'        => 'script',
                'signatures'  => [
                    'matomo.js',
                    'piwik.js',
                    '_paq.push',
                ],
                'cookies'     => ['_pk_id', '_pk_ses'],
                'retention'   => 'Up to 13 months',
                'description' => 'Privacy-friendly web analytics platform.',
            ],
            'clarity' => [
                'name'        => 'Microsoft Clarity',
                'provider'    => 'Microsoft Corporation',
                'privacy_url' => 'https://privacy.microsoft.com/privacystatement',
                'category'    => 'statistics',
                'type'        => 'script',
                'signatures'  => [
                    'clarity.ms/tag',
                    'clarity.ms/s/',
                ],
                'cookies'     => ['_clck', '_clsk'],
                'retention'   => 'Up to 1 year',
                'description' => 'Microsoft Clarity user behavior and session recording.',
            ],

            // --- MARKETING ---
            'meta_pixel' => [
                'name'        => 'Meta Pixel (Facebook)',
                'provider'    => 'Meta Platforms Ireland Ltd.',
                'privacy_url' => 'https://www.facebook.com/privacy/policy/',
                'category'    => 'marketing',
                'type'        => 'script',
                'signatures'  => [
                    'connect.facebook.net',
                    'fbevents.js',
                    'fbq(',
                ],
                'cookies'     => ['_fbp', '_fbc'],
                'retention'   => '90 days',
                'description' => 'Meta advertising and conversion tracking pixel.',
            ],
            'google_ads' => [
                'name'        => 'Google Ads / DoubleClick',
                'provider'    => 'Google Ireland Ltd.',
                'privacy_url' => 'https://policies.google.com/privacy',
                'category'    => 'marketing',
                'type'        => 'script',
                'signatures'  => [
                    'doubleclick.net',
                    'googleadservices.com',
                    'adsbygoogle.js',
                ],
                'gtm_tags'    => ['__awct', '__sp', '__gclidw'],
                'cookies'     => ['IDE', 'DSID', '__gads', '__gpi'],
                'retention'   => 'Up to 13 months',
                'description' => 'Targeted advertising and conversion measurement.',
            ],
            'linkedin_insight' => [
                'name'        => 'LinkedIn Insight Tag',
                'provider'    => 'LinkedIn Ireland Unlimited Company',
                'privacy_url' => 'https://www.linkedin.com/legal/privacy-policy',
                'category'    => 'marketing',
                'type'        => 'script',
                'signatures'  => [
                    'snap.licdn.com',
                    'linkedin.com/px',
                    '_linkedin_partner_id',
                ],
                'gtm_tags'    => ['__bzi'],
                'cookies'     => ['li_sugr', 'bcookie', 'lidc'],
                'retention'   => 'Up to 1 year',
                'description' => 'LinkedIn audience insights and conversion tracking.',
            ],
            'tiktok_pixel' => [
                'name'        => 'TikTok Pixel',
                'provider'    => 'TikTok Technology Limited',
                'privacy_url' => 'https://www.tiktok.com/legal/privacy-policy',
                'category'    => 'marketing',
                'type'        => 'script',
                'signatures'  => [
                    'analytics.tiktok.com',
                    'ttq.load',
                ],
                'cookies'     => ['_ttp'],
                'retention'   => '13 months',
                'description' => 'TikTok conversion and campaign optimization.',
            ],
            'twitter_pixel' => [
                'name'        => 'X (Twitter) Pixel',
                'provider'    => 'X Corp.',
                'privacy_url' => 'https://x.com/privacy',
                'category'    => 'marketing',
                'type'        => 'script',
                'signatures'  => [
                    'ads-twitter.com',
                    'static.ads-twitter.com',
                    'twq(',
                ],
                'cookies'     => ['muc_ads', 'personalization_id'],
                'retention'   => 'Up to 2 years',
                'description' => 'X / Twitter advertising tracking pixel.',
            ],
            'pinterest_tag' => [
                'name'        => 'Pinterest Tag',
                'provider'    => 'Pinterest Europe Ltd.',
                'privacy_url' => 'https://policy.pinterest.com/privacy-policy',
                'category'    => 'marketing',
                'type'        => 'script',
                'signatures'  => [
                    'assets.pinterest.com',
                    'pintrk(',
                ],
                'gtm_tags'    => ['__pinit'],
                'cookies'     => ['_epik', '_pinterest_ct_ua'],
                'retention'   => '1 year',
                'description' => 'Pinterest campaign conversion tracking.',
            ],
            'hubspot' => [
                'name'        => 'HubSpot',
                'provider'    => 'HubSpot, Inc.',
                'privacy_url' => 'https://legal.hubspot.com/privacy-policy',
                'category'    => 'marketing',
                'type'        => 'script',
                'signatures'  => [
                    'js.hs-scripts.com',
                    'js.hsforms.net',
                    'js.hs-analytics.net',
                ],
                'cookies'     => ['hubspotutk', '__hstc', '__hssc'],
                'retention'   => 'Session to 6 months',
                'description' => 'HubSpot marketing automation, CRM, and forms.',
            ],
            'youtube' => [
                'name'        => 'YouTube',
                'provider'    => 'Google Ireland Ltd.',
                'privacy_url' => 'https://policies.google.com/privacy',
                'category'    => 'marketing',
                'type'        => 'iframe',
                'signatures'  => [
                    'youtube.com/embed/',
                    'youtube-nocookie.com/embed/',
                    'youtu.be/',
                ],
                'cookies'     => ['VISITOR_INFO1_LIVE', 'YSC', 'PREF'],
                'retention'   => 'Session to 8 months',
                'description' => 'YouTube embedded video player.',
            ],
            'vimeo' => [
                'name'        => 'Vimeo',
                'provider'    => 'Vimeo, Inc.',
                'privacy_url' => 'https://vimeo.com/privacy',
                'category'    => 'marketing',
                'type'        => 'iframe',
                'signatures'  => [
                    'player.vimeo.com/video/',
                ],
                'cookies'     => ['vuid', '__cf_bm'],
                'retention'   => 'Up to 2 years',
                'description' => 'Vimeo embedded video player.',
            ],

            // --- PREFERENCES ---
            'google_maps' => [
                'name'        => 'Google Maps',
                'provider'    => 'Google Ireland Ltd.',
                'privacy_url' => 'https://policies.google.com/privacy',
                'category'    => 'preferences',
                'type'        => 'iframe',
                'signatures'  => [
                    'google.com/maps',
                    'maps.google.com',
                    'maps.googleapis.com',
                ],
                'cookies'     => ['NID'],
                'retention'   => '6 months',
                'description' => 'Interactive map services.',
            ],
            'soundcloud' => [
                'name'        => 'SoundCloud',
                'provider'    => 'SoundCloud Global Limited & Co. KG',
                'privacy_url' => 'https://soundcloud.com/pages/privacy',
                'category'    => 'preferences',
                'type'        => 'iframe',
                'signatures'  => [
                    'w.soundcloud.com/player',
                    'soundcloud.com',
                ],
                'cookies'     => ['sc_anonymous_id'],
                'retention'   => '10 years',
                'description' => 'Embedded audio streaming.',
            ],
            'spotify' => [
                'name'        => 'Spotify',
                'provider'    => 'Spotify AB',
                'privacy_url' => 'https://www.spotify.com/legal/privacy-policy/',
                'category'    => 'preferences',
                'type'        => 'iframe',
                'signatures'  => [
                    'open.spotify.com/embed',
                ],
                'cookies'     => ['sp_t', 'sp_landing'],
                'retention'   => '1 year',
                'description' => 'Embedded music player.',
            ],
        ];
    }

    /**
     * Get strictly necessary / functional services active on WordPress.
     *
     * @return array
     */
    public static function get_essential_services(): array
    {
        $essential = [
            'tka_cookie_consent' => [
                'name'        => 'TKA Cookie Consent',
                'provider'    => 'First-party (This Website)',
                'privacy_url' => '',
                'category'    => 'functional',
                'type'        => 'cookie',
                'signatures'  => [],
                'cookies'     => ['wp_consent_functional', 'wp_consent_preferences', 'wp_consent_statistics', 'wp_consent_marketing', 'tka_consent_version'],
                'retention'   => '1 year',
                'description' => 'Stores your cookie consent preferences and policy version.',
            ],
            'wordpress_core' => [
                'name'        => 'WordPress Core',
                'provider'    => 'First-party (This Website)',
                'privacy_url' => '',
                'category'    => 'functional',
                'type'        => 'cookie',
                'signatures'  => [],
                'cookies'     => ['wordpress_test_cookie', 'wordpress_logged_in_*', 'wp-settings-*'],
                'retention'   => 'Session to 1 year',
                'description' => 'Essential session and authentication cookies for WordPress functionality.',
            ],
        ];

        if (class_exists('WooCommerce')) {
            $essential['woocommerce'] = [
                'name'        => 'WooCommerce',
                'provider'    => 'First-party (This Website)',
                'privacy_url' => '',
                'category'    => 'functional',
                'type'        => 'cookie',
                'signatures'  => [],
                'cookies'     => ['woocommerce_cart_hash', 'woocommerce_items_in_cart', 'wp_woocommerce_session_*'],
                'retention'   => 'Session to 2 days',
                'description' => 'Essential e-commerce cookies for shopping cart and checkout state.',
            ];
        }

        return $essential;
    }

    /**
     * Get compiled signatures grouped by category for script/iframe matching.
     *
     * @param array $custom_signatures Custom signatures defined by admin per category.
     * @return array
     */
    public static function get_compiled_signatures(array $custom_signatures = []): array
    {
        $services = self::get_services();
        $compiled = [
            'statistics'  => [],
            'marketing'   => [],
            'preferences' => [],
        ];

        foreach ($services as $service) {
            $cat = $service['category'];
            if (!isset($compiled[$cat])) {
                $compiled[$cat] = [];
            }
            foreach ($service['signatures'] as $sig) {
                $compiled[$cat][] = $sig;
            }
        }

        // Merge custom signatures
        foreach (['statistics', 'marketing', 'preferences'] as $cat) {
            if (!empty($custom_signatures[$cat]) && is_array($custom_signatures[$cat])) {
                $compiled[$cat] = array_unique(array_merge($compiled[$cat], $custom_signatures[$cat]));
            }
        }

        return $compiled;
    }

    /**
     * Get known cookie names grouped by category (for client-side revocation cleanup).
     *
     * @return array
     */
    public static function get_cookies_by_category(): array
    {
        $grouped = [
            'statistics'  => [],
            'marketing'   => [],
            'preferences' => [],
        ];

        foreach (self::get_services() as $service) {
            $cat = $service['category'];
            if (isset($grouped[$cat]) && !empty($service['cookies'])) {
                $grouped[$cat] = array_merge($grouped[$cat], $service['cookies']);
            }
        }

        foreach ($grouped as $cat => $cookies) {
            $grouped[$cat] = array_values(array_unique($cookies));
        }

        return $grouped;
    }

    /**
     * Find matching service for a URL or content string.
     *
     * @param string $content
     * @return array|null
     */
    public static function match_service(string $content): ?array
    {
        $services = self::get_services();
        foreach ($services as $key => $service) {
            foreach ($service['signatures'] as $sig) {
                if (stripos($content, $sig) !== false) {
                    $service['key'] = $key;
                    return $service;
                }
            }
        }
        return null;
    }

    /**
     * Find all matching service keys in a given content string.
     *
     * @param string $content
     * @return array
     */
    public static function match_all_services(string $content): array
    {
        $matched = [];
        if (empty($content)) {
            return $matched;
        }

        foreach (self::get_services() as $key => $service) {
            foreach ($service['signatures'] as $sig) {
                if (stripos($content, $sig) !== false) {
                    $matched[] = $key;
                    break;
                }
            }
        }

        return $matched;
    }

    /**
     * Fetch a published Google Tag Manager container and detect services inside it.
     *
     * @param string $gtm_id GTM container ID (e.g. GTM-XXXXXXX).
     * @return array List of matched ServiceRegistry keys.
     */
    public static function inspect_gtm_container(string $gtm_id): array
    {
        $gtm_id = strtoupper(trim($gtm_id));
        if (!preg_match('/^GTM-[A-Z0-9]+$/', $gtm_id)) {
            return [];
        }

        $response = wp_remote_get('https://www.googletagmanager.com/gtm.js?id=' . rawurlencode($gtm_id), [
            'timeout' => 10,
        ]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return [];
        }

        $body = wp_remote_retrieve_body($response);
        if (empty($body)) {
            return [];
        }

        $matched = self::match_all_services($body);

        foreach (self::get_services() as $key => $service) {
            if ($key === 'google_tag_manager' || in_array($key, $matched, true)) {
                continue;
            }
            if (!empty($service['gtm_tags'])) {
                foreach ($service['gtm_tags'] as $tag) {
                    if (strpos($body, '"' . $tag . '"') !== false || strpos($body, "'" . $tag . "'") !== false) {
                        $matched[] = $key;
                        break;
                    }
                }
            }
        }

        return array_values(array_diff(array_unique($matched), ['google_tag_manager']));
    }
}
