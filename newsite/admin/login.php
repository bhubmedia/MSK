<?php
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');

if ($me = current_user()) {
    redirect(home_for($me));
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $ipHash = client_hash();
    $since = date('Y-m-d H:i:s', time() - 15 * 60);

    $pdo = db();
    $byEmail = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at >= ?');
    $byEmail->execute([$email, $since]);
    $byIp = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND attempted_at >= ?');
    $byIp->execute([$ipHash, $since]);

    if ((int)$byEmail->fetchColumn() >= 5 || (int)$byIp->fetchColumn() >= 15) {
        $error = 'Too many wrong attempts. Try again in 15 minutes.';
    } else {
        $st = $pdo->prepare('SELECT id, password_hash, active, role FROM admin_users WHERE email = ?');
        $st->execute([$email]);
        $row = $st->fetch();
        // Always run a password check, so timing doesn't reveal whether the email exists.
        $hash = $row['password_hash'] ?? '$2y$10$usesomesillystringforsaltuOcDFDsw1pMqnFOtC4QjvTQh1NfaWHQ6';
        $good = password_verify($password, $hash) && $row && (int)$row['active'] === 1;
        if ($good) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$row['id'];
            $_SESSION['last'] = time();
            $_SESSION['meta_refresh_pending'] = 1;      // fetch new Meta leads once, right after signing in
            $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
            $pdo->prepare('UPDATE admin_users SET last_login = ? WHERE id = ?')->execute([now(), (int)$row['id']]);
            redirect(home_for($row));
        }
        $pdo->prepare('INSERT INTO login_attempts (ip_hash, email, attempted_at) VALUES (?,?,?)')->execute([$ipHash, $email, now()]);
        $error = 'That email or password is not right.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Sign in | Meridian admin</title>
<link rel="icon" href="/favicon.ico">
<link rel="stylesheet" href="/admin/assets/admin.css?v=5">
</head>
<body>
<div class="login-wrap">
  <form class="login-card" method="post" autocomplete="on">
    <div class="brand"><img src="/admin/assets/logo.png" alt="Meridian School: Connecting the Mind and Heart" width="1214" height="404"></div>
    <h1 style="margin-bottom:4px">Admin sign in</h1>
    <p class="sub">Enquiries, applications and website content for Meridian School Kompally</p>
    <?php if ($error): ?><div class="flash flash-err" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <label class="l" for="email">Email</label>
    <input id="email" name="email" type="email" required autofocus autocomplete="username" value="<?= e($email) ?>">
    <label class="l" for="password">Password</label>
    <input id="password" name="password" type="password" required autocomplete="current-password">
    <button class="btn btn-red" type="submit">Sign in</button>
    <p class="small" style="text-align:center;margin:12px 0 0">Locked for 15 minutes after 5 wrong attempts</p>
  </form>
</div>
</body>
</html>
