<?php
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
$user = require_role('admin', 'staff');
$pdo = db();

[$where, $params] = list_filters('career');
$perAsked = (int)($_GET['per'] ?? 25);
$per = in_array($perAsked, [10, 25, 50, 100], true) ? $perAsked : 25;
$page = max(1, (int)($_GET['page'] ?? 1));

$cnt = $pdo->prepare('SELECT COUNT(*) FROM career_applications' . $where);
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$offset = ($page - 1) * $per;

$st = $pdo->prepare('SELECT * FROM career_applications' . $where . ' ORDER BY created_at DESC, id DESC LIMIT ' . $per . ' OFFSET ' . $offset);
$st->execute($params);
$rows = $st->fetchAll();

admin_header('Career applications', 'careers', $user);
?>
<div class="head">
  <div><h1>Career applications</h1><p class="sub">CVs are private and open only inside this panel</p></div>
  <div class="btns">
    <button type="button" class="btn" onclick="window.print()">Print</button>
    <a class="btn btn-red" href="/admin/export.php?<?= e(query_string(['type' => 'careers', 'page' => '', 'per' => ''])) ?>">Export CSV</a>
  </div>
</div>

<form class="filters" method="get">
  <input type="search" name="q" placeholder="Search name, phone, email or position" value="<?= e($_GET['q'] ?? '') ?>">
  <select name="status"><?= admin_options(CAREER_STATUSES, (string)($_GET['status'] ?? ''), 'All statuses') ?></select>
  <input type="date" name="from" value="<?= e($_GET['from'] ?? '') ?>" aria-label="From date" title="From date">
  <input type="date" name="to" value="<?= e($_GET['to'] ?? '') ?>" aria-label="To date" title="To date">
  <button class="btn" type="submit">Filter</button>
  <?php if ($_GET): ?><a class="btn" href="/admin/careers.php">Clear</a><?php endif; ?>
</form>

<p class="small"><?= $total ? 'Showing ' . ($offset + 1) . '&ndash;' . ($offset + count($rows)) . ' of ' . $total . ' applications' : 'No applications match' ?></p>

<div class="table-wrap">
<?php if (!$rows): ?>
  <div class="empty">No applications yet. They show up here when someone applies on the careers page.</div>
<?php else: ?>
<table>
  <thead><tr><th>Name</th><th>Position</th><th>Qualification</th><th>Phone</th><th>CV</th><th>Status</th><th>Date</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a class="rowlink" href="/admin/career.php?id=<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a><div class="small"><?= e($r['email']) ?></div></td>
      <td><?= e($r['position']) ?></td>
      <td><?= e($r['qualification']) ?></td>
      <td><?= e($r['phone']) ?></td>
      <td><?php if ($r['cv_file']): ?><a href="/admin/cv.php?id=<?= (int)$r['id'] ?>">Download CV</a>
        <?php elseif (!empty($r['cv_url'])): ?><a href="<?= e($r['cv_url']) ?>" target="_blank" rel="noopener noreferrer">Resume link</a><?php endif; ?></td>
      <td><?= status_pill($r['status']) ?></td>
      <td class="small"><?= e(format_date($r['created_at'])) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div>

<div class="pager">
  <span>Page <?= $page ?> of <?= $pages ?></span>
  <span class="btns">
    <?php if ($page > 1): ?><a class="btn" href="?<?= e(query_string(['page' => $page - 1])) ?>">Previous</a><?php endif; ?>
    <?php if ($page < $pages): ?><a class="btn" href="?<?= e(query_string(['page' => $page + 1])) ?>">Next</a><?php endif; ?>
  </span>
</div>
<?php admin_footer();
