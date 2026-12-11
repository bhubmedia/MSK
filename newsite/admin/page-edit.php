<?php
// Edit one website page: save a draft, preview it, publish it, or bring back an earlier version.
// Admins and website editors only. See private/CMS-PLAN.md.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/cms.php';
require PRIVATE_DIR . '/site/site.php';
require PRIVATE_DIR . '/media.php';
$user = require_role('admin', 'editor');

$path = (string)($_GET['p'] ?? '');
if (!array_key_exists($path, site_pages())) {
    http_response_code(404);
    exit('That page is not in the CMS.');
}
$self = '/admin/page-edit.php?p=' . rawurlencode($path);
$uid = (int)$user['id'];
$errors = [];
$content = cms_ready() ? cms_page_content($path, 'draft') : [];
$isPost = site_pages()[$path] === 'post';
// a post started in the CMS and never published: it only exists as a draft, and "discard" deletes it
$newPost = $isPost && !is_file(PRIVATE_DIR . '/site/posts/' . substr($path, 5) . '.php') && !(cms_page_row($path)['published_rev'] ?? null);
$back = $isPost ? ['/admin/blog.php', 'Blog posts'] : ['/admin/website.php', 'All pages'];

/** A post shows up on the blog page, the home page and its neighbours, so those are rewritten too. Returns a warning to add to the message. */
function after_post_publish(bool $isPost): string
{
    $failed = $isPost ? cms_republish_all() : [];
    return $failed ? ' But some pages could not be updated: ' . implode(' ', array_unique($failed)) : '';
}

if (cms_ready() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = (string)($_POST['do'] ?? '');

    if ($do === 'restore') {
        $rev = (int)($_POST['rev'] ?? 0);
        $old = cms_revision($rev, $path);
        $err = $old === null ? 'That version was not found.' : cms_publish($path, array_merge(cms_page_defaults($path), $old), $uid, 'Brought back version #' . $rev, false);
        flash($err ?? 'Version #' . $rev . ' is live again.' . after_post_publish($isPost), $err ? 'err' : 'ok');
        redirect($self);
    }
    if ($do === 'discard' && $newPost) {
        db()->prepare('DELETE FROM cms_pages WHERE path = ?')->execute([$path]);
        log_activity('cms', 0, $uid, 'delete', '/' . $path . ': unpublished post deleted');
        flash('The unpublished post was deleted.');
        redirect('/admin/blog.php');
    }
    if ($do === 'discard') {
        db()->prepare('UPDATE cms_pages SET draft = NULL, draft_by = NULL, draft_at = NULL WHERE path = ?')->execute([$path]);
        flash('Unpublished edits discarded. The form now shows the live version.');
        redirect($self);
    }
    if (in_array($do, ['save', 'preview', 'publish'], true)) {
        [$posted, $errors] = cms_clean_page($path, $_POST, $content);
        if (!$errors) {
            if ($do === 'publish') {
                $err = cms_publish($path, $posted, $uid, 'Published');
                flash($err ?? ($isPost && empty($posted['show']) ? 'Published. The post is hidden from the website.' : 'Published. The page is live.') . after_post_publish($isPost), $err ? 'err' : 'ok');
                if ($err) {
                    cms_save_draft($path, $posted, $uid);       // keep the work even if the file could not be written
                }
                redirect($self);
            }
            cms_save_draft($path, $posted, $uid);
            if ($do === 'preview') {
                redirect('/admin/page-preview.php?p=' . rawurlencode($path));
            }
            flash('Draft saved. It is not live until you publish.');
            redirect($self);
        }
        $content = $posted;                                    // show what they typed, with the problems marked
    }
}

$label = $isPost ? 'Blog post: ' . ($content['title'] !== '' ? $content['title'] : substr($path, 5)) : cms_page_def($path)['label'];
website_page('Edit ' . $label, $isPost ? 'blog' : 'pages', $user);
$row = cms_page_row($path);
$live = $row && $row['published_rev'] ? db()->query('SELECT r.created_at, u.name FROM cms_revisions r LEFT JOIN admin_users u ON u.id = r.created_by WHERE r.id = ' . (int)$row['published_rev'])->fetch() : null;
$hist = db()->prepare('SELECT r.id, r.note, r.created_at, u.name FROM cms_revisions r LEFT JOIN admin_users u ON u.id = r.created_by WHERE r.path = ? ORDER BY r.id DESC LIMIT 20');
$hist->execute([$path]);
$history = $hist->fetchAll();
?>
<div class="head">
  <div><h1><?= e($label) ?></h1>
    <p class="sub">
    <?php if ($newPost): ?>
      Not published yet. Visitors cannot see it.
    <?php else: ?>
      Live: <?= $live ? e(format_date($live['created_at'], true) . ' by ' . ($live['name'] ?? 'unknown')) : 'the original wording' ?>
      · <a href="/<?= e($path === '' ? '' : $path . '/') ?>" target="_blank" rel="noopener">View live page</a>
    <?php endif; ?>
    </p>
  </div>
  <a class="btn" href="<?= e($back[0]) ?>"><?= e($back[1]) ?></a>
</div>

<?php if ($newPost && !$errors): ?>
<div class="flash flash-ok" role="status" style="max-width:860px;display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap">
  <span>Saved as a draft. Publish when it is ready.</span>
  <form method="post" onsubmit="return confirm('Delete this unpublished post?')"><?= csrf_field() ?><input type="hidden" name="do" value="discard"><button class="btn" type="submit">Delete post</button></form>
</div>
<?php elseif ($row && $row['draft'] !== null && !$errors): ?>
<div class="flash flash-ok" role="status" style="max-width:860px;display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap">
  <span>This form shows unpublished edits saved by <?= e($row['draft_name'] ?? 'someone') ?>, <?= e(format_date((string)$row['draft_at'], true)) ?>.</span>
  <form method="post" onsubmit="return confirm('Throw away the unpublished edits?')"><?= csrf_field() ?><input type="hidden" name="do" value="discard"><button class="btn" type="submit">Discard edits</button></form>
</div>
<?php endif; ?>
<?php if ($errors): ?>
<div class="flash flash-err" role="alert" style="max-width:860px">Please fix <?= count($errors) ?> problem<?= count($errors) === 1 ? '' : 's' ?>. Nothing was saved.
  <ul style="margin:6px 0 0 18px"><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" class="f" style="max-width:860px" novalidate><?= csrf_field() ?>
  <p class="small" style="margin:0 0 12px">Type <span class="mono">{year}</span> anywhere to show the admissions year from Website settings. Address, phone and email are in Settings.</p>
  <?= cms_page_form($path, $content, $errors) ?>
  <div class="card" style="position:sticky;bottom:0;display:flex;gap:10px;flex-wrap:wrap;align-items:center;z-index:5">
    <button class="btn" type="submit" name="do" value="save">Save draft</button>
    <button class="btn" type="submit" name="do" value="preview" formtarget="_blank">Preview</button>
    <button class="btn btn-red" type="submit" name="do" value="publish">Publish</button>
    <span class="small">Preview opens in a new tab. Publish makes the page live.</span>
  </div>
</form>

<div class="card" style="max-width:860px;margin-top:18px">
  <h3 style="margin:0 0 12px">Published versions</h3>
  <?php if (!$history): ?><p class="small">None yet. The page shows its original wording until the first publish.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Version</th><th>When</th><th>Who</th><th>Note</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($history as $h): $isLive = $row && (int)$row['published_rev'] === (int)$h['id']; ?>
      <tr>
        <td>#<?= (int)$h['id'] ?><?= $isLive ? ' <span class="pill p-closed">Live</span>' : '' ?></td>
        <td class="small"><?= e(format_date($h['created_at'], true)) ?></td>
        <td class="small"><?= e($h['name'] ?? 'unknown') ?></td>
        <td class="small"><?= e((string)$h['note']) ?></td>
        <td><?php if (!$isLive): ?><form method="post" onsubmit="return confirm('Make version #<?= (int)$h['id'] ?> live again? Unpublished edits stay as a draft.')"><?= csrf_field() ?><input type="hidden" name="do" value="restore"><input type="hidden" name="rev" value="<?= (int)$h['id'] ?>"><button class="btn" type="submit">Bring back</button></form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<?= media_picker() ?>
<?php admin_footer();
