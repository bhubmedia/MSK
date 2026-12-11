<?php
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
$user = require_role('admin', 'staff');
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM career_applications WHERE id = ?');
$st->execute([$id]);
$app = $st->fetch();
if (!$app) {
    http_response_code(404);
    admin_header('Not found', 'careers', $user);
    echo '<p class="back"><a href="/admin/careers.php">&larr; Back to applications</a></p><div class="card">That application doesn\'t exist. It may have been deleted.</div>';
    admin_footer();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = (string)($_POST['do'] ?? '');
    $self = '/admin/career.php?id=' . $id;
    if ($do === 'status') {
        $new = (string)($_POST['status'] ?? '');
        if (in_array($new, CAREER_STATUSES, true) && $new !== $app['status']) {
            $pdo->prepare('UPDATE career_applications SET status = ?, updated_at = ? WHERE id = ?')->execute([$new, now(), $id]);
            log_activity('career', $id, (int)$user['id'], 'status', $app['status'] . ' to ' . $new);
            flash('Status changed to ' . $new . '.');
        }
    } elseif ($do === 'note') {
        $note = clean_text((string)($_POST['note'] ?? ''), 2000);
        if ($note === '') {
            flash('Write a note first.', 'err');
        } else {
            log_activity('career', $id, (int)$user['id'], 'note', $note);
            flash('Note saved.');
        }
    } elseif ($do === 'delete' && $user['role'] === 'admin') {
        if ($app['cv_file']) {
            @unlink(PRIVATE_DIR . '/uploads/cv/' . basename((string)$app['cv_file']));
        }
        $pdo->prepare('DELETE FROM activity WHERE entity = ? AND entity_id = ?')->execute(['career', $id]);
        $pdo->prepare('DELETE FROM career_applications WHERE id = ?')->execute([$id]);
        flash('Application deleted.');
        redirect('/admin/careers.php');
    }
    redirect($self);
}

$log = $pdo->prepare('SELECT a.*, u.name AS who FROM activity a LEFT JOIN admin_users u ON u.id = a.user_id WHERE a.entity = ? AND a.entity_id = ? ORDER BY a.id DESC');
$log->execute(['career', $id]);
$activity = $log->fetchAll();

function show(string $label, ?string $value): void
{
    if ($value === null || $value === '') {
        return;
    }
    echo '<div class="field"><div class="l">' . e($label) . '</div><div class="v">' . e($value) . '</div></div>';
}

admin_header('Application ' . $id, 'careers', $user);
?>
<a class="back" href="/admin/careers.php">&larr; Back to applications</a>
<div class="head">
  <div>
    <h1><?= e($app['name']) ?> <?= status_pill($app['status']) ?></h1>
    <p class="sub">Application <?= $id ?> for <?= e($app['position']) ?>, received <?= e(format_date($app['created_at'], true)) ?></p>
  </div>
  <div class="btns no-print">
    <?php if ($app['cv_file']): ?><a class="btn btn-red" href="/admin/cv.php?id=<?= $id ?>">Download CV</a>
    <?php elseif (!empty($app['cv_url'])): ?><a class="btn btn-red" href="<?= e($app['cv_url']) ?>" target="_blank" rel="noopener noreferrer">Open resume</a><?php endif; ?>
    <a class="btn btn-green" href="tel:+91<?= e($app['phone']) ?>">Call</a>
    <a class="btn" href="mailto:<?= e($app['email']) ?>">Email</a>
  </div>
</div>

<div class="grid2">
  <div class="card">
    <h3 style="margin:0 0 12px">Application details</h3>
    <?php
    show('Position', $app['position']);
    show('Phone', $app['phone']);
    show('Email', $app['email']);
    show('Qualification', $app['qualification']);
    show('CV file', $app['cv_original']);
    show('Cover note', $app['cover_note']);
    ?>
  </div>
  <div class="stack no-print">
    <div class="card f">
      <h3 style="margin:0 0 12px">Follow-up</h3>
      <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="do" value="status">
        <label class="l" for="status">Status</label>
        <div style="display:flex;gap:8px"><select id="status" name="status"><?= admin_options(CAREER_STATUSES, $app['status']) ?></select><button class="btn" type="submit">Update</button></div>
      </form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="do" value="note">
        <label class="l" for="note">Add a note</label>
        <textarea id="note" name="note" rows="3" maxlength="2000" placeholder="Interview scheduled for Monday"></textarea>
        <div style="margin-top:8px"><button class="btn btn-red" type="submit">Save note</button></div>
      </form>
    </div>
    <div class="card">
      <h3 style="margin:0 0 12px">Activity</h3>
      <ul class="timeline">
      <?php foreach ($activity as $a): ?>
        <li>
          <strong><?= e(['created' => 'Application received', 'status' => 'Status changed', 'note' => 'Note'][$a['action']] ?? $a['action']) ?></strong>
          <span class="small"> &middot; <?= e(format_date($a['created_at'], true)) ?><?= $a['who'] ? ' &middot; ' . e($a['who']) : '' ?></span>
          <?php if ($a['action'] === 'note'): ?><div class="note"><?= e($a['detail']) ?></div>
          <?php elseif ($a['detail']): ?><div class="small"><?= e($a['detail']) ?></div><?php endif; ?>
        </li>
      <?php endforeach; ?>
      </ul>
    </div>
    <?php if ($user['role'] === 'admin'): ?>
    <form method="post" onsubmit="return confirm('Delete this application and its CV for good? This cannot be undone.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="do" value="delete">
      <button class="btn btn-danger" type="submit">Delete application</button>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php admin_footer();
