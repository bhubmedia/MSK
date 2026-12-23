<?php
// Everyone: change your own name or password.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['do'] ?? '') === 'name') {
        $name = clean_line((string)($_POST['name'] ?? ''), 120);
        if ($name === '') {
            flash('Enter your name.', 'err');
        } else {
            db()->prepare('UPDATE admin_users SET name = ? WHERE id = ?')->execute([$name, (int)$user['id']]);
            flash('Name saved.');
        }
    } else {
        $st = db()->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
        $st->execute([(int)$user['id']]);
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['current'] ?? ''), (string)$st->fetchColumn())) {
            flash('Your current password is not right.', 'err');
        } elseif ($problem = password_problem($new)) {
            flash($problem, 'err');
        } elseif ($new !== (string)($_POST['again'] ?? '')) {
            flash('The two new passwords do not match.', 'err');
        } else {
            db()->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), (int)$user['id']]);
            flash('Password changed.');
        }
    }
    redirect('/admin/account.php');
}
admin_header('My account', '', $user);
?>
<div class="head"><div><h1>My account</h1><p class="sub"><?= e($user['email']) ?>, <?= e(ROLES[$user['role']] ?? $user['role']) ?></p></div></div>
<div class="card f" style="max-width:460px;margin-bottom:16px"><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="name">
  <div class="row"><label class="l" for="n">Name</label><input id="n" name="name" value="<?= e($user['name']) ?>" maxlength="120" required autocomplete="name"></div>
  <button class="btn" type="submit">Save name</button></form></div>
<div class="card f" style="max-width:460px"><h3 style="margin:0 0 12px">Change password</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="password">
  <div class="row"><label class="l" for="c">Current password</label><input id="c" type="password" name="current" required autocomplete="current-password"></div>
  <div class="row"><label class="l" for="p">New password (10+ characters)</label><input id="p" type="password" name="new" minlength="10" required autocomplete="new-password"></div>
  <div class="row"><label class="l" for="a">New password again</label><input id="a" type="password" name="again" minlength="10" required autocomplete="new-password"></div>
  <button class="btn btn-red" type="submit">Change password</button></form></div>
<?php admin_footer();
