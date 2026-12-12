<?php

namespace Tka\CookieConsent\Policy;

use Tka\CookieConsent\Frontend\Renderer;
use Tka\CookieConsent\Settings\SettingsManager;

if (!defined('WPINC')) {
    die;
}

/**
 * Cookie Policy Shortcodes & Draft Page Generator.
 */
class PolicyGenerator
{
    public static function init(): void
    {
        add_shortcode('tka_cookie_policy', [self::class, 'renderTableShortcode']);
        add_shortcode('tka_cookie_table', [self::class, 'renderTableShortcode']);
        add_shortcode('tka_cookie_list', [self::class, 'renderListShortcode']);
        add_shortcode('tka_cookie_trigger', [self::class, 'renderTriggerShortcode']);
        add_shortcode('tka_cookie_embed', [self::class, 'renderEmbedShortcode']);
    }

    public static function renderTableShortcode($atts = []): string
    {
        $atts = shortcode_atts([
            'category' => '',
            'show_description' => 'true',
            'show_button' => 'true',
        ], $atts, 'tka_cookie_policy');

        $category = sanitize_key((string) $atts['category']);
        $showDesc = filter_var($atts['show_description'], FILTER_VALIDATE_BOOLEAN);
        $showBtn = filter_var($atts['show_button'], FILTER_VALIDATE_BOOLEAN);

        return Renderer::renderCookieTable($category !== '' ? $category : null, $showDesc, $showBtn);
    }

    /**
     * Compact cookie list shortcode (without category descriptions or manage button by default).
     */
    public static function renderListShortcode($atts = []): string
    {
        $atts = shortcode_atts([
            'category' => '',
            'show_description' => 'false',
            'show_button' => 'false',
        ], $atts, 'tka_cookie_list');

        $category = sanitize_key((string) $atts['category']);
        $showDesc = filter_var($atts['show_description'], FILTER_VALIDATE_BOOLEAN);
        $showBtn = filter_var($atts['show_button'], FILTER_VALIDATE_BOOLEAN);

        return Renderer::renderCookieTable($category !== '' ? $category : null, $showDesc, $showBtn);
    }

    public static function renderTriggerShortcode($atts = []): string
    {
        $atts = shortcode_atts([
            'label' => '',
            'class' => 'cm-trigger-link',
        ], $atts, 'tka_cookie_trigger');

        return Renderer::renderTriggerButton(
            $atts['label'] !== '' ? (string) $atts['label'] : null,
            (string) $atts['class']
        );
    }

    public static function renderEmbedShortcode($atts = []): string
    {
        $atts = shortcode_atts([
            'url' => '',
            'category' => 'preferences',
            'provider' => '',
            'aspect_ratio' => '16 / 9',
        ], $atts, 'tka_cookie_embed');

        if (empty($atts['url'])) {
            return '';
        }

        return Renderer::renderEmbed((string) $atts['url'], (string) $atts['category'], [
            'provider' => $atts['provider'] !== '' ? (string) $atts['provider'] : null,
            'aspectRatio' => (string) $atts['aspect_ratio'],
        ]);
    }

    /**
     * Create a draft Cookie Policy page containing the Gutenberg Cookie Declaration Table block.
     */
    public static function createDraftPolicyPage(): array
    {
        $existingId = (int) SettingsManager::get('policyPageId', 0);
        if ($existingId > 0 && get_post_status($existingId) && get_post_status($existingId) !== 'trash') {
            return [
                'page_id' => $existingId,
                'edit_url' => get_edit_post_link($existingId, 'raw'),
                'already_exists' => true,
            ];
        }

        $intro = __('This Cookie Policy explains what cookies and similar technologies are used on this website, their providers, purposes, and retention periods.', 'tka-cookie-consent');
        $content = "<!-- wp:paragraph -->\n<p>" . esc_html($intro) . "</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:tka-cookie-consent/cookie-table /-->";

        $pageId = wp_insert_post([
            'post_title' => __('Cookie Policy', 'tka-cookie-consent'),
            'post_content' => $content,
            'post_status' => 'draft',
            'post_type' => 'page',
        ], true);

        if (is_wp_error($pageId)) {
            return ['error' => $pageId->get_error_message()];
        }

        SettingsManager::update(['policyPageId' => (int) $pageId]);

        return [
            'page_id' => (int) $pageId,
            'edit_url' => get_edit_post_link((int) $pageId, 'raw'),
            'already_exists' => false,
        ];
    }
}
