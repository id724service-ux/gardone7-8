<?php
/**
 * SMS management class using Kavenegar API
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class WOL_SMS {
    
    private $api_key;
    private $api_url = 'https://api.kavenegar.com/v1/';
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->api_key = get_option('wol_kavenegar_api_key', '');
    }
    
    /**
     * Send SMS
     */
    public function send_sms($mobile, $message) {
        if (empty($this->api_key)) {
            return array(
                'success' => false,
                'message' => __('کلید API کاوه‌نگار تنظیم نشده است.', WOL_TEXT_DOMAIN)
            );
        }
        
        if (!get_option('wol_sms_enabled', 0)) {
            return array(
                'success' => false,
                'message' => __('ارسال پیامک غیرفعال است.', WOL_TEXT_DOMAIN)
            );
        }
        
        // Validate mobile number
        if (!$this->validate_mobile($mobile)) {
            return array(
                'success' => false,
                'message' => __('شماره موبایل نامعتبر است.', WOL_TEXT_DOMAIN)
            );
        }
        
        $url = $this->api_url . $this->api_key . '/sms/send.json';
        
        $data = array(
            'receptor' => $mobile,
            'message' => $message,
            'sender' => '10008663' // Default Kavenegar sender
        );
        
        $response = $this->make_request($url, $data);
        
        if ($response && isset($response['return']['status']) && $response['return']['status'] == 200) {
            return array(
                'success' => true,
                'message' => __('پیامک با موفقیت ارسال شد.', WOL_TEXT_DOMAIN),
                'data' => $response
            );
        } else {
            $error_message = isset($response['return']['message']) ? $response['return']['message'] : __('خطا در ارسال پیامک', WOL_TEXT_DOMAIN);
            return array(
                'success' => false,
                'message' => $error_message,
                'data' => $response
            );
        }
    }
    
    /**
     * Send prize notification SMS
     */
    public function send_prize_sms($name, $mobile, $prize) {
        $message_template = get_option('wol_sms_message', 'کاربر گرامی {{name}}، شما برنده "{{prize}}" شدید. با تشکر از خرید شما از فروشگاه.');
        
        $message = str_replace(
            array('{{name}}', '{{prize}}'),
            array($name, $prize),
            $message_template
        );
        
        return $this->send_sms($mobile, $message);
    }
    
    /**
     * Test SMS connection
     */
    public function test_connection() {
        if (empty($this->api_key)) {
            return array(
                'success' => false,
                'message' => __('لطفاً ابتدا کلید API را وارد کنید.', WOL_TEXT_DOMAIN)
            );
        }
        
        $url = $this->api_url . $this->api_key . '/account/info.json';
        
        $response = $this->make_request($url, array(), 'GET');
        
        if ($response && isset($response['return']['status']) && $response['return']['status'] == 200) {
            $credit = isset($response['entries']['remaincredit']) ? $response['entries']['remaincredit'] : 0;
            return array(
                'success' => true,
                'message' => sprintf(__('اتصال موفق! اعتبار باقی‌مانده: %s ریال', WOL_TEXT_DOMAIN), number_format($credit))
            );
        } else {
            $error_message = isset($response['return']['message']) ? $response['return']['message'] : __('خطا در اتصال به سرویس', WOL_TEXT_DOMAIN);
            return array(
                'success' => false,
                'message' => $error_message
            );
        }
    }
    
    /**
     * Validate Iranian mobile number
     */
    private function validate_mobile($mobile) {
        // Remove any non-digit characters
        $mobile = preg_replace('/[^0-9]/', '', $mobile);
        
        // Check if it starts with 09 and has exactly 11 digits
        return preg_match('/^09[0-9]{9}$/', $mobile);
    }
    
    /**
     * Make HTTP request to Kavenegar API
     */
    private function make_request($url, $data = array(), $method = 'POST') {
        $args = array(
            'method' => $method,
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/x-www-form-urlencoded'
            )
        );
        
        if ($method === 'POST' && !empty($data)) {
            $args['body'] = http_build_query($data);
        }
        
        $response = wp_remote_request($url, $args);
        
        if (is_wp_error($response)) {
            error_log('WOL SMS Error: ' . $response->get_error_message());
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $decoded = json_decode($body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('WOL SMS JSON Error: ' . json_last_error_msg());
            return false;
        }
        
        return $decoded;
    }
    
    /**
     * Get SMS status by message ID
     */
    public function get_sms_status($message_id) {
        if (empty($this->api_key)) {
            return false;
        }
        
        $url = $this->api_url . $this->api_key . '/sms/status.json';
        
        $data = array(
            'messageid' => $message_id
        );
        
        $response = $this->make_request($url, $data);
        
        return $response;
    }
}