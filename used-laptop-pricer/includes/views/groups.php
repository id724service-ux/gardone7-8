<?php
if (!defined('ABSPATH')) { exit; }

$error = null; $notice = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_admin_referer('ulp_groups')) {
    $term_id = (int)($_POST['term_id'] ?? 0);
    $action = sanitize_text_field($_POST['action_type'] ?? '');
    $target_term_id = (int)($_POST['target_term_id'] ?? 0);
    if ($term_id) {
        $term = get_term($term_id, 'ulp_group');
        if (is_wp_error($term) || !$term) { $error = __('Invalid term', 'used-laptop-pricer'); }
        else {
            $posts_in_term = get_posts([ 'post_type' => ['ulp_cpu','ulp_gpu','ulp_ram','ulp_storage'], 'numberposts' => -1, 'tax_query' => [[ 'taxonomy'=>'ulp_group','field'=>'term_id','terms'=>[$term_id] ]] ]);
            if (empty($posts_in_term)) {
                wp_delete_term($term_id, 'ulp_group');
                $notice = __('Group deleted.', 'used-laptop-pricer');
            } else {
                if ($action === 'transfer' && $target_term_id) {
                    foreach ($posts_in_term as $p) {
                        wp_set_post_terms($p->ID, [$target_term_id], 'ulp_group', false);
                    }
                    wp_delete_term($term_id, 'ulp_group');
                    $notice = __('Transferred and deleted.', 'used-laptop-pricer');
                } elseif ($action === 'archive') {
                    foreach ($posts_in_term as $p) {
                        wp_update_post(['ID' => $p->ID, 'post_status' => 'draft']);
                    }
                    wp_delete_term($term_id, 'ulp_group');
                    $notice = __('Archived and deleted.', 'used-laptop-pricer');
                } else {
                    $error = __('Please choose transfer target or archive.', 'used-laptop-pricer');
                }
            }
        }
    }
}

$terms = get_terms([ 'taxonomy' => 'ulp_group', 'hide_empty' => false ]);
?>
<div class="wrap">
    <h1><?php esc_html_e('Groups', 'used-laptop-pricer'); ?></h1>
    <?php if ($error): ?><div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div><?php endif; ?>
    <?php if ($notice): ?><div class="notice notice-success"><p><?php echo esc_html($notice); ?></p></div><?php endif; ?>

    <table class="widefat">
        <thead><tr><th>Group</th><th>Count</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($terms as $t): $count = (int)$t->count; ?>
            <tr>
                <td><?php echo esc_html($t->name); ?></td>
                <td><?php echo esc_html((string)$count); ?></td>
                <td>
                    <form method="post" style="display:inline">
                        <?php wp_nonce_field('ulp_groups'); ?>
                        <input type="hidden" name="term_id" value="<?php echo esc_attr((string)$t->term_id); ?>" />
                        <?php if ($count === 0): ?>
                            <button class="button">حذف</button>
                        <?php else: ?>
                            <select name="action_type">
                                <option value="transfer">انتقال به گروه</option>
                                <option value="archive">آرشیو همه</option>
                            </select>
                            <select name="target_term_id">
                                <option value="">—</option>
                                <?php foreach ($terms as $t2): if ($t2->term_id === $t->term_id) continue; ?>
                                    <option value="<?php echo esc_attr((string)$t2->term_id); ?>"><?php echo esc_html($t2->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="button button-primary">اجرا</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>