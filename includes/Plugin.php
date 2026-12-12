<?php

namespace Tka\CookieConsent;

use Tka\CookieConsent\Blocker\HtmlBlocker;
use Tka\CookieConsent\Blocks\CookiePolicyBlock;
use Tka\CookieConsent\Frontend\Renderer;
use Tka\CookieConsent\Licensing\Licensing;
use Tka\CookieConsent\Migration\Migrator;
use Tka\CookieConsent\Policy\PolicyGenerator;
use Tka\CookieConsent\Services\AuditLogService;
use Tka\CookieConsent\Services\ServiceRegistry;
use Tka\CookieConsent\Settings\SettingsManager;

if (!defined('WPINC')) {
    die;
}

class Plugin
{
    private static ?self $instance = null;
    private AdminSettings $adminSettings;

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->adminSettings = new AdminSettings();
    }

    public function run(): void
    {
        // 1. Run zero-downtime DB & v1 -> v2 option migration
        Migrator::maybeMigrate();

        // 2. Initialize Licensing & Auto-Updates
        Licensing::init();

        // 3. Register Admin Settings
        if (is_admin()) {
            $this->adminSettings->register();
        }

        // 4. Register REST Audit Log & Cron Cleanup
        AuditLogService::init();

        // 5. Gate frontend features on active license
        if (!Licensing::isActive()) {
            return;
        }

        // 6. Register Cookie Policy Shortcodes & Gutenberg Blocks
        PolicyGenerator::init();
        CookiePolicyBlock::init();

        // 7. Initialize PHP Output Buffer Blocker
        $settings = SettingsManager::getAll();
        $blocker = new HtmlBlocker(
            !empty($settings['enableHtmlBlocker']),
            !empty($settings['enableIframeBlocker']),
            !empty($settings['cacheCompatible']),
            !empty($settings['gtmAdvancedMode'])
        );
        $blocker->init();

        // 8. Inject early <head> Consent Mode v2 + Auto-Blocker + CSS tokens
        add_action('wp_head', [Renderer::class, 'injectHeadAssets'], 1);

        // 9. Script tag interceptor fallback
        add_filter('script_loader_tag', [$this, 'blockScripts'], 999, 3);

        // 10. Enqueue frontend CSS & JS
        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('enqueue_block_editor_assets', [$this, 'enqueueBlockEditorStyles']);

        // 11. Render banner & native <dialog> modal in wp_footer
        add_action('wp_footer', [Renderer::class, 'renderBanner'], 99);

        // 12. Inject migrated/custom per-category scripts
        add_action('wp_head', [$this, 'injectCustomScripts'], 50);
    }

    public function enqueueAssets(): void
    {
        if (!Renderer::shouldRender()) {
            return;
        }

        wp_enqueue_style(
            'tka-cookie-consent-banner',
            TKA_COOKIE_CONSENT_URL . 'assets/css/banner.css',
            [],
            TKA_COOKIE_CONSENT_VERSION
        );

        wp_enqueue_script(
            'tka-cookie-consent-banner',
            TKA_COOKIE_CONSENT_URL . 'assets/js/banner.js',
            [],
            TKA_COOKIE_CONSENT_VERSION,
            true
        );
    }

    public function enqueueBlockEditorStyles(): void
    {
        wp_enqueue_style(
            'tka-cookie-consent-banner',
            TKA_COOKIE_CONSENT_URL . 'assets/css/banner.css',
            [],
            TKA_COOKIE_CONSENT_VERSION
        );
    }

    public function blockScripts(string $tag, string $handle, string $src): string
    {
        if (is_admin() || !Renderer::shouldRender()) {
            return $tag;
        }

        if (
            strpos($tag, 'data-cookie-category') !== false
            || strpos($tag, 'data-tka-category') !== false
            || strpos($tag, 'data-tka-ignore') !== false
            || strpos($tag, 'data-cm-ignore') !== false
        ) {
            return $tag;
        }

        $gtmAdvanced = (bool) SettingsManager::get('gtmAdvancedMode', false);
        if ($gtmAdvanced && $src !== '' && stripos($src, 'googletagmanager.com/gtm.js') !== false) {
            return $tag;
        }

        $rule = ServiceRegistry::matchContent($src . ' ' . $handle);
        if ($rule === null) {
            return $tag;
        }

        if (preg_match('/(?<![a-zA-Z0-9_-])src=["\']([^"\']+)["\']/', $tag, $matches)) {
            $tag = str_replace($matches[0], 'data-cm-src="' . esc_url($matches[1]) . '"', $tag);
        }

        $tag = (string) preg_replace('/type=["\']([^"\']+)["\']/', '', $tag);
        $svcAttr = !empty($rule['service']) ? ' data-cookie-service="' . esc_attr($rule['service']) . '"' : '';
        return (string) preg_replace(
            '/<script\b/',
            '<script type="text/plain" data-cookie-category="' . esc_attr($rule['category']) . '"' . $svcAttr,
            $tag
        );
    }

    public function injectCustomScripts(): void
    {
        if (!Renderer::shouldRender()) {
            return;
        }

        $customScripts = SettingsManager::get('customScripts', []);
        if (!is_array($customScripts)) {
            return;
        }

        foreach (['preferences', 'analytics', 'marketing'] as $cat) {
            $code = trim((string) ($customScripts[$cat] ?? ''));
            if ($code === '') {
                continue;
            }
            if (stripos($code, '<script') === false) {
                echo '<script type="text/plain" data-cookie-category="' . esc_attr($cat) . '">' . $code . '</script>' . "\n";
            } else {
                echo preg_replace_callback('/<script\b([^>]*)>/i', static function ($m) use ($cat) {
                    $attrs = preg_replace('/\btype=["\'][^"\']*["\']/i', '', $m[1]);
                    $attrs = preg_replace('/(?<![a-zA-Z0-9_-])src=["\']([^"\']+)["\']/i', 'data-cm-src="$1"', $attrs);
                    return '<script type="text/plain" data-cookie-category="' . esc_attr($cat) . '" ' . trim($attrs) . '>';
                }, $code) . "\n";
            }
        }
    }
}
