<?php
// Shared code for the enquiry endpoint and the admin panel. Never served to visitors.
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');
mb_internal_encoding('UTF-8');

const PRIVATE_DIR = __DIR__;
// The admissions pipeline, in order. The last two are for enquiries that end without an admission.
const ENQUIRY_STATUSES = ['New', 'Follow up', 'Appointment Scheduled', 'Campus Visited', 'Admission Confirmed', 'Closed', 'Rejected'];
// Statuses used before the CRM update, and what each one became.
const LEGACY_STATUSES = ['Pending' => 'Follow up', 'Contacted' => 'Follow up', 'Reschedule the call' => 'Follow up'];
const CAREER_STATUSES  = ['Pending', 'Contacted', 'Interview Scheduled', 'Accepted', 'Rejected'];
const SOURCES = [
    'landing'    => 'Landing page',
    'admissions' => 'Admissions page',
    'contact'    => 'Contact page',
    'home'       => 'Home page',
    'meta'       => 'Meta Ads',
    'imported'   => 'Imported (old system)',
];

// ---------------------------------------------------------------- config + database
function config(?string $key = null, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        // MSK_CONFIG lets automated tests use their own settings file, so they can never touch the real one.
        $file = (string)(getenv('MSK_CONFIG') ?: (PRIVATE_DIR . '/config.php'));
        // Swallow any stray output from the file (for example an invisible byte-order mark
        // added by some editors), because it would otherwise break the page headers.
        ob_start();
        $cfg = is_file($file) ? (require $file) : [];
        ob_end_clean();
        if (!is_array($cfg)) {
            $cfg = [];
        }
    }
    return $key === null ? $cfg : ($cfg[$key] ?? $default);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (config('db_driver', 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . config('sqlite_path', PRIVATE_DIR . '/data.sqlite'));
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = 'mysql:host=' . config('db_host', 'localhost') . ';dbname=' . config('db_name', '') . ';charset=utf8mb4';
        $pdo = new PDO($dsn, (string)config('db_user', ''), (string)config('db_pass', ''));
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

// Extra columns on the enquiries table (Meta Ads details and website campaign tags).
// They are added to an existing database by install_schema(), so upgrading never needs manual SQL.
const ENQUIRY_EXTRA_COLUMNS = [
    'external_id'   => 'VARCHAR(60) NULL',
    'campaign_id'   => 'VARCHAR(40) NULL',
    'campaign_name' => 'VARCHAR(190) NULL',
    'adset_name'    => 'VARCHAR(190) NULL',
    'ad_id'         => 'VARCHAR(40) NULL',
    'ad_name'       => 'VARCHAR(190) NULL',
    'form_name'     => 'VARCHAR(190) NULL',
    'utm_source'    => 'VARCHAR(100) NULL',
    'utm_medium'    => 'VARCHAR(100) NULL',
    'utm_campaign'  => 'VARCHAR(190) NULL',
    'utm_content'   => 'VARCHAR(190) NULL',
    'click_id'      => 'VARCHAR(190) NULL',
    'extra'         => 'TEXT NULL',
];

// Columns the CRM adds: [table => [column => definition]].
const CRM_COLUMNS = [
    'enquiries' => [
        'next_follow_up'   => 'DATE NULL',
        'lost_reason'      => 'VARCHAR(60) NULL',
        'first_contact_at' => 'DATETIME NULL',
    ],
    'activity' => [
        'status_from' => 'VARCHAR(30) NULL',
        'status_to'   => 'VARCHAR(30) NULL',
        'info'        => 'TEXT NULL',
    ],
];

function column_exists(PDO $pdo, string $table, string $column): bool
{
    if (config('db_driver', 'mysql') === 'sqlite') {
        foreach ($pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll() as $r) {
            if ($r['name'] === $column) {
                return true;
            }
        }
        return false;
    }
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $st->execute([$table, $column]);
    return (int)$st->fetchColumn() > 0;
}

function index_exists(PDO $pdo, string $table, string $index): bool
{
    if (config('db_driver', 'mysql') === 'sqlite') {
        foreach ($pdo->query('PRAGMA index_list(' . $table . ')')->fetchAll() as $r) {
            if ($r['name'] === $index) {
                return true;
            }
        }
        return false;
    }
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
    $st->execute([$table, $index]);
    return (int)$st->fetchColumn() > 0;
}

/**
 * Creates any missing tables, columns and indexes. Safe to run again at any time.
 * @return string[] what was changed (empty when everything was already up to date)
 */
function install_schema(PDO $pdo): array
{
    $changes = [];
    $file = PRIVATE_DIR . '/schema-' . (config('db_driver', 'mysql') === 'sqlite' ? 'sqlite' : 'mysql') . '.sql';
    $before = db_table_names($pdo);
    foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents($file)))) as $sql) {
        $pdo->exec($sql);
    }
    foreach (array_diff(db_table_names($pdo), $before) as $t) {
        $changes[] = 'Created table ' . $t;
    }
    foreach (ENQUIRY_EXTRA_COLUMNS as $col => $def) {
        if (!column_exists($pdo, 'enquiries', $col)) {
            $pdo->exec('ALTER TABLE enquiries ADD COLUMN ' . $col . ' ' . $def);
            $changes[] = 'Added column enquiries.' . $col;
        }
    }
    if (!index_exists($pdo, 'enquiries', 'idx_enq_external')) {
        $pdo->exec('CREATE UNIQUE INDEX idx_enq_external ON enquiries (external_id)');
        $changes[] = 'Added index idx_enq_external';
    }
    return array_merge($changes, install_crm($pdo));
}

/** CRM part of the database update: wider status column, new columns, then the old statuses are moved to the new list. */
function install_crm(PDO $pdo): array
{
    $changes = [];
    if (config('db_driver', 'mysql') !== 'sqlite') {
        // "Appointment Scheduled" is 21 letters and the old column held 20
        $len = (int)$pdo->query("SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'enquiries' AND COLUMN_NAME = 'status'")->fetchColumn();
        if ($len < 30) {
            $pdo->exec("ALTER TABLE enquiries MODIFY status VARCHAR(30) NOT NULL DEFAULT 'New'");
            $changes[] = 'Made room for the longer status names';
        }
    }
    foreach (CRM_COLUMNS as $table => $cols) {
        foreach ($cols as $col => $def) {
            if (!column_exists($pdo, $table, $col)) {
                $pdo->exec("ALTER TABLE $table ADD COLUMN $col $def");
                $changes[] = "Added column $table.$col";
            }
        }
    }
    foreach (['idx_enq_follow' => ['enquiries', 'next_follow_up'], 'idx_enq_assigned' => ['enquiries', 'assigned_to'], 'idx_appt_start' => ['appointments', 'starts_at'], 'idx_appt_enquiry' => ['appointments', 'enquiry_id']] as $ix => [$table, $col]) {
        if (!index_exists($pdo, $table, $ix)) {
            $pdo->exec("CREATE INDEX $ix ON $table ($col)");
        }
    }
    $pdo->beginTransaction();
    try {
        foreach (LEGACY_STATUSES as $old => $new) {
            // the old status is kept in each lead's history
            $pdo->prepare("INSERT INTO activity (entity, entity_id, action, status_from, status_to, info, created_at) SELECT 'enquiry', id, 'migrated', status, ?, 'Status list updated', ? FROM enquiries WHERE status = ?")
                ->execute([$new, now(), $old]);
            $st = $pdo->prepare('UPDATE enquiries SET status = ? WHERE status = ?');
            $st->execute([$new, $old]);
            if ($st->rowCount()) {
                $changes[] = $st->rowCount() . ' enquiries moved from "' . $old . '" to "' . $new . '"';
            }
        }
        crm_fill_first_contact($pdo);
        crm_put_setting($pdo, 'schema', '1');
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    return $changes;
}

/** Works out when staff first dealt with older leads, from their first comment or status change. */
function crm_fill_first_contact(PDO $pdo): void
{
    $pdo->exec("UPDATE enquiries SET first_contact_at = (SELECT MIN(a.created_at) FROM activity a WHERE a.entity = 'enquiry' AND a.entity_id = enquiries.id AND a.action IN ('note', 'status', 'update')) WHERE first_contact_at IS NULL");
}

function crm_put_setting(PDO $pdo, string $key, string $value): void
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM crm_settings WHERE k = ?');
    $st->execute([$key]);
    $pdo->prepare((int)$st->fetchColumn() ? 'UPDATE crm_settings SET v = ? WHERE k = ?' : 'INSERT INTO crm_settings (v, k) VALUES (?, ?)')->execute([$value, $key]);
}

/** True once the CRM database update has finished. */
function crm_ready(): bool
{
    static $ready = null;
    if ($ready === null) {
        try {
            $ready = db()->query("SELECT v FROM crm_settings WHERE k = 'schema'")->fetchColumn() === '1';
        } catch (Throwable $ex) {
            $ready = false;
        }
    }
    return $ready;
}

function db_table_names(PDO $pdo): array
{
    if (config('db_driver', 'mysql') === 'sqlite') {
        return array_column($pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(), 'name');
    }
    return array_column($pdo->query('SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(), 'name');
}

/** True when the database has the Meta Ads tables (the admin pages ask the user to run the update if not). */
function meta_schema_ready(): bool
{
    static $ready = null;
    if ($ready === null) {
        try {
            db()->query('SELECT k FROM meta_settings LIMIT 1');
            db()->query('SELECT external_id FROM enquiries LIMIT 1');
            $ready = true;
        } catch (Throwable $ex) {
            $ready = false;
        }
    }
    return $ready;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function log_activity(string $entity, int $id, ?int $userId, string $action, string $detail = '', ?string $author = null, ?string $at = null): void
{
    $st = db()->prepare('INSERT INTO activity (entity, entity_id, user_id, author, action, detail, created_at) VALUES (?,?,?,?,?,?,?)');
    $st->execute([$entity, $id, $userId, $author, $action, $detail, $at ?? now()]);
}

// ---------------------------------------------------------------- small helpers
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function client_hash(): string
{
    return hash('sha256', (string)config('secret', 'meridian') . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
}

function clean_text(string $value, int $max): string
{
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', $value) ?? '';
    return mb_substr(trim($value), 0, $max);
}

function clean_line(string $value, int $max): string
{
    return clean_text(preg_replace('/\s+/u', ' ', $value) ?? '', $max);
}

function csv_cell($value): string
{
    $v = (string)$value;
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;   // stops spreadsheet formula injection
}

function format_date(?string $dt, bool $withTime = false): string
{
    if (!$dt) {
        return '';
    }
    $t = strtotime($dt);
    return $t ? date($withTime ? 'd M Y, g:i a' : 'd M Y', $t) : '';
}

function send_mail(string $subject, string $body, ?string $to = null): bool
{
    $to = $to ?? (string)config('notify_email', '');
    if ($to === '') {
        return false;
    }
    $from = (string)config('from_email', 'no-reply@meridiankompally.com');
    $headers = "From: Meridian School Website <$from>\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    return @mail($to, $subject, $body, $headers, '-f' . $from);
}

// ---------------------------------------------------------------- sessions, CSRF, login
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('msk_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/admin/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    start_session();
    $sent = (string)($_POST['csrf'] ?? '');
    if ($sent === '' || !hash_equals((string)($_SESSION['csrf'] ?? ''), $sent)) {
        http_response_code(400);
        exit('Your session expired. Go back, refresh the page, and try again.');
    }
}

function current_user(): ?array
{
    start_session();
    if (empty($_SESSION['uid'])) {
        return null;
    }
    // Sign out after 8 hours without activity.
    if (time() - (int)($_SESSION['last'] ?? 0) > 8 * 3600) {
        $_SESSION = [];
        return null;
    }
    $st = db()->prepare('SELECT id, name, email, role, active FROM admin_users WHERE id = ?');
    $st->execute([(int)$_SESSION['uid']]);
    $user = $st->fetch();
    if (!$user || !(int)$user['active']) {
        $_SESSION = [];
        return null;
    }
    $_SESSION['last'] = time();
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: /admin/login.php');
        exit;
    }
    return $user;
}

function require_admin(): array
{
    return require_role('admin');
}

// admin: everything. staff: enquiries, appointments and careers.
const ROLES = ['admin' => 'Admin', 'staff' => 'Staff'];

/** Signed-in user whose role is one of $roles; anyone else gets a 403. */
function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('Your login does not have access to this page.');
    }
    return $user;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $message, string $type = 'ok'): void
{
    start_session();
    $_SESSION['flash'] = [$type, $message];
}

function take_flash(): ?array
{
    start_session();
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function password_problem(string $password): ?string
{
    if (mb_strlen($password) < 10) {
        return 'Use at least 10 characters for the password.';
    }
    return null;
}
