<?php
// Photos & files: upload photos (made into WebP sizes) and PDF documents, see where each is used, delete unused ones.
// Admins and website editors only. See private/CMS-PLAN.md.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/cms.php';
require PRIVATE_DIR . '/site/site.php';
require PRIVATE_DIR . '/media.php';
$user = require_role('admin', 'editor');

$tab = ($_GET['t'] ?? '') === 'docs' ? 'docs' : 'photos';
$self = '/admin/media.php' . ($tab === 'docs' ? '?t=docs' : '');
$error = null;
$form = ['name' => '', 'alt' => ''];

if (cms_ready() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = (string)($_POST['do'] ?? '');
    $kind = $tab === 'docs' ? 'document' : 'photo';
    if ($do === 'delete') {
        $name = (string)($_POST['name'] ?? '');
        $err = media_delete($kind, $name, (int)$user['id']);
        flash($err ?? ucfirst($kind) . ' "' . $name . '" deleted.', $err ? 'err' : 'ok');
        redirect($self);
    }
    if ($do === 'upload') {
        $form = ['name' => clean_line((string)($_POST['name'] ?? ''), 60), 'alt' => clean_line((string)($_POST['alt'] ?? ''), 200)];
        $file = $_FILES['file'] ?? [];
        [$saved, $error] = $kind === 'photo'
            ? media_save_photo($file, $form['name'], $form['alt'], (int)$user['id'])
            : media_save_document($file, $form['name'], $form['alt'], (int)$user['id']);
        if ($saved !== null) {
            flash(($kind === 'photo' ? 'Photo uploaded as "' : 'Document uploaded as "') . $saved . '".');
            redirect($self . ($kind === 'photo' ? '#p-' . $saved : ''));
        }
    }
}

// A POST larger than post_max_size arrives empty, with no error from PHP itself.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $error = 'The file is too large for this server. Try a smaller copy.';
}

website_page('Photos & files', 'media', $user);
$photos = $tab === 'photos' ? media_photos() : [];
$docs = $tab === 'docs' ? media_documents() : [];
$canConvert = function_exists('imagewebp');
?>
<div class="head"><div><h1>Photos &amp; files</h1><p class="sub">Upload once, then choose it in any page or post. Photos are resized and saved in the fast-loading WebP format automatically.</p></div></div>

<div class="tabs" style="margin-top:-6px">
  <a href="/admin/media.php" class="<?= $tab === 'photos' ? 'on' : '' ?>">Photos</a>
  <a href="/admin/media.php?t=docs" class="<?= $tab === 'docs' ? 'on' : '' ?>">Documents (PDF)</a>
</div>

<?php if ($error): ?><div class="flash flash-err" role="alert" style="max-width:960px"><?= e($error) ?></div><?php endif; ?>

<div class="card" style="max-width:960px;margin-bottom:18px">
<?php if ($tab === 'photos'): ?>
  <h3 style="margin:0 0 4px">Upload a photo</h3>
  <p class="small" style="margin:0 0 12px">JPG, PNG or WebP, up to <?= intdiv(MEDIA_PHOTO_MAX_BYTES, 1048576) ?> MB. Landscape photos at least 1280 pixels wide look best. Camera details such as location are removed.</p>
  <?php if (!$canConvert): ?><div class="flash flash-err" role="alert">This server cannot convert photos yet: PHP's GD extension with WebP is missing. Ask the web host to switch it on (see Website &gt; System check).</div><?php endif; ?>
<?php else: ?>
  <h3 style="margin:0 0 4px">Upload a document</h3>
  <p class="small" style="margin:0 0 12px">PDF only, up to <?= intdiv(MEDIA_DOC_MAX_BYTES, 1048576) ?> MB. For example a fee structure, circular or prospectus. Copy its link into a page or post.</p>
<?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="f" novalidate><?= csrf_field() ?><input type="hidden" name="do" value="upload">
    <div class="row"><label class="l" for="m_file">File *</label><input type="file" id="m_file" name="file" required accept="<?= $tab === 'photos' ? 'image/jpeg,image/png,image/webp' : 'application/pdf' ?>"></div>
    <?= cms_field_html(['key' => 'alt', 'label' => $tab === 'photos' ? 'What the photo shows' : 'Title', 'type' => 'text', 'max' => 200, 'required' => true,
        'hint' => $tab === 'photos' ? 'One sentence, for example "Students building a robot in the STEAM lab". Pages use it unless you change it there.' : 'For example "Fee structure 2027-28".'], $form['alt']) ?>
    <?= cms_field_html(['key' => 'name', 'label' => 'Short name (optional)', 'type' => 'text', 'max' => 60,
        'hint' => 'Small words joined by dashes, for example robotics-club. Made from the ' . ($tab === 'photos' ? 'file name' : 'title') . ' if left empty.'], $form['name']) ?>
    <button class="btn btn-red" type="submit"<?= $tab === 'photos' && !$canConvert ? ' disabled' : '' ?>>Upload</button>
  </form>
</div>

<?php if ($tab === 'photos'): ?>
<p class="small" style="max-width:960px"><?= count($photos) ?> photos. Delete is only possible for photos no page uses.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;max-width:1200px">
  <?php foreach ($photos as $p): ?>
  <figure id="p-<?= e($p['name']) ?>" class="card" style="margin:0;padding:10px">
    <a href="/assets/img/<?= e($p['name']) ?>-1280.webp" target="_blank" rel="noopener"><img src="/assets/img/<?= e($p['name']) ?>-640.webp" alt="<?= e($p['alt']) ?>" loading="lazy" style="width:100%;aspect-ratio:16/10;object-fit:cover;border-radius:6px;display:block"></a>
    <figcaption style="margin-top:8px">
      <div class="mono" style="font-size:13px;word-break:break-all"><?= e($p['name']) ?></div>
      <?php if ($p['alt'] !== ''): ?><div class="small"><?= e($p['alt']) ?></div><?php endif; ?>
      <div class="small"><?= e(number_format($p['bytes'] / 1024)) ?> KB<?= $p['created_at'] !== '' ? ' · ' . e(format_date($p['created_at'])) . ($p['uploader'] ? ' · ' . e($p['uploader']) : '') : '' ?></div>
      <form method="post" style="margin-top:6px" onsubmit="return confirm('Delete this photo? This cannot be undone.')"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="name" value="<?= e($p['name']) ?>"><button class="btn" type="submit" style="padding:4px 10px;font-size:12px">Delete</button></form>
    </figcaption>
  </figure>
  <?php endforeach; ?>
</div>
<?php else: ?>
<div class="table-wrap" style="max-width:960px">
<table>
  <thead><tr><th>Document</th><th>Link to use in a page</th><th>Size</th><th></th></tr></thead>
  <tbody>
  <?php if (!$docs): ?><tr><td colspan="4" class="small">No documents yet.</td></tr><?php endif; ?>
  <?php foreach ($docs as $d): $link = '/assets/docs/' . $d['name'] . '.pdf'; ?>
    <tr>
      <td><strong><?= e($d['alt']) ?></strong><div class="small"><?= e(format_date($d['created_at'])) ?><?= $d['uploader'] ? ' · ' . e($d['uploader']) : '' ?></div></td>
      <td><a class="mono" style="font-size:13px" href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e($link) ?></a></td>
      <td class="small"><?= e(number_format($d['bytes'] / 1024)) ?> KB</td>
      <td><form method="post" onsubmit="return confirm('Delete this document? Links to it will stop working.')"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="name" value="<?= e($d['name']) ?>"><button class="btn" type="submit">Delete</button></form></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<p class="small" style="max-width:960px;margin-top:10px">In a blog post, link to a document like this: <span class="mono">[Fee structure](/assets/docs/fee-structure-2027-28.pdf)</span></p>
<?php endif; ?>
<?php admin_footer();
