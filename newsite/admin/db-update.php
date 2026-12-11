<?php
// Admin-only: upgrades the database to the latest version (adds new tables and columns).
// Safe to press at any time: existing enquiries, applications and logins are never touched.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
$user = require_admin();

$changes = null;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $changes = install_schema(db());
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

admin_header('Database update', 'meta', $user);
?>
<div class="head"><div><h1>Database update</h1><p class="sub">Adds anything new the latest version needs. Your existing data stays exactly as it is.</p></div></div>
<div class="card" style="max-width:680px">
  <p><strong>Status:</strong>
  <?= meta_schema_ready()
      ? '<span class="pill p-closed">Up to date</span> The Meta Ads tables and columns are all in place.'
      : '<span class="pill p-pending">Update needed</span> The Meta Ads tables are not created yet.' ?></p>

  <?php if ($error): ?><div class="flash flash-err">The update failed: <?= e($error) ?></div><?php endif; ?>
  <?php if ($changes !== null): ?>
    <div class="flash flash-ok"><?= $changes ? 'Done. Changes made:' : 'Nothing to change: everything was already up to date.' ?></div>
    <?php if ($changes): ?><ul><?php foreach ($changes as $c): ?><li><?= e($c) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <p><a class="btn btn-red" href="/admin/meta-settings.php">Continue to Meta Ads settings</a></p>
  <?php endif; ?>

  <form method="post"><?= csrf_field() ?>
    <button class="btn btn-red" type="submit">Run the database update</button>
  </form>
</div>
<?php admin_footer();
