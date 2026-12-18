<?php
/**
 * Plugin Name: Pytaro for WooCommerce
 * Plugin URI: https://pytaro.com/
 * Description: Adds the Pytaro AI shopping assistant to WooCommerce catalog pages after the store administrator enables it.
 * Version: 0.4.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: BGLAM sp. z o.o.
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: pytaro-for-woocommerce
 */

namespace Pytaro\WooCommerce\Integrated;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined('ABSPATH') || exit;

// The directory and legacy update packages share the same implementation.
if (defined('PYTARO_WOO_MAIN')) {
    return;
}

define('PYTARO_WOO_MAIN', __FILE__);
require_once __DIR__ . '/widget.php';
require_once __DIR__ . '/measurement.php';

add_filter('wp_consent_api_registered_' . plugin_basename(__FILE__), '__return_true');
add_action('before_woocommerce_init', static function () {
    if (class_exists(FeaturesUtil::class)) {
        FeaturesUtil::declare_compatibility('custom_order_tables', PYTARO_WOO_MAIN, true);
        FeaturesUtil::declare_compatibility('cart_checkout_blocks', PYTARO_WOO_MAIN, true);
    }
});

add_action('plugins_loaded', static function () {
    // A store that has accidentally installed a second, older base plugin
    // must never get two chat launchers or two analytics installations.
    if (!function_exists('Pytaro\WooCommerce\settings')) {
        add_filter('plugin_action_links_' . plugin_basename(PYTARO_WOO_MAIN), __NAMESPACE__ . '\settings_link');
        add_action('admin_init', __NAMESPACE__ . '\register_settings');
        add_action('admin_menu', __NAMESPACE__ . '\register_menu', 20);
        add_action('wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_widget_assets');
        add_action('wp_footer', __NAMESPACE__ . '\render_widget');
        add_filter('script_loader_tag', __NAMESPACE__ . '\configure_widget_script', 10, 2);
    } elseif (class_exists('Pytaro\Sales\Woo\Events', false)) {
        return;
    }
    // No legacy function aliases. The standalone add-on checks for the old
    // namespace explicitly and stays dormant when the base plugin is upgraded.
    new Events();
});
