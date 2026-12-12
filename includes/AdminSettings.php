<?php

namespace Tka\CookieConsent;

use Tka\CookieConsent\Licensing\Licensing;
use Tka\CookieConsent\Policy\PolicyGenerator;
use Tka\CookieConsent\Services\AuditLogService;
use Tka\CookieConsent\Services\ScannerService;
use Tka\CookieConsent\Services\ServiceRegistry;
use Tka\CookieConsent\Settings\SettingsManager;

if (!defined('WPINC')) {
    die;
}

/**
 * 6-Tab Spacious Card-Based Admin Control Panel for TKA Cookie Consent v2.0.
 */
class AdminSettings
{
    public function register(): void
    {
        add_action('admin_menu', [$this, 'addMenuPage']);
        add_action('admin_post_tka_cc_save_content', [$this, 'handleSaveContent']);
        add_action('admin_post_tka_cc_save_registry', [$this, 'handleSaveRegistry']);
        add_action('admin_post_tka_cc_save_appearance', [$this, 'handleSaveAppearance']);
        add_action('admin_post_tka_cc_save_settings', [$this, 'handleSaveSettings']);
        add_action('admin_post_tka_cc_register_service', [$this, 'handleRegisterDetectedService']);
        add_action('admin_post_tka_cc_export_audit', [$this, 'handleExportAuditCsv']);
        add_action('admin_post_tka_cc_create_policy_page', [$this, 'handleCreatePolicyPage']);
        add_action('admin_post_tka_cc_license_action', [$this, 'handleLicenseAction']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdminAssets']);
    }

    public function addMenuPage(): void
    {
        add_menu_page(
            __('TKA Cookie Consent', 'tka-cookie-consent'),
            __('Cookie Consent', 'tka-cookie-consent'),
            'manage_options',
            'tka-cookie-consent',
            [$this, 'renderPage'],
            'dashicons-shield-alt',
            80
        );

        $submenus = [
            'content' => __('Banner & Content', 'tka-cookie-consent'),
            'registry' => __('Cookie Registry', 'tka-cookie-consent'),
            'appearance' => __('Appearance & Theme', 'tka-cookie-consent'),
            'scanner' => __('Scanner', 'tka-cookie-consent'),
            'audit' => __('Consent Audit Log', 'tka-cookie-consent'),
            'settings' => __('Compliance & License', 'tka-cookie-consent'),
            'support' => __('Support & Shortcodes', 'tka-cookie-consent'),
        ];

        foreach ($submenus as $slug => $label) {
            add_submenu_page(
                'tka-cookie-consent',
                $label,
                $label,
                'manage_options',
                $slug === 'content' ? 'tka-cookie-consent' : 'tka-cookie-consent&tab=' . $slug,
                [$this, 'renderPage']
            );
        }
    }

    public function enqueueAdminAssets(string $hook): void
    {
        if (!str_contains($hook, 'tka-cookie-consent')) {
            return;
        }
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        wp_enqueue_script('wplink');
        wp_enqueue_style('editor-buttons');
        wp_enqueue_style(
            'tka-cookie-consent-admin',
            TKA_COOKIE_CONSENT_URL . 'assets/css/admin.css',
            [],
            TKA_COOKIE_CONSENT_VERSION
        );
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $activeTab = isset($_GET['tab']) ? sanitize_key((string) $_GET['tab']) : 'content';
        $tabs = [
            'content' => __('Banner & Content', 'tka-cookie-consent'),
            'registry' => __('Cookie Registry', 'tka-cookie-consent'),
            'appearance' => __('Appearance & Theme', 'tka-cookie-consent'),
            'scanner' => __('Scanner', 'tka-cookie-consent'),
            'audit' => __('Consent Audit Log', 'tka-cookie-consent'),
            'settings' => __('Compliance, Settings & License', 'tka-cookie-consent'),
            'support' => __('Support & Shortcodes', 'tka-cookie-consent'),
        ];
        if (!isset($tabs[$activeTab])) {
            $activeTab = 'content';
        }

        $settings = SettingsManager::getAll();
        $isActive = Licensing::isActive();
        ?>
        <div class="wrap tka-cc-admin">
            <div class="tka-cc-header">
                <h1>
                    <?php esc_html_e('TKA Cookie Consent', 'tka-cookie-consent'); ?>
                    <span class="tka-cc-version">v<?php echo esc_html(TKA_COOKIE_CONSENT_VERSION); ?></span>
                </h1>
            </div>

            <?php if (!$isActive) : ?>
                <div class="notice notice-warning">
                    <p><strong><?php esc_html_e('License Inactive:', 'tka-cookie-consent'); ?></strong> <?php esc_html_e('Please activate your license in the "Compliance, Settings & License" tab to enable frontend cookie blocking and banner rendering.', 'tka-cookie-consent'); ?></p>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['updated'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Settings saved.', 'tka-cookie-consent'); ?></p></div>
            <?php endif; ?>

            <nav class="nav-tab-wrapper" style="margin-bottom: 20px;">
                <?php foreach ($tabs as $slug => $label) : ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=tka-cookie-consent&tab=' . $slug)); ?>"
                       class="nav-tab <?php echo $activeTab === $slug ? 'nav-tab-active' : ''; ?>">
                        <?php echo esc_html($label); ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php
            match ($activeTab) {
                'content' => $this->renderContentTab($settings),
                'registry' => $this->renderRegistryTab($settings),
                'appearance' => $this->renderAppearanceTab($settings),
                'scanner' => $this->renderScannerTab($settings),
                'audit' => $this->renderAuditTab($settings),
                'settings' => $this->renderSettingsTab($settings),
                'support' => $this->renderSupportTab(),
            };
            $this->renderLinkPickerScript();
            ?>
        </div>
        <?php
    }

    private function renderContentTab(array $settings): void
    {
        $siteConfig = SettingsManager::getSiteConfig();
        $policyPageId = (int) ($settings['policyPageId'] ?? 0);
        $policyExists = $policyPageId > 0 && get_post_status($policyPageId) && get_post_status($policyPageId) !== 'trash';
        ?>
        <div class="tka-cc-toolbar">
            <div>
                <strong><?php esc_html_e('Banner & Modal Content', 'tka-cookie-consent'); ?></strong>
                <p class="tka-cc-help"><?php esc_html_e('Translations for additional languages are handled automatically by TKA-ML / WPML.', 'tka-cookie-consent'); ?></p>
            </div>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-flex; gap:8px; align-items:center;">
                <?php wp_nonce_field('tka_cc_create_policy_page'); ?>
                <input type="hidden" name="action" value="tka_cc_create_policy_page">
                <?php if ($policyExists) : ?>
                    <a href="<?php echo esc_url(get_edit_post_link($policyPageId, 'raw')); ?>" class="button button-secondary">
                        <?php esc_html_e('Edit Cookie Policy Page', 'tka-cookie-consent'); ?>
                    </a>
                <?php else : ?>
                    <button type="submit" class="button button-secondary"><?php esc_html_e('Create Draft Cookie Policy Page (Gutenberg Block)', 'tka-cookie-consent'); ?></button>
                <?php endif; ?>
            </form>
        </div>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('tka_cc_save_content'); ?>
            <input type="hidden" name="action" value="tka_cc_save_content">

            <div class="tka-cc-card">
                <div class="tka-cc-card__header">
                    <h2 class="tka-cc-card__title"><?php esc_html_e('Banner Copy & Action Buttons', 'tka-cookie-consent'); ?></h2>
                </div>
                <div class="tka-cc-grid">
                    <div class="tka-cc-field tka-cc-field--full">
                        <label for="cm-site-bannerTitle"><?php esc_html_e('Banner Title', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-bannerTitle" type="text" name="site[bannerTitle]" value="<?php echo esc_attr((string) ($siteConfig['bannerTitle'] ?? '')); ?>">
                    </div>
                    <div class="tka-cc-field tka-cc-field--full">
                        <label for="cm-site-bannerDescription"><?php esc_html_e('Banner Description', 'tka-cookie-consent'); ?></label>
                        <textarea id="cm-site-bannerDescription" name="site[bannerDescription]" rows="3"><?php echo esc_textarea((string) ($siteConfig['bannerDescription'] ?? '')); ?></textarea>
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-acceptAllLabel"><?php esc_html_e('Accept All Button', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-acceptAllLabel" type="text" name="site[acceptAllLabel]" value="<?php echo esc_attr((string) ($siteConfig['acceptAllLabel'] ?? '')); ?>">
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-rejectAllLabel"><?php esc_html_e('Reject Non-Essential Button', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-rejectAllLabel" type="text" name="site[rejectAllLabel]" value="<?php echo esc_attr((string) ($siteConfig['rejectAllLabel'] ?? '')); ?>">
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-customizeLabel"><?php esc_html_e('Customize Button', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-customizeLabel" type="text" name="site[customizeLabel]" value="<?php echo esc_attr((string) ($siteConfig['customizeLabel'] ?? '')); ?>">
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-savePreferencesLabel"><?php esc_html_e('Save Preferences Button', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-savePreferencesLabel" type="text" name="site[savePreferencesLabel]" value="<?php echo esc_attr((string) ($siteConfig['savePreferencesLabel'] ?? '')); ?>">
                    </div>
                    <div class="tka-cc-field tka-cc-field--full">
                        <label for="cm-site-doNotSellLabel"><?php esc_html_e('CCPA "Do Not Sell or Share" Label', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-doNotSellLabel" type="text" name="site[doNotSellLabel]" value="<?php echo esc_attr((string) ($siteConfig['doNotSellLabel'] ?? '')); ?>">
                    </div>
                </div>
            </div>

            <div class="tka-cc-card">
                <div class="tka-cc-card__header">
                    <h2 class="tka-cc-card__title"><?php esc_html_e('Legal Links & Floating Withdrawal Widget', 'tka-cookie-consent'); ?></h2>
                </div>
                <div class="tka-cc-grid">
                    <div class="tka-cc-field">
                        <label for="cm-site-privacyPolicyLabel"><?php esc_html_e('Privacy Policy Link Label', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-privacyPolicyLabel" type="text" name="site[privacyPolicyLabel]" value="<?php echo esc_attr((string) ($siteConfig['privacyPolicyLabel'] ?? '')); ?>">
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-privacyPolicyUrl"><?php esc_html_e('Privacy Policy URL', 'tka-cookie-consent'); ?></label>
                        <div class="tka-cc-input-group">
                            <input id="cm-site-privacyPolicyUrl" type="text" name="site[privacyPolicyUrl]" value="<?php echo esc_attr((string) ($siteConfig['privacyPolicyUrl'] ?? '')); ?>">
                            <button type="button" class="button button-secondary tka-cc-pick-link" data-url-target="#cm-site-privacyPolicyUrl" data-label-target="#cm-site-privacyPolicyLabel"><?php esc_html_e('Choose Link', 'tka-cookie-consent'); ?></button>
                        </div>
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-imprintLabel"><?php esc_html_e('Imprint Link Label', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-imprintLabel" type="text" name="site[imprintLabel]" value="<?php echo esc_attr((string) ($siteConfig['imprintLabel'] ?? '')); ?>">
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-imprintUrl"><?php esc_html_e('Imprint URL', 'tka-cookie-consent'); ?></label>
                        <div class="tka-cc-input-group">
                            <input id="cm-site-imprintUrl" type="text" name="site[imprintUrl]" value="<?php echo esc_attr((string) ($siteConfig['imprintUrl'] ?? '')); ?>">
                            <button type="button" class="button button-secondary tka-cc-pick-link" data-url-target="#cm-site-imprintUrl" data-label-target="#cm-site-imprintLabel"><?php esc_html_e('Choose Link', 'tka-cookie-consent'); ?></button>
                        </div>
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-floatingWidgetLabel"><?php esc_html_e('Floating Widget & Trigger Button Label', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-floatingWidgetLabel" type="text" name="site[floatingWidgetLabel]" value="<?php echo esc_attr((string) ($siteConfig['floatingWidgetLabel'] ?? '')); ?>">
                    </div>
                </div>
            </div>

            <div class="tka-cc-card">
                <div class="tka-cc-card__header">
                    <h2 class="tka-cc-card__title"><?php esc_html_e('Preferences Modal & Two-Click Media Embeds', 'tka-cookie-consent'); ?></h2>
                </div>
                <div class="tka-cc-grid">
                    <div class="tka-cc-field">
                        <label for="cm-site-modalTitle"><?php esc_html_e('Preferences Modal Title', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-modalTitle" type="text" name="site[modalTitle]" value="<?php echo esc_attr((string) ($siteConfig['modalTitle'] ?? '')); ?>">
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-cookieDetailsLabel"><?php esc_html_e('Cookie Details Accordion Label', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-cookieDetailsLabel" type="text" name="site[cookieDetailsLabel]" value="<?php echo esc_attr((string) ($siteConfig['cookieDetailsLabel'] ?? '')); ?>">
                    </div>
                    <div class="tka-cc-field tka-cc-field--full">
                        <label for="cm-site-modalDescription"><?php esc_html_e('Preferences Modal Description', 'tka-cookie-consent'); ?></label>
                        <textarea id="cm-site-modalDescription" name="site[modalDescription]" rows="2"><?php echo esc_textarea((string) ($siteConfig['modalDescription'] ?? '')); ?></textarea>
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-alwaysActiveLabel"><?php esc_html_e('Always Active Badge', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-alwaysActiveLabel" type="text" name="site[alwaysActiveLabel]" value="<?php echo esc_attr((string) ($siteConfig['alwaysActiveLabel'] ?? '')); ?>">
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-embedBlockedTitle"><?php esc_html_e('Embed Blocked Title', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-embedBlockedTitle" type="text" name="site[embedBlockedTitle]" value="<?php echo esc_attr((string) ($siteConfig['embedBlockedTitle'] ?? '')); ?>">
                    </div>
                    <div class="tka-cc-field tka-cc-field--full">
                        <label for="cm-site-embedBlockedDescription"><?php esc_html_e('Embed Blocked Description', 'tka-cookie-consent'); ?></label>
                        <textarea id="cm-site-embedBlockedDescription" name="site[embedBlockedDescription]" rows="2"><?php echo esc_textarea((string) ($siteConfig['embedBlockedDescription'] ?? '')); ?></textarea>
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-embedLoadOnceLabel"><?php esc_html_e('Embed "Load once" Button', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-embedLoadOnceLabel" type="text" name="site[embedLoadOnceLabel]" value="<?php echo esc_attr((string) ($siteConfig['embedLoadOnceLabel'] ?? '')); ?>">
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-site-embedAlwaysAllowLabel"><?php esc_html_e('Embed "Always allow" Button', 'tka-cookie-consent'); ?></label>
                        <input id="cm-site-embedAlwaysAllowLabel" type="text" name="site[embedAlwaysAllowLabel]" value="<?php echo esc_attr((string) ($siteConfig['embedAlwaysAllowLabel'] ?? '')); ?>">
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save Content', 'tka-cookie-consent')); ?>
        </form>
        <?php
    }

    private function renderRegistryTab(array $settings): void
    {
        $categories = SettingsManager::getCategories();
        $services = SettingsManager::getServices();
        ?>
        <div class="tka-cc-toolbar">
            <div>
                <strong><?php esc_html_e('Cookie & Service Registry', 'tka-cookie-consent'); ?></strong>
                <p class="tka-cc-help"><?php esc_html_e('These entries power the Preferences Modal, the Gutenberg Cookie Declaration Table block, and [tka_cookie_policy].', 'tka-cookie-consent'); ?></p>
            </div>
            <button type="button" class="button button-secondary" id="cm-add-service-btn">+ <?php esc_html_e('Add Service', 'tka-cookie-consent'); ?></button>
        </div>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('tka_cc_save_registry'); ?>
            <input type="hidden" name="action" value="tka_cc_save_registry">

            <div id="cm-services-list">
                <?php foreach ($services as $idx => $svc) :
                    $title = $svc['translations']['en']['name'] ?? $svc['handle'] ?? 'Service';
                ?>
                    <details class="tka-cc-service-card" <?php echo $idx === 0 ? 'open' : ''; ?>>
                        <summary>
                            <span><?php echo esc_html($title); ?> <code style="font-weight:400; margin-left:6px;"><?php echo esc_html($svc['handle'] ?? ''); ?></code></span>
                            <span class="tka-cc-service-card__meta">
                                <span class="tka-cc-pill"><?php echo esc_html($svc['category'] ?? 'analytics'); ?></span>
                                <span class="tka-cc-pill"><?php echo esc_html($svc['type'] ?? 'http'); ?></span>
                                <button type="button" class="button-link-delete" onclick="event.preventDefault(); this.closest('details').remove();"><?php esc_html_e('Remove', 'tka-cookie-consent'); ?></button>
                            </span>
                        </summary>
                        <div class="tka-cc-service-card__body">
                            <div class="tka-cc-grid tka-cc-grid--3">
                                <div class="tka-cc-field">
                                    <label><?php esc_html_e('Handle (unique slug)', 'tka-cookie-consent'); ?></label>
                                    <input type="text" name="services[<?php echo $idx; ?>][handle]" value="<?php echo esc_attr($svc['handle'] ?? ''); ?>">
                                </div>
                                <div class="tka-cc-field">
                                    <label><?php esc_html_e('Category', 'tka-cookie-consent'); ?></label>
                                    <select name="services[<?php echo $idx; ?>][category]">
                                        <?php foreach ($categories as $cat) : ?>
                                            <option value="<?php echo esc_attr($cat['handle']); ?>" <?php selected($svc['category'] ?? '', $cat['handle']); ?>><?php echo esc_html($cat['handle']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="tka-cc-field">
                                    <label><?php esc_html_e('Type', 'tka-cookie-consent'); ?></label>
                                    <select name="services[<?php echo $idx; ?>][type]">
                                        <?php foreach (['http', 'script', 'pixel', 'iframe'] as $t) : ?>
                                            <option value="<?php echo esc_attr($t); ?>" <?php selected($svc['type'] ?? 'http', $t); ?>><?php echo esc_html($t); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="tka-cc-field">
                                    <label><?php esc_html_e('Provider', 'tka-cookie-consent'); ?></label>
                                    <input type="text" name="services[<?php echo $idx; ?>][provider]" value="<?php echo esc_attr($svc['provider'] ?? ''); ?>">
                                </div>
                                <div class="tka-cc-field">
                                    <label><?php esc_html_e('Privacy Policy URL', 'tka-cookie-consent'); ?></label>
                                    <div class="tka-cc-input-group">
                                        <input id="cm-svc-url-<?php echo $idx; ?>" type="url" name="services[<?php echo $idx; ?>][privacyPolicyUrl]" value="<?php echo esc_attr($svc['privacyPolicyUrl'] ?? ''); ?>" placeholder="https://...">
                                        <button type="button" class="button button-secondary tka-cc-pick-link" data-url-target="#cm-svc-url-<?php echo $idx; ?>"><?php esc_html_e('Pick', 'tka-cookie-consent'); ?></button>
                                    </div>
                                </div>
                                <div class="tka-cc-field">
                                    <label><?php esc_html_e('Duration / Retention', 'tka-cookie-consent'); ?></label>
                                    <input type="text" name="services[<?php echo $idx; ?>][duration]" value="<?php echo esc_attr($svc['duration'] ?? ''); ?>" placeholder="e.g. 2 years / Session">
                                </div>
                                <div class="tka-cc-field">
                                    <label><?php esc_html_e('Cookie Names (comma-separated)', 'tka-cookie-consent'); ?></label>
                                    <input type="text" name="services[<?php echo $idx; ?>][cookieNames]" value="<?php echo esc_attr(implode(', ', $svc['cookieNames'] ?? [])); ?>" placeholder="_ga, _ga_*, _gid">
                                </div>
                                <div class="tka-cc-field tka-cc-field--full">
                                    <label><?php esc_html_e('Script / Iframe Block Patterns (comma-separated)', 'tka-cookie-consent'); ?></label>
                                    <input type="text" name="services[<?php echo $idx; ?>][scriptPatterns]" value="<?php echo esc_attr(implode(', ', $svc['scriptPatterns'] ?? [])); ?>" placeholder="googletagmanager.com/gtag/js, google-analytics.com">
                                </div>
                                <div class="tka-cc-field">
                                    <label><?php esc_html_e('Name (EN)', 'tka-cookie-consent'); ?></label>
                                    <input type="text" name="services[<?php echo $idx; ?>][name_en]" value="<?php echo esc_attr($svc['translations']['en']['name'] ?? ''); ?>">
                                </div>
                                <div class="tka-cc-field">
                                    <label><?php esc_html_e('Name (DE)', 'tka-cookie-consent'); ?></label>
                                    <input type="text" name="services[<?php echo $idx; ?>][name_de]" value="<?php echo esc_attr($svc['translations']['de']['name'] ?? ''); ?>">
                                </div>
                                <div class="tka-cc-field tka-cc-field--full">
                                    <label><?php esc_html_e('Purpose (EN)', 'tka-cookie-consent'); ?></label>
                                    <input type="text" name="services[<?php echo $idx; ?>][purpose_en]" value="<?php echo esc_attr($svc['translations']['en']['purpose'] ?? ''); ?>">
                                </div>
                                <div class="tka-cc-field tka-cc-field--full">
                                    <label><?php esc_html_e('Purpose (DE)', 'tka-cookie-consent'); ?></label>
                                    <input type="text" name="services[<?php echo $idx; ?>][purpose_de]" value="<?php echo esc_attr($svc['translations']['de']['purpose'] ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>

            <?php submit_button(__('Save Cookie Registry', 'tka-cookie-consent')); ?>
        </form>

        <script>
        document.getElementById('cm-add-service-btn')?.addEventListener('click', function() {
          const list = document.getElementById('cm-services-list');
          const idx = Date.now();
          const card = document.createElement('details');
          card.className = 'tka-cc-service-card';
          card.open = true;
          card.innerHTML = `
            <summary>
              <span>New Service <code style="font-weight:400; margin-left:6px;">custom_${idx}</code></span>
              <span class="tka-cc-service-card__meta">
                <span class="tka-cc-pill">analytics</span>
                <button type="button" class="button-link-delete" onclick="event.preventDefault(); this.closest('details').remove();">Remove</button>
              </span>
            </summary>
            <div class="tka-cc-service-card__body">
              <div class="tka-cc-grid tka-cc-grid--3">
                <div class="tka-cc-field"><label>Handle</label><input type="text" name="services[${idx}][handle]" value="custom_${idx}"></div>
                <div class="tka-cc-field"><label>Category</label><select name="services[${idx}][category]"><option value="necessary">necessary</option><option value="preferences">preferences</option><option value="analytics" selected>analytics</option><option value="marketing">marketing</option></select></div>
                <div class="tka-cc-field"><label>Type</label><select name="services[${idx}][type]"><option value="http">http</option><option value="script">script</option><option value="pixel">pixel</option><option value="iframe">iframe</option></select></div>
                <div class="tka-cc-field"><label>Provider</label><input type="text" name="services[${idx}][provider]"></div>
                <div class="tka-cc-field"><label>Privacy Policy URL</label><input type="url" name="services[${idx}][privacyPolicyUrl]" placeholder="https://..."></div>
                <div class="tka-cc-field"><label>Duration / Retention</label><input type="text" name="services[${idx}][duration]" placeholder="1 year"></div>
                <div class="tka-cc-field"><label>Cookie Names (CSV)</label><input type="text" name="services[${idx}][cookieNames]"></div>
                <div class="tka-cc-field tka-cc-field--full"><label>Script / Iframe Block Patterns (CSV)</label><input type="text" name="services[${idx}][scriptPatterns]"></div>
                <div class="tka-cc-field"><label>Name (EN)</label><input type="text" name="services[${idx}][name_en]"></div>
                <div class="tka-cc-field"><label>Name (DE)</label><input type="text" name="services[${idx}][name_de]"></div>
                <div class="tka-cc-field tka-cc-field--full"><label>Purpose (EN)</label><input type="text" name="services[${idx}][purpose_en]"></div>
                <div class="tka-cc-field tka-cc-field--full"><label>Purpose (DE)</label><input type="text" name="services[${idx}][purpose_de]"></div>
              </div>
            </div>
          `;
          list.appendChild(card);
        });
        </script>
        <?php
    }

    private function renderAppearanceTab(array $settings): void
    {
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('tka_cc_save_appearance'); ?>
            <input type="hidden" name="action" value="tka_cc_save_appearance">

            <div class="tka-cc-card">
                <div class="tka-cc-card__header">
                    <h2 class="tka-cc-card__title"><?php esc_html_e('Layout, Geometry & Floating Widget', 'tka-cookie-consent'); ?></h2>
                </div>
                <div class="tka-cc-grid">
                    <div class="tka-cc-field">
                        <label for="cm-app-layout"><?php esc_html_e('Layout Preset', 'tka-cookie-consent'); ?></label>
                        <select id="cm-app-layout" name="app[layoutPreset]">
                            <?php foreach ([
                                'card-bottom-right' => 'Floating Card — Bottom Right',
                                'card-bottom-left' => 'Floating Card — Bottom Left',
                                'bar-bottom' => 'Full-Width Bar — Bottom',
                                'bar-top' => 'Full-Width Bar — Top',
                                'modal-center' => 'Centered Modal',
                            ] as $val => $lbl) : ?>
                                <option value="<?php echo esc_attr($val); ?>" <?php selected($settings['layoutPreset'], $val); ?>><?php echo esc_html($lbl); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-app-scheme"><?php esc_html_e('Color Scheme', 'tka-cookie-consent'); ?></label>
                        <select id="cm-app-scheme" name="app[colorScheme]">
                            <option value="auto" <?php selected($settings['colorScheme'], 'auto'); ?>>Auto (System prefers-color-scheme)</option>
                            <option value="light" <?php selected($settings['colorScheme'], 'light'); ?>>Light</option>
                            <option value="dark" <?php selected($settings['colorScheme'], 'dark'); ?>>Dark</option>
                        </select>
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-app-widget-pos"><?php esc_html_e('Floating Widget Position', 'tka-cookie-consent'); ?></label>
                        <select id="cm-app-widget-pos" name="app[floatingWidgetPosition]">
                            <option value="bottom-left" <?php selected($settings['floatingWidgetPosition'], 'bottom-left'); ?>>Bottom Left</option>
                            <option value="bottom-right" <?php selected($settings['floatingWidgetPosition'], 'bottom-right'); ?>>Bottom Right</option>
                        </select>
                    </div>
                    <div class="tka-cc-field">
                        <label><?php esc_html_e('Visibility & Backdrop', 'tka-cookie-consent'); ?></label>
                        <div class="tka-cc-checks">
                            <label><input type="checkbox" name="app[showFloatingWidget]" value="1" <?php checked(!empty($settings['showFloatingWidget'])); ?>> <?php esc_html_e('Show floating withdrawal widget after consent', 'tka-cookie-consent'); ?></label>
                            <label><input type="checkbox" name="app[backdropOverlay]" value="1" <?php checked(!empty($settings['backdropOverlay'])); ?>> <?php esc_html_e('Show backdrop overlay behind banner', 'tka-cookie-consent'); ?></label>
                            <label><input type="checkbox" name="app[backdropBlur]" value="1" <?php checked(!empty($settings['backdropBlur'])); ?>> <?php esc_html_e('Enable backdrop blur', 'tka-cookie-consent'); ?></label>
                        </div>
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-app-radius"><?php esc_html_e('Border Radius', 'tka-cookie-consent'); ?></label>
                        <input id="cm-app-radius" type="text" name="app[borderRadius]" value="<?php echo esc_attr($settings['borderRadius']); ?>">
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-app-font"><?php esc_html_e('Font Family', 'tka-cookie-consent'); ?></label>
                        <input id="cm-app-font" type="text" name="app[fontFamily]" value="<?php echo esc_attr($settings['fontFamily']); ?>">
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-app-zindex"><?php esc_html_e('Z-Index', 'tka-cookie-consent'); ?></label>
                        <input id="cm-app-zindex" type="number" name="app[zIndex]" value="<?php echo esc_attr((string) $settings['zIndex']); ?>">
                    </div>
                </div>
            </div>

            <div class="tka-cc-card">
                <div class="tka-cc-card__header">
                    <h2 class="tka-cc-card__title"><?php esc_html_e('Light Theme Tokens', 'tka-cookie-consent'); ?></h2>
                </div>
                <div class="tka-cc-grid tka-cc-grid--3">
                    <?php foreach ([
                        'lightBg' => 'Background', 'lightSurface' => 'Surface', 'lightText' => 'Text', 'lightTextMuted' => 'Muted Text',
                        'lightPrimary' => 'Primary Button', 'lightPrimaryText' => 'Primary Text', 'lightSecondary' => 'Secondary Button',
                        'lightSecondaryText' => 'Secondary Text', 'lightBorder' => 'Border', 'lightAccent' => 'Accent',
                    ] as $k => $lbl) : ?>
                        <div class="tka-cc-field">
                            <label><?php echo esc_html($lbl); ?></label>
                            <input type="text" class="cm-color-picker" name="app[<?php echo esc_attr($k); ?>]" value="<?php echo esc_attr($settings[$k]); ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="tka-cc-card">
                <div class="tka-cc-card__header">
                    <h2 class="tka-cc-card__title"><?php esc_html_e('Dark Theme Tokens', 'tka-cookie-consent'); ?></h2>
                </div>
                <div class="tka-cc-grid tka-cc-grid--3">
                    <?php foreach ([
                        'darkBg' => 'Background', 'darkSurface' => 'Surface', 'darkText' => 'Text', 'darkTextMuted' => 'Muted Text',
                        'darkPrimary' => 'Primary Button', 'darkPrimaryText' => 'Primary Text', 'darkSecondary' => 'Secondary Button',
                        'darkSecondaryText' => 'Secondary Text', 'darkBorder' => 'Border', 'darkAccent' => 'Accent',
                    ] as $k => $lbl) : ?>
                        <div class="tka-cc-field">
                            <label><?php echo esc_html($lbl); ?></label>
                            <input type="text" class="cm-color-picker" name="app[<?php echo esc_attr($k); ?>]" value="<?php echo esc_attr($settings[$k]); ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="tka-cc-card">
                <div class="tka-cc-card__header">
                    <h2 class="tka-cc-card__title"><?php esc_html_e('Custom CSS', 'tka-cookie-consent'); ?></h2>
                </div>
                <div class="tka-cc-field">
                    <textarea name="app[customCss]" rows="5" class="code"><?php echo esc_textarea((string) $settings['customCss']); ?></textarea>
                </div>
            </div>

            <?php submit_button(__('Save Appearance', 'tka-cookie-consent')); ?>
        </form>
        <script>jQuery(function($){ $('.cm-color-picker').wpColorPicker(); });</script>
        <?php
    }

    private function renderScannerTab(array $settings): void
    {
        $extraUrls = [];
        if (!empty($_POST['extra_urls']) && check_admin_referer('tka_cc_run_scan')) {
            $extraUrls = array_filter(array_map('trim', explode("\n", (string) wp_unslash($_POST['extra_urls']))));
        }
        $scan = ScannerService::runFullScan($extraUrls);
        ?>
        <div class="tka-cc-card">
            <div class="tka-cc-card__header">
                <div>
                    <h2 class="tka-cc-card__title"><?php esc_html_e('Theme, Live URL & GTM Container Scanner', 'tka-cookie-consent'); ?></h2>
                    <p class="tka-cc-card__desc"><?php esc_html_e('Scans your active theme files, homepage, optional extra URLs, and any GTM-* containers.', 'tka-cookie-consent'); ?></p>
                </div>
            </div>
            <form method="post">
                <?php wp_nonce_field('tka_cc_run_scan'); ?>
                <div class="tka-cc-field" style="margin-bottom:14px;">
                    <label><?php esc_html_e('Additional URLs to Scan (one per line)', 'tka-cookie-consent'); ?></label>
                    <textarea name="extra_urls" rows="3" placeholder="<?php echo esc_attr(home_url('/contact/')); ?>"><?php echo esc_textarea(implode("\n", $extraUrls)); ?></textarea>
                </div>
                <button type="submit" class="button button-primary"><?php esc_html_e('Re-run Full Scan', 'tka-cookie-consent'); ?></button>
            </form>
        </div>

        <div class="tka-cc-card">
            <div class="tka-cc-card__header">
                <h2 class="tka-cc-card__title"><?php esc_html_e('Detected Third-Party Services', 'tka-cookie-consent'); ?> (<?php echo count($scan['services']); ?>)</h2>
            </div>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Service', 'tka-cookie-consent'); ?></th>
                        <th><?php esc_html_e('Category', 'tka-cookie-consent'); ?></th>
                        <th><?php esc_html_e('Found In', 'tka-cookie-consent'); ?></th>
                        <th><?php esc_html_e('Status', 'tka-cookie-consent'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($scan['services'])) : ?>
                        <tr><td colspan="4"><?php esc_html_e('No third-party tracking services detected.', 'tka-cookie-consent'); ?></td></tr>
                    <?php else : ?>
                        <?php foreach ($scan['services'] as $svc) : ?>
                            <tr>
                                <td><strong><?php echo esc_html($svc['translations']['en']['name'] ?? $svc['handle']); ?></strong><br><code><?php echo esc_html($svc['handle']); ?></code></td>
                                <td><span class="tka-cc-pill"><?php echo esc_html($svc['category']); ?></span></td>
                                <td><?php echo esc_html(implode(', ', $svc['foundIn'] ?? [])); ?></td>
                                <td>
                                    <?php if (!empty($svc['isRegistered'])) : ?>
                                        <span style="color:#16a34a; font-weight:600;">✓ <?php esc_html_e('Registered', 'tka-cookie-consent'); ?></span>
                                    <?php else : ?>
                                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
                                            <?php wp_nonce_field('tka_cc_register_service'); ?>
                                            <input type="hidden" name="action" value="tka_cc_register_service">
                                            <input type="hidden" name="handle" value="<?php echo esc_attr($svc['handle']); ?>">
                                            <button type="submit" class="button button-small button-primary">+ <?php esc_html_e('Add to Registry', 'tka-cookie-consent'); ?></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="tka-cc-card">
            <div class="tka-cc-card__header">
                <h2 class="tka-cc-card__title"><?php esc_html_e('Detected External Scripts', 'tka-cookie-consent'); ?> (<?php echo count($scan['scripts']); ?>)</h2>
            </div>
            <table class="widefat striped">
                <thead><tr><th><?php esc_html_e('Script URL', 'tka-cookie-consent'); ?></th><th><?php esc_html_e('Source', 'tka-cookie-consent'); ?></th></tr></thead>
                <tbody>
                    <?php if (empty($scan['scripts'])) : ?>
                        <tr><td colspan="2"><?php esc_html_e('No external scripts detected.', 'tka-cookie-consent'); ?></td></tr>
                    <?php else : ?>
                        <?php foreach ($scan['scripts'] as $sc) : ?>
                            <tr><td><code><?php echo esc_html($sc['src']); ?></code></td><td><?php echo esc_html($sc['source']); ?></td></tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    private function renderAuditTab(array $settings): void
    {
        $search = isset($_GET['q']) ? sanitize_text_field((string) wp_unslash($_GET['q'])) : '';
        $stats = AuditLogService::getStats(30);
        $logs = AuditLogService::queryLogs($search, 100);
        ?>
        <div class="tka-cc-stats">
            <div class="tka-cc-stat"><span class="tka-cc-stat__label"><?php esc_html_e('30-Day Total', 'tka-cookie-consent'); ?></span><span class="tka-cc-stat__val"><?php echo (int) $stats['total']; ?></span></div>
            <div class="tka-cc-stat"><span class="tka-cc-stat__label"><?php esc_html_e('Accept All', 'tka-cookie-consent'); ?></span><span class="tka-cc-stat__val"><?php echo (int) $stats['accept_all']; ?></span></div>
            <div class="tka-cc-stat"><span class="tka-cc-stat__label"><?php esc_html_e('Reject All', 'tka-cookie-consent'); ?></span><span class="tka-cc-stat__val"><?php echo (int) $stats['reject_all']; ?></span></div>
            <div class="tka-cc-stat"><span class="tka-cc-stat__label"><?php esc_html_e('Custom', 'tka-cookie-consent'); ?></span><span class="tka-cc-stat__val"><?php echo (int) $stats['custom']; ?></span></div>
            <div class="tka-cc-stat"><span class="tka-cc-stat__label"><?php esc_html_e('GPC Signals', 'tka-cookie-consent'); ?></span><span class="tka-cc-stat__val"><?php echo (int) $stats['gpc_count']; ?></span></div>
        </div>

        <div class="tka-cc-toolbar">
            <form method="get" style="display:flex; gap:8px; align-items:center;">
                <input type="hidden" name="page" value="tka-cookie-consent">
                <input type="hidden" name="tab" value="audit">
                <input type="search" name="q" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Search Consent ID...', 'tka-cookie-consent'); ?>" style="min-width:260px;">
                <button type="submit" class="button"><?php esc_html_e('Search', 'tka-cookie-consent'); ?></button>
            </form>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('tka_cc_export_audit'); ?>
                <input type="hidden" name="action" value="tka_cc_export_audit">
                <button type="submit" class="button button-secondary"><?php esc_html_e('Export CSV', 'tka-cookie-consent'); ?></button>
            </form>
        </div>

        <div class="tka-cc-card" style="padding:0; overflow:hidden;">
            <table class="widefat striped" style="border:0;">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Date (UTC)', 'tka-cookie-consent'); ?></th>
                        <th><?php esc_html_e('Consent ID', 'tka-cookie-consent'); ?></th>
                        <th><?php esc_html_e('Mode', 'tka-cookie-consent'); ?></th>
                        <th><?php esc_html_e('Action', 'tka-cookie-consent'); ?></th>
                        <th><?php esc_html_e('Categories', 'tka-cookie-consent'); ?></th>
                        <th><?php esc_html_e('GPC/DNT', 'tka-cookie-consent'); ?></th>
                        <th><?php esc_html_e('Country', 'tka-cookie-consent'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)) : ?>
                        <tr><td colspan="7"><?php esc_html_e('No consent records logged yet.', 'tka-cookie-consent'); ?></td></tr>
                    <?php else : ?>
                        <?php foreach ($logs as $row) : ?>
                            <tr>
                                <td><?php echo esc_html($row['created_at']); ?></td>
                                <td><code><?php echo esc_html($row['consent_id']); ?></code></td>
                                <td><?php echo esc_html(strtoupper($row['compliance_mode'])); ?></td>
                                <td><?php echo esc_html($row['action']); ?></td>
                                <td><code><?php echo esc_html($row['categories']); ?></code></td>
                                <td><?php echo ($row['gpc_signal'] ? 'GPC ' : '') . ($row['dnt_signal'] ? 'DNT' : ''); ?></td>
                                <td><?php echo esc_html($row['country_code'] ?: '—'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    private function renderSettingsTab(array $settings): void
    {
        $isFromEnv = Licensing::isLicenseKeyFromEnv();
        $activeKey = Licensing::getActiveLicenseKey();
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('tka_cc_save_settings'); ?>
            <input type="hidden" name="action" value="tka_cc_save_settings">

            <div class="tka-cc-card">
                <div class="tka-cc-card__header">
                    <h2 class="tka-cc-card__title"><?php esc_html_e('General & Regional Compliance', 'tka-cookie-consent'); ?></h2>
                </div>
                <div class="tka-cc-grid">
                    <div class="tka-cc-field">
                        <label><?php esc_html_e('Visibility', 'tka-cookie-consent'); ?></label>
                        <div class="tka-cc-checks">
                            <label><input type="checkbox" name="cfg[enabled]" value="1" <?php checked(!empty($settings['enabled'])); ?>> <?php esc_html_e('Enable Cookie Consent plugin', 'tka-cookie-consent'); ?></label>
                            <label><input type="checkbox" name="cfg[hideForLoggedInAdmins]" value="1" <?php checked(!empty($settings['hideForLoggedInAdmins'])); ?>> <?php esc_html_e('Hide banner for logged-in Administrators', 'tka-cookie-consent'); ?></label>
                            <label><input type="checkbox" name="cfg[hideForBots]" value="1" <?php checked(!empty($settings['hideForBots'])); ?>> <?php esc_html_e('Hide banner for bots & crawlers', 'tka-cookie-consent'); ?></label>
                        </div>
                    </div>
                    <div class="tka-cc-field">
                        <label><?php esc_html_e('Privacy Signals & Buttons', 'tka-cookie-consent'); ?></label>
                        <div class="tka-cc-checks">
                            <label><input type="checkbox" name="cfg[equalButtonProminence]" value="1" <?php checked(!empty($settings['equalButtonProminence'])); ?>> <?php esc_html_e('Equal button prominence for Accept & Reject', 'tka-cookie-consent'); ?></label>
                            <label><input type="checkbox" name="cfg[respectGpc]" value="1" <?php checked(!empty($settings['respectGpc'])); ?>> <?php esc_html_e('Honor Global Privacy Control (Sec-GPC: 1)', 'tka-cookie-consent'); ?></label>
                            <label><input type="checkbox" name="cfg[respectDnt]" value="1" <?php checked(!empty($settings['respectDnt'])); ?>> <?php esc_html_e('Honor Do Not Track (DNT: 1)', 'tka-cookie-consent'); ?></label>
                            <label><input type="checkbox" name="cfg[clearCookiesOnRevoke]" value="1" <?php checked(!empty($settings['clearCookiesOnRevoke'])); ?>> <?php esc_html_e('Purge third-party cookies on consent revocation', 'tka-cookie-consent'); ?></label>
                        </div>
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-cfg-mode"><?php esc_html_e('Default Compliance Mode', 'tka-cookie-consent'); ?></label>
                        <select id="cm-cfg-mode" name="cfg[defaultComplianceMode]">
                            <option value="gdpr" <?php selected($settings['defaultComplianceMode'], 'gdpr'); ?>>GDPR / ePrivacy (EU/EEA/UK Opt-in)</option>
                            <option value="revdsg" <?php selected($settings['defaultComplianceMode'], 'revdsg'); ?>>Swiss revDSG / nDSG</option>
                            <option value="ccpa" <?php selected($settings['defaultComplianceMode'], 'ccpa'); ?>>CCPA / CPRA (US Opt-out)</option>
                            <option value="auto" <?php selected($settings['defaultComplianceMode'], 'auto'); ?>>Auto-Detect via Geo Header</option>
                        </select>
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-cfg-geo"><?php esc_html_e('Geo Country Server Header', 'tka-cookie-consent'); ?></label>
                        <input id="cm-cfg-geo" type="text" name="cfg[geoCountryHeader]" value="<?php echo esc_attr($settings['geoCountryHeader']); ?>">
                    </div>
                </div>
            </div>

            <div class="tka-cc-card">
                <div class="tka-cc-card__header">
                    <h2 class="tka-cc-card__title"><?php esc_html_e('Script Blocker & Consent Standards', 'tka-cookie-consent'); ?></h2>
                </div>
                <div class="tka-cc-grid">
                    <div class="tka-cc-field">
                        <label><?php esc_html_e('Blocking Engine', 'tka-cookie-consent'); ?></label>
                        <div class="tka-cc-checks">
                            <label><input type="checkbox" name="cfg[enableHtmlBlocker]" value="1" <?php checked(!empty($settings['enableHtmlBlocker'])); ?>> <?php esc_html_e('PHP Output Buffer Script Blocker', 'tka-cookie-consent'); ?></label>
                            <label><input type="checkbox" name="cfg[enableIframeBlocker]" value="1" <?php checked(!empty($settings['enableIframeBlocker'])); ?>> <?php esc_html_e('Two-Click Iframe Blocker (YouTube, Vimeo, Maps)', 'tka-cookie-consent'); ?></label>
                            <label><input type="checkbox" name="cfg[autoBlockScripts]" value="1" <?php checked(!empty($settings['autoBlockScripts'])); ?>> <?php esc_html_e('Client-Side MutationObserver Auto-Blocker', 'tka-cookie-consent'); ?></label>
                            <label><input type="checkbox" name="cfg[cacheCompatible]" value="1" <?php checked(!empty($settings['cacheCompatible'])); ?>> <?php esc_html_e('Page Cache Compatibility Mode', 'tka-cookie-consent'); ?></label>
                            <label><input type="checkbox" name="cfg[gtmAdvancedMode]" value="1" <?php checked(!empty($settings['gtmAdvancedMode'])); ?>> <?php esc_html_e('GTM Advanced Consent Mode', 'tka-cookie-consent'); ?></label>
                        </div>
                    </div>
                    <div class="tka-cc-field">
                        <label><?php esc_html_e('Consent Integrations', 'tka-cookie-consent'); ?></label>
                        <div class="tka-cc-checks">
                            <label><input type="checkbox" name="cfg[googleConsentModeV2]" value="1" <?php checked(!empty($settings['googleConsentModeV2'])); ?>> Google Consent Mode v2</label>
                            <label><input type="checkbox" name="cfg[gcmAdsDataRedaction]" value="1" <?php checked(!empty($settings['gcmAdsDataRedaction'])); ?>> GCM: ads_data_redaction</label>
                            <label><input type="checkbox" name="cfg[gcmUrlPassthrough]" value="1" <?php checked(!empty($settings['gcmUrlPassthrough'])); ?>> GCM: url_passthrough</label>
                            <label><input type="checkbox" name="cfg[microsoftUetConsentMode]" value="1" <?php checked(!empty($settings['microsoftUetConsentMode'])); ?>> Microsoft UET Consent Mode</label>
                            <label><input type="checkbox" name="cfg[iabTcfV2]" value="1" <?php checked(!empty($settings['iabTcfV2'])); ?>> IAB TCF v2.2 (__tcfapi)</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tka-cc-card">
                <div class="tka-cc-card__header">
                    <h2 class="tka-cc-card__title"><?php esc_html_e('Cookie Storage & Audit Log', 'tka-cookie-consent'); ?></h2>
                </div>
                <div class="tka-cc-grid tka-cc-grid--3">
                    <div class="tka-cc-field">
                        <label for="cm-cfg-ckname"><?php esc_html_e('Consent Cookie Name', 'tka-cookie-consent'); ?></label>
                        <input id="cm-cfg-ckname" type="text" name="cfg[cookieName]" value="<?php echo esc_attr($settings['cookieName']); ?>">
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-cfg-ver"><?php esc_html_e('Policy Version (bump to re-prompt)', 'tka-cookie-consent'); ?></label>
                        <input id="cm-cfg-ver" type="number" name="cfg[policyVersion]" value="<?php echo esc_attr((string) $settings['policyVersion']); ?>" min="1">
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-cfg-exp"><?php esc_html_e('Cookie Expiry (days)', 'tka-cookie-consent'); ?></label>
                        <input id="cm-cfg-exp" type="number" name="cfg[cookieExpiryDays]" value="<?php echo esc_attr((string) $settings['cookieExpiryDays']); ?>" min="1">
                    </div>
                    <div class="tka-cc-field">
                        <label><?php esc_html_e('Server-Side Audit Log', 'tka-cookie-consent'); ?></label>
                        <div class="tka-cc-checks">
                            <label><input type="checkbox" name="cfg[enableAuditLog]" value="1" <?php checked(!empty($settings['enableAuditLog'])); ?>> <?php esc_html_e('Enable Anonymized Audit Log', 'tka-cookie-consent'); ?></label>
                        </div>
                    </div>
                    <div class="tka-cc-field">
                        <label for="cm-cfg-ret"><?php esc_html_e('Audit Retention (days)', 'tka-cookie-consent'); ?></label>
                        <input id="cm-cfg-ret" type="number" name="cfg[auditLogRetentionDays]" value="<?php echo esc_attr((string) $settings['auditLogRetentionDays']); ?>" min="1">
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save Compliance Settings', 'tka-cookie-consent')); ?>
        </form>

        <div class="tka-cc-card">
            <div class="tka-cc-card__header">
                <h2 class="tka-cc-card__title"><?php esc_html_e('TKA Plugin License', 'tka-cookie-consent'); ?></h2>
                <span class="tka-cc-pill"><?php echo Licensing::isActive() ? esc_html__('Active', 'tka-cookie-consent') : esc_html__('Inactive', 'tka-cookie-consent'); ?></span>
            </div>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('tka_cc_license_action'); ?>
                <input type="hidden" name="action" value="tka_cc_license_action">
                <div class="tka-cc-grid">
                    <div class="tka-cc-field">
                        <label for="cm-lic-key"><?php esc_html_e('License Key', 'tka-cookie-consent'); ?></label>
                        <input id="cm-lic-key" type="text" name="license_key" value="<?php echo esc_attr($activeKey); ?>" <?php disabled($isFromEnv); ?>>
                        <?php if ($isFromEnv) : ?>
                            <p class="tka-cc-help"><?php esc_html_e('Managed via environment variable / constant.', 'tka-cookie-consent'); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!$isFromEnv) : ?>
                    <p style="margin-top:14px;">
                        <button type="submit" name="license_cmd" value="activate" class="button button-primary"><?php esc_html_e('Activate / Save', 'tka-cookie-consent'); ?></button>
                        <button type="submit" name="license_cmd" value="deactivate" class="button button-secondary"><?php esc_html_e('Deactivate', 'tka-cookie-consent'); ?></button>
                    </p>
                <?php endif; ?>
            </form>
        </div>
        <?php
    }

    private function renderSupportTab(): void
    {
        ?>
        <div class="tka-cc-card">
            <div class="tka-cc-card__header">
                <div>
                    <h2 class="tka-cc-card__title"><?php esc_html_e('Shortcodes for Templates & Classic Editors', 'tka-cookie-consent'); ?></h2>
                    <p class="tka-cc-card__desc"><?php esc_html_e('Use these shortcodes directly in posts, pages, ACF fields, or Blade/PHP templates via do_shortcode().', 'tka-cookie-consent'); ?></p>
                </div>
            </div>

            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Shortcode', 'tka-cookie-consent'); ?></th>
                        <th><?php esc_html_e('Purpose', 'tka-cookie-consent'); ?></th>
                        <th><?php esc_html_e('Attributes', 'tka-cookie-consent'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>[tka_cookie_list]</code></td>
                        <td><?php esc_html_e('Compact cookie table without category descriptions or manage button.', 'tka-cookie-consent'); ?></td>
                        <td><code>category=""</code> (optional: <code>necessary</code>, <code>preferences</code>, <code>analytics</code>, <code>marketing</code>)<br><code>show_description="false"</code>, <code>show_button="false"</code></td>
                    </tr>
                    <tr>
                        <td><code>[tka_cookie_policy]</code><br><code>[tka_cookie_table]</code></td>
                        <td><?php esc_html_e('Full Cookie Policy declaration table with category descriptions and a Manage Cookie Preferences button.', 'tka-cookie-consent'); ?></td>
                        <td><code>category=""</code><br><code>show_description="true"</code>, <code>show_button="true"</code></td>
                    </tr>
                    <tr>
                        <td><code>[tka_cookie_trigger]</code></td>
                        <td><?php esc_html_e('Renders a button/link that opens the Cookie Preferences dialog (ideal for footers).', 'tka-cookie-consent'); ?></td>
                        <td><code>label="Cookie Settings"</code><br><code>class="cm-trigger-link"</code></td>
                    </tr>
                    <tr>
                        <td><code>[tka_cookie_embed]</code></td>
                        <td><?php esc_html_e('Renders a two-click privacy placeholder for YouTube, Vimeo, or Google Maps.', 'tka-cookie-consent'); ?></td>
                        <td><code>url="https://..."</code> (required)<br><code>category="preferences"</code>, <code>provider=""</code>, <code>aspect_ratio="16 / 9"</code></td>
                    </tr>
                </tbody>
            </table>

            <h3 style="margin-top:20px;"><?php esc_html_e('Usage in PHP / Blade Templates (e.g. Sage)', 'tka-cookie-consent'); ?></h3>
            <pre class="tka-cc-code-block">&lt;?php echo do_shortcode('[tka_cookie_list]'); ?&gt;
&lt;?php echo do_shortcode('[tka_cookie_policy]'); ?&gt;
&lt;?php echo do_shortcode('[tka_cookie_trigger label="Cookie Settings" class="footer-link"]'); ?&gt;

{{-- In Sage Blade templates: --}}
{!! do_shortcode('[tka_cookie_policy]') !!}</pre>
        </div>

        <div class="tka-cc-card">
            <div class="tka-cc-card__header">
                <h2 class="tka-cc-card__title"><?php esc_html_e('Theme Template Overrides & Developer API', 'tka-cookie-consent'); ?></h2>
            </div>
            <div class="tka-cc-grid">
                <div>
                    <h3 style="margin-top:0;"><?php esc_html_e('Template Overrides', 'tka-cookie-consent'); ?></h3>
                    <p class="tka-cc-help"><?php esc_html_e('Copy any file from the plugin’s templates/frontend/ directory into your theme to customize markup:', 'tka-cookie-consent'); ?></p>
                    <pre class="tka-cc-code-block">your-theme/tka-cookie-consent/banner.php
your-theme/tka-cookie-consent/cookie-table.php
your-theme/tka-cookie-consent/embed.php</pre>
                </div>
                <div>
                    <h3 style="margin-top:0;"><?php esc_html_e('JavaScript API & Script Exemption', 'tka-cookie-consent'); ?></h3>
                    <pre class="tka-cc-code-block">// Check or open preferences via JS
window.TKACookieConsent.hasConsent('analytics');
window.TKACookieConsent.openPreferences();

// Exempt a script from automatic blocking:
&lt;script src="/app.js" data-tka-ignore&gt;&lt;/script&gt;</pre>
                </div>
            </div>
        </div>
        <?php
    }

    private function renderLinkPickerScript(): void
    {
        if (!class_exists('_WP_Editors')) {
            require_once ABSPATH . WPINC . '/class-wp-editor.php';
        }
        echo '<div style="display:none;"><textarea id="tka-cc-wplink-dummy"></textarea></div>';
        \_WP_Editors::wp_link_dialog();
        ?>
        <script>
        jQuery(function ($) {
          let activeUrlInput = null;
          let activeLabelInput = null;

          $(document).on('click', '.tka-cc-pick-link', function (e) {
            e.preventDefault();
            const btn = $(this);
            activeUrlInput = $(btn.data('url-target'));
            activeLabelInput = btn.data('label-target') ? $(btn.data('label-target')) : null;

            if (typeof window.wpLink === 'undefined') {
              return;
            }

            window.wpLink.open('tka-cc-wplink-dummy');
            $('#wp-link-url').val(activeUrlInput.val() || '');
            if (activeLabelInput) {
              $('#wp-link-text').val(activeLabelInput.val() || '');
              $('.wp-link-text-field').show();
            } else {
              $('.wp-link-text-field').hide();
            }
          });

          $('#wp-link-submit').on('click', function (e) {
            if (!activeUrlInput) return;
            e.preventDefault();
            e.stopImmediatePropagation();

            const url = $('#wp-link-url').val();
            const text = $('#wp-link-text').val();
            activeUrlInput.val(url).trigger('change');
            if (activeLabelInput && text) {
              activeLabelInput.val(text).trigger('change');
            }

            window.wpLink.close();
            activeUrlInput = null;
            activeLabelInput = null;
          });

          $('#wp-link-cancel, #wp-link-close').on('click', function () {
            activeUrlInput = null;
            activeLabelInput = null;
          });
        });
        </script>
        <?php
    }

    public function handleSaveContent(): void
    {
        $this->verifyAdmin('tka_cc_save_content');
        $raw = is_array($_POST['site'] ?? null) ? wp_unslash($_POST['site']) : [];

        $clean = ['enabled' => true];
        foreach ($raw as $k => $v) {
            $clean[$k] = str_contains($k, 'Url') ? esc_url_raw((string) $v) : sanitize_textarea_field((string) $v);
        }

        $siteSettings = SettingsManager::get('siteSettings', []);
        $siteSettings['default'] = $clean;
        SettingsManager::update(['siteSettings' => $siteSettings]);

        wp_safe_redirect(admin_url('admin.php?page=tka-cookie-consent&tab=content&updated=1'));
        exit;
    }

    public function handleSaveRegistry(): void
    {
        $this->verifyAdmin('tka_cc_save_registry');
        $rawServices = is_array($_POST['services'] ?? null) ? wp_unslash($_POST['services']) : [];
        $services = [];

        foreach ($rawServices as $row) {
            $handle = sanitize_key((string) ($row['handle'] ?? ''));
            if ($handle === '') {
                continue;
            }
            $cookies = array_values(array_filter(array_map('trim', explode(',', (string) ($row['cookieNames'] ?? '')))));
            $patterns = array_values(array_filter(array_map('trim', explode(',', (string) ($row['scriptPatterns'] ?? '')))));

            $services[] = [
                'handle' => $handle,
                'category' => sanitize_key((string) ($row['category'] ?? 'analytics')),
                'type' => sanitize_key((string) ($row['type'] ?? 'http')),
                'provider' => sanitize_text_field((string) ($row['provider'] ?? '')),
                'privacyPolicyUrl' => esc_url_raw((string) ($row['privacyPolicyUrl'] ?? '')),
                'cookieNames' => $cookies,
                'scriptPatterns' => $patterns,
                'duration' => sanitize_text_field((string) ($row['duration'] ?? '')),
                'translations' => [
                    'en' => [
                        'name' => sanitize_text_field((string) ($row['name_en'] ?? $handle)),
                        'purpose' => sanitize_text_field((string) ($row['purpose_en'] ?? '')),
                    ],
                    'de' => [
                        'name' => sanitize_text_field((string) ($row['name_de'] ?? ($row['name_en'] ?? $handle))),
                        'purpose' => sanitize_text_field((string) ($row['purpose_de'] ?? ($row['purpose_en'] ?? ''))),
                    ],
                ],
            ];
        }

        SettingsManager::update(['services' => $services]);
        wp_safe_redirect(admin_url('admin.php?page=tka-cookie-consent&tab=registry&updated=1'));
        exit;
    }

    public function handleSaveAppearance(): void
    {
        $this->verifyAdmin('tka_cc_save_appearance');
        $raw = is_array($_POST['app'] ?? null) ? wp_unslash($_POST['app']) : [];

        $update = [
            'layoutPreset' => sanitize_key((string) ($raw['layoutPreset'] ?? 'card-bottom-right')),
            'colorScheme' => sanitize_key((string) ($raw['colorScheme'] ?? 'auto')),
            'showFloatingWidget' => !empty($raw['showFloatingWidget']),
            'floatingWidgetPosition' => sanitize_key((string) ($raw['floatingWidgetPosition'] ?? 'bottom-left')),
            'backdropOverlay' => !empty($raw['backdropOverlay']),
            'backdropBlur' => !empty($raw['backdropBlur']),
            'borderRadius' => sanitize_text_field((string) ($raw['borderRadius'] ?? '14px')),
            'fontFamily' => sanitize_text_field((string) ($raw['fontFamily'] ?? 'inherit')),
            'zIndex' => (int) ($raw['zIndex'] ?? 2147483000),
            'customCss' => wp_strip_all_tags((string) ($raw['customCss'] ?? '')),
        ];

        $colorKeys = [
            'lightBg', 'lightSurface', 'lightText', 'lightTextMuted', 'lightPrimary', 'lightPrimaryText',
            'lightSecondary', 'lightSecondaryText', 'lightBorder', 'lightAccent',
            'darkBg', 'darkSurface', 'darkText', 'darkTextMuted', 'darkPrimary', 'darkPrimaryText',
            'darkSecondary', 'darkSecondaryText', 'darkBorder', 'darkAccent',
        ];
        foreach ($colorKeys as $k) {
            if (!empty($raw[$k])) {
                $update[$k] = sanitize_hex_color((string) $raw[$k]) ?: sanitize_text_field((string) $raw[$k]);
            }
        }

        SettingsManager::update($update);
        wp_safe_redirect(admin_url('admin.php?page=tka-cookie-consent&tab=appearance&updated=1'));
        exit;
    }

    public function handleSaveSettings(): void
    {
        $this->verifyAdmin('tka_cc_save_settings');
        $raw = is_array($_POST['cfg'] ?? null) ? wp_unslash($_POST['cfg']) : [];

        SettingsManager::update([
            'enabled' => !empty($raw['enabled']),
            'hideForLoggedInAdmins' => !empty($raw['hideForLoggedInAdmins']),
            'hideForBots' => !empty($raw['hideForBots']),
            'defaultComplianceMode' => sanitize_key((string) ($raw['defaultComplianceMode'] ?? 'gdpr')),
            'geoCountryHeader' => sanitize_text_field((string) ($raw['geoCountryHeader'] ?? 'HTTP_CF_IPCOUNTRY')),
            'equalButtonProminence' => !empty($raw['equalButtonProminence']),
            'respectGpc' => !empty($raw['respectGpc']),
            'respectDnt' => !empty($raw['respectDnt']),
            'clearCookiesOnRevoke' => !empty($raw['clearCookiesOnRevoke']),
            'enableHtmlBlocker' => !empty($raw['enableHtmlBlocker']),
            'enableIframeBlocker' => !empty($raw['enableIframeBlocker']),
            'autoBlockScripts' => !empty($raw['autoBlockScripts']),
            'cacheCompatible' => !empty($raw['cacheCompatible']),
            'gtmAdvancedMode' => !empty($raw['gtmAdvancedMode']),
            'googleConsentModeV2' => !empty($raw['googleConsentModeV2']),
            'gcmAdsDataRedaction' => !empty($raw['gcmAdsDataRedaction']),
            'gcmUrlPassthrough' => !empty($raw['gcmUrlPassthrough']),
            'microsoftUetConsentMode' => !empty($raw['microsoftUetConsentMode']),
            'iabTcfV2' => !empty($raw['iabTcfV2']),
            'cookieName' => sanitize_key((string) ($raw['cookieName'] ?? SettingsManager::defaultCookieName())),
            'policyVersion' => max(1, (int) ($raw['policyVersion'] ?? 1)),
            'cookieExpiryDays' => max(1, (int) ($raw['cookieExpiryDays'] ?? 180)),
            'enableAuditLog' => !empty($raw['enableAuditLog']),
            'auditLogRetentionDays' => max(1, (int) ($raw['auditLogRetentionDays'] ?? 365)),
        ]);

        wp_safe_redirect(admin_url('admin.php?page=tka-cookie-consent&tab=settings&updated=1'));
        exit;
    }

    public function handleRegisterDetectedService(): void
    {
        $this->verifyAdmin('tka_cc_register_service');
        $handle = sanitize_key((string) ($_POST['handle'] ?? ''));
        $known = ServiceRegistry::knownSignatures();

        if (isset($known[$handle])) {
            $services = SettingsManager::getServices();
            $existing = array_column($services, 'handle');
            if (!in_array($handle, $existing, true)) {
                $services[] = $known[$handle];
                SettingsManager::update(['services' => $services]);
            }
        }

        wp_safe_redirect(admin_url('admin.php?page=tka-cookie-consent&tab=scanner&updated=1'));
        exit;
    }

    public function handleExportAuditCsv(): void
    {
        $this->verifyAdmin('tka_cc_export_audit');
        $logs = AuditLogService::queryLogs('', 5000);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="cookie-consent-audit-' . gmdate('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['id', 'created_at', 'consent_id', 'policy_version', 'compliance_mode', 'action', 'categories', 'gpc_signal', 'dnt_signal', 'country_code']);
        foreach ($logs as $row) {
            fputcsv($out, [
                $row['id'],
                $row['created_at'],
                $row['consent_id'],
                $row['policy_version'],
                $row['compliance_mode'],
                $row['action'],
                $row['categories'],
                $row['gpc_signal'],
                $row['dnt_signal'],
                $row['country_code'],
            ]);
        }
        fclose($out);
        exit;
    }

    public function handleCreatePolicyPage(): void
    {
        $this->verifyAdmin('tka_cc_create_policy_page');
        $res = PolicyGenerator::createDraftPolicyPage();
        if (!empty($res['edit_url'])) {
            wp_safe_redirect($res['edit_url']);
            exit;
        }
        wp_safe_redirect(admin_url('admin.php?page=tka-cookie-consent&tab=content'));
        exit;
    }

    public function handleLicenseAction(): void
    {
        $this->verifyAdmin('tka_cc_license_action');
        $cmd = sanitize_key((string) ($_POST['license_cmd'] ?? 'activate'));
        $key = sanitize_text_field((string) wp_unslash($_POST['license_key'] ?? ''));

        if ($cmd === 'deactivate') {
            Licensing::deactivate();
        } else {
            Licensing::activate($key);
        }

        wp_safe_redirect(admin_url('admin.php?page=tka-cookie-consent&tab=settings&updated=1'));
        exit;
    }

    private function verifyAdmin(string $nonceAction): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized', 'tka-cookie-consent'));
        }
        check_admin_referer($nonceAction);
    }
}
