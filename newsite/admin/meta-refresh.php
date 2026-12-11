<?php
// Called by the Refresh button and right after someone signs in: fetches new Meta leads (and stale ad figures).
// Returns JSON. Anyone who is signed in may use it, staff included.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/meta_lib.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

$user = current_user();
if ($user && $user['role'] === 'editor') {
    exit(json_encode(['ok' => true, 'message' => '']));   // editors don't see leads
}
if (!$user) {
    http_response_code(401);
    exit(json_encode(['ok' => false, 'message' => 'Please sign in again.']));
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit(json_encode(['ok' => false, 'message' => 'POST only.']));
}
csrf_check();
@set_time_limit(90);

function reply(array $data): void
{
    $last = null;
    try {
        $st = db()->prepare('SELECT v FROM meta_settings WHERE k = ?');
        $st->execute(['last_sync_leads']);
        $last = $st->fetchColumn() ?: null;
    } catch (Throwable $ex) {
        // tables not ready
    }
    echo json_encode($data + ['last_refresh' => $last, 'ago' => meta_ago($last), 'at' => $last ? format_date($last, true) : '']);
    exit;
}

if (!meta_refresh_enabled()) {
    reply(['ok' => false, 'skipped' => true, 'message' => 'Meta is not connected yet.']);
}
$everything = (($_POST['what'] ?? '') === 'all');

// Only one refresh at a time (two people signing in together should not both call Meta).
if (!is_dir(PRIVATE_DIR . '/rate')) {
    @mkdir(PRIVATE_DIR . '/rate', 0755, true);
}
$lock = @fopen(PRIVATE_DIR . '/rate/meta-refresh.lock', 'c');
if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) {
    reply(['ok' => true, 'skipped' => true, 'created' => 0, 'message' => 'A refresh is already running.']);
}

// Signing in repeatedly does not hammer Meta: skip when the last good fetch was under a minute ago.
$lastTs = 0;
$st = db()->prepare('SELECT v FROM meta_settings WHERE k = ?');
$st->execute(['last_sync_leads']);
$lastTs = (int)strtotime((string)$st->fetchColumn());
if (!$everything && $lastTs && time() - $lastTs < 60) {
    reply(['ok' => true, 'skipped' => true, 'created' => 0, 'message' => 'Already up to date.']);
}

$r = meta_refresh($everything);
$ok = !$r['errors'];
$message = $ok ? ($r['created'] > 0 ? $r['created'] . ' new lead' . ($r['created'] === 1 ? '' : 's') . ' from Meta.' : 'No new leads.')
               : ($user['role'] === 'admin' ? 'Could not fully refresh: ' . $r['errors'][0] : 'Could not refresh from Meta right now.');
reply(['ok' => $ok, 'skipped' => false, 'created' => $r['created'], 'failed' => $r['failed'], 'ads' => $r['ads'], 'message' => $message]);