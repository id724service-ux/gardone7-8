<?php
/**
 * Plugin Name: Used Laptop Pricer
 * Description: Minimal fields, no default data. Calculate used laptop prices with admin-configurable weights, import/export, REST API, and desktop integration.
 * Version: 1.0.0
 * Author: hoseinmos
 * Text Domain: used-laptop-pricer
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

// Constants
define('ULP_PLUGIN_FILE', __FILE__);
define('ULP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ULP_PLUGIN_URL', plugin_dir_url(__FILE__));

define('ULP_VERSION', '1.0.0');

// Composer autoload
$autoload = ULP_PLUGIN_DIR . 'vendor/autoload.php';
if (file_exists($autoload)) { require_once $autoload; }

autoload_ulp();

function autoload_ulp(): void {
    // Simple autoloader for classes in includes/
    spl_autoload_register(function ($class) {
        if (strpos($class, 'ULP_') !== 0) {
            return;
        }
        $file = ULP_PLUGIN_DIR . 'includes/' . 'class-' . strtolower(str_replace('_', '-', $class)) . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    });
}

function ulp_init_plugin(): void {
    load_plugin_textdomain('used-laptop-pricer', false, dirname(plugin_basename(__FILE__)) . '/languages');

    $plugin = new ULP_Plugin();
    $plugin->init();
}
add_action('plugins_loaded', 'ulp_init_plugin');

register_activation_hook(__FILE__, function () {
    $plugin = new ULP_Plugin();
    $plugin->on_activate();
});

register_deactivation_hook(__FILE__, function () {
    $plugin = new ULP_Plugin();
    $plugin->on_deactivate();
});