<?php
// Meta (Facebook / Instagram) Lead Ads integration.
//   - receives leads (webhook) and imports missed ones (catch-up job)
//   - maps each form question onto an enquiry field using rules saved in the admin panel
//   - keeps a local copy of campaigns, ads and daily spend so the dashboard stays fast
// Secrets (access token, app secret, verify token) live only in private/config.php.
declare(strict_types=1);

const META_TARGETS = [
    'parent_name'    => 'Parent name',
    'child_name'     => 'Child name',
    'child_age'      => 'Child age',
    'relation'       => 'Parent relation',
    'email'          => 'Email',
    'phone'          => 'Phone',
    'class_applying' => 'Class',
    'curriculum'     => 'Curriculum',
    'message'        => 'Message (shown as a note)',
    'ignore'         => 'Do not save',
];
const META_TRANSFORMS = [
    'none'  => 'As typed',
    'phone' => 'Phone number (10 digits)',
    'title' => 'Capitalise names',
    'lower' => 'lowercase',
    'upper' => 'UPPERCASE',
];
const META_LEAD_FIELDS = 'id,created_time,ad_id,ad_name,adset_id,adset_name,campaign_id,campaign_name,form_id,is_organic,platform,field_data';

class MetaException extends RuntimeException
{
    public $metaCode = 0;
}

// ------------------------------------------------------------------------------ small helpers
function db_upsert(PDO $pdo, string $table, array $key, array $data): void
{
    $where = implode(' AND ', array_map(static function ($c) { return $c . ' = ?'; }, array_keys($key)));
    $st = $pdo->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE ' . $where);
    $st->execute(array_values($key));
    if ((int)$st->fetchColumn() > 0) {
        if ($data) {
            $sets = implode(', ', array_map(static function ($c) { return $c . ' = ?'; }, array_keys($data)));
            $pdo->prepare('UPDATE ' . $table . ' SET ' . $sets . ' WHERE ' . $where)->execute(array_merge(array_values($data), array_values($key)));
        }
        return;
    }
    $all = array_merge($key, $data);
    $pdo->prepare('INSERT INTO ' . $table . ' (' . implode(', ', array_keys($all)) . ') VALUES (' . implode(', ', array_fill(0, count($all), '?')) . ')')
        ->execute(array_values($all));
}

function meta_setting(string $k, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT k, v FROM meta_settings')->fetchAll() as $r) {
                $cache[$r['k']] = (string)$r['v'];
            }
        } catch (Throwable $ex) {
            // tables not created yet
        }
    }
    return $cache[$k] ?? $default;
}

function meta_set(string $k, string $v): void
{
    db_upsert(db(), 'meta_settings', ['k' => $k], ['v' => $v]);
}

function meta_log(string $level, string $message): void
{
    try {
        db()->prepare('INSERT INTO meta_log (level, message, created_at) VALUES (?,?,?)')->execute([$level, mb_substr($message, 0, 2000), now()]);
        // keep the log short
        if (random_int(1, 50) === 1) {
            db()->prepare('DELETE FROM meta_log WHERE created_at < ?')->execute([date('Y-m-d H:i:s', time() - 30 * 86400)]);
        }
    } catch (Throwable $ex) {
        // logging must never break the caller
    }
}

function meta_ad_account(): string
{
    $id = trim(meta_setting('ad_account_id'));
    if ($id === '') {
        return '';
    }
    return strpos($id, 'act_') === 0 ? $id : 'act_' . preg_replace('/\D+/', '', $id);
}

function meta_to_ist(string $iso): string
{
    try {
        $d = new DateTimeImmutable($iso);
        return $d->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('Y-m-d H:i:s');
    } catch (Throwable $ex) {
        return now();
    }
}

function meta_normalize_phone(string $raw): string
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

// ------------------------------------------------------------------------------ Graph API client
function meta_token(): string
{
    return (string)config('meta_access_token', '');
}

function meta_api_base(): string
{
    return rtrim((string)config('meta_graph_base', 'https://graph.facebook.com'), '/') . '/' . trim((string)config('meta_api_version', 'v23.0'), '/');
}

/** @return array{0: int, 1: string} HTTP status and body */
function meta_http(string $url, string $method = 'GET', array $post = []): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ];
        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = http_build_query($post);
        }
        curl_setopt_array($ch, $opts);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new MetaException('Could not reach Meta: ' . $err);
        }
        return [$status, (string)$body];
    }
    $http = ['method' => $method, 'timeout' => 30, 'ignore_errors' => true, 'header' => "Accept: application/json\r\n"];
    if ($method === 'POST') {
        $http['header'] .= "Content-Type: application/x-www-form-urlencoded\r\n";
        $http['content'] = http_build_query($post);
    }
    $body = @file_get_contents($url, false, stream_context_create(['http' => $http]));
    if ($body === false) {
        throw new MetaException('Could not reach Meta (curl is not available and the fallback failed).');
    }
    $status = 0;
    foreach ((array)($http_response_header ?? []) as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) {
            $status = (int)$m[1];
        }
    }
    return [$status, $body];
}

function meta_decode(int $status, string $body): array
{
    $j = json_decode(ltrim($body, "\xEF\xBB\xBF"), true);       // tolerate an invisible byte-order mark
    if (!is_array($j)) {
        throw new MetaException('Meta sent an unreadable reply (HTTP ' . $status . ').');
    }
    if (isset($j['error'])) {
        $e = new MetaException((string)($j['error']['message'] ?? 'Meta returned an error') . ' (code ' . (int)($j['error']['code'] ?? 0) . ')');
        $e->metaCode = (int)($j['error']['code'] ?? 0);
        throw $e;
    }
    return $j;
}

function meta_call(string $method, string $path, array $params = [], ?string $token = null): array
{
    $token = $token ?? meta_token();
    if ($token === '') {
        throw new MetaException('The Meta access token is not set in private/config.php.');
    }
    $params['access_token'] = $token;
    $secret = (string)config('meta_app_secret', '');
    if ($secret !== '') {
        $params['appsecret_proof'] = hash_hmac('sha256', $token, $secret);
    }
    $url = meta_api_base() . '/' . ltrim($path, '/');
    if ($method === 'POST') {
        [$status, $body] = meta_http($url, 'POST', $params);
    } else {
        [$status, $body] = meta_http($url . '?' . http_build_query($params));
    }
    return meta_decode($status, $body);
}

function meta_get(string $path, array $params = [], ?string $token = null): array
{
    return meta_call('GET', $path, $params, $token);
}

/** Follows Meta's paging links (only to the same host) and returns all rows. */
function meta_get_all(string $path, array $params = [], int $maxPages = 30, ?string $token = null): array
{
    $rows = [];
    $res = meta_get($path, $params, $token);
    $host = (string)parse_url(meta_api_base(), PHP_URL_HOST);
    for ($i = 0; $i < $maxPages; $i++) {
        foreach ((array)($res['data'] ?? []) as $row) {
            $rows[] = $row;
        }
        $next = $res['paging']['next'] ?? '';
        if ($next === '' || (string)parse_url($next, PHP_URL_HOST) !== $host) {
            break;
        }
        [$status, $body] = meta_http($next);
        $res = meta_decode($status, $body);
    }
    return $rows;
}

function meta_verify_signature(string $raw, string $header): bool
{
    $secret = (string)config('meta_app_secret', '');
    if ($secret === '' || strpos($header, 'sha256=') !== 0) {
        return false;
    }
    return hash_equals('sha256=' . hash_hmac('sha256', $raw, $secret), $header);
}

// ------------------------------------------------------------------------------ field mapping
function meta_norm_key(string $s): string
{
    return preg_replace('/[^a-z0-9]+/', '', strtolower($s)) ?? '';
}

/** Best-guess rules for a form's questions (the admin can change them). */
function meta_default_rules(array $questions): array
{
    $rules = [];
    foreach ($questions as $q) {
        $key = (string)($q['key'] ?? '');
        if ($key === '') {
            continue;
        }
        $n = meta_norm_key($key . ' ' . ($q['label'] ?? ''));
        $k = meta_norm_key($key);
        $target = 'message';
        $tf = 'none';
        if (in_array($k, ['fullname', 'name', 'firstname', 'lastname', 'parentname', 'parentsname', 'guardianname', 'yourname'], true)) {
            $target = 'parent_name';
            $tf = 'title';
        } elseif (preg_match('/(child|student|ward|kid)/', $k) && strpos($k, 'name') !== false) {
            $target = 'child_name';
            $tf = 'title';
        } elseif (in_array($k, ['phonenumber', 'phone', 'mobile', 'mobilenumber', 'contactnumber', 'whatsappnumber', 'whatsapp'], true)) {
            $target = 'phone';
            $tf = 'phone';
        } elseif (strpos($k, 'email') !== false) {
            $target = 'email';
        } elseif (preg_match('/(class|grade|standard)/', $n)) {
            $target = 'class_applying';
        } elseif (preg_match('/(curriculum|board)/', $n)) {
            $target = 'curriculum';
        } elseif (preg_match('/(relation)/', $n)) {
            $target = 'relation';
        } elseif ($k === 'age' || preg_match('/(childage|studentage|ageofchild|ageofstudent)/', $k)) {
            $target = 'child_age';
        }
        $rules[] = ['q' => $key, 'label' => (string)($q['label'] ?? $key), 'target' => $target, 'transform' => $tf, 'map' => []];
    }
    return $rules;
}

function meta_apply_transform(string $v, string $tf): string
{
    switch ($tf) {
        case 'phone':
            return meta_normalize_phone($v);
        case 'title':
            return mb_convert_case(mb_strtolower($v), MB_CASE_TITLE);
        case 'lower':
            return mb_strtolower($v);
        case 'upper':
            return mb_strtoupper($v);
    }
    return $v;
}

/**
 * Turns a lead's answers into enquiry fields.
 * @param array $fieldData  [{name, values[]}] as Meta sends it
 * @param array $rules      rules saved for the form (or the defaults)
 * @param array $labels     question key => label (for the note lines)
 * @return array{fields: array, message: string, answers: array}
 */
function meta_apply_mapping(array $fieldData, array $rules, array $labels = []): array
{
    $answers = [];
    foreach ($fieldData as $f) {
        $name = (string)($f['name'] ?? '');
        if ($name === '') {
            continue;
        }
        $answers[$name] = trim(implode(', ', array_map('strval', (array)($f['values'] ?? []))));
    }
    $fields = [];
    $lines = [];
    $used = [];
    foreach ($rules as $r) {
        $q = (string)($r['q'] ?? '');
        $used[$q] = true;
        $val = $answers[$q] ?? '';
        if ($val === '') {
            continue;
        }
        foreach ((array)($r['map'] ?? []) as $from => $to) {            // "Meta answer" -> "our value"
            if (mb_strtolower(trim((string)$from)) === mb_strtolower($val)) {
                $val = (string)$to;
                break;
            }
        }
        $val = meta_apply_transform($val, (string)($r['transform'] ?? 'none'));
        $target = (string)($r['target'] ?? 'message');
        if ($val === '' || $target === 'ignore') {
            continue;
        }
        $label = (string)($r['label'] ?? ($labels[$q] ?? $q));
        if ($target === 'message') {
            $lines[] = $label . ': ' . $val;
        } elseif (in_array($target, ['parent_name', 'child_name'], true) && isset($fields[$target])) {
            $fields[$target] .= ' ' . $val;                                // first name + last name
        } elseif (!isset($fields[$target])) {
            $fields[$target] = $val;
        }
    }
    foreach ($answers as $q => $val) {                                      // answers to questions we have no rule for
        if (!isset($used[$q]) && $val !== '') {
            $lines[] = ($labels[$q] ?? $q) . ': ' . $val;
        }
    }
    return ['fields' => $fields, 'message' => implode("\n", $lines), 'answers' => $answers];
}

function meta_form_row(string $formId): ?array
{
    if ($formId === '') {
        return null;
    }
    $st = db()->prepare('SELECT * FROM meta_forms WHERE form_id = ?');
    $st->execute([$formId]);
    $row = $st->fetch();
    return $row ?: null;
}

/** The rules to use for a form: the saved ones, else guesses from its questions or from the lead itself. */
function meta_rules_for(?array $form, array $fieldData): array
{
    if ($form && !empty($form['mapping'])) {
        $m = json_decode((string)$form['mapping'], true);
        if (is_array($m) && !empty($m['rules'])) {
            return $m['rules'];
        }
    }
    $questions = $form ? (json_decode((string)($form['questions'] ?? ''), true) ?: []) : [];
    if (!$questions) {
        foreach ($fieldData as $f) {
            $questions[] = ['key' => (string)($f['name'] ?? ''), 'label' => (string)($f['name'] ?? '')];
        }
    }
    return meta_default_rules($questions);
}

function meta_form_defaults(?array $form): array
{
    $d = ($form && !empty($form['form_defaults'])) ? json_decode((string)$form['form_defaults'], true) : [];
    $d = is_array($d) ? $d : [];
    return [
        'status'      => in_array($d['status'] ?? '', ENQUIRY_STATUSES, true) ? $d['status'] : (LEGACY_STATUSES[$d['status'] ?? ''] ?? 'New'),
        'assigned_to' => (int)($d['assigned_to'] ?? 0),
    ];
}

function meta_question_labels(?array $form): array
{
    $labels = [];
    foreach ($form ? (json_decode((string)($form['questions'] ?? ''), true) ?: []) : [] as $q) {
        if (!empty($q['key'])) {
            $labels[(string)$q['key']] = (string)($q['label'] ?? $q['key']);
        }
    }
    return $labels;
}

// ------------------------------------------------------------------------------ leads
function meta_fetch_lead(string $leadgenId, string $pageId = ''): array
{
    return meta_get($leadgenId, ['fields' => META_LEAD_FIELDS], meta_data_token($pageId));
}

/** Looks up one form on Meta and stores it (used when a lead arrives from a form we have not seen yet). */
function meta_fetch_form(string $formId): ?array
{
    try {
        $f = meta_get($formId, ['fields' => 'id,name,status,questions'], meta_data_token());
    } catch (Throwable $ex) {
        meta_log('warn', 'Could not look up form ' . $formId . ': ' . $ex->getMessage());
        return null;
    }
    $questions = [];
    foreach ((array)($f['questions'] ?? []) as $q) {
        $questions[] = ['key' => (string)($q['key'] ?? ''), 'label' => (string)($q['label'] ?? ($q['key'] ?? '')), 'type' => (string)($q['type'] ?? '')];
    }
    db_upsert(db(), 'meta_forms', ['form_id' => $formId], [
        'page_id' => trim(meta_setting('page_id')) ?: null, 'name' => (string)($f['name'] ?? ''), 'status' => (string)($f['status'] ?? ''),
        'questions' => json_encode($questions, JSON_UNESCAPED_UNICODE), 'updated_at' => now(),
    ]);
    return meta_form_row($formId);
}

/**
 * Saves one lead as an enquiry. Safe to call again for the same lead (it is skipped).
 * @param array $lead  as returned by Graph (id, created_time, field_data, ad_id, ...)
 * @return array{enquiry_id: int, created: bool}
 */
function meta_process_lead(array $lead, bool $notify = true): array
{
    $pdo = db();
    $leadgen = (string)($lead['id'] ?? '');
    if ($leadgen === '') {
        throw new MetaException('The lead has no id.');
    }
    $st = $pdo->prepare('SELECT id FROM enquiries WHERE external_id = ?');
    $st->execute([$leadgen]);
    $existing = $st->fetchColumn();
    if ($existing) {
        return ['enquiry_id' => (int)$existing, 'created' => false];
    }

    $fieldData = (array)($lead['field_data'] ?? []);
    $form = meta_form_row((string)($lead['form_id'] ?? ''));
    if (!$form && !empty($lead['form_id'])) {
        $form = meta_fetch_form((string)$lead['form_id']);      // first lead from a new form: learn its name and questions
    }
    $map = meta_apply_mapping($fieldData, meta_rules_for($form, $fieldData), meta_question_labels($form));
    $f = $map['fields'];
    $defaults = meta_form_defaults($form);

    $parent = clean_line((string)($f['parent_name'] ?? ''), 120);
    $child = clean_line((string)($f['child_name'] ?? ''), 120);
    if ($parent === '') {
        $parent = $child !== '' ? $child : 'Not provided';
        $child = $parent === $child ? '' : $child;
    }
    $email = (string)($f['email'] ?? '');
    $email = filter_var($email, FILTER_VALIDATE_EMAIL) ? mb_substr($email, 0, 190) : '';
    $relation = ucfirst(strtolower((string)($f['relation'] ?? '')));
    $relation = in_array($relation, ['Mother', 'Father', 'Guardian'], true) ? $relation : '';

    $message = clean_text($map['message'], 3000);
    $extra = ['answers' => $map['answers'], 'platform' => $lead['platform'] ?? null, 'is_organic' => $lead['is_organic'] ?? null];
    $created = meta_to_ist((string)($lead['created_time'] ?? ''));
    $assignee = 0;
    if ($defaults['assigned_to'] > 0) {
        $u = $pdo->prepare('SELECT id FROM admin_users WHERE id = ? AND active = 1');
        $u->execute([$defaults['assigned_to']]);
        $assignee = (int)$u->fetchColumn();
    }

    try {
    $pdo->prepare('INSERT INTO enquiries (source, child_name, child_age, parent_name, relation, email, phone, class_applying, curriculum, message, status, assigned_to, created_at, updated_at, external_id, campaign_id, campaign_name, adset_name, ad_id, ad_name, form_name, extra) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            'meta', $child ?: null, clean_line((string)($f['child_age'] ?? ''), 30) ?: null, $parent, $relation ?: null, $email ?: null,
            meta_normalize_phone((string)($f['phone'] ?? '')), clean_line((string)($f['class_applying'] ?? ''), 40) ?: null,
            clean_line((string)($f['curriculum'] ?? ''), 30) ?: null, $message ?: null, $defaults['status'], $assignee ?: null, $created, now(),
            $leadgen, (string)($lead['campaign_id'] ?? '') ?: null, clean_line((string)($lead['campaign_name'] ?? ''), 190) ?: null,
            clean_line((string)($lead['adset_name'] ?? ''), 190) ?: null, (string)($lead['ad_id'] ?? '') ?: null,
            clean_line((string)($lead['ad_name'] ?? ''), 190) ?: null, clean_line((string)($form['name'] ?? ($lead['form_name'] ?? '')), 190) ?: null,
            json_encode($extra, JSON_UNESCAPED_UNICODE),
        ]);
    } catch (PDOException $ex) {
        // The same lead was saved a moment ago by something else (a webhook and a refresh at the same time): the unique index stopped the copy.
        $st->execute([$leadgen]);
        $dup = $st->fetchColumn();
        if ($dup) {
            return ['enquiry_id' => (int)$dup, 'created' => false];
        }
        throw $ex;
    }
    $id = (int)$pdo->lastInsertId();
    log_activity('enquiry', $id, null, 'created', 'Lead received from Meta Ads' . ($form && $form['name'] ? ' (form: ' . $form['name'] . ')' : ''), null, $created);

    if ($notify && meta_setting('notify_email', '1') === '1') {
        $body = "New lead from Meta Ads\r\n\r\nName     : $parent\r\nPhone    : " . meta_normalize_phone((string)($f['phone'] ?? '')) . "\r\n"
            . ($email ? "Email    : $email\r\n" : '') . 'Campaign : ' . ($lead['campaign_name'] ?? '-') . "\r\nAd       : " . ($lead['ad_name'] ?? '-') . "\r\n"
            . ($message ? "\r\n$message\r\n" : '')
            . "\r\nOpen in the admin panel: " . rtrim((string)config('site_url', 'https://meridiankompally.com'), '/') . '/admin/enquiry.php?id=' . $id . "\r\n";
        send_mail('New Meta lead - ' . $parent . ($lead['campaign_name'] ?? '' ? ' (' . $lead['campaign_name'] . ')' : ''), $body);
    }
    return ['enquiry_id' => $id, 'created' => true];
}

/** Webhook "leadgen" change: store it, fetch the full lead, save it. Failures stay queued for the catch-up job. */
function meta_handle_leadgen(array $value): array
{
    $pdo = db();
    $leadgen = (string)($value['leadgen_id'] ?? '');
    if ($leadgen === '') {
        return ['ok' => false, 'error' => 'no leadgen_id'];
    }
    $st = $pdo->prepare('SELECT id, enquiry_id FROM meta_leads_raw WHERE leadgen_id = ?');
    $st->execute([$leadgen]);
    $raw = $st->fetch();
    if ($raw && $raw['enquiry_id']) {
        return ['ok' => true, 'duplicate' => true];
    }
    if (!$raw) {
        $pdo->prepare('INSERT INTO meta_leads_raw (leadgen_id, page_id, form_id, ad_id, payload, received_at) VALUES (?,?,?,?,?,?)')
            ->execute([$leadgen, (string)($value['page_id'] ?? '') ?: null, (string)($value['form_id'] ?? '') ?: null, (string)($value['ad_id'] ?? '') ?: null,
                json_encode($value, JSON_UNESCAPED_UNICODE), now()]);
    }
    return meta_finish_raw($leadgen, true);
}

/** Fetches (if needed) and processes one stored raw lead. */
function meta_finish_raw(string $leadgen, bool $notify): array
{
    $pdo = db();
    try {
        $pg = $pdo->prepare('SELECT page_id FROM meta_leads_raw WHERE leadgen_id = ?');
        $pg->execute([$leadgen]);
        $lead = meta_fetch_lead($leadgen, (string)$pg->fetchColumn());
        $res = meta_process_lead($lead, $notify);
        $pdo->prepare('UPDATE meta_leads_raw SET payload = ?, form_id = ?, ad_id = ?, processed_at = ?, enquiry_id = ?, error = NULL WHERE leadgen_id = ?')
            ->execute([json_encode($lead, JSON_UNESCAPED_UNICODE), (string)($lead['form_id'] ?? '') ?: null, (string)($lead['ad_id'] ?? '') ?: null, now(), $res['enquiry_id'], $leadgen]);
        return ['ok' => true, 'enquiry_id' => $res['enquiry_id'], 'created' => $res['created']];
    } catch (Throwable $ex) {
        $pdo->prepare('UPDATE meta_leads_raw SET error = ? WHERE leadgen_id = ?')->execute([mb_substr($ex->getMessage(), 0, 1000), $leadgen]);
        meta_log('error', 'Lead ' . $leadgen . ' could not be processed: ' . $ex->getMessage());
        return ['ok' => false, 'error' => $ex->getMessage()];
    }
}

/** Re-tries leads that arrived but could not be saved (for example a brief Meta outage). */
function meta_retry_failed(int $limit = 20): int
{
    $rows = db()->query('SELECT leadgen_id FROM meta_leads_raw WHERE enquiry_id IS NULL ORDER BY id LIMIT ' . (int)$limit)->fetchAll();
    $done = 0;
    foreach ($rows as $r) {
        if (meta_finish_raw((string)$r['leadgen_id'], true)['ok']) {
            $done++;
        }
    }
    return $done;
}

// ------------------------------------------------------------------------------ syncing from Meta
function meta_sync_forms(): int
{
    $page = trim(meta_setting('page_id'));
    if ($page === '') {
        throw new MetaException('Set the Facebook Page ID in Meta Ads settings first.');
    }
    $forms = meta_get_all($page . '/leadgen_forms', ['fields' => 'id,name,status,questions', 'limit' => 100], 30, meta_data_token());
    $pdo = db();
    $n = 0;
    foreach ($forms as $f) {
        $id = (string)($f['id'] ?? '');
        if ($id === '') {
            continue;
        }
        $questions = [];
        foreach ((array)($f['questions'] ?? []) as $q) {
            $questions[] = ['key' => (string)($q['key'] ?? ''), 'label' => (string)($q['label'] ?? ($q['key'] ?? '')), 'type' => (string)($q['type'] ?? '')];
        }
        db_upsert($pdo, 'meta_forms', ['form_id' => $id], [
            'page_id' => $page, 'name' => (string)($f['name'] ?? ''), 'status' => (string)($f['status'] ?? ''),
            'questions' => json_encode($questions, JSON_UNESCAPED_UNICODE), 'updated_at' => now(),
        ]);
        $n++;
    }
    meta_set('last_sync_forms', now());
    return $n;
}

/** @return array{campaigns: int, ads: int} */
function meta_sync_ads(): array
{
    $acct = meta_ad_account();
    if ($acct === '') {
        throw new MetaException('Set the Ad Account ID in Meta Ads settings first.');
    }
    $started = now();
    $pdo = db();
    $campaigns = meta_get_all($acct . '/campaigns', ['fields' => 'id,name,status,effective_status,objective', 'limit' => 200]);
    foreach ($campaigns as $c) {
        db_upsert($pdo, 'meta_campaigns', ['id' => (string)$c['id']], [
            'name' => (string)($c['name'] ?? ''), 'status' => (string)($c['status'] ?? ''), 'effective_status' => (string)($c['effective_status'] ?? ''),
            'objective' => (string)($c['objective'] ?? ''), 'updated_at' => now(),
        ]);
    }
    $ads = meta_get_all($acct . '/ads', ['fields' => 'id,name,status,effective_status,adset_id,adset{name},campaign_id', 'limit' => 200]);
    foreach ($ads as $a) {
        db_upsert($pdo, 'meta_ads', ['id' => (string)$a['id']], [
            'campaign_id' => (string)($a['campaign_id'] ?? ''), 'adset_id' => (string)($a['adset_id'] ?? ''), 'adset_name' => (string)($a['adset']['name'] ?? ''),
            'name' => (string)($a['name'] ?? ''), 'status' => (string)($a['status'] ?? ''), 'effective_status' => (string)($a['effective_status'] ?? ''), 'updated_at' => now(),
        ]);
    }
    // everything was fetched without an error, so anything not seen this time no longer exists on Meta
    $pdo->prepare('DELETE FROM meta_campaigns WHERE updated_at < ?')->execute([$started]);
    $pdo->prepare('DELETE FROM meta_ads WHERE updated_at < ?')->execute([$started]);
    meta_set('last_sync_ads', now());
    return ['campaigns' => count($campaigns), 'ads' => count($ads)];
}

function meta_sync_insights(int $days = 30): int
{
    $acct = meta_ad_account();
    if ($acct === '') {
        throw new MetaException('Set the Ad Account ID in Meta Ads settings first.');
    }
    $rows = meta_get_all($acct . '/insights', [
        'level'          => 'ad',
        'fields'         => 'ad_id,spend,impressions,clicks,actions',
        'time_increment' => 1,
        'time_range'     => json_encode(['since' => date('Y-m-d', strtotime('-' . max(1, $days - 1) . ' days')), 'until' => date('Y-m-d')]),
        'limit'          => 500,
    ]);
    $pdo = db();
    $n = 0;
    foreach ($rows as $r) {
        $leads = 0;
        foreach ((array)($r['actions'] ?? []) as $a) {
            if (in_array($a['action_type'] ?? '', ['onsite_conversion.lead_grouped', 'lead'], true)) {
                $leads = max($leads, (int)$a['value']);
            }
        }
        db_upsert($pdo, 'meta_insights', ['ad_id' => (string)$r['ad_id'], 'stat_date' => (string)$r['date_start']], [
            'spend' => (float)($r['spend'] ?? 0), 'impressions' => (int)($r['impressions'] ?? 0), 'clicks' => (int)($r['clicks'] ?? 0), 'leads' => $leads,
        ]);
        $n++;
    }
    meta_set('last_sync_insights', now());
    return $n;
}

/**
 * Imports leads that exist on Meta but not here (older leads, or ones whose alert was missed).
 * @return array{created: int, existing: int, failed: int}
 */
function meta_backfill_leads(int $sinceTs, bool $notify = false, int $budgetSeconds = 100): array
{
    $t0 = time();
    $complete = true;
    $out = ['created' => 0, 'existing' => 0, 'failed' => 0];
    $forms = db()->query('SELECT form_id FROM meta_forms')->fetchAll();
    $formErrors = 0;
    $lastError = null;
    foreach ($forms as $f) {
        $params = ['fields' => META_LEAD_FIELDS, 'limit' => 100];
        if ($sinceTs > 0) {
            $params['filtering'] = json_encode([['field' => 'time_created', 'operator' => 'GREATER_THAN', 'value' => $sinceTs]]);
        }
        try {
            $formLeads = meta_get_all((string)$f['form_id'] . '/leads', $params, 50, meta_data_token());
        } catch (Throwable $ex) {
            $formErrors++;                                  // e.g. a form that was deleted on Meta: carry on with the others
            $lastError = $ex;
            $complete = false;
            meta_log('error', 'Could not read the leads of form ' . $f['form_id'] . ': ' . $ex->getMessage());
            continue;
        }
        foreach ($formLeads as $lead) {
            if (time() - $t0 > $budgetSeconds) {
                $complete = false;
                break 2;
            }
            try {
                $res = meta_process_lead($lead, $notify);
                $res['created'] ? $out['created']++ : $out['existing']++;
                db_upsert(db(), 'meta_leads_raw', ['leadgen_id' => (string)$lead['id']], [
                    'form_id' => (string)($lead['form_id'] ?? $f['form_id']), 'ad_id' => (string)($lead['ad_id'] ?? '') ?: null,
                    'payload' => json_encode($lead, JSON_UNESCAPED_UNICODE), 'received_at' => now(), 'processed_at' => now(), 'enquiry_id' => $res['enquiry_id'], 'error' => null,
                ]);
            } catch (Throwable $ex) {
                $out['failed']++;
                meta_log('error', 'Catch-up lead ' . ($lead['id'] ?? '?') . ': ' . $ex->getMessage());
            }
        }
    }
    if ($forms && $formErrors === count($forms) && $lastError) {
        throw $lastError;                                   // every form failed: Meta itself is the problem (token, permission, outage)
    }
    if ($complete) {
        meta_set('last_sync_leads', now());
    }
    return $out;
}


// pages_manage_metadata is only needed for instant alerts (webhook subscription), so it is not required.
const META_REQUIRED_PERMISSIONS = ['leads_retrieval', 'pages_show_list', 'pages_read_engagement', 'pages_manage_ads', 'ads_read'];

/** Permissions the access token really carries, as Meta reports them. @return string[] */
function meta_token_permissions(): array
{
    $granted = [];
    try {
        $r = meta_get('me/permissions');
        foreach ((array)($r['data'] ?? []) as $p) {
            if (($p['status'] ?? 'granted') === 'granted' && !empty($p['permission'])) {
                $granted[] = (string)$p['permission'];
            }
        }
    } catch (Throwable $ex) {
        // some token types cannot list their own permissions this way: try the token inspector instead
    }
    if (!$granted) {
        $r = meta_get('debug_token', ['input_token' => meta_token()]);
        $granted = array_map('strval', (array)($r['data']['scopes'] ?? []));
    }
    return array_values(array_unique($granted));
}
/** A Page access token, obtained with the system user token (needed to manage the Page's app subscriptions). */
function meta_page_token(string $pageId = ''): string
{
    $page = $pageId !== '' ? $pageId : trim(meta_setting('page_id'));
    if ($page === '') {
        throw new MetaException('Set the Facebook Page ID in Meta Ads settings first.');
    }
    $r = meta_get($page, ['fields' => 'access_token']);
    if (empty($r['access_token'])) {
        throw new MetaException('Meta did not give a Page token. The system user needs full control of the Page and the pages_manage_metadata permission.');
    }
    return (string)$r['access_token'];
}

/**
 * The token for reading lead forms and leads. Meta insists on the Page's own token for these calls, so ask for it
 * (cached for this request). If Meta will not hand one out, fall back to the system user token (null = default).
 */
function meta_data_token(string $pageId = ''): ?string
{
    static $cache = [];
    static $hint = '';                       // the Page named by the webhook that is being handled right now
    if ($pageId !== '') {
        $hint = $pageId;
    }
    $pageId = $pageId !== '' ? $pageId : (trim(meta_setting('page_id')) !== '' ? '' : $hint);
    $key = $pageId !== '' ? $pageId : trim(meta_setting('page_id'));
    if (!array_key_exists($key, $cache)) {
        try {
            $cache[$key] = meta_page_token($pageId);
        } catch (Throwable $ex) {
            $cache[$key] = null;
        }
    }
    return $cache[$key];
}

/** Subscribes the app to this Page's lead alerts ("leadgen"). */
function meta_subscribe_page(): bool
{
    $page = trim(meta_setting('page_id'));
    $r = meta_call('POST', $page . '/subscribed_apps', ['subscribed_fields' => 'leadgen'], meta_page_token());
    return !empty($r['success']);
}

/** @return array{ok: bool, text: string} */
function meta_subscription_status(): array
{
    $page = trim(meta_setting('page_id'));
    $r = meta_get($page . '/subscribed_apps', [], meta_page_token());
    foreach ((array)($r['data'] ?? []) as $app) {
        $fields = (array)($app['subscribed_fields'] ?? []);
        if (in_array('leadgen', $fields, true)) {
            return ['ok' => true, 'text' => 'Subscribed to lead alerts (' . ($app['name'] ?? $app['id'] ?? 'app') . ')'];
        }
    }
    return ['ok' => false, 'text' => 'Not subscribed yet: press "Subscribe my Page to lead alerts"'];
}
/** Checks the token, page and ad account. @return array<string, array{ok: bool, text: string}> */
function meta_check_connection(): array
{
    $res = [];
    $res['token'] = ['ok' => false, 'text' => 'Not set in private/config.php'];
    if (meta_token() !== '') {
        try {
            $me = meta_get('me', ['fields' => 'id,name']);
            $res['token'] = ['ok' => true, 'text' => 'Valid (' . ($me['name'] ?? $me['id'] ?? 'ok') . ')'];
        } catch (Throwable $ex) {
            $res['token'] = ['ok' => false, 'text' => $ex->getMessage()];
        }
    }
    $res['permissions'] = ['ok' => false, 'text' => 'Not checked'];
    if ($res['token']['ok']) {
        try {
            $have = meta_token_permissions();
            $missing = array_values(array_diff(META_REQUIRED_PERMISSIONS, $have));
            if (in_array('ads_management', $have, true)) {
                $missing = array_values(array_diff($missing, ['ads_read']));       // ads_management also lets the site read ads
            }
            $res['permissions'] = $missing
                ? ['ok' => false, 'text' => 'Missing: ' . implode(', ', $missing) . '. Generate a new token with these ticked. This token has: ' . ($have ? implode(', ', $have) : 'none listed')]
                : ['ok' => true, 'text' => 'All needed permissions are on this token'];
        } catch (Throwable $ex) {
            $res['permissions'] = ['ok' => false, 'text' => 'Could not read the token permissions: ' . $ex->getMessage()];
        }
    }
    $page = trim(meta_setting('page_id'));
    $res['page'] = ['ok' => false, 'text' => 'Page ID not set'];
    if ($page !== '' && $res['token']['ok']) {
        try {
            $p = meta_get($page, ['fields' => 'id,name']);
            $res['page'] = ['ok' => true, 'text' => (string)($p['name'] ?? $page)];
        } catch (Throwable $ex) {
            $res['page'] = ['ok' => false, 'text' => $ex->getMessage()];
        }
    }
    $acct = meta_ad_account();
    $res['account'] = ['ok' => false, 'text' => 'Ad Account ID not set'];
    if ($acct !== '' && $res['token']['ok']) {
        try {
            $a = meta_get($acct, ['fields' => 'name,account_status,currency']);
            if (!empty($a['currency'])) {
                meta_set('currency', (string)$a['currency']);
            }
            $res['account'] = ['ok' => true, 'text' => (string)($a['name'] ?? $acct) . ' (' . ($a['currency'] ?? '') . ')'];
        } catch (Throwable $ex) {
            $res['account'] = ['ok' => false, 'text' => $ex->getMessage()];
        }
    }
    $res['subscription'] = ['ok' => false, 'text' => 'Not checked'];
    if ($page !== '' && $res['page']['ok']) {
        try {
            $res['subscription'] = meta_subscription_status();
        } catch (Throwable $ex) {
            $res['subscription'] = ['ok' => false, 'text' => 'Instant alerts are not set up (' . $ex->getMessage() . '). That is fine: new leads are fetched from Meta each time someone signs in, and with the Refresh button.'];
        }
    }
    $res['sheet'] = ['ok' => true, 'text' => 'Not set up (optional backup: see the section below)'];
    if (meta_sheet_configured()) {
        try {
            $n = count(meta_sheet_leads(meta_sheet_fetch())['leads']);
            $res['sheet'] = ['ok' => true, 'text' => 'Readable: ' . $n . ' leads in the sheet'];
        } catch (Throwable $ex) {
            $res['sheet'] = ['ok' => false, 'text' => $ex->getMessage()];
        }
    }
    $res['webhook'] = (string)config('meta_app_secret', '') !== '' && (string)config('meta_verify_token', '') !== ''
        ? ['ok' => true, 'text' => 'Secrets are set in config.php']
        : ['ok' => false, 'text' => 'meta_app_secret and meta_verify_token are not both set in config.php'];
    return $res;
}

// ------------------------------------------------------------------------------ numbers for the dashboard
function meta_stats(int $days): array
{
    $pdo = db();
    $since = date('Y-m-d', strtotime('-' . max(0, $days - 1) . ' days'));
    $one = static function (string $sql, array $p = []) use ($pdo) {
        $st = $pdo->prepare($sql);
        $st->execute($p);
        return $st->fetchColumn();
    };
    $paused = "('PAUSED','CAMPAIGN_PAUSED','ADSET_PAUSED')";
    $ins = $pdo->prepare('SELECT COALESCE(SUM(spend),0) AS spend, COALESCE(SUM(impressions),0) AS impressions, COALESCE(SUM(clicks),0) AS clicks, COALESCE(SUM(leads),0) AS leads FROM meta_insights WHERE stat_date >= ?');
    $ins->execute([$since]);
    $i = $ins->fetch();
    $received = (int)$one("SELECT COUNT(*) FROM enquiries WHERE source = 'meta' AND created_at >= ?", [$since . ' 00:00:00']);
    return [
        'campaigns_running' => (int)$one("SELECT COUNT(*) FROM meta_campaigns WHERE effective_status = 'ACTIVE'"),
        'campaigns_total'   => (int)$one('SELECT COUNT(*) FROM meta_campaigns'),
        'adsets_running'    => (int)$one("SELECT COUNT(DISTINCT adset_id) FROM meta_ads WHERE effective_status = 'ACTIVE'"),
        'ads_running'       => (int)$one("SELECT COUNT(*) FROM meta_ads WHERE effective_status = 'ACTIVE'"),
        'ads_paused'        => (int)$one("SELECT COUNT(*) FROM meta_ads WHERE effective_status IN $paused"),
        'ads_total'         => (int)$one('SELECT COUNT(*) FROM meta_ads'),
        'spend'             => (float)$i['spend'],
        'impressions'       => (int)$i['impressions'],
        'clicks'            => (int)$i['clicks'],
        'leads_meta'        => (int)$i['leads'],
        'leads_received'    => $received,
        'cpl'               => $received > 0 ? (float)$i['spend'] / $received : null,
        'since'             => $since,
    ];
}

function meta_money(float $v): string
{
    $cur = meta_setting('currency', 'INR');
    $sym = ['INR' => 'Rs ', 'USD' => '$', 'EUR' => 'EUR ', 'GBP' => 'GBP '][$cur] ?? ($cur . ' ');
    return $sym . number_format($v, 2);
}

// ------------------------------------------------------------------------------ backup: the Google Sheet that Meta also writes leads into
function meta_sheet_base(): string
{
    return rtrim((string)config('meta_sheet_base', 'https://docs.google.com/spreadsheets'), '/');
}

function meta_sheet_configured(): bool
{
    return meta_setting('sheet_id') !== '';
}

/** Pulls the sheet id and the tab number (gid) out of a pasted Google Sheets link, or a bare sheet id. @return array{0: string, 1: string} */
function meta_sheet_parse_link(string $link): array
{
    $link = trim($link);
    $id = '';
    $gid = '0';
    if (preg_match('~/spreadsheets/d/([A-Za-z0-9_-]{20,})~', $link, $m)) {
        $id = $m[1];
    } elseif (preg_match('/^[A-Za-z0-9_-]{20,}$/', $link)) {
        $id = $link;
    }
    if (preg_match('/[#?&]gid=(\d{1,12})/', $link, $m)) {
        $gid = $m[1];
    }
    return [$id, $gid];
}

/** Downloads the sheet as CSV. The sheet must be shared as "Anyone with the link can view". */
function meta_sheet_fetch(): string
{
    $id = meta_setting('sheet_id');
    $gid = (int)meta_setting('sheet_gid', '0');
    if (!preg_match('/^[A-Za-z0-9_-]{20,}$/', $id)) {
        throw new MetaException('No Google Sheet link is saved yet.');
    }
    $url = meta_sheet_base() . '/d/' . $id . '/export?format=csv&gid=' . $gid;
    $body = false;
    $status = 0;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
                 CURLOPT_HTTPHEADER => ['Accept: text/csv']];
        if (stripos($url, 'https://') === 0 && defined('CURLOPT_REDIR_PROTOCOLS') && defined('CURLPROTO_HTTPS')) {
            $opts[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTPS;           // a redirect may never downgrade to plain http
        }
        curl_setopt_array($ch, $opts);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new MetaException('Could not reach Google Sheets: ' . $err);
        }
    } else {
        $http = ['method' => 'GET', 'timeout' => 30, 'ignore_errors' => true, 'follow_location' => 1, 'max_redirects' => 5];
        $body = @file_get_contents($url, false, stream_context_create(['http' => $http]));
        if ($body === false) {
            throw new MetaException('Could not reach Google Sheets.');
        }
        foreach ((array)($http_response_header ?? []) as $h) {
            if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) {
                $status = (int)$m[1];                                   // the last status line is the final answer
            }
        }
    }
    $body = (string)$body;
    if (strlen($body) > 8 * 1024 * 1024) {
        throw new MetaException('The sheet is unexpectedly large (over 8 MB).');
    }
    if (preg_match('/^\s*<(!doctype|html)/i', $body)) {
        throw new MetaException('Google answered with a web page instead of the sheet. In Google Sheets press Share and set General access to "Anyone with the link" (Viewer).');
    }
    if ($status !== 200) {
        throw new MetaException('Google Sheets answered HTTP ' . $status . '.');
    }
    return $body;
}

/**
 * Turns the sheet (as CSV) into leads shaped like the ones the Meta API returns.
 * The question columns are the ones between "platform" and "lead_status".
 * @return array{leads: array, forms: array}
 */
function meta_sheet_leads(string $csv): array
{
    if (strncmp($csv, "\xEF\xBB\xBF", 3) === 0) {
        $csv = substr($csv, 3);
    }
    $fh = fopen('php://temp', 'r+b');
    fwrite($fh, $csv);
    rewind($fh);
    $head = fgetcsv($fh, 0, ',', '"', '');
    if (!$head || $head === [null]) {
        throw new MetaException('The sheet is empty.');
    }
    $head = array_map(static fn($h) => trim((string)$h), $head);
    $norm = array_map('strtolower', $head);
    $col = [];
    foreach ($norm as $i => $n) {
        if ($n !== '' && !isset($col[$n])) {
            $col[$n] = $i;
        }
    }
    if (!isset($col['id'])) {
        throw new MetaException('The sheet has no "id" column. Use the sheet Meta writes new leads into (its first columns are id, created_time, ad_id, ...).');
    }
    $std = ['id', 'created_time', 'ad_id', 'ad_name', 'adset_id', 'adset_name', 'campaign_id', 'campaign_name', 'form_id', 'form_name', 'is_organic', 'platform', 'lead_status', 'priority'];
    $stopAt = $col['lead_status'] ?? PHP_INT_MAX;
    $questions = [];
    foreach ($head as $i => $h) {
        if ($h !== '' && $i < $stopAt && !in_array($norm[$i], $std, true)) {
            $questions[$i] = $h;
        }
    }
    $clean = static fn(string $v): string => (string)preg_replace('/^[a-z]{1,3}:/i', '', trim($v));      // Meta writes ids as "l:123", "ag:456", ...
    $get = static function (array $r, string $name) use ($col): string {
        return isset($col[$name]) ? trim((string)($r[$col[$name]] ?? '')) : '';
    };
    $qList = [];
    foreach ($questions as $h) {
        $qList[] = ['key' => $h, 'label' => $h, 'type' => 'CUSTOM'];
    }
    $leads = [];
    $forms = [];
    while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
        if ($r === [null]) {
            continue;
        }
        $id = $clean($get($r, 'id'));
        if ($id === '') {
            continue;
        }
        $fd = [];
        foreach ($questions as $i => $h) {
            $v = trim((string)($r[$i] ?? ''));
            if ($v !== '') {
                $fd[] = ['name' => $h, 'values' => [$v]];
            }
        }
        $formId = $clean($get($r, 'form_id'));
        $formName = $get($r, 'form_name');
        if ($formId !== '' && !isset($forms[$formId])) {
            $forms[$formId] = ['name' => $formName, 'questions' => $qList];
        }
        $leads[] = [
            'id' => $id, 'created_time' => $get($r, 'created_time'), 'ad_id' => $clean($get($r, 'ad_id')), 'ad_name' => $get($r, 'ad_name'),
            'adset_id' => $clean($get($r, 'adset_id')), 'adset_name' => $get($r, 'adset_name'), 'campaign_id' => $clean($get($r, 'campaign_id')),
            'campaign_name' => $get($r, 'campaign_name'), 'form_id' => $formId, 'form_name' => $formName,
            'is_organic' => strtolower($get($r, 'is_organic')) === 'true', 'platform' => $get($r, 'platform'), 'field_data' => $fd,
        ];
    }
    fclose($fh);
    return ['leads' => $leads, 'forms' => $forms];
}

/**
 * Reads the backup sheet and saves the leads that are not here yet. Same mapping and the same "already have it" check as the API path.
 * @param bool $all  false: only leads from the last 30 days (the normal case); true: every row in the sheet
 * @return array{created: int, existing: int, failed: int, rows: int}
 */
function meta_sync_from_sheet(bool $all = false, bool $notify = true): array
{
    $parsed = meta_sheet_leads(meta_sheet_fetch());
    $pdo = db();
    $out = ['created' => 0, 'existing' => 0, 'failed' => 0, 'rows' => count($parsed['leads'])];
    foreach ($parsed['forms'] as $formId => $form) {                    // learn the forms, so the field-mapping screen works while the API is down
        if (!meta_form_row((string)$formId)) {
            db_upsert($pdo, 'meta_forms', ['form_id' => (string)$formId], [
                'page_id' => trim(meta_setting('page_id')) ?: null, 'name' => $form['name'], 'status' => '',
                'questions' => json_encode($form['questions'], JSON_UNESCAPED_UNICODE), 'updated_at' => now(),
            ]);
        }
    }
    $recent = time() - 30 * 86400;
    foreach ($parsed['leads'] as $lead) {
        $ts = (int)strtotime((string)$lead['created_time']);
        if (!$all && $ts > 0 && $ts < $recent) {
            continue;
        }
        try {
            $res = meta_process_lead($lead, $notify && $ts >= time() - 3 * 86400);    // alert emails only for fresh leads
            $res['created'] ? $out['created']++ : $out['existing']++;
        } catch (Throwable $ex) {
            $out['failed']++;
            meta_log('error', 'Sheet lead ' . ($lead['id'] ?? '?') . ': ' . $ex->getMessage());
        }
    }
    meta_set('last_sync_sheet', now());
    return $out;
}

// ------------------------------------------------------------------------------ refresh on sign-in and on demand
/** When leads were last fetched, from Meta or from the backup sheet (whichever is newer). */
function meta_last_refresh(): ?string
{
    $best = null;
    $bestTs = 0;
    foreach (['last_sync_leads', 'last_sync_sheet'] as $k) {
        $v = meta_setting($k);
        $ts = $v !== '' ? (int)strtotime($v) : 0;
        if ($ts > $bestTs) {
            $bestTs = $ts;
            $best = $v;
        }
    }
    return $best;
}

/** True when there is something to fetch from: Meta (token and Page ID) or the backup sheet. */
function meta_refresh_enabled(): bool
{
    return meta_schema_ready() && ((meta_token() !== '' && trim(meta_setting('page_id')) !== '') || meta_sheet_configured());
}

/**
 * Fetches new leads from Meta (or, when Meta fails or is not connected, from the backup sheet), and the ads and spend
 * figures when they are stale (or when everything is asked for). Called when someone signs in and by the Refresh button.
 * Never throws. 'errors' means leads could not be fetched at all; 'warnings' are things that did not stop the leads.
 * @return array{created: int, existing: int, failed: int, ads: ?array, errors: string[], warnings: string[], source: string}
 */
function meta_refresh(bool $everything): array
{
    $out = ['created' => 0, 'existing' => 0, 'failed' => 0, 'ads' => null, 'errors' => [], 'warnings' => [], 'source' => 'meta'];
    $apiReady = meta_token() !== '' && trim(meta_setting('page_id')) !== '';
    $apiOk = false;
    $apiError = '';
    if ($apiReady) {
        $firstTime = meta_setting('last_sync_leads') === '';
        try {
            meta_retry_failed();
            $forms = (int)db()->query('SELECT COUNT(*) FROM meta_forms')->fetchColumn();
            $lastForms = (int)strtotime(meta_setting('last_sync_forms') ?: '1970-01-01');
            if ($forms === 0 || time() - $lastForms > 3600) {
                meta_sync_forms();                                   // forms change rarely: at most once an hour
            }
            $last = (int)strtotime(meta_setting('last_sync_leads') ?: '1970-01-01');
            $since = max(time() - 3 * 86400, $last - 900);           // since the last good run (with 15 minutes of overlap), at most 3 days back
            $r = meta_backfill_leads($since, !$firstTime, 40);       // no alert emails for the very first run
            $out['created'] = $r['created'];
            $out['existing'] = $r['existing'];
            $out['failed'] = $r['failed'];
            $apiOk = true;
        } catch (Throwable $ex) {
            $apiError = $ex->getMessage();
            meta_log('error', 'Refresh (leads) failed: ' . $apiError);
        }
    }
    $sheetOk = false;
    if (!$apiOk && meta_sheet_configured()) {
        try {
            $r = meta_sync_from_sheet(false, meta_setting('last_sync_sheet') !== '');   // last 30 days; no alert emails on the very first read
            $out['created'] += $r['created'];
            $out['existing'] += $r['existing'];
            $out['failed'] += $r['failed'];
            $out['source'] = 'sheet';
            $sheetOk = true;
            if ($apiError !== '') {
                $out['warnings'][] = 'Meta did not answer (' . $apiError . '), so the leads were read from the backup Google Sheet.';
            }
        } catch (Throwable $ex) {
            meta_log('error', 'Refresh (backup sheet) failed: ' . $ex->getMessage());
            $out['errors'][] = 'Backup sheet: ' . $ex->getMessage();
        }
    }
    if (!$apiOk && !$sheetOk && $apiError !== '') {
        array_unshift($out['errors'], $out['errors'] ? 'Meta: ' . $apiError : $apiError);     // both failed: say what each one said
    }
    if ($apiReady && meta_ad_account() !== '') {
        $stale = time() - (int)strtotime(meta_setting('last_sync_ads') ?: '1970-01-01') > 1800;
        if ($everything || $stale) {
            try {
                $out['ads'] = meta_sync_ads();
                meta_sync_insights(30);
            } catch (Throwable $ex) {
                $out['warnings'][] = 'Ad figures could not be refreshed: ' . $ex->getMessage();
                meta_log('error', 'Refresh (ads) failed: ' . $ex->getMessage());
            }
        }
    }
    return $out;
}

/** The "Meta leads refreshed 3 min ago [Refresh]" control. Starts a refresh by itself right after someone signs in. */
function meta_refresh_widget(bool $reloadWhenDone = false): void
{
    if (!meta_refresh_enabled()) {
        return;
    }
    start_session();
    $auto = !empty($_SESSION['meta_refresh_pending']);
    unset($_SESSION['meta_refresh_pending']);
    $last = meta_last_refresh();
    echo '<span id="meta-refresh-box" class="meta-refresh" data-csrf="' . e(csrf_token()) . '" data-auto="' . ($auto ? '1' : '0') . '" data-reload="' . ($reloadWhenDone ? '1' : '0') . '">'
        . '<span class="small" id="meta-last" title="' . e($last ? format_date($last, true) : 'Not refreshed yet') . '">Meta leads refreshed <b id="meta-last-text">' . e(meta_ago($last)) . '</b></span> '
        . '<button type="button" class="btn" id="meta-refresh">Refresh</button></span>'
        . '<script src="/admin/assets/meta-refresh.js?v=3" defer></script>';
}