<?php
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/crm.php';
require PRIVATE_DIR . '/crm_ui.php';
$user = require_role('admin', 'staff');
crm_require('Enquiry', 'enquiries', $user);
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$back = (string)($_GET['back'] ?? $_POST['back'] ?? 'enquiries');
$backUrl = crm_back_url($back);
$st = $pdo->prepare('SELECT * FROM enquiries WHERE id = ?');
$st->execute([$id]);
$enq = $st->fetch();
if (!$enq) {
    http_response_code(404);
    admin_header('Not found', 'enquiries', $user);
    echo '<p class="back"><a href="' . e($backUrl) . '">&larr; Back</a></p><div class="card">That enquiry doesn\'t exist. It may have been deleted.</div>';
    admin_footer();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = (string)($_POST['do'] ?? '');
    $self = crm_lead_url($id, $back);
    if ($do === 'update') {
        $res = crm_update_lead($enq, $user, $_POST);
        flash($res['message'], $res['ok'] ? 'ok' : 'err');
        if ($res['ok']) {
            redirect($backUrl);                      // straight back to the same tab, filters and page
        }
        crm_keep_input('lead' . $id, $res);
    } elseif ($do === 'assign') {
        $to = (int)($_POST['assigned_to'] ?? 0);
        $name = 'nobody';
        if ($to > 0) {
            $u = $pdo->prepare('SELECT name FROM admin_users WHERE id = ? AND active = 1');
            $u->execute([$to]);
            $name = (string)$u->fetchColumn();
            if ($name === '') {
                flash('That person is not an active admin user.', 'err');
                redirect($self);
            }
        }
        $pdo->prepare('UPDATE enquiries SET assigned_to = ?, updated_at = ? WHERE id = ?')->execute([$to ?: null, now(), $id]);
        log_activity('enquiry', $id, (int)$user['id'], 'assigned', 'Assigned to ' . $name);
        flash($to ? 'Assigned to ' . $name . '.' : 'Assignment removed.');
    } elseif ($do === 'delete' && $user['role'] === 'admin') {
        $pdo->prepare('DELETE FROM appointments WHERE enquiry_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM activity WHERE entity = ? AND entity_id = ?')->execute(['enquiry', $id]);
        $pdo->prepare('DELETE FROM enquiries WHERE id = ?')->execute([$id]);
        flash('Enquiry deleted.');
        redirect($backUrl);
    }
    redirect($self);
}

$assignee = '';
if ($enq['assigned_to']) {
    $a = $pdo->prepare('SELECT name FROM admin_users WHERE id = ?');
    $a->execute([(int)$enq['assigned_to']]);
    $assignee = (string)$a->fetchColumn();
}
$st = $pdo->prepare('SELECT a.*, u.name AS staff_name FROM appointments a LEFT JOIN admin_users u ON u.id = a.staff_id WHERE a.enquiry_id = ? ORDER BY a.starts_at DESC');
$st->execute([$id]);
$appts = $st->fetchAll();
$others = [];
if ($enq['phone'] !== '') {
    $st = $pdo->prepare('SELECT id, child_name, parent_name, status, source, created_at FROM enquiries WHERE phone = ? AND id <> ? ORDER BY created_at DESC');
    $st->execute([$enq['phone'], $id]);
    $others = $st->fetchAll();
}
[$old, $override] = crm_kept_input('lead' . $id);

function show(string $label, ?string $value): void
{
    if ($value === null || $value === '') {
        return;
    }
    echo '<div class="field"><div class="l">' . e($label) . '</div><div class="v">' . e($value) . '</div></div>';
}

admin_header('Enquiry ' . $id, 'enquiries', $user);
?>
<a class="back" href="<?= e($backUrl) ?>">&larr; Back</a>
<div class="head">
  <div>
    <h1><?= e(crm_lead_name($enq)) ?> <?= status_pill($enq['status']) ?> <?= crm_follow_label($enq['next_follow_up']) ?></h1>
    <p class="sub">Enquiry <?= $id ?>, received <?= e(format_date($enq['created_at'], true)) ?> from the <?= e(strtolower(SOURCES[$enq['source']] ?? $enq['source'])) ?></p>
  </div>
  <div class="btns no-print">
    <?php if ($enq['phone'] !== ''): ?><a class="btn btn-green" href="tel:+91<?= e($enq['phone']) ?>">Call</a>
    <a class="btn" href="<?= e(crm_wa_link($enq['phone'], crm_setting('wa_hello'), $enq)) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
    <?php if ($enq['email']): ?><a class="btn" href="mailto:<?= e($enq['email']) ?>">Email</a><?php endif; ?>
    <button type="button" class="btn" onclick="window.print()">Print</button>
  </div>
</div>

<div class="grid2">
  <div class="card">
    <h3 style="margin:0 0 12px">Enquiry details</h3>
    <?php
    show('Name', $enq['child_name']);
    show('Class interested', $enq['class_applying']);
    show('Message', $enq['message']);
    show('Parent name', $enq['parent_name'] === 'Not provided' ? '' : $enq['parent_name']);
    show('Parent relation', $enq['relation']);
    show('Contact', $enq['phone']);
    show('Email', $enq['email']);
    show('Child age', $enq['child_age']);
    show('Curriculum', $enq['curriculum']);
    show('Source form', SOURCES[$enq['source']] ?? $enq['source']);
    show('Campaign', $enq['campaign_name'] ?? '');
    show('Ad set', $enq['adset_name'] ?? '');
    show('Ad', $enq['ad_name'] ?? '');
    show('Lead form', $enq['form_name'] ?? '');
    show('Ad link tags', trim(implode(' / ', array_filter([$enq['utm_source'] ?? '', $enq['utm_medium'] ?? '', $enq['utm_campaign'] ?? '', $enq['utm_content'] ?? '']))));
    show('Assigned to', $assignee);
    show('Reason', $enq['lost_reason']);
    ?>
    <?php if ($others): ?>
    <h3 style="margin:18px 0 8px">Other enquiries from this number</h3>
    <ul class="plain"><?php foreach ($others as $o): ?>
      <li><a href="<?= e(crm_lead_url((int)$o['id'], $back)) ?>"><?= e($o['child_name'] ?: $o['parent_name']) ?></a> <?= status_pill($o['status']) ?> <span class="small"><?= e((SOURCES[$o['source']] ?? $o['source']) . ', ' . format_date($o['created_at'])) ?></span></li>
    <?php endforeach; ?></ul>
    <?php endif; ?>
  </div>
  <div class="stack">
    <div class="card no-print">
      <h3 style="margin:0 0 12px">Update this enquiry</h3>
      <?php crm_update_form($enq, $back, 'u-', $user, $old, $override); ?>
    </div>
    <?php if ($appts): ?>
    <div class="card">
      <h3 style="margin:0 0 12px">Appointments</h3>
      <?php foreach ($appts as $a): ?>
      <div class="appt">
        <div><strong><?= e($a['type']) ?></strong>, <?= e(crm_when($a['starts_at'])) ?> <?= status_pill($a['status']) ?><div class="small"><?= e($a['staff_name'] ? 'With ' . $a['staff_name'] : 'Nobody assigned') ?></div></div>
        <?php if ($a['status'] === 'Scheduled'): ?><div class="btns no-print" style="margin-top:8px">
          <?php if ($enq['phone'] !== ''): ?><a class="btn btn-s" target="_blank" rel="noopener" href="<?= e(crm_wa_link($enq['phone'], crm_setting('wa_confirm'), $enq, $a)) ?>">WhatsApp confirmation</a>
          <a class="btn btn-s" target="_blank" rel="noopener" href="<?= e(crm_wa_link($enq['phone'], crm_setting('wa_reminder'), $enq, $a)) ?>">WhatsApp reminder</a><?php endif; ?>
          <?php [$aOld, $aOver] = crm_kept_input('appt' . $a['id']); crm_outcome_form($a, 'enquiry?id=' . $id . '&back=' . rawurlencode($back), $aOld, $aOver); ?>
        </div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="card f no-print">
      <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="back" value="<?= e($back) ?>"><input type="hidden" name="do" value="assign">
        <label class="l" for="assigned_to">Assigned to</label>
        <div style="display:flex;gap:8px"><select id="assigned_to" name="assigned_to">
          <?= crm_people_options((int)$enq['assigned_to'], 'Unassigned') ?>
        </select><button class="btn" type="submit">Assign</button></div>
      </form>
    </div>
    <div class="card">
      <h3 style="margin:0 0 12px">Timeline</h3>
      <?php crm_timeline($id); ?>
    </div>
    <?php if ($user['role'] === 'admin'): ?>
    <form method="post" class="no-print" onsubmit="return confirm('Delete this enquiry for good? This cannot be undone.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="back" value="<?= e($back) ?>"><input type="hidden" name="do" value="delete">
      <button class="btn btn-danger" type="submit">Delete enquiry</button>
    </form>
    <?php endif; ?>
  </div>
</div>
<script src="/admin/assets/crm.js?v=1" defer></script>
<?php admin_footer();
