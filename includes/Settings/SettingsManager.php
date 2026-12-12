<?php

namespace Tka\CookieConsent\Settings;

if (!defined('WPINC')) {
    die;
}

/**
 * Central Settings, Localization & Category/Service Registry Manager for v2.0.
 */
class SettingsManager
{
    public const OPTION_KEY = 'tka_cookie_consent_v2_options';
    public const LEGACY_OPTION_KEY = 'tka_cookie_consent_options';

    private static ?array $cached = null;

    /**
     * Clear in-memory settings cache (after updates).
     */
    public static function flushCache(): void
    {
        self::$cached = null;
    }

    /**
     * Get all merged settings (defaults + saved).
     */
    public static function getAll(): array
    {
        if (self::$cached !== null) {
            return self::$cached;
        }

        $saved = get_option(self::OPTION_KEY, []);
        if (!is_array($saved)) {
            $saved = [];
        }

        $defaults = self::getDefaults();
        $merged = array_merge($defaults, $saved);

        if (empty($merged['cookieName']) || $merged['cookieName'] === 'tka_cookie_monster') {
            $merged['cookieName'] = self::defaultCookieName();
        }

        self::$cached = $merged;
        return self::$cached;
    }

    /**
     * Get a single setting value.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::getAll();
        return $all[$key] ?? $default;
    }

    /**
     * Update settings in wp_options.
     */
    public static function update(array $newSettings): bool
    {
        $current = get_option(self::OPTION_KEY, []);
        if (!is_array($current)) {
            $current = [];
        }
        $merged = array_merge($current, $newSettings);
        self::flushCache();
        return update_option(self::OPTION_KEY, $merged);
    }

    /**
     * Default settings matching TKA Cookie Monster (Craft CMS 5) + WordPress specifics.
     */
    public static function getDefaults(): array
    {
        return [
            // General & Injection
            'enabled' => true,
            'autoInject' => true,
            'hideForLoggedInAdmins' => false,
            'hideForBots' => true,

            // WordPress Blocker & Caching
            'enableHtmlBlocker' => true,
            'enableIframeBlocker' => true,
            'cacheCompatible' => true,
            'gtmAdvancedMode' => false,
            'policyPageId' => 0,

            // Cookie Storage
            'cookieName' => self::defaultCookieName(),
            'cookieExpiryDays' => 180,
            'cookieRejectedExpiryDays' => 180,
            'cookieDomain' => '',
            'cookiePath' => '/',
            'cookieSameSite' => 'Lax',
            'policyVersion' => 1,

            // Worldwide Compliance & Signals
            'defaultComplianceMode' => 'gdpr', // 'gdpr', 'revdsg', 'ccpa', 'auto'
            'geoCountryHeader' => 'HTTP_CF_IPCOUNTRY',
            'equalButtonProminence' => true,
            'respectGpc' => true,
            'respectDnt' => false,
            'autoBlockScripts' => true,
            'clearCookiesOnRevoke' => true,

            // Consent Integrations
            'googleConsentModeV2' => true,
            'gcmWaitForUpdate' => 500,
            'gcmUrlPassthrough' => false,
            'gcmAdsDataRedaction' => true,
            'microsoftUetConsentMode' => true,
            'iabTcfV2' => false,
            'iabCmpId' => 999,
            'iabCmpVersion' => 1,

            // Server-side Audit Log
            'enableAuditLog' => true,
            'auditLogRetentionDays' => 365,

            // Appearance & Theming
            'layoutPreset' => 'card-bottom-right',
            'colorScheme' => 'auto', // 'auto', 'light', 'dark'
            'showFloatingWidget' => true,
            'floatingWidgetPosition' => 'bottom-left',
            'backdropOverlay' => false,
            'backdropBlur' => true,
            'zIndex' => 2147483000,
            'borderRadius' => '14px',
            'fontFamily' => 'inherit',

            // Light Tokens
            'lightBg' => '#ffffff',
            'lightSurface' => '#f8fafc',
            'lightText' => '#0f172a',
            'lightTextMuted' => '#475569',
            'lightPrimary' => '#0f172a',
            'lightPrimaryText' => '#ffffff',
            'lightSecondary' => '#f1f5f9',
            'lightSecondaryText' => '#0f172a',
            'lightBorder' => '#e2e8f0',
            'lightAccent' => '#2563eb',

            // Dark Tokens
            'darkBg' => '#0f172a',
            'darkSurface' => '#1e293b',
            'darkText' => '#f8fafc',
            'darkTextMuted' => '#94a3b8',
            'darkPrimary' => '#f8fafc',
            'darkPrimaryText' => '#0f172a',
            'darkSecondary' => '#1e293b',
            'darkSecondaryText' => '#f8fafc',
            'darkBorder' => '#334155',
            'darkAccent' => '#3b82f6',

            'customCss' => '',

            // Registry & Localized Strings
            'categories' => [],
            'services' => [],
            'siteSettings' => [],
            // Custom script blocks per category (migrated from v1 or configured in admin)
            'customScripts' => [
                'analytics' => '',
                'marketing' => '',
                'preferences' => '',
            ],
        ];
    }

    /**
     * Generates a default cookie name from the WordPress site name (e.g. `picoz_cookie`).
     */
    public static function defaultCookieName(): string
    {
        $siteName = function_exists('get_bloginfo') ? (string) get_bloginfo('name') : '';
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '_', $siteName), '_'));
        if ($slug === '') {
            $slug = 'site';
        }
        return $slug . '_cookie';
    }

    /**
     * Map internal Cookie Monster category handle to WP Consent API handle.
     */
    public static function mapCategoryToWp(string $handle): string
    {
        return match ($handle) {
            'necessary' => 'functional',
            'analytics' => 'statistics',
            default => $handle,
        };
    }

    /**
     * Map WP Consent API category handle to internal Cookie Monster handle.
     */
    public static function mapCategoryFromWp(string $handle): string
    {
        return match ($handle) {
            'functional' => 'necessary',
            'statistics' => 'analytics',
            default => $handle,
        };
    }

    /**
     * Detect active languages from WPML, TKA-ML, or WordPress defaults.
     *
     * @return array<string, string> Map of 2-letter code => Display label
     */
    public static function getAvailableLanguages(): array
    {
        $languages = [];

        // 1. WPML active languages
        $wpmlLangs = apply_filters('wpml_active_languages', null, ['skip_missing' => 0]);
        if (is_array($wpmlLangs) && !empty($wpmlLangs)) {
            foreach ($wpmlLangs as $code => $info) {
                $short = strtolower(substr((string) $code, 0, 2));
                $languages[$short] = strtoupper($short) . (!empty($info['native_name']) ? ' (' . $info['native_name'] . ')' : '');
            }
        }

        // 2. TKA-ML taxonomy 'language'
        if (taxonomy_exists('language')) {
            $terms = get_terms(['taxonomy' => 'language', 'hide_empty' => false]);
            if (!is_wp_error($terms) && is_array($terms)) {
                foreach ($terms as $term) {
                    $short = strtolower(substr((string) $term->slug, 0, 2));
                    if ($short !== '') {
                        $languages[$short] = strtoupper($short) . ' (' . $term->name . ')';
                    }
                }
            }
        }

        // 3. Current WordPress site locale
        $wpLocale = function_exists('determine_locale') ? determine_locale() : get_locale();
        $wpShort = strtolower(substr((string) $wpLocale, 0, 2));
        if ($wpShort !== '' && !isset($languages[$wpShort])) {
            $languages[$wpShort] = strtoupper($wpShort);
        }

        // Always include core agency languages
        foreach (['en' => 'EN (English)', 'de' => 'DE (Deutsch)', 'fr' => 'FR (Français)', 'it' => 'IT (Italiano)'] as $k => $v) {
            if (!isset($languages[$k])) {
                $languages[$k] = $v;
            }
        }

        return $languages;
    }

    /**
     * Detect the current frontend 2-letter language code (WPML, TKA-ML, or WP locale).
     */
    public static function getCurrentLanguage(): string
    {
        // 1. WPML
        $wpmlCurrent = apply_filters('wpml_current_language', null);
        if (is_string($wpmlCurrent) && $wpmlCurrent !== '' && $wpmlCurrent !== 'all') {
            return strtolower(substr($wpmlCurrent, 0, 2));
        }

        // 2. TKA-ML query var (only safe once $wp_query is initialized)
        global $wp_query;
        if ($wp_query instanceof \WP_Query && function_exists('get_query_var')) {
            $tkaLang = get_query_var('tka_ml_lang');
            if (is_string($tkaLang) && $tkaLang !== '') {
                return strtolower(substr($tkaLang, 0, 2));
            }
        }

        // 3. Standard WordPress locale (TKA-ML also filters 'locale')
        $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
        $short = strtolower(substr((string) $locale, 0, 2));

        return $short !== '' ? $short : 'en';
    }

    /**
     * Returns all configured categories, falling back to rich defaults.
     */
    public static function getCategories(): array
    {
        $categories = self::get('categories', []);
        if (!empty($categories) && is_array($categories)) {
            return array_values($categories);
        }
        return self::defaultCategories();
    }

    /**
     * Returns all configured services/cookies, falling back to defaults.
     */
    public static function getServices(): array
    {
        $services = self::get('services', []);
        if (!empty($services) && is_array($services)) {
            return array_values($services);
        }
        return self::defaultServices();
    }

    /**
     * Returns localized UI strings for the site, passing stored values through WordPress i18n
     * so TKA-ML and WPML can translate them seamlessly.
     */
    public static function getSiteConfig(?string $lang = null): array
    {
        if ($lang === null || $lang === '') {
            $lang = self::getCurrentLanguage();
        }
        $lang = strtolower(substr($lang, 0, 2));

        $defaults = self::defaultSiteStrings($lang);
        $siteSettings = self::get('siteSettings', []);

        // Support both single-site ('default') and any legacy per-language stored values
        $stored = [];
        if (is_array($siteSettings['default'] ?? null)) {
            $stored = $siteSettings['default'];
        } elseif (is_array($siteSettings[$lang] ?? null)) {
            $stored = $siteSettings[$lang];
        }

        $merged = array_merge(
            $defaults,
            array_filter($stored, static fn($v) => $v !== null && $v !== '')
        );

        foreach ($merged as $k => $v) {
            if (is_string($v) && $v !== '' && !str_ends_with($k, 'Url') && $k !== 'complianceMode') {
                $merged[$k] = __($v, 'tka-cookie-consent');
            }
        }

        return $merged;
    }

    /**
     * Default cookie categories with DE/EN/FR/IT translations and Google Consent Mode v2 mappings.
     */
    public static function defaultCategories(): array
    {
        return [
            [
                'handle' => 'necessary',
                'required' => true,
                'defaultEnabled' => true,
                'gcmSignals' => ['security_storage'],
                'tcfPurposes' => [1],
                'translations' => [
                    'en' => [
                        'name' => 'Strictly Necessary',
                        'description' => 'Essential cookies required for basic site functionality, security, CSRF protection, and storing your privacy preferences. These cannot be disabled.',
                    ],
                    'de' => [
                        'name' => 'Technisch notwendig',
                        'description' => 'Essenzielle Cookies, die für die grundlegende Funktionalität der Website, Sicherheit, CSRF-Schutz und das Speichern Ihrer Datenschutzeinstellungen erforderlich sind.',
                    ],
                    'fr' => [
                        'name' => 'Strictement nécessaires',
                        'description' => 'Cookies essentiels requis pour le fonctionnement de base du site, la sécurité et la sauvegarde de vos préférences de confidentialité.',
                    ],
                    'it' => [
                        'name' => 'Strettamente necessari',
                        'description' => 'Cookie essenziali richiesti per le funzionalità di base del sito, la sicurezza e il salvataggio delle preferenze sulla privacy.',
                    ],
                ],
            ],
            [
                'handle' => 'preferences',
                'required' => false,
                'defaultEnabled' => false,
                'gcmSignals' => ['functionality_storage', 'personalization_storage'],
                'tcfPurposes' => [5, 6],
                'translations' => [
                    'en' => [
                        'name' => 'Preferences & Functional',
                        'description' => 'Allow the website to remember choices you make (such as language, region, or interactive media embeds like YouTube, Vimeo, and Maps).',
                    ],
                    'de' => [
                        'name' => 'Präferenzen & Funktional',
                        'description' => 'Ermöglichen es der Website, sich Ihre Auswahl zu merken (z. B. Sprache, Region oder eingebettete Medien wie YouTube, Vimeo und Karten).',
                    ],
                    'fr' => [
                        'name' => 'Préférences & Fonctionnels',
                        'description' => 'Permettent au site de mémoriser vos choix (langue, région ou médias intégrés comme YouTube, Vimeo et Maps).',
                    ],
                    'it' => [
                        'name' => 'Preferenze & Funzionali',
                        'description' => 'Consentono al sito di ricordare le scelte effettuate (come lingua, regione o contenuti multimediali incorporati).',
                    ],
                ],
            ],
            [
                'handle' => 'analytics',
                'required' => false,
                'defaultEnabled' => false,
                'gcmSignals' => ['analytics_storage'],
                'tcfPurposes' => [7, 8, 9],
                'translations' => [
                    'en' => [
                        'name' => 'Analytics & Statistics',
                        'description' => 'Help us understand how visitors interact with our website by collecting and reporting usage information anonymously.',
                    ],
                    'de' => [
                        'name' => 'Analyse & Statistik',
                        'description' => 'Helfen uns zu verstehen, wie Besucher mit unserer Website interagieren, indem Informationen anonym gesammelt und ausgewertet werden.',
                    ],
                    'fr' => [
                        'name' => 'Analyse & Statistiques',
                        'description' => 'Nous aident à comprendre comment les visiteurs interagissent avec notre site en collectant des informations de manière anonyme.',
                    ],
                    'it' => [
                        'name' => 'Analisi & Statistiche',
                        'description' => 'Ci aiutano a capire come i visitatori interagiscono con il sito raccogliendo informazioni in forma anonima.',
                    ],
                ],
            ],
            [
                'handle' => 'marketing',
                'required' => false,
                'defaultEnabled' => false,
                'gcmSignals' => ['ad_storage', 'ad_user_data', 'ad_personalization'],
                'tcfPurposes' => [2, 3, 4, 10],
                'translations' => [
                    'en' => [
                        'name' => 'Marketing & Advertising',
                        'description' => 'Used to track visitors across websites to display relevant advertisements and measure campaign effectiveness.',
                    ],
                    'de' => [
                        'name' => 'Marketing & Werbung',
                        'description' => 'Werden verwendet, um Besuchern auf Websites relevante Werbung anzuzeigen und die Wirksamkeit von Kampagnen zu messen.',
                    ],
                    'fr' => [
                        'name' => 'Marketing & Publicité',
                        'description' => 'Utilisés pour suivre les visiteurs sur les sites Web afin d’afficher des publicités pertinentes et de mesurer l’efficacité des campagnes.',
                    ],
                    'it' => [
                        'name' => 'Marketing & Pubblicità',
                        'description' => 'Utilizzati per monitorare i visitatori sui siti web al fine di mostrare annunci pertinenti e misurare l’efficacia delle campagne.',
                    ],
                ],
            ],
        ];
    }

    /**
     * Default services & cookies registry (WordPress core + WooCommerce + common trackers).
     */
    public static function defaultServices(): array
    {
        $services = [
            [
                'handle' => 'wp_essential',
                'category' => 'necessary',
                'provider' => 'First-Party (WordPress)',
                'privacyPolicyUrl' => '',
                'cookieNames' => [self::defaultCookieName(), 'wp_consent_*', 'wordpress_test_cookie', 'wordpress_logged_in_*', 'wp-settings-*'],
                'scriptPatterns' => [],
                'duration' => 'Session / 6 months',
                'type' => 'http',
                'translations' => [
                    'en' => [
                        'name' => 'WordPress Security & Consent Storage',
                        'purpose' => 'Maintains session security, user authentication, and stores your cookie consent decision.',
                    ],
                    'de' => [
                        'name' => 'WordPress Sicherheits- & Einwilligungsspeicher',
                        'purpose' => 'Gewährleistet die Sitzungssicherheit, Benutzerauthentifizierung und speichert Ihre Cookie-Auswahl.',
                    ],
                    'fr' => [
                        'name' => 'Sécurité WordPress & Stockage du consentement',
                        'purpose' => 'Maintient la sécurité de la session et enregistre vos préférences de consentement.',
                    ],
                    'it' => [
                        'name' => 'Sicurezza WordPress & Archiviazione del consenso',
                        'purpose' => 'Mantiene la sicurezza della sessione e memorizza le preferenze sui cookie.',
                    ],
                ],
            ],
        ];

        if (class_exists('WooCommerce')) {
            $services[] = [
                'handle' => 'woocommerce_session',
                'category' => 'necessary',
                'provider' => 'First-Party (WooCommerce)',
                'privacyPolicyUrl' => '',
                'cookieNames' => ['woocommerce_cart_hash', 'woocommerce_items_in_cart', 'wp_woocommerce_session_*'],
                'scriptPatterns' => [],
                'duration' => 'Session / 2 days',
                'type' => 'http',
                'translations' => [
                    'en' => [
                        'name' => 'WooCommerce Cart & Session',
                        'purpose' => 'Preserves shopping cart contents and checkout session state.',
                    ],
                    'de' => [
                        'name' => 'WooCommerce Warenkorb & Sitzung',
                        'purpose' => 'Speichert den Warenkorbinhalt und den Checkout-Status.',
                    ],
                    'fr' => [
                        'name' => 'Panier & Session WooCommerce',
                        'purpose' => 'Conserve le contenu du panier et l’état de la session.',
                    ],
                    'it' => [
                        'name' => 'Carrello & Sessione WooCommerce',
                        'purpose' => 'Conserva il contenuto del carrello e lo stato della sessione.',
                    ],
                ],
            ];
        }

        return $services;
    }

    /**
     * Localized UI text defaults by 2-letter language code.
     */
    public static function defaultSiteStrings(string $lang = 'en'): array
    {
        $catalog = [
            'de' => [
                'enabled' => true,
                'complianceMode' => 'default',
                'bannerTitle' => 'Wir respektieren Ihre Privatsphäre',
                'bannerDescription' => 'Wir verwenden Cookies und ähnliche Technologien, um die Funktionalität unserer Website zu gewährleisten, Zugriffe zu analysieren und Inhalte zu personalisieren. Sie können selbst entscheiden, welche Kategorien Sie zulassen möchten.',
                'acceptAllLabel' => 'Alle akzeptieren',
                'rejectAllLabel' => 'Nur notwendige',
                'customizeLabel' => 'Einstellungen',
                'savePreferencesLabel' => 'Auswahl speichern',
                'doNotSellLabel' => 'Meine persönlichen Daten nicht verkaufen oder teilen',
                'privacyPolicyUrl' => '/datenschutz',
                'privacyPolicyLabel' => 'Datenschutzerklärung',
                'imprintUrl' => '/impressum',
                'imprintLabel' => 'Impressum',
                'floatingWidgetLabel' => 'Cookie-Einstellungen',
                'modalTitle' => 'Datenschutz- & Cookie-Einstellungen',
                'modalDescription' => 'Hier können Sie Ihre Einwilligungen pro Kategorie oder Dienst jederzeit detailliert verwalten und widerrufen.',
                'cookieDetailsLabel' => 'Cookie-Details anzeigen',
                'alwaysActiveLabel' => 'Immer aktiv',
                'gpcHonoredLabel' => 'Global Privacy Control (GPC) Signal erkannt & aktiviert',
                'embedBlockedTitle' => 'Externer Inhalt blockiert',
                'embedBlockedDescription' => 'Dieser Inhalt wird von einem externen Anbieter bereitgestellt. Mit dem Laden akzeptieren Sie die Datenschutzbestimmungen des Anbieters.',
                'embedLoadOnceLabel' => 'Inhalt einmalig laden',
                'embedAlwaysAllowLabel' => 'Immer erlauben',
            ],
            'fr' => [
                'enabled' => true,
                'complianceMode' => 'default',
                'bannerTitle' => 'Nous respectons votre vie privée',
                'bannerDescription' => 'Nous utilisons des cookies et des technologies similaires pour assurer le bon fonctionnement de notre site, mesurer l’audience et personnaliser les contenus.',
                'acceptAllLabel' => 'Tout accepter',
                'rejectAllLabel' => 'Tout refuser',
                'customizeLabel' => 'Personnaliser',
                'savePreferencesLabel' => 'Enregistrer mes choix',
                'doNotSellLabel' => 'Ne pas vendre ni partager mes données personnelles',
                'privacyPolicyUrl' => '/confidentialite',
                'privacyPolicyLabel' => 'Politique de confidentialité',
                'imprintUrl' => '/mentions-legales',
                'imprintLabel' => 'Mentions légales',
                'floatingWidgetLabel' => 'Gestion des cookies',
                'modalTitle' => 'Paramètres de confidentialité et des cookies',
                'modalDescription' => 'Vous pouvez modifier vos préférences de consentement par catégorie à tout moment.',
                'cookieDetailsLabel' => 'Voir les détails des cookies',
                'alwaysActiveLabel' => 'Toujours actif',
                'gpcHonoredLabel' => 'Signal Global Privacy Control (GPC) détecté et respecté',
                'embedBlockedTitle' => 'Contenu externe bloqué',
                'embedBlockedDescription' => 'Ce contenu est fourni par un service tiers. En l’affichant, vous acceptez ses conditions de confidentialité.',
                'embedLoadOnceLabel' => 'Charger une fois',
                'embedAlwaysAllowLabel' => 'Toujours autoriser',
            ],
            'it' => [
                'enabled' => true,
                'complianceMode' => 'default',
                'bannerTitle' => 'Rispettiamo la tua privacy',
                'bannerDescription' => 'Utilizziamo cookie e tecnologie simili per garantire il funzionamento del sito, analizzare il traffico e personalizzare i contenuti.',
                'acceptAllLabel' => 'Accetta tutti',
                'rejectAllLabel' => 'Rifiuta non necessari',
                'customizeLabel' => 'Personalizza',
                'savePreferencesLabel' => 'Salva preferenze',
                'doNotSellLabel' => 'Non vendere o condividere i miei dati personali',
                'privacyPolicyUrl' => '/privacy',
                'privacyPolicyLabel' => 'Informativa sulla privacy',
                'imprintUrl' => '/note-legali',
                'imprintLabel' => 'Note legali',
                'floatingWidgetLabel' => 'Impostazioni cookie',
                'modalTitle' => 'Impostazioni privacy e cookie',
                'modalDescription' => 'Gestisci le tue preferenze di consenso per ciascuna categoria in qualsiasi momento.',
                'cookieDetailsLabel' => 'Mostra dettagli cookie',
                'alwaysActiveLabel' => 'Sempre attivo',
                'gpcHonoredLabel' => 'Segnale Global Privacy Control (GPC) rilevato e applicato',
                'embedBlockedTitle' => 'Contenuto esterno bloccato',
                'embedBlockedDescription' => 'Questo contenuto è fornito da una terza parte. Caricandolo accetti l’informativa sulla privacy del fornitore.',
                'embedLoadOnceLabel' => 'Carica una volta',
                'embedAlwaysAllowLabel' => 'Consenti sempre',
            ],
            'en' => [
                'enabled' => true,
                'complianceMode' => 'default',
                'bannerTitle' => 'We value your privacy',
                'bannerDescription' => 'We use cookies and similar technologies to ensure essential site functionality, analyze traffic, and personalize content. You can accept all cookies, reject non-essential ones, or customize your preferences at any time.',
                'acceptAllLabel' => 'Accept All',
                'rejectAllLabel' => 'Reject Non-Essential',
                'customizeLabel' => 'Customize',
                'savePreferencesLabel' => 'Save Preferences',
                'doNotSellLabel' => 'Do Not Sell or Share My Personal Information',
                'privacyPolicyUrl' => '/privacy-policy',
                'privacyPolicyLabel' => 'Privacy Policy',
                'imprintUrl' => '/imprint',
                'imprintLabel' => 'Imprint',
                'floatingWidgetLabel' => 'Cookie Settings',
                'modalTitle' => 'Privacy & Cookie Preferences',
                'modalDescription' => 'Manage your consent preferences by category or service below. You can withdraw or change your consent at any time.',
                'cookieDetailsLabel' => 'Show cookie details',
                'alwaysActiveLabel' => 'Always Active',
                'gpcHonoredLabel' => 'Global Privacy Control (GPC) signal detected & honored',
                'embedBlockedTitle' => 'External Content Blocked',
                'embedBlockedDescription' => 'This content is hosted by an external provider. By loading it, you accept the provider’s privacy policy and cookies.',
                'embedLoadOnceLabel' => 'Load once',
                'embedAlwaysAllowLabel' => 'Always allow',
            ],
        ];

        return $catalog[$lang] ?? $catalog['en'];
    }
}
