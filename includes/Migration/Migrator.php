<?php

namespace Tka\CookieConsent\Migration;

use Tka\CookieConsent\Services\ServiceRegistry;
use Tka\CookieConsent\Settings\SettingsManager;

if (!defined('WPINC')) {
    die;
}

/**
 * Handles zero-downtime database schema creation and v1.x -> v2.0.0 option migration.
 */
class Migrator
{
    public const DB_VERSION_OPTION = 'tka_cookie_consent_db_version';
    public const BACKUP_OPTION = 'tka_cookie_consent_v1_backup';

    /**
     * Run database & options migration if plugin version has changed.
     */
    public static function maybeMigrate(): void
    {
        $installed = (string) get_option(self::DB_VERSION_OPTION, '');
        if ($installed === TKA_COOKIE_CONSENT_VERSION) {
            return;
        }

        self::createAuditTable();

        $existingV2 = get_option(SettingsManager::OPTION_KEY, null);
        if ($existingV2 === null || !is_array($existingV2) || empty($existingV2)) {
            self::migrateFromV1();
        }

        update_option(self::DB_VERSION_OPTION, TKA_COOKIE_CONSENT_VERSION);
    }

    /**
     * Create or update the Consent Audit Log table via dbDelta().
     */
    public static function createAuditTable(): void
    {
        global $wpdb;
        $tableName = $wpdb->prefix . 'tka_cookie_consents';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$tableName} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            consent_id varchar(64) NOT NULL,
            blog_id bigint(20) unsigned NOT NULL DEFAULT 1,
            policy_version int(11) NOT NULL DEFAULT 1,
            compliance_mode varchar(32) NOT NULL DEFAULT 'gdpr',
            action varchar(32) NOT NULL DEFAULT 'custom',
            categories longtext NOT NULL,
            services longtext NULL,
            gpc_signal tinyint(1) NOT NULL DEFAULT 0,
            dnt_signal tinyint(1) NOT NULL DEFAULT 0,
            ip_hash varchar(64) NULL,
            user_agent_hash varchar(64) NULL,
            country_code varchar(8) NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY consent_id (consent_id),
            KEY blog_created (blog_id, created_at),
            KEY policy_version (policy_version),
            KEY action (action)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    /**
     * Migrate v1.x `tka_cookie_consent_options` & `tka_cookie_consent_policy_data` to v2.0.0.
     */
    public static function migrateFromV1(): void
    {
        $v1Options = get_option(SettingsManager::LEGACY_OPTION_KEY, []);
        $v1Policy = get_option('tka_cookie_consent_policy_data', []);

        if (!is_array($v1Options)) {
            $v1Options = [];
        }
        if (!is_array($v1Policy)) {
            $v1Policy = [];
        }

        // Store one-time backup snapshot if v1 data existed
        if (!empty($v1Options) || !empty($v1Policy)) {
            update_option(self::BACKUP_OPTION, [
                'options' => $v1Options,
                'policy' => $v1Policy,
                'backed_up_at' => current_time('mysql'),
            ], false);
        }

        $v2 = SettingsManager::getDefaults();
        $lang = SettingsManager::getCurrentLanguage();

        // Migrate boolean & integer flags
        if (isset($v1Options['enable_html_blocker'])) {
            $v2['enableHtmlBlocker'] = ($v1Options['enable_html_blocker'] === '1');
        }
        if (isset($v1Options['enable_iframe_blocker'])) {
            $v2['enableIframeBlocker'] = ($v1Options['enable_iframe_blocker'] === '1');
        }
        if (isset($v1Options['cache_compatible'])) {
            $v2['cacheCompatible'] = ($v1Options['cache_compatible'] === '1');
        }
        if (isset($v1Options['gtm_advanced_mode'])) {
            $v2['gtmAdvancedMode'] = ($v1Options['gtm_advanced_mode'] === '1');
        }
        if (isset($v1Options['enable_consent_mode'])) {
            $v2['googleConsentModeV2'] = ($v1Options['enable_consent_mode'] === '1');
        }
        if (!empty($v1Options['consent_version'])) {
            $v2['policyVersion'] = max(1, (int) $v1Options['consent_version']);
        }
        if (!empty($v1Policy['page_id'])) {
            $v2['policyPageId'] = (int) $v1Policy['page_id'];
        }

        // Migrate UI strings into the active language's siteSettings
        $siteStrings = [];
        if (!empty($v1Options['banner_title'])) {
            $siteStrings['bannerTitle'] = (string) $v1Options['banner_title'];
        }
        if (!empty($v1Options['banner_text'])) {
            // Strip legacy inline HTML links if any, or keep clean text
            $siteStrings['bannerDescription'] = wp_strip_all_tags((string) $v1Options['banner_text']);
        }
        if (!empty($v1Options['btn_accept'])) {
            $siteStrings['acceptAllLabel'] = (string) $v1Options['btn_accept'];
        }
        if (!empty($v1Options['btn_reject'])) {
            $siteStrings['rejectAllLabel'] = (string) $v1Options['btn_reject'];
        }
        if (!empty($v1Options['btn_customize'])) {
            $siteStrings['customizeLabel'] = (string) $v1Options['btn_customize'];
        }
        if (!empty($siteStrings)) {
            $v2['siteSettings'][$lang] = array_merge(
                SettingsManager::defaultSiteStrings($lang),
                $siteStrings
            );
        }

        // Migrate custom scripts
        $v2['customScripts'] = [
            'analytics' => (string) ($v1Options['scripts_statistics'] ?? ''),
            'marketing' => (string) ($v1Options['scripts_marketing'] ?? ''),
            'preferences' => (string) ($v1Options['scripts_preferences'] ?? ''),
        ];

        // Seed Services Registry with defaults + discovered v1 policy services + custom blocked domains
        $services = SettingsManager::defaultServices();
        $known = ServiceRegistry::knownSignatures();
        $existingHandles = array_column($services, 'handle');

        if (!empty($v1Policy['services']) && is_array($v1Policy['services'])) {
            foreach ($v1Policy['services'] as $svcKey) {
                $svcKey = (string) $svcKey;
                if (isset($known[$svcKey]) && !in_array($svcKey, $existingHandles, true)) {
                    $services[] = $known[$svcKey];
                    $existingHandles[] = $svcKey;
                }
            }
        }

        // Convert v1 custom blocked signature lists into custom service entries
        $customBlockMap = [
            'analytics' => $v1Options['blocked_statistics'] ?? '',
            'marketing' => $v1Options['blocked_marketing'] ?? '',
            'preferences' => $v1Options['blocked_preferences'] ?? '',
        ];
        foreach ($customBlockMap as $cat => $csv) {
            $patterns = array_values(array_filter(array_map('trim', explode(',', (string) $csv))));
            if (!empty($patterns)) {
                $handle = 'migrated_custom_' . $cat;
                $services[] = [
                    'handle' => $handle,
                    'category' => $cat,
                    'provider' => 'Custom Script / Third-Party',
                    'privacyPolicyUrl' => '',
                    'cookieNames' => [],
                    'scriptPatterns' => $patterns,
                    'duration' => 'Varies',
                    'type' => 'script',
                    'translations' => [
                        'en' => ['name' => 'Custom ' . ucfirst($cat) . ' Scripts', 'purpose' => 'Migrated custom blocked script signatures.'],
                        'de' => ['name' => 'Benutzerdefinierte ' . ucfirst($cat) . '-Skripte', 'purpose' => 'Migrierte benutzerdefinierte Skript-Signaturen.'],
                    ],
                ];
            }
        }

        $v2['categories'] = SettingsManager::defaultCategories();
        $v2['services'] = $services;

        update_option(SettingsManager::OPTION_KEY, $v2);
        SettingsManager::flushCache();
    }
}
