<?php
// Page frame, small widgets and shared list logic for the admin panel.
declare(strict_types=1);

function admin_header(string $title, string $active, array $user): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    $nav = [];
    if (in_array($user['role'], ['admin', 'staff'], true)) {
        $nav['my-day'] = ['/admin/my-day.php', 'My day', ''];
        $nav['enquiries'] = ['/admin/enquiries.php', 'Enquiries', '&#128203;'];
        $nav['appointments'] = ['/admin/appointments.php', 'Appointments', ''];
        $nav['careers'] = ['/admin/careers.php', 'Careers', '&#128188;'];
    }
    if ($user['role'] === 'admin') {
        $nav['reports'] = ['/admin/reports.php', 'Reports', ''];
        $nav['meta'] = ['/admin/meta.php', 'Meta Ads', ''];
        $nav['import'] = ['/admin/import.php', 'Import enquiries', ''];
        $nav['users'] = ['/admin/users.php', 'Team logins', '&#128101;'];
        $nav['crm-settings'] = ['/admin/crm-settings.php', 'CRM settings', ''];
    }
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> | Meridian admin</title>
<link rel="icon" href="/favicon.ico">
<link rel="stylesheet" href="/admin/assets/admin.css?v=6">
</head>
<body>
<div class="shell">
  <aside class="side" id="side">
    <div class="brand"><img src="/admin/assets/logo.png" alt="Meridian School: Connecting the Mind and Heart" width="1214" height="404"></div>
    <nav>
      <?php foreach ($nav as $key => [$href, $label]): ?>
        <a href="<?= e($href) ?>" class="<?= $key === $active ? 'on' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <form method="post" action="/admin/logout.php" class="signout"><?= csrf_field() ?><button type="submit" class="linklike">Sign out</button></form>
  </aside>
  <div class="main">
    <header class="top">
      <button type="button" class="menu" onclick="document.getElementById('side').classList.toggle('open')" aria-label="Menu">&#9776;</button>
      <strong class="page-title">Dashboard</strong>
      <a class="who" href="/admin/account.php"><?= e($user['name']) ?> &middot; My account</a>
    </header>
    <main class="content">
<?php
    $f = take_flash();
    if ($f) {
        echo '<div class="flash ' . ($f[0] === 'ok' ? 'flash-ok' : 'flash-err') . '" role="status">' . e($f[1]) . '</div>';
    }
}

function admin_footer(): void
{
    ?>
    </main>
  </div>
</div>
</body>
</html>
<?php
}

function status_pill(string $status): string
{
    $cls = [
        'New' => 'p-new', 'Follow up' => 'p-pending', 'Appointment Scheduled' => 'p-visit', 'Campus Visited' => 'p-contacted', 'Admission Confirmed' => 'p-closed',
        'Scheduled' => 'p-visit', 'Completed' => 'p-closed', 'No-show' => 'p-rejected', 'Cancelled' => 'p-muted',
        'Pending' => 'p-pending', 'Contacted' => 'p-contacted', 'Reschedule the call' => 'p-visit',
        'Shortlisted' => 'p-visit', 'Interview Scheduled' => 'p-visit', 'Accepted' => 'p-closed', 'Closed' => 'p-muted', 'Rejected' => 'p-rejected',
    ][$status] ?? 'p-new';
    return '<span class="pill ' . $cls . '">' . e($status) . '</span>';
}

function query_string(array $override = []): string
{
    $q = array_merge($_GET, $override);
    foreach ($q as $k => $v) {
        if ($v === '' || $v === null) {
            unset($q[$k]);
        }
    }
    return http_build_query($q);
}

function admin_options(array $options, string $selected, string $blank = ''): string
{
    $html = $blank !== '' ? '<option value="">' . e($blank) . '</option>' : '';
    foreach ($options as $value => $label) {
        $value = is_int($value) ? $label : $value;
        $html .= '<option value="' . e($value) . '"' . ((string)$value === $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $html;
}

/**
 * Builds the WHERE part shared by the list pages and the CSV export.
 * Returns [sqlFragment, params].
 */
function list_filters(string $kind, bool $withStatus = true): array
{
    $where = [];
    $params = [];
    $q = trim((string)($_GET['q'] ?? ''));
    $status = (string)($_GET['status'] ?? '');
    $from = (string)($_GET['from'] ?? '');
    $to = (string)($_GET['to'] ?? '');

    if ($q !== '') {
        // "!" is the escape character, because a backslash means something else inside MySQL strings.
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
        $cols = $kind === 'enquiry'
            ? ['child_name', 'parent_name', 'phone', 'email', 'class_applying', 'message']
            : ['name', 'phone', 'email', 'position', 'qualification'];
        $parts = [];
        foreach ($cols as $c) {
            $parts[] = "$c LIKE ? ESCAPE '!'";
            $params[] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }
    if ($withStatus && $status !== '' && in_array($status, $kind === 'enquiry' ? ENQUIRY_STATUSES : CAREER_STATUSES, true)) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    if ($kind === 'enquiry') {
        $source = (string)($_GET['source'] ?? '');
        if ($source !== '' && isset(SOURCES[$source])) {
            $where[] = 'source = ?';
            $params[] = $source;
        }
        $campaign = (string)($_GET['campaign'] ?? '');
        if ($campaign !== '') {                     // these two filters need the Meta columns, which exist after the database update
            $where[] = 'campaign_name = ?';
            $params[] = $campaign;
        }
        $ad = (string)($_GET['ad'] ?? '');
        if (preg_match('/^[A-Za-z0-9_]{1,40}$/', $ad)) {
            $where[] = 'ad_id = ?';
            $params[] = $ad;
        }
        $who = (string)($_GET['assigned'] ?? '');
        if ($who === 'none') {
            $where[] = 'assigned_to IS NULL';
        } elseif ($who === 'me' || ctype_digit($who)) {
            $where[] = 'assigned_to = ?';
            $params[] = $who === 'me' ? (int)(current_user()['id'] ?? 0) : (int)$who;
        }
        $due = (string)($_GET['due'] ?? '');
        if ($due === 'overdue' || $due === 'today') {
            $where[] = 'next_follow_up ' . ($due === 'today' ? '= ?' : '< ?');
            $params[] = date('Y-m-d');
        } elseif ($due === 'none') {
            $where[] = "next_follow_up IS NULL AND status NOT IN ('Admission Confirmed', 'Closed', 'Rejected')";
        } elseif ($due === 'visit') {               // for checking old leads whose comments mention a visit
            $where[] = "status IN ('New', 'Follow up') AND id IN (SELECT entity_id FROM activity WHERE entity = 'enquiry' AND action IN ('note', 'update') AND detail LIKE '%visit%')";
        }
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 'created_at >= ?';
        $params[] = $from . ' 00:00:00';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 'created_at <= ?';
        $params[] = $to . ' 23:59:59';
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

function users_for_select(): array
{
    return db()->query('SELECT id, name FROM admin_users WHERE active = 1 ORDER BY name')->fetchAll();
}

// ------------------------------------------------------------------ Meta Ads screens
function meta_tabs(string $active): void
{
    $tabs = [
        'overview' => ['/admin/meta.php', 'Overview'],
        'ads'      => ['/admin/meta-ads.php', 'Ads'],
        'forms'    => ['/admin/meta-forms.php', 'Lead forms and field mapping'],
        'settings' => ['/admin/meta-settings.php', 'Settings'],
    ];
    echo '<div class="tabs">';
    foreach ($tabs as $key => [$href, $label]) {
        echo '<a href="' . e($href) . '" class="' . ($key === $active ? 'on' : '') . '">' . e($label) . '</a>';
    }
    echo '</div>';
}

/** Page frame for every Meta screen. Stops with a clear message if the database update has not been run. */
function meta_page(string $title, string $tab, array $user): void
{
    admin_header($title, 'meta', $user);
    meta_tabs($tab);
    if (!meta_schema_ready()) {
        echo '<div class="card"><h3 style="margin:0 0 8px">One quick step first</h3>'
            . '<p>The database needs a small update before the Meta Ads section can work. It only adds new tables and columns, and keeps all your existing enquiries.</p>'
            . '<a class="btn btn-red" href="/admin/db-update.php">Run the database update</a></div>';
        admin_footer();
        exit;
    }
}

function meta_status_label(string $effective): array
{
    $map = [
        'ACTIVE'          => ['Running', 'p-closed'],
        'PAUSED'          => ['Paused', 'p-pending'],
        'CAMPAIGN_PAUSED' => ['Paused (campaign)', 'p-pending'],
        'ADSET_PAUSED'    => ['Paused (ad set)', 'p-pending'],
        'PENDING_REVIEW'  => ['In review', 'p-visit'],
        'IN_PROCESS'      => ['In review', 'p-visit'],
        'DISAPPROVED'     => ['Rejected by Meta', 'p-rejected'],
        'WITH_ISSUES'     => ['Has issues', 'p-rejected'],
        'PREAPPROVED'     => ['Scheduled', 'p-new'],
        'PENDING_BILLING_INFO' => ['Billing needed', 'p-rejected'],
        'ARCHIVED'        => ['Archived', 'p-new'],
        'DELETED'         => ['Deleted', 'p-new'],
    ];
    return $map[$effective] ?? [$effective !== '' ? ucfirst(strtolower(str_replace('_', ' ', $effective))) : 'Unknown', 'p-new'];
}

function meta_status_pill(string $effective): string
{
    [$label, $cls] = meta_status_label($effective);
    return '<span class="pill ' . $cls . '">' . e($label) . '</span>';
}

function meta_ago(?string $dt): string
{
    if (!$dt) {
        return 'never';
    }
    $s = time() - (int)strtotime($dt);
    if ($s < 90) { return 'just now'; }
    if ($s < 5400) { return round($s / 60) . ' min ago'; }
    if ($s < 172800) { return round($s / 3600) . ' hours ago'; }
    return format_date($dt, true);
}
