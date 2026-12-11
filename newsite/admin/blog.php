<?php
// Blog posts: the list, and starting a new post. Editing, preview and publishing use the page editor.
// Admins and website editors only. See private/CMS-PLAN.md.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/cms.php';
require PRIVATE_DIR . '/site/site.php';
$user = require_role('admin', 'editor');

$errors = [];
$title = '';
$slug = '';
if (cms_ready() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $title = clean_line((string)($_POST['title'] ?? ''), 160);
    $slug = clean_line((string)($_POST['slug'] ?? ''), 80);
    if ($slug === '') {
        $slug = substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-'), 0, 80);
        $slug = rtrim($slug, '-');
    }
    if ($title === '') {
        $errors['title'] = 'Title is required.';
    }
    if ($title === '' && $slug === '') {
        // the title error says it all
    } elseif (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) || strlen($slug) < 3) {
        $errors['slug'] = 'Use at least 3 small letters, numbers and dashes, for example right-age-for-preschool.';
    } elseif (isset(site_pages()['blog/' . $slug])) {
        $errors['slug'] = 'A post already uses this web address. Choose another.';
    }
    if (!$errors) {
        cms_save_draft('blog/' . $slug, ['title' => $title, 'seo_title' => ''], (int)$user['id']);
        flash('Post started. Fill in the details, preview it, then publish.');
        redirect('/admin/page-edit.php?p=' . rawurlencode('blog/' . $slug));
    }
}

website_page('Blog posts', 'blog', $user);

$posts = [];
foreach (site_pages() as $path => $tpl) {
    if ($tpl !== 'post') {
        continue;
    }
    $row = cms_page_row($path);
    $published = is_file(PRIVATE_DIR . '/site/posts/' . substr($path, 5) . '.php') || !empty($row['published_rev']);
    $c = cms_page_content($path, $published ? 'published' : 'draft');
    $posts[] = ['path' => $path, 'c' => $c, 'published' => $published, 'row' => $row];
}
usort($posts, fn($a, $b) => $b['c']['date'] <=> $a['c']['date']);
?>
<div class="head"><div><h1>Blog posts</h1><p class="sub">Newest first. Publishing a post also updates the blog page and the three newest posts on the home page.</p></div></div>

<div class="card" style="max-width:960px;margin-bottom:18px">
  <h3 style="margin:0 0 12px">Start a new post</h3>
  <form method="post" class="f" novalidate style="display:grid;grid-template-columns:minmax(0,3fr) minmax(0,2fr) auto;gap:12px;align-items:end"><?= csrf_field() ?>
    <?= cms_field_html(['key' => 'title', 'label' => 'Title', 'type' => 'text', 'max' => 160, 'required' => true], $title, $errors['title'] ?? null) ?>
    <?= cms_field_html(['key' => 'slug', 'label' => 'Web address (optional)', 'type' => 'text', 'max' => 80, 'hint' => 'Made from the title if left empty.'], $slug, $errors['slug'] ?? null) ?>
    <div class="row"><button class="btn btn-red" type="submit">Start post</button></div>
  </form>
</div>

<div class="table-wrap" style="max-width:960px">
<table>
  <thead><tr><th>Post</th><th>Date</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($posts as $p): $c = $p['c']; $row = $p['row']; ?>
    <tr>
      <td><strong><?= e($c['title'] !== '' ? $c['title'] : '(no title yet)') ?></strong>
        <div class="small"><?= e($c['category']) ?><?= $c['category'] !== '' ? ' · ' : '' ?>
          <?php if ($p['published'] && !empty($c['show'])): ?><a href="/<?= e($p['path']) ?>/" target="_blank" rel="noopener">/<?= e($p['path']) ?></a><?php else: ?>/<?= e($p['path']) ?><?php endif; ?></div></td>
      <td class="small" style="white-space:nowrap"><?= e(date('j M Y', strtotime($c['date']))) ?></td>
      <td>
        <?php if (!$p['published']): ?><span class="pill p-pending">Not published yet</span>
        <?php elseif (empty($c['show'])): ?><span class="pill p-closed">Hidden</span>
        <?php else: ?><span class="pill p-new">Live</span><?php endif; ?>
        <?php if ($p['published'] && $row && $row['draft'] !== null): ?><div class="small">Unpublished edits</div><?php endif; ?>
      </td>
      <td><a class="btn" href="/admin/page-edit.php?p=<?= e(rawurlencode($p['path'])) ?>">Edit</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php admin_footer();
