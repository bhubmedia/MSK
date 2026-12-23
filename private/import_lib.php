<?php
// Reads an exported enquiries CSV (from the old dashboard or the old landing-page file)
// and converts each row to the columns of the enquiries table. Used by admin/import.php.
declare(strict_types=1);

const IMPORT_ALIASES = [
    'parent_name'    => ['parentname', 'parent', 'parentguardianname', 'parentguardian', 'guardianname', 'parentsname', 'nameofparent'],
    'child_name'     => ['studentname', 'childname', 'student', 'child', 'childsname', 'nameofstudent', 'nameofchild'],
    'name'           => ['name', 'fullname', 'customername', 'leadname', 'enquirername'],
    'phone'          => ['phone', 'phonenumber', 'contact', 'contactnumber', 'mobile', 'mobilenumber', 'whatsapp', 'contactno', 'phoneno'],
    'email'          => ['email', 'emailid', 'emailaddress', 'parentsemail', 'parentemail'],
    'class_applying' => ['class', 'classapplyingfor', 'grade', 'classapplying', 'classappliedfor', 'classgrade'],
    'curriculum'     => ['curriculum', 'board', 'preferredcurriculum', 'preferredcurriculumibcbse'],
    'child_age'      => ['childage', 'age', 'ageofchild'],
    'relation'       => ['relation', 'relationship', 'parentrelation', 'relationwithchild', 'relationtochild'],
    'message'        => ['message', 'messages', 'remarks', 'query', 'details', 'notes'],
    'comments'       => ['comments', 'comment', 'staffcomments', 'commentsjson'],
    'status'         => ['status', 'leadstatus', 'enquirystatus'],
    'date'           => ['date', 'createdat', 'created', 'submittedat', 'submitted', 'datetime', 'dateist', 'enquirydate', 'timestamp', 'receivedat'],
    'source'         => ['page', 'source', 'form', 'sourceform', 'pageurl', 'url'],
    // Meta Ads details (a leads sheet exported from Meta carries these)
    'external_id'    => ['leadid', 'externalid', 'metaleadid'],
    'campaign_name'  => ['campaign', 'campaignname'],
    'adset_name'     => ['adset', 'adsetname'],
    'ad_name'        => ['ad', 'adname'],
    'ad_id'          => ['adid'],
    'form_name'      => ['leadform', 'formname'],
];

function import_norm(string $h): string
{
    return preg_replace('/[^a-z0-9]+/', '', strtolower($h)) ?? '';
}

function import_read_rows(string $path): array
{
    $raw = (string)file_get_contents($path);
    if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
        $raw = substr($raw, 3);
    }
    if (!mb_check_encoding($raw, 'UTF-8')) {
        $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');   // Excel "CSV" files from older versions
    }
    $firstLine = strtok($raw, "\n") ?: '';
    $delim = ',';
    foreach ([';', "\t"] as $d) {
        if (substr_count($firstLine, $d) > substr_count($firstLine, $delim)) {
            $delim = $d;
        }
    }
    $fh = fopen('php://temp', 'r+b');
    fwrite($fh, $raw);
    rewind($fh);
    $rows = [];
    $line = 0;
    while (($r = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
        $line++;
        if ($r === [null] || (count($r) === 1 && trim((string)$r[0]) === '')) {
            continue;
        }
        $rows[] = [$line, $r];
    }
    fclose($fh);
    return $rows;
}

function import_parse_date(string $v): ?string
{
    $v = trim($v);
    if ($v === '') {
        return null;
    }
    foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'm/d/Y, g:i:s A', 'm/d/Y, g:i A', 'm/d/Y, H:i:s', 'm/d/Y H:i:s', 'm/d/Y g:i:s A', 'm/d/Y g:i A', 'm/d/Y H:i', 'm/d/Y',
              'd/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'd-m-Y H:i:s', 'd-m-Y', 'd M Y', 'd M Y, g:i a', 'M d, Y'] as $fmt) {
        $dt = DateTime::createFromFormat('!' . $fmt, $v);
        $err = DateTime::getLastErrors();
        if ($dt && (!$err || ($err['warning_count'] === 0 && $err['error_count'] === 0))) {
            return $dt->format('Y-m-d H:i:s');
        }
    }
    $t = strtotime($v);
    return $t ? date('Y-m-d H:i:s', $t) : null;
}

function import_status(string $v): string
{
    $s = strtolower(trim($v));
    foreach (ENQUIRY_STATUSES as $known) {          // exact match first (case-insensitive): keeps the old status as it was
        if (strtolower($known) === $s) {
            return $known;
        }
    }
    foreach (LEGACY_STATUSES as $old => $new) {     // files exported before the CRM update
        if (strtolower($old) === $s) {
            return $new;
        }
    }
    if (preg_match('/reject|lost|invalid|not interested/', $s)) {
        return 'Rejected';
    }
    if (preg_match('/admit|admission|enrol/', $s)) {
        return 'Admission Confirmed';
    }
    if (preg_match('/visited/', $s)) {
        return 'Campus Visited';
    }
    if (preg_match('/clos|done|resolv|complete/', $s)) {
        return 'Closed';
    }
    if (preg_match('/contact|call|progress|follow|reach|connect|interest|pend|wait|visit|schedul|appoint/', $s)) {
        return 'Follow up';
    }
    return 'New';
}

/** Comments column: a JSON list of {author, text, at}, or plain text (one comment). */
function import_comments(string $raw): array
{
    $raw = trim($raw);
    if ($raw === '') {
        return [];
    }
    $out = [];
    if ($raw[0] === '[') {
        $list = json_decode($raw, true);
        if (is_array($list)) {
            foreach ($list as $c) {
                $text = clean_text((string)($c['text'] ?? ''), 2000);
                if ($text !== '') {
                    $out[] = ['author' => clean_line((string)($c['author'] ?? ''), 120) ?: null, 'text' => $text, 'at' => import_parse_date((string)($c['at'] ?? '')) ?? now()];
                }
            }
            return $out;
        }
    }
    return [['author' => null, 'text' => clean_text($raw, 2000), 'at' => now()]];
}

function import_source(string $source, string $message): string
{
    if (preg_match('/^\s*(meta|facebook|instagram|fb|ig)\b/i', $source)) {
        return 'meta';
    }
    $hay = strtolower($source . ' ' . $message);
    if (preg_match('/lp\/|landing|ppc/', $hay)) {
        return 'landing';
    }
    if (strpos($hay, 'admission') !== false) {
        return 'admissions';
    }
    if (strpos($hay, 'contact') !== false) {
        return 'contact';
    }
    return 'imported';
}

/**
 * @return array{rows: array, mapping: array, unmapped: array, invalid: array, total: int}
 */
function import_parse(string $path): array
{
    $all = import_read_rows($path);
    $result = ['rows' => [], 'mapping' => [], 'unmapped' => [], 'invalid' => [], 'total' => 0];
    if (!$all) {
        return $result;
    }
    [$headLine, $headers] = $all[0];
    $col = [];
    foreach ($headers as $i => $h) {
        $n = import_norm((string)$h);
        foreach (IMPORT_ALIASES as $field => $aliases) {
            if (!isset($col[$field]) && in_array($n, $aliases, true)) {
                $col[$field] = $i;
                $result['mapping'][$field] = trim((string)$h);
                continue 2;
            }
        }
        $result['unmapped'][] = trim((string)$h);
    }
    if (!isset($col['phone'])) {
        $result['invalid'][] = [$headLine, 'No phone column found. Name the column Phone, Contact or Mobile.'];
        return $result;
    }

    $get = static function (array $r, string $f) use ($col): string {
        return isset($col[$f]) ? trim((string)($r[$col[$f]] ?? '')) : '';
    };
    $headerNames = array_map('import_norm', array_map('strval', $headers));
    $seen = [];

    foreach (array_slice($all, 1) as [$line, $r]) {
        // The old landing-page file repeated its header row before every entry: skip those.
        if (import_norm((string)($r[$col['phone']] ?? '')) === 'phone' || array_map('import_norm', array_map('strval', $r)) === $headerNames) {
            continue;
        }
        $result['total']++;
        $phone = preg_replace('/\D+/', '', $get($r, 'phone')) ?? '';
        if (strlen($phone) >= 12 && strpos($phone, '91') === 0) {
            $phone = substr($phone, -10);
        }
        if (strlen($phone) === 11 && $phone[0] === '0') {
            $phone = substr($phone, 1);
        }
        $contactEmail = '';
        if (strlen($phone) < 7 || strlen($phone) > 15) {
            // Some old records have an email address typed into the phone field: keep it as the email.
            $rawContact = $get($r, 'phone');
            if (filter_var($rawContact, FILTER_VALIDATE_EMAIL)) {
                $contactEmail = mb_substr($rawContact, 0, 190);
                $phone = '';
            } else {
                $result['invalid'][] = [$line, 'No usable phone number'];
                continue;
            }
        }

        // "Name" is the student's name when the file also has a parent column; otherwise it is the only name.
        $hasParentCol = isset($col['parent_name']);
        $child = clean_line($get($r, 'child_name') ?: ($hasParentCol ? $get($r, 'name') : ''), 120);
        $name = clean_line($get($r, 'parent_name') ?: ($hasParentCol ? '' : $get($r, 'name')), 120);
        $age = clean_line($get($r, 'child_age'), 30);
        // The old landing form had no name field and filled in "Prospective student (age N)".
        if (preg_match('/^prospective student \(age (\d+)\)$/i', $name, $m1)) {
            $age = $age ?: $m1[1];
        }
        if (preg_match('/^prospective student \(age (\d+)\)$/i', $child, $m2)) {
            $age = $age ?: $m2[1];
        }
        if (preg_match('/^prospective student/i', $name)) {
            $child = $child ?: $name;
            $name = '';
        }
        if ($name === '' && $child !== '' && !$hasParentCol) {
            $name = $child;
            $child = '';
        }
        if ($name === '') {
            $name = 'Not provided';
        }
        $email = $get($r, 'email');
        $email = filter_var($email, FILTER_VALIDATE_EMAIL) ? mb_substr($email, 0, 190) : $contactEmail;
        $relation = ucfirst(strtolower($get($r, 'relation')));
        $relation = in_array($relation, RELATIONS_ALLOWED, true) ? $relation : '';
        $curriculum = $get($r, 'curriculum');
        $curriculum = in_array($curriculum, ['CBSE', 'IB', 'Both / undecided'], true) ? $curriculum : '';
        $message = clean_text($get($r, 'message'), 3000);
        $created = import_parse_date($get($r, 'date')) ?? now();

        $row = [
            'source'         => import_source($get($r, 'source'), $message),
            'child_name'     => $child ?: null,
            'child_age'      => $age ?: null,
            'parent_name'    => $name,
            'relation'       => $relation ?: null,
            'email'          => $email ?: null,
            'phone'          => $phone,
            'class_applying' => clean_line($get($r, 'class_applying'), 40) ?: null,
            'curriculum'     => $curriculum ?: null,
            'message'        => $message ?: null,
            'status'         => import_status($get($r, 'status')),
            'created_at'     => $created,
            'comments'       => import_comments($get($r, 'comments')),
            // Meta Ads details; the "l:" prefix some exports put in front of a lead id is dropped so it equals Meta's own id
            'external_id'    => mb_substr(preg_replace('/^\s*l:/i', '', $get($r, 'external_id')) ?? '', 0, 60) ?: null,
            'campaign_name'  => clean_line($get($r, 'campaign_name'), 190) ?: null,
            'adset_name'     => clean_line($get($r, 'adset_name'), 190) ?: null,
            'ad_id'          => mb_substr(preg_replace('/\D+/', '', $get($r, 'ad_id')) ?? '', 0, 40) ?: null,
            'ad_name'        => clean_line($get($r, 'ad_name'), 190) ?: null,
            'form_name'      => clean_line($get($r, 'form_name'), 190) ?: null,
            '_line'          => $line,
        ];
        $result['rows'][] = $row;
    }
    return $result;
}

const RELATIONS_ALLOWED = ['Mother', 'Father', 'Guardian'];

// ------------------------------------------------------------------ career applications
const CAREER_ALIASES = [
    'name'          => ['name', 'fullname', 'applicantname', 'candidatename'],
    'email'         => ['email', 'emailid', 'emailaddress'],
    'phone'         => ['phone', 'contact', 'mobile', 'phonenumber', 'contactnumber', 'contactno'],
    'position'      => ['position', 'role', 'jobtitle', 'appliedfor', 'positionappliedfor'],
    'qualification' => ['qualification', 'qualifications', 'education'],
    'message'       => ['message', 'coverletter', 'covernote', 'notes'],
    'status'        => ['status'],
    'date'          => ['date', 'createdat', 'created', 'submittedat', 'submitted', 'datetime', 'timestamp', 'appliedon'],
    'resume'        => ['resumeurl', 'resume', 'cv', 'cvurl', 'resumelink'],
    'comments'      => ['comments', 'comment', 'commentsjson'],
];

function career_status(string $v): string
{
    $s = strtolower(trim($v));
    foreach (CAREER_STATUSES as $known) {
        if (strtolower($known) === $s) {
            return $known;
        }
    }
    if (preg_match('/interview|schedul/', $s)) {
        return 'Interview Scheduled';
    }
    if (preg_match('/accept|hire|select|offer/', $s)) {
        return 'Accepted';
    }
    if (preg_match('/reject|declin/', $s)) {
        return 'Rejected';
    }
    if (preg_match('/contact|call|progress|reach/', $s)) {
        return 'Contacted';
    }
    return 'Pending';
}

/**
 * Same result shape as import_parse(), for the career_applications table.
 * @return array{rows: array, mapping: array, unmapped: array, invalid: array, total: int}
 */
function import_parse_careers(string $path): array
{
    $all = import_read_rows($path);
    $result = ['rows' => [], 'mapping' => [], 'unmapped' => [], 'invalid' => [], 'total' => 0];
    if (!$all) {
        return $result;
    }
    [$headLine, $headers] = $all[0];
    $col = [];
    foreach ($headers as $i => $h) {
        $n = import_norm((string)$h);
        foreach (CAREER_ALIASES as $field => $aliases) {
            if (!isset($col[$field]) && in_array($n, $aliases, true)) {
                $col[$field] = $i;
                $result['mapping'][$field] = trim((string)$h);
                continue 2;
            }
        }
        $result['unmapped'][] = trim((string)$h);
    }
    if (!isset($col['name']) || !isset($col['email'])) {
        $result['invalid'][] = [$headLine, 'The file needs a Name column and an Email column.'];
        return $result;
    }
    $get = static function (array $r, string $f) use ($col): string {
        return isset($col[$f]) ? trim((string)($r[$col[$f]] ?? '')) : '';
    };
    $seen = [];
    foreach (array_slice($all, 1) as [$line, $r]) {
        $result['total']++;
        $name = clean_line($get($r, 'name'), 120);
        $email = $get($r, 'email');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $result['invalid'][] = [$line, 'Needs a name and a valid email'];
            continue;
        }
        $phone = preg_replace('/\D+/', '', $get($r, 'phone')) ?? '';
        if (strlen($phone) >= 12 && strpos($phone, '91') === 0) {
            $phone = substr($phone, -10);
        }
        $url = $get($r, 'resume');
        $url = (filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url)) ? mb_substr($url, 0, 500) : '';
        $created = import_parse_date($get($r, 'date')) ?? now();
        $row = [
            'name'          => $name,
            'email'         => mb_substr($email, 0, 190),
            'phone'         => mb_substr($phone, 0, 20),
            'position'      => clean_line($get($r, 'position'), 80) ?: 'Other',
            'qualification' => clean_line($get($r, 'qualification'), 160) ?: null,
            'cover_note'    => clean_text($get($r, 'message'), 3000) ?: null,
            'cv_url'        => $url ?: null,
            'status'        => career_status($get($r, 'status')),
            'created_at'    => $created,
            'comments'      => import_comments($get($r, 'comments')),
            '_line'         => $line,
        ];
        $result['rows'][] = $row;
    }
    return $result;
}
