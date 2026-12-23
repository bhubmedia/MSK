<?php
// Admin-only: how enquiries received in a period have progressed, by source, campaign and person.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/meta_lib.php';
require PRIVATE_DIR . '/crm.php';
require PRIVATE_DIR . '/crm_ui.php';
$user = require_admin();
crm_require('Reports', 'reports', $user);
$pdo = db();

$to = crm_date((string)($_GET['to'] ?? '')) ?? date('Y-m-d');
$from = crm_date((string)($_GET['from'] ?? '')) ?? date('Y-m-d', (int)strtotime('-89 days'));
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
$leads = crm_report_leads($from, $to);
$people = array_column($pdo->query('SELECT id, name FROM admin_users')->fetchAll(), 'name', 'id');

$group = static function (callable $key) use ($leads): array {
    $g = [];
    foreach ($leads as $l) {
        $k = $key($l);
        if ($k !== null) {
            $g[$k][] = $l;
        }
    }
    uasort($g, static fn($a, $b) => count($b) <=> count($a));
    return $g;
};
$contact = static function (array $ls): ?float {
    $h = [];
    foreach ($ls as $l) {
        if ($l['first_contact_at'] && $l['first_contact_at'] >= $l['created_at']) {
            $h[] = (strtotime($l['first_contact_at']) - strtotime($l['created_at'])) / 3600;
        }
    }
    return crm_median($h);
};
$hours = static fn(?float $h): string => $h === null ? '-' : ($h < 1 ? max(1, (int)round($h * 60)) . ' min' : ($h < 48 ? round($h, 1) . (round($h, 1) == 1 ? ' hour' : ' hours') : round($h / 24, 1) . ' days'));
$pct = static fn(int $n, int $of): string => $of ? round($n * 100 / $of) . '%' : '-';

/** One table: a row per group with how many leads reached each stage. */
$table = static function (string $first, array $groups) use ($contact, $hours, $pct): void {
    if (!$groups) {
        echo '<div class="card small section-box">Nothing to show for these dates.</div>';
        return;
    }
    echo '<div class="table-wrap section-box"><table><thead><tr><th>' . e($first) . '</th><th class="num">Enquiries</th>';
    foreach (array_slice(CRM_STAGES, 1) as $s) {
        echo '<th class="num">' . e($s) . '</th>';
    }
    echo '<th class="num">Time to first contact</th></tr></thead><tbody>';
    foreach ($groups as $name => $ls) {
        $n = crm_funnel($ls);
        echo '<tr><td><strong>' . e($name) . '</strong></td><td class="num">' . $n[0] . '</td>';
        foreach (array_slice($n, 1) as $c) {
            echo '<td class="num">' . $c . ' <span class="small">' . $pct($c, $n[0]) . '</span></td>';
        }
        echo '<td class="num">' . e($hours($contact($ls))) . '</td></tr>';
    }
    echo '</tbody></table></div>';
};

$lost = $group(static fn($l) => in_array($l['status'], CRM_LOST, true) ? ($l['lost_reason'] ?: 'No reason recorded') : null);
$lostTotal = array_sum(array_map('count', $lost));

// Meta Ads: spend per campaign in the same dates, matched to the leads it brought
$meta = [];
if (meta_schema_ready()) {
    $adCampaign = array_column($pdo->query('SELECT id, campaign_id FROM meta_ads')->fetchAll(), 'campaign_id', 'id');
    $names = array_column($pdo->query('SELECT id, name FROM meta_campaigns')->fetchAll(), 'name', 'id');
    $byName = array_flip(array_filter($names));
    $st = $pdo->prepare('SELECT a.campaign_id, SUM(i.spend) AS spend FROM meta_insights i JOIN meta_ads a ON a.id = i.ad_id WHERE i.stat_date >= ? AND i.stat_date <= ? GROUP BY a.campaign_id');
    $st->execute([$from, $to]);
    foreach ($st->fetchAll() as $r) {
        if ((float)$r['spend'] > 0) {
            $meta[(string)$r['campaign_id']] = ['name' => $names[$r['campaign_id']] ?? '(unknown campaign)', 'spend' => (float)$r['spend'], 'leads' => []];
        }
    }
    foreach ($leads as $l) {
        if ($l['source'] === 'meta') {
            $cid = (string)($l['campaign_id'] ?: ($adCampaign[$l['ad_id']] ?? ($byName[$l['campaign_name']] ?? '')));
            if (isset($meta[$cid])) {
                $meta[$cid]['leads'][] = $l;
            }
        }
    }
    uasort($meta, static fn($a, $b) => $b['spend'] <=> $a['spend']);
    $firstSpend = (string)$pdo->query('SELECT MIN(stat_date) FROM meta_insights')->fetchColumn();
}

admin_header('Reports', 'reports', $user);
?>
<div class="head"><div><h1>Reports</h1><p class="sub">Enquiries received from <?= e(format_date($from)) ?> to <?= e(format_date($to)) ?></p></div>
  <button type="button" class="btn no-print" onclick="window.print()">Print or save as PDF</button></div>
<form class="filters" method="get">
  <input type="date" name="from" value="<?= e($from) ?>" aria-label="From date"><input type="date" name="to" value="<?= e($to) ?>" aria-label="To date"><button class="btn" type="submit">Show</button>
  <?php foreach (['Last 30 days' => '-29 days', 'Last 90 days' => '-89 days', 'Last 12 months' => '-1 year'] as $l => $d): ?><a class="btn" href="?from=<?= date('Y-m-d', (int)strtotime($d)) ?>&amp;to=<?= date('Y-m-d') ?>"><?= $l ?></a><?php endforeach; ?>
</form>

<h2 class="section">Progress</h2>
<?php $table('All enquiries', $leads ? ['Total' => $leads] : []); ?>
<p class="small">Each number counts enquiries that reached that stage or a later one at any time, even if they were closed afterwards. Time to first contact is the middle value: half were contacted sooner, half later.</p>

<h2 class="section">By source</h2>
<?php $table('Source', $group(static fn($l) => SOURCES[$l['source']] ?? $l['source'])); ?>
<h2 class="section">By person</h2>
<?php $table('Assigned to', $group(static fn($l) => $l['assigned_to'] ? ($people[$l['assigned_to']] ?? 'Deleted login') : 'Unassigned')); ?>
<h2 class="section">By campaign</h2>
<?php $table('Campaign', $group(static fn($l) => $l['campaign_name'] ?: null)); ?>

<h2 class="section">Why enquiries were lost</h2>
<?php if (!$lost): ?><div class="card small section-box">No closed or rejected enquiries in these dates.</div><?php else: ?>
<div class="table-wrap section-box" style="max-width:560px"><table><thead><tr><th>Reason</th><th class="num">Enquiries</th><th class="num">Share</th></tr></thead><tbody>
<?php foreach ($lost as $why => $ls): ?><tr><td><?= e($why) ?></td><td class="num"><?= count($ls) ?></td><td class="num"><?= $pct(count($ls), $lostTotal) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?>

<h2 class="section">Meta Ads cost</h2>
<?php if (!$meta): ?><div class="card small section-box">No Meta Ads spend recorded for these dates.</div><?php else: ?>
<div class="table-wrap section-box"><table><thead><tr><th>Campaign</th><th class="num">Spend</th><th class="num">Leads</th><th class="num">Cost per lead</th><th class="num">Campus visits</th><th class="num">Cost per visit</th><th class="num">Admissions</th><th class="num">Cost per admission</th></tr></thead><tbody>
<?php foreach ($meta as $m): $n = crm_funnel($m['leads']); ?><tr><td><strong><?= e($m['name']) ?></strong></td><td class="num"><?= e(meta_money($m['spend'])) ?></td>
  <?php foreach ([$n[0], $n[3], $n[4]] as $c): ?><td class="num"><?= $c ?></td><td class="num"><?= $c ? e(meta_money($m['spend'] / $c)) : '-' ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
<p class="small">Spend is on record from <?= e(format_date($firstSpend)) ?>. For earlier dates the real cost was higher than shown.</p>
<?php endif;
admin_footer();
