<?php

namespace Tka\CookieConsent\Services;

use Tka\CookieConsent\Settings\SettingsManager;

if (!defined('WPINC')) {
    die;
}

/**
 * Built-in Enterprise Service Catalog & Dynamic Registry Helper.
 */
class ServiceRegistry
{
    /**
     * Built-in known third-party trackers, embeds, and services signature database.
     * Combines Craft TKA Cookie Monster signatures with WordPress enterprise GTM/script signatures.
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
                'scriptPatterns' => ['googletagmanager.com/gtag/js', 'google-analytics.com/analytics.js', 'google-analytics.com'],
                'matchRegex' => '/(googletagmanager\.com\/gtag\/js|google-analytics\.com|G-[A-Z0-9]{6,12}|UA-\d+-\d+)/i',
                'gtmTags' => ['__googtag', '__gaawc', '__gaawe', '__ua'],
                'duration' => '2 years (_ga) / 24 hours (_gid)',
                'type' => 'http',
                'translations' => [
                    'en' => ['name' => 'Google Analytics 4', 'purpose' => 'Measures website traffic, page views, and user interaction statistics.'],
                    'de' => ['name' => 'Google Analytics 4', 'purpose' => 'Misst Website-Traffic, Seitenaufrufe und Nutzungsstatistiken.'],
                    'fr' => ['name' => 'Google Analytics 4', 'purpose' => 'Mesure le trafic du site Web, les pages vues et les statistiques d’interaction.'],
                    'it' => ['name' => 'Google Analytics 4', 'purpose' => 'Misura il traffico del sito web, le visualizzazioni di pagina e le statistiche di interazione.'],
                ],
            ],
            'google_tag_manager' => [
                'handle' => 'google_tag_manager',
                'category' => 'analytics',
                'provider' => 'Google Ireland Limited / Google LLC',
                'privacyPolicyUrl' => 'https://policies.google.com/privacy',
                'cookieNames' => ['_gtm'],
                'scriptPatterns' => ['googletagmanager.com/gtm.js'],
                'matchRegex' => '/(googletagmanager\.com\/gtm\.js|GTM-[A-Z0-9]{4,10})/i',
                'gtmTags' => [],
                'duration' => 'Session',
                'type' => 'script',
                'translations' => [
                    'en' => ['name' => 'Google Tag Manager', 'purpose' => 'Manages website tags and triggers Consent Mode v2 signals.'],
                    'de' => ['name' => 'Google Tag Manager', 'purpose' => 'Verwaltet Website-Tags und steuert Consent Mode v2 Signale.'],
                    'fr' => ['name' => 'Google Tag Manager', 'purpose' => 'Gère les balises du site Web et déclenche les signaux Consent Mode v2.'],
                    'it' => ['name' => 'Google Tag Manager', 'purpose' => 'Gestisce i tag del sito web e attiva i segnali Consent Mode v2.'],
                ],
            ],
            'google_ads' => [
                'handle' => 'google_ads',
                'category' => 'marketing',
                'provider' => 'Google Ireland Limited',
                'privacyPolicyUrl' => 'https://policies.google.com/privacy',
                'cookieNames' => ['_gcl_au', '_gcl_aw', 'IDE', 'DSID'],
                'scriptPatterns' => ['googleadservices.com', 'googlesyndication.com', 'doubleclick.net'],
                'matchRegex' => '/(googleadservices\.com|googlesyndication\.com|doubleclick\.net|AW-\d{6,12})/i',
                'gtmTags' => ['__awct', '__sp', '__gclidw'],
                'duration' => '90 days - 13 months',
                'type' => 'pixel',
                'translations' => [
                    'en' => ['name' => 'Google Ads & Remarketing', 'purpose' => 'Conversion tracking and remarketing for Google Ads campaigns.'],
                    'de' => ['name' => 'Google Ads & Remarketing', 'purpose' => 'Conversion-Tracking und Remarketing für Google Ads-Kampagnen.'],
                    'fr' => ['name' => 'Google Ads & Remarketing', 'purpose' => 'Suivi des conversions et remarketing pour les campagnes Google Ads.'],
                    'it' => ['name' => 'Google Ads & Remarketing', 'purpose' => 'Monitoraggio delle conversioni e remarketing per le campagne Google Ads.'],
                ],
            ],
            'meta_pixel' => [
                'handle' => 'meta_pixel',
                'category' => 'marketing',
                'provider' => 'Meta Platforms Ireland Limited',
                'privacyPolicyUrl' => 'https://www.facebook.com/privacy/policy',
                'cookieNames' => ['_fbp', '_fbc', 'fr'],
                'scriptPatterns' => ['connect.facebook.net', 'facebook.com/tr'],
                'matchRegex' => '/(connect\.facebook\.net|fbq\s*\(|facebook\.com\/tr)/i',
                'gtmTags' => [],
                'duration' => '3 months',
                'type' => 'pixel',
                'translations' => [
                    'en' => ['name' => 'Meta (Facebook) Pixel', 'purpose' => 'Tracks conversions and builds target audiences for Meta advertising.'],
                    'de' => ['name' => 'Meta (Facebook) Pixel', 'purpose' => 'Erfasst Conversions und erstellt Zielgruppen für Meta-Werbung.'],
                    'fr' => ['name' => 'Meta (Facebook) Pixel', 'purpose' => 'Suit les conversions et crée des audiences pour la publicité Meta.'],
                    'it' => ['name' => 'Meta (Facebook) Pixel', 'purpose' => 'Monitora le conversioni e crea segmenti di pubblico per la pubblicità Meta.'],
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
                'gtmTags' => ['__bzi'],
                'duration' => '30 days - 1 year',
                'type' => 'pixel',
                'translations' => [
                    'en' => ['name' => 'LinkedIn Insight Tag', 'purpose' => 'Enables campaign reporting and conversion tracking for LinkedIn ads.'],
                    'de' => ['name' => 'LinkedIn Insight Tag', 'purpose' => 'Ermöglicht Kampagnen-Reporting und Conversion-Tracking für LinkedIn-Anzeigen.'],
                    'fr' => ['name' => 'LinkedIn Insight Tag', 'purpose' => 'Permet le suivi des conversions et des campagnes publicitaires LinkedIn.'],
                    'it' => ['name' => 'LinkedIn Insight Tag', 'purpose' => 'Consente il monitoraggio delle conversioni per gli annunci LinkedIn.'],
                ],
            ],
            'microsoft_clarity' => [
                'handle' => 'microsoft_clarity',
                'category' => 'analytics',
                'provider' => 'Microsoft Corporation',
                'privacyPolicyUrl' => 'https://privacy.microsoft.com/privacystatement',
                'cookieNames' => ['_clck', '_clsk', 'CLID', 'MR', 'MUID'],
                'scriptPatterns' => ['clarity.ms/tag', 'clarity.ms/s/'],
                'matchRegex' => '/(clarity\.ms\/tag|clarity\.ms\/s\/)/i',
                'gtmTags' => [],
                'duration' => '1 year',
                'type' => 'http',
                'translations' => [
                    'en' => ['name' => 'Microsoft Clarity / UET', 'purpose' => 'Captures heatmaps and session analytics to improve website usability.'],
                    'de' => ['name' => 'Microsoft Clarity / UET', 'purpose' => 'Erstellt Heatmaps und Nutzungsanalysen zur Verbesserung der Benutzerfreundlichkeit.'],
                    'fr' => ['name' => 'Microsoft Clarity / UET', 'purpose' => 'Capture des cartes de chaleur et des analyses de session pour améliorer l’ergonomie.'],
                    'it' => ['name' => 'Microsoft Clarity / UET', 'purpose' => 'Acquisisce mappe di calore e analisi delle sessioni per migliorare l’usabilità.'],
                ],
            ],
            'hotjar' => [
                'handle' => 'hotjar',
                'category' => 'analytics',
                'provider' => 'Hotjar Ltd.',
                'privacyPolicyUrl' => 'https://www.hotjar.com/legal/policies/privacy/',
                'cookieNames' => ['_hjSessionUser_*', '_hjSession_*', '_hj*'],
                'scriptPatterns' => ['static.hotjar.com', 'hotjar.js'],
                'matchRegex' => '/(static\.hotjar\.com|hotjar\.js|hjid)/i',
                'gtmTags' => ['__hjtc'],
                'duration' => '30 minutes - 1 year',
                'type' => 'http',
                'translations' => [
                    'en' => ['name' => 'Hotjar', 'purpose' => 'Provides user behavior analytics, heatmaps, and feedback polls.'],
                    'de' => ['name' => 'Hotjar', 'purpose' => 'Bietet Analysen zum Nutzerverhalten, Heatmaps und Feedback-Umfragen.'],
                    'fr' => ['name' => 'Hotjar', 'purpose' => 'Fournit des analyses comportementales, des cartes de chaleur et des sondages.'],
                    'it' => ['name' => 'Hotjar', 'purpose' => 'Fornisce analisi del comportamento utente, mappe di calore e sondaggi.'],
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
                'gtmTags' => [],
                'duration' => '13 months (_pk_id) / 30 minutes (_pk_ses)',
                'type' => 'http',
                'translations' => [
                    'en' => ['name' => 'Matomo Analytics', 'purpose' => 'Privacy-focused web analytics platform measuring visitor interactions.'],
                    'de' => ['name' => 'Matomo Analytics', 'purpose' => 'Datenschutzfreundliche Webanalyse zur Messung von Besucherinteraktionen.'],
                    'fr' => ['name' => 'Matomo Analytics', 'purpose' => 'Plateforme d’analyse Web axée sur la confidentialité.'],
                    'it' => ['name' => 'Matomo Analytics', 'purpose' => 'Piattaforma di analisi web orientata alla privacy.'],
                ],
            ],
            'tiktok_pixel' => [
                'handle' => 'tiktok_pixel',
                'category' => 'marketing',
                'provider' => 'TikTok Technology Limited',
                'privacyPolicyUrl' => 'https://www.tiktok.com/legal/privacy-policy',
                'cookieNames' => ['_ttp', '_tt_enable_cookie'],
                'scriptPatterns' => ['analytics.tiktok.com'],
                'matchRegex' => '/(analytics\.tiktok\.com|ttq\.load)/i',
                'gtmTags' => [],
                'duration' => '13 months',
                'type' => 'pixel',
                'translations' => [
                    'en' => ['name' => 'TikTok Pixel', 'purpose' => 'Measures TikTok advertising campaign performance and conversions.'],
                    'de' => ['name' => 'TikTok Pixel', 'purpose' => 'Misst die Leistung und Conversions von TikTok-Werbekampagnen.'],
                    'fr' => ['name' => 'TikTok Pixel', 'purpose' => 'Mesure les performances des campagnes publicitaires TikTok.'],
                    'it' => ['name' => 'TikTok Pixel', 'purpose' => 'Misura le prestazioni delle campagne pubblicitarie TikTok.'],
                ],
            ],
            'pinterest_tag' => [
                'handle' => 'pinterest_tag',
                'category' => 'marketing',
                'provider' => 'Pinterest Europe Ltd.',
                'privacyPolicyUrl' => 'https://policy.pinterest.com/privacy-policy',
                'cookieNames' => ['_pinterest_ct_ua', '_pin_unauth'],
                'scriptPatterns' => ['s.pinimg.com/ct/core.js', 'ct.pinterest.com'],
                'matchRegex' => '/(s\.pinimg\.com\/ct|ct\.pinterest\.com|pintrk\s*\()/i',
                'gtmTags' => ['__pinit'],
                'duration' => '1 year',
                'type' => 'pixel',
                'translations' => [
                    'en' => ['name' => 'Pinterest Tag', 'purpose' => 'Tracks conversions and audience engagement from Pinterest ads.'],
                    'de' => ['name' => 'Pinterest Tag', 'purpose' => 'Erfasst Conversions und Interaktionen aus Pinterest-Anzeigen.'],
                    'fr' => ['name' => 'Pinterest Tag', 'purpose' => 'Suit les conversions des publicités Pinterest.'],
                    'it' => ['name' => 'Pinterest Tag', 'purpose' => 'Monitora le conversioni dagli annunci Pinterest.'],
                ],
            ],
            'hubspot' => [
                'handle' => 'hubspot',
                'category' => 'marketing',
                'provider' => 'HubSpot, Inc.',
                'privacyPolicyUrl' => 'https://legal.hubspot.com/privacy-policy',
                'cookieNames' => ['__hstc', 'hubspotutk', '__hssc', '__hssrc'],
                'scriptPatterns' => ['js.hs-scripts.com', 'js.hsforms.net', 'js.hs-analytics.net'],
                'matchRegex' => '/(js\.hs-scripts\.com|js\.hsforms\.net|js\.hs-analytics\.net)/i',
                'gtmTags' => [],
                'duration' => '6 - 13 months',
                'type' => 'http',
                'translations' => [
                    'en' => ['name' => 'HubSpot', 'purpose' => 'Provides CRM tracking, forms, and marketing automation.'],
                    'de' => ['name' => 'HubSpot', 'purpose' => 'Ermöglicht CRM-Tracking, Formulare und Marketing-Automatisierung.'],
                    'fr' => ['name' => 'HubSpot', 'purpose' => 'Fournit le suivi CRM, les formulaires et l’automatisation marketing.'],
                    'it' => ['name' => 'HubSpot', 'purpose' => 'Fornisce tracciamento CRM, moduli e automazione marketing.'],
                ],
            ],
            'youtube_embed' => [
                'handle' => 'youtube_embed',
                'category' => 'preferences',
                'provider' => 'Google Ireland Limited (YouTube)',
                'privacyPolicyUrl' => 'https://policies.google.com/privacy',
                'cookieNames' => ['YSC', 'VISITOR_INFO1_LIVE', 'PREF'],
                'scriptPatterns' => ['youtube.com/embed', 'youtube-nocookie.com/embed', 'youtube.com/iframe_api'],
                'matchRegex' => '/(youtube\.com\/embed|youtube-nocookie\.com\/embed|youtube\.com\/iframe_api|youtu\.be)/i',
                'gtmTags' => [],
                'duration' => 'Session / 6 months',
                'type' => 'iframe',
                'translations' => [
                    'en' => ['name' => 'YouTube Video Embeds', 'purpose' => 'Plays embedded YouTube videos directly on the website.'],
                    'de' => ['name' => 'YouTube Video-Einbettung', 'purpose' => 'Spielt eingebettete YouTube-Videos direkt auf der Website ab.'],
                    'fr' => ['name' => 'Vidéos YouTube intégrées', 'purpose' => 'Lit les vidéos YouTube intégrées directement sur le site Web.'],
                    'it' => ['name' => 'Video YouTube incorporati', 'purpose' => 'Riproduce i video YouTube incorporati direttamente sul sito web.'],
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
                'gtmTags' => [],
                'duration' => '2 years',
                'type' => 'iframe',
                'translations' => [
                    'en' => ['name' => 'Vimeo Video Embeds', 'purpose' => 'Plays embedded Vimeo videos directly on the website.'],
                    'de' => ['name' => 'Vimeo Video-Einbettung', 'purpose' => 'Spielt eingebettete Vimeo-Videos direkt auf der Website ab.'],
                    'fr' => ['name' => 'Vidéos Vimeo intégrées', 'purpose' => 'Lit les vidéos Vimeo intégrées directement sur le site Web.'],
                    'it' => ['name' => 'Video Vimeo incorporati', 'purpose' => 'Riproduce i video Vimeo incorporati direttamente sul sito web.'],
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
                'gtmTags' => [],
                'duration' => '6 months',
                'type' => 'iframe',
                'translations' => [
                    'en' => ['name' => 'Google Maps', 'purpose' => 'Displays interactive maps and location directions.'],
                    'de' => ['name' => 'Google Maps', 'purpose' => 'Zeigt interaktive Karten und Routenplanungen an.'],
                    'fr' => ['name' => 'Google Maps', 'purpose' => 'Affiche des cartes interactives et des itinéraires.'],
                    'it' => ['name' => 'Google Maps', 'purpose' => 'Mostra mappe interattive e indicazioni stradali.'],
                ],
            ],
        ];
    }

    /**
     * Compile all blocking script patterns grouped by internal category handle.
     * Merges active registered services with fallback known signatures.
     */
    public static function getCompiledBlockRules(): array
    {
        $services = SettingsManager::getServices();
        $rules = [];

        foreach ($services as $svc) {
            $category = SettingsManager::mapCategoryFromWp((string) ($svc['category'] ?? 'marketing'));
            $handle = (string) ($svc['handle'] ?? '');
            foreach (($svc['scriptPatterns'] ?? []) as $pattern) {
                $pattern = trim((string) $pattern);
                if ($pattern !== '') {
                    $rules[] = [
                        'pattern' => $pattern,
                        'category' => $category,
                        'service' => $handle,
                        'type' => (string) ($svc['type'] ?? 'script'),
                        'provider' => (string) ($svc['provider'] ?? ''),
                    ];
                }
            }
        }

        // Also include known signatures so existing zero-code blocking works out of the box.
        $registeredHandles = array_column($services, 'handle');
        foreach (self::knownSignatures() as $key => $sig) {
            if (in_array($key, $registeredHandles, true)) {
                continue;
            }
            foreach (($sig['scriptPatterns'] ?? []) as $pattern) {
                $pattern = trim((string) $pattern);
                if ($pattern !== '') {
                    $rules[] = [
                        'pattern' => $pattern,
                        'category' => $sig['category'],
                        'service' => $sig['handle'],
                        'type' => $sig['type'],
                        'provider' => $sig['provider'],
                    ];
                }
            }
        }

        return $rules;
    }

    /**
     * Match a URL or inline script snippet against compiled block rules.
     */
    public static function matchContent(string $haystack, bool $iframeOnly = false): ?array
    {
        if ($haystack === '') {
            return null;
        }

        $lower = strtolower($haystack);
        foreach (self::getCompiledBlockRules() as $rule) {
            if ($iframeOnly && $rule['type'] !== 'iframe') {
                continue;
            }
            if ($rule['pattern'] !== '' && str_contains($lower, strtolower($rule['pattern']))) {
                return $rule;
            }
        }

        return null;
    }
}
