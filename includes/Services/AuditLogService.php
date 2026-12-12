<?php

namespace Tka\CookieConsent\Services;

use Tka\CookieConsent\Settings\SettingsManager;

if (!defined('WPINC')) {
    die;
}

/**
 * Anonymized Server-Side Consent Audit Log & CSV Export Service.
 */
class AuditLogService
{
    public const REST_NAMESPACE = 'tka-cookie-consent/v1';

    public static function init(): void
    {
        add_action('rest_api_init', [self::class, 'registerRoutes']);
        add_action('tka_cookie_consent_purge_audit_logs', [self::class, 'purgeExpiredLogs']);

        if (!wp_next_scheduled('tka_cookie_consent_purge_audit_logs')) {
            wp_schedule_event(time() + DAY_IN_SECONDS, 'daily', 'tka_cookie_consent_purge_audit_logs');
        }
    }

    public static function registerRoutes(): void
    {
        register_rest_route(self::REST_NAMESPACE, '/log', [
            'methods' => 'POST',
            'callback' => [self::class, 'handleRestLog'],
            'permission_callback' => '__return_true',
        ]);
    }

    /**
     * REST endpoint handler for recording consent decisions.
     */
    public static function handleRestLog(\WP_REST_Request $request): \WP_REST_Response
    {
        if (!SettingsManager::get('enableAuditLog', true)) {
            return new \WP_REST_Response(['ok' => true, 'skipped' => true], 200);
        }

        $body = $request->get_json_params();
        if (!is_array($body)) {
            return new \WP_REST_Response(['ok' => false, 'error' => 'Invalid payload'], 400);
        }

        $consentId = sanitize_text_field((string) ($body['consentId'] ?? ''));
        if ($consentId === '') {
            $consentId = wp_generate_uuid4();
        }

        $action = sanitize_key((string) ($body['action'] ?? 'custom'));
        $allowedActions = ['accept_all', 'reject_all', 'custom', 'do_not_sell', 'gpc_auto'];
        if (!in_array($action, $allowedActions, true)) {
            $action = 'custom';
        }

        $complianceMode = sanitize_key((string) ($body['complianceMode'] ?? 'gdpr'));
        $policyVersion = max(1, (int) ($body['version'] ?? SettingsManager::get('policyVersion', 1)));

        $categories = is_array($body['categories'] ?? null) ? $body['categories'] : ['necessary' => true];
        $services = is_array($body['services'] ?? null) ? $body['services'] : [];

        $gpcSignal = !empty($body['gpc']) || ComplianceService::hasServerGpcSignal();
        $dntSignal = !empty($body['dnt']) || ComplianceService::hasServerDntSignal();

        $salt = wp_salt('auth');
        $ip = self::getClientIp();
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

        $ipHash = $ip !== '' ? hash_hmac('sha256', $ip, $salt) : null;
        $uaHash = $ua !== '' ? hash_hmac('sha256', $ua, $salt) : null;
        $countryCode = ComplianceService::detectCountryCode();

        global $wpdb;
        $table = $wpdb->prefix . 'tka_cookie_consents';
        $now = current_time('mysql', true);

        $wpdb->insert(
            $table,
            [
                'consent_id' => substr($consentId, 0, 64),
                'blog_id' => get_current_blog_id(),
                'policy_version' => $policyVersion,
                'compliance_mode' => substr($complianceMode, 0, 32),
                'action' => $action,
                'categories' => wp_json_encode($categories),
                'services' => wp_json_encode($services),
                'gpc_signal' => $gpcSignal ? 1 : 0,
                'dnt_signal' => $dntSignal ? 1 : 0,
                'ip_hash' => $ipHash,
                'user_agent_hash' => $uaHash,
                'country_code' => $countryCode,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            ['%s', '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s']
        );

        return new \WP_REST_Response(['ok' => true, 'consentId' => $consentId], 200);
    }

    /**
     * Get 30-day consent statistics for the admin dashboard.
     */
    public static function getStats(int $days = 30): array
    {
        global $wpdb;
        $table = $wpdb->prefix . 'tka_cookie_consents';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return ['total' => 0, 'accept_all' => 0, 'reject_all' => 0, 'custom' => 0, 'gpc_count' => 0];
        }

        $since = gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT action, COUNT(*) as cnt, SUM(gpc_signal) as gpc_cnt FROM {$table} WHERE blog_id = %d AND created_at >= %s GROUP BY action",
                get_current_blog_id(),
                $since
            ),
            ARRAY_A
        );

        $stats = ['total' => 0, 'accept_all' => 0, 'reject_all' => 0, 'custom' => 0, 'gpc_count' => 0];
        foreach ($rows ?: [] as $row) {
            $cnt = (int) $row['cnt'];
            $stats['total'] += $cnt;
            $stats['gpc_count'] += (int) $row['gpc_cnt'];
            if (isset($stats[$row['action']])) {
                $stats[$row['action']] += $cnt;
            } else {
                $stats['custom'] += $cnt;
            }
        }

        return $stats;
    }

    /**
     * Query audit log entries for the admin table.
     */
    public static function queryLogs(string $search = '', int $limit = 100): array
    {
        global $wpdb;
        $table = $wpdb->prefix . 'tka_cookie_consents';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return [];
        }

        $blogId = get_current_blog_id();
        if ($search !== '') {
            return $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$table} WHERE blog_id = %d AND consent_id LIKE %s ORDER BY created_at DESC LIMIT %d",
                    $blogId,
                    '%' . $wpdb->esc_like($search) . '%',
                    $limit
                ),
                ARRAY_A
            ) ?: [];
        }

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE blog_id = %d ORDER BY created_at DESC LIMIT %d",
                $blogId,
                $limit
            ),
            ARRAY_A
        ) ?: [];
    }

    /**
     * Purge logs older than configured retention days.
     */
    public static function purgeExpiredLogs(): void
    {
        $days = (int) SettingsManager::get('auditLogRetentionDays', 365);
        if ($days <= 0) {
            return;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'tka_cookie_consents';
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));
        $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE created_at < %s", $cutoff));
    }

    private static function getClientIp(): string
    {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
            if (!empty($_SERVER[$key])) {
                $parts = explode(',', (string) $_SERVER[$key]);
                return trim($parts[0]);
            }
        }
        return '';
    }
}
