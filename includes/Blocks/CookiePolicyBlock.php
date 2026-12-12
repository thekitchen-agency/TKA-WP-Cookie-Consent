<?php

namespace Tka\CookieConsent\Blocks;

use Tka\CookieConsent\Frontend\Renderer;

if (!defined('WPINC')) {
    die;
}

/**
 * Registers Gutenberg Blocks for Cookie Declaration Table, Trigger Button, and Media Embeds.
 */
class CookiePolicyBlock
{
    public static function init(): void
    {
        add_action('init', [self::class, 'registerBlocks']);
    }

    public static function registerBlocks(): void
    {
        if (!function_exists('register_block_type')) {
            return;
        }

        wp_register_script(
            'tka-cookie-consent-blocks',
            TKA_COOKIE_CONSENT_URL . 'assets/js/blocks.js',
            ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n'],
            TKA_COOKIE_CONSENT_VERSION,
            true
        );

        register_block_type('tka-cookie-consent/cookie-table', [
            'api_version' => 3,
            'editor_script' => 'tka-cookie-consent-blocks',
            'render_callback' => [self::class, 'renderCookieTable'],
            'attributes' => [
                'category' => ['type' => 'string', 'default' => ''],
                'showDescription' => ['type' => 'boolean', 'default' => true],
                'showManageButton' => ['type' => 'boolean', 'default' => true],
            ],
        ]);

        register_block_type('tka-cookie-consent/trigger-button', [
            'api_version' => 3,
            'editor_script' => 'tka-cookie-consent-blocks',
            'render_callback' => [self::class, 'renderTriggerButton'],
            'attributes' => [
                'label' => ['type' => 'string', 'default' => ''],
                'className' => ['type' => 'string', 'default' => 'cm-btn cm-btn--secondary'],
            ],
        ]);

        register_block_type('tka-cookie-consent/embed', [
            'api_version' => 3,
            'editor_script' => 'tka-cookie-consent-blocks',
            'render_callback' => [self::class, 'renderEmbed'],
            'attributes' => [
                'embedUrl' => ['type' => 'string', 'default' => ''],
                'category' => ['type' => 'string', 'default' => 'preferences'],
                'provider' => ['type' => 'string', 'default' => ''],
                'aspectRatio' => ['type' => 'string', 'default' => '16 / 9'],
            ],
        ]);
    }

    public static function renderCookieTable(array $attributes): string
    {
        $cat = !empty($attributes['category']) ? (string) $attributes['category'] : null;
        $showDesc = isset($attributes['showDescription']) ? (bool) $attributes['showDescription'] : true;
        $showBtn = isset($attributes['showManageButton']) ? (bool) $attributes['showManageButton'] : true;

        return Renderer::renderCookieTable($cat, $showDesc, $showBtn);
    }

    public static function renderTriggerButton(array $attributes): string
    {
        $label = !empty($attributes['label']) ? (string) $attributes['label'] : null;
        $class = !empty($attributes['className']) ? (string) $attributes['className'] : 'cm-btn cm-btn--secondary';
        return Renderer::renderTriggerButton($label, $class);
    }

    public static function renderEmbed(array $attributes): string
    {
        $url = trim((string) ($attributes['embedUrl'] ?? ''));
        if ($url === '') {
            return '<div class="cm-root"><p>' . esc_html__('Please set an Embed URL in the block settings.', 'tka-cookie-consent') . '</p></div>';
        }
        return Renderer::renderEmbed($url, (string) ($attributes['category'] ?? 'preferences'), [
            'provider' => !empty($attributes['provider']) ? (string) $attributes['provider'] : null,
            'aspectRatio' => !empty($attributes['aspectRatio']) ? (string) $attributes['aspectRatio'] : '16 / 9',
        ]);
    }
}
