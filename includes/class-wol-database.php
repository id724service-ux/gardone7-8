<?php
/**
 * Database management class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class WOL_Database {
    
    /**
     * Create database tables
     */
    public static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Participants table
        $participants_table = $wpdb->prefix . 'wol_participants';
        $participants_sql = "CREATE TABLE $participants_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            mobile varchar(11) NOT NULL,
            prize varchar(255) DEFAULT NULL,
            ip_address varchar(45) NOT NULL,
            date_time datetime DEFAULT CURRENT_TIMESTAMP,
            sent_sms enum('YES','NO') DEFAULT 'NO',
            PRIMARY KEY (id),
            KEY mobile (mobile),
            KEY date_time (date_time)
        ) $charset_collate;";
        
        // Prizes table
        $prizes_table = $wpdb->prefix . 'wol_prizes';
        $prizes_sql = "CREATE TABLE $prizes_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            probability int(3) NOT NULL DEFAULT 10,
            background_color varchar(7) NOT NULL DEFAULT '#3498db',
            is_active tinyint(1) NOT NULL DEFAULT 1,
            sort_order int(3) NOT NULL DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY is_active (is_active),
            KEY sort_order (sort_order)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($participants_sql);
        dbDelta($prizes_sql);
    }
    
    /**
     * Insert default prizes data
     */
    public static function insert_default_data() {
        global $wpdb;
        
        $prizes_table = $wpdb->prefix . 'wol_prizes';
        
        // Check if prizes already exist
        $existing_prizes = $wpdb->get_var("SELECT COUNT(*) FROM $prizes_table");
        
        if ($existing_prizes == 0) {
            $default_prizes = array(
                array(
                    'title' => 'تخفیف ۱۰ درصد',
                    'probability' => 25,
                    'background_color' => '#e74c3c',
                    'sort_order' => 1
                ),
                array(
                    'title' => 'تخفیف ۲۰ درصد',
                    'probability' => 20,
                    'background_color' => '#f39c12',
                    'sort_order' => 2
                ),
                array(
                    'title' => 'تخفیف ۳۰ درصد',
                    'probability' => 15,
                    'background_color' => '#2ecc71',
                    'sort_order' => 3
                ),
                array(
                    'title' => 'هدیه ویژه',
                    'probability' => 10,
                    'background_color' => '#9b59b6',
                    'sort_order' => 4
                ),
                array(
                    'title' => 'ارسال رایگان',
                    'probability' => 20,
                    'background_color' => '#3498db',
                    'sort_order' => 5
                ),
                array(
                    'title' => 'تلاش مجدد',
                    'probability' => 10,
                    'background_color' => '#95a5a6',
                    'sort_order' => 6
                )
            );
            
            foreach ($default_prizes as $prize) {
                $wpdb->insert($prizes_table, $prize);
            }
        }
    }
    
    /**
     * Get active prizes
     */
    public static function get_active_prizes() {
        global $wpdb;
        
        $prizes_table = $wpdb->prefix . 'wol_prizes';
        
        return $wpdb->get_results(
            "SELECT * FROM $prizes_table WHERE is_active = 1 ORDER BY sort_order ASC",
            ARRAY_A
        );
    }
    
    /**
     * Get all prizes
     */
    public static function get_all_prizes() {
        global $wpdb;
        
        $prizes_table = $wpdb->prefix . 'wol_prizes';
        
        return $wpdb->get_results(
            "SELECT * FROM $prizes_table ORDER BY sort_order ASC",
            ARRAY_A
        );
    }
    
    /**
     * Add new prize
     */
    public static function add_prize($data) {
        global $wpdb;
        
        $prizes_table = $wpdb->prefix . 'wol_prizes';
        
        $defaults = array(
            'title' => '',
            'probability' => 10,
            'background_color' => '#3498db',
            'is_active' => 1,
            'sort_order' => 0
        );
        
        $data = wp_parse_args($data, $defaults);
        
        return $wpdb->insert($prizes_table, $data);
    }
    
    /**
     * Update prize
     */
    public static function update_prize($id, $data) {
        global $wpdb;
        
        $prizes_table = $wpdb->prefix . 'wol_prizes';
        
        return $wpdb->update($prizes_table, $data, array('id' => $id));
    }
    
    /**
     * Delete prize
     */
    public static function delete_prize($id) {
        global $wpdb;
        
        $prizes_table = $wpdb->prefix . 'wol_prizes';
        
        return $wpdb->delete($prizes_table, array('id' => $id));
    }
    
    /**
     * Get prize by ID
     */
    public static function get_prize($id) {
        global $wpdb;
        
        $prizes_table = $wpdb->prefix . 'wol_prizes';
        
        return $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $prizes_table WHERE id = %d", $id),
            ARRAY_A
        );
    }
    
    /**
     * Add participant
     */
    public static function add_participant($data) {
        global $wpdb;
        
        $participants_table = $wpdb->prefix . 'wol_participants';
        
        $defaults = array(
            'name' => '',
            'mobile' => '',
            'prize' => null,
            'ip_address' => self::get_user_ip(),
            'date_time' => current_time('mysql'),
            'sent_sms' => 'NO'
        );
        
        $data = wp_parse_args($data, $defaults);
        
        return $wpdb->insert($participants_table, $data);
    }
    
    /**
     * Update participant
     */
    public static function update_participant($id, $data) {
        global $wpdb;
        
        $participants_table = $wpdb->prefix . 'wol_participants';
        
        return $wpdb->update($participants_table, $data, array('id' => $id));
    }
    
    /**
     * Get participant by mobile and date
     */
    public static function get_participant_by_mobile_today($mobile) {
        global $wpdb;
        
        $participants_table = $wpdb->prefix . 'wol_participants';
        
        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM $participants_table WHERE mobile = %s AND DATE(date_time) = %s",
                $mobile,
                current_time('Y-m-d')
            ),
            ARRAY_A
        );
    }
    
    /**
     * Get participants count by mobile and date
     */
    public static function get_spins_count_today($mobile) {
        global $wpdb;
        
        $participants_table = $wpdb->prefix . 'wol_participants';
        
        return $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $participants_table WHERE mobile = %s AND DATE(date_time) = %s AND prize IS NOT NULL",
                $mobile,
                current_time('Y-m-d')
            )
        );
    }
    
    /**
     * Get all participants with pagination
     */
    public static function get_participants($limit = 20, $offset = 0, $search = '') {
        global $wpdb;
        
        $participants_table = $wpdb->prefix . 'wol_participants';
        
        $where = '';
        $params = array();
        
        if (!empty($search)) {
            $where = ' WHERE (name LIKE %s OR mobile LIKE %s)';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
        }
        
        $sql = "SELECT * FROM $participants_table $where ORDER BY date_time DESC LIMIT %d OFFSET %d";
        $params[] = $limit;
        $params[] = $offset;
        
        if (!empty($params)) {
            return $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
        } else {
            return $wpdb->get_results($sql, ARRAY_A);
        }
    }
    
    /**
     * Get participants count
     */
    public static function get_participants_count($search = '') {
        global $wpdb;
        
        $participants_table = $wpdb->prefix . 'wol_participants';
        
        $where = '';
        $params = array();
        
        if (!empty($search)) {
            $where = ' WHERE (name LIKE %s OR mobile LIKE %s)';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
        }
        
        $sql = "SELECT COUNT(*) FROM $participants_table $where";
        
        if (!empty($params)) {
            return $wpdb->get_var($wpdb->prepare($sql, $params));
        } else {
            return $wpdb->get_var($sql);
        }
    }
    
    /**
     * Delete participant
     */
    public static function delete_participant($id) {
        global $wpdb;
        
        $participants_table = $wpdb->prefix . 'wol_participants';
        
        return $wpdb->delete($participants_table, array('id' => $id));
    }
    
    /**
     * Get statistics
     */
    public static function get_statistics() {
        global $wpdb;
        
        $participants_table = $wpdb->prefix . 'wol_participants';
        
        $stats = array();
        
        // Total participants
        $stats['total'] = $wpdb->get_var("SELECT COUNT(*) FROM $participants_table");
        
        // Today's participants
        $stats['today'] = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $participants_table WHERE DATE(date_time) = %s",
                current_time('Y-m-d')
            )
        );
        
        // This week's participants
        $stats['week'] = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $participants_table WHERE YEARWEEK(date_time, 1) = YEARWEEK(%s, 1)",
                current_time('Y-m-d')
            )
        );
        
        // This month's participants
        $stats['month'] = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $participants_table WHERE YEAR(date_time) = %d AND MONTH(date_time) = %d",
                current_time('Y'),
                current_time('n')
            )
        );
        
        // SMS sent count
        $stats['sms_sent'] = $wpdb->get_var("SELECT COUNT(*) FROM $participants_table WHERE sent_sms = 'YES'");
        
        // Recent winners
        $stats['recent_winners'] = $wpdb->get_results(
            "SELECT name, prize, date_time FROM $participants_table WHERE prize IS NOT NULL ORDER BY date_time DESC LIMIT 5",
            ARRAY_A
        );
        
        return $stats;
    }
    
    /**
     * Get user IP address
     */
    private static function get_user_ip() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'];
        }
    }
}