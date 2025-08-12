<?php
if (!defined('ABSPATH')) { exit; }

class ULP_Shortcode {
    public function init(): void {
        add_shortcode('used_laptop_pricer_form', [$this, 'render_form']);
    }

    public function render_form($atts = []): string {
        wp_enqueue_style('ulp-frontend');
        wp_enqueue_script('ulp-frontend');

        ob_start();
        $settings = get_option('ulp_settings');
        ?>
        <div id="ulp-form" dir="rtl">
            <form class="ulp-form" data-rtl="1">
                <div class="ulp-field">
                    <label><?php esc_html_e('CPU', 'used-laptop-pricer'); ?></label>
                    <input type="text" id="ulp-cpu" name="cpu" placeholder="CPU" autocomplete="off" />
                </div>
                <div class="ulp-field">
                    <label><?php esc_html_e('RAM (GB)', 'used-laptop-pricer'); ?></label>
                    <select id="ulp-ram" name="ram"></select>
                </div>
                <div class="ulp-field">
                    <label><?php esc_html_e('GPU', 'used-laptop-pricer'); ?></label>
                    <input type="text" id="ulp-gpu" name="gpu" placeholder="GPU" autocomplete="off" />
                </div>
                <div class="ulp-field">
                    <label><?php esc_html_e('Storage', 'used-laptop-pricer'); ?></label>
                    <select id="ulp-storage-type" name="storage_type">
                        <option value="SSD">SSD</option>
                        <option value="HDD">HDD</option>
                        <option value="BOTH">Both</option>
                    </select>
                    <select id="ulp-storage-size" name="storage_size"></select>
                    <div id="ulp-both-wrapper" style="display:none">
                        <label>SSD GB</label>
                        <select id="ulp-ssd-size" name="ssd_size"></select>
                        <label>HDD GB</label>
                        <select id="ulp-hdd-size" name="hdd_size"></select>
                    </div>
                </div>
                <div class="ulp-actions">
                    <button type="button" id="ulp-calc" class="button button-primary"><?php esc_html_e('محاسبه قیمت', 'used-laptop-pricer'); ?></button>
                    <button type="button" id="ulp-read-specs" class="button">خواندن خودکار مشخصات</button>
                    <button type="reset" id="ulp-reset" class="button">ریست فرم</button>
                </div>
            </form>
            <div id="ulp-result" class="ulp-result" hidden>
                <div class="ulp-price"></div>
                <div class="ulp-breakdown"></div>
            </div>
            <template id="ulp-modal-template">
                <div class="ulp-modal-backdrop"></div>
                <div class="ulp-modal">
                    <h3>اپ دسکتاپ</h3>
                    <p>برای استفاده از خواندن خودکار مشخصات، اپ دسکتاپ را نصب و اجرا کنید.</p>
                    <a href="https://example.com" target="_blank" rel="noopener">دانلود</a>
                </div>
            </template>
        </div>
        <?php
        return ob_get_clean();
    }
}