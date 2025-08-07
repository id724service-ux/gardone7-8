<?php
/**
 * Admin panel management class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class WOL_Admin {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
        add_action('wp_ajax_wol_save_prize', array($this, 'ajax_save_prize'));
        add_action('wp_ajax_wol_delete_prize', array($this, 'ajax_delete_prize'));
        add_action('wp_ajax_wol_delete_participant', array($this, 'ajax_delete_participant'));
        add_action('wp_ajax_wol_test_sms', array($this, 'ajax_test_sms'));
        add_action('wp_ajax_wol_export_participants', array($this, 'ajax_export_participants'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('گردونه شانس', WOL_TEXT_DOMAIN),
            __('گردونه شانس', WOL_TEXT_DOMAIN),
            'manage_options',
            'wheel-of-luck',
            array($this, 'dashboard_page'),
            'dashicons-games',
            30
        );
        
        add_submenu_page(
            'wheel-of-luck',
            __('داشبورد', WOL_TEXT_DOMAIN),
            __('داشبورد', WOL_TEXT_DOMAIN),
            'manage_options',
            'wheel-of-luck',
            array($this, 'dashboard_page')
        );
        
        add_submenu_page(
            'wheel-of-luck',
            __('مدیریت جوایز', WOL_TEXT_DOMAIN),
            __('مدیریت جوایز', WOL_TEXT_DOMAIN),
            'manage_options',
            'wheel-of-luck-prizes',
            array($this, 'prizes_page')
        );
        
        add_submenu_page(
            'wheel-of-luck',
            __('شرکت‌کنندگان', WOL_TEXT_DOMAIN),
            __('شرکت‌کنندگان', WOL_TEXT_DOMAIN),
            'manage_options',
            'wheel-of-luck-participants',
            array($this, 'participants_page')
        );
        
        add_submenu_page(
            'wheel-of-luck',
            __('تنظیمات', WOL_TEXT_DOMAIN),
            __('تنظیمات', WOL_TEXT_DOMAIN),
            'manage_options',
            'wheel-of-luck-settings',
            array($this, 'settings_page')
        );
    }
    
    /**
     * Admin init
     */
    public function admin_init() {
        // Register settings
        register_setting('wol_settings', 'wol_max_spins_per_day');
        register_setting('wol_settings', 'wol_sms_enabled');
        register_setting('wol_settings', 'wol_kavenegar_api_key');
        register_setting('wol_settings', 'wol_sms_message');
        register_setting('wol_settings', 'wol_wheel_theme_color');
    }
    
    /**
     * Dashboard page
     */
    public function dashboard_page() {
        $stats = WOL_Database::get_statistics();
        ?>
        <div class="wrap">
            <h1><?php _e('داشبورد گردونه شانس', WOL_TEXT_DOMAIN); ?></h1>
            
            <div class="wol-dashboard">
                <div class="wol-stats-grid">
                    <div class="wol-stat-card">
                        <h3><?php _e('شرکت‌کنندگان امروز', WOL_TEXT_DOMAIN); ?></h3>
                        <div class="wol-stat-number"><?php echo esc_html($stats['today']); ?></div>
                    </div>
                    
                    <div class="wol-stat-card">
                        <h3><?php _e('شرکت‌کنندگان هفته', WOL_TEXT_DOMAIN); ?></h3>
                        <div class="wol-stat-number"><?php echo esc_html($stats['week']); ?></div>
                    </div>
                    
                    <div class="wol-stat-card">
                        <h3><?php _e('شرکت‌کنندگان ماه', WOL_TEXT_DOMAIN); ?></h3>
                        <div class="wol-stat-number"><?php echo esc_html($stats['month']); ?></div>
                    </div>
                    
                    <div class="wol-stat-card">
                        <h3><?php _e('کل شرکت‌کنندگان', WOL_TEXT_DOMAIN); ?></h3>
                        <div class="wol-stat-number"><?php echo esc_html($stats['total']); ?></div>
                    </div>
                    
                    <div class="wol-stat-card">
                        <h3><?php _e('پیامک‌های ارسال شده', WOL_TEXT_DOMAIN); ?></h3>
                        <div class="wol-stat-number"><?php echo esc_html($stats['sms_sent']); ?></div>
                    </div>
                </div>
                
                <div class="wol-recent-winners">
                    <h2><?php _e('آخرین برندگان', WOL_TEXT_DOMAIN); ?></h2>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php _e('نام', WOL_TEXT_DOMAIN); ?></th>
                                <th><?php _e('جایزه', WOL_TEXT_DOMAIN); ?></th>
                                <th><?php _e('تاریخ', WOL_TEXT_DOMAIN); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($stats['recent_winners'])): ?>
                                <?php foreach ($stats['recent_winners'] as $winner): ?>
                                    <tr>
                                        <td><?php echo esc_html($winner['name']); ?></td>
                                        <td><?php echo esc_html($winner['prize']); ?></td>
                                        <td><?php echo esc_html(date_i18n('Y/m/d H:i', strtotime($winner['date_time']))); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3"><?php _e('هنوز برنده‌ای وجود ندارد.', WOL_TEXT_DOMAIN); ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="wol-shortcode-info">
                    <h2><?php _e('نحوه استفاده', WOL_TEXT_DOMAIN); ?></h2>
                    <p><?php _e('برای نمایش گردونه شانس در صفحات یا پست‌ها از شورت‌کد زیر استفاده کنید:', WOL_TEXT_DOMAIN); ?></p>
                    <code>[wheel_of_luck]</code>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Prizes page
     */
    public function prizes_page() {
        $prizes = WOL_Database::get_all_prizes();
        ?>
        <div class="wrap">
            <h1><?php _e('مدیریت جوایز', WOL_TEXT_DOMAIN); ?></h1>
            
            <div class="wol-prizes-container">
                <div class="wol-add-prize-form">
                    <h2><?php _e('افزودن جایزه جدید', WOL_TEXT_DOMAIN); ?></h2>
                    <form id="wol-prize-form">
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php _e('عنوان جایزه', WOL_TEXT_DOMAIN); ?></th>
                                <td>
                                    <input type="text" id="prize-title" name="title" class="regular-text" required>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('درصد احتمال', WOL_TEXT_DOMAIN); ?></th>
                                <td>
                                    <input type="number" id="prize-probability" name="probability" min="1" max="100" value="10" required>
                                    <p class="description"><?php _e('عددی بین ۱ تا ۱۰۰', WOL_TEXT_DOMAIN); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('رنگ پس‌زمینه', WOL_TEXT_DOMAIN); ?></th>
                                <td>
                                    <input type="text" id="prize-color" name="background_color" class="wol-color-picker" value="#3498db">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('ترتیب نمایش', WOL_TEXT_DOMAIN); ?></th>
                                <td>
                                    <input type="number" id="prize-order" name="sort_order" min="0" value="0">
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('وضعیت', WOL_TEXT_DOMAIN); ?></th>
                                <td>
                                    <label>
                                        <input type="checkbox" id="prize-active" name="is_active" value="1" checked>
                                        <?php _e('فعال', WOL_TEXT_DOMAIN); ?>
                                    </label>
                                </td>
                            </tr>
                        </table>
                        
                        <input type="hidden" id="prize-id" name="id" value="">
                        
                        <p class="submit">
                            <input type="submit" class="button-primary" value="<?php _e('ذخیره جایزه', WOL_TEXT_DOMAIN); ?>">
                            <button type="button" id="cancel-edit" class="button" style="display:none;"><?php _e('لغو ویرایش', WOL_TEXT_DOMAIN); ?></button>
                        </p>
                    </form>
                </div>
                
                <div class="wol-prizes-list">
                    <h2><?php _e('لیست جوایز', WOL_TEXT_DOMAIN); ?></h2>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php _e('عنوان', WOL_TEXT_DOMAIN); ?></th>
                                <th><?php _e('احتمال', WOL_TEXT_DOMAIN); ?></th>
                                <th><?php _e('رنگ', WOL_TEXT_DOMAIN); ?></th>
                                <th><?php _e('ترتیب', WOL_TEXT_DOMAIN); ?></th>
                                <th><?php _e('وضعیت', WOL_TEXT_DOMAIN); ?></th>
                                <th><?php _e('عملیات', WOL_TEXT_DOMAIN); ?></th>
                            </tr>
                        </thead>
                        <tbody id="prizes-table-body">
                            <?php foreach ($prizes as $prize): ?>
                                <tr data-id="<?php echo esc_attr($prize['id']); ?>">
                                    <td><?php echo esc_html($prize['title']); ?></td>
                                    <td><?php echo esc_html($prize['probability']); ?>%</td>
                                    <td>
                                        <span class="wol-color-preview" style="background-color: <?php echo esc_attr($prize['background_color']); ?>"></span>
                                        <?php echo esc_html($prize['background_color']); ?>
                                    </td>
                                    <td><?php echo esc_html($prize['sort_order']); ?></td>
                                    <td>
                                        <?php echo $prize['is_active'] ? '<span class="wol-status-active">فعال</span>' : '<span class="wol-status-inactive">غیرفعال</span>'; ?>
                                    </td>
                                    <td>
                                        <button class="button button-small edit-prize" data-id="<?php echo esc_attr($prize['id']); ?>"><?php _e('ویرایش', WOL_TEXT_DOMAIN); ?></button>
                                        <button class="button button-small delete-prize" data-id="<?php echo esc_attr($prize['id']); ?>"><?php _e('حذف', WOL_TEXT_DOMAIN); ?></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Participants page
     */
    public function participants_page() {
        $page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $per_page = 20;
        $offset = ($page - 1) * $per_page;
        
        $participants = WOL_Database::get_participants($per_page, $offset, $search);
        $total = WOL_Database::get_participants_count($search);
        $total_pages = ceil($total / $per_page);
        ?>
        <div class="wrap">
            <h1><?php _e('شرکت‌کنندگان', WOL_TEXT_DOMAIN); ?></h1>
            
            <div class="wol-participants-header">
                <form method="get" class="wol-search-form">
                    <input type="hidden" name="page" value="wheel-of-luck-participants">
                    <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php _e('جستجو در نام یا موبایل...', WOL_TEXT_DOMAIN); ?>">
                    <input type="submit" class="button" value="<?php _e('جستجو', WOL_TEXT_DOMAIN); ?>">
                </form>
                
                <button id="export-participants" class="button button-primary"><?php _e('خروجی اکسل', WOL_TEXT_DOMAIN); ?></button>
            </div>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('نام', WOL_TEXT_DOMAIN); ?></th>
                        <th><?php _e('موبایل', WOL_TEXT_DOMAIN); ?></th>
                        <th><?php _e('جایزه', WOL_TEXT_DOMAIN); ?></th>
                        <th><?php _e('IP', WOL_TEXT_DOMAIN); ?></th>
                        <th><?php _e('تاریخ', WOL_TEXT_DOMAIN); ?></th>
                        <th><?php _e('پیامک', WOL_TEXT_DOMAIN); ?></th>
                        <th><?php _e('عملیات', WOL_TEXT_DOMAIN); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($participants)): ?>
                        <?php foreach ($participants as $participant): ?>
                            <tr>
                                <td><?php echo esc_html($participant['name']); ?></td>
                                <td><?php echo esc_html($participant['mobile']); ?></td>
                                <td><?php echo esc_html($participant['prize'] ?: '-'); ?></td>
                                <td><?php echo esc_html($participant['ip_address']); ?></td>
                                <td><?php echo esc_html(date_i18n('Y/m/d H:i', strtotime($participant['date_time']))); ?></td>
                                <td>
                                    <?php if ($participant['sent_sms'] === 'YES'): ?>
                                        <span class="wol-sms-sent">ارسال شده</span>
                                    <?php else: ?>
                                        <span class="wol-sms-not-sent">ارسال نشده</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="button button-small delete-participant" data-id="<?php echo esc_attr($participant['id']); ?>"><?php _e('حذف', WOL_TEXT_DOMAIN); ?></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7"><?php _e('شرکت‌کننده‌ای یافت نشد.', WOL_TEXT_DOMAIN); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <?php if ($total_pages > 1): ?>
                <div class="tablenav">
                    <div class="tablenav-pages">
                        <?php
                        echo paginate_links(array(
                            'base' => add_query_arg('paged', '%#%'),
                            'format' => '',
                            'prev_text' => __('&laquo; قبلی', WOL_TEXT_DOMAIN),
                            'next_text' => __('بعدی &raquo;', WOL_TEXT_DOMAIN),
                            'total' => $total_pages,
                            'current' => $page
                        ));
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Settings page
     */
    public function settings_page() {
        if (isset($_POST['submit'])) {
            check_admin_referer('wol_settings');
            
            update_option('wol_max_spins_per_day', intval($_POST['wol_max_spins_per_day']));
            update_option('wol_sms_enabled', isset($_POST['wol_sms_enabled']) ? 1 : 0);
            update_option('wol_kavenegar_api_key', sanitize_text_field($_POST['wol_kavenegar_api_key']));
            update_option('wol_sms_message', sanitize_textarea_field($_POST['wol_sms_message']));
            update_option('wol_wheel_theme_color', sanitize_hex_color($_POST['wol_wheel_theme_color']));
            
            echo '<div class="notice notice-success"><p>' . __('تنظیمات ذخیره شد.', WOL_TEXT_DOMAIN) . '</p></div>';
        }
        
        $max_spins = get_option('wol_max_spins_per_day', 1);
        $sms_enabled = get_option('wol_sms_enabled', 0);
        $api_key = get_option('wol_kavenegar_api_key', '');
        $sms_message = get_option('wol_sms_message', 'کاربر گرامی {{name}}، شما برنده "{{prize}}" شدید. با تشکر از خرید شما از فروشگاه.');
        $theme_color = get_option('wol_wheel_theme_color', '#3498db');
        ?>
        <div class="wrap">
            <h1><?php _e('تنظیمات گردونه شانس', WOL_TEXT_DOMAIN); ?></h1>
            
            <form method="post" action="">
                <?php wp_nonce_field('wol_settings'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('حداکثر چرخش روزانه', WOL_TEXT_DOMAIN); ?></th>
                        <td>
                            <select name="wol_max_spins_per_day">
                                <option value="0" <?php selected($max_spins, 0); ?>><?php _e('بدون محدودیت', WOL_TEXT_DOMAIN); ?></option>
                                <?php for ($i = 1; $i <= 10; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php selected($max_spins, $i); ?>><?php echo $i; ?> <?php _e('بار', WOL_TEXT_DOMAIN); ?></option>
                                <?php endfor; ?>
                            </select>
                            <p class="description"><?php _e('تعداد دفعات چرخش مجاز برای هر شماره موبایل در روز', WOL_TEXT_DOMAIN); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('رنگ تم گردونه', WOL_TEXT_DOMAIN); ?></th>
                        <td>
                            <input type="text" name="wol_wheel_theme_color" class="wol-color-picker" value="<?php echo esc_attr($theme_color); ?>">
                            <p class="description"><?php _e('رنگ کلی تم گردونه', WOL_TEXT_DOMAIN); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('فعال‌سازی پیامک', WOL_TEXT_DOMAIN); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="wol_sms_enabled" value="1" <?php checked($sms_enabled, 1); ?>>
                                <?php _e('ارسال پیامک به برندگان', WOL_TEXT_DOMAIN); ?>
                            </label>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('کلید API کاوه‌نگار', WOL_TEXT_DOMAIN); ?></th>
                        <td>
                            <input type="text" name="wol_kavenegar_api_key" class="regular-text" value="<?php echo esc_attr($api_key); ?>">
                            <p class="description"><?php _e('کلید API خود را از پنل کاوه‌نگار دریافت کنید', WOL_TEXT_DOMAIN); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row"><?php _e('متن پیامک', WOL_TEXT_DOMAIN); ?></th>
                        <td>
                            <textarea name="wol_sms_message" rows="4" cols="50" class="large-text"><?php echo esc_textarea($sms_message); ?></textarea>
                            <p class="description">
                                <?php _e('از {{name}} برای نام و {{prize}} برای جایزه استفاده کنید', WOL_TEXT_DOMAIN); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="submit" name="submit" class="button-primary" value="<?php _e('ذخیره تنظیمات', WOL_TEXT_DOMAIN); ?>">
                    <button type="button" id="test-sms" class="button"><?php _e('تست ارسال پیامک', WOL_TEXT_DOMAIN); ?></button>
                </p>
            </form>
        </div>
        <?php
    }
    
    /**
     * AJAX: Save prize
     */
    public function ajax_save_prize() {
        check_ajax_referer('wol_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('شما مجوز انجام این عملیات را ندارید.', WOL_TEXT_DOMAIN));
        }
        
        $data = array(
            'title' => sanitize_text_field($_POST['title']),
            'probability' => intval($_POST['probability']),
            'background_color' => sanitize_hex_color($_POST['background_color']),
            'sort_order' => intval($_POST['sort_order']),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        );
        
        $id = intval($_POST['id']);
        
        if ($id > 0) {
            // Update existing prize
            $result = WOL_Database::update_prize($id, $data);
        } else {
            // Add new prize
            $result = WOL_Database::add_prize($data);
        }
        
        if ($result !== false) {
            wp_send_json_success(__('جایزه با موفقیت ذخیره شد.', WOL_TEXT_DOMAIN));
        } else {
            wp_send_json_error(__('خطا در ذخیره جایزه.', WOL_TEXT_DOMAIN));
        }
    }
    
    /**
     * AJAX: Delete prize
     */
    public function ajax_delete_prize() {
        check_ajax_referer('wol_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('شما مجوز انجام این عملیات را ندارید.', WOL_TEXT_DOMAIN));
        }
        
        $id = intval($_POST['id']);
        
        if (WOL_Database::delete_prize($id)) {
            wp_send_json_success(__('جایزه حذف شد.', WOL_TEXT_DOMAIN));
        } else {
            wp_send_json_error(__('خطا در حذف جایزه.', WOL_TEXT_DOMAIN));
        }
    }
    
    /**
     * AJAX: Delete participant
     */
    public function ajax_delete_participant() {
        check_ajax_referer('wol_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('شما مجوز انجام این عملیات را ندارید.', WOL_TEXT_DOMAIN));
        }
        
        $id = intval($_POST['id']);
        
        if (WOL_Database::delete_participant($id)) {
            wp_send_json_success(__('شرکت‌کننده حذف شد.', WOL_TEXT_DOMAIN));
        } else {
            wp_send_json_error(__('خطا در حذف شرکت‌کننده.', WOL_TEXT_DOMAIN));
        }
    }
    
    /**
     * AJAX: Test SMS
     */
    public function ajax_test_sms() {
        check_ajax_referer('wol_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('شما مجوز انجام این عملیات را ندارید.', WOL_TEXT_DOMAIN));
        }
        
        $sms = new WOL_SMS();
        $result = $sms->test_connection();
        
        if ($result['success']) {
            wp_send_json_success($result['message']);
        } else {
            wp_send_json_error($result['message']);
        }
    }
    
    /**
     * AJAX: Export participants
     */
    public function ajax_export_participants() {
        check_ajax_referer('wol_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('شما مجوز انجام این عملیات را ندارید.', WOL_TEXT_DOMAIN));
        }
        
        $participants = WOL_Database::get_participants(999999);
        
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="participants-' . date('Y-m-d') . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Output BOM for UTF-8
        echo "\xEF\xBB\xBF";
        
        // Headers
        echo "نام,موبایل,جایزه,تاریخ,پیامک\n";
        
        foreach ($participants as $participant) {
            echo sprintf(
                '"%s","%s","%s","%s","%s"' . "\n",
                $participant['name'],
                $participant['mobile'],
                $participant['prize'] ?: '-',
                date_i18n('Y/m/d H:i', strtotime($participant['date_time'])),
                $participant['sent_sms'] === 'YES' ? 'ارسال شده' : 'ارسال نشده'
            );
        }
        
        exit;
    }
}