<?php
// Meta calls this address when someone submits a Lead Ad form.
//   GET  = Meta's one-time check that the address is ours (needs the verify token from private/config.php)
//   POST = a lead alert, signed by Meta with the app secret (anything unsigned is refused)
declare(strict_types=1);

require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/meta_lib.php';
header('Cache-Control: no-store');
@set_time_limit(60);

$method = $_SERVER['REQUEST_METHOD'] ?? '';

if ($method === 'GET') {
    // PHP turns the dots in "hub.mode" into underscores.
    $mode = (string)($_GET['hub_mode'] ?? '');
    $token = (string)($_GET['hub_verify_token'] ?? '');
    $expected = (string)config('meta_verify_token', '');
    if ($mode === 'subscribe' && $expected !== '' && hash_equals($expected, $token)) {
        header('Content-Type: text/plain; charset=UTF-8');
        echo (string)($_GET['hub_challenge'] ?? '');
        exit;
    }
    http_response_code(403);
    exit('Forbidden');
}

if ($method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

$raw = (string)file_get_contents('php://input');
if (!meta_verify_signature($raw, (string)($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? ''))) {
    if (meta_schema_ready()) {
        meta_log('warn', 'A webhook call was refused: bad or missing signature.');
    }
    http_response_code(403);
    exit('Bad signature');
}
if (!meta_schema_ready()) {
    http_response_code(500);   // Meta will retry later, once the database update has been run
    exit('Database not ready');
}

$payload = json_decode($raw, true);
if (!is_array($payload) || ($payload['object'] ?? '') !== 'page') {
    exit('ignored');
}
$handled = 0;
foreach ((array)($payload['entry'] ?? []) as $entry) {
    foreach ((array)($entry['changes'] ?? []) as $change) {
        if (($change['field'] ?? '') !== 'leadgen') {
            continue;
        }
        $value = (array)($change['value'] ?? []);
        if (empty($value['page_id']) && !empty($entry['id'])) {
            $value['page_id'] = $entry['id'];
        }
        $res = meta_handle_leadgen($value);
        $handled++;
        if (empty($res['ok'])) {
            meta_log('error', 'Webhook lead failed: ' . ($res['error'] ?? 'unknown'));
        }
    }
}
// Always answer 200 for a valid, signed call: anything that failed is queued and the catch-up job retries it.
echo 'ok ' . $handled;
