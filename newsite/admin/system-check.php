<?php
// Admin-only: checks the hosting can run the website CMS (image processing, writable folders, upload limits).
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/cms.php';
$user = require_admin();

/** Can PHP create a file in this folder? Tries a real write, because is_writable() can be wrong on shared hosting. */
function can_write(string $dir): bool
{
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return false;
    }
    $probe = $dir . '/.write-test-' . bin2hex(random_bytes(4));
    $ok = @file_put_contents($probe, 'ok') === 2;
    @unlink($probe);
    return $ok;
}

$root = dirname(__DIR__);
$gd = extension_loaded('gd');
$checks = [
    // [label, ok, detail, needed for]
    ['PHP version', version_compare(PHP_VERSION, '8.0', '>='), PHP_VERSION, 'Everything (8.0 or newer)'],
    ['Database', $ready = cms_ready(), $ready ? 'CMS tables in place' : 'Run the database update', 'Saving website content'],
    ['GD image library', $gd, $gd ? (gd_info()['GD Version'] ?? 'loaded') : 'not loaded', 'Resizing uploaded photos'],
    ['WebP output', $gd && function_exists('imagewebp'), $gd && function_exists('imagewebp') ? 'available' : 'missing', 'Fast-loading photos'],
    ['File type detection', extension_loaded('fileinfo'), extension_loaded('fileinfo') ? 'fileinfo loaded' : 'fileinfo missing', 'Checking uploads are real images or PDFs'],
    ['Multibyte text', extension_loaded('mbstring'), extension_loaded('mbstring') ? 'mbstring loaded' : 'mbstring missing', 'Text with non-English characters'],
    ['Website folder writable', can_write($root), $root, 'Publishing pages'],
    ['Photos folder writable', can_write($root . '/assets/img'), $root . '/assets/img', 'Uploading photos'],
    ['Documents folder writable', is_dir($root . '/assets/docs') ? can_write($root . '/assets/docs') : can_write($root . '/assets'), $root . '/assets/docs', 'Uploading PDF documents'],
];
$limits = [
    'Largest upload' => ini_get('upload_max_filesize'),
    'Largest form post' => ini_get('post_max_size'),
    'Memory per request' => ini_get('memory_limit'),
    'Database driver' => (string)config('db_driver', 'mysql'),
];
$failed = count(array_filter($checks, fn($c) => !$c[1]));

website_page('System check', 'check', $user);
?>
<div class="head"><div><h1>System check</h1><p class="sub">Whether this hosting has what the website CMS needs.</p></div></div>
<div class="flash <?= $failed ? 'flash-err' : 'flash-ok' ?>" role="status" style="max-width:860px">
  <?= $failed ? e($failed . ' check' . ($failed === 1 ? '' : 's') . ' need attention.') : 'Everything the CMS needs is in place.' ?>
</div>
<div class="table-wrap" style="max-width:860px;margin-bottom:18px">
<table>
  <thead><tr><th>Check</th><th>Result</th><th>Details</th><th>Needed for</th></tr></thead>
  <tbody>
  <?php foreach ($checks as [$label, $ok, $detail, $for]): ?>
    <tr>
      <td><strong><?= e($label) ?></strong></td>
      <td><?= $ok ? '<span class="pill p-closed">OK</span>' : '<span class="pill p-rejected">Problem</span>' ?></td>
      <td class="small mono"><?= e($detail) ?></td>
      <td class="small"><?= e($for) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<div class="card" style="max-width:860px">
  <h3 style="margin:0 0 12px">Limits</h3>
  <div class="kv">
  <?php foreach ($limits as $k => $v): ?><div><span class="small"><?= e($k) ?></span> <strong><?= e($v) ?></strong></div><?php endforeach; ?>
  </div>
  <p class="small" style="margin:12px 0 0">Photos up to 15 MB need "Largest upload" and "Largest form post" of at least 16M. Change them in cPanel under Select PHP Version → Options.</p>
</div>
<?php admin_footer();
