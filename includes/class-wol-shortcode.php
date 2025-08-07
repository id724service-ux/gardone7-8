<?php
/**
 * Shortcode handler class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class WOL_Shortcode {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_shortcode('wheel_of_luck', array($this, 'wheel_of_luck_shortcode'));
    }
    
    /**
     * Handle [wheel_of_luck] shortcode
     */
    public function wheel_of_luck_shortcode($atts) {
        // Check if there are active prizes
        $prizes = WOL_Database::get_active_prizes();
        if (empty($prizes)) {
            if (current_user_can('manage_options')) {
                return WOL_Frontend::show_error_message(__('هیچ جایزه فعالی تعریف نشده است. لطفاً از پنل مدیریت جوایز اضافه کنید.', WOL_TEXT_DOMAIN));
            } else {
                return WOL_Frontend::show_info_message(__('در حال حاضر قرعه‌کشی در دسترس نمی‌باشد.', WOL_TEXT_DOMAIN));
            }
        }
        
        // Parse shortcode attributes
        $atts = shortcode_atts(array(
            'width' => '500',
            'height' => '500',
            'show_title' => 'true',
            'title' => __('گردونه شانس', WOL_TEXT_DOMAIN)
        ), $atts, 'wheel_of_luck');
        
        $output = '';
        
        // Add title if enabled
        if ($atts['show_title'] === 'true' && !empty($atts['title'])) {
            $output .= '<div class="wol-shortcode-title"><h2>' . esc_html($atts['title']) . '</h2></div>';
        }
        
        // Create frontend instance and display wheel
        $frontend = new WOL_Frontend();
        $output .= $frontend->display_wheel($atts);
        
        return $output;
    }
}