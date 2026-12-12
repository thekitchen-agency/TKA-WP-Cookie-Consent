<?php
/**
 * Plugin Name:       TKA Cookie Consent
 * Description:       World-wide compliant Cookie Consent, Script Blocker, Audit Log & Cookie Policy plugin (GDPR, revDSG, CCPA, GCM v2, WP Consent API).
 * Version:           2.0.0
 * Author:            The Kitchen Agency
 * Author URI:        https://thekitchen.agency
 * License:           MIT
 * Text Domain:       tka-cookie-consent
 * Domain Path:       /languages
 * Requires PHP:      8.2
 */

if (!defined('WPINC')) {
    die;
}

define('TKA_COOKIE_CONSENT_VERSION', '2.0.0');
define('TKA_COOKIE_CONSENT_PATH', plugin_dir_path(__FILE__));
define('TKA_COOKIE_CONSENT_URL', plugin_dir_url(__FILE__));

spl_autoload_register(function ($class) {
    $prefix = 'Tka\\CookieConsent\\';
    $base_dir = TKA_COOKIE_CONSENT_PATH . 'includes/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

add_action('plugins_loaded', function () {
    Tka\CookieConsent\ConsentAPI::init();
    Tka\CookieConsent\Plugin::getInstance()->run();
});

add_action('init', function () {
    load_plugin_textdomain('tka-cookie-consent', false, dirname(plugin_basename(__FILE__)) . '/languages');
});
