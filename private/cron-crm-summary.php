<?php
// OPTIONAL morning email: each person's appointments and follow-ups for today (command line only, never from the web).
// Add in cPanel "Cron Jobs", once a day:   php /home/YOURUSER/public_html/private/cron-crm-summary.php
// To see the emails without sending them:   php cron-crm-summary.php preview
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/crm.php';

$preview = ($argv[1] ?? '') === 'preview';
if (!crm_ready()) {
    echo "Run the database update in the admin first.\n";
    exit(1);
}
if (crm_setting('summary_email') !== '1' && !$preview) {
    echo "The morning email is switched off in CRM settings.\n";
    exit(0);
}
$today = date('Y-m-d');
$link = rtrim((string)config('site_url', 'https://meridiankompally.com'), '/') . '/admin/my-day.php';
$line = static fn(array $r): string => '- ' . ($r['child_name'] ?: $r['parent_name']) . ($r['phone'] !== '' ? ', ' . $r['phone'] : '') . "\r\n";
$unassigned = (int)db()->query("SELECT COUNT(*) FROM enquiries WHERE status = 'New' AND assigned_to IS NULL")->fetchColumn();

foreach (db()->query("SELECT id, name, email FROM admin_users WHERE active = 1 AND role IN ('admin', 'staff')")->fetchAll() as $u) {
    $uid = (int)$u['id'];
    $body = '';
    $appts = crm_appointments($uid, $today . ' 00:00:00', $today . ' 23:59:59');
    if ($appts) {
        $body .= "Appointments today\r\n";
        foreach ($appts as $a) {
            $body .= date('g:i a', (int)strtotime($a['starts_at'])) . '  ' . $a['type'] . ': ' . ($a['child_name'] ?: $a['parent_name']) . ', ' . $a['phone'] . "\r\n";
        }
        $body .= "\r\n";
    }
    foreach (['today' => 'Follow-ups due today', 'overdue' => 'Overdue follow-ups'] as $when => $title) {
        $rows = crm_due_leads($uid, $when);
        if ($rows) {
            $body .= $title . ' (' . count($rows) . ")\r\n" . implode('', array_map($line, array_slice($rows, 0, 20))) . (count($rows) > 20 ? "...and more\r\n" : '') . "\r\n";
        }
    }
    if ($unassigned) {
        $body .= "New enquiries nobody has picked up: $unassigned\r\n\r\n";
    }
    if ($body === '') {
        continue;                                  // nothing to do today: no email
    }
    $body = 'Good morning ' . $u['name'] . ",\r\n\r\n" . $body . 'Open My day: ' . $link . "\r\n";
    if ($preview) {
        echo '=== ' . $u['email'] . "\n" . $body . "\n";
    } else {
        echo $u['email'] . ': ' . (send_mail('Your day at Meridian, ' . date('d M'), $body, $u['email']) ? 'sent' : 'FAILED') . "\n";
    }
}
