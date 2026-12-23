<?php
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/meta_lib.php';
require PRIVATE_DIR . '/crm.php';
require PRIVATE_DIR . '/crm_ui.php';
$user = require_role('admin', 'staff');
crm_require('Student enquiries', 'enquiries', $user);
$pdo = db();

// The chosen status tab and page size stay in place until someone picks another, even after opening other pages.
if (!isset($_GET['status']) && in_array($_SESSION['enq_status'] ?? '', ENQUIRY_STATUSES, true) && !$_GET) {
    redirect('/admin/enquiries.php?' . http_build_query(['status' => $_SESSION['enq_status']]));
}
$status = (string)($_GET['status'] ?? '');
$status = in_array($status, ENQUIRY_STATUSES, true) ? $status : 'all';
$_SESSION['enq_status'] = $status;
$perAsked = (int)($_GET['per'] ?? $_SESSION['enq_per'] ?? 50);
$per = in_array($perAsked, [25, 50, 100], true) ? $perAsked : 50;
$_SESSION['enq_per'] = $per;

[$where, $params] = list_filters('enquiry');
$sorts = ['date' => 'created_at', 'name' => 'parent_name', 'status' => 'status', 'class' => 'class_applying', 'follow' => 'next_follow_up'];
$sort = (string)($_GET['sort'] ?? 'date');
$sort = isset($sorts[$sort]) ? $sort : 'date';
$dir = (($_GET['dir'] ?? 'desc') === 'asc') ? 'ASC' : 'DESC';
$page = max(1, (int)($_GET['page'] ?? 1));

// numbers on the tabs follow the other filters, so they always match what each tab will show
[$tabWhere, $tabParams] = list_filters('enquiry', false);
$st = $pdo->prepare('SELECT status, COUNT(*) AS n FROM enquiries' . $tabWhere . ' GROUP BY status');
$st->execute($tabParams);
$counts = array_map('intval', array_column($st->fetchAll(), 'n', 'status'));
$total = $status === 'all' ? array_sum($counts) : ($counts[$status] ?? 0);

$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$offset = ($page - 1) * $per;
$st = $pdo->prepare('SELECT * FROM enquiries' . $where . ' ORDER BY ' . ($sort === 'follow' ? 'CASE WHEN next_follow_up IS NULL THEN 1 ELSE 0 END, ' : '') . $sorts[$sort] . ' ' . $dir . ', id DESC LIMIT ' . $per . ' OFFSET ' . $offset);
$st->execute($params);
$rows = $st->fetchAll();
$comments = crm_latest_comments(array_column($rows, 'id'));
$repeats = crm_repeat_phones(array_column($rows, 'phone'));
$people = crm_people();

$campaignNames = [];
if (meta_schema_ready()) {
    $campaignNames = array_column($pdo->query("SELECT DISTINCT campaign_name FROM enquiries WHERE campaign_name IS NOT NULL AND campaign_name <> '' ORDER BY campaign_name")->fetchAll(), 'campaign_name');
}
$one = static function (string $q, array $p = []) use ($pdo): int {
    $s = $pdo->prepare($q);
    $s->execute($p);
    return (int)$s->fetchColumn();
};
$back = crm_here('enquiries');
$assigned = (string)($_GET['assigned'] ?? '');
$due = (string)($_GET['due'] ?? '');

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
    <button type="button" class="btn" onclick="window.print()">Print or save as PDF</button>
    <a class="btn btn-green" href="/admin/export.php?<?= e(query_string(['type' => 'enquiries', 'page' => '', 'sort' => '', 'dir' => '', 'per' => ''])) ?>">Export CSV</a>
  </div>
</div>

<div class="cards">
  <div class="metric"><span>New today</span><b><?= $one('SELECT COUNT(*) FROM enquiries WHERE created_at >= ?', [date('Y-m-d 00:00:00')]) ?></b></div>
  <div class="metric"><span>Last 7 days</span><b><?= $one('SELECT COUNT(*) FROM enquiries WHERE created_at >= ?', [date('Y-m-d 00:00:00', (int)strtotime('-6 days'))]) ?></b></div>
  <div class="metric"><span>All time</span><b><?= $one('SELECT COUNT(*) FROM enquiries') ?></b></div>
  <a class="metric" href="?status=New"><span>Awaiting a call</span><b><?= $one("SELECT COUNT(*) FROM enquiries WHERE status = 'New'") ?></b></a>
  <a class="metric" href="?status=all&amp;due=overdue"><span>Follow-ups overdue</span><b><?= $one('SELECT COUNT(*) FROM enquiries WHERE next_follow_up < ?', [date('Y-m-d')]) ?></b></a>
</div>

<nav class="tabs status-tabs" aria-label="Status">
  <?php foreach (array_merge(['all'], ENQUIRY_STATUSES) as $s): ?>
  <a href="?<?= e(query_string(['status' => $s, 'page' => ''])) ?>" class="<?= $s === $status ? 'on' : '' ?>"<?= $s === $status ? ' aria-current="page"' : '' ?>><?= $s === 'all' ? 'All' : e($s) ?> <span class="count"><?= $s === 'all' ? array_sum($counts) : ($counts[$s] ?? 0) ?></span></a>
  <?php endforeach; ?>
</nav>

<form class="filters" method="get">
  <input type="hidden" name="status" value="<?= e($status) ?>">
  <input type="search" name="q" placeholder="Search name, phone, email, class or message" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search">
  <select name="assigned" aria-label="Assigned to"><option value="">Everyone's leads</option><option value="me"<?= $assigned === 'me' ? ' selected' : '' ?>>My leads</option><option value="none"<?= $assigned === 'none' ? ' selected' : '' ?>>Unassigned</option>
    <?php foreach ($people as $pid => $name): ?><option value="<?= $pid ?>"<?= $assigned === (string)$pid ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select>
  <select name="due" aria-label="Follow-up"><option value="">Any follow-up</option><?php foreach (['overdue' => 'Overdue', 'today' => 'Due today', 'none' => 'No follow-up date', 'visit' => 'Comments mention a visit'] as $k => $l): ?><option value="<?= $k ?>"<?= $due === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <select name="source" aria-label="Source"><?= admin_options(SOURCES, (string)($_GET['source'] ?? ''), 'All sources') ?></select>
  <?php if ($campaignNames): ?><select name="campaign" aria-label="Campaign"><?= admin_options(array_combine($campaignNames, $campaignNames), (string)($_GET['campaign'] ?? ''), 'All campaigns') ?></select><?php endif; ?>
  <input type="date" name="from" value="<?= e($_GET['from'] ?? '') ?>" aria-label="From date" title="From date">
  <input type="date" name="to" value="<?= e($_GET['to'] ?? '') ?>" aria-label="To date" title="To date">
  <select name="per" aria-label="Enquiries per page"><?php foreach ([25, 50, 100] as $n): ?><option value="<?= $n ?>"<?= $n === $per ? ' selected' : '' ?>><?= $n ?> per page</option><?php endforeach; ?></select>
  <button class="btn" type="submit">Filter</button>
  <a class="btn" href="?<?= e(http_build_query(['status' => $status])) ?>">Clear filters</a>
</form>

<p class="small"><?= $total ? 'Showing ' . ($offset + 1) . '&ndash;' . ($offset + count($rows)) . ' of ' . $total . ' enquiries' : 'No enquiries match' ?></p>

<div class="table-wrap">
<?php if (!$rows): ?>
  <div class="empty">No enquiries here. Choose another status or clear the filters.</div>
<?php else: ?>
<table class="leads">
  <thead><tr>
    <th><?= sort_link('name', 'Name', $sort, $dir) ?></th><th>Contact</th><th><?= sort_link('class', 'Class', $sort, $dir) ?></th>
    <th>Latest comment</th><th><?= sort_link('status', 'Status', $sort, $dir) ?> / <?= sort_link('follow', 'Follow-up', $sort, $dir) ?></th><th><?= sort_link('date', 'Received', $sort, $dir) ?></th><th class="no-print">Actions</th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $c = $comments[(int)$r['id']] ?? null; ?>
    <tr>
      <td><a class="rowlink" href="<?= e(crm_lead_url((int)$r['id'], $back)) ?>"><?= e($r['child_name'] ?: $r['parent_name']) ?></a>
        <?php if ($r['child_name'] && $r['parent_name'] !== 'Not provided'): ?><div class="small">Parent: <?= e($r['parent_name']) ?></div><?php endif; ?>
        <?php if (($r['source'] ?? '') === 'meta'): ?><div class="small"><span class="tag">Meta Ads</span> <?= e($r['campaign_name'] ?? '') ?></div>
        <?php elseif (!empty($r['utm_campaign'])): ?><div class="small"><span class="tag"><?= e($r['utm_source'] ?: 'Ad') ?></span> <?= e($r['utm_campaign']) ?></div><?php endif; ?>
        <?php if (isset($repeats[$r['phone']])): ?><div class="small"><a href="?<?= e(http_build_query(['status' => 'all', 'q' => $r['phone']])) ?>"><?= $repeats[$r['phone']] ?> enquiries from this number</a></div><?php endif; ?></td>
      <td><?= e($r['phone']) ?><?php if ($r['email']): ?><div class="small wrap"><?= e($r['email']) ?></div><?php endif; ?></td>
      <td><?= e($r['class_applying'] ?: ($r['curriculum'] ?: '')) ?></td>
      <td class="comment"><?php if ($c): ?><?= e(mb_strimwidth((string)$c['detail'], 0, 160, '...')) ?><div class="small"><?= e(($c['who'] ? $c['who'] . ', ' : '') . format_date($c['created_at'], true)) ?></div>
        <?php elseif ($r['message']): ?><span class="small">Enquiry: <?= e(mb_strimwidth((string)$r['message'], 0, 90, '...')) ?></span><?php else: ?><span class="small">No comments yet</span><?php endif; ?></td>
      <td><?= status_pill($r['status']) ?><div style="margin-top:4px"><?= crm_follow_label($r['next_follow_up']) ?></div>
        <?php if ($r['assigned_to']): ?><div class="small"><?= e($people[(int)$r['assigned_to']] ?? 'Login disabled') ?></div><?php endif; ?></td>
      <td class="small"><?= e(format_date($r['created_at'])) ?></td>
      <td class="no-print"><div class="btns"><?= crm_update_button($r, $back) ?>
        <?php if ($r['phone'] !== ''): ?><a class="btn btn-green btn-s" href="tel:+91<?= e($r['phone']) ?>">Call</a><?php endif; ?></div></td>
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
<?php crm_update_dialog($back, $user);
admin_footer();
