<?php
// CSV export of the current filters (opens in Excel).
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/crm.php';
require_role('admin', 'staff');

$type = (($_GET['type'] ?? '') === 'careers') ? 'careers' : 'enquiries';
[$where, $params] = list_filters($type === 'careers' ? 'career' : 'enquiry');

if ($type === 'careers') {
    $sql = 'SELECT * FROM career_applications' . $where . ' ORDER BY created_at DESC, id DESC';
    $head = ['ID', 'Date', 'Name', 'Email', 'Phone', 'Position', 'Qualification', 'Status', 'Cover note'];
} else {
    $sql = 'SELECT * FROM enquiries' . $where . ' ORDER BY created_at DESC, id DESC';
    $names = [];
    foreach (db()->query('SELECT id, name FROM admin_users')->fetchAll() as $u) {
        $names[(int)$u['id']] = $u['name'];
    }
    $head = ['ID', 'Date', 'Source', 'Parent', 'Relation', 'Phone', 'Email', 'Child', 'Child age', 'Class', 'Curriculum', 'Status', 'Assigned to', 'Message', 'Campaign', 'Ad set', 'Ad', 'Lead form', 'UTM source', 'UTM campaign', 'Next follow-up', 'Reason closed', 'Latest comment', 'Comment by', 'Comment date'];
}
$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();
$comments = $type === 'enquiries' ? crm_latest_comments(array_column($rows, 'id')) : [];

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="meridian-' . $type . '-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');
$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF");   // so Excel reads accents correctly
fputcsv($out, $head);
foreach ($rows as $r) {
    if ($type === 'careers') {
        $row = [$r['id'], $r['created_at'], $r['name'], $r['email'], $r['phone'], $r['position'], $r['qualification'], $r['status'], $r['cover_note']];
    } else {
        $c = $comments[(int)$r['id']] ?? [];
        $row = [$r['id'], $r['created_at'], SOURCES[$r['source']] ?? $r['source'], $r['parent_name'], $r['relation'], $r['phone'], $r['email'],
                $r['child_name'], $r['child_age'], $r['class_applying'], $r['curriculum'], $r['status'], $names[(int)$r['assigned_to']] ?? '', $r['message'],
                $r['campaign_name'] ?? '', $r['adset_name'] ?? '', $r['ad_name'] ?? '', $r['form_name'] ?? '', $r['utm_source'] ?? '', $r['utm_campaign'] ?? '',
                $r['next_follow_up'] ?? '', $r['lost_reason'] ?? '', $c['detail'] ?? '', $c['who'] ?? '', $c['created_at'] ?? ''];
    }
    fputcsv($out, array_map('csv_cell', $row));
}
fclose($out);
