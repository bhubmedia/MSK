<?php
// Website pages: the list of pages that can be edited in the CMS.
// Admins and website editors only. See private/CMS-PLAN.md.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/cms.php';
require PRIVATE_DIR . '/site/site.php';
$user = require_role('admin', 'editor');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'rebuild' && $user['role'] === 'admin') {
    csrf_check();
    $failed = cms_republish_all();
    log_activity('cms', 0, (int)$user['id'], 'rebuild', 'Rebuilt all website pages');
    flash($failed ? 'Some pages could not be updated: ' . $failed[0] : 'All ' . count(site_pages()) . ' pages were rebuilt.', $failed ? 'err' : 'ok');
    redirect('/admin/website.php');
}
website_page('Website pages', 'pages', $user);

$rows = [];
foreach (db()->query('SELECT p.path, p.draft_at, d.name AS draft_name, r.created_at AS pub_at, u.name AS pub_name
    FROM cms_pages p LEFT JOIN admin_users d ON d.id = p.draft_by LEFT JOIN cms_revisions r ON r.id = p.published_rev LEFT JOIN admin_users u ON u.id = r.created_by')->fetchAll() as $r) {
    $rows[$r['path']] = $r;
}
?>
<div class="head"><div><h1>Website pages</h1><p class="sub">Edit a page, preview it, then publish. Every published version is kept, so you can go back to an earlier one.</p></div></div>
<div class="table-wrap" style="max-width:960px">
<table>
  <thead><tr><th>Page</th><th>Live version</th><th>Unpublished edits</th><th></th></tr></thead>
  <tbody>
  <?php foreach (SITE_PAGES as $path => $tpl): $r = $rows[$path] ?? null; ?>
    <tr>
      <td><strong><?= e(cms_page_def($path)['label']) ?></strong><div class="small"><?php $href = $path === '' || str_ends_with($path, '.html') ? $path : $path . '/'; ?><a href="/<?= e($href) ?>" target="_blank" rel="noopener">/<?= e($href) ?></a></div></td>
      <td class="small"><?= $r && $r['pub_at'] ? e(format_date($r['pub_at'], true) . ' by ' . ($r['pub_name'] ?? 'unknown')) : 'Original wording (not edited yet)' ?></td>
      <td><?= $r && $r['draft_at'] ? '<span class="pill p-pending">Draft</span> <span class="small">' . e(($r['draft_name'] ?? '') . ', ' . format_date($r['draft_at'], true)) . '</span>' : '<span class="small">None</span>' ?></td>
      <td><a class="btn" href="/admin/page-edit.php?p=<?= e(rawurlencode($path)) ?>">Edit</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<p class="small" style="max-width:960px;margin-top:14px">Photos and PDF documents are managed in Photos &amp; files. Blog posts are under Blog.</p>
<?php if ($user['role'] === 'admin'): ?>
<form method="post" class="card" style="max-width:960px;margin-top:18px" onsubmit="return confirm('Rebuild every page from its published content?')"><?= csrf_field() ?><input type="hidden" name="do" value="rebuild">
  <h3 style="margin:0 0 6px">Rebuild all pages</h3>
  <p class="small" style="margin:0 0 12px">Writes every page again from what is published. Use it after the website moves folder or after the review setting in config.php changes.</p>
  <button class="btn" type="submit">Rebuild all pages</button>
</form>
<?php endif; ?>
<?php admin_footer();
