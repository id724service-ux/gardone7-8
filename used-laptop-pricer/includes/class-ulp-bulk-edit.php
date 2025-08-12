<?php
if (!defined('ABSPATH')) { exit; }

class ULP_Bulk_Edit {
    public function preview(string $post_type, array $args): array {
        $posts = get_posts(['post_type' => $post_type, 'numberposts' => -1, 'post_status' => ['publish','draft']]);
        $changes = [];
        foreach ($posts as $p) {
            $old = (float)get_post_meta($p->ID, ULP_Repository::META_BASE_PRICE, true);
            $new = $this->apply_rule_to_price($old, $args);
            $changes[] = [ 'id' => $p->ID, 'title' => $p->post_title, 'old_price' => $old, 'new_price' => $new ];
        }
        return $changes;
    }

    public function apply(string $post_type, array $args): array {
        $changes = $this->preview($post_type, $args);
        foreach ($changes as $c) {
            if ($c['old_price'] === $c['new_price']) continue;
            update_post_meta($c['id'], ULP_Repository::META_BASE_PRICE, $c['new_price']);
        }
        $this->log($post_type, $args, $changes);
        return $changes;
    }

    private function apply_rule_to_price(float $price, array $args): float {
        if (!empty($args['fixed'])) {
            $price = (float)$args['fixed'];
        }
        if (!empty($args['percent'])) {
            $price = $price * (1.0 + ((float)$args['percent'] / 100.0));
        }
        if (!empty($args['round'])) {
            $r = (int)$args['round'];
            if ($r > 0) { $price = round($price / $r) * $r; }
        }
        return (float)$price;
    }

    private function log(string $post_type, array $args, array $changes): void {
        $entry = [
            'time' => time(),
            'user' => get_current_user_id(),
            'post_type' => $post_type,
            'args' => $args,
            'changes' => array_map(function($c){ return [ 'id'=>$c['id'], 'from'=>$c['old_price'], 'to'=>$c['new_price'] ]; }, $changes),
        ];
        $logs = get_option('ulp_audit_log', []);
        $logs[] = $entry;
        update_option('ulp_audit_log', $logs, false);
    }
}