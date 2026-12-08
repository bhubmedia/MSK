<?php
// Field mapping for one lead form: which question fills which enquiry field.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/meta_lib.php';
$user = require_admin();

$formId = (string)($_GET['id'] ?? $_POST['id'] ?? '');
$self = '/admin/meta-form.php?id=' . urlencode($formId);
$form = meta_schema_ready() ? meta_form_row($formId) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $form) {
    csrf_check();
    $pdo = db();
    $do = (string)($_POST['do'] ?? 'save');
    if ($do === 'reset') {
        $pdo->prepare('UPDATE meta_forms SET mapping = NULL, updated_at = ? WHERE form_id = ?')->execute([now(), $formId]);
        flash('Back to the automatic guess for this form.');
        redirect($self);
    }
    $labels = meta_question_labels($form);
    $rules = [];
    foreach ((array)($_POST['q'] ?? []) as $i => $q) {
        $q = (string)$q;
        $target = (string)($_POST['target'][$i] ?? 'message');
        $tf = (string)($_POST['transform'][$i] ?? 'none');
        $map = [];
        foreach (preg_split('/\r\n|\r|\n/', (string)($_POST['map'][$i] ?? '')) ?: [] as $line) {
            if (strpos($line, '=') !== false) {
                [$from, $to] = array_map('trim', explode('=', $line, 2));
                if ($from !== '' && $to !== '') {
                    $map[mb_substr($from, 0, 120)] = mb_substr($to, 0, 120);
                }
            }
        }
        $rules[] = [
            'q'         => mb_substr($q, 0, 120),
            'label'     => $labels[$q] ?? $q,
            'target'    => isset(META_TARGETS[$target]) ? $target : 'message',
            'transform' => isset(META_TRANSFORMS[$tf]) ? $tf : 'none',
            'map'       => $map,
        ];
    }
    $status = (string)($_POST['status'] ?? 'New');
    $assignee = (int)($_POST['assigned_to'] ?? 0);
    $defaults = ['status' => in_array($status, ENQUIRY_STATUSES, true) ? $status : 'New', 'assigned_to' => $assignee];
    $pdo->prepare('UPDATE meta_forms SET mapping = ?, form_defaults = ?, updated_at = ? WHERE form_id = ?')
        ->execute([json_encode(['rules' => $rules], JSON_UNESCAPED_UNICODE), json_encode($defaults), now(), $formId]);
    flash('Mapping saved. It applies to every new lead from this form.');
    redirect($self);
}

meta_page('Meta Ads: map fields', 'forms', $user);
if (!$form) {
    echo '<p class="back"><a href="/admin/meta-forms.php">&larr; Back to lead forms</a></p><div class="card">That form was not found. Refresh the forms from Meta first.</div>';
    admin_footer();
    exit;
}

$questions = json_decode((string)$form['questions'], true) ?: [];
$saved = [];
if (!empty($form['mapping'])) {
    foreach ((json_decode((string)$form['mapping'], true)['rules'] ?? []) as $r) {
        $saved[(string)$r['q']] = $r;
    }
}
$guess = [];
foreach (meta_default_rules($questions) as $r) {
    $guess[(string)$r['q']] = $r;
}
$rows = [];
foreach ($questions as $q) {
    $k = (string)($q['key'] ?? '');
    if ($k !== '') {
        $rows[] = $saved[$k] ?? $guess[$k];
    }
}
$defaults = meta_form_defaults($form);

// Sample: the newest lead received from this form, run through the saved rules.
$sample = null;
$st = db()->prepare('SELECT payload FROM meta_leads_raw WHERE form_id = ? ORDER BY id DESC LIMIT 1');
$st->execute([$formId]);
if (($payload = $st->fetchColumn()) !== false) {
    $lead = json_decode((string)$payload, true);
    if (is_array($lead) && !empty($lead['field_data'])) {
        $sample = meta_apply_mapping((array)$lead['field_data'], meta_rules_for($form, (array)$lead['field_data']), meta_question_labels($form));
    }
}
?>
<a class="back" href="/admin/meta-forms.php">&larr; Back to lead forms</a>
<div class="head"><div><h1><?= e($form['name']) ?></h1><p class="sub">For each question on this form, choose where the answer is saved</p></div></div>

<?php if (!$rows): ?>
  <div class="card">This form has no questions on record yet. Press "Refresh forms from Meta" on the previous page.</div>
<?php else: ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($formId) ?>"><input type="hidden" name="do" value="save">
<div class="table-wrap" style="margin-bottom:16px">
<table class="rulegrid">
  <thead><tr><th style="width:26%">Question on the form</th><th style="width:24%">Saved as</th><th style="width:22%">Format</th><th>Change answers (optional)</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $i => $r):
      $mapText = '';
      foreach ((array)($r['map'] ?? []) as $from => $to) {
          $mapText .= $from . ' = ' . $to . "\n";
      } ?>
    <tr>
      <td><strong><?= e($r['label']) ?></strong><div class="small"><code><?= e($r['q']) ?></code></div><input type="hidden" name="q[<?= $i ?>]" value="<?= e($r['q']) ?>"></td>
      <td><select name="target[<?= $i ?>]"><?php foreach (META_TARGETS as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === ($r['target'] ?? '') ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></td>
      <td><select name="transform[<?= $i ?>]"><?php foreach (META_TRANSFORMS as $k => $l): ?><option value="<?= e($k) ?>"<?= $k === ($r['transform'] ?? 'none') ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></td>
      <td><textarea name="map[<?= $i ?>]" rows="2" placeholder="Meta answer = our value&#10;e.g. Grade One = Grade 1"><?= e(trim($mapText)) ?></textarea></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>

<div class="card f" style="max-width:640px;margin-bottom:16px">
  <h3 style="margin:0 0 12px">For every lead from this form</h3>
  <div class="row"><label class="l" for="status">Start with this status</label>
    <select id="status" name="status"><?= admin_options(ENQUIRY_STATUSES, $defaults['status']) ?></select></div>
  <div class="row"><label class="l" for="assigned_to">Assign to</label>
    <select id="assigned_to" name="assigned_to"><option value="0">Nobody (assign later)</option>
      <?php foreach (users_for_select() as $u): ?><option value="<?= (int)$u['id'] ?>"<?= (int)$u['id'] === $defaults['assigned_to'] ? ' selected' : '' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
  <div class="btns"><button class="btn btn-red" type="submit">Save mapping</button></div>
</div>
</form>
<form method="post" onsubmit="return confirm('Go back to the automatic guess for this form?')" style="margin-bottom:22px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($formId) ?>"><input type="hidden" name="do" value="reset">
  <button class="btn" type="submit">Reset to automatic guess</button></form>

<h3 style="margin:0 0 10px">How the newest lead from this form would look</h3>
<?php if (!$sample): ?>
  <div class="card small">No lead has arrived from this form yet. Send a test lead from Meta's Lead Ads Testing tool, then come back to check the result here.</div>
<?php else: ?>
  <div class="card">
    <div class="kv">
    <?php foreach ($sample['fields'] as $k => $v): ?><div class="small"><?= e(META_TARGETS[$k] ?? $k) ?></div><div><?= e($v) ?></div><?php endforeach; ?>
    <?php if ($sample['message'] !== ''): ?><div class="small">Message (note)</div><div style="white-space:pre-wrap"><?= e($sample['message']) ?></div><?php endif; ?>
    </div>
    <p class="small" style="margin:12px 0 0">This uses the mapping as last saved.</p>
  </div>
<?php endif; ?>
<?php endif;
admin_footer();
