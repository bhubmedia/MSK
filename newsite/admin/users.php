<?php
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
$user = require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = (string)($_POST['do'] ?? '');
    $uid = (int)($_POST['uid'] ?? 0);

    if ($do === 'add') {
        $name = clean_line((string)($_POST['name'] ?? ''), 120);
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $role = isset(ROLES[$_POST['role'] ?? '']) ? (string)$_POST['role'] : 'staff';
        $pass = (string)($_POST['password'] ?? '');
        $exists = $pdo->prepare('SELECT COUNT(*) FROM admin_users WHERE email = ?');
        $exists->execute([$email]);
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Enter a name and a valid email.', 'err');
        } elseif ($problem = password_problem($pass)) {
            flash($problem, 'err');
        } elseif ((int)$exists->fetchColumn() > 0) {
            flash('That email already has a login.', 'err');
        } else {
            $pdo->prepare('INSERT INTO admin_users (name, email, password_hash, role, active, created_at) VALUES (?,?,?,?,1,?)')
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role, now()]);
            flash('Login created for ' . $name . '.');
        }
    } elseif ($uid > 0 && $uid === (int)$user['id'] && in_array($do, ['toggle', 'role'], true)) {
        flash('You can\'t change your own access. Ask another admin.', 'err');
    } elseif ($do === 'toggle' && $uid > 0) {
        $pdo->prepare('UPDATE admin_users SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END WHERE id = ?')->execute([$uid]);
        flash('Access updated.');
    } elseif ($do === 'role' && $uid > 0) {
        $role = isset(ROLES[$_POST['role'] ?? '']) ? (string)$_POST['role'] : 'staff';
        $pdo->prepare('UPDATE admin_users SET role = ? WHERE id = ?')->execute([$role, $uid]);
        flash('Role updated.');
    } elseif ($do === 'password' && $uid > 0) {
        $pass = (string)($_POST['password'] ?? '');
        if ($problem = password_problem($pass)) {
            flash($problem, 'err');
        } else {
            $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $uid]);
            flash('Password changed.');
        }
    }
    redirect('/admin/users.php');
}

$users = $pdo->query('SELECT id, name, email, role, active, last_login FROM admin_users ORDER BY name')->fetchAll();
admin_header('Admin users', 'users', $user);
?>
<div class="head"><div><h1>Admin users</h1><p class="sub">Admins can do everything. Staff follow up enquiries and applications. Website editors change website content only.</p></div></div>

<div class="table-wrap" style="margin-bottom:18px">
<table>
  <thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Last sign-in</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): $me = (int)$u['id'] === (int)$user['id']; ?>
    <tr>
      <td><strong><?= e($u['name']) ?></strong><?= $me ? ' <span class="small">(you)</span>' : '' ?><div class="small"><?= e($u['email']) ?></div></td>
      <td>
        <?php if ($me): ?><?= e(ROLES[$u['role']] ?? $u['role']) ?>
        <?php else: ?>
        <form method="post" style="display:flex;gap:6px"><?= csrf_field() ?><input type="hidden" name="do" value="role"><input type="hidden" name="uid" value="<?= (int)$u['id'] ?>">
          <select name="role" aria-label="Role for <?= e($u['name']) ?>" onchange="this.form.submit()"><?php foreach (ROLES as $k => $label): ?><option value="<?= e($k) ?>"<?= $u['role'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
        </form>
        <?php endif; ?>
      </td>
      <td><?= (int)$u['active'] ? '<span class="pill p-closed">Active</span>' : '<span class="pill p-contacted">Disabled</span>' ?></td>
      <td class="small"><?= e($u['last_login'] ? format_date($u['last_login'], true) : 'Never') ?></td>
      <td>
        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
        <?php if (!$me): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="toggle"><input type="hidden" name="uid" value="<?= (int)$u['id'] ?>">
            <button class="btn" type="submit"><?= (int)$u['active'] ? 'Disable' : 'Enable' ?></button></form>
        <?php endif; ?>
          <form method="post" style="display:flex;gap:6px"><?= csrf_field() ?><input type="hidden" name="do" value="password"><input type="hidden" name="uid" value="<?= (int)$u['id'] ?>">
            <input type="password" name="password" placeholder="New password" minlength="10" autocomplete="new-password" required style="width:150px">
            <button class="btn" type="submit">Set</button></form>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>

<div class="card f" style="max-width:520px">
  <h3 style="margin:0 0 12px">Add a login</h3>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="add">
    <div class="row"><label class="l" for="n">Name</label><input id="n" name="name" required></div>
    <div class="row"><label class="l" for="e">Email</label><input id="e" name="email" type="email" required></div>
    <div class="row"><label class="l" for="r">Role</label><select id="r" name="role"><option value="staff">Staff (enquiries and careers)</option><option value="editor">Website editor (website content only)</option><option value="admin">Admin (everything)</option></select></div>
    <div class="row"><label class="l" for="p">Password (10+ characters)</label><input id="p" name="password" type="password" minlength="10" required autocomplete="new-password"></div>
    <button class="btn btn-red" type="submit">Create login</button>
  </form>
</div>
<?php admin_footer();
