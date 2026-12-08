<?php
// Connect the Meta account, fetch data on demand, and see what the background jobs are doing.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/meta_lib.php';
$user = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && meta_schema_ready()) {
    csrf_check();
    @set_time_limit(150);
    $do = (string)($_POST['do'] ?? '');
    try {
        if ($do === 'save') {
            $acct = trim((string)($_POST['ad_account_id'] ?? ''));
            meta_set('page_id', preg_replace('/\D+/', '', (string)($_POST['page_id'] ?? '')) ?? '');
            meta_set('ad_account_id', $acct === '' ? '' : ('act_' . preg_replace('/\D+/', '', $acct)));
            meta_set('notify_email', !empty($_POST['notify_email']) ? '1' : '0');
            $cur = strtoupper(preg_replace('/[^A-Za-z]/', '', (string)($_POST['currency'] ?? '')) ?? '');
            meta_set('currency', strlen($cur) === 3 ? $cur : 'INR');
            flash('Settings saved.');
        } elseif ($do === 'test') {
            $res = meta_check_connection();
            meta_set('last_check', json_encode(['at' => now(), 'res' => $res]));
            flash($res['token']['ok'] && $res['page']['ok'] && $res['account']['ok'] ? 'Connection test passed.' : 'The connection test found something to fix. See the checklist below.', $res['token']['ok'] && $res['page']['ok'] && $res['account']['ok'] ? 'ok' : 'err');
        } elseif ($do === 'subscribe') {
            $subscribed = meta_subscribe_page();
            flash($subscribed ? 'Your Page is now subscribed to lead alerts.' : 'Meta did not confirm the subscription.', $subscribed ? 'ok' : 'err');
        } elseif ($do === 'sync_forms') {
            flash('Found ' . meta_sync_forms() . ' lead forms.');
        } elseif ($do === 'sync_ads') {
            $r = meta_sync_ads();
            $n = meta_sync_insights(30);
            flash("Fetched {$r['campaigns']} campaigns and {$r['ads']} ads, plus $n days of spend figures.");
        } elseif ($do === 'backfill') {
            $d = (string)($_POST['range'] ?? '30');
            $since = $d === 'all' ? 0 : time() - (int)$d * 86400;
            meta_sync_forms();
            $r = meta_backfill_leads($since, false, 120);
            flash("Imported {$r['created']} leads ({$r['existing']} were already here" . ($r['failed'] ? ", {$r['failed']} failed: see the log below" : '') . ').');
        } elseif ($do === 'retry') {
            flash('Re-tried the waiting leads: ' . meta_retry_failed() . ' saved.');
        }
    } catch (Throwable $ex) {
        meta_log('error', ucfirst($do) . ' failed: ' . $ex->getMessage());
        flash('That did not work: ' . $ex->getMessage(), 'err');
    }
    redirect('/admin/meta-settings.php');
}

meta_page('Meta Ads: settings', 'settings', $user);
$pdo = db();
$base = rtrim((string)config('site_url', 'https://' . ($_SERVER['HTTP_HOST'] ?? 'meridiankompally.com')), '/');
$check = json_decode(meta_setting('last_check', ''), true) ?: null;
$log = $pdo->query('SELECT level, message, created_at FROM meta_log ORDER BY id DESC LIMIT 25')->fetchAll();
$waiting = (int)$pdo->query('SELECT COUNT(*) FROM meta_leads_raw WHERE enquiry_id IS NULL')->fetchColumn();
$yes = static function (bool $ok, string $txt): string { return '<span class="' . ($ok ? 'ok-dot' : 'bad-dot') . '"></span>' . e($txt); };
$steps = [
    'token'   => 'Access token',
    'permissions' => 'Token permissions',
    'page'    => 'Facebook Page',
    'account' => 'Ad account',
    'subscription' => 'Page lead alerts',
    'webhook' => 'Webhook secrets',
];
?>
<div class="head"><div><h1>Meta Ads settings</h1><p class="sub">Connect your Facebook Page and ad account</p></div>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="test"><button class="btn btn-red" type="submit">Test the connection</button></form></div>

<div class="grid2" style="margin-bottom:18px">
  <div class="card f">
    <h3 style="margin:0 0 12px">Your Meta accounts</h3>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="save">
      <div class="row"><label class="l" for="page_id">Facebook Page ID</label>
        <input id="page_id" name="page_id" inputmode="numeric" value="<?= e(meta_setting('page_id')) ?>" placeholder="for example 1234567890123456"></div>
      <div class="row"><label class="l" for="ad_account_id">Ad account ID</label>
        <input id="ad_account_id" name="ad_account_id" value="<?= e(meta_setting('ad_account_id')) ?>" placeholder="for example act_1234567890"></div>
      <div class="row"><label class="l" for="currency">Currency shown for spend</label>
        <input id="currency" name="currency" maxlength="3" value="<?= e(meta_setting('currency', 'INR')) ?>" style="width:100px"></div>
      <div class="row"><label><input type="checkbox" name="notify_email" value="1"<?= meta_setting('notify_email', '1') === '1' ? ' checked' : '' ?>> Email <?= e((string)config('notify_email', 'the school')) ?> for every new Meta lead</label></div>
      <button class="btn btn-red" type="submit">Save</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin:0 0 12px">Connection checklist</h3>
    <?php if ($check): ?>
      <div class="kv">
      <?php foreach ($steps as $k => $label): $r = $check['res'][$k] ?? ['ok' => false, 'text' => 'Not tested']; ?>
        <div class="small"><?= e($label) ?></div><div><?= $yes($r['ok'], $r['text']) ?></div>
      <?php endforeach; ?>
      </div>
      <p class="small" style="margin:12px 0 0">Tested <?= e(meta_ago($check['at'] ?? null)) ?>.</p>
    <?php else: ?>
      <p class="small" style="margin:0">Save your IDs, then press "Test the connection" to check each part.</p>
    <?php endif; ?>
    <form method="post" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="do" value="subscribe">
      <button class="btn" type="submit">Subscribe my Page to lead alerts</button></form>
    <hr style="border:0;border-top:1px solid var(--line);margin:14px 0">
    <div class="kv">
      <div class="small">Secrets in config.php</div><div><?= $yes(meta_token() !== '', 'Access token') ?><br><?= $yes((string)config('meta_app_secret', '') !== '', 'App secret') ?><br><?= $yes((string)config('meta_verify_token', '') !== '', 'Verify token') ?></div>
    </div>
  </div>
</div>

<div class="card" style="margin-bottom:18px">
  <h3 style="margin:0 0 12px">Fetch from Meta now</h3>
  <p class="small" style="margin:0 0 12px">New leads are fetched automatically each time someone signs in, and with the Refresh button on the Enquiries and Meta Ads pages. These buttons do the same thing on demand.</p>
  <div class="btns">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="sync_forms"><button class="btn" type="submit">Refresh lead forms</button></form>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="sync_ads"><button class="btn" type="submit">Refresh ads and spend</button></form>
    <form method="post" style="display:flex;gap:6px"><?= csrf_field() ?><input type="hidden" name="do" value="backfill">
      <select name="range"><option value="7">Last 7 days</option><option value="30" selected>Last 30 days</option><option value="90">Last 90 days</option><option value="all">Everything Meta still has</option></select>
      <button class="btn" type="submit">Import leads from Meta</button></form>
    <?php if ($waiting > 0): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="retry"><button class="btn btn-danger" type="submit"><?= $waiting ?> lead(s) waiting: try again</button></form><?php endif; ?>
  </div>
  <p class="small" style="margin:12px 0 0">Last refreshed: forms <?= e(meta_ago(meta_setting('last_sync_forms') ?: null)) ?>, ads <?= e(meta_ago(meta_setting('last_sync_ads') ?: null)) ?>, spend <?= e(meta_ago(meta_setting('last_sync_insights') ?: null)) ?>, lead catch-up <?= e(meta_ago(meta_setting('last_sync_leads') ?: null)) ?>.
  "Import leads" brings in leads that exist on Meta but not here (without sending email alerts). Importing twice never creates duplicates.</p>
</div>

<div class="card" style="margin-bottom:18px">
  <h3 style="margin:0 0 12px">Set up on Meta and on the server</h3>
  <ol style="line-height:1.9;margin:0;padding-left:20px">
    <li>In <code>private/config.php</code> add <code>meta_access_token</code>, <code>meta_app_secret</code> and <code>meta_verify_token</code> (see <code>config.sample.php</code>).</li>
    <li>In the Meta app, under Webhooks, choose the <strong>Page</strong> object and subscribe to <strong>leadgen</strong>. Use this callback URL and your verify token:<br><code><?= e($base) ?>/api/meta-webhook.php</code></li>
    <li>Press <strong>Subscribe my Page to lead alerts</strong> above, so Meta starts sending this site the Page's new leads.</li>
    <li>That is all. No scheduled jobs are needed: new leads are fetched each time someone signs in, and the <strong>Refresh</strong> button on the Enquiries page fetches them on demand.</li>
    <li>Press "Test the connection" above, then send a test lead from Meta's Lead Ads Testing tool and watch it appear in Enquiries.</li>
  </ol>
</div>

<h3 style="margin:0 0 10px">Recent activity and errors</h3>
<div class="table-wrap">
<?php if (!$log): ?><div class="empty">Nothing to report yet.</div><?php else: ?>
<table><thead><tr><th>When</th><th>Level</th><th>What happened</th></tr></thead><tbody>
<?php foreach ($log as $l): ?><tr><td class="small" style="white-space:nowrap"><?= e(format_date($l['created_at'], true)) ?></td><td><?= $l['level'] === 'error' ? '<span class="pill p-rejected">error</span>' : '<span class="pill p-pending">' . e($l['level']) . '</span>' ?></td><td><?= e($l['message']) ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php endif; ?>
</div>
<?php admin_footer();
