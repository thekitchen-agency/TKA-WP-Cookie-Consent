<?php

namespace Tka\CookieConsent\Policy;

use Tka\CookieConsent\Services\ServiceRegistry;

class PolicyGenerator
{
    public const OPTION_NAME = 'tka_cookie_consent_policy_data';

    /**
     * Register shortcodes.
     */
    public static function init()
    {
        add_shortcode('tka_cookie_policy', [self::class, 'render_shortcode']);
        add_shortcode('tka_cookie_table', [self::class, 'render_shortcode']);
    }

    /**
     * Save detected services from a scan.
     *
     * @param array $service_keys Array of ServiceRegistry keys.
     * @param array $custom_items Optional array of custom/uncategorized script items.
     */
    public static function save_detected_services(array $service_keys, array $custom_items = [])
    {
        $existing = self::get_policy_data();
        $data = [
            'services'     => array_values(array_unique(array_map('sanitize_key', $service_keys))),
            'custom_items' => $custom_items,
            'last_scanned' => current_time('mysql'),
            'page_id'      => $existing['page_id'] ?? 0,
        ];

        update_option(self::OPTION_NAME, $data);
    }

    /**
     * Get stored policy scan data.
     *
     * @return array
     */
    public static function get_policy_data(): array
    {
        $data = get_option(self::OPTION_NAME, []);
        return is_array($data) ? $data : [];
    }

    /**
     * Collect all active services grouped by consent category.
     *
     * @return array
     */
    public static function get_grouped_services(): array
    {
        $grouped = [
            'functional'  => array_values(ServiceRegistry::get_essential_services()),
            'preferences' => [],
            'statistics'  => [],
            'marketing'   => [],
        ];

        $all_services = ServiceRegistry::get_services();
        $policy_data  = self::get_policy_data();
        $options      = get_option('tka_cookie_consent_options', []);

        $active_keys = [];

        // 1. Include services discovered by the last scan
        if (!empty($policy_data['services']) && is_array($policy_data['services'])) {
            $active_keys = array_merge($active_keys, $policy_data['services']);
        }

        // 2. Include services referenced in custom script blocks or blocked signature lists
        $option_fields = [
            'scripts_statistics',
            'scripts_marketing',
            'scripts_preferences',
            'blocked_statistics',
            'blocked_marketing',
            'blocked_preferences',
        ];
        foreach ($option_fields as $field) {
            if (!empty($options[$field])) {
                $matched = ServiceRegistry::match_all_services($options[$field]);
                $active_keys = array_merge($active_keys, $matched);
            }
        }

        $active_keys = array_unique($active_keys);

        foreach ($active_keys as $key) {
            if (!isset($all_services[$key])) {
                continue;
            }
            $service = $all_services[$key];
            $cat = $service['category'] ?? 'marketing';
            if (isset($grouped[$cat])) {
                $grouped[$cat][] = $service;
            }
        }

        // 3. Include any custom/uncategorized blocked domains from scan
        if (!empty($policy_data['custom_items']) && is_array($policy_data['custom_items'])) {
            foreach ($policy_data['custom_items'] as $item) {
                $cat = $item['category'] ?? '';
                if (!isset($grouped[$cat])) {
                    continue;
                }
                $grouped[$cat][] = [
                    'name'        => $item['name'] ?? __('Custom Script', 'tka-cookie-consent'),
                    'provider'    => $item['provider'] ?? __('Third-party', 'tka-cookie-consent'),
                    'privacy_url' => '',
                    'category'    => $cat,
                    'cookies'     => [],
                    'retention'   => __('Varies by provider', 'tka-cookie-consent'),
                    'description' => $item['description'] ?? __('Configured custom script.', 'tka-cookie-consent'),
                ];
            }
        }

        return $grouped;
    }

    /**
     * Render the [tka_cookie_policy] shortcode.
     *
     * @param array|string $atts
     * @return string
     */
    public static function render_shortcode($atts = []): string
    {
        $atts = shortcode_atts([
            'show_button' => 'true',
            'show_empty'  => 'false',
        ], $atts, 'tka_cookie_policy');

        $show_button = filter_var($atts['show_button'], FILTER_VALIDATE_BOOLEAN);
        $show_empty  = filter_var($atts['show_empty'], FILTER_VALIDATE_BOOLEAN);

        $grouped     = self::get_grouped_services();
        $policy_data = self::get_policy_data();

        $category_meta = [
            'functional' => [
                'title' => __('Strictly Necessary Cookies', 'tka-cookie-consent'),
                'desc'  => __('These cookies are essential for the website to function properly and cannot be disabled.', 'tka-cookie-consent'),
            ],
            'preferences' => [
                'title' => __('Preferences Cookies', 'tka-cookie-consent'),
                'desc'  => __('These cookies remember choices you make and enable embedded functional services.', 'tka-cookie-consent'),
            ],
            'statistics' => [
                'title' => __('Statistics & Analytics Cookies', 'tka-cookie-consent'),
                'desc'  => __('These cookies help us understand how visitors interact with our website.', 'tka-cookie-consent'),
            ],
            'marketing' => [
                'title' => __('Marketing & Advertising Cookies', 'tka-cookie-consent'),
                'desc'  => __('These cookies are used to deliver personalized content, embedded media, and relevant advertisements.', 'tka-cookie-consent'),
            ],
        ];

        ob_start();
        ?>
        <div class="tka-cookie-policy">
            <?php if ($show_button) : ?>
                <div class="tka-cp-actions">
                    <button type="button" class="tka-cp-manage-btn tka-cookie-settings-toggle">
                        <?php esc_html_e('Manage Cookie Preferences', 'tka-cookie-consent'); ?>
                    </button>
                </div>
            <?php endif; ?>

            <?php foreach ($category_meta as $cat_key => $meta) :
                $services = $grouped[$cat_key] ?? [];
                if (empty($services) && !$show_empty) {
                    continue;
                }
            ?>
                <section class="tka-cp-section" aria-labelledby="tka-cp-heading-<?php echo esc_attr($cat_key); ?>">
                    <h3 id="tka-cp-heading-<?php echo esc_attr($cat_key); ?>" class="tka-cp-heading">
                        <?php echo esc_html($meta['title']); ?>
                    </h3>
                    <p class="tka-cp-desc"><?php echo esc_html($meta['desc']); ?></p>

                    <?php if (empty($services)) : ?>
                        <p class="tka-cp-empty"><?php esc_html_e('No services detected in this category.', 'tka-cookie-consent'); ?></p>
                    <?php else : ?>
                        <div class="tka-cp-table-wrap">
                            <table class="tka-cp-table">
                                <thead>
                                    <tr>
                                        <th scope="col"><?php esc_html_e('Service / Provider', 'tka-cookie-consent'); ?></th>
                                        <th scope="col"><?php esc_html_e('Purpose', 'tka-cookie-consent'); ?></th>
                                        <th scope="col"><?php esc_html_e('Cookies', 'tka-cookie-consent'); ?></th>
                                        <th scope="col"><?php esc_html_e('Retention', 'tka-cookie-consent'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($services as $service) : ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo esc_html($service['name']); ?></strong>
                                                <?php if (!empty($service['provider'])) : ?>
                                                    <div class="tka-cp-provider"><?php echo esc_html($service['provider']); ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($service['privacy_url'])) : ?>
                                                    <div class="tka-cp-privacy">
                                                        <a href="<?php echo esc_url($service['privacy_url']); ?>" target="_blank" rel="noopener noreferrer">
                                                            <?php esc_html_e('Privacy Policy', 'tka-cookie-consent'); ?>
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo esc_html(__($service['description'], 'tka-cookie-consent')); ?></td>
                                            <td>
                                                <?php if (!empty($service['cookies'])) : ?>
                                                    <code class="tka-cp-cookies"><?php echo esc_html(implode(', ', $service['cookies'])); ?></code>
                                                <?php else : ?>
                                                    <span class="tka-cp-na">&mdash;</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo esc_html(!empty($service['retention']) ? __($service['retention'], 'tka-cookie-consent') : '—'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>

            <?php if (!empty($policy_data['last_scanned'])) : ?>
                <p class="tka-cp-updated">
                    <?php
                    printf(
                        /* translators: %s: formatted date */
                        esc_html__('Cookie declaration last updated: %s', 'tka-cookie-consent'),
                        esc_html(date_i18n(get_option('date_format'), strtotime($policy_data['last_scanned'])))
                    );
                    ?>
                </p>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Create a draft Cookie Policy page containing the [tka_cookie_policy] shortcode.
     *
     * @return array|\WP_Error
     */
    public static function create_policy_page()
    {
        $intro = '<p>' . esc_html__('This Cookie Policy explains how our website uses cookies and similar technologies, which third-party services may set cookies when you grant consent, and how you can manage your preferences at any time.', 'tka-cookie-consent') . '</p>';
        $content = $intro . "\n\n" . '[tka_cookie_policy]';

        $post_id = wp_insert_post([
            'post_title'   => __('Cookie Policy', 'tka-cookie-consent'),
            'post_content' => $content,
            'post_status'  => 'draft',
            'post_type'    => 'page',
        ], true);

        if (is_wp_error($post_id)) {
            return $post_id;
        }

        $data = self::get_policy_data();
        $data['page_id'] = (int) $post_id;
        update_option(self::OPTION_NAME, $data);

        return [
            'post_id'  => $post_id,
            'edit_url' => get_edit_post_link($post_id, 'raw'),
        ];
    }
}
