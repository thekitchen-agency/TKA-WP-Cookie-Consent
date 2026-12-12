<?php

namespace Tka\CookieConsent\Blocker;

use Tka\CookieConsent\Frontend\Renderer;
use Tka\CookieConsent\Services\ComplianceService;
use Tka\CookieConsent\Services\ServiceRegistry;
use Tka\CookieConsent\Settings\SettingsManager;

if (!defined('WPINC')) {
    die;
}

/**
 * Full-page HTML Output Buffer Blocker for scripts and third-party iframes.
 */
class HtmlBlocker
{
    private bool $enabled;
    private bool $iframeBlocking;
    private bool $cacheCompatible;
    private bool $gtmAdvancedMode;

    public function __construct(
        bool $enabled = true,
        bool $iframeBlocking = true,
        bool $cacheCompatible = true,
        bool $gtmAdvancedMode = false
    ) {
        $this->enabled = $enabled;
        $this->iframeBlocking = $iframeBlocking;
        $this->cacheCompatible = $cacheCompatible;
        $this->gtmAdvancedMode = $gtmAdvancedMode;
    }

    public function init(): void
    {
        if (!$this->enabled) {
            return;
        }

        add_action('template_redirect', [$this, 'start_buffer'], 1);
    }

    public function should_buffer(): bool
    {
        if (is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return false;
        }
        if (is_feed() || is_trackback()) {
            return false;
        }
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']))) : 'GET';
        return $method === 'GET' || $method === 'HEAD';
    }

    public function start_buffer(): void
    {
        if (!$this->should_buffer() || !Renderer::shouldRender()) {
            return;
        }
        ob_start([$this, 'filter_html']);
    }

    public function filter_html($html)
    {
        if (empty($html) || !is_string($html)) {
            return $html;
        }

        $html = preg_replace_callback('/<script\b([^>]*)>(.*?)<\/script>/is', [$this, 'rewrite_script_tag'], $html);

        if ($this->iframeBlocking) {
            $html = preg_replace_callback('/<iframe\b([^>]*)>(.*?)<\/iframe>/is', [$this, 'rewrite_iframe_tag'], $html);
        }

        return $html;
    }

    public function rewrite_script_tag(array $matches): string
    {
        $attributes = $matches[1];
        $content = $matches[2];
        $fullTag = $matches[0];

        if (
            stripos($attributes, 'data-tka-ignore') !== false
            || stripos($attributes, 'data-cm-ignore') !== false
            || stripos($attributes, 'data-cookie-category') !== false
            || stripos($attributes, 'data-tka-category') !== false
            || stripos($attributes, 'data-cm-unblocked') !== false
        ) {
            return $fullTag;
        }

        $src = '';
        if (preg_match('/(?<![a-zA-Z0-9_-])src=["\']([^"\']+)["\']/i', $attributes, $srcMatch)) {
            $src = $srcMatch[1];
        }

        if ($this->gtmAdvancedMode && $src !== '' && stripos($src, 'googletagmanager.com/gtm.js') !== false) {
            return $fullTag;
        }

        $rule = ServiceRegistry::matchContent($src . "\n" . $content);
        if ($rule === null) {
            return $fullTag;
        }

        $category = $rule['category'];
        if (!$this->cacheCompatible && ComplianceService::hasConsent($rule['service'] ?: $category)) {
            return $fullTag;
        }

        if ($src !== '') {
            $attributes = preg_replace(
                '/(?<![a-zA-Z0-9_-])src=["\']([^"\']+)["\']/i',
                'data-cm-src="' . esc_url($src) . '"',
                $attributes
            );
        }

        $attributes = preg_replace('/\btype=["\'][^"\']*["\']/i', '', $attributes);
        $svcAttr = !empty($rule['service']) ? ' data-cookie-service="' . esc_attr($rule['service']) . '"' : '';

        return '<script type="text/plain" data-cookie-category="' . esc_attr($category) . '"' . $svcAttr . ' ' . trim($attributes) . '>' . $content . '</script>';
    }

    public function rewrite_iframe_tag(array $matches): string
    {
        $attributes = $matches[1];
        $fullTag = $matches[0];

        if (
            stripos($attributes, 'data-tka-ignore') !== false
            || stripos($attributes, 'data-cm-ignore') !== false
            || stripos($attributes, 'data-cookie-category') !== false
        ) {
            return $fullTag;
        }

        if (!preg_match('/(?<![a-zA-Z0-9_-])src=["\']([^"\']+)["\']/i', $attributes, $srcMatch)) {
            return $fullTag;
        }

        $src = $srcMatch[1];
        $rule = ServiceRegistry::matchContent($src, true);
        if ($rule === null) {
            return $fullTag;
        }

        $category = $rule['category'];
        if (!$this->cacheCompatible && ComplianceService::hasConsent($rule['service'] ?: $category)) {
            return $fullTag;
        }

        $title = '';
        if (preg_match('/\btitle=["\']([^"\']+)["\']/i', $attributes, $titleMatch)) {
            $title = $titleMatch[1];
        }

        return Renderer::renderEmbed($src, $category, [
            'service' => $rule['service'] ?: 'external_media',
            'provider' => $rule['provider'] ?: Renderer::guessProviderName($src),
            'iframeTitle' => $title ?: (Renderer::guessProviderName($src) . ' Embedded Content'),
        ]);
    }
}
