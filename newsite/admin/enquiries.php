<?php
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/meta_lib.php';
$user = require_role('admin', 'staff');
$pdo = db();

[$where, $params] = list_filters('enquiry');

$sorts = ['date' => 'created_at', 'name' => 'parent_name', 'status' => 'status', 'class' => 'class_applying'];
$sort = (string)($_GET['sort'] ?? 'date');
$sort = isset($sorts[$sort]) ? $sort : 'date';
$dir = (($_GET['dir'] ?? 'desc') === 'asc') ? 'ASC' : 'DESC';
$perAsked = (int)($_GET['per'] ?? 10);
$per = in_array($perAsked, [10, 25, 50, 100], true) ? $perAsked : 10;
$page = max(1, (int)($_GET['page'] ?? 1));

$cnt = $pdo->prepare('SELECT COUNT(*) FROM enquiries' . $where);
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$offset = ($page - 1) * $per;

$sql = 'SELECT e.*, u.name AS assignee FROM (SELECT * FROM enquiries' . $where
     . ' ORDER BY ' . $sorts[$sort] . ' ' . $dir . ', id DESC LIMIT ' . $per . ' OFFSET ' . $offset . ') e'
     . ' LEFT JOIN admin_users u ON u.id = e.assigned_to ORDER BY e.' . $sorts[$sort] . ' ' . $dir . ', e.id DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$campaignNames = [];
if (meta_schema_ready()) {
    $campaignNames = array_column($pdo->query("SELECT DISTINCT campaign_name FROM enquiries WHERE campaign_name IS NOT NULL AND campaign_name <> '' ORDER BY campaign_name")->fetchAll(), 'campaign_name');
}
$today = date('Y-m-d 00:00:00');
$week = date('Y-m-d 00:00:00', strtotime('-6 days'));
$one = fn(string $q, array $p = []) => (function () use ($pdo, $q, $p) { $s = $pdo->prepare($q); $s->execute($p); return (int)$s->fetchColumn(); })();
$mToday = $one('SELECT COUNT(*) FROM enquiries WHERE created_at >= ?', [$today]);
$mWeek = $one('SELECT COUNT(*) FROM enquiries WHERE created_at >= ?', [$week]);
$mAll = $one('SELECT COUNT(*) FROM enquiries');
$mNew = $one("SELECT COUNT(*) FROM enquiries WHERE status = 'New'");

function sort_link(string $key, string $label, string $current, string $dir): string
{
    $next = ($current === $key && $dir === 'DESC') ? 'asc' : 'desc';
    $arrow = $current === $key ? ($dir === 'DESC' ? ' &#9660;' : ' &#9650;') : '';
    return '<a href="?' . e(query_string(['sort' => $key, 'dir' => $next, 'page' => ''])) . '">' . e($label) . $arrow . '</a>';
}

admin_header('Student enquiries', 'enquiries', $user);
?>
<div class="head">
  <div><h1>Student enquiries</h1><p class="sub">Manage and respond to student enquiries</p></div>
  <div class="btns">
    <?php meta_refresh_widget(false); ?>
    <button type="button" class="btn" onclick="window.print()">Print</button>
    <button type="button" class="btn btn-red" onclick="window.print()" title="Choose Save as PDF in the print window">Export PDF</button>
    <a class="btn btn-green" href="/admin/export.php?<?= e(query_string(['type' => 'enquiries', 'page' => '', 'sort' => '', 'dir' => '', 'per' => ''])) ?>">Export CSV</a>
  </div>
</div>

<div class="cards">
  <div class="metric"><span>New today</span><b><?= $mToday ?></b></div>
  <div class="metric"><span>Last 7 days</span><b><?= $mWeek ?></b></div>
  <div class="metric"><span>All time</span><b><?= $mAll ?></b></div>
  <div class="metric"><span>Awaiting a call</span><b><?= $mNew ?></b></div>
</div>

<form class="filters" method="get">
  <input type="search" name="q" placeholder="Search name, phone, email, class or message" value="<?= e($_GET['q'] ?? '') ?>">
  <select name="source"><?= admin_options(SOURCES, (string)($_GET['source'] ?? ''), 'All sources') ?></select>
  <select name="status"><?= admin_options(ENQUIRY_STATUSES, (string)($_GET['status'] ?? ''), 'All statuses') ?></select>
  <?php if ($campaignNames): ?><select name="campaign"><?= admin_options(array_combine($campaignNames, $campaignNames), (string)($_GET['campaign'] ?? ''), 'All campaigns') ?></select><?php endif; ?>
  <input type="date" name="from" value="<?= e($_GET['from'] ?? '') ?>" aria-label="From date" title="From date">
  <input type="date" name="to" value="<?= e($_GET['to'] ?? '') ?>" aria-label="To date" title="To date">
  <button class="btn" type="submit">Filter</button>
  <?php if ($_GET): ?><a class="btn" href="/admin/enquiries.php">Clear</a><?php endif; ?>
</form>

<p class="small"><?= $total ? 'Showing ' . ($offset + 1) . '&ndash;' . ($offset + count($rows)) . ' of ' . $total . ' enquiries' : 'No enquiries match' ?></p>

<div class="table-wrap">
<?php if (!$rows): ?>
  <div class="empty">No enquiries yet. They show up here as soon as someone submits a form.</div>
<?php else: ?>
<table>
  <thead><tr>
    <th><?= sort_link('name', 'Name', $sort, $dir) ?></th><th>Contact</th><th><?= sort_link('class', 'Class', $sort, $dir) ?></th>
    <th>Message</th><th><?= sort_link('status', 'Status', $sort, $dir) ?></th><th><?= sort_link('date', 'Date', $sort, $dir) ?></th><th>Actions</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a class="rowlink" href="/admin/enquiry.php?id=<?= (int)$r['id'] ?>"><?= e($r['child_name'] ?: $r['parent_name']) ?></a>
        <?php if ($r['child_name'] && $r['parent_name'] !== 'Not provided'): ?><div class="small">Parent: <?= e($r['parent_name']) ?></div><?php endif; ?>
        <?php if (($r['source'] ?? '') === 'meta'): ?><div class="small"><span class="tag">Meta Ads</span> <?= e($r['campaign_name'] ?? '') ?></div>
        <?php elseif (!empty($r['utm_campaign'])): ?><div class="small"><span class="tag"><?= e($r['utm_source'] ?: 'Ad') ?></span> <?= e($r['utm_campaign']) ?></div><?php endif; ?></td>
      <td><?= e($r['phone']) ?><?php if ($r['email']): ?><div class="small"><?= e($r['email']) ?></div><?php endif; ?></td>
      <td><?= e($r['class_applying'] ?: ($r['curriculum'] ?: '')) ?></td>
      <td style="max-width:260px"><?= e(mb_strimwidth((string)$r['message'], 0, 70, '...')) ?></td>
      <td><?= status_pill($r['status']) ?></td>
      <td class="small"><?= e(format_date($r['created_at'])) ?></td>
      <td style="white-space:nowrap">
        <?php if ($r['phone'] !== ''): ?><a class="btn btn-green" style="padding:4px 10px" href="tel:+91<?= e($r['phone']) ?>">Call</a><?php endif; ?>
        <a class="btn" style="padding:4px 10px;color:#1e40af" href="/admin/enquiry.php?id=<?= (int)$r['id'] ?>">View Details</a>
        <?php if ($user['role'] === 'admin'): ?>
        <form method="post" action="/admin/enquiry.php" style="display:inline" onsubmit="return confirm('Delete this enquiry for good? This cannot be undone.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="do" value="delete">
          <button class="btn btn-danger" style="padding:4px 10px" type="submit">Delete</button></form>
        <?php endif; ?>
      </td>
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
