<?php
if (!defined('ABSPATH')) { exit; }

class ULP_REST {
    public function init(): void {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes(): void {
        register_rest_route('used-laptop-pricer/v1', '/token', [
            'methods' => 'GET',
            'permission_callback' => '__return_true',
            'callback' => [$this, 'issue_token']
        ]);

        register_rest_route('used-laptop-pricer/v1', '/calc', [
            'methods' => 'POST',
            'permission_callback' => [$this, 'check_nonce'],
            'callback' => [$this, 'calculate']
        ]);

        register_rest_route('used-laptop-pricer/v1', '/search', [
            'methods' => 'GET',
            'permission_callback' => '__return_true',
            'callback' => [$this, 'search_items']
        ]);
    }

    public function check_nonce(WP_REST_Request $request) {
        return wp_verify_nonce($request->get_header('X-WP-Nonce') ?: '', 'wp_rest');
    }

    public function issue_token(WP_REST_Request $request) {
        $token = wp_generate_password(20, false);
        set_transient('ulp_token_' . $token, 1, 10 * MINUTE_IN_SECONDS);
        return new WP_REST_Response([
            'token' => $token,
            'expires_in' => 600
        ]);
    }

    public function calculate(WP_REST_Request $request) {
        $payload = $request->get_json_params();
        $repo = new ULP_Repository();

        // Ensure DB has data
        if (!$repo->has_any_items()) {
            $msg = get_option('ulp_settings')['no_data_message'] ?? '';
            return new WP_REST_Response(['error' => $msg], 400);
        }

        $mapper = new ULP_Mapper($repo);
        $calc = new ULP_Calculator(get_option('ulp_settings'));

        try {
            $mapped = $mapper->map_payload_to_items($payload);
            $result = $calc->calculate($mapped);

            // Optional webhook
            $settings = get_option('ulp_settings');
            if (!empty($settings['webhook_url'])) {
                wp_remote_post($settings['webhook_url'], [
                    'timeout' => 5,
                    'headers' => ['Content-Type' => 'application/json'],
                    'body' => wp_json_encode([
                        'input' => $payload,
                        'mapped' => $mapped,
                        'result' => $result,
                        'timestamp' => time()
                    ])
                ]);
            }

            return new WP_REST_Response($result);
        } catch (Exception $e) {
            return new WP_REST_Response(['error' => $e->getMessage()], 400);
        }
    }

    public function search_items(WP_REST_Request $request) {
        $type = sanitize_text_field($request->get_param('type'));
        $q = sanitize_text_field($request->get_param('q'));
        $repo = new ULP_Repository();
        $items = $repo->search($type, $q);
        return new WP_REST_Response($items);
    }
}