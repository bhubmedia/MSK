<?php
// Admin-only: bring in enquiries or career applications exported from the old system (CSV).
// Step 1 upload -> step 2 preview (nothing saved yet) -> step 3 confirm.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/import_lib.php';
$user = require_admin();
$pdo = db();

$dir = PRIVATE_DIR . '/uploads/import';
if (!is_dir($dir)) {
    @mkdir($dir, 0755, true);
}

function pick_kind(): string
{
    return (($_POST['kind'] ?? '') === 'careers') ? 'careers' : 'enquiries';
}

function parse_for(string $kind, string $path): array
{
    return $kind === 'careers' ? import_parse_careers($path) : import_parse($path);
}

function row_key(string $kind, array $r): string
{
    if ($kind !== 'careers' && !empty($r['external_id'])) {
        return 'ext|' . $r['external_id'];                 // a Meta lead is identified by its own id
    }
    return $kind === 'careers'
        ? implode('|', [$r['email'], $r['created_at'], $r['name'], $r['position']])
        : implode('|', [$r['phone'], $r['created_at'], $r['parent_name'], (string)$r['child_name'], (string)$r['class_applying'], (string)$r['message']]);
}

function existing_count(PDO $pdo, string $kind, array $r): int
{
    if ($kind === 'careers') {
        $st = $pdo->prepare('SELECT COUNT(*) FROM career_applications WHERE email = ? AND created_at = ? AND name = ? AND position = ?');
        $st->execute([$r['email'], $r['created_at'], $r['name'], $r['position']]);
    } elseif ($kind !== 'careers' && !empty($r['external_id'])) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM enquiries WHERE external_id = ?');
        $st->execute([$r['external_id']]);
    } else {
        $st = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE phone = ? AND created_at = ? AND parent_name = ? AND COALESCE(child_name, '') = ? AND COALESCE(class_applying, '') = ? AND COALESCE(message, '') = ?");
        $st->execute([$r['phone'], $r['created_at'], $r['parent_name'], (string)$r['child_name'], (string)$r['class_applying'], (string)$r['message']]);
    }
    return (int)$st->fetchColumn();
}

/** True when the file carries Meta Ads details, which need the Meta columns (added by the database update). */
function needs_meta_columns(array $rows): bool
{
    foreach ($rows as $r) {
        if (!empty($r['external_id']) || !empty($r['campaign_name']) || !empty($r['ad_name']) || !empty($r['form_name'])) {
            return true;
        }
    }
    return false;
}

/**
 * Decides which rows to add. A record the file repeats (the same person submitted twice) is kept as repeats,
 * but anything already in the database is skipped, so running the same import again adds nothing.
 * @return array{0: array, 1: int} rows to add, number skipped
 */
function plan_rows(PDO $pdo, string $kind, array $rows): array
{
    $before = [];
    $seen = [];
    $todo = [];
    $skipped = 0;
    foreach ($rows as $r) {
        $k = row_key($kind, $r);
        if (!isset($before[$k])) {
            $before[$k] = existing_count($pdo, $kind, $r);
        }
        $seen[$k] = ($seen[$k] ?? 0) + 1;
        if ($seen[$k] <= $before[$k]) {
            $skipped++;
        } else {
            $todo[] = $r;
        }
    }
    return [$todo, $skipped];
}

$preview = null;
$token = '';
$kind = 'enquiries';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = (string)($_POST['do'] ?? '');
    $kind = pick_kind();

    if ($do === 'preview') {
        $f = $_FILES['file'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            flash('Choose a CSV file first.', 'err');
            redirect('/admin/import.php');
        }
        if ($f['size'] > 10 * 1024 * 1024) {
            flash('That file is larger than 10 MB.', 'err');
            redirect('/admin/import.php');
        }
        if (!in_array(strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION)), ['csv', 'txt'], true)) {
            flash('Save the export as a CSV file (in Excel: File, Save As, CSV) and upload that.', 'err');
            redirect('/admin/import.php');
        }
        $token = bin2hex(random_bytes(16));
        move_uploaded_file($f['tmp_name'], $dir . '/' . $token . '.csv');
        $preview = parse_for($kind, $dir . '/' . $token . '.csv');
        if (!$preview['rows']) {
            @unlink($dir . '/' . $token . '.csv');
            flash($preview['invalid'][0][1] ?? 'No records were found in that file.', 'err');
            redirect('/admin/import.php');
        }
        if ($kind === 'enquiries' && needs_meta_columns($preview['rows']) && !meta_schema_ready()) {
            @unlink($dir . '/' . $token . '.csv');
            flash('This file has Meta Ads details. Run the database update first (Meta Ads, then Settings, or /admin/db-update.php), then upload it again.', 'err');
            redirect('/admin/import.php');
        }
    } elseif ($do === 'confirm' || $do === 'cancel') {
        $token = (string)($_POST['token'] ?? '');
        $path = $dir . '/' . $token . '.csv';
        if (!preg_match('/^[a-f0-9]{32}$/', $token) || !is_file($path)) {
            flash('That upload has expired. Upload the file again.', 'err');
            redirect('/admin/import.php');
        }
        if ($do === 'cancel') {
            @unlink($path);
            flash('Import cancelled. Nothing was saved.');
            redirect('/admin/import.php');
        }
        $parsed = parse_for($kind, $path);
        $withMeta = ($kind === 'enquiries') && meta_schema_ready();
        if ($kind === 'enquiries' && needs_meta_columns($parsed['rows']) && !$withMeta) {
            flash('Run the database update first, then upload the file again.', 'err');
            redirect('/admin/import.php');
        }
        $added = 0;
        $pdo->beginTransaction();
        try {
            [$todo, $skipped] = plan_rows($pdo, $kind, $parsed['rows']);
            if ($kind === 'careers') {
                $ins = $pdo->prepare('INSERT INTO career_applications (name, email, phone, position, qualification, cover_note, cv_file, cv_original, cv_url, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            } else {
                $ins = $withMeta
                    ? $pdo->prepare('INSERT INTO enquiries (source, child_name, child_age, parent_name, relation, email, phone, class_applying, curriculum, message, status, created_at, updated_at, external_id, campaign_name, adset_name, ad_id, ad_name, form_name) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    : $pdo->prepare('INSERT INTO enquiries (source, child_name, child_age, parent_name, relation, email, phone, class_applying, curriculum, message, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
            }
            foreach ($todo as $r) {
                if ($kind === 'careers') {
                    $ins->execute([$r['name'], $r['email'], $r['phone'], $r['position'], $r['qualification'], $r['cover_note'], null, null, $r['cv_url'], $r['status'], $r['created_at'], $r['created_at']]);
                    $entity = 'career';
                } else {
                    $vals = [$r['source'], $r['child_name'], $r['child_age'], $r['parent_name'], $r['relation'], $r['email'], $r['phone'],
                              $r['class_applying'], $r['curriculum'], $r['message'], $r['status'], $r['created_at'], $r['created_at']];
                    if ($withMeta) {
                        $vals = array_merge($vals, [$r['external_id'] ?? null, $r['campaign_name'] ?? null, $r['adset_name'] ?? null, $r['ad_id'] ?? null, $r['ad_name'] ?? null, $r['form_name'] ?? null]);
                    }
                    $ins->execute($vals);
                    $entity = 'enquiry';
                }
                $newId = (int)$pdo->lastInsertId();
                log_activity($entity, $newId, null, 'created', ($r['source'] ?? '') === 'meta' ? 'Lead received from Meta Ads (imported from the leads sheet)' : 'Imported from the old system', null, $r['created_at']);
                foreach ($r['comments'] as $c) {
                    log_activity($entity, $newId, null, 'note', $c['text'], $c['author'], $c['at']);
                }
                $added++;
            }
            if (crm_ready()) {
                crm_fill_first_contact($pdo);
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            flash('The import failed and nothing was saved. Check the file and try again.', 'err');
            redirect('/admin/import.php');
        }
        @unlink($path);
        $what = $kind === 'careers' ? 'applications' : 'enquiries';
        flash("Imported $added $what" . ($skipped ? " ($skipped already existed and were skipped)" : '') . '.');
        redirect($kind === 'careers' ? '/admin/careers.php' : '/admin/enquiries.php');
    }
}

admin_header('Import', 'import', $user);

if ($preview):
    [$todoRows, $dups] = plan_rows($pdo, $kind, $preview['rows']);
    $new = count($todoRows);
    $isCareer = ($kind === 'careers');
    $what = $isCareer ? 'applications' : 'enquiries';
    $labels = ['parent_name' => 'Parent name', 'child_name' => 'Child name', 'name' => 'Name', 'phone' => 'Phone', 'email' => 'Email',
               'class_applying' => 'Class', 'curriculum' => 'Curriculum', 'child_age' => 'Child age', 'relation' => 'Relation',
               'message' => $isCareer ? 'Cover note' : 'Message', 'status' => 'Status', 'date' => 'Date', 'source' => 'Source',
               'comments' => 'Comments', 'position' => 'Position', 'qualification' => 'Qualification', 'resume' => 'Resume link',
               'external_id' => 'Meta lead id', 'campaign_name' => 'Campaign', 'adset_name' => 'Ad set', 'ad_name' => 'Ad', 'ad_id' => 'Ad id', 'form_name' => 'Lead form'];
?>
<a class="back" href="/admin/import.php">&larr; Start again</a>
<div class="head"><div><h1>Check before importing</h1><p class="sub">Nothing is saved until you press Import.</p></div></div>

<div class="cards">
  <div class="metric"><span>Rows in the file</span><b><?= (int)$preview['total'] ?></b></div>
  <div class="metric"><span>Will be imported</span><b><?= $new ?></b></div>
  <div class="metric"><span>Already here (skipped)</span><b><?= $dups ?></b></div>
  <div class="metric"><span>Unusable (skipped)</span><b><?= count($preview['invalid']) ?></b></div>
</div>

<div class="card" style="margin-bottom:16px">
  <h3 style="margin:0 0 8px">How your columns were understood</h3>
  <table><tbody>
  <?php foreach ($preview['mapping'] as $field => $header): ?>
    <tr><td style="width:40%"><span class="tag"><?= e($header) ?></span></td><td>becomes <strong><?= e($labels[$field] ?? $field) ?></strong></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php if ($preview['unmapped']): ?><p class="small" style="margin:10px 0 0">Not imported: <?= e(implode(', ', $preview['unmapped'])) ?></p><?php endif; ?>
</div>

<div class="table-wrap" style="margin-bottom:16px">
<table>
  <?php if ($isCareer): ?>
  <thead><tr><th>Name</th><th>Position</th><th>Phone</th><th>Status</th><th>Comments</th><th>Date</th></tr></thead>
  <tbody>
  <?php foreach (array_slice($preview['rows'], 0, 8) as $r): ?>
    <tr><td><?= e($r['name']) ?><div class="small"><?= e($r['email']) ?></div></td><td><?= e($r['position']) ?></td><td><?= e($r['phone']) ?></td>
        <td><?= status_pill($r['status']) ?></td><td class="small"><?= count($r['comments']) ?></td><td class="small"><?= e(format_date($r['created_at'])) ?></td></tr>
  <?php endforeach; ?>
  <?php else: ?>
  <thead><tr><th>Name</th><th>Phone</th><th>Class</th><th>Source</th><th>Status</th><th>Comments</th><th>Date</th></tr></thead>
  <tbody>
  <?php foreach (array_slice($preview['rows'], 0, 8) as $r): ?>
    <tr><td><?= e($r['child_name'] ?: $r['parent_name']) ?><div class="small"><?= e($r['child_name'] && $r['parent_name'] !== 'Not provided' ? 'Parent: ' . $r['parent_name'] : '') ?></div></td>
        <td><?= e($r['phone']) ?></td><td><?= e($r['class_applying'] ?: $r['curriculum']) ?></td>
        <td><span class="tag"><?= e(SOURCES[$r['source']] ?? $r['source']) ?></span></td><td><?= status_pill($r['status']) ?></td><td class="small"><?= count($r['comments']) ?></td><td class="small"><?= e(format_date($r['created_at'])) ?></td></tr>
  <?php endforeach; ?>
  <?php endif; ?>
  </tbody>
</table>
</div>
<p class="small">First 8 of <?= count($preview['rows']) ?> rows shown.</p>

<?php if ($preview['invalid']): ?>
<details class="card" style="margin-bottom:16px"><summary>Rows that can't be imported (<?= count($preview['invalid']) ?>)</summary>
  <ul class="small"><?php foreach (array_slice($preview['invalid'], 0, 30) as [$ln, $why]): ?><li>Line <?= (int)$ln ?>: <?= e($why) ?></li><?php endforeach; ?></ul>
</details>
<?php endif; ?>

<form method="post" class="btns">
  <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>"><input type="hidden" name="kind" value="<?= e($kind) ?>">
  <button class="btn btn-red" type="submit" name="do" value="confirm"<?= $new === 0 ? ' disabled' : '' ?>>Import <?= $new ?> <?= e($what) ?></button>
  <button class="btn" type="submit" name="do" value="cancel">Cancel</button>
</form>

<?php else: ?>
<div class="head"><div><h1>Import from the old system</h1><p class="sub">Bring in enquiries or job applications exported from the old dashboard.</p></div></div>
<div class="card f" style="max-width:640px">
  <ol class="small" style="margin:0 0 14px;padding-left:18px;line-height:1.8">
    <li>Choose what the file contains and upload it (CSV).</li>
    <li>You'll see a preview first, and nothing is saved until you confirm.</li>
    <li>Rows that already exist are skipped, so importing twice is safe.</li>
  </ol>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="do" value="preview">
    <div class="row"><label class="l" for="kind">The file contains</label>
      <select id="kind" name="kind"><option value="enquiries">Student enquiries</option><option value="careers">Job applications (careers)</option></select></div>
    <div class="row"><label class="l" for="file">CSV file</label><input id="file" type="file" name="file" accept=".csv,.txt" required></div>
    <button class="btn btn-red" type="submit">Preview import</button>
  </form>
</div>
<?php endif;
admin_footer();
