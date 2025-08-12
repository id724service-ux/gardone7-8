<?php
if (!defined('ABSPATH')) { exit; }
$svc = new ULP_Bulk_Edit();
$changes = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_admin_referer('ulp_bulk_edit')) {
    $type = sanitize_text_field($_POST['post_type']);
    $args = [
        'fixed' => $_POST['fixed'] !== '' ? (float)$_POST['fixed'] : null,
        'percent' => $_POST['percent'] !== '' ? (float)$_POST['percent'] : null,
        'round' => $_POST['round'] !== '' ? (int)$_POST['round'] : null,
    ];
    if (isset($_POST['preview'])) {
        $changes = $svc->preview($type, $args);
    } else {
        $changes = $svc->apply($type, $args);
    }
}
?>
<div class="wrap">
    <h1><?php esc_html_e('Bulk Edit', 'used-laptop-pricer'); ?></h1>
    <form method="post">
        <?php wp_nonce_field('ulp_bulk_edit'); ?>
        <p>
            <select name="post_type">
                <option value="ulp_cpu">CPU</option>
                <option value="ulp_gpu">GPU</option>
                <option value="ulp_ram">RAM</option>
                <option value="ulp_storage">Storage</option>
            </select>
        </p>
        <p>
            <label>Fixed Price <input type="number" name="fixed" step="1" /></label>
            <label>Percent +/- <input type="number" name="percent" step="0.01" /></label>
            <label>Round to <select name="round"><option value="">None</option><option>10</option><option>100</option><option>1000</option></select></label>
        </p>
        <p>
            <button class="button" name="preview" value="1">Preview</button>
            <button class="button button-primary" name="apply" value="1">Apply</button>
        </p>
    </form>

    <?php if ($changes): ?>
        <h2>Changes</h2>
        <table class="widefat">
            <thead><tr><th>Item</th><th>Old</th><th>New</th></tr></thead>
            <tbody>
            <?php foreach ($changes as $c): ?>
                <tr>
                    <td><?php echo esc_html($c['title']); ?></td>
                    <td><?php echo esc_html((string)$c['old_price']); ?></td>
                    <td><?php echo esc_html((string)$c['new_price']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>