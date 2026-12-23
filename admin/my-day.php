<?php
// The day's work: appointments, follow-ups that are late or due, and new enquiries nobody has called.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/crm.php';
require PRIVATE_DIR . '/crm_ui.php';
$user = require_role('admin', 'staff');
crm_require('My day', 'my-day', $user);

$all = ($_GET['who'] ?? '') === 'all';
$uid = $all ? null : (int)$user['id'];
$today = date('Y-m-d');
$back = crm_here('my-day');
$appts = crm_appointments($uid, $today . ' 00:00:00', $today . ' 23:59:59');
$missed = crm_appointments($uid, '1970-01-01 00:00:00', date('Y-m-d', (int)strtotime('-1 day')) . ' 23:59:59');
// new leads: mine, plus any that nobody has picked up
$st = db()->prepare("SELECT * FROM enquiries WHERE status = 'New'" . ($all ? '' : ' AND (assigned_to = ? OR assigned_to IS NULL)') . ' ORDER BY created_at DESC, id DESC LIMIT 50');
$st->execute($all ? [] : [$uid]);
$sections = [
    'Follow-ups overdue' => [crm_due_leads($uid, 'overdue'), 'Nothing is overdue.'],
    'Follow-ups due today' => [crm_due_leads($uid, 'today'), 'No follow-ups are due today.'],
    ($all ? 'New enquiries to call' : 'New enquiries to call (yours and unassigned)') => [$st->fetchAll(), 'Every new enquiry has been dealt with.'],
];
$ids = [];
foreach ($sections as [$rows]) {
    $ids = array_merge($ids, array_column($rows, 'id'));
}
$comments = crm_latest_comments($ids);
$people = crm_people();

admin_header('My day', 'my-day', $user);
?>
<div class="head"><div><h1><?= $all ? 'Everyone\'s day' : 'My day' ?></h1><p class="sub"><?= e(date('l, d F Y')) ?></p></div>
  <div class="btns"><a class="btn<?= $all ? '' : ' btn-red' ?>" href="?who=me">Mine</a><a class="btn<?= $all ? ' btn-red' : '' ?>" href="?who=all">Everyone</a></div></div>

<?php if ($missed): ?><div class="flash flash-err"><?= count($missed) ?> past <?= count($missed) === 1 ? 'appointment needs' : 'appointments need' ?> an outcome. <a href="/admin/appointments.php?view=overdue<?= $all ? '' : '&amp;who=me' ?>">Record <?= count($missed) === 1 ? 'it' : 'them' ?></a></div><?php endif; ?>

<h2 class="section">Appointments today <span class="count"><?= count($appts) ?></span></h2>
<div class="table-wrap section-box">
<?php if (!$appts): ?><div class="empty-s">No appointments left today.</div><?php else: ?>
<table><tbody><?php foreach ($appts as $a): ?>
  <tr><td style="width:110px"><strong><?= e(date('g:i a', (int)strtotime($a['starts_at']))) ?></strong></td>
    <td><a class="rowlink" href="<?= e(crm_lead_url((int)$a['enquiry_id'], $back)) ?>"><?= e($a['child_name'] ?: $a['parent_name']) ?></a><div class="small"><?= e($a['type'] . ($a['staff_name'] ? ' with ' . $a['staff_name'] : '')) ?></div></td>
    <td><?= e($a['phone']) ?></td><td><?php crm_outcome_form($a, $back, ...crm_kept_input('appt' . $a['id'])); ?></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?>
</div>

<?php foreach ($sections as $title => [$rows, $empty]): ?>
<h2 class="section"><?= e($title) ?> <span class="count"><?= count($rows) ?></span></h2>
<div class="table-wrap section-box">
<?php if (!$rows): ?><div class="empty-s"><?= e($empty) ?></div><?php else: ?>
<table class="leads"><tbody><?php foreach ($rows as $r): $c = $comments[(int)$r['id']] ?? null; ?>
  <tr>
    <td style="width:24%"><a class="rowlink" href="<?= e(crm_lead_url((int)$r['id'], $back)) ?>"><?= e($r['child_name'] ?: $r['parent_name']) ?></a><div class="small"><?= e(implode(', ', array_filter([$r['phone'], $r['class_applying']]))) ?></div></td>
    <td style="width:18%"><?= status_pill($r['status']) ?><div style="margin-top:4px"><?= $r['next_follow_up'] ? crm_follow_label($r['next_follow_up']) : '<span class="small">Received ' . e(format_date($r['created_at'])) . '</span>' ?></div></td>
    <td class="comment"><?= $c ? e(mb_strimwidth((string)$c['detail'], 0, 160, '...')) . '<div class="small">' . e(($c['who'] ? $c['who'] . ', ' : '') . format_date($c['created_at'], true)) . '</div>' : '<span class="small">No comments yet</span>' ?></td>
    <td class="small"><?= e($r['assigned_to'] ? ($people[(int)$r['assigned_to']] ?? 'Login disabled') : 'Unassigned') ?></td>
    <td><div class="btns"><?= crm_update_button($r, $back) ?><?php if ($r['phone'] !== ''): ?><a class="btn btn-green btn-s" href="tel:+91<?= e($r['phone']) ?>">Call</a><?php endif; ?></div></td>
  </tr>
<?php endforeach; ?></tbody></table><?php endif; ?>
</div>
<?php endforeach;
crm_update_dialog($back, $user);
admin_footer();
