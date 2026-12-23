<?php
// Admin-only: visiting days and hours, WhatsApp wording, morning email.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/crm.php';
require PRIVATE_DIR . '/crm_ui.php';
$user = require_admin();
crm_require('CRM settings', 'crm-settings', $user);

const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
const WORDING = ['wa_hello' => 'First message', 'wa_confirm' => 'Appointment confirmation', 'wa_reminder' => 'Appointment reminder'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $days = array_values(array_intersect(array_map('strval', array_keys(DAYS)), array_filter((array)($_POST['days'] ?? []), 'is_string')));
    $start = crm_time((string)($_POST['visit_start'] ?? ''));
    $end = crm_time((string)($_POST['visit_end'] ?? ''));
    $slot = (int)($_POST['slot_minutes'] ?? 0);
    if (!$days) {
        flash('Choose at least one visiting day.', 'err');
    } elseif (!$start || !$end || $start >= $end) {
        flash('The closing time must be after the opening time.', 'err');
    } elseif (!in_array($slot, [15, 20, 30, 45, 60, 90], true)) {
        flash('Choose how long an appointment lasts.', 'err');
    } else {
        crm_save_setting('visit_days', implode(',', $days));
        crm_save_setting('visit_start', $start);
        crm_save_setting('visit_end', $end);
        crm_save_setting('slot_minutes', (string)$slot);
        crm_save_setting('summary_email', empty($_POST['summary_email']) ? '0' : '1');
        foreach (WORDING as $k => $l) {
            $t = clean_text((string)($_POST[$k] ?? ''), 1000);
            crm_save_setting($k, $t !== '' ? $t : CRM_DEFAULTS[$k]);
        }
        flash('Settings saved.');
    }
    redirect('/admin/crm-settings.php');
}

$days = explode(',', crm_setting('visit_days'));
admin_header('CRM settings', 'crm-settings', $user);
?>
<div class="head"><div><h1>CRM settings</h1><p class="sub">Used when booking appointments and opening WhatsApp</p></div></div>
<form method="post" class="f" style="max-width:720px"><?= csrf_field() ?>
<div class="card" style="margin-bottom:16px">
  <h3 style="margin:0 0 12px">Visiting days and hours</h3>
  <fieldset class="chips"><legend class="l">Days</legend><?php foreach (DAYS as $n => $d): ?><label><input type="checkbox" name="days[]" value="<?= $n ?>"<?= in_array((string)$n, $days, true) ? ' checked' : '' ?>><span><?= $d ?></span></label><?php endforeach; ?></fieldset>
  <div class="cols">
    <div><label class="l" for="vs">Opens</label><input id="vs" type="time" name="visit_start" value="<?= e(crm_setting('visit_start')) ?>" required></div>
    <div><label class="l" for="ve">Closes</label><input id="ve" type="time" name="visit_end" value="<?= e(crm_setting('visit_end')) ?>" required></div>
    <div><label class="l" for="sm">Appointment length</label><select id="sm" name="slot_minutes"><?php foreach ([15, 20, 30, 45, 60, 90] as $m): ?><option value="<?= $m ?>"<?= (string)$m === crm_setting('slot_minutes') ? ' selected' : '' ?>><?= $m ?> minutes</option><?php endforeach; ?></select></div>
  </div>
  <p class="small" style="margin:8px 0 0">Staff see a warning for other times or double bookings, and can still choose to book.</p>
</div>
<div class="card" style="margin-bottom:16px">
  <h3 style="margin:0 0 4px">WhatsApp wording</h3>
  <p class="small" style="margin:0 0 12px">Opens in WhatsApp for staff to check and send. You can use {parent}, {child}, {type}, {date} and {time}. Empty a box to bring back the original wording.</p>
  <?php foreach (WORDING as $k => $l): ?><div class="row"><label class="l" for="<?= $k ?>"><?= $l ?></label><textarea id="<?= $k ?>" name="<?= $k ?>" rows="3" maxlength="1000"><?= e(crm_setting($k)) ?></textarea></div><?php endforeach; ?>
</div>
<div class="card" style="margin-bottom:16px">
  <h3 style="margin:0 0 8px">Morning email</h3>
  <label class="check"><input type="checkbox" name="summary_email" value="1"<?= crm_setting('summary_email') === '1' ? ' checked' : '' ?>> Email each person their appointments and follow-ups for the day</label>
  <p class="small" style="margin:8px 0 0">It is sent only after the morning job is added in cPanel (see CRM-GUIDE.md).</p>
</div>
<button class="btn btn-red" type="submit">Save settings</button>
</form>
<?php admin_footer();
