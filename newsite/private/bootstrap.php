<?php
// Shared code for the enquiry endpoint and the admin panel. Never served to visitors.
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');
mb_internal_encoding('UTF-8');

const PRIVATE_DIR = __DIR__;
// Same status list the old dashboard used, so imported records keep their exact status.
const ENQUIRY_STATUSES = ['New', 'Pending', 'Contacted', 'Reschedule the call', 'Closed', 'Rejected'];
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
    return $changes;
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

function send_mail(string $subject, string $body): bool
{
    $to = (string)config('notify_email', '');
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
    // a second copy on the same domain (/newsite/) gets its own cookie, so the two admins never share a sign-in
    session_name(site_path() === '/' ? 'msk_admin' : 'msk_admin_' . substr(md5(site_path()), 0, 8));
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => site_path() . 'admin/',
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
        header('Location: ' . site_url('/admin/login.php'));
        exit;
    }
    return $user;
}

function require_admin(): array
{
    return require_role('admin');
}

// admin: everything. staff: enquiries and careers. editor: website content only.
const ROLES = ['admin' => 'Admin', 'staff' => 'Staff', 'editor' => 'Website editor'];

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

/** Where each role lands after signing in. */
function home_for(array $user): string
{
    return $user['role'] === 'editor' ? '/admin/website.php' : '/admin/enquiries.php';
}

/** Where the website lives on its domain: '/' normally, '/newsite/' while it is tested in a subfolder. Found automatically; site_path in config.php overrides. */
function site_path(): string
{
    static $p = null;
    if ($p !== null) {
        return $p;
    }
    $path = config('site_path');                       // a setting wins; otherwise the web request tells us
    if ($path === null && PHP_SAPI !== 'cli') {
        // The running script's place inside the site (e.g. /admin/index.php), cut off the end of its web address
        // (/newsite/admin/index.php), leaves the folder the site is served from (/newsite/). Needs no setting.
        $root = realpath(dirname(PRIVATE_DIR));
        $file = realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $name = (string)($_SERVER['SCRIPT_NAME'] ?? '');
        if ($root && $file && str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
            $rel = str_replace('\\', '/', substr($file, strlen($root)));
            if (str_ends_with($name, $rel)) {
                $path = substr($name, 0, -strlen($rel));
            }
        }
    }
    $path = trim((string)($path ?? '/'), '/');
    return $p = $path === '' ? '/' : '/' . $path . '/';
}

/** A root path such as /admin/x.php, moved under site_path(). Full URLs and relative paths are left alone. */
function site_url(string $url): string
{
    return ($url !== '' && $url[0] === '/' && !str_starts_with($url, '//')) ? rtrim(site_path(), '/') . $url : $url;
}

/**
 * In a subfolder install, rewrites the root links the admin pages print (href="/admin/...", '/assets/img/...' in scripts)
 * so they stay inside the subfolder. HTML responses only; downloads pass through untouched.
 */
function site_path_filter(string $html): string
{
    foreach (headers_list() as $h) {
        if (stripos($h, 'Content-Type:') === 0 && stripos($h, 'text/html') === false) {
            return $html;
        }
    }
    $base = rtrim(site_path(), '/');
    $skip = preg_quote(ltrim($base, '/'), '~') . '/';                // links already inside the subfolder stay as they are
    return (string)preg_replace(['~((?:href|src|action)=["\'])/(?!/|' . $skip . ')~', '~(?<!\w)(["\'])/(admin|assets|api)/~'], ['$1' . $base . '/', '$1' . $base . '/$2/'], $html);
}
if (PHP_SAPI !== 'cli' && site_path() !== '/') {
    ob_start('site_path_filter');
}

function redirect(string $url): void
{
    header('Location: ' . site_url($url));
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
