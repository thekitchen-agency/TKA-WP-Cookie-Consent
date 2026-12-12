<?php

namespace Tka\CookieConsent\Frontend;

use Tka\CookieConsent\Services\AuditLogService;
use Tka\CookieConsent\Services\ComplianceService;
use Tka\CookieConsent\Settings\SettingsManager;

if (!defined('WPINC')) {
    die;
}

/**
 * Frontend Banner, Head Consent Mode v2 / Auto-Blocker, Cookie Table & Embed Renderer.
 */
class Renderer
{
    private static bool $headInjected = false;

    public static function shouldRender(): bool
    {
        if (is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return false;
        }

        $settings = SettingsManager::getAll();
        if (empty($settings['enabled'])) {
            return false;
        }

        $siteConfig = SettingsManager::getSiteConfig();
        if (isset($siteConfig['enabled']) && !$siteConfig['enabled']) {
            return false;
        }

        if (!empty($settings['hideForLoggedInAdmins']) && current_user_can('manage_options')) {
            return false;
        }

        if (!empty($settings['hideForBots'])) {
            $ua = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
            if ($ua !== '' && preg_match('/(bot|crawl|spider|slurp|lighthouse|pagespeed|gtmetrix|headless)/i', $ua)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Inject early <head> Consent Mode v2, UET, TCF v2.2, Auto-Blocker & CSS variables.
     */
    public static function injectHeadAssets(): void
    {
        if (self::$headInjected || !self::shouldRender()) {
            return;
        }
        self::$headInjected = true;

        $settings = SettingsManager::getAll();
        $complianceMode = ComplianceService::resolveComplianceMode();
        $categories = ComplianceService::getLocalizedCategories();
        $services = ComplianceService::getLocalizedServices();

        $gcmCategoryMap = [];
        foreach ($categories as $cat) {
            foreach (($cat['gcmSignals'] ?? []) as $signal) {
                $gcmCategoryMap[$signal] = $cat['handle'];
            }
        }

        $blockRules = [];
        $cookieMap = [];
        foreach ($services as $svc) {
            foreach (($svc['scriptPatterns'] ?? []) as $pattern) {
                if ($pattern !== '') {
                    $blockRules[] = [
                        'pattern' => $pattern,
                        'category' => $svc['category'],
                        'service' => $svc['handle'],
                    ];
                }
            }
            foreach (($svc['cookieNames'] ?? []) as $cookiePattern) {
                if ($cookiePattern !== '') {
                    $cookieMap[] = [
                        'pattern' => $cookiePattern,
                        'category' => $svc['category'],
                        'service' => $svc['handle'],
                    ];
                }
            }
        }

        $clientConfig = [
            'language' => SettingsManager::getCurrentLanguage(),
            'cookieName' => (string) $settings['cookieName'],
            'cookieExpiryDays' => (int) $settings['cookieExpiryDays'],
            'cookieRejectedExpiryDays' => (int) $settings['cookieRejectedExpiryDays'],
            'cookieDomain' => (string) $settings['cookieDomain'],
            'cookiePath' => (string) ($settings['cookiePath'] ?: '/'),
            'cookieSameSite' => (string) ($settings['cookieSameSite'] ?: 'Lax'),
            'policyVersion' => (int) $settings['policyVersion'],
            'complianceMode' => $complianceMode,
            'respectGpc' => (bool) $settings['respectGpc'],
            'respectDnt' => (bool) $settings['respectDnt'],
            'serverGpc' => ComplianceService::hasServerGpcSignal(),
            'serverDnt' => ComplianceService::hasServerDntSignal(),
            'googleConsentModeV2' => (bool) $settings['googleConsentModeV2'],
            'gcmWaitForUpdate' => (int) $settings['gcmWaitForUpdate'],
            'gcmUrlPassthrough' => (bool) $settings['gcmUrlPassthrough'],
            'gcmAdsDataRedaction' => (bool) $settings['gcmAdsDataRedaction'],
            'gcmCategoryMap' => $gcmCategoryMap,
            'microsoftUetConsentMode' => (bool) $settings['microsoftUetConsentMode'],
            'iabTcfV2' => (bool) $settings['iabTcfV2'],
            'iabCmpId' => (int) $settings['iabCmpId'],
            'iabCmpVersion' => (int) $settings['iabCmpVersion'],
            'autoBlockScripts' => (bool) $settings['autoBlockScripts'],
            'clearCookiesOnRevoke' => (bool) $settings['clearCookiesOnRevoke'],
            'enableAuditLog' => (bool) $settings['enableAuditLog'],
            'logEndpoint' => esc_url_raw(rest_url(AuditLogService::REST_NAMESPACE . '/log')),
            'categories' => array_map(static fn(array $c) => [
                'handle' => $c['handle'],
                'required' => $c['required'],
                'defaultEnabled' => $c['defaultEnabled'],
            ], $categories),
            'blockRules' => $blockRules,
            'cookieMap' => $cookieMap,
        ];

        $jsonConfig = wp_json_encode($clientConfig, JSON_UNESCAPED_SLASHES);

        echo self::buildThemeTokenStyleTag($settings) . "\n";
        echo "<script id=\"tka-cookie-consent-head\" data-tka-ignore=\"true\">\n";
        echo <<<JS
(function(){
  window.TKACookieMonsterConfig = {$jsonConfig};
  var cfg = window.TKACookieMonsterConfig;
  var saved = null;
  var getCk = function(n){
    try {
      var m = document.cookie.match(new RegExp('(?:^|; )' + n.replace(/([.\$?*|{}\\(\\)\\[\\]\\\\\\/\\+^])/g, '\\\\\$1') + '=([^;]*)'));
      return m ? decodeURIComponent(m[1]) : null;
    } catch(e){ return null; }
  };
  try {
    var raw = getCk(cfg.cookieName);
    if (raw) {
      var parsed = JSON.parse(raw);
      if (parsed && parsed.version === cfg.policyVersion) { saved = parsed; }
    } else {
      var stat = getCk('wp_consent_statistics');
      var mkt = getCk('wp_consent_marketing');
      var pref = getCk('wp_consent_preferences');
      if (stat !== null || mkt !== null || pref !== null) {
        saved = { categories: { necessary: true, preferences: pref === 'allow', analytics: stat === 'allow', marketing: mkt === 'allow' } };
      }
    }
  } catch (e) {}

  var gpc = Boolean((cfg.respectGpc && (navigator.globalPrivacyControl === true || cfg.serverGpc)) || (cfg.respectDnt && (navigator.doNotTrack === '1' || cfg.serverDnt)));
  var isOptOut = cfg.complianceMode === 'ccpa';
  var initialCats = { necessary: true };
  for (var i = 0; i < cfg.categories.length; i++) {
    var c = cfg.categories[i];
    if (c.required) { initialCats[c.handle] = true; }
    else if (saved && saved.categories && typeof saved.categories[c.handle] === 'boolean') { initialCats[c.handle] = saved.categories[c.handle]; }
    else if (isOptOut) { initialCats[c.handle] = (gpc && c.handle === 'marketing') ? false : true; }
    else { initialCats[c.handle] = false; }
  }
  window.__tkaInitialCategories = initialCats;

  if (cfg.googleConsentModeV2) {
    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function(){ window.dataLayer.push(arguments); };
    var gState = function(sig) {
      var ch = (cfg.gcmCategoryMap && cfg.gcmCategoryMap[sig]) || (sig === 'analytics_storage' ? 'analytics' : (sig === 'functionality_storage' || sig === 'personalization_storage' ? 'preferences' : 'marketing'));
      return initialCats[ch] ? 'granted' : 'denied';
    };
    window.gtag('consent', 'default', {
      ad_storage: gState('ad_storage'),
      ad_user_data: gState('ad_user_data'),
      ad_personalization: gState('ad_personalization'),
      analytics_storage: gState('analytics_storage'),
      functionality_storage: gState('functionality_storage'),
      personalization_storage: gState('personalization_storage'),
      security_storage: 'granted',
      wait_for_update: cfg.gcmWaitForUpdate || 500
    });
    if (cfg.gcmAdsDataRedaction) { window.gtag('set', 'ads_data_redaction', true); }
    if (cfg.gcmUrlPassthrough) { window.gtag('set', 'url_passthrough', true); }
  }

  if (cfg.microsoftUetConsentMode) {
    window.uetq = window.uetq || [];
    window.uetq.push('consent', 'default', { ad_storage: initialCats.marketing ? 'granted' : 'denied' });
  }

  if (cfg.iabTcfV2 && typeof window.__tcfapi !== 'function') {
    var tcfQueue = [];
    window.__tcfapi = function(cmd, version, cb) {
      if (cmd === 'ping') {
        if (typeof cb === 'function') cb({ gdprApplies: cfg.complianceMode !== 'ccpa', cmpLoaded: true, cmpStatus: 'loaded', displayStatus: saved ? 'hidden' : 'visible', apiVersion: '2.2', cmpVersion: cfg.iabCmpVersion, cmpId: cfg.iabCmpId });
      } else if (cmd === 'getTCData' || cmd === 'addEventListener') {
        var tcData = { tcString: '', tcfPolicyVersion: 4, cmpId: cfg.iabCmpId, cmpVersion: cfg.iabCmpVersion, gdprApplies: cfg.complianceMode !== 'ccpa', eventStatus: saved ? 'useractioncomplete' : 'tcloaded', cmpStatus: 'loaded', listenerId: tcfQueue.length + 1, purpose: { consents: { 1: true, 2: !!initialCats.marketing, 3: !!initialCats.marketing, 4: !!initialCats.marketing, 5: !!initialCats.preferences, 6: !!initialCats.preferences, 7: !!initialCats.analytics, 8: !!initialCats.analytics, 9: !!initialCats.analytics, 10: !!initialCats.marketing } } };
        if (cmd === 'addEventListener') tcfQueue.push(cb);
        if (typeof cb === 'function') cb(tcData, true);
      } else if (cmd === 'removeEventListener') {
        if (typeof cb === 'function') cb(true);
      }
    };
    window.__tkaTcfListeners = tcfQueue;
  }

  if (cfg.autoBlockScripts && cfg.blockRules && cfg.blockRules.length > 0) {
    var matchRule = function(url) {
      if (!url) return null;
      var u = String(url).toLowerCase();
      for (var j = 0; j < cfg.blockRules.length; j++) {
        var r = cfg.blockRules[j];
        if (r.pattern && u.indexOf(String(r.pattern).toLowerCase()) !== -1) return r;
      }
      return null;
    };
    var isAllowed = function(rule) {
      if (!rule) return true;
      var live = window.TKACookieMonster && typeof window.TKACookieMonster.hasConsent === 'function';
      if (live) return window.TKACookieMonster.hasConsent(rule.service || rule.category);
      return !!initialCats[rule.category];
    };
    var origCreate = document.createElement.bind(document);
    document.createElement = function(tagName, options) {
      var el = origCreate(tagName, options);
      if (String(tagName).toLowerCase() === 'script') {
        var desc = Object.getOwnPropertyDescriptor(HTMLScriptElement.prototype, 'src');
        if (desc && desc.set) {
          Object.defineProperty(el, 'src', {
            configurable: true,
            get: function(){ return desc.get.call(el); },
            set: function(val) {
              var rule = matchRule(val);
              if (rule && !el.hasAttribute('data-cm-unblocked') && !el.hasAttribute('data-tka-ignore') && !isAllowed(rule)) {
                el.type = 'text/plain';
                el.setAttribute('data-cookie-category', rule.category);
                if (rule.service) el.setAttribute('data-cookie-service', rule.service);
                el.setAttribute('data-cm-src', val);
                return;
              }
              desc.set.call(el, val);
            }
          });
        }
      }
      return el;
    };
    var observer = new MutationObserver(function(mutations) {
      for (var m = 0; m < mutations.length; m++) {
        var added = mutations[m].addedNodes;
        for (var n = 0; n < added.length; n++) {
          var node = added[n];
          if (node && node.tagName === 'SCRIPT' && node.src && !node.hasAttribute('data-cm-unblocked') && !node.hasAttribute('data-tka-ignore') && !node.hasAttribute('data-cm-ignore')) {
            var rule = matchRule(node.src);
            if (rule && !isAllowed(rule)) {
              node.type = 'text/plain';
              node.setAttribute('data-cookie-category', rule.category);
              if (rule.service) node.setAttribute('data-cookie-service', rule.service);
              node.setAttribute('data-cm-src', node.src);
              node.removeAttribute('src');
            }
          }
        }
      }
    });
    observer.observe(document.documentElement, { childList: true, subtree: true });
    window.__tkaMutationObserver = observer;
  }
})();
JS;
        echo "\n</script>\n";
    }

    /**
     * Build CSS Custom Properties style tag with legacy --tka-cb-* fallbacks.
     */
    private static function buildThemeTokenStyleTag(array $settings): string
    {
        $lightVars = sprintf(
            "--cm-bg:var(--tka-cb-bg,%s);--cm-surface:%s;--cm-text:var(--tka-cb-text,%s);--cm-text-muted:%s;--cm-primary:var(--tka-cb-btn-primary-bg,%s);--cm-primary-text:var(--tka-cb-btn-primary-text,%s);--cm-secondary:var(--tka-cb-btn-secondary-bg,%s);--cm-secondary-text:var(--tka-cb-btn-secondary-text,%s);--cm-border:var(--tka-cb-border,%s);--cm-accent:%s;",
            esc_attr($settings['lightBg']),
            esc_attr($settings['lightSurface']),
            esc_attr($settings['lightText']),
            esc_attr($settings['lightTextMuted']),
            esc_attr($settings['lightPrimary']),
            esc_attr($settings['lightPrimaryText']),
            esc_attr($settings['lightSecondary']),
            esc_attr($settings['lightSecondaryText']),
            esc_attr($settings['lightBorder']),
            esc_attr($settings['lightAccent'])
        );

        $darkVars = sprintf(
            "--cm-bg:%s;--cm-surface:%s;--cm-text:%s;--cm-text-muted:%s;--cm-primary:%s;--cm-primary-text:%s;--cm-secondary:%s;--cm-secondary-text:%s;--cm-border:%s;--cm-accent:%s;",
            esc_attr($settings['darkBg']),
            esc_attr($settings['darkSurface']),
            esc_attr($settings['darkText']),
            esc_attr($settings['darkTextMuted']),
            esc_attr($settings['darkPrimary']),
            esc_attr($settings['darkPrimaryText']),
            esc_attr($settings['darkSecondary']),
            esc_attr($settings['darkSecondaryText']),
            esc_attr($settings['darkBorder']),
            esc_attr($settings['darkAccent'])
        );

        $shared = sprintf(
            "--cm-radius:var(--tka-cb-radius,%s);--cm-font-family:var(--tka-cb-font,%s);--cm-z-index:%d;",
            esc_attr($settings['borderRadius']),
            esc_attr($settings['fontFamily']),
            (int) $settings['zIndex']
        );

        $scheme = $settings['colorScheme'] ?? 'auto';
        if ($scheme === 'dark') {
            $css = ":root{{$shared}{$darkVars}}";
        } elseif ($scheme === 'light') {
            $css = ":root{{$shared}{$lightVars}}";
        } else {
            $css = ":root{{$shared}{$lightVars}}@media(prefers-color-scheme:dark){:root{{$darkVars}}}";
        }

        if (!empty($settings['customCss'])) {
            $css .= "\n" . wp_strip_all_tags((string) $settings['customCss']);
        }

        return '<style id="cm-theme-tokens">' . $css . '</style>';
    }

    /**
     * Render the banner, modal, and floating widget HTML in wp_footer.
     */
    public static function renderBanner(): void
    {
        if (!self::shouldRender()) {
            return;
        }

        echo self::locateTemplate('banner', [
            'settings' => SettingsManager::getAll(),
            'siteConfig' => SettingsManager::getSiteConfig(),
            'categories' => ComplianceService::getLocalizedCategories(),
            'complianceMode' => ComplianceService::resolveComplianceMode(),
            'serverGpc' => ComplianceService::hasServerGpcSignal(),
        ]);
    }

    /**
     * Render the semantic Cookie Declaration Table.
     */
    public static function renderCookieTable(
        ?string $categoryHandle = null,
        bool $showDescription = true,
        bool $showManageButton = true
    ): string {
        $categories = ComplianceService::getLocalizedCategories();

        if ($categoryHandle !== null && $categoryHandle !== '') {
            $normalized = SettingsManager::mapCategoryFromWp($categoryHandle);
            $categories = array_values(array_filter(
                $categories,
                static fn(array $c) => $c['handle'] === $normalized
            ));
        }

        return self::locateTemplate('cookie-table', [
            'categories' => $categories,
            'siteConfig' => SettingsManager::getSiteConfig(),
            'showDescription' => $showDescription,
            'showManageButton' => $showManageButton,
        ]);
    }

    /**
     * Render a two-click external media embed placeholder.
     */
    public static function renderEmbed(string $embedUrl, string $category = 'preferences', array $options = []): string
    {
        $siteConfig = SettingsManager::getSiteConfig();
        $providerName = $options['provider'] ?? self::guessProviderName($embedUrl);
        $serviceHandle = $options['service'] ?? 'external_media';
        $title = $options['title'] ?? (($siteConfig['embedBlockedTitle'] ?? 'External Content Blocked') . ' (' . $providerName . ')');
        $description = $options['description'] ?? ($siteConfig['embedBlockedDescription'] ?? '');
        $aspectRatio = $options['aspectRatio'] ?? '16 / 9';
        $iframeTitle = $options['iframeTitle'] ?? ($providerName . ' Embedded Content');

        return self::locateTemplate('embed', [
            'embedUrl' => $embedUrl,
            'category' => SettingsManager::mapCategoryFromWp($category),
            'service' => $serviceHandle,
            'provider' => $providerName,
            'title' => $title,
            'description' => $description,
            'aspectRatio' => $aspectRatio,
            'iframeTitle' => $iframeTitle,
            'siteConfig' => $siteConfig,
        ]);
    }

    /**
     * Render a trigger button to re-open Cookie Preferences.
     */
    public static function renderTriggerButton(?string $label = null, string $class = 'cm-trigger-link'): string
    {
        $siteConfig = SettingsManager::getSiteConfig();
        $text = $label ?: ($siteConfig['floatingWidgetLabel'] ?? __('Cookie Settings', 'tka-cookie-consent'));
        return sprintf(
            '<button type="button" class="%s" data-cookie-monster-open="true">%s</button>',
            esc_attr($class),
            esc_html($text)
        );
    }

    /**
     * Load template from theme override (`tka-cookie-consent/*.php`) or plugin fallback.
     */
    private static function locateTemplate(string $name, array $vars = []): string
    {
        $candidates = [
            get_stylesheet_directory() . '/tka-cookie-consent/' . $name . '.php',
            get_template_directory() . '/tka-cookie-consent/' . $name . '.php',
            TKA_COOKIE_CONSENT_PATH . 'templates/frontend/' . $name . '.php',
        ];

        $templatePath = null;
        foreach ($candidates as $path) {
            if (file_exists($path)) {
                $templatePath = $path;
                break;
            }
        }

        if ($templatePath === null) {
            return '';
        }

        extract($vars, EXTR_SKIP);
        ob_start();
        include $templatePath;
        return (string) ob_get_clean();
    }

    public static function guessProviderName(string $url): string
    {
        $u = strtolower($url);
        if (str_contains($u, 'youtube.com') || str_contains($u, 'youtube-nocookie.com') || str_contains($u, 'youtu.be')) {
            return 'YouTube';
        }
        if (str_contains($u, 'vimeo.com')) {
            return 'Vimeo';
        }
        if (str_contains($u, 'google.com/maps') || str_contains($u, 'maps.google')) {
            return 'Google Maps';
        }
        if (str_contains($u, 'spotify.com')) {
            return 'Spotify';
        }
        if (str_contains($u, 'soundcloud.com')) {
            return 'SoundCloud';
        }
        $host = wp_parse_url($url, PHP_URL_HOST);
        return is_string($host) && $host !== '' ? preg_replace('/^www\./i', '', $host) : 'External Provider';
    }
}
