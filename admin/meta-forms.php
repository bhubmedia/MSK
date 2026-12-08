<?php
// The lead forms found on your Facebook Page, and whether their fields are mapped.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/meta_lib.php';
$user = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && meta_schema_ready()) {
    csrf_check();
    @set_time_limit(90);
    try {
        $n = meta_sync_forms();
        flash("Refreshed from Meta: $n lead forms found.");
    } catch (Throwable $ex) {
        meta_log('error', 'Form refresh failed: ' . $ex->getMessage());
        flash('Could not refresh the forms: ' . $ex->getMessage(), 'err');
    }
    redirect('/admin/meta-forms.php');
}

meta_page('Meta Ads: lead forms', 'forms', $user);
$pdo = db();
$forms = $pdo->query('SELECT * FROM meta_forms ORDER BY name')->fetchAll();
$counts = [];
foreach ($pdo->query('SELECT form_id, COUNT(*) AS n FROM meta_leads_raw WHERE enquiry_id IS NOT NULL GROUP BY form_id')->fetchAll() as $r) {
    $counts[(string)$r['form_id']] = (int)$r['n'];
}
?>
<div class="head">
  <div><h1>Lead forms and field mapping</h1><p class="sub">Choose where each form question goes when a lead arrives in the dashboard</p></div>
  <form method="post"><?= csrf_field() ?><button class="btn btn-red" type="submit">Refresh forms from Meta</button></form>
</div>

<div class="table-wrap">
<?php if (!$forms): ?>
  <div class="empty">No lead forms yet. Make sure the Page ID is saved in <a href="/admin/meta-settings.php">Settings</a>, then press "Refresh forms from Meta".</div>
<?php else: ?>
<table>
  <thead><tr><th>Form</th><th>Status on Meta</th><th class="num">Questions</th><th class="num">Leads received</th><th>Field mapping</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($forms as $f): $qs = json_decode((string)$f['questions'], true) ?: []; ?>
    <tr>
      <td><strong><?= e($f['name']) ?></strong><div class="small mono" style="background:none;padding:0">ID <?= e($f['form_id']) ?></div></td>
      <td><?= e(ucfirst(strtolower((string)$f['status']))) ?></td>
      <td class="num"><?= count($qs) ?></td>
      <td class="num"><?= $counts[(string)$f['form_id']] ?? 0 ?></td>
      <td><?= !empty($f['mapping']) ? '<span class="pill p-closed">Set by you</span>' : '<span class="pill p-pending">Automatic guess</span>' ?></td>
      <td><a class="btn" href="/admin/meta-form.php?id=<?= e(urlencode((string)$f['form_id'])) ?>">Map fields</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div>
<p class="small" style="margin-top:10px">Until you save a mapping, leads from a form use an automatic guess based on the question names (name, phone, email, class and so on). Anything that does not match is added to the lead's message, so no answer is ever lost.</p>
<?php admin_footer();
