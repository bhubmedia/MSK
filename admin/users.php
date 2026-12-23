<?php
// Admin-only: everyone who can sign in. Any number of admins and staff.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
$user = require_admin();
$pdo = db();

const ROLE_HELP = ['admin' => 'Admin (everything, including logins, reports and deleting)', 'staff' => 'Staff (enquiries, appointments and careers)', 'editor' => 'Website editor (website content only)'];

function email_taken(PDO $pdo, string $email, int $except = 0): bool
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM admin_users WHERE email = ? AND id <> ?');
    $st->execute([$email, $except]);
    return (int)$st->fetchColumn() > 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = (string)($_POST['do'] ?? '');
    $uid = (int)($_POST['uid'] ?? 0);
    $self = $uid === (int)$user['id'];

    if ($do === 'add') {
        // several logins at once: all are checked first, then all are created together
        $new = [];
        $problem = '';
        foreach ((array)($_POST['email'] ?? []) as $i => $raw) {
            $email = strtolower(trim((string)$raw));
            $name = clean_line((string)($_POST['name'][$i] ?? ''), 120);
            $pass = (string)($_POST['password'][$i] ?? '');
            if ($email === '' && $name === '' && $pass === '') {
                continue;
            }
            $role = isset(ROLES[$_POST['role'][$i] ?? '']) ? (string)$_POST['role'][$i] : 'staff';
            if ($name === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $problem = 'Row ' . ($i + 1) . ': enter a name and a valid email.';
            } elseif ($why = password_problem($pass)) {
                $problem = $name . ': ' . $why;
            } elseif (isset($new[$email]) || email_taken($pdo, $email)) {
                $problem = $email . ' already has a login.';
            }
            if ($problem) {
                break;
            }
            $new[$email] = [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role, now()];
        }
        if ($problem || !$new) {
            flash($problem ? $problem . ' No logins were created.' : 'Fill in at least one person.', 'err');
        } else {
            $pdo->beginTransaction();
            $st = $pdo->prepare('INSERT INTO admin_users (name, email, password_hash, role, active, created_at) VALUES (?,?,?,?,1,?)');
            foreach ($new as $row) {
                $st->execute($row);
            }
            $pdo->commit();
            flash(count($new) === 1 ? 'Login created for ' . reset($new)[0] . '.' : count($new) . ' logins created.');
        }
    } elseif ($uid > 0 && $self && in_array($do, ['toggle', 'role'], true)) {
        flash('You can\'t change your own access. Ask another admin.', 'err');
    } elseif ($do === 'toggle' && $uid > 0) {
        $pdo->prepare('UPDATE admin_users SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END WHERE id = ?')->execute([$uid]);
        flash('Access updated.');
    } elseif ($do === 'role' && $uid > 0 && isset(ROLES[$_POST['role'] ?? ''])) {
        $pdo->prepare('UPDATE admin_users SET role = ? WHERE id = ?')->execute([(string)$_POST['role'], $uid]);
        flash('Role updated.');
    } elseif ($do === 'details' && $uid > 0) {
        $name = clean_line((string)($_POST['name'] ?? ''), 120);
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if ($name === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Enter a name and a valid email.', 'err');
        } elseif (email_taken($pdo, $email, $uid)) {
            flash('That email already has a login.', 'err');
        } else {
            $pdo->prepare('UPDATE admin_users SET name = ?, email = ? WHERE id = ?')->execute([$name, $email, $uid]);
            flash('Details saved.');
        }
    } elseif ($do === 'password' && $uid > 0) {
        $pass = (string)($_POST['password'] ?? '');
        if ($problem = password_problem($pass)) {
            flash($problem, 'err');
        } else {
            $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $uid]);
            flash('Password changed.');
        }
    } elseif ($do === 'handover' && $uid > 0) {
        $to = (int)($_POST['to'] ?? 0);
        $st = $pdo->prepare("SELECT name FROM admin_users WHERE id = ? AND active = 1 AND role IN ('admin', 'staff')");
        $st->execute([$to]);
        $toName = (string)$st->fetchColumn();
        if ($toName === '' || $to === $uid) {
            flash('Choose who should take over.', 'err');
        } else {
            $open = "assigned_to = ? AND status NOT IN ('Admission Confirmed', 'Closed', 'Rejected')";
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO activity (entity, entity_id, user_id, action, detail, created_at) SELECT 'enquiry', id, ?, 'assigned', ?, ? FROM enquiries WHERE $open")
                ->execute([(int)$user['id'], 'Assigned to ' . $toName, now(), $uid]);
            $st = $pdo->prepare("UPDATE enquiries SET assigned_to = ?, updated_at = ? WHERE $open");
            $st->execute([$to, now(), $uid]);
            $n = $st->rowCount();
            if (crm_ready()) {
                $pdo->prepare("UPDATE appointments SET staff_id = ?, updated_at = ? WHERE staff_id = ? AND status = 'Scheduled'")->execute([$to, now(), $uid]);
            }
            $pdo->commit();
            flash($n . ' open enquiries and any booked appointments handed to ' . $toName . '.');
        }
    }
    redirect('/admin/users.php');
}

$users = $pdo->query("SELECT u.id, u.name, u.email, u.role, u.active, u.last_login, (SELECT COUNT(*) FROM enquiries e WHERE e.assigned_to = u.id AND e.status NOT IN ('Admission Confirmed', 'Closed', 'Rejected')) AS open_leads FROM admin_users u ORDER BY u.active DESC, u.name")->fetchAll();
$roleOptions = static function (string $selected): string {
    $html = isset(ROLES[$selected]) ? '' : '<option value="" selected>' . e(ucfirst($selected)) . '</option>';
    foreach (ROLES as $k => $l) {
        $html .= '<option value="' . e($k) . '"' . ($k === $selected ? ' selected' : '') . '>' . e($l) . '</option>';
    }
    return $html;
};
admin_header('Team logins', 'users', $user);
?>
<div class="head"><div><h1>Team logins</h1><p class="sub">Give each person their own login, so the timeline shows who did what. You can have as many admins as you need.</p></div></div>

<div class="card f" style="margin-bottom:18px">
  <h3 style="margin:0 0 12px">Add people</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="add">
    <div id="new-people">
      <div class="cols person">
        <div><label class="l">Name<input name="name[]" required maxlength="120" autocomplete="off"></label></div>
        <div><label class="l">Email<input name="email[]" type="email" required maxlength="190" autocomplete="off"></label></div>
        <div><label class="l">Role<select name="role[]"><?= $roleOptions('staff') ?></select></label></div>
        <div><label class="l">First password (10+ characters)<input name="password[]" type="password" minlength="10" required autocomplete="new-password"></label></div>
      </div>
    </div>
    <div class="btns"><button type="button" class="btn" data-add-row="new-people">Add another person</button><button class="btn btn-red" type="submit">Create logins</button></div>
    <p class="small" style="margin:10px 0 0"><?php foreach (ROLES as $k => $l): ?><?= e(ROLE_HELP[$k] ?? $l) ?>. <?php endforeach; ?>Everyone can change their own password under My account.</p>
  </form>
</div>

<div class="table-wrap">
<table>
  <thead><tr><th>Name</th><th>Role</th><th>Access</th><th class="num">Open enquiries</th><th>Last sign-in</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): $me = (int)$u['id'] === (int)$user['id']; $hid = '<input type="hidden" name="uid" value="' . (int)$u['id'] . '">'; ?>
    <tr>
      <td><strong><?= e($u['name']) ?></strong><?= $me ? ' <span class="small">(you)</span>' : '' ?><div class="small"><?= e($u['email']) ?></div></td>
      <td><?php if ($me): ?><?= e(ROLES[$u['role']] ?? $u['role']) ?><?php else: ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="role"><?= $hid ?><select name="role" aria-label="Role for <?= e($u['name']) ?>" onchange="this.form.submit()"><?= $roleOptions($u['role']) ?></select></form><?php endif; ?></td>
      <td><?= (int)$u['active'] ? '<span class="pill p-closed">Active</span>' : '<span class="pill p-muted">Disabled</span>' ?></td>
      <td class="num"><?= (int)$u['open_leads'] ?></td>
      <td class="small"><?= e($u['last_login'] ? format_date($u['last_login'], true) : 'Never') ?></td>
      <td><div class="btns">
        <?php if (!$me): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="toggle"><?= $hid ?><button class="btn btn-s" type="submit"><?= (int)$u['active'] ? 'Disable' : 'Enable' ?></button></form><?php endif; ?>
        <details class="outcome"><summary class="btn btn-s">Edit</summary><div class="box f">
          <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="do" value="details"><?= $hid ?>
            <label class="l">Name<input name="name" value="<?= e($u['name']) ?>" required maxlength="120"></label><label class="l">Email<input name="email" type="email" value="<?= e($u['email']) ?>" required maxlength="190"></label>
            <button class="btn btn-s" type="submit">Save details</button></form>
          <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="do" value="password"><?= $hid ?>
            <label class="l">New password<input type="password" name="password" minlength="10" autocomplete="new-password" required></label><button class="btn btn-s" type="submit">Set password</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="handover"><?= $hid ?>
            <label class="l">Hand open enquiries to<select name="to"><option value="0">Choose a person</option><?php foreach ($users as $o): if ((int)$o['active'] && in_array($o['role'], ['admin', 'staff'], true) && $o['id'] !== $u['id']): ?><option value="<?= (int)$o['id'] ?>"><?= e($o['name']) ?></option><?php endif; endforeach; ?></select></label>
            <button class="btn btn-s" type="submit">Hand over</button></form>
        </div></details>
      </div></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<script src="/admin/assets/crm.js?v=1" defer></script>
<?php admin_footer();
