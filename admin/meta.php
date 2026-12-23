<?php
// Meta Ads overview: what is running, what it costs, and the leads it brought in.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/meta_lib.php';
$user = require_admin();

$days = in_array((int)($_GET['days'] ?? 7), [7, 14, 30], true) ? (int)($_GET['days'] ?? 7) : 7;
meta_page('Meta Ads', 'overview', $user);

$pdo = db();
$s = meta_stats($days);
$configured = meta_token() !== '';
$haveIds = meta_setting('page_id') !== '' && meta_ad_account() !== '';
$neverSynced = meta_setting('last_sync_ads') === '';
$recent = $pdo->query("SELECT id, parent_name, child_name, phone, campaign_name, ad_name, form_name, created_at, status FROM enquiries WHERE source = 'meta' ORDER BY created_at DESC, id DESC LIMIT 10")->fetchAll();
?>
<div class="head">
  <div><h1>Meta Ads</h1><p class="sub">Facebook and Instagram lead ads: what is running and the leads they bring in</p></div>
  <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
  <?php meta_refresh_widget(true); ?>
  <form method="get" class="filters" style="margin:0">
    <select name="days" onchange="this.form.submit()">
      <?php foreach ([7 => 'Last 7 days', 14 => 'Last 14 days', 30 => 'Last 30 days'] as $d => $l): ?><option value="<?= $d ?>"<?= $d === $days ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
  </form>
  </div>
</div>

<?php if (!$configured || !$haveIds): ?>
  <div class="card" style="margin-bottom:16px">
    <h3 style="margin:0 0 6px">Finish connecting Meta</h3>
    <p style="margin:0 0 10px">
      <?= !$configured ? 'The Meta access token is not in <code>private/config.php</code> yet. ' : '' ?>
      <?= !$haveIds ? 'The Facebook Page ID and Ad Account ID are not saved yet. ' : '' ?>
      The Settings tab lists exactly what to do.
    </p>
    <a class="btn btn-red" href="/admin/meta-settings.php">Open settings</a>
  </div>
<?php elseif ($neverSynced): ?>
  <div class="card" style="margin-bottom:16px">
    <p style="margin:0 0 10px">Connected, but nothing has been fetched from Meta yet.</p>
    <a class="btn btn-red" href="/admin/meta-settings.php">Fetch your ads now</a>
  </div>
<?php endif; ?>

<div class="cards">
  <div class="metric"><span>Ads running now</span><b><?= $s['ads_running'] ?></b></div>
  <div class="metric"><span>Campaigns running</span><b><?= $s['campaigns_running'] ?> <small style="font-size:13px;color:var(--muted)">of <?= $s['campaigns_total'] ?></small></b></div>
  <div class="metric"><span>Ad sets running</span><b><?= $s['adsets_running'] ?></b></div>
  <div class="metric"><span>Ads paused</span><b><?= $s['ads_paused'] ?></b></div>
</div>
<div class="cards">
  <div class="metric"><span>Spend (<?= $days ?> days)</span><b><?= e(meta_money($s['spend'])) ?></b></div>
  <div class="metric"><span>Leads received</span><b><?= $s['leads_received'] ?></b></div>
  <div class="metric"><span>Cost per lead</span><b><?= $s['cpl'] === null ? '-' : e(meta_money($s['cpl'])) ?></b></div>
  <div class="metric"><span>Clicks / impressions</span><b style="font-size:17px"><?= number_format($s['clicks']) ?> / <?= number_format($s['impressions']) ?></b></div>
</div>
<p class="small">"Leads received" counts the leads that reached this dashboard. Meta reports <?= (int)$s['leads_meta'] ?> in the same period.
  Ads and spend last refreshed <?= e(meta_ago(meta_setting('last_sync_ads') ?: null)) ?>.</p>

<h3 style="margin:22px 0 10px">Latest leads from Meta</h3>
<div class="table-wrap">
<?php if (!$recent): ?>
  <div class="empty">No Meta leads yet. Once the connection is live they appear here the moment someone submits a lead form.</div>
<?php else: ?>
<table>
  <thead><tr><th>Name</th><th>Phone</th><th>Campaign</th><th>Ad</th><th>Status</th><th>Received</th></tr></thead>
  <tbody>
  <?php foreach ($recent as $r): ?>
    <tr>
      <td><a class="rowlink" href="/admin/enquiry.php?id=<?= (int)$r['id'] ?>"><?= e($r['child_name'] ?: $r['parent_name']) ?></a></td>
      <td><?= e($r['phone']) ?></td>
      <td><?= e($r['campaign_name']) ?></td>
      <td class="small"><?= e($r['ad_name']) ?></td>
      <td><?= status_pill($r['status']) ?></td>
      <td class="small"><?= e(format_date($r['created_at'], true)) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div>
<p style="margin-top:10px"><a class="btn" href="/admin/enquiries.php?source=meta">See all Meta leads</a></p>
<?php admin_footer();
