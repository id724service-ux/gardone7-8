<?php
/**
 * Plugin Name: Wheel of Luck (گردونه شانس)
 * Plugin URI: https://github.com/hoseinmos/wheel-of-luck-hazeri
 * Description: یک افزونه وردپرس حرفه‌ای برای گردونه شانس با قابلیت ثبت‌نام، ارسال پیامک و مدیریت جوایز
 * Version: 1.0.0
 * Author: hoseinmos
 * Author URI: https://github.com/hoseinmos
 * Text Domain: wheel-of-luck-hazeri
 * Domain Path: /languages
 * Requires at least: 5.5
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WOL_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WOL_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('WOL_PLUGIN_VERSION', '1.0.0');
define('WOL_TEXT_DOMAIN', 'wheel-of-luck-hazeri');

/**
 * Main Wheel of Luck Plugin Class
 */
class WheelOfLuckHazeri {
    
    /**
     * Plugin instance
     */
    private static $instance = null;
    
    /**
     * Get plugin instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->load_dependencies();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        require_once WOL_PLUGIN_PATH . 'includes/class-wol-database.php';
        require_once WOL_PLUGIN_PATH . 'includes/class-wol-admin.php';
        require_once WOL_PLUGIN_PATH . 'includes/class-wol-frontend.php';
        require_once WOL_PLUGIN_PATH . 'includes/class-wol-ajax.php';
        require_once WOL_PLUGIN_PATH . 'includes/class-wol-sms.php';
        require_once WOL_PLUGIN_PATH . 'includes/class-wol-shortcode.php';
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        WOL_Database::create_tables();
        WOL_Database::insert_default_data();
        
        // Set default options
        $default_options = array(
            'wol_max_spins_per_day' => 1,
            'wol_sms_enabled' => 0,
            'wol_kavenegar_api_key' => '',
            'wol_sms_message' => 'کاربر گرامی {{name}}، شما برنده "{{prize}}" شدید. با تشکر از خرید شما از فروشگاه.',
            'wol_wheel_theme_color' => '#3498db'
        );
        
        foreach ($default_options as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
            }
        }
        
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    /**
     * Load text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain(WOL_TEXT_DOMAIN, false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Initialize classes
        new WOL_Admin();
        new WOL_Frontend();
        new WOL_Ajax();
        new WOL_SMS();
        new WOL_Shortcode();
    }
    
    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_frontend_scripts() {
        if (is_admin()) {
            return;
        }
        
        wp_enqueue_style('wol-frontend', WOL_PLUGIN_URL . 'assets/css/frontend.css', array(), WOL_PLUGIN_VERSION);
        wp_enqueue_script('wol-winwheel', WOL_PLUGIN_URL . 'assets/js/Winwheel.js', array(), WOL_PLUGIN_VERSION, true);
        wp_enqueue_script('wol-tweenmax', WOL_PLUGIN_URL . 'assets/js/TweenMax.min.js', array(), WOL_PLUGIN_VERSION, true);
        wp_enqueue_script('wol-confetti', WOL_PLUGIN_URL . 'assets/js/confetti.js', array(), WOL_PLUGIN_VERSION, true);
        wp_enqueue_script('wol-frontend', WOL_PLUGIN_URL . 'assets/js/frontend.js', array('jquery', 'wol-winwheel', 'wol-tweenmax', 'wol-confetti'), WOL_PLUGIN_VERSION, true);
        
        // Localize script
        wp_localize_script('wol-frontend', 'wol_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wol_nonce'),
            'messages' => array(
                'loading' => __('در حال بارگذاری...', WOL_TEXT_DOMAIN),
                'success_register' => __('ثبت‌نام با موفقیت انجام شد!', WOL_TEXT_DOMAIN),
                'error_mobile' => __('شماره موبایل وارد شده صحیح نمی‌باشد.', WOL_TEXT_DOMAIN),
                'error_name' => __('لطفاً نام خود را وارد کنید.', WOL_TEXT_DOMAIN),
                'error_already_registered' => __('شما قبلاً امروز ثبت‌نام کرده‌اید.', WOL_TEXT_DOMAIN),
                'error_max_spins' => __('شما امروز حداکثر تعداد چرخش مجاز را انجام داده‌اید.', WOL_TEXT_DOMAIN),
                'congratulations' => __('تبریک!', WOL_TEXT_DOMAIN),
                'you_won' => __('شما برنده شدید:', WOL_TEXT_DOMAIN),
                'spin_button' => __('چرخاندن گردونه', WOL_TEXT_DOMAIN),
                'register_first' => __('ابتدا ثبت‌نام کنید', WOL_TEXT_DOMAIN)
            )
        ));
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'wheel-of-luck') === false) {
            return;
        }
        
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
        wp_enqueue_style('wol-admin', WOL_PLUGIN_URL . 'assets/css/admin.css', array(), WOL_PLUGIN_VERSION);
        wp_enqueue_script('wol-admin', WOL_PLUGIN_URL . 'assets/js/admin.js', array('jquery', 'wp-color-picker'), WOL_PLUGIN_VERSION, true);
        
        wp_localize_script('wol-admin', 'wol_admin_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wol_admin_nonce'),
            'messages' => array(
                'confirm_delete' => __('آیا مطمئن هستید که می‌خواهید این آیتم را حذف کنید؟', WOL_TEXT_DOMAIN),
                'saved' => __('تنظیمات ذخیره شد.', WOL_TEXT_DOMAIN),
                'error' => __('خطایی رخ داده است.', WOL_TEXT_DOMAIN)
            )
        ));
    }
}

// Initialize the plugin
WheelOfLuckHazeri::get_instance();