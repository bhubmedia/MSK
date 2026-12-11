<?php
// One endpoint for every enquiry form on the site:
//   landing, admissions, contact, home  -> saved in the enquiries table
//   careers                             -> saved in career_applications (with CV)
// Saves to the database, emails the school, then sends the visitor to /thank-you/.
declare(strict_types=1);

require __DIR__ . '/../private/bootstrap.php';

define('THANKS_URL', site_path() . 'thank-you/');
const BACK_URLS = [
    'landing'    => '/lp/cbse-ib-kompally/#ppc-lead-form',
    'admissions' => '/admissions/',
    'contact'    => '/contact/',
    'home'       => '/',
    'careers'    => '/careers/',
];
const RELATIONS = ['Mother', 'Father', 'Guardian'];
const CLASSES = ['Pre-K', 'Nursery', 'EPY-1', 'EPY-2', 'PYP-1', 'PYP-2', 'PYP-3', 'PYP-4', 'PYP-5', 'Grade 6', 'Grade 7', 'Grade 8'];
const CURRICULA = ['CBSE', 'IB', 'Both / undecided'];
const POSITIONS = ['Math Teacher', 'Science Teacher', 'English Teacher', 'Social Studies Teacher', 'Physical Education Teacher',
    'Art Teacher', 'Music Teacher', 'Computer Science Teacher', 'Principal', 'Vice Principal', 'Administrative Staff',
    'Counselor', 'Librarian', 'Other'];

$formKey = (string)($_POST['form'] ?? '');

function wants_json(): bool
{
    return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch')
        || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);
}

function finish(bool $ok, string $message, int $status = 200): void
{
    global $formKey;
    if (wants_json()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode(['ok' => $ok, 'message' => $message, 'redirect' => THANKS_URL]);
    } else {
        header('Location: ' . ($ok ? THANKS_URL : site_url(BACK_URLS[$formKey] ?? '/')), true, 303);
    }
    exit;
}

function phone_digits(string $raw): string
{
    $d = preg_replace('/\D+/', '', $raw) ?? '';
    if (strlen($d) === 12 && strpos($d, '91') === 0) {
        $d = substr($d, 2);
    }
    if (strlen($d) === 11 && $d[0] === '0') {
        $d = substr($d, 1);
    }
    return $d;
}

function field(string $name, int $max, bool $multiline = false): string
{
    $v = (string)($_POST[$name] ?? '');
    return $multiline ? clean_text($v, $max) : clean_line($v, $max);
}

function fail(string $message): void
{
    finish(false, $message, 422);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Please use the form on the page.');
}
if (!isset(BACK_URLS[$formKey])) {
    finish(false, 'Unknown form.', 400);
}

// Honeypot: real visitors never see this field. Pretend success to bots.
if (!empty($_POST['website'])) {
    finish(true, 'Thank you!');
}

// Rate limit: one submission per visitor every 20 seconds.
$rateDir = PRIVATE_DIR . '/rate';
if (!is_dir($rateDir)) {
    @mkdir($rateDir, 0755, true);
}
$stamp = $rateDir . '/' . substr(client_hash(), 0, 24);
if (is_file($stamp) && (time() - (int)@filemtime($stamp)) < 20) {
    finish(false, 'Please wait a few seconds before sending again.', 429);
}
foreach ((array)@glob($rateDir . '/*') as $old) {
    if (is_file($old) && (time() - (int)@filemtime($old)) > 3600) {
        @unlink($old);
    }
}

$phone = phone_digits((string)($_POST['phone'] ?? ''));
if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
    fail('Please enter a valid 10-digit mobile number.');
}

$isCareer = ($formKey === 'careers');
$cv = null;   // [stored name, original name]

if ($isCareer) {
    $name = field('name', 120);
    $email = field('email', 190);
    $position = field('position', 80);
    $qualification = field('qualification', 160);
    $note = field('cover_note', 3000, true);
    if (mb_strlen($name) < 2)                          { fail('Please enter your name.'); }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))    { fail('Please enter a valid email address.'); }
    if (!in_array($position, POSITIONS, true))         { fail('Please choose a position.'); }

    $file = $_FILES['cv'] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        fail('Please attach your CV (PDF, DOC or DOCX, up to 5 MB).');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        fail('The CV is larger than 5 MB.');
    }
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $okMime = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/octet-stream', 'application/x-ole-storage'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    ];
    if (!isset($okMime[$ext]) || !in_array($mime, $okMime[$ext], true)) {
        fail('The CV must be a PDF, DOC or DOCX file.');
    }
    $cvDir = PRIVATE_DIR . '/uploads/cv';
    if (!is_dir($cvDir)) {
        @mkdir($cvDir, 0755, true);
    }
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $cvDir . '/' . $stored)) {
        finish(false, 'We could not save your CV. Please try again or email it to us.', 500);
    }
    $cv = [$stored, clean_line((string)$file['name'], 190)];
} else {
    $parent = field('parent_name', 120);
    $child = field('child_name', 120);
    $age = field('child_age', 30);
    $relation = field('relation', 30);
    $email = field('email', 190);
    $class = field('class_applying', 40);
    $curriculum = field('curriculum', 30);
    $message = field('message', 3000, true);

    if (mb_strlen($parent) < 2) { fail('Please enter the parent name.'); }
    if ($relation !== '' && !in_array($relation, RELATIONS, true)) { fail('Please choose a valid relation.'); }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { fail('Please enter a valid email address.'); }
    if ($class !== '' && !in_array($class, CLASSES, true)) { fail('Please choose a valid class.'); }
    if ($curriculum !== '' && !in_array($curriculum, CURRICULA, true)) { fail('Please choose a valid curriculum.'); }

    if ($formKey === 'landing') {
        if ($age === '' || $curriculum === '') { fail('Please fill in all the fields.'); }
    } else {
        if ($child === '' || $relation === '' || $email === '' || $class === '') { fail('Please fill in all the required fields.'); }
    }
}

@touch($stamp);

// ---- Save to the database (CSV file if the database is unavailable) ----
$id = 0;
$saved = false;
try {
    $pdo = db();
    $ts = now();
    if ($isCareer) {
        $st = $pdo->prepare('INSERT INTO career_applications (name, email, phone, position, qualification, cover_note, cv_file, cv_original, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        $st->execute([$name, $email, $phone, $position, $qualification, $note, $cv[0], $cv[1], 'Pending', $ts, $ts]);
        $id = (int)$pdo->lastInsertId();
        log_activity('career', $id, null, 'created', 'Application received from the careers page');
    } else {
        $base = [$formKey, $child ?: null, $age ?: null, $parent, $relation ?: null, $email ?: null, $phone, $class ?: null, $curriculum ?: null, $message ?: null, 'New', $ts, $ts];
        try {
            // with the campaign tags from the ad link (columns exist once the database update has been run)
            $st = $pdo->prepare('INSERT INTO enquiries (source, child_name, child_age, parent_name, relation, email, phone, class_applying, curriculum, message, status, created_at, updated_at, utm_source, utm_medium, utm_campaign, utm_content, click_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute(array_merge($base, [field('utm_source', 100) ?: null, field('utm_medium', 100) ?: null, field('utm_campaign', 190) ?: null, field('utm_content', 190) ?: null, field('click_id', 190) ?: null]));
        } catch (Throwable $first) {
            $st = $pdo->prepare('INSERT INTO enquiries (source, child_name, child_age, parent_name, relation, email, phone, class_applying, curriculum, message, status, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute($base);
        }
        $id = (int)$pdo->lastInsertId();
        log_activity('enquiry', $id, null, 'created', 'Enquiry received from the ' . strtolower(SOURCES[$formKey]));
    }
    $saved = true;
} catch (Throwable $ex) {
    $fh = @fopen(PRIVATE_DIR . '/leads-fallback.csv', 'ab');
    if ($fh && flock($fh, LOCK_EX)) {
        $row = $isCareer
            ? [now(), 'careers', csv_cell($name), $phone, csv_cell($email), $position, $cv[0], csv_cell($qualification)]
            : [now(), $formKey, csv_cell($parent), $phone, csv_cell($email), csv_cell($child), $class, csv_cell($message)];
        fputcsv($fh, $row);
        fflush($fh);
        flock($fh, LOCK_UN);
        $saved = true;
    }
    if ($fh) {
        fclose($fh);
    }
}

// ---- Email alert ----
$base = rtrim((string)config('site_url', 'https://meridiankompally.com'), '/');
if ($isCareer) {
    $subject = 'New job application - ' . $name . ' (' . $position . ')';
    $body = "New application from the careers page\r\n\r\nName          : $name\r\nEmail         : $email\r\nPhone         : $phone\r\nPosition      : $position\r\nQualification : $qualification\r\n\r\n$note\r\n"
        . ($id ? "\r\nOpen in the admin panel: $base/admin/career.php?id=$id\r\n" : '');
} else {
    $subject = 'New enquiry - ' . $parent . ' (' . SOURCES[$formKey] . ')';
    $body = "New enquiry from the " . strtolower(SOURCES[$formKey]) . "\r\n\r\n"
        . "Parent  : $parent\r\n" . ($relation ? "Relation: $relation\r\n" : '')
        . "Phone   : $phone\r\n" . ($email ? "Email   : $email\r\n" : '')
        . ($child ? "Child   : $child\r\n" : '') . ($age ? "Age     : $age\r\n" : '')
        . ($class ? "Class   : $class\r\n" : '') . ($curriculum ? "Curriculum: $curriculum\r\n" : '')
        . ($message ? "\r\nMessage:\r\n$message\r\n" : '')
        . ($id ? "\r\nOpen in the admin panel: $base/admin/enquiry.php?id=$id\r\n" : '');
}
$mailed = send_mail($subject, $body);

if ($saved || $mailed) {
    finish(true, 'Thank you! Our team will contact you shortly.');
}
finish(false, 'Sorry, we could not send your details. Please call +91 911 444 2345.', 500);
