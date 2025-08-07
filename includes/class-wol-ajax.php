<?php
/**
 * AJAX handler class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class WOL_Ajax {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_ajax_wol_register_participant', array($this, 'register_participant'));
        add_action('wp_ajax_nopriv_wol_register_participant', array($this, 'register_participant'));
        
        add_action('wp_ajax_wol_spin_wheel', array($this, 'spin_wheel'));
        add_action('wp_ajax_nopriv_wol_spin_wheel', array($this, 'spin_wheel'));
        
        add_action('wp_ajax_wol_get_prizes', array($this, 'get_prizes'));
        add_action('wp_ajax_nopriv_wol_get_prizes', array($this, 'get_prizes'));
        
        add_action('wp_ajax_wol_get_prize_data', array($this, 'get_prize_data'));
    }
    
    /**
     * Register participant
     */
    public function register_participant() {
        check_ajax_referer('wol_nonce', 'nonce');
        
        $name = sanitize_text_field($_POST['name']);
        $mobile = sanitize_text_field($_POST['mobile']);
        
        // Validate input
        if (empty($name)) {
            wp_send_json_error(__('لطفاً نام خود را وارد کنید.', WOL_TEXT_DOMAIN));
        }
        
        if (empty($mobile)) {
            wp_send_json_error(__('لطفاً شماره موبایل خود را وارد کنید.', WOL_TEXT_DOMAIN));
        }
        
        // Validate mobile format
        $mobile = preg_replace('/[^0-9]/', '', $mobile);
        if (!preg_match('/^09[0-9]{9}$/', $mobile)) {
            wp_send_json_error(__('شماره موبایل باید با ۰۹ شروع شده و ۱۱ رقم باشد.', WOL_TEXT_DOMAIN));
        }
        
        // Check if already registered today
        $existing = WOL_Database::get_participant_by_mobile_today($mobile);
        if ($existing) {
            wp_send_json_error(__('شما قبلاً امروز ثبت‌نام کرده‌اید.', WOL_TEXT_DOMAIN));
        }
        
        // Add participant
        $participant_data = array(
            'name' => $name,
            'mobile' => $mobile
        );
        
        $result = WOL_Database::add_participant($participant_data);
        
        if ($result) {
            wp_send_json_success(array(
                'message' => __('ثبت‌نام با موفقیت انجام شد! اکنون می‌توانید گردونه را بچرخانید.', WOL_TEXT_DOMAIN),
                'registered' => true
            ));
        } else {
            wp_send_json_error(__('خطا در ثبت‌نام. لطفاً مجدداً تلاش کنید.', WOL_TEXT_DOMAIN));
        }
    }
    
    /**
     * Spin wheel
     */
    public function spin_wheel() {
        check_ajax_referer('wol_nonce', 'nonce');
        
        $mobile = sanitize_text_field($_POST['mobile']);
        
        if (empty($mobile)) {
            wp_send_json_error(__('شماره موبایل یافت نشد.', WOL_TEXT_DOMAIN));
        }
        
        // Validate mobile format
        $mobile = preg_replace('/[^0-9]/', '', $mobile);
        if (!preg_match('/^09[0-9]{9}$/', $mobile)) {
            wp_send_json_error(__('شماره موبایل نامعتبر است.', WOL_TEXT_DOMAIN));
        }
        
        // Check if registered today
        $participant = WOL_Database::get_participant_by_mobile_today($mobile);
        if (!$participant) {
            wp_send_json_error(__('ابتدا باید ثبت‌نام کنید.', WOL_TEXT_DOMAIN));
        }
        
        // Check spin limit
        $max_spins = get_option('wol_max_spins_per_day', 1);
        if ($max_spins > 0) {
            $spins_count = WOL_Database::get_spins_count_today($mobile);
            if ($spins_count >= $max_spins) {
                wp_send_json_error(__('شما امروز حداکثر تعداد چرخش مجاز را انجام داده‌اید.', WOL_TEXT_DOMAIN));
            }
        }
        
        // Get active prizes
        $prizes = WOL_Database::get_active_prizes();
        if (empty($prizes)) {
            wp_send_json_error(__('در حال حاضر جایزه‌ای تعریف نشده است.', WOL_TEXT_DOMAIN));
        }
        
        // Select random prize based on probabilities
        $selected_prize = $this->select_random_prize($prizes);
        
        if (!$selected_prize) {
            wp_send_json_error(__('خطا در انتخاب جایزه.', WOL_TEXT_DOMAIN));
        }
        
        // Update participant with prize
        $update_result = WOL_Database::update_participant($participant['id'], array(
            'prize' => $selected_prize['title']
        ));
        
        if (!$update_result) {
            wp_send_json_error(__('خطا در ذخیره نتیجه.', WOL_TEXT_DOMAIN));
        }
        
        // Send SMS if enabled
        $sms_sent = false;
        if (get_option('wol_sms_enabled', 0)) {
            $sms = new WOL_SMS();
            $sms_result = $sms->send_prize_sms($participant['name'], $mobile, $selected_prize['title']);
            
            if ($sms_result['success']) {
                $sms_sent = true;
                WOL_Database::update_participant($participant['id'], array('sent_sms' => 'YES'));
            }
        }
        
        wp_send_json_success(array(
            'prize' => $selected_prize,
            'message' => sprintf(__('تبریک! شما برنده "%s" شدید!', WOL_TEXT_DOMAIN), $selected_prize['title']),
            'sms_sent' => $sms_sent
        ));
    }
    
    /**
     * Get prizes for wheel
     */
    public function get_prizes() {
        check_ajax_referer('wol_nonce', 'nonce');
        
        $prizes = WOL_Database::get_active_prizes();
        
        if (empty($prizes)) {
            wp_send_json_error(__('جایزه‌ای تعریف نشده است.', WOL_TEXT_DOMAIN));
        }
        
        // Format prizes for JavaScript
        $formatted_prizes = array();
        foreach ($prizes as $prize) {
            $formatted_prizes[] = array(
                'id' => $prize['id'],
                'title' => $prize['title'],
                'probability' => intval($prize['probability']),
                'fillStyle' => $prize['background_color'],
                'text' => $prize['title'],
                'textFillStyle' => $this->get_contrast_color($prize['background_color']),
                'textFontSize' => 14,
                'textOrientation' => 'horizontal',
                'textAlignment' => 'center'
            );
        }
        
        wp_send_json_success($formatted_prizes);
    }
    
    /**
     * Get prize data for admin
     */
    public function get_prize_data() {
        check_ajax_referer('wol_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('شما مجوز انجام این عملیات را ندارید.', WOL_TEXT_DOMAIN));
        }
        
        $id = intval($_POST['id']);
        $prize = WOL_Database::get_prize($id);
        
        if ($prize) {
            wp_send_json_success($prize);
        } else {
            wp_send_json_error(__('جایزه یافت نشد.', WOL_TEXT_DOMAIN));
        }
    }
    
    /**
     * Select random prize based on probabilities
     */
    private function select_random_prize($prizes) {
        if (empty($prizes)) {
            return null;
        }
        
        // Calculate total probability
        $total_probability = 0;
        foreach ($prizes as $prize) {
            $total_probability += intval($prize['probability']);
        }
        
        if ($total_probability <= 0) {
            return null;
        }
        
        // Generate random number
        $random = mt_rand(1, $total_probability);
        
        // Select prize based on probability
        $current_probability = 0;
        foreach ($prizes as $prize) {
            $current_probability += intval($prize['probability']);
            if ($random <= $current_probability) {
                return $prize;
            }
        }
        
        // Fallback to first prize
        return $prizes[0];
    }
    
    /**
     * Get contrast color for text
     */
    private function get_contrast_color($hex_color) {
        // Remove # if present
        $hex_color = ltrim($hex_color, '#');
        
        // Convert to RGB
        $r = hexdec(substr($hex_color, 0, 2));
        $g = hexdec(substr($hex_color, 2, 2));
        $b = hexdec(substr($hex_color, 4, 2));
        
        // Calculate luminance
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
        
        // Return white for dark colors, black for light colors
        return $luminance > 0.5 ? '#000000' : '#ffffff';
    }
}