<?php
if (!defined('ABSPATH')) { exit; }

class ULP_Plugin {
    public function init(): void {
        add_action('init', [$this, 'register_taxonomies_and_cpts']);
        add_action('init', [$this, 'register_assets']);

        // Meta boxes
        add_action('add_meta_boxes', [$this, 'register_meta_boxes']);
        add_action('save_post', [$this, 'save_meta_boxes']);

        // Admin
        (new ULP_Admin())->init();
        // REST
        (new ULP_REST())->init();
        // Shortcode
        (new ULP_Shortcode())->init();
        // Security hardening
        (new ULP_Security())->init();
    }

    public function on_activate(): void {
        $this->register_taxonomies_and_cpts();
        flush_rewrite_rules();
        // Ensure default settings exist
        $defaults = [
            'currency_symbol' => 'تومان',
            'currency_format' => '#,##0',
            'weights' => [ 'cpu' => 0.4, 'ram' => 0.2, 'gpu' => 0.3, 'storage' => 0.1 ],
            'range_min' => 0.9,
            'range_max' => 1.0,
            'price_floor' => 0,
            'price_ceiling' => 0,
            'both_policy' => 'sum', // sum|max|weighted
            'both_weight_ssd' => 0.7,
            'both_weight_hdd' => 0.3,
            'desktop_app_port' => 64030,
            'desktop_app_host' => '127.0.0.1',
            'webhook_url' => '',
            'no_data_message' => '⚠️ هیچ قطعه‌ای ثبت نشده است. لطفاً از بخش مدیریت افزونه، قطعات را اضافه کنید.',
            'thousand_separator' => ',',
            'decimal_separator' => '.',
            'rounding' => 0 // 0 none, 10/100/1000
        ];
        add_option('ulp_settings', $defaults);
    }

    public function on_deactivate(): void {
        flush_rewrite_rules();
    }

    public function register_assets(): void {
        // Front assets
        wp_register_style('ulp-frontend', ULP_PLUGIN_URL . 'assets/css/frontend.css', [], ULP_VERSION);
        wp_register_script('ulp-frontend', ULP_PLUGIN_URL . 'assets/js/frontend.js', ['wp-i18n'], ULP_VERSION, true);
        wp_localize_script('ulp-frontend', 'ULP_SETTINGS', [
            'restUrl' => esc_url_raw(rest_url('used-laptop-pricer/v1')),
            'nonce' => wp_create_nonce('wp_rest'),
            'desktop' => get_option('ulp_settings')
        ]);
    }

    public function register_taxonomies_and_cpts(): void {
        // Taxonomy for grouping
        register_taxonomy('ulp_group', ['ulp_cpu','ulp_gpu','ulp_ram','ulp_storage'], [
            'label' => __('Groups', 'used-laptop-pricer'),
            'public' => false,
            'show_ui' => true,
            'hierarchical' => false,
            'show_in_quick_edit' => true,
            'show_admin_column' => true,
        ]);

        $common_labels = function ($singular, $plural) {
            return [
                'name' => $plural,
                'singular_name' => $singular,
                'add_new_item' => sprintf(__('Add New %s', 'used-laptop-pricer'), $singular),
                'edit_item' => sprintf(__('Edit %s', 'used-laptop-pricer'), $singular),
            ];
        };

        // CPU
        register_post_type('ulp_cpu', [
            'label' => __('CPUs', 'used-laptop-pricer'),
            'labels' => $common_labels(__('CPU', 'used-laptop-pricer'), __('CPUs', 'used-laptop-pricer')),
            'public' => false,
            'show_ui' => true,
            'supports' => ['title'],
            'show_in_rest' => true,
            'taxonomies' => ['ulp_group']
        ]);
        // GPU
        register_post_type('ulp_gpu', [
            'label' => __('GPUs', 'used-laptop-pricer'),
            'labels' => $common_labels(__('GPU', 'used-laptop-pricer'), __('GPUs', 'used-laptop-pricer')),
            'public' => false,
            'show_ui' => true,
            'supports' => ['title'],
            'show_in_rest' => true,
            'taxonomies' => ['ulp_group']
        ]);
        // RAM
        register_post_type('ulp_ram', [
            'label' => __('RAM', 'used-laptop-pricer'),
            'labels' => $common_labels(__('RAM', 'used-laptop-pricer'), __('RAM', 'used-laptop-pricer')),
            'public' => false,
            'show_ui' => true,
            'supports' => ['title'],
            'show_in_rest' => true,
            'taxonomies' => ['ulp_group']
        ]);
        // Storage
        register_post_type('ulp_storage', [
            'label' => __('Storage', 'used-laptop-pricer'),
            'labels' => $common_labels(__('Storage', 'used-laptop-pricer'), __('Storage', 'used-laptop-pricer')),
            'public' => false,
            'show_ui' => true,
            'supports' => ['title'],
            'show_in_rest' => true,
            'taxonomies' => ['ulp_group']
        ]);
    }

    public function register_meta_boxes(): void {
        foreach (['ulp_cpu','ulp_gpu','ulp_ram','ulp_storage'] as $pt) {
            add_meta_box('ulp_pricing', __('Pricing', 'used-laptop-pricer'), [$this, 'render_meta_box'], $pt, 'side');
        }
    }

    public function render_meta_box(WP_Post $post): void {
        wp_nonce_field('ulp_meta', 'ulp_meta_nonce');
        $price = get_post_meta($post->ID, ULP_Repository::META_BASE_PRICE, true);
        $size = get_post_meta($post->ID, ULP_Repository::META_SIZE_GB, true);
        $type = get_post_meta($post->ID, ULP_Repository::META_TYPE, true);
        echo '<p><label>Base Price</label><br/><input type="number" name="_ulp_base_price" value="' . esc_attr((string)$price) . '" step="1" /></p>';
        if ($post->post_type === 'ulp_ram' || $post->post_type === 'ulp_storage') {
            echo '<p><label>Size (GB)</label><br/><input type="number" name="_ulp_size_gb" value="' . esc_attr((string)$size) . '" step="1" /></p>';
        }
        if ($post->post_type === 'ulp_storage') {
            echo '<p><label>Type</label><br/>';
            echo '<select name="_ulp_type">';
            foreach (["SSD","HDD"] as $t) { printf('<option value="%s" %s>%s</option>', esc_attr($t), selected($type, $t, false), esc_html($t)); }
            echo '</select></p>';
        }
    }

    public function save_meta_boxes(int $post_id): void {
        if (!isset($_POST['ulp_meta_nonce']) || !wp_verify_nonce($_POST['ulp_meta_nonce'], 'ulp_meta')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;
        if (isset($_POST['_ulp_base_price'])) update_post_meta($post_id, ULP_Repository::META_BASE_PRICE, (float)$_POST['_ulp_base_price']);
        if (isset($_POST['_ulp_size_gb'])) update_post_meta($post_id, ULP_Repository::META_SIZE_GB, (int)$_POST['_ulp_size_gb']);
        if (isset($_POST['_ulp_type'])) update_post_meta($post_id, ULP_Repository::META_TYPE, sanitize_text_field($_POST['_ulp_type']));
    }
}