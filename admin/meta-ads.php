<?php
// Every campaign and ad with its status, spend and leads.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/meta_lib.php';
$user = require_admin();

$days = in_array((int)($_GET['days'] ?? 30), [7, 14, 30], true) ? (int)($_GET['days'] ?? 30) : 30;
$show = in_array($_GET['show'] ?? 'running', ['running', 'paused', 'all'], true) ? (string)($_GET['show'] ?? 'running') : 'running';
$q = trim((string)($_GET['q'] ?? ''));
meta_page('Meta Ads: ads', 'ads', $user);

$pdo = db();
$since = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
$where = [];
$params = [$since];
if ($show === 'running') {
    $where[] = "a.effective_status = 'ACTIVE'";
} elseif ($show === 'paused') {
    $where[] = "a.effective_status IN ('PAUSED','CAMPAIGN_PAUSED','ADSET_PAUSED')";
}
if ($q !== '') {
    $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
    $where[] = "(a.name LIKE ? ESCAPE '!' OR a.adset_name LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!')";
    array_push($params, $like, $like, $like);
}
$sql = 'SELECT a.id, a.name, a.adset_name, a.effective_status, a.campaign_id, c.name AS campaign_name, c.effective_status AS campaign_status,'
     . ' COALESCE(SUM(i.spend), 0) AS spend, COALESCE(SUM(i.impressions), 0) AS impressions, COALESCE(SUM(i.clicks), 0) AS clicks, COALESCE(SUM(i.leads), 0) AS leads'
     . ' FROM meta_ads a LEFT JOIN meta_campaigns c ON c.id = a.campaign_id LEFT JOIN meta_insights i ON i.ad_id = a.id AND i.stat_date >= ?'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' GROUP BY a.id, a.name, a.adset_name, a.effective_status, a.campaign_id, c.name, c.effective_status ORDER BY spend DESC, a.name';
$st = $pdo->prepare($sql);
$st->execute($params);
$ads = $st->fetchAll();

$recv = [];
$rs = $pdo->prepare("SELECT ad_id, COUNT(*) AS n FROM enquiries WHERE source = 'meta' AND ad_id IS NOT NULL AND created_at >= ? GROUP BY ad_id");
$rs->execute([$since . ' 00:00:00']);
foreach ($rs->fetchAll() as $r) {
    $recv[(string)$r['ad_id']] = (int)$r['n'];
}

$camps = [];
foreach ($ads as $a) {
    $cid = (string)$a['campaign_id'];
    if (!isset($camps[$cid])) {
        $camps[$cid] = ['name' => $a['campaign_name'] ?: '(unknown campaign)', 'status' => (string)$a['campaign_status'], 'ads' => 0, 'running' => 0, 'spend' => 0.0, 'leads' => 0, 'recv' => 0];
    }
    $camps[$cid]['ads']++;
    $camps[$cid]['running'] += $a['effective_status'] === 'ACTIVE' ? 1 : 0;
    $camps[$cid]['spend'] += (float)$a['spend'];
    $camps[$cid]['leads'] += (int)$a['leads'];
    $camps[$cid]['recv'] += $recv[(string)$a['id']] ?? 0;
}
$totSpend = array_sum(array_column($ads, 'spend'));
$totRecv = 0;
foreach ($ads as $a) {
    $totRecv += $recv[(string)$a['id']] ?? 0;
}
?>
<div class="head">
  <div><h1>Ads</h1><p class="sub">Campaigns and ads from your Meta ad account, refreshed <?= e(meta_ago(meta_setting('last_sync_ads') ?: null)) ?></p></div>
</div>

<form class="filters" method="get">
  <input type="search" name="q" placeholder="Search campaign, ad set or ad" value="<?= e($q) ?>">
  <select name="show"><?php foreach (['running' => 'Running only', 'paused' => 'Paused only', 'all' => 'All ads'] as $k => $l): ?><option value="<?= $k ?>"<?= $k === $show ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <select name="days"><?php foreach ([7 => 'Last 7 days', 14 => 'Last 14 days', 30 => 'Last 30 days'] as $k => $l): ?><option value="<?= $k ?>"<?= $k === $days ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <button class="btn" type="submit">Apply</button>
</form>

<?php if (!$ads): ?>
  <div class="card empty">No ads to show. If you expected some, fetch them from Meta on the <a href="/admin/meta-settings.php">Settings</a> tab.</div>
<?php else: ?>
<h3 style="margin:6px 0 10px">Campaigns</h3>
<div class="table-wrap" style="margin-bottom:22px">
<table>
  <thead><tr><th>Campaign</th><th>Status</th><th class="num">Ads running</th><th class="num">Spend</th><th class="num">Leads received</th><th class="num">Cost per lead</th></tr></thead>
  <tbody>
  <?php foreach ($camps as $c): ?>
    <tr>
      <td><strong><?= e($c['name']) ?></strong></td>
      <td><?= meta_status_pill($c['status']) ?></td>
      <td class="num"><?= (int)$c['running'] ?> of <?= (int)$c['ads'] ?></td>
      <td class="num"><?= e(meta_money($c['spend'])) ?></td>
      <td class="num"><?= (int)$c['recv'] ?></td>
      <td class="num"><?= $c['recv'] > 0 ? e(meta_money($c['spend'] / $c['recv'])) : '-' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>

<h3 style="margin:6px 0 10px">Ads</h3>
<div class="table-wrap">
<table>
  <thead><tr><th>Ad</th><th>Campaign / ad set</th><th>Status</th><th class="num">Spend</th><th class="num">Clicks</th><th class="num">Leads received</th><th class="num">Meta says</th><th class="num">Cost per lead</th></tr></thead>
  <tbody>
  <?php foreach ($ads as $a): $r = $recv[(string)$a['id']] ?? 0; ?>
    <tr>
      <td><strong><?= e($a['name']) ?></strong></td>
      <td class="small"><?= e($a['campaign_name']) ?><br><?= e($a['adset_name']) ?></td>
      <td><?= meta_status_pill((string)$a['effective_status']) ?></td>
      <td class="num"><?= e(meta_money((float)$a['spend'])) ?></td>
      <td class="num"><?= number_format((int)$a['clicks']) ?></td>
      <td class="num"><?= $r > 0 ? '<a href="/admin/enquiries.php?source=meta&amp;ad=' . urlencode((string)$a['id']) . '">' . $r . '</a>' : '0' ?></td>
      <td class="num"><?= (int)$a['leads'] ?></td>
      <td class="num"><?= $r > 0 ? e(meta_money((float)$a['spend'] / $r)) : '-' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><td colspan="3">Total (<?= count($ads) ?> ads)</td><td class="num"><?= e(meta_money((float)$totSpend)) ?></td><td class="num"><?= number_format((int)array_sum(array_column($ads, 'clicks'))) ?></td><td class="num"><?= $totRecv ?></td><td class="num"><?= (int)array_sum(array_column($ads, 'leads')) ?></td><td class="num"><?= $totRecv > 0 ? e(meta_money((float)$totSpend / $totRecv)) : '-' ?></td></tr></tfoot>
</table>
</div>
<p class="small" style="margin-top:8px">"Leads received" counts leads that reached this dashboard. "Meta says" is the number Meta reports, which can differ slightly because Meta counts in its own time zone and may include leads that are still arriving.</p>
<?php endif;
admin_footer();
