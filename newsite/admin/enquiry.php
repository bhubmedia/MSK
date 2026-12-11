<?php
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
$user = require_role('admin', 'staff');
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM enquiries WHERE id = ?');
$st->execute([$id]);
$enq = $st->fetch();
if (!$enq) {
    http_response_code(404);
    admin_header('Not found', 'enquiries', $user);
    echo '<p class="back"><a href="/admin/enquiries.php">&larr; Back to enquiries</a></p><div class="card">That enquiry doesn\'t exist. It may have been deleted.</div>';
    admin_footer();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = (string)($_POST['do'] ?? '');
    $self = '/admin/enquiry.php?id=' . $id;
    if ($do === 'status') {
        $new = (string)($_POST['status'] ?? '');
        if (in_array($new, ENQUIRY_STATUSES, true) && $new !== $enq['status']) {
            $pdo->prepare('UPDATE enquiries SET status = ?, updated_at = ? WHERE id = ?')->execute([$new, now(), $id]);
            log_activity('enquiry', $id, (int)$user['id'], 'status', $enq['status'] . ' to ' . $new);
            flash('Status changed to ' . $new . '.');
        }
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
    } elseif ($do === 'note') {
        $note = clean_text((string)($_POST['note'] ?? ''), 2000);
        if ($note === '') {
            flash('Write a note first.', 'err');
        } else {
            log_activity('enquiry', $id, (int)$user['id'], 'note', $note);
            $pdo->prepare('UPDATE enquiries SET updated_at = ? WHERE id = ?')->execute([now(), $id]);
            flash('Note saved.');
        }
    } elseif ($do === 'delete' && $user['role'] === 'admin') {
        $pdo->prepare('DELETE FROM activity WHERE entity = ? AND entity_id = ?')->execute(['enquiry', $id]);
        $pdo->prepare('DELETE FROM enquiries WHERE id = ?')->execute([$id]);
        flash('Enquiry deleted.');
        redirect('/admin/enquiries.php');
    }
    redirect($self);
}

$assignee = '';
if ($enq['assigned_to']) {
    $a = $pdo->prepare('SELECT name FROM admin_users WHERE id = ?');
    $a->execute([(int)$enq['assigned_to']]);
    $assignee = (string)$a->fetchColumn();
}
$log = $pdo->prepare('SELECT a.id, a.action, a.detail, a.created_at, COALESCE(u.name, a.author) AS who FROM activity a LEFT JOIN admin_users u ON u.id = a.user_id WHERE a.entity = ? AND a.entity_id = ? ORDER BY a.created_at DESC, a.id DESC');
$log->execute(['enquiry', $id]);
$activity = $log->fetchAll();

function show(string $label, ?string $value): void
{
    if ($value === null || $value === '') {
        return;
    }
    echo '<div class="field"><div class="l">' . e($label) . '</div><div class="v">' . e($value) . '</div></div>';
}

$wa = 'https://wa.me/91' . $enq['phone'];
admin_header('Enquiry ' . $id, 'enquiries', $user);
?>
<a class="back" href="/admin/enquiries.php">&larr; Back to enquiries</a>
<div class="head">
  <div>
    <h1><?= e($enq['parent_name']) ?> <?= status_pill($enq['status']) ?></h1>
    <p class="sub">Enquiry <?= $id ?>, received <?= e(format_date($enq['created_at'], true)) ?> from the <?= e(strtolower(SOURCES[$enq['source']] ?? $enq['source'])) ?></p>
  </div>
  <div class="btns no-print">
    <?php if ($enq['phone'] !== ''): ?><a class="btn btn-green" href="tel:+91<?= e($enq['phone']) ?>">Call</a>
    <a class="btn" href="<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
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
    ?>
  </div>
  <div class="stack no-print">
    <div class="card f">
      <h3 style="margin:0 0 12px">Follow-up</h3>
      <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="do" value="status">
        <div class="l">Status</div>
        <div class="statusbtns" style="margin-top:6px">
          <?php foreach (ENQUIRY_STATUSES as $s): ?><button type="submit" name="status" value="<?= e($s) ?>" class="<?= $s === $enq['status'] ? 'on' : '' ?>"><?= e($s) ?></button><?php endforeach; ?>
        </div>
      </form>
      <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="do" value="assign">
        <label class="l" for="assigned_to">Assigned to</label>
        <div style="display:flex;gap:8px"><select id="assigned_to" name="assigned_to">
          <option value="0">Unassigned</option>
          <?php foreach (users_for_select() as $u): ?><option value="<?= (int)$u['id'] ?>"<?= (int)$enq['assigned_to'] === (int)$u['id'] ? ' selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?>
        </select><button class="btn" type="submit">Assign</button></div>
      </form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="do" value="note">
        <label class="l" for="note">Comments</label>
        <textarea id="note" name="note" rows="3" maxlength="2000" placeholder="Spoke to parent, campus visit on Saturday"></textarea>
        <div style="margin-top:8px"><button class="btn btn-red" type="submit">Add Comment</button></div>
      </form>
    </div>
    <div class="card">
      <h3 style="margin:0 0 12px">Activity</h3>
      <ul class="timeline">
      <?php foreach ($activity as $a): ?>
        <li>
          <strong><?= e(['created' => 'Enquiry received', 'status' => 'Status changed', 'assigned' => 'Assignment', 'note' => 'Comment'][$a['action']] ?? $a['action']) ?></strong>
          <span class="small"> &middot; <?= e(format_date($a['created_at'], true)) ?><?= $a['who'] ? ' &middot; ' . e($a['who']) : '' ?></span>
          <?php if ($a['action'] === 'note'): ?><div class="note"><?= e($a['detail']) ?></div>
          <?php elseif ($a['detail']): ?><div class="small"><?= e($a['detail']) ?></div><?php endif; ?>
        </li>
      <?php endforeach; ?>
      </ul>
    </div>
    <?php if ($user['role'] === 'admin'): ?>
    <form method="post" onsubmit="return confirm('Delete this enquiry for good? This cannot be undone.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="do" value="delete">
      <button class="btn btn-danger" type="submit">Delete enquiry</button>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php admin_footer();
