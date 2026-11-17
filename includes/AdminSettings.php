<?php

namespace Tka\CookieConsent;

class AdminSettings
{
    private $option_name = 'tka_cookie_consent_options';

    /**
     * Initialize Settings hooks.
     */
    public function register()
    {
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }

    /**
     * Add Settings page to menu.
     */
    public function add_settings_page()
    {
        add_options_page(
            __('Cookie Consent Settings', 'tka-cookie-consent'),
            __('Cookie Consent', 'tka-cookie-consent'),
            'manage_options',
            'tka-cookie-consent',
            [$this, 'render_settings_page']
        );
    }

    /**
     * Get saved option or default value.
     */
    public function get_option($key, $default = '')
    {
        $options = get_option($this->option_name, []);
        return isset($options[$key]) ? $options[$key] : $default;
    }

    /**
     * Register settings, sections, and fields.
     */
    public function register_settings()
    {
        register_setting($this->option_name, $this->option_name, [
            'sanitize_callback' => [$this, 'sanitize_options']
        ]);

        // Enterprise Automation & Consent Mode v2 section
        add_settings_section(
            'tka_cookie_consent_enterprise',
            __('Enterprise Automation & Consent Mode v2', 'tka-cookie-consent'),
            [$this, 'render_enterprise_section_intro'],
            'tka-cookie-consent'
        );

        add_settings_field(
            'enable_html_blocker',
            __('Zero-Code Automatic Blocker', 'tka-cookie-consent'),
            [$this, 'render_checkbox_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_enterprise',
            [
                'key'         => 'enable_html_blocker',
                'default'     => '1',
                'label'       => __('Enable full-page HTML output buffer blocking (Zero theme code changes needed)', 'tka-cookie-consent'),
                'description' => __('Automatically captures, rewrites, and defers tracking scripts and third-party embeds in the rendered HTML output without requiring manual template code wrapping.', 'tka-cookie-consent')
            ]
        );

        add_settings_field(
            'enable_consent_mode',
            __('Google Consent Mode v2', 'tka-cookie-consent'),
            [$this, 'render_checkbox_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_enterprise',
            [
                'key'         => 'enable_consent_mode',
                'default'     => '1',
                'label'       => __('Enable Google Consent Mode v2 & dataLayer events', 'tka-cookie-consent'),
                'description' => __('Declares default denied status for ad_storage, ad_user_data, ad_personalization, and analytics_storage early in &lt;head&gt;, and dispatches gtag("consent", "update") and dataLayer events upon user choice.', 'tka-cookie-consent')
            ]
        );

        add_settings_field(
            'enable_iframe_blocker',
            __('Third-Party Iframe Blocker', 'tka-cookie-consent'),
            [$this, 'render_checkbox_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_enterprise',
            [
                'key'         => 'enable_iframe_blocker',
                'default'     => '1',
                'label'       => __('Block YouTube, Vimeo, Google Maps, and external iframes with visual unlock overlay', 'tka-cookie-consent'),
                'description' => __('Prevents external services from setting third-party cookies or receiving visitor IP addresses until the visitor allows the category or unlocks the embed directly.', 'tka-cookie-consent')
            ]
        );

        add_settings_field(
            'cache_compatible',
            __('Page Cache Compatibility', 'tka-cookie-consent'),
            [$this, 'render_checkbox_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_enterprise',
            [
                'key'         => 'cache_compatible',
                'default'     => '1',
                'label'       => __('Always block scripts in server-rendered HTML and unlock client-side (Recommended)', 'tka-cookie-consent'),
                'description' => __('Prevents full-page caches (WP Rocket, Cloudflare, Nginx, Varnish) from serving unblocked tracking scripts to visitors who have not consented.', 'tka-cookie-consent')
            ]
        );

        add_settings_field(
            'gtm_advanced_mode',
            __('GTM Advanced Consent Mode', 'tka-cookie-consent'),
            [$this, 'render_checkbox_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_enterprise',
            [
                'key'         => 'gtm_advanced_mode',
                'default'     => '0',
                'label'       => __('Allow Google Tag Manager (gtm.js) to load before consent using Google Consent Mode v2 signals', 'tka-cookie-consent'),
                'description' => __('Leave unchecked for strict Basic Consent Mode (blocks GTM until Statistics consent). Check only if your GTM container is configured to respect Google Consent Mode v2.', 'tka-cookie-consent')
            ]
        );

        add_settings_field(
            'service_catalog_table',
            __('Supported Enterprise Services', 'tka-cookie-consent'),
            [$this, 'render_service_catalog'],
            'tka-cookie-consent',
            'tka_cookie_consent_enterprise'
        );

        // General settings section
        add_settings_section(
            'tka_cookie_consent_general',
            __('General Banner Settings', 'tka-cookie-consent'),
            null,
            'tka-cookie-consent'
        );

        add_settings_field(
            'banner_title',
            __('Banner Title', 'tka-cookie-consent'),
            [$this, 'render_text_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_general',
            ['key' => 'banner_title', 'default' => __('We value your privacy', 'tka-cookie-consent')]
        );

        add_settings_field(
            'banner_text',
            __('Banner Text', 'tka-cookie-consent'),
            [$this, 'render_textarea_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_general',
            [
                'key' => 'banner_text',
                'default' => __('We use cookies to enhance your browsing experience, serve personalized ads or content, and analyze our traffic. By clicking "Accept All", you consent to our use of cookies.', 'tka-cookie-consent')
            ]
        );

        add_settings_field(
            'btn_accept',
            __('Accept Button Label', 'tka-cookie-consent'),
            [$this, 'render_text_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_general',
            ['key' => 'btn_accept', 'default' => __('Accept All', 'tka-cookie-consent')]
        );

        add_settings_field(
            'btn_reject',
            __('Reject Button Label', 'tka-cookie-consent'),
            [$this, 'render_text_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_general',
            ['key' => 'btn_reject', 'default' => __('Reject All', 'tka-cookie-consent')]
        );

        add_settings_field(
            'btn_customize',
            __('Cookie Preferences Button Label', 'tka-cookie-consent'),
            [$this, 'render_text_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_general',
            ['key' => 'btn_customize', 'default' => __('Cookie Preferences', 'tka-cookie-consent')]
        );

        add_settings_field(
            'consent_version',
            __('Consent Policy Version', 'tka-cookie-consent'),
            [$this, 'render_text_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_general',
            [
                'key'         => 'consent_version',
                'default'     => '1',
                'description' => __('Increment this value (e.g., 1 to 2) to re-prompt returning visitors after adding new services or updating your cookie policy.', 'tka-cookie-consent'),
            ]
        );

        // Advanced / Cookie blocking settings section
        add_settings_section(
            'tka_cookie_consent_blocking',
            __('Additional Custom Blocking Rules', 'tka-cookie-consent'),
            [$this, 'render_blocking_section_intro'],
            'tka-cookie-consent'
        );

        add_settings_field(
            'blocked_statistics',
            __('Statistics Scripts', 'tka-cookie-consent'),
            [$this, 'render_textarea_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_blocking',
            [
                'key' => 'blocked_statistics',
                'default' => '',
                'rows' => 2,
                'description' => __('Optional comma-separated script handles or URL keywords to block until Statistics consent is granted.', 'tka-cookie-consent')
            ]
        );

        add_settings_field(
            'blocked_marketing',
            __('Marketing Scripts', 'tka-cookie-consent'),
            [$this, 'render_textarea_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_blocking',
            [
                'key' => 'blocked_marketing',
                'default' => '',
                'rows' => 2,
                'description' => __('Optional comma-separated script handles or URL keywords to block until Marketing consent is granted.', 'tka-cookie-consent')
            ]
        );

        add_settings_field(
            'blocked_preferences',
            __('Preferences Scripts', 'tka-cookie-consent'),
            [$this, 'render_textarea_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_blocking',
            [
                'key' => 'blocked_preferences',
                'default' => '',
                'rows' => 2,
                'description' => __('Optional comma-separated script handles or URL keywords to block until Preferences consent is granted.', 'tka-cookie-consent')
            ]
        );

        // Custom Script Injection Blocks section
        add_settings_section(
            'tka_cookie_consent_scripts',
            __('Custom Script Injection Blocks', 'tka-cookie-consent'),
            null,
            'tka-cookie-consent'
        );

        add_settings_field(
            'scripts_statistics',
            __('Statistics Scripts Code', 'tka-cookie-consent'),
            [$this, 'render_textarea_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_scripts',
            [
                'key' => 'scripts_statistics',
                'default' => '',
                'description' => __('Pasted script tags (including `<script>`) to run when Statistics consent is granted (e.g. Google Analytics or Hotjar).', 'tka-cookie-consent')
            ]
        );

        add_settings_field(
            'scripts_marketing',
            __('Marketing Scripts Code', 'tka-cookie-consent'),
            [$this, 'render_textarea_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_scripts',
            [
                'key' => 'scripts_marketing',
                'default' => '',
                'description' => __('Pasted script tags (including `<script>`) to run when Marketing consent is granted (e.g. Facebook Pixel).', 'tka-cookie-consent')
            ]
        );

        add_settings_field(
            'scripts_preferences',
            __('Preferences Scripts Code', 'tka-cookie-consent'),
            [$this, 'render_textarea_field'],
            'tka-cookie-consent',
            'tka_cookie_consent_scripts',
            [
                'key' => 'scripts_preferences',
                'default' => '',
                'description' => __('Pasted script tags (including `<script>`) to run when Preferences consent is granted.', 'tka-cookie-consent')
            ]
        );
    }

    /**
     * Sanitize submitted options.
     */
    public function sanitize_options($input)
    {
        $sanitized = [];
        if (isset($input['banner_title'])) {
            $sanitized['banner_title'] = sanitize_text_field($input['banner_title']);
        }
        if (isset($input['banner_text'])) {
            $sanitized['banner_text'] = wp_kses_post($input['banner_text']);
        }
        if (isset($input['btn_accept'])) {
            $sanitized['btn_accept'] = sanitize_text_field($input['btn_accept']);
        }
        if (isset($input['btn_reject'])) {
            $sanitized['btn_reject'] = sanitize_text_field($input['btn_reject']);
        }
        if (isset($input['btn_customize'])) {
            $sanitized['btn_customize'] = sanitize_text_field($input['btn_customize']);
        }
        if (isset($input['blocked_statistics'])) {
            $sanitized['blocked_statistics'] = sanitize_textarea_field($input['blocked_statistics']);
        }
        if (isset($input['blocked_marketing'])) {
            $sanitized['blocked_marketing'] = sanitize_textarea_field($input['blocked_marketing']);
        }
        if (isset($input['blocked_preferences'])) {
            $sanitized['blocked_preferences'] = sanitize_textarea_field($input['blocked_preferences']);
        }

        $sanitized['enable_html_blocker'] = !empty($input['enable_html_blocker']) ? '1' : '0';
        $sanitized['enable_consent_mode'] = !empty($input['enable_consent_mode']) ? '1' : '0';
        $sanitized['enable_iframe_blocker'] = !empty($input['enable_iframe_blocker']) ? '1' : '0';
        $sanitized['cache_compatible'] = !empty($input['cache_compatible']) ? '1' : '0';
        $sanitized['gtm_advanced_mode'] = !empty($input['gtm_advanced_mode']) ? '1' : '0';
        $sanitized['consent_version'] = !empty($input['consent_version']) ? sanitize_text_field($input['consent_version']) : '1';

        if (current_user_can('unfiltered_html')) {
            $sanitized['scripts_statistics'] = $input['scripts_statistics'] ?? '';
            $sanitized['scripts_marketing'] = $input['scripts_marketing'] ?? '';
            $sanitized['scripts_preferences'] = $input['scripts_preferences'] ?? '';
        } else {
            $allowed_html = [
                'script' => [
                    'id'                    => true,
                    'src'                   => true,
                    'type'                  => true,
                    'async'                 => true,
                    'defer'                 => true,
                    'crossorigin'           => true,
                    'data-src'              => true,
                    'data-tka-src'          => true,
                    'data-tka-category'     => true,
                    'data-consent-category' => true,
                ]
            ];
            $sanitized['scripts_statistics'] = wp_kses($input['scripts_statistics'] ?? '', $allowed_html);
            $sanitized['scripts_marketing'] = wp_kses($input['scripts_marketing'] ?? '', $allowed_html);
            $sanitized['scripts_preferences'] = wp_kses($input['scripts_preferences'] ?? '', $allowed_html);
        }

        return $sanitized;
    }

    /**
     * Render blocking section description.
     */
    public function render_blocking_section_intro()
    {
        echo '<p class="description">' . esc_html__('All services in the built-in catalog are already blocked automatically. Add extra domain keywords or script handles below only for custom/unlisted scripts.', 'tka-cookie-consent') . '</p>';
    }

    /**
     * Render enterprise section description.
     */
    public function render_enterprise_section_intro()
    {
        echo '<p class="description">' . esc_html__('Configure automatic script blocking, Google Consent Mode v2, and third-party iframe overlays without needing to modify your theme templates.', 'tka-cookie-consent') . '</p>';
    }

    /**
     * Render a checkbox field.
     */
    public function render_checkbox_field($args)
    {
        $value = $this->get_option($args['key'], $args['default']);
        $checked = checked('1', $value, false);
        printf(
            '<label><input type="checkbox" name="%s[%s]" value="1" %s /> %s</label>',
            esc_attr($this->option_name),
            esc_attr($args['key']),
            $checked,
            esc_html($args['label'])
        );
        if (isset($args['description'])) {
            echo '<p class="description" style="margin-top: 4px;">' . wp_kses_post($args['description']) . '</p>';
        }
    }

    /**
     * Render service catalog table inside a collapsible details toggle.
     */
    public function render_service_catalog()
    {
        $services = \Tka\CookieConsent\Services\ServiceRegistry::get_services();
        ?>
        <details style="max-width: 900px;">
            <summary style="cursor: pointer; font-weight: 600; padding: 6px 0; color: #2271b1;">
                <?php
                printf(
                    /* translators: %d: number of built-in services */
                    esc_html__('View %d Built-in Services (Automatically Blocked)', 'tka-cookie-consent'),
                    count($services)
                );
                ?>
            </summary>
            <div style="margin-top: 8px; overflow-x: auto; background: #fff; border: 1px solid #c3c4c7; box-shadow: 0 1px 1px rgba(0,0,0,.04); border-radius: 4px;">
                <table class="wp-list-table widefat striped" style="border: 0; box-shadow: none;">
                    <thead>
                        <tr>
                            <th style="width: 25%; font-weight: 600;"><?php esc_html_e('Service / Tool', 'tka-cookie-consent'); ?></th>
                            <th style="width: 15%; font-weight: 600;"><?php esc_html_e('Type', 'tka-cookie-consent'); ?></th>
                            <th style="width: 20%; font-weight: 600;"><?php esc_html_e('Consent Category', 'tka-cookie-consent'); ?></th>
                            <th style="font-weight: 600;"><?php esc_html_e('Detection Signatures', 'tka-cookie-consent'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $service): 
                            $cat_colors = [
                                'statistics'  => '#2271b1',
                                'marketing'   => '#d63638',
                                'preferences' => '#8c5e00',
                            ];
                            $cat_color = $cat_colors[$service['category']] ?? '#50575e';
                        ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html($service['name']); ?></strong>
                                    <div class="description" style="font-size: 11px;"><?php echo esc_html(__($service['description'], 'tka-cookie-consent')); ?></div>
                                </td>
                                <td>
                                    <span class="badge" style="background: #f0f0f1; border: 1px solid #dcdcde; border-radius: 3px; padding: 2px 6px; font-size: 11px; text-transform: uppercase;">
                                        <?php echo esc_html($service['type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 12px; background: <?php echo esc_attr($cat_color); ?>15; color: <?php echo esc_attr($cat_color); ?>; font-weight: 600; font-size: 12px;">
                                        <?php echo esc_html(ucfirst($service['category'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <code style="font-size: 11px;"><?php echo esc_html(implode(', ', $service['signatures'])); ?></code>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
        <?php
    }

    /**
     * Render a standard text input field.
     */
    public function render_text_field($args)
    {
        $value = $this->get_option($args['key'], $args['default']);
        printf(
            '<input type="text" class="regular-text" name="%s[%s]" value="%s" />',
            esc_attr($this->option_name),
            esc_attr($args['key']),
            esc_attr($value)
        );
        if (isset($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }

    /**
     * Render a textarea field.
     */
    public function render_textarea_field($args)
    {
        $value = $this->get_option($args['key'], $args['default']);
        $rows = isset($args['rows']) ? (int) $args['rows'] : 5;
        printf(
            '<textarea class="large-text" rows="%d" name="%s[%s]">%s</textarea>',
            $rows,
            esc_attr($this->option_name),
            esc_attr($args['key']),
            esc_textarea($value)
        );
        if (isset($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }

    /**
     * Enqueue CSS & JS for admin page.
     */
    public function enqueue_admin_assets($hook)
    {
        if ($hook !== 'settings_page_tka-cookie-consent') {
            return;
        }

        wp_enqueue_script(
            'tka-cookie-consent-admin',
            TKA_COOKIE_CONSENT_URL . 'assets/js/admin.js',
            ['jquery'],
            TKA_COOKIE_CONSENT_VERSION,
            true
        );

        wp_localize_script('tka-cookie-consent-admin', 'tkaConsentAdmin', [
            'ajaxUrl'           => admin_url('admin-ajax.php'),
            'nonce'             => wp_create_nonce('tka_scan_scripts_nonce'),
            'createPolicyNonce' => wp_create_nonce('tka_create_policy_page_nonce'),
            'labels'  => [
                'type' => __('Type', 'tka-cookie-consent'),
                'script' => __('Script / Handle', 'tka-cookie-consent'),
                'suggestedCategory' => __('Suggested Category', 'tka-cookie-consent'),
                'status' => __('Status', 'tka-cookie-consent'),
                'actions' => __('Actions', 'tka-cookie-consent'),
                'blocked' => __('Blocked', 'tka-cookie-consent'),
                'allowed' => __('Not Blocked', 'tka-cookie-consent'),
                'blockAs' => __('Block as %s', 'tka-cookie-consent'),
                'alreadyBlocked' => __('Already Blocked', 'tka-cookie-consent'),
                'noScripts' => __('No scripts detected on the scanned pages.', 'tka-cookie-consent'),
                'scanning' => __('Scanning site pages...', 'tka-cookie-consent'),
                'scanFailed' => __('Scan failed: %s', 'tka-cookie-consent'),
                'unknownError' => __('Unknown error', 'tka-cookie-consent'),
                'external' => __('External', 'tka-cookie-consent'),
                'inline' => __('Inline', 'tka-cookie-consent'),
                'inlineScript' => __('Inline Script', 'tka-cookie-consent'),
                'noSignature' => __('No signature detected', 'tka-cookie-consent'),
                'policyUpdated' => __('Cookie Policy declaration updated with %d detected service(s).', 'tka-cookie-consent'),
                'creatingPage' => __('Creating draft page...', 'tka-cookie-consent'),
                'pageCreated' => __('Draft Cookie Policy page created.', 'tka-cookie-consent'),
                'editPage' => __('Edit Draft Page', 'tka-cookie-consent'),
                'saveReminder' => __('Added to custom rules — click "Save Changes" on the Blocking & Consent Mode tab to apply.', 'tka-cookie-consent'),
            ]
        ]);
    }

    /**
     * Render specific registered settings sections inside a tab panel.
     */
    private function render_sections(array $section_ids)
    {
        global $wp_settings_sections, $wp_settings_fields;

        $page = 'tka-cookie-consent';
        if (!isset($wp_settings_sections[$page])) {
            return;
        }

        foreach ($section_ids as $section_id) {
            if (!isset($wp_settings_sections[$page][$section_id])) {
                continue;
            }
            $section = $wp_settings_sections[$page][$section_id];

            if ($section['title']) {
                echo '<h2>' . esc_html($section['title']) . '</h2>';
            }
            if ($section['callback']) {
                call_user_func($section['callback'], $section);
            }
            if (isset($wp_settings_fields[$page][$section_id])) {
                echo '<table class="form-table" role="presentation">';
                do_settings_fields($page, $section_id);
                echo '</table>';
            }
        }
    }

    /**
     * Render the admin settings page.
     */
    public function render_settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $status = get_option('tka_cookie_consent_license_status', []);
        $message = '';
        $message_type = 'updated';
        $server_url = 'https://plugins.thekitchen.agency';

        $request_method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : '';

        if ($request_method !== 'POST' && !empty($status['license_key']) && !\Tka\CookieConsent\Licensing\Licensing::isLocalEnvironment()) {
            $manager = new \Tka\CookieConsent\Licensing\LicenseManager($server_url, $status['license_key'], 'tka-cookie-consent');
            $result = $manager->verify();

            if (isset($result['success']) && $result['success'] && isset($result['status']) && $result['status'] === 'active') {
                $status['status'] = 'active';
                $status['last_check'] = time();
                $status['grace_active'] = false;
                update_option('tka_cookie_consent_license_status', $status);
                set_transient('tka_cookie_consent_license_check_transient', 'active', 24 * HOUR_IN_SECONDS);
            } else {
                if (isset($result['status']) && $result['status'] !== 'network_error') {
                    $status['status'] = 'suspended';
                    $status['error_message'] = $result['error'] ?? 'Unregistered domain seat.';
                    update_option('tka_cookie_consent_license_status', $status);
                    set_transient('tka_cookie_consent_license_check_transient', 'suspended', 24 * HOUR_IN_SECONDS);
                }
            }
        }

        if ($request_method === 'POST' && isset($_POST['tka_license_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tka_license_nonce'])), 'tka_license_action')) {
            $action = isset($_POST['tka_license_action_type']) ? sanitize_text_field(wp_unslash($_POST['tka_license_action_type'])) : '';
            $license_key = isset($_POST['tka_license_key']) ? sanitize_text_field(wp_unslash($_POST['tka_license_key'])) : '';

            if ($action === 'check_update') {
                $check = \Tka\CookieConsent\Licensing\Licensing::forceCheckUpdate();
                if (!empty($check['has_update'])) {
                    $message = sprintf(__('Update available! Version %s is ready to install.', 'tka-cookie-consent'), $check['new_version']);
                    $message_type = 'updated';
                } elseif (!empty($check['success'])) {
                    $message = sprintf(__('You are running the latest version (%s).', 'tka-cookie-consent'), $check['current_version'] ?? (defined('TKA_COOKIE_CONSENT_VERSION') ? TKA_COOKIE_CONSENT_VERSION : '0.0.0'));
                    $message_type = 'updated';
                } else {
                    $message = $check['error'] ?? __('Failed to check for updates.', 'tka-cookie-consent');
                    $message_type = 'error';
                }
            } elseif ($action === 'activate' && !empty($license_key)) {
                if (\Tka\CookieConsent\Licensing\Licensing::isLicenseKeyFromEnv()) {
                    $message = __('License key is managed via .env.', 'tka-cookie-consent');
                    $message_type = 'error';
                } else {
                    $manager = new \Tka\CookieConsent\Licensing\LicenseManager($server_url, $license_key, 'tka-cookie-consent');
                    $result = $manager->activate();

                    if (isset($result['success']) && $result['success']) {
                        $status = [
                            'license_key' => $license_key,
                            'status' => 'active',
                            'last_check' => time(),
                            'grace_active' => false
                        ];
                        update_option('tka_cookie_consent_license_status', $status);
                        set_transient('tka_cookie_consent_license_check_transient', 'active', 24 * HOUR_IN_SECONDS);
                        $message = __('License activated successfully.', 'tka-cookie-consent');
                        $message_type = 'updated';
                    } else {
                        $message = $result['error'] ?? __('Failed to activate license.', 'tka-cookie-consent');
                        $message_type = 'error';
                    }
                }
            } elseif ($action === 'deactivate') {
                if (\Tka\CookieConsent\Licensing\Licensing::isLicenseKeyFromEnv()) {
                    $message = __('License key is managed via .env.', 'tka-cookie-consent');
                    $message_type = 'error';
                } else {
                    if (!empty($status['license_key'])) {
                        $manager = new \Tka\CookieConsent\Licensing\LicenseManager($server_url, $status['license_key'], 'tka-cookie-consent');
                        $manager->deactivate();
                    }
                    
                    $status = [];
                    update_option('tka_cookie_consent_license_status', $status);
                    delete_transient('tka_cookie_consent_license_check_transient');
                    
                    $message = __('License deactivated locally.', 'tka-cookie-consent');
                    $message_type = 'updated';
                }
            }
        }

        $is_active = \Tka\CookieConsent\Licensing\Licensing::isActive();
        $is_local = \Tka\CookieConsent\Licensing\Licensing::isLocalEnvironment();
        $is_env = \Tka\CookieConsent\Licensing\Licensing::isLicenseKeyFromEnv();
        $is_whitelisted = \Tka\CookieConsent\Licensing\Licensing::isDomainWhitelisted();
        $current_key = \Tka\CookieConsent\Licensing\Licensing::getActiveLicenseKey();
        $error_message = $status['error_message'] ?? '';
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

            <?php if (!empty($message)): ?>
                <div class="notice notice-<?php echo esc_attr($message_type); ?> is-dismissible">
                    <p><?php echo esc_html($message); ?></p>
                </div>
            <?php endif; ?>

            <nav class="nav-tab-wrapper wp-clearfix" id="tka-settings-tabs" aria-label="<?php esc_attr_e('Cookie Consent Settings Tabs', 'tka-cookie-consent'); ?>">
                <?php if ($is_active): ?>
                    <a href="#tab-general" class="nav-tab nav-tab-active" data-tab="tab-general"><?php esc_html_e('Banner & General', 'tka-cookie-consent'); ?></a>
                    <a href="#tab-blocking" class="nav-tab" data-tab="tab-blocking"><?php esc_html_e('Blocking & Consent Mode', 'tka-cookie-consent'); ?></a>
                    <a href="#tab-scripts" class="nav-tab" data-tab="tab-scripts"><?php esc_html_e('Custom Scripts', 'tka-cookie-consent'); ?></a>
                    <a href="#tab-scanner" class="nav-tab" data-tab="tab-scanner"><?php esc_html_e('Scanner & Cookie Policy', 'tka-cookie-consent'); ?></a>
                    <a href="#tab-support" class="nav-tab" data-tab="tab-support"><?php esc_html_e('Support', 'tka-cookie-consent'); ?></a>
                <?php endif; ?>
                <a href="#tab-license" class="nav-tab <?php echo !$is_active ? 'nav-tab-active' : ''; ?>" data-tab="tab-license">
                    <?php esc_html_e('License', 'tka-cookie-consent'); ?>
                    <span style="display:inline-block; width:8px; height:8px; border-radius:50%; margin-left:4px; background:<?php echo ($is_active || $is_whitelisted) ? '#22c55e' : '#f59e0b'; ?>;"></span>
                </a>
            </nav>

            <?php if ($is_active): ?>
            <form action="options.php" method="post">
                <?php settings_fields($this->option_name); ?>

                <div id="tab-general" class="tka-tab-panel" style="margin-top: 16px;">
                    <?php $this->render_sections(['tka_cookie_consent_general']); ?>
                    <?php submit_button(); ?>
                </div>

                <div id="tab-blocking" class="tka-tab-panel" style="display: none; margin-top: 16px;">
                    <?php $this->render_sections(['tka_cookie_consent_enterprise', 'tka_cookie_consent_blocking']); ?>
                    <?php submit_button(); ?>
                </div>

                <div id="tab-scripts" class="tka-tab-panel" style="display: none; margin-top: 16px;">
                    <?php $this->render_sections(['tka_cookie_consent_scripts']); ?>
                    <?php submit_button(); ?>
                </div>
            </form>

            <div id="tab-scanner" class="tka-tab-panel" style="display: none; margin-top: 20px;">
                <div class="card" style="max-width: 900px; padding: 15px; margin-bottom: 20px;">
                    <h2 style="margin-top: 0;"><?php esc_html_e('Auto Cookie Policy Generator', 'tka-cookie-consent'); ?></h2>
                    <p>
                        <?php esc_html_e('Display an automatically generated Cookie Declaration table based on essential WordPress cookies, detected services from your last scan, and configured scripts.', 'tka-cookie-consent'); ?>
                    </p>
                    <p>
                        <strong><?php esc_html_e('Shortcode:', 'tka-cookie-consent'); ?></strong>
                        <code>[tka_cookie_policy]</code>
                    </p>
                    <?php
                    $policy_data = \Tka\CookieConsent\Policy\PolicyGenerator::get_policy_data();
                    $existing_page_id = !empty($policy_data['page_id']) ? (int) $policy_data['page_id'] : 0;
                    $existing_page_valid = $existing_page_id && get_post_status($existing_page_id) && get_post_status($existing_page_id) !== 'trash';
                    if (!empty($policy_data['last_scanned'])) :
                    ?>
                        <p class="description">
                            <?php
                            printf(
                                /* translators: 1: date, 2: count of detected services */
                                esc_html__('Last scanned: %1$s (%2$d known service(s) detected).', 'tka-cookie-consent'),
                                esc_html($policy_data['last_scanned']),
                                count($policy_data['services'] ?? [])
                            );
                            ?>
                        </p>
                    <?php endif; ?>
                    <p style="margin-top: 12px; display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
                        <button type="button" id="tka-create-policy-page-btn" class="button button-secondary">
                            <?php esc_html_e('Create Draft Cookie Policy Page', 'tka-cookie-consent'); ?>
                        </button>
                        <?php if ($existing_page_valid) : ?>
                            <a href="<?php echo esc_url((string) get_edit_post_link($existing_page_id, 'raw')); ?>" class="button button-link">
                                <?php esc_html_e('Edit Existing Policy Page', 'tka-cookie-consent'); ?>
                            </a>
                        <?php endif; ?>
                        <span id="tka-policy-page-status"></span>
                    </p>
                </div>

                <h2><?php esc_html_e('Script Scanner', 'tka-cookie-consent'); ?></h2>
                <p><?php esc_html_e('Scan your website to discover loaded scripts and iframes, add them to custom blocking rules, and update the Cookie Policy declaration.', 'tka-cookie-consent'); ?></p>

                <p>
                    <label for="tka-scan-urls"><strong><?php esc_html_e('Additional Pages to Scan (optional, one path or URL per line)', 'tka-cookie-consent'); ?></strong></label><br />
                    <textarea id="tka-scan-urls" rows="3" class="large-text" style="max-width: 600px; margin-top: 4px;" placeholder="/contact&#10;/shop"></textarea>
                </p>

                <p>
                    <button type="button" id="tka-scan-btn" class="button button-secondary"><?php esc_html_e('Scan Site Pages', 'tka-cookie-consent'); ?></button>
                    <span id="tka-scan-loader" class="spinner" style="float: none; margin: 0 10px; display: none;"></span>
                </p>

                <div id="tka-scan-results" style="margin-top: 20px; max-width: 900px;"></div>
            </div>

            <div id="tab-support" class="tka-tab-panel" style="display: none; margin-top: 20px; max-width: 900px;">
                <div class="card" style="max-width: 900px; padding: 16px 20px; margin-bottom: 16px;">
                    <h2 style="margin-top: 0;"><?php esc_html_e('Shortcodes', 'tka-cookie-consent'); ?></h2>
                    <p><?php esc_html_e('Use the shortcode below on any page or post to render the automatic Cookie Policy declaration table:', 'tka-cookie-consent'); ?></p>
                    <p><code>[tka_cookie_policy]</code> <span class="description"><?php esc_html_e('(Alias: [tka_cookie_table])', 'tka-cookie-consent'); ?></span></p>
                    <p class="description">
                        <?php esc_html_e('Optional attributes:', 'tka-cookie-consent'); ?>
                        <code>show_button="true"</code> <?php esc_html_e('(shows the Manage Cookie Preferences button)', 'tka-cookie-consent'); ?>,
                        <code>show_empty="false"</code> <?php esc_html_e('(hides categories with no detected services)', 'tka-cookie-consent'); ?>.
                    </p>
                </div>

                <div class="card" style="max-width: 900px; padding: 16px 20px; margin-bottom: 16px;">
                    <h2 style="margin-top: 0;"><?php esc_html_e('Triggering the Cookie Preferences Panel', 'tka-cookie-consent'); ?></h2>
                    <p><?php esc_html_e('Add a footer link, menu item, or button with either the class or href below to let visitors reopen their cookie settings anytime:', 'tka-cookie-consent'); ?></p>
                    <pre style="background:#f6f7f7; padding:10px 12px; border:1px solid #dcdcde; overflow-x:auto;">&lt;a href="#tka-cookie-settings" class="tka-cookie-settings-toggle"&gt;<?php esc_html_e('Cookie Settings', 'tka-cookie-consent'); ?>&lt;/a&gt;</pre>
                    <p><?php esc_html_e('Or open the panel programmatically via JavaScript:', 'tka-cookie-consent'); ?></p>
                    <pre style="background:#f6f7f7; padding:10px 12px; border:1px solid #dcdcde; overflow-x:auto;">window.tkaShowConsentSettings();</pre>
                </div>

                <div class="card" style="max-width: 900px; padding: 16px 20px; margin-bottom: 16px;">
                    <h2 style="margin-top: 0;"><?php esc_html_e('JavaScript & WP Consent API', 'tka-cookie-consent'); ?></h2>
                    <p><?php esc_html_e('Available categories:', 'tka-cookie-consent'); ?> <code>functional</code>, <code>preferences</code>, <code>statistics</code>, <code>marketing</code>.</p>
                    <pre style="background:#f6f7f7; padding:10px 12px; border:1px solid #dcdcde; overflow-x:auto;">// Check consent status
window.wp_has_consent('statistics'); // boolean

// Programmatically set consent ('allow' or 'deny')
window.wp_set_consent('marketing', 'allow');

// Listen for consent changes
document.addEventListener('wp_listen_for_consent_change', function (e) {
    console.log(e.detail);
});</pre>
                </div>

                <div class="card" style="max-width: 900px; padding: 16px 20px; margin-bottom: 16px;">
                    <h2 style="margin-top: 0;"><?php esc_html_e('Exempting Scripts from Blocking', 'tka-cookie-consent'); ?></h2>
                    <p><?php esc_html_e('Add the data-tka-ignore attribute to any functional script that should never be deferred by the HTML blocker:', 'tka-cookie-consent'); ?></p>
                    <pre style="background:#f6f7f7; padding:10px 12px; border:1px solid #dcdcde; overflow-x:auto;">&lt;script src="/path/to/essential-script.js" data-tka-ignore&gt;&lt;/script&gt;</pre>
                </div>

                <div class="card" style="max-width: 900px; padding: 16px 20px; margin-bottom: 16px;">
                    <h2 style="margin-top: 0;"><?php esc_html_e('Google Consent Mode v2 & dataLayer Events', 'tka-cookie-consent'); ?></h2>
                    <p><?php esc_html_e('When Google Consent Mode v2 is enabled, the plugin pushes the following dataLayer events:', 'tka-cookie-consent'); ?></p>
                    <ul style="list-style: disc; padding-left: 20px;">
                        <li><code>tka_consent_default_ready</code> — <?php esc_html_e('Pushed in <head> after default consent states are declared.', 'tka-cookie-consent'); ?></li>
                        <li><code>tka_consent_update</code> — <?php esc_html_e('Pushed whenever the visitor accepts, rejects, or saves preferences (includes consent_status object).', 'tka-cookie-consent'); ?></li>
                    </ul>
                </div>

                <div class="card" style="max-width: 900px; padding: 16px 20px;">
                    <h2 style="margin-top: 0;"><?php esc_html_e('Styling with CSS Variables', 'tka-cookie-consent'); ?></h2>
                    <p><?php esc_html_e('Override the banner appearance in your theme CSS using custom properties:', 'tka-cookie-consent'); ?></p>
                    <pre style="background:#f6f7f7; padding:10px 12px; border:1px solid #dcdcde; overflow-x:auto;">#tka-cookie-banner.tka-cookie-banner {
  --tka-cb-bg: rgba(255, 255, 255, 0.92);
  --tka-cb-title-color: #464384;
  --tka-cb-text-color: #55556a;
  --tka-cb-border-radius: 16px;
  --tka-cb-font-family: inherit;

  /* Primary Button */
  --tka-cb-btn-primary-bg: #FF4B67;
  --tka-cb-btn-primary-bg-hover: #e03c56;
  --tka-cb-btn-primary-color: #ffffff;
  --tka-cb-btn-primary-color-hover: #ffffff;
  --tka-cb-btn-primary-border: none;

  /* Secondary Button */
  --tka-cb-btn-secondary-bg: #F4F4FF;
  --tka-cb-btn-secondary-bg-hover: #e8e8ff;
  --tka-cb-btn-secondary-color: #464384;
  --tka-cb-btn-secondary-color-hover: #464384;
  --tka-cb-btn-secondary-border: none;

  /* Text Links */
  --tka-cb-btn-link-color: #464384;
  --tka-cb-btn-link-color-hover: #FF4B67;
  --tka-cb-link-color: #FF4B67;
  --tka-cb-link-color-hover: #e03c56;
}</pre>
                </div>
            </div>
            <?php else: ?>
                <div class="notice notice-warning inline" style="margin-top: 16px;">
                    <p><?php esc_html_e('Please activate your license to configure the Cookie Consent settings.', 'tka-cookie-consent'); ?></p>
                </div>
            <?php endif; ?>

            <!-- Licensing Tab -->
            <div id="tab-license" class="tka-tab-panel" style="<?php echo $is_active ? 'display: none;' : ''; ?> margin-top: 20px;">
                <div class="card" style="max-width: 900px; padding: 15px; border-left: 4px solid <?php echo ($is_active || $is_whitelisted) ? '#22c55e' : '#f59e0b'; ?>;">
                    <h2 style="margin-top: 0;"><?php esc_html_e('Licensing', 'tka-cookie-consent'); ?></h2>
                    <?php if ($is_local): ?>
                        <p style="color: #22c55e; font-weight: bold; margin-bottom: 5px;"><?php esc_html_e('Local development bypass active.', 'tka-cookie-consent'); ?></p>
                        <p style="font-size: 13px; color: #646970; margin-top: 0; margin-bottom: 15px;"><?php esc_html_e('Plugin features are unlocked for local development. You can activate a valid license key below to receive updates.', 'tka-cookie-consent'); ?></p>
                    <?php elseif ($is_whitelisted): ?>
                        <p style="color: #22c55e; font-weight: bold; margin-bottom: 5px;">
                            <span class="dashicons dashicons-shield-alt" style="color: #22c55e; vertical-align: middle;"></span>
                            <?php esc_html_e('Domain is Whitelisted on License Server.', 'tka-cookie-consent'); ?>
                        </p>
                    <?php elseif ($is_active): ?>
                        <p style="color: #22c55e; font-weight: bold;"><?php esc_html_e('License is active and verified.', 'tka-cookie-consent'); ?></p>
                    <?php elseif (!empty($status['status']) && $status['status'] === 'suspended'): ?>
                        <p style="color: #ef4444; font-weight: bold;"><?php echo esc_html($error_message ? $error_message : __('Your license is suspended or invalid.', 'tka-cookie-consent')); ?></p>
                    <?php else: ?>
                        <p><?php esc_html_e('Please enter your license key to activate the plugin features.', 'tka-cookie-consent'); ?></p>
                    <?php endif; ?>

                    <?php if ($is_env): ?>
                        <div style="margin-bottom: 12px; font-size: 12px; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 6px 10px; border-radius: 4px; display: inline-flex; align-items: center; gap: 6px; color: #166534;">
                            <span class="dashicons dashicons-lock" style="font-size: 14px; width: 14px; height: 14px;"></span>
                            <?php esc_html_e('Configured via .env / environment variable', 'tka-cookie-consent'); ?>
                        </div>
                    <?php endif; ?>

                    <?php
                    $is_really_active = !empty($status['status']) && $status['status'] === 'active';
                    ?>
                    <form method="post" action="">
                        <?php wp_nonce_field('tka_license_action', 'tka_license_nonce'); ?>
                        <input type="text" name="tka_license_key" value="<?php echo esc_attr($current_key); ?>" class="regular-text" <?php echo ($is_env || ($is_really_active && !$is_local)) ? 'readonly' : ''; ?> />
                        <?php if (!$is_env && $is_really_active && !$is_local): ?>
                            <input type="hidden" name="tka_license_action_type" value="deactivate">
                            <button type="submit" class="button button-link-delete" style="color: #ef4444;"><?php esc_html_e('Deactivate License', 'tka-cookie-consent'); ?></button>
                        <?php elseif (!$is_env): ?>
                            <input type="hidden" name="tka_license_action_type" value="activate">
                            <button type="submit" class="button button-primary"><?php esc_html_e('Activate License', 'tka-cookie-consent'); ?></button>
                        <?php endif; ?>
                    </form>

                    <?php if ($is_active || $is_whitelisted): ?>
                        <hr style="margin: 20px 0; border: 0; border-top: 1px solid #e2e8f0;">
                        <form method="post" action="">
                            <?php wp_nonce_field('tka_license_action', 'tka_license_nonce'); ?>
                            <input type="hidden" name="tka_license_action_type" value="check_update">
                            <button type="submit" class="button button-secondary" style="display: inline-flex; align-items: center; gap: 4px;">
                                <span class="dashicons dashicons-update"></span>
                                <?php esc_html_e('Check for Updates Now', 'tka-cookie-consent'); ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
}
