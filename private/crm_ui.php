<?php
// CRM pieces of page: the lead update form, its pop-up, the timeline and the appointment outcome form.
declare(strict_types=1);

/** Call at the top of every CRM page. Until the database update has run, shows that step instead of the page. */
function crm_require(string $title, string $active, array $user): void
{
    if (crm_ready()) {
        return;
    }
    admin_header($title, $active, $user);
    echo '<div class="card" style="max-width:680px"><h3 style="margin:0 0 8px">One quick step first</h3>'
        . '<p>The database needs an update for the new statuses, appointments and follow-ups. All enquiries and comments are kept. New enquiries from the website are still being saved.</p>'
        . ($user['role'] === 'admin' ? '<a class="btn btn-red" href="/admin/db-update.php">Go to the database update</a>' : '<p class="small">Ask an admin to sign in and run the database update.</p>')
        . '</div>';
    admin_footer();
    exit;
}

function crm_people_options(int $selected, string $blank): string
{
    $html = '<option value="0">' . e($blank) . '</option>';
    foreach (crm_people($selected) as $id => $name) {
        $html .= '<option value="' . $id . '"' . ($id === $selected ? ' selected' : '') . '>' . e($name) . '</option>';
    }
    return $html;
}

/** Date, time, person and the "book anyway" tick box. */
function crm_slot_fields(string $p, array $v, int $staff, bool $override): void
{
    ?>
    <div class="cols">
      <div><label class="l" for="<?= $p ?>date">Date</label><input id="<?= $p ?>date" type="date" name="appt_date" min="<?= date('Y-m-d') ?>" value="<?= e($v['appt_date'] ?? '') ?>"></div>
      <div><label class="l" for="<?= $p ?>time">Time</label><input id="<?= $p ?>time" type="time" name="appt_time" step="300" value="<?= e($v['appt_time'] ?? '') ?>"></div>
      <div><label class="l" for="<?= $p ?>staff">With</label><select id="<?= $p ?>staff" name="appt_staff"><?= crm_people_options($staff, 'Nobody yet') ?></select></div>
    </div>
    <?php if ($override): ?><label class="check"><input type="checkbox" name="override" value="1"> Book it anyway</label><?php endif;
}

/**
 * Status, comment, follow-up date, closing reason and appointment in one form.
 * The extra fields appear only for the statuses that use them (admin.css, no script needed).
 * @param array $old what was typed, when the form comes back with an error
 */
function crm_update_form(array $lead, string $back, string $p, array $user, array $old = [], bool $override = false): void
{
    $v = $old + ['status' => $lead['status'] ?? '', 'next_follow_up' => $lead['next_follow_up'] ?? '', 'lost_reason' => $lead['lost_reason'] ?? '', 'comment' => ''];
    ?>
<form method="post" action="/admin/enquiry.php" class="f crm-form">
  <?= csrf_field() ?><input type="hidden" name="do" value="update"><input type="hidden" name="id" value="<?= (int)($lead['id'] ?? 0) ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
  <fieldset class="chips"><legend class="l">Status</legend>
    <?php foreach (ENQUIRY_STATUSES as $s): ?><label><input type="radio" name="status" value="<?= e($s) ?>"<?= $s === $v['status'] ? ' checked' : '' ?>><span><?= e($s) ?></span></label><?php endforeach; ?>
  </fieldset>
  <div class="only-appt box">
    <div class="row"><label class="l" for="<?= $p ?>type">Appointment</label><select id="<?= $p ?>type" name="appt_type"><?= admin_options(APPT_TYPES, (string)($v['appt_type'] ?? 'Campus visit')) ?></select></div>
    <?php crm_slot_fields($p, $v, (int)($v['appt_staff'] ?? ($lead['assigned_to'] ?? 0) ?: $user['id']), $override); ?>
    <p class="small open-appt-note" style="margin:8px 0 0">If an appointment is already booked, leave the date empty to keep it. A date here books another one.</p>
  </div>
  <div class="only-lost row"><label class="l" for="<?= $p ?>reason">Reason</label><select id="<?= $p ?>reason" name="lost_reason"><?= admin_options(LOST_REASONS, (string)$v['lost_reason'], 'Choose a reason') ?></select></div>
  <div class="row"><label class="l" for="<?= $p ?>comment">Comment</label>
    <textarea id="<?= $p ?>comment" name="comment" rows="3" maxlength="2000" placeholder="Spoke to the parent, wants the fee details"><?= e($v['comment']) ?></textarea></div>
  <div class="only-active row"><label class="l" for="<?= $p ?>follow">Next follow-up</label>
    <div class="btns" style="align-items:center"><input id="<?= $p ?>follow" type="date" name="next_follow_up" value="<?= e($v['next_follow_up']) ?>" style="width:auto">
      <?php foreach (['Tomorrow' => '+1 day', 'In 3 days' => '+3 days', 'In a week' => '+7 days'] as $label => $add): ?><button type="button" class="btn btn-s" data-set-date="<?= date('Y-m-d', (int)strtotime($add)) ?>"><?= $label ?></button><?php endforeach; ?></div></div>
  <button class="btn btn-red" type="submit">Save update</button>
</form>
    <?php
}

/** One pop-up per page; assets/crm.js fills it for the lead whose Update button was pressed. */
function crm_update_dialog(string $back, array $user): void
{
    ?>
<dialog id="update-dialog" class="dialog" aria-labelledby="update-title">
  <div class="head"><h2 id="update-title">Update</h2><button type="button" class="btn btn-s" data-close>Close</button></div>
  <?php crm_update_form([], $back, 'd-', $user); ?>
</dialog>
<script src="/admin/assets/crm.js?v=1" defer></script>
    <?php
}

function crm_update_button(array $r, string $back): string
{
    // a plain link to the lead page if scripts are off
    return '<a class="btn btn-red btn-s" href="' . e(crm_lead_url((int)$r['id'], $back)) . '" data-update="' . (int)$r['id'] . '" data-name="' . e($r['child_name'] ?: $r['parent_name'])
        . '" data-status="' . e($r['status']) . '" data-follow="' . e($r['next_follow_up'] ?? '') . '" data-reason="' . e($r['lost_reason'] ?? '') . '" data-staff="' . (int)($r['assigned_to'] ?? 0) . '">Update</a>';
}

function crm_lead_url(int $id, string $back): string
{
    return '/admin/enquiry.php?' . http_build_query(['id' => $id, 'back' => $back]);
}

function crm_follow_label(?string $date): string
{
    if (!$date) {
        return '';
    }
    $today = date('Y-m-d');
    if ($date === $today) {
        return '<span class="pill p-pending">Due today</span>';
    }
    return $date < $today ? '<span class="pill p-rejected">Overdue: ' . e(format_date($date)) . '</span>' : '<span class="small">Next: ' . e(format_date($date)) . '</span>';
}

function crm_timeline(int $id): void
{
    $st = db()->prepare('SELECT a.*, COALESCE(u.name, a.author) AS who FROM activity a LEFT JOIN admin_users u ON u.id = a.user_id WHERE a.entity = ? AND a.entity_id = ? ORDER BY a.created_at DESC, a.id DESC');
    $st->execute(['enquiry', $id]);
    echo '<ul class="timeline">';
    foreach ($st->fetchAll() as $a) {
        $comment = (string)$a['detail'];
        $info = (string)$a['info'];
        if ($a['status_to']) {
            $title = status_pill((string)$a['status_from']) . ' &rarr; ' . status_pill($a['status_to']);
        } elseif ($a['action'] === 'status') {                     // changes made before the CRM update: "New to Contacted"
            $title = '<strong>Status changed</strong>';
            $info = $comment;
            $comment = '';
        } elseif ($a['action'] === 'created' || $a['action'] === 'assigned') {
            $title = '<strong>' . ($a['action'] === 'created' ? 'Enquiry received' : 'Assignment') . '</strong>';
            $info = $comment;
            $comment = '';
        } else {
            $title = '<strong>' . ($comment !== '' ? 'Comment' : 'Update') . '</strong>';
        }
        echo '<li>' . $title . ' <span class="small">&middot; ' . e(format_date($a['created_at'], true)) . ($a['who'] ? ' &middot; ' . e($a['who']) : '') . '</span>'
            . ($comment !== '' ? '<div class="note">' . e($comment) . '</div>' : '')
            . ($info !== '' ? '<div class="small">' . nl2br(e($info)) . '</div>' : '') . '</li>';
    }
    echo '</ul>';
}

/** What happened at an appointment: outcome buttons, or a new date and time. */
function crm_outcome_form(array $a, string $back, array $old = [], bool $override = false): void
{
    $p = 'a' . (int)$a['id'] . '-';
    $later = $a['starts_at'] > date('Y-m-d 23:59:59');
    ?>
<details class="outcome"<?= $old ? ' open' : '' ?>><summary class="btn btn-s">Record outcome or move</summary>
<form method="post" action="/admin/appointments.php" class="f box"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
  <div class="row"><label class="l" for="<?= $p ?>c">Comment</label><textarea id="<?= $p ?>c" name="comment" rows="2" maxlength="2000"><?= e($old['comment'] ?? '') ?></textarea></div>
  <div class="btns row">
    <?php if (!$later): ?><button class="btn btn-green btn-s" name="do" value="completed"><?= $a['type'] === 'Campus visit' ? 'Visited' : 'Completed' ?></button>
    <button class="btn btn-s" name="do" value="no_show">No-show</button><?php endif; ?>
    <button class="btn btn-danger btn-s" name="do" value="cancelled">Cancel appointment</button>
  </div>
  <?php crm_slot_fields($p, $old, (int)($old['appt_staff'] ?? $a['staff_id']), $override); ?>
  <button class="btn btn-s" name="do" value="reschedule" style="margin-top:8px">Move to this time</button>
</form></details>
    <?php
}

/** Keeps what was typed when a save is refused, so nobody has to type a comment twice. */
function crm_keep_input(string $key, array $result): void
{
    start_session();
    $_SESSION['crm_old'] = ['key' => $key, 'input' => array_filter($_POST, 'is_string'), 'override' => !empty($result['can_override'])];
}

/** @return array{0: array, 1: bool} typed values, and whether to offer "Book it anyway" */
function crm_kept_input(string $key): array
{
    start_session();
    $o = $_SESSION['crm_old'] ?? null;
    if (!$o || $o['key'] !== $key) {
        return [[], false];
    }
    unset($_SESSION['crm_old']);
    return [$o['input'], (bool)$o['override']];
}
