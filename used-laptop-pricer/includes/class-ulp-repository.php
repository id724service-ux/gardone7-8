<?php
if (!defined('ABSPATH')) { exit; }

class ULP_Repository {
    public const META_BASE_PRICE = '_ulp_base_price';
    public const META_SIZE_GB = '_ulp_size_gb';
    public const META_TYPE = '_ulp_type'; // SSD|HDD
    public const META_ACTIVE = '_ulp_active';

    public function has_any_items(): bool {
        foreach (['ulp_cpu','ulp_gpu','ulp_ram','ulp_storage'] as $pt) {
            $count = wp_count_posts($pt);
            if ($count && ((int)$count->publish) > 0) { return true; }
        }
        return false;
    }

    public function search(string $type, string $q): array {
        $post_type = $this->map_type_to_cpt($type);
        if (!$post_type) return [];
        $args = [
            'post_type' => $post_type,
            's' => $q,
            'posts_per_page' => 20,
            'post_status' => 'publish'
        ];
        if ($type === 'ram') {
            $args['s'] = '';
            $args['meta_key'] = self::META_SIZE_GB;
            $args['orderby'] = 'meta_value_num';
            $args['order'] = 'ASC';
        }
        $posts = get_posts($args);
        $items = [];
        foreach ($posts as $p) {
            $items[] = $this->serialize_post($p);
        }
        return $items;
    }

    public function find_exact_cpu(string $name) {
        return $this->find_by_title('ulp_cpu', $name);
    }
    public function find_exact_gpu(string $name) {
        return $this->find_by_title('ulp_gpu', $name);
    }
    public function find_ram_by_size(int $gb) {
        $posts = get_posts([
            'post_type' => 'ulp_ram',
            'posts_per_page' => 1,
            'post_status' => 'publish',
            'meta_query' => [[
                'key' => self::META_SIZE_GB,
                'value' => $gb,
                'compare' => '=',
                'type' => 'NUMERIC'
            ]]
        ]);
        return $posts ? $this->serialize_post($posts[0]) : null;
    }
    public function find_storage(string $type, int $gb) {
        $posts = get_posts([
            'post_type' => 'ulp_storage',
            'posts_per_page' => 1,
            'post_status' => 'publish',
            'meta_query' => [[
                'key' => self::META_TYPE,
                'value' => $type,
            ],[
                'key' => self::META_SIZE_GB,
                'value' => $gb,
                'compare' => '=',
                'type' => 'NUMERIC'
            ]]
        ]);
        return $posts ? $this->serialize_post($posts[0]) : null;
    }

    public function upsert_cpu(string $name, float $price, $group_term_id = null): int {
        return $this->upsert_title_item('ulp_cpu', $name, $price, $group_term_id);
    }
    public function upsert_gpu(string $name, float $price, $group_term_id = null): int {
        return $this->upsert_title_item('ulp_gpu', $name, $price, $group_term_id);
    }
    public function upsert_ram(int $gb, float $price, $group_term_id = null): int {
        $title = $gb . ' GB';
        $post_id = $this->upsert_title_item('ulp_ram', $title, $price, $group_term_id);
        update_post_meta($post_id, self::META_SIZE_GB, $gb);
        return $post_id;
    }
    public function upsert_storage(string $type, int $gb, float $price, $group_term_id = null): int {
        $title = $type . ' ' . $gb . ' GB';
        $post_id = $this->upsert_title_item('ulp_storage', $title, $price, $group_term_id);
        update_post_meta($post_id, self::META_TYPE, $type);
        update_post_meta($post_id, self::META_SIZE_GB, $gb);
        return $post_id;
    }

    private function upsert_title_item(string $post_type, string $title, float $price, $group_term_id = null): int {
        $existing = get_page_by_title($title, OBJECT, $post_type);
        if ($existing) {
            $post_id = $existing->ID;
            update_post_meta($post_id, self::META_BASE_PRICE, $price);
        } else {
            $post_id = wp_insert_post([
                'post_type' => $post_type,
                'post_status' => 'publish',
                'post_title' => $title,
            ]);
            update_post_meta($post_id, self::META_BASE_PRICE, $price);
        }
        if ($group_term_id) {
            wp_set_post_terms($post_id, [$group_term_id], 'ulp_group', false);
        }
        return (int)$post_id;
    }

    private function serialize_post(WP_Post $p): array {
        $meta = get_post_meta($p->ID);
        return [
            'id' => (int)$p->ID,
            'name' => $p->post_title,
            'base_price' => isset($meta[self::META_BASE_PRICE][0]) ? (float)$meta[self::META_BASE_PRICE][0] : 0,
            'size_gb' => isset($meta[self::META_SIZE_GB][0]) ? (int)$meta[self::META_SIZE_GB][0] : null,
            'type' => isset($meta[self::META_TYPE][0]) ? $meta[self::META_TYPE][0] : null,
            'group_ids' => wp_get_post_terms($p->ID, 'ulp_group', ['fields' => 'ids'])
        ];
    }

    private function map_type_to_cpt(string $type): ?string {
        switch ($type) {
            case 'cpu': return 'ulp_cpu';
            case 'gpu': return 'ulp_gpu';
            case 'ram': return 'ulp_ram';
            case 'storage': return 'ulp_storage';
            default: return null;
        }
    }
}