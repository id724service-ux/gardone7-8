<?php
if (!defined('ABSPATH')) { exit; }

class ULP_Admin {
    public function init(): void {
        add_action('admin_menu', [$this, 'register_menus']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }

    public function register_menus(): void {
        add_menu_page(
            __('Used Laptop Pricer', 'used-laptop-pricer'),
            __('Laptop Pricer', 'used-laptop-pricer'),
            'manage_options',
            'ulp_main',
            [$this, 'render_settings_page'],
            'dashicons-calculator'
        );
        add_submenu_page('ulp_main', __('Import/Export', 'used-laptop-pricer'), __('Import/Export', 'used-laptop-pricer'), 'manage_options', 'ulp_import_export', [$this, 'render_import_export_page']);
        add_submenu_page('ulp_main', __('Bulk Edit', 'used-laptop-pricer'), __('Bulk Edit', 'used-laptop-pricer'), 'manage_options', 'ulp_bulk_edit', [$this, 'render_bulk_edit_page']);
        add_submenu_page('ulp_main', __('Groups', 'used-laptop-pricer'), __('Groups', 'used-laptop-pricer'), 'manage_options', 'ulp_groups', [$this, 'render_groups_page']);
    }

    public function register_settings(): void {
        register_setting('ulp_settings_grp', 'ulp_settings', [
            'type' => 'array',
            'sanitize_callback' => [$this, 'sanitize_settings']
        ]);
        add_settings_section('ulp_general', __('General', 'used-laptop-pricer'), function () {}, 'ulp_settings');
        add_settings_field('currency_symbol', __('Currency Symbol', 'used-laptop-pricer'), [$this, 'field_currency_symbol'], 'ulp_settings', 'ulp_general');
        add_settings_field('weights', __('Weights', 'used-laptop-pricer'), [$this, 'field_weights'], 'ulp_settings', 'ulp_general');
        add_settings_field('range', __('Range Min/Max', 'used-laptop-pricer'), [$this, 'field_range'], 'ulp_settings', 'ulp_general');
        add_settings_field('floor_ceiling', __('Price Floor/Ceiling', 'used-laptop-pricer'), [$this, 'field_floor_ceiling'], 'ulp_settings', 'ulp_general');
        add_settings_field('both_policy', __('Both Policy', 'used-laptop-pricer'), [$this, 'field_both_policy'], 'ulp_settings', 'ulp_general');
        add_settings_field('desktop_app', __('Desktop App', 'used-laptop-pricer'), [$this, 'field_desktop_app'], 'ulp_settings', 'ulp_general');
        add_settings_field('webhook_url', __('Webhook URL', 'used-laptop-pricer'), [$this, 'field_webhook_url'], 'ulp_settings', 'ulp_general');
        add_settings_field('no_data_message', __('Empty DB Message', 'used-laptop-pricer'), [$this, 'field_no_data_message'], 'ulp_settings', 'ulp_general');
    }

    public function sanitize_settings($settings) {
        $out = get_option('ulp_settings', []);
        $out['currency_symbol'] = sanitize_text_field($settings['currency_symbol'] ?? $out['currency_symbol']);
        $out['currency_format'] = sanitize_text_field($settings['currency_format'] ?? $out['currency_format']);
        $out['weights'] = [
            'cpu' => min(max((float)($settings['weights']['cpu'] ?? 0.4), 0), 1),
            'ram' => min(max((float)($settings['weights']['ram'] ?? 0.2), 0), 1),
            'gpu' => min(max((float)($settings['weights']['gpu'] ?? 0.3), 0), 1),
            'storage' => min(max((float)($settings['weights']['storage'] ?? 0.1), 0), 1),
        ];
        $out['range_min'] = (float)($settings['range_min'] ?? $out['range_min']);
        $out['range_max'] = (float)($settings['range_max'] ?? $out['range_max']);
        $out['price_floor'] = (float)($settings['price_floor'] ?? $out['price_floor']);
        $out['price_ceiling'] = (float)($settings['price_ceiling'] ?? $out['price_ceiling']);
        $out['both_policy'] = in_array($settings['both_policy'] ?? 'sum', ['sum','max','weighted'], true) ? $settings['both_policy'] : 'sum';
        $out['both_weight_ssd'] = min(max((float)($settings['both_weight_ssd'] ?? 0.7), 0), 1);
        $out['both_weight_hdd'] = min(max((float)($settings['both_weight_hdd'] ?? 0.3), 0), 1);
        $out['desktop_app_port'] = (int)($settings['desktop_app_port'] ?? $out['desktop_app_port']);
        $out['desktop_app_host'] = sanitize_text_field($settings['desktop_app_host'] ?? $out['desktop_app_host']);
        $out['webhook_url'] = esc_url_raw($settings['webhook_url'] ?? '');
        $out['no_data_message'] = wp_kses_post($settings['no_data_message'] ?? $out['no_data_message']);
        $out['thousand_separator'] = sanitize_text_field($settings['thousand_separator'] ?? ',');
        $out['decimal_separator'] = sanitize_text_field($settings['decimal_separator'] ?? '.');
        $out['rounding'] = (int)($settings['rounding'] ?? 0);
        return $out;
    }

    public function enqueue_admin_assets($hook): void {
        if (strpos($hook, 'ulp_') === false) { return; }
        wp_enqueue_style('ulp-admin', ULP_PLUGIN_URL . 'assets/css/admin.css', [], ULP_VERSION);
        wp_enqueue_script('ulp-admin', ULP_PLUGIN_URL . 'assets/js/admin.js', ['jquery'], ULP_VERSION, true);
        wp_localize_script('ulp-admin', 'ULP_ADMIN', [
            'restUrl' => esc_url_raw(rest_url('used-laptop-pricer/v1')),
            'nonce' => wp_create_nonce('wp_rest'),
        ]);
    }

    public function render_settings_page(): void {
        $settings = get_option('ulp_settings');
        echo '<div class="wrap"><h1>' . esc_html__('Used Laptop Pricer Settings', 'used-laptop-pricer') . '</h1>';
        echo '<form method="post" action="options.php">';
        settings_fields('ulp_settings_grp');
        do_settings_sections('ulp_settings');
        submit_button();
        echo '</form></div>';
    }

    public function render_import_export_page(): void {
        require_once ULP_PLUGIN_DIR . 'includes/views/import-export.php';
    }

    public function render_bulk_edit_page(): void {
        require_once ULP_PLUGIN_DIR . 'includes/views/bulk-edit.php';
    }

    public function render_groups_page(): void {
        require_once ULP_PLUGIN_DIR . 'includes/views/groups.php';
    }

    // Fields
    public function field_currency_symbol(): void {
        $s = get_option('ulp_settings');
        echo '<input type="text" name="ulp_settings[currency_symbol]" value="' . esc_attr($s['currency_symbol']) . '" /> ';
        echo '<input type="text" name="ulp_settings[currency_format]" value="' . esc_attr($s['currency_format']) . '" placeholder="# ,##0" /> ';
        echo '<input type="text" name="ulp_settings[thousand_separator]" value="' . esc_attr($s['thousand_separator']) . '" placeholder="," size="2" /> ';
        echo '<input type="text" name="ulp_settings[decimal_separator]" value="' . esc_attr($s['decimal_separator']) . '" placeholder="." size="2" /> ';
        echo '<input type="number" name="ulp_settings[rounding]" value="' . esc_attr($s['rounding']) . '" step="10" min="0" />';
    }

    public function field_weights(): void {
        $w = get_option('ulp_settings')['weights'];
        foreach (['cpu','ram','gpu','storage'] as $k) {
            printf('<label>%s <input type="number" name="ulp_settings[weights][%s]" value="%s" min="0" max="1" step="0.01" /></label> ', esc_html(strtoupper($k)), esc_attr($k), esc_attr($w[$k]));
        }
    }

    public function field_range(): void {
        $s = get_option('ulp_settings');
        echo '<input type="number" name="ulp_settings[range_min]" value="' . esc_attr($s['range_min']) . '" step="0.01" /> - ';
        echo '<input type="number" name="ulp_settings[range_max]" value="' . esc_attr($s['range_max']) . '" step="0.01" />';
    }

    public function field_floor_ceiling(): void {
        $s = get_option('ulp_settings');
        echo '<input type="number" name="ulp_settings[price_floor]" value="' . esc_attr($s['price_floor']) . '" step="1" /> / ';
        echo '<input type="number" name="ulp_settings[price_ceiling]" value="' . esc_attr($s['price_ceiling']) . '" step="1" />';
    }

    public function field_both_policy(): void {
        $s = get_option('ulp_settings');
        echo '<select name="ulp_settings[both_policy]">';
        foreach (['sum' => 'جمع SSD+HDD','max' => 'انتخاب گران‌تر','weighted' => 'وزن‌دهی درصدی'] as $val => $label) {
            printf('<option value="%s" %s>%s</option>', esc_attr($val), selected($s['both_policy'], $val, false), esc_html($label));
        }
        echo '</select> ';
        echo '<input type="number" name="ulp_settings[both_weight_ssd]" value="' . esc_attr($s['both_weight_ssd']) . '" min="0" max="1" step="0.01" /> SSD / ';
        echo '<input type="number" name="ulp_settings[both_weight_hdd]" value="' . esc_attr($s['both_weight_hdd']) . '" min="0" max="1" step="0.01" /> HDD';
    }

    public function field_desktop_app(): void {
        $s = get_option('ulp_settings');
        echo '<label>Host <input type="text" name="ulp_settings[desktop_app_host]" value="' . esc_attr($s['desktop_app_host']) . '" /></label> ';
        echo '<label>Port <input type="number" name="ulp_settings[desktop_app_port]" value="' . esc_attr($s['desktop_app_port']) . '" /></label>';
    }

    public function field_webhook_url(): void {
        $s = get_option('ulp_settings');
        echo '<input type="url" name="ulp_settings[webhook_url]" value="' . esc_attr($s['webhook_url']) . '" placeholder="https://..." size="60" />';
    }

    public function field_no_data_message(): void {
        $s = get_option('ulp_settings');
        echo '<textarea name="ulp_settings[no_data_message]" rows="3" cols="60">' . esc_textarea($s['no_data_message']) . '</textarea>';
    }
}