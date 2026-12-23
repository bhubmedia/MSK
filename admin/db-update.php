<?php
// Admin-only: upgrades the database to the latest version (adds new tables and columns).
// Safe to press at any time. The CRM update renames three old statuses once; nothing is deleted.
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

admin_header('Database update', 'crm-settings', $user);
?>
<div class="head"><div><h1>Database update</h1><p class="sub">Adds anything new the latest version needs. Your enquiries, comments and logins are kept.</p></div></div>
<div class="card" style="max-width:680px">
  <p><strong>Status:</strong>
  <?= meta_schema_ready() && (crm_ready() || ($changes !== null && !$error))
      ? '<span class="pill p-closed">Up to date</span> Everything the admin needs is in place.'
      : '<span class="pill p-pending">Update needed</span> Take a database backup in cPanel first, then press the button.' ?></p>
  <p class="small">The CRM update moves Pending, Contacted and Reschedule the call to Follow up. The old status stays in each enquiry's timeline.</p>

  <?php if ($error): ?><div class="flash flash-err">The update failed: <?= e($error) ?></div><?php endif; ?>
  <?php if ($changes !== null): ?>
    <div class="flash flash-ok"><?= $changes ? 'Done. Changes made:' : 'Nothing to change: everything was already up to date.' ?></div>
    <?php if ($changes): ?><ul><?php foreach ($changes as $c): ?><li><?= e($c) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <p><a class="btn btn-red" href="/admin/enquiries.php">Open the enquiries</a></p>
  <?php endif; ?>

  <form method="post"><?= csrf_field() ?>
    <button class="btn btn-red" type="submit">Run the database update</button>
  </form>
</div>
<?php admin_footer();
