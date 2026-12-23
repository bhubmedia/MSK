<?php
// Campus visits, calls and meetings: today, coming up, and past ones nobody has recorded an outcome for.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/crm.php';
require PRIVATE_DIR . '/crm_ui.php';
$user = require_role('admin', 'staff');
crm_require('Appointments', 'appointments', $user);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $res = crm_appointment_action($id, $user, $_POST);
    flash($res['message'], $res['ok'] ? 'ok' : 'err');
    if (!$res['ok']) {
        crm_keep_input('appt' . $id, $res);
    }
    redirect(crm_back_url((string)($_POST['back'] ?? 'appointments')));
}

$views = ['today' => 'Today', 'upcoming' => 'Upcoming', 'overdue' => 'Needs an outcome', 'history' => 'History'];
$view = isset($views[$_GET['view'] ?? '']) ? (string)$_GET['view'] : 'today';
$who = (string)($_GET['who'] ?? '');
$staff = $who === 'me' ? (int)$user['id'] : (ctype_digit($who) ? (int)$who : null);
$today = date('Y-m-d');
$ranges = [
    'today'    => [$today . ' 00:00:00', $today . ' 23:59:59', false, 'ASC'],
    'upcoming' => [date('Y-m-d', (int)strtotime('+1 day')) . ' 00:00:00', '9999-12-31 23:59:59', true, 'ASC'],
    'overdue'  => ['1970-01-01 00:00:00', date('Y-m-d', (int)strtotime('-1 day')) . ' 23:59:59', true, 'DESC'],
    'history'  => ['1970-01-01 00:00:00', date('Y-m-d', (int)strtotime('-1 day')) . ' 23:59:59', false, 'DESC'],
];
[$from, $to, $openOnly, $dir] = $ranges[$view];
$list = crm_appointments($staff, $from, $to, $openOnly, $dir);
$overdue = count(crm_appointments($staff, $ranges['overdue'][0], $ranges['overdue'][1]));
$back = crm_here('appointments');

admin_header('Appointments', 'appointments', $user);
?>
<div class="head"><div><h1>Appointments</h1><p class="sub">To book one, open an enquiry and choose Appointment Scheduled</p></div>
  <form method="get" class="btns"><input type="hidden" name="view" value="<?= e($view) ?>">
    <select name="who" aria-label="Whose appointments" onchange="this.form.submit()"><option value="">Everyone</option><option value="me"<?= $who === 'me' ? ' selected' : '' ?>>Mine</option>
      <?php foreach (crm_people() as $pid => $name): ?><option value="<?= $pid ?>"<?= $who === (string)$pid ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select>
    <noscript><button class="btn">Show</button></noscript></form>
</div>
<nav class="tabs" aria-label="Appointments"><?php foreach ($views as $k => $l): ?>
  <a href="?<?= e(http_build_query(array_filter(['view' => $k, 'who' => $who]))) ?>" class="<?= $k === $view ? 'on' : '' ?>"><?= $l ?><?= $k === 'overdue' && $overdue ? ' <span class="count">' . $overdue . '</span>' : '' ?></a><?php endforeach; ?></nav>

<div class="table-wrap">
<?php if (!$list): ?><div class="empty"><?= ['today' => 'No appointments today.', 'upcoming' => 'Nothing booked after today.', 'overdue' => 'Every past appointment has an outcome.', 'history' => 'No past appointments yet.'][$view] ?></div>
<?php else: ?>
<table>
  <thead><tr><th>When</th><th>Who</th><th>Type</th><th>With</th><th>Status</th><th class="no-print">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($list as $a): [$old, $over] = crm_kept_input('appt' . $a['id']); ?>
    <tr>
      <td><strong><?= e(date('g:i a', (int)strtotime($a['starts_at']))) ?></strong><div class="small"><?= e(date('D d M Y', (int)strtotime($a['starts_at']))) ?></div></td>
      <td><a class="rowlink" href="<?= e(crm_lead_url((int)$a['enquiry_id'], $back)) ?>"><?= e($a['child_name'] ?: $a['parent_name']) ?></a><div class="small"><?= e(implode(', ', array_filter([$a['phone'], $a['class_applying']]))) ?></div></td>
      <td><?= e($a['type']) ?></td>
      <td><?= e($a['staff_name'] ?? 'Nobody yet') ?></td>
      <td><?= status_pill($a['status']) ?></td>
      <td class="no-print"><?php if ($a['status'] === 'Scheduled'): ?><div class="btns">
        <?php if ($a['phone'] !== ''): ?><a class="btn btn-green btn-s" href="tel:+91<?= e($a['phone']) ?>">Call</a>
        <?php if ($view !== 'overdue'): ?><a class="btn btn-s" target="_blank" rel="noopener" href="<?= e(crm_wa_link($a['phone'], crm_setting('wa_reminder'), $a, $a)) ?>">WhatsApp reminder</a><?php endif; endif; ?>
        <?php crm_outcome_form($a, $back, $old, $over); ?></div><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div>
<?php admin_footer();
