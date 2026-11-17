<?php

namespace Tka\CookieConsent;

class Plugin
{
    private static $instance = null;
    private $admin_settings = null;
    private $html_blocker = null;

    /**
     * Singleton instance access.
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->admin_settings = new AdminSettings();
    }

    /**
     * Run actions and hooks.
     */
    public function run()
    {
        // Initialize Licensing
        \Tka\CookieConsent\Licensing\Licensing::init();

        // Register Admin Settings page
        if (is_admin()) {
            $this->admin_settings->register();
            add_action('wp_ajax_tka_scan_scripts', [$this, 'ajax_scan_scripts']);
            add_action('wp_ajax_tka_create_policy_page', [$this, 'ajax_create_policy_page']);
        }

        // If license is not active, do not load other features
        if (!\Tka\CookieConsent\Licensing\Licensing::isActive()) {
            return;
        }

        // Register Cookie Policy shortcodes
        \Tka\CookieConsent\Policy\PolicyGenerator::init();

        // Initialize Zero-Code HTML Output Buffer Blocker
        $enable_html_blocker = $this->admin_settings->get_option('enable_html_blocker', '1') === '1';
        $enable_iframe_blocker = $this->admin_settings->get_option('enable_iframe_blocker', '1') === '1';
        $cache_compatible = $this->admin_settings->get_option('cache_compatible', '1') === '1';
        $gtm_advanced_mode = $this->admin_settings->get_option('gtm_advanced_mode', '0') === '1';

        $custom_signatures = [
            'statistics'  => array_filter(array_map('trim', explode(',', $this->admin_settings->get_option('blocked_statistics', '')))),
            'marketing'   => array_filter(array_map('trim', explode(',', $this->admin_settings->get_option('blocked_marketing', '')))),
            'preferences' => array_filter(array_map('trim', explode(',', $this->admin_settings->get_option('blocked_preferences', '')))),
        ];

        $this->html_blocker = new \Tka\CookieConsent\Blocker\HtmlBlocker(
            $enable_html_blocker,
            $enable_iframe_blocker,
            $custom_signatures,
            $cache_compatible,
            $gtm_advanced_mode
        );
        $this->html_blocker->init();

        // Inject Google Consent Mode v2 defaults early in <head>
        if ($this->admin_settings->get_option('enable_consent_mode', '1') === '1') {
            add_action('wp_head', [$this, 'inject_google_consent_mode_defaults'], 1);
        }

        // Script tag interceptor to block cookies before consent (additional fallback)
        add_filter('script_loader_tag', [$this, 'block_scripts'], 999, 3);

        // Enqueue frontend scripts & styles
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);

        // Render banner HTML in wp_footer
        add_action('wp_footer', [$this, 'render_consent_banner']);

        // Inject custom script blocks into header
        add_action('wp_head', [$this, 'inject_custom_scripts']);
    }

    /**
     * Enqueue CSS and JavaScript assets on the frontend.
     */
    public function enqueue_assets()
    {
        if (is_admin()) {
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
            true // Load in footer
        );

        // Localize options for Javascript
        $btn_customize = __($this->admin_settings->get_option('btn_customize', 'Cookie Preferences'), 'tka-cookie-consent');
        wp_localize_script('tka-cookie-consent-banner', 'tkaConsentSettings', [
            'ajaxUrl'           => admin_url('admin-ajax.php'),
            'categories'        => ['functional', 'statistics', 'marketing', 'preferences'],
            'enableConsentMode' => ($this->admin_settings->get_option('enable_consent_mode', '1') === '1'),
            'consentVersion'    => (string) $this->admin_settings->get_option('consent_version', '1'),
            'cookiesByCategory' => \Tka\CookieConsent\Services\ServiceRegistry::get_cookies_by_category(),
            'labels'            => [
                'back'      => __('Back', 'tka-cookie-consent'),
                'customize' => $btn_customize,
            ]
        ]);
    }

    /**
     * Rewrite script tags for blocked scripts until consent is given.
     */
    public function block_scripts($tag, $handle, $src)
    {
        if (is_admin()) {
            return $tag;
        }

        // Avoid double rewriting if HtmlBlocker already rewrote it
        if (strpos($tag, 'data-tka-script') !== false || strpos($tag, 'data-consent-category') !== false || strpos($tag, 'data-tka-category') !== false) {
            return $tag;
        }

        // In Advanced Consent Mode, allow GTM container to load
        $gtm_advanced_mode = $this->admin_settings->get_option('gtm_advanced_mode', '0') === '1';
        if ($gtm_advanced_mode && $src && stripos($src, 'googletagmanager.com/gtm.js') !== false) {
            return $tag;
        }

        $custom_signatures = [
            'statistics'  => array_filter(array_map('trim', explode(',', $this->admin_settings->get_option('blocked_statistics', '')))),
            'marketing'   => array_filter(array_map('trim', explode(',', $this->admin_settings->get_option('blocked_marketing', '')))),
            'preferences' => array_filter(array_map('trim', explode(',', $this->admin_settings->get_option('blocked_preferences', '')))),
        ];

        $compiled = \Tka\CookieConsent\Services\ServiceRegistry::get_compiled_signatures($custom_signatures);
        $matched_category = null;

        foreach ($compiled as $category => $signatures) {
            foreach ($signatures as $sig) {
                if (empty($sig)) {
                    continue;
                }
                if (stripos($src, $sig) !== false || stripos($handle, $sig) !== false) {
                    $matched_category = $category;
                    break 2;
                }
            }
        }

        if ($matched_category !== null) {
            $cache_compatible = $this->admin_settings->get_option('cache_compatible', '1') === '1';
            if (!$cache_compatible && function_exists('wp_has_consent') && wp_has_consent($matched_category)) {
                return $tag;
            }

            // Replace src with data-tka-src and data-src (avoid matching data-src)
            if (preg_match('/(?<![a-zA-Z0-9_-])src=["\']([^"\']+)["\']/', $tag, $matches)) {
                $tag = str_replace($matches[0], 'data-tka-src="' . esc_url($matches[1]) . '" data-src="' . esc_url($matches[1]) . '"', $tag);
            }

            // Remove any existing type attribute
            $tag = preg_replace('/type=["\']([^"\']+)["\']/', '', $tag);

            // Set type to text/plain and inject data attributes
            $tag = preg_replace('/<script\b/', '<script type="text/plain" data-tka-category="' . esc_attr($matched_category) . '" data-consent-category="' . esc_attr($matched_category) . '" data-tka-script', $tag);
        }

        return $tag;
    }

    /**
     * Render the Cookie Consent banner in the footer.
     */
    public function render_consent_banner()
    {
        if (is_admin()) {
            return;
        }

        $title = __($this->admin_settings->get_option('banner_title', 'We value your privacy'), 'tka-cookie-consent');
        $text  = __($this->admin_settings->get_option('banner_text', 'We use cookies to enhance your browsing experience, serve personalized ads or content, and analyze our traffic. By clicking "Accept All", you consent to our use of cookies.'), 'tka-cookie-consent');
        $btn_accept = __($this->admin_settings->get_option('btn_accept', 'Accept All'), 'tka-cookie-consent');
        $btn_reject = __($this->admin_settings->get_option('btn_reject', 'Reject All'), 'tka-cookie-consent');
        $btn_customize = __($this->admin_settings->get_option('btn_customize', 'Cookie Preferences'), 'tka-cookie-consent');
        $policy_url = get_privacy_policy_url();
        
        ?>
        <div id="tka-cookie-banner" class="tka-cookie-banner tka-hidden" role="dialog" aria-modal="true" aria-labelledby="tka-cb-title" tabindex="-1">
            <div class="tka-cb-container">
                <div class="tka-cb-content">
                    <h3 id="tka-cb-title"><?php echo esc_html($title); ?></h3>
                    <p class="tka-cb-text">
                        <?php echo wp_kses_post($text); ?>
                        <?php if ($policy_url && stripos($text, '<a ') === false && stripos($text, 'href=') === false) : ?>
                            <a href="<?php echo esc_url($policy_url); ?>" class="tka-cb-policy-link" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Read our Privacy Policy', 'tka-cookie-consent'); ?></a>
                        <?php endif; ?>
                    </p>

                    <!-- Collapsible Preferences Checklist -->
                    <div id="tka-cb-preferences" class="tka-cb-preferences tka-hidden">
                        <div class="tka-cb-preference-item">
                            <label>
                                <input type="checkbox" id="tka-consent-functional" checked disabled />
                                <strong><?php esc_html_e('Strictly Necessary', 'tka-cookie-consent'); ?></strong>
                                <span class="tka-cb-preference-desc"><?php esc_html_e('Required for the site to function properly.', 'tka-cookie-consent'); ?></span>
                            </label>
                        </div>
                        <div class="tka-cb-preference-item">
                            <label>
                                <input type="checkbox" id="tka-consent-preferences" />
                                <strong><?php esc_html_e('Preferences', 'tka-cookie-consent'); ?></strong>
                                <span class="tka-cb-preference-desc"><?php esc_html_e('Remember your preferences and settings.', 'tka-cookie-consent'); ?></span>
                            </label>
                        </div>
                        <div class="tka-cb-preference-item">
                            <label>
                                <input type="checkbox" id="tka-consent-statistics" />
                                <strong><?php esc_html_e('Statistics', 'tka-cookie-consent'); ?></strong>
                                <span class="tka-cb-preference-desc"><?php esc_html_e('Help us understand how you interact with our site.', 'tka-cookie-consent'); ?></span>
                            </label>
                        </div>
                        <div class="tka-cb-preference-item">
                            <label>
                                <input type="checkbox" id="tka-consent-marketing" />
                                <strong><?php esc_html_e('Marketing', 'tka-cookie-consent'); ?></strong>
                                <span class="tka-cb-preference-desc"><?php esc_html_e('Used to deliver personalized ads and content.', 'tka-cookie-consent'); ?></span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="tka-cb-actions">
                    <button type="button" id="tka-cb-btn-accept" class="tka-cb-btn tka-cb-btn-primary"><?php echo esc_html($btn_accept); ?></button>
                    <?php if (!empty($btn_reject)) : ?>
                        <button type="button" id="tka-cb-btn-reject" class="tka-cb-btn tka-cb-btn-secondary"><?php echo esc_html($btn_reject); ?></button>
                    <?php endif; ?>
                    <button type="button" id="tka-cb-btn-customize" class="tka-cb-btn tka-cb-btn-link" aria-expanded="false" aria-controls="tka-cb-preferences"><?php echo esc_html($btn_customize); ?></button>
                    <button type="button" id="tka-cb-btn-save" class="tka-cb-btn tka-cb-btn-primary tka-hidden"><?php esc_html_e('Save Preferences', 'tka-cookie-consent'); ?></button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * AJAX handler to scan frontend scripts and suggest blocking rules.
     */
    public function ajax_scan_scripts()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized', 'tka-cookie-consent')], 403);
        }

        check_ajax_referer('tka_scan_scripts_nonce', 'nonce');

        $is_local = \Tka\CookieConsent\Licensing\Licensing::isLocalEnvironment()
            || (function_exists('wp_get_environment_type') && wp_get_environment_type() === 'local');

        $home_url  = home_url('/');
        $home_host = parse_url($home_url, PHP_URL_HOST);

        $urls_to_scan = [$home_url];
        $extra_urls_raw = isset($_POST['urls']) ? sanitize_textarea_field(wp_unslash($_POST['urls'])) : '';
        if (!empty($extra_urls_raw)) {
            $lines = preg_split('/\r\n|\r|\n/', $extra_urls_raw);
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) {
                    continue;
                }
                if (strpos($line, 'http://') !== 0 && strpos($line, 'https://') !== 0) {
                    $line = home_url('/' . ltrim($line, '/'));
                }
                if (parse_url($line, PHP_URL_HOST) === $home_host) {
                    $urls_to_scan[] = esc_url_raw($line);
                }
            }
        }
        $urls_to_scan = array_values(array_unique(array_slice($urls_to_scan, 0, 10)));

        $custom_signatures = [
            'statistics'  => array_filter(array_map('trim', explode(',', $this->admin_settings->get_option('blocked_statistics', '')))),
            'marketing'   => array_filter(array_map('trim', explode(',', $this->admin_settings->get_option('blocked_marketing', '')))),
            'preferences' => array_filter(array_map('trim', explode(',', $this->admin_settings->get_option('blocked_preferences', '')))),
        ];

        $current_sigs = array_merge(
            $custom_signatures['statistics'],
            $custom_signatures['marketing'],
            $custom_signatures['preferences']
        );
        $compiled_sigs = \Tka\CookieConsent\Services\ServiceRegistry::get_compiled_signatures($custom_signatures);

        $scripts = [];
        $seen_keys = [];
        $detected_service_keys = [];
        $gtm_ids = [];
        $scan_errors = [];

        foreach ($urls_to_scan as $scan_url) {
            $response = wp_remote_get($scan_url, [
                'sslverify' => !$is_local,
                'timeout'   => 15,
            ]);

            if (is_wp_error($response)) {
                $scan_errors[] = $scan_url . ': ' . $response->get_error_message();
                continue;
            }

            $html = wp_remote_retrieve_body($response);
            if (empty($html)) {
                continue;
            }

            $dom = new \DOMDocument();
            libxml_use_internal_errors(true);
            $dom->loadHTML($html);
            libxml_clear_errors();

            // 1. Scan <script> tags
            foreach ($dom->getElementsByTagName('script') as $element) {
                $src = $element->getAttribute('src');
                $inline = $element->nodeValue;

                if (empty($src) && empty(trim($inline))) {
                    continue;
                }

                if ($src && (strpos($src, 'tka-cookie-consent') !== false || strpos($src, 'wp-includes/js/admin-bar') !== false)) {
                    continue;
                }

                $content = $src ? $src : $inline;
                if (preg_match_all('/\b(GTM-[A-Z0-9]{4,})\b/i', $content, $gtm_matches)) {
                    foreach ($gtm_matches[1] as $found_gtm_id) {
                        $gtm_ids[] = strtoupper($found_gtm_id);
                    }
                }
                $dedup_key = 'script:' . ($src ? $src : md5($inline));
                if (isset($seen_keys[$dedup_key])) {
                    continue;
                }
                $seen_keys[$dedup_key] = true;

                $type = $src ? 'external' : 'inline';
                $service = \Tka\CookieConsent\Services\ServiceRegistry::match_service($content);
                if ($service) {
                    $detected_service_keys[] = $service['key'];
                }

                $display_name = $service
                    ? $service['name']
                    : ($src ? basename((string) parse_url($src, PHP_URL_PATH)) : __('Inline Script', 'tka-cookie-consent'));

                $suggested_category = $service ? $service['category'] : 'uncategorized';
                $is_blocked = false;

                if ($suggested_category === 'uncategorized') {
                    foreach ($compiled_sigs as $category => $sigs) {
                        foreach ($sigs as $sig) {
                            if (!empty($sig) && stripos($content, $sig) !== false) {
                                $suggested_category = $category;
                                break 2;
                            }
                        }
                    }
                }

                foreach ($current_sigs as $sig) {
                    if (!empty($sig) && stripos($content, $sig) !== false) {
                        $is_blocked = true;
                        break;
                    }
                }
                if ($service && $this->admin_settings->get_option('enable_html_blocker', '1') === '1') {
                    $is_blocked = true;
                }

                $preview = '';
                if (!$src) {
                    $lines = array_filter(array_map('trim', explode("\n", $inline)));
                    $preview = implode("\n", array_slice($lines, 0, 3));
                    if (count($lines) > 3) {
                        $preview .= "\n...";
                    }
                }

                $scripts[] = [
                    'type'               => $type,
                    'src'                => $src,
                    'name'               => $display_name,
                    'preview'            => $preview,
                    'suggested_category' => $suggested_category,
                    'is_blocked'         => $is_blocked,
                    'full_content'       => $content,
                ];
            }

            // 2. Scan <iframe> embeds
            foreach ($dom->getElementsByTagName('iframe') as $element) {
                $src = $element->getAttribute('src');
                if (empty($src) || $src === 'about:blank') {
                    continue;
                }

                $dedup_key = 'iframe:' . $src;
                if (isset($seen_keys[$dedup_key])) {
                    continue;
                }
                $seen_keys[$dedup_key] = true;

                $service = \Tka\CookieConsent\Services\ServiceRegistry::match_service($src);
                if ($service) {
                    $detected_service_keys[] = $service['key'];
                }

                $service_name = $service ? $service['name'] : __('External Embed', 'tka-cookie-consent');
                $suggested_category = $service ? $service['category'] : 'marketing';

                $is_blocked = false;
                foreach ($current_sigs as $sig) {
                    if (!empty($sig) && stripos($src, $sig) !== false) {
                        $is_blocked = true;
                        break;
                    }
                }
                if ($this->admin_settings->get_option('enable_iframe_blocker', '1') === '1' && $service) {
                    $is_blocked = true;
                }

                $scripts[] = [
                    'type'               => 'iframe',
                    'src'                => $src,
                    'name'               => $service_name,
                    'preview'            => '',
                    'suggested_category' => $suggested_category,
                    'is_blocked'         => $is_blocked,
                    'full_content'       => $src,
                ];
            }
        }

        if (empty($scripts) && !empty($scan_errors)) {
            wp_send_json_error(['message' => implode('; ', $scan_errors)], 500);
        }

        // Inspect any discovered Google Tag Manager containers for embedded services
        $gtm_ids = array_values(array_unique($gtm_ids));
        $all_services = \Tka\CookieConsent\Services\ServiceRegistry::get_services();
        $gtm_blocked = $this->admin_settings->get_option('enable_html_blocker', '1') === '1'
            && $this->admin_settings->get_option('gtm_advanced_mode', '0') !== '1';

        foreach ($gtm_ids as $gtm_id) {
            $gtm_services = \Tka\CookieConsent\Services\ServiceRegistry::inspect_gtm_container($gtm_id);
            foreach ($gtm_services as $service_key) {
                $detected_service_keys[] = $service_key;
                if (!isset($all_services[$service_key])) {
                    continue;
                }
                $svc = $all_services[$service_key];
                $scripts[] = [
                    'type'               => 'gtm',
                    'src'                => 'https://www.googletagmanager.com/gtm.js?id=' . $gtm_id,
                    'name'               => sprintf('%s (via %s)', $svc['name'], $gtm_id),
                    'preview'            => '',
                    'suggested_category' => $svc['category'],
                    'is_blocked'         => $gtm_blocked,
                    'full_content'       => $gtm_id,
                ];
            }
        }

        $detected_service_keys = array_values(array_unique($detected_service_keys));
        \Tka\CookieConsent\Policy\PolicyGenerator::save_detected_services($detected_service_keys);

        wp_send_json_success([
            'scripts'                 => $scripts,
            'detected_services_count' => count($detected_service_keys),
        ]);
    }

    /**
     * AJAX handler to create a draft Cookie Policy page with [tka_cookie_policy].
     */
    public function ajax_create_policy_page()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized', 'tka-cookie-consent')], 403);
        }

        check_ajax_referer('tka_create_policy_page_nonce', 'nonce');

        $result = \Tka\CookieConsent\Policy\PolicyGenerator::create_policy_page();
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()], 500);
        }

        wp_send_json_success($result);
    }

    /**
     * Inject Google Consent Mode v2 default configuration in <head>.
     */
    public function inject_google_consent_mode_defaults()
    {
        if (is_admin()) {
            return;
        }
        ?>
        <script id="tka-consent-mode-init">
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}

            (function() {
                function getCookie(name) {
                    var match = document.cookie.match(new RegExp('(^|; )' + name + '=([^;]+)'));
                    return match ? match[2] : null;
                }

                var hasMarketing = getCookie('wp_consent_marketing') === 'allow';
                var hasStats = getCookie('wp_consent_statistics') === 'allow';
                var hasPrefs = getCookie('wp_consent_preferences') === 'allow';

                gtag('consent', 'default', {
                    'ad_storage': hasMarketing ? 'granted' : 'denied',
                    'ad_user_data': hasMarketing ? 'granted' : 'denied',
                    'ad_personalization': hasMarketing ? 'granted' : 'denied',
                    'analytics_storage': hasStats ? 'granted' : 'denied',
                    'personalization_storage': hasPrefs ? 'granted' : 'denied',
                    'functionality_storage': 'granted',
                    'security_storage': 'granted',
                    'wait_for_update': 500
                });

                dataLayer.push({'event': 'tka_consent_default_ready'});
            })();
        </script>
        <?php
    }

    /**
     * Inject custom scripts from settings into the site head.
     */
    public function inject_custom_scripts()
    {
        if (is_admin()) {
            return;
        }

        $categories = ['statistics', 'marketing', 'preferences'];
        $cache_compatible = $this->admin_settings->get_option('cache_compatible', '1') === '1';

        foreach ($categories as $cat) {
            $script_block = $this->admin_settings->get_option('scripts_' . $cat, '');
            if (empty($script_block)) {
                continue;
            }

            // Only skip blocking server-side if page-cache compatibility mode is disabled
            if (!$cache_compatible && function_exists('wp_has_consent') && wp_has_consent($cat)) {
                echo $script_block . "\n";
            } else {
                // Rewrite script tags to type="text/plain" and data-src
                echo $this->block_html_scripts($script_block, $cat) . "\n";
            }
        }
    }

    /**
     * Helper to rewrite raw script tags to block them client-side.
     */
    private function block_html_scripts($html, $category)
    {
        if (empty($html)) {
            return '';
        }

        // Convert <script ... src="..."> to <script ... type="text/plain" data-consent-category="..." data-src="...">
        return preg_replace_callback('/<script\b([^>]*)>/i', function($matches) use ($category) {
            $attrs = $matches[1];

            // If it has src="..." or src='...', replace with data-src (avoid matching data-src)
            if (preg_match('/(?<![a-zA-Z0-9_-])src=["\']([^"\']+)["\']/', $attrs, $src_match)) {
                $attrs = str_replace($src_match[0], 'data-tka-src="' . esc_url($src_match[1]) . '" data-src="' . esc_url($src_match[1]) . '"', $attrs);
            }

            // Remove any existing type attribute
            $attrs = preg_replace('/type=["\']([^"\']+)["\']/', '', $attrs);

            // Set type to text/plain and inject the data attribute
            return '<script type="text/plain" data-tka-category="' . esc_attr($category) . '" data-consent-category="' . esc_attr($category) . '" data-tka-script' . $attrs . '>';
        }, $html);
    }
}
