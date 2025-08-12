<?php
if (!defined('ABSPATH')) { exit; }
$repo = new ULP_Repository();
$importer = new ULP_Importer($repo);

if (!current_user_can('manage_options')) { wp_die(__('Unauthorized', 'used-laptop-pricer')); }

$changes = null;
$error = null;
$dryRun = true;
$archive = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_admin_referer('ulp_import_export')) {
    try {
        if (isset($_POST['ulp_export'])) {
            $format = sanitize_text_field($_POST['format'] ?? 'xlsx');
            $importer->export_all($format);
        }
        if (isset($_POST['ulp_import_preview'])) {
            $dryRun = true;
            $archive = !empty($_POST['archive_missing']);
            $changes = $importer->import_from_uploaded_file($_FILES['import_file'], $dryRun, $archive);
        }
        if (isset($_POST['ulp_import_apply'])) {
            $dryRun = false;
            $archive = !empty($_POST['archive_missing']);
            $changes = $importer->import_from_uploaded_file($_FILES['import_file'], $dryRun, $archive);
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<div class="wrap">
    <h1><?php esc_html_e('Import / Export', 'used-laptop-pricer'); ?></h1>
    <?php if ($error): ?><div class="notice notice-error"><p><?php echo esc_html($error); ?></p></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <?php wp_nonce_field('ulp_import_export'); ?>
        <h2>Export</h2>
        <p>
            <select name="format">
                <option value="xlsx">XLSX</option>
                <option value="csv">CSV</option>
            </select>
            <button class="button" name="ulp_export" value="1">دانلود Template</button>
        </p>
        <h2>Import</h2>
        <p><input type="file" name="import_file" accept=".xlsx,.csv" required /></p>
        <p>
            <label><input type="checkbox" name="archive_missing" value="1" /> آرشیو موارد غایب</label>
        </p>
        <p>
            <button class="button" name="ulp_import_preview" value="1">پیش
نمایش تغییرات</button>
            <button class="button button-primary" name="ulp_import_apply" value="1">اعمال تغییرات</button>
        </p>
    </form>

    <?php if ($changes): ?>
        <h2>Diff</h2>
        <?php foreach ($changes as $sheet => $list): ?>
            <h3><?php echo esc_html($sheet); ?></h3>
            <table class="widefat">
                <thead><tr><th>Old</th><th>New</th><th>Change</th><th>Row</th></tr></thead>
                <tbody>
                <?php foreach ($list as $c): ?>
                    <tr>
                        <td><?php echo esc_html((string)($c['old_price'] ?? '')); ?></td>
                        <td><?php echo esc_html((string)$c['new_price']); ?></td>
                        <td><?php echo esc_html($c['diff']); ?></td>
                        <td><code><?php echo esc_html(json_encode($c['row'], JSON_UNESCAPED_UNICODE)); ?></code></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endforeach; ?>
    <?php endif; ?>
</div>