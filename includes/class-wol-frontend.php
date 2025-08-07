<?php
/**
 * Frontend display class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class WOL_Frontend {
    
    /**
     * Constructor
     */
    public function __construct() {
        // Frontend hooks can be added here if needed
    }
    
    /**
     * Display wheel of luck interface
     */
    public function display_wheel($atts = array()) {
        $atts = shortcode_atts(array(
            'width' => '500',
            'height' => '500'
        ), $atts);
        
        ob_start();
        ?>
        <div class="wol-container">
            <div class="wol-registration-section" id="wol-registration-section">
                <h3><?php _e('برای شرکت در قرعه‌کشی ثبت‌نام کنید', WOL_TEXT_DOMAIN); ?></h3>
                
                <form id="wol-registration-form" class="wol-form">
                    <div class="wol-form-group">
                        <label for="wol-name"><?php _e('نام و نام خانوادگی:', WOL_TEXT_DOMAIN); ?></label>
                        <input type="text" id="wol-name" name="name" required>
                    </div>
                    
                    <div class="wol-form-group">
                        <label for="wol-mobile"><?php _e('شماره موبایل:', WOL_TEXT_DOMAIN); ?></label>
                        <input type="tel" id="wol-mobile" name="mobile" placeholder="09xxxxxxxxx" pattern="09[0-9]{9}" required>
                        <small class="wol-help-text"><?php _e('شماره موبایل باید با ۰۹ شروع شده و ۱۱ رقم باشد', WOL_TEXT_DOMAIN); ?></small>
                    </div>
                    
                    <button type="submit" class="wol-btn wol-btn-primary">
                        <span class="wol-btn-text"><?php _e('ثبت‌نام', WOL_TEXT_DOMAIN); ?></span>
                        <span class="wol-loading" style="display: none;">
                            <i class="wol-spinner"></i>
                            <?php _e('در حال ثبت‌نام...', WOL_TEXT_DOMAIN); ?>
                        </span>
                    </button>
                </form>
            </div>
            
            <div class="wol-wheel-section" id="wol-wheel-section" style="display: none;">
                <h3><?php _e('گردونه شانس', WOL_TEXT_DOMAIN); ?></h3>
                
                <div class="wol-wheel-container">
                    <canvas id="wol-wheel-canvas" width="<?php echo esc_attr($atts['width']); ?>" height="<?php echo esc_attr($atts['height']); ?>"></canvas>
                    
                    <div class="wol-wheel-controls">
                        <button id="wol-spin-btn" class="wol-btn wol-btn-success wol-btn-large">
                            <span class="wol-btn-text"><?php _e('چرخاندن گردونه', WOL_TEXT_DOMAIN); ?></span>
                            <span class="wol-loading" style="display: none;">
                                <i class="wol-spinner"></i>
                                <?php _e('در حال چرخش...', WOL_TEXT_DOMAIN); ?>
                            </span>
                        </button>
                    </div>
                </div>
                
                <div class="wol-wheel-pointer"></div>
            </div>
            
            <div class="wol-messages" id="wol-messages"></div>
        </div>
        
        <!-- Prize Modal -->
        <div id="wol-prize-modal" class="wol-modal" style="display: none;">
            <div class="wol-modal-content">
                <div class="wol-modal-header">
                    <h2><?php _e('تبریک!', WOL_TEXT_DOMAIN); ?></h2>
                    <button class="wol-modal-close" id="wol-modal-close">&times;</button>
                </div>
                <div class="wol-modal-body">
                    <div class="wol-confetti-container" id="wol-confetti-container"></div>
                    <div class="wol-prize-announcement">
                        <div class="wol-trophy-icon">🏆</div>
                        <h3><?php _e('شما برنده شدید!', WOL_TEXT_DOMAIN); ?></h3>
                        <div class="wol-prize-name" id="wol-prize-name"></div>
                        <p class="wol-prize-message" id="wol-prize-message"></p>
                    </div>
                </div>
                <div class="wol-modal-footer">
                    <button class="wol-btn wol-btn-primary" id="wol-modal-ok"><?php _e('بستن', WOL_TEXT_DOMAIN); ?></button>
                </div>
            </div>
        </div>
        
        <script type="text/javascript">
            var wolData = {
                ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
                nonce: '<?php echo wp_create_nonce('wol_nonce'); ?>',
                wheelWidth: <?php echo intval($atts['width']); ?>,
                wheelHeight: <?php echo intval($atts['height']); ?>,
                themeColor: '<?php echo esc_js(get_option('wol_wheel_theme_color', '#3498db')); ?>',
                messages: {
                    loading: '<?php echo esc_js(__('در حال بارگذاری...', WOL_TEXT_DOMAIN)); ?>',
                    registerFirst: '<?php echo esc_js(__('ابتدا ثبت‌نام کنید', WOL_TEXT_DOMAIN)); ?>',
                    spinning: '<?php echo esc_js(__('در حال چرخش...', WOL_TEXT_DOMAIN)); ?>',
                    congratulations: '<?php echo esc_js(__('تبریک!', WOL_TEXT_DOMAIN)); ?>',
                    youWon: '<?php echo esc_js(__('شما برنده شدید:', WOL_TEXT_DOMAIN)); ?>',
                    smsSent: '<?php echo esc_js(__('پیامک اطلاع‌رسانی برای شما ارسال شد.', WOL_TEXT_DOMAIN)); ?>',
                    error: '<?php echo esc_js(__('خطایی رخ داده است.', WOL_TEXT_DOMAIN)); ?>'
                }
            };
        </script>
        <?php
        
        return ob_get_clean();
    }
    
    /**
     * Show success message
     */
    public static function show_success_message($message) {
        return '<div class="wol-message wol-message-success">' . esc_html($message) . '</div>';
    }
    
    /**
     * Show error message
     */
    public static function show_error_message($message) {
        return '<div class="wol-message wol-message-error">' . esc_html($message) . '</div>';
    }
    
    /**
     * Show info message
     */
    public static function show_info_message($message) {
        return '<div class="wol-message wol-message-info">' . esc_html($message) . '</div>';
    }
}