<?php
// CRM rules shared by the admin screens: lead updates, appointments, settings, repeat enquiries, reports data.
// No HTML in here (see crm_ui.php).
declare(strict_types=1);

const CRM_LOST = ['Closed', 'Rejected'];                                   // these need a reason
const CRM_DONE = ['Admission Confirmed', 'Closed', 'Rejected'];            // these need no further follow-up
const CRM_STAGES = ['New', 'Follow up', 'Appointment Scheduled', 'Campus Visited', 'Admission Confirmed'];
const LOST_REASONS = ['Fees', 'Distance or transport', 'Chose another school', 'Class or seat not available', 'Age not eligible',
    'Postponed to a later year', 'No response', 'Wrong number or spam', 'Duplicate enquiry', 'Other'];
const APPT_TYPES = ['Campus visit', 'Call', 'Meeting'];

const CRM_DEFAULTS = [
    'visit_days'    => '1,2,3,4,5,6',        // 1 = Monday ... 7 = Sunday
    'visit_start'   => '09:00',
    'visit_end'     => '16:00',
    'slot_minutes'  => '30',
    'summary_email' => '1',
    'wa_hello'      => 'Hello {parent}, this is Meridian School, Kompally. Thank you for your enquiry. When would be a good time to talk?',
    'wa_confirm'    => 'Hello {parent}, your {type} at Meridian School, Kompally is booked for {date} at {time}. We look forward to meeting you.',
    'wa_reminder'   => 'Hello {parent}, a reminder of your {type} with Meridian School, Kompally on {date} at {time}. Please reply here if you need to change the time.',
];

// ---------------------------------------------------------------- settings
function crm_setting(string $key, bool $reload = false): string
{
    static $all = null;
    if ($all === null || $reload) {
        $all = array_column(db()->query('SELECT k, v FROM crm_settings')->fetchAll(), 'v', 'k');
    }
    return (string)($all[$key] ?? CRM_DEFAULTS[$key] ?? '');
}

function crm_save_setting(string $key, string $value): void
{
    crm_put_setting(db(), $key, $value);
    crm_setting($key, true);
}

// ---------------------------------------------------------------- small helpers
function crm_date(string $v): ?string
{
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v ? $v : null;
}

function crm_time(string $v): ?string
{
    return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v : null;
}

function crm_when(string $startsAt): string
{
    return date('D d M Y, g:i a', (int)strtotime($startsAt));
}

/** The name to greet and show: some old records have no parent name. */
function crm_lead_name(array $r): string
{
    $parent = (string)($r['parent_name'] ?? '');
    return $parent !== '' && $parent !== 'Not provided' ? $parent : ((string)($r['child_name'] ?? '') ?: 'Not provided');
}

function crm_wa_link(string $phone, string $template, array $lead, ?array $appt = null): string
{
    $name = crm_lead_name($lead);
    $t = $appt ? (int)strtotime($appt['starts_at']) : 0;
    $text = strtr($template, [
        '{parent}' => $name === 'Not provided' ? 'there' : $name,
        '{child}'  => (string)($lead['child_name'] ?? ''),
        '{type}'   => $appt ? strtolower((string)$appt['type']) : '',
        '{date}'   => $t ? date('l, d F Y', $t) : '',
        '{time}'   => $t ? date('g:i a', $t) : '',
    ]);
    return 'https://wa.me/' . (strlen($phone) === 10 ? '91' . $phone : $phone) . '?text=' . rawurlencode($text);
}

/** Active staff, plus the current person if their login has since been disabled (so saving never drops them by accident). */
function crm_people(int $current = 0): array
{
    $st = db()->prepare("SELECT id, name, active FROM admin_users WHERE (active = 1 AND role IN ('admin', 'staff')) OR id = ? ORDER BY name");
    $st->execute([$current]);
    $out = [];
    foreach ($st->fetchAll() as $u) {
        $out[(int)$u['id']] = $u['name'] . ((int)$u['active'] ? '' : ' (login disabled)');
    }
    return $out;
}

function crm_log(int $id, ?int $userId, string $action, string $comment = '', string $info = '', ?string $from = null, ?string $to = null): void
{
    db()->prepare('INSERT INTO activity (entity, entity_id, user_id, action, detail, info, status_from, status_to, created_at) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute(['enquiry', $id, $userId, $action, $comment !== '' ? $comment : null, $info !== '' ? $info : null, $from, $to, now()]);
}

/** Newest staff comment for each lead: [lead id => [detail, who, created_at]]. */
function crm_latest_comments(array $ids): array
{
    $out = [];
    foreach (array_chunk(array_map('intval', $ids), 500) as $part) {
        if (!$part) {
            continue;
        }
        $st = db()->query("SELECT a.entity_id, a.detail, a.created_at, COALESCE(u.name, a.author) AS who FROM activity a LEFT JOIN admin_users u ON u.id = a.user_id"
            . " WHERE a.entity = 'enquiry' AND a.action IN ('note', 'update') AND a.detail IS NOT NULL AND a.detail <> '' AND a.entity_id IN (" . implode(',', $part) . ')'
            . ' ORDER BY a.created_at, a.id');
        foreach ($st->fetchAll() as $r) {
            $out[(int)$r['entity_id']] = $r;              // later rows replace earlier ones
        }
    }
    return $out;
}

/** How many enquiries share each phone number: [phone => count], only numbers used more than once. */
function crm_repeat_phones(array $phones): array
{
    $phones = array_values(array_unique(array_filter(array_map('strval', $phones), 'strlen')));
    if (!$phones) {
        return [];
    }
    $st = db()->prepare('SELECT phone, COUNT(*) AS n FROM enquiries WHERE phone IN (' . implode(',', array_fill(0, count($phones), '?')) . ') GROUP BY phone HAVING COUNT(*) > 1');
    $st->execute($phones);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $out[(string)$r['phone']] = (int)$r['n'];
    }
    return $out;
}

// ---------------------------------------------------------------- where "Back" goes
const CRM_BACK_PAGES = ['enquiries', 'enquiry', 'my-day', 'appointments'];
const CRM_BACK_KEYS = ['id', 'back','status', 'q', 'source', 'campaign', 'ad', 'from', 'to', 'assigned', 'due', 'sort', 'dir', 'per', 'page', 'who', 'view'];

/** Turns "enquiries?status=New&page=2" into a safe admin link. Anything unexpected falls back to the enquiries list. */
function crm_back_url(string $back): string
{
    [$page, $query] = array_pad(explode('?', $back, 2), 2, '');
    if (!in_array($page, CRM_BACK_PAGES, true)) {
        return '/admin/enquiries.php';
    }
    parse_str($query, $q);
    $q = array_filter(array_intersect_key($q, array_flip(CRM_BACK_KEYS)), 'is_string');
    return '/admin/' . $page . '.php' . ($q ? '?' . http_build_query($q) : '');
}

/** The current list page, in the form crm_back_url() reads. */
function crm_here(string $page): string
{
    $q = array_filter(array_intersect_key($_GET, array_flip(CRM_BACK_KEYS)), static fn($v) => is_string($v) && $v !== '');
    return $page . ($q ? '?' . http_build_query($q) : '');
}

// ---------------------------------------------------------------- appointments
function crm_open_appointments(int $enquiryId): array
{
    $st = db()->prepare("SELECT * FROM appointments WHERE enquiry_id = ? AND status = 'Scheduled' ORDER BY starts_at");
    $st->execute([$enquiryId]);
    return $st->fetchAll();
}

/**
 * Checks a requested slot.
 * @return array{starts_at?: string, error?: string, can_override?: bool}
 */
function crm_check_slot(string $date, string $time, int $staffId, bool $override, int $ignoreId = 0): array
{
    if (!crm_date($date) || !crm_time($time)) {
        return ['error' => 'Choose both the appointment date and time.'];
    }
    $start = (int)strtotime("$date $time:00");
    if ($start < time()) {
        return ['error' => 'That appointment time has already passed.'];
    }
    $minutes = max(5, (int)crm_setting('slot_minutes'));
    $end = $start + $minutes * 60;
    if (!$override) {
        if (!in_array(date('N', $start), explode(',', crm_setting('visit_days')), true)) {
            return ['error' => date('l', $start) . ' is not a visiting day.', 'can_override' => true];
        }
        if ($time < crm_setting('visit_start') || date('Y-m-d H:i', $end) > $date . ' ' . crm_setting('visit_end')) {
            return ['error' => 'That is outside visiting hours (' . crm_setting('visit_start') . ' to ' . crm_setting('visit_end') . ').', 'can_override' => true];
        }
        $st = db()->prepare("SELECT a.starts_at, a.minutes, e.parent_name, e.child_name FROM appointments a JOIN enquiries e ON e.id = a.enquiry_id"
            . " WHERE a.status = 'Scheduled' AND a.id <> ? AND a.starts_at >= ? AND a.starts_at <= ? AND a.staff_id " . ($staffId ? '= ?' : 'IS NULL'));
        $st->execute(array_merge([$ignoreId, $date . ' 00:00:00', $date . ' 23:59:59'], $staffId ? [$staffId] : []));
        foreach ($st->fetchAll() as $o) {
            $oStart = (int)strtotime($o['starts_at']);
            if ($start < $oStart + (int)$o['minutes'] * 60 && $oStart < $end) {
                return ['error' => 'Double booking: ' . crm_lead_name($o) . ' is already booked at ' . date('g:i a', $oStart) . ($staffId ? ' with the same person.' : ' (nobody assigned).'), 'can_override' => true];
            }
        }
    }
    return ['starts_at' => date('Y-m-d H:i:s', $start), 'minutes' => $minutes];
}

function crm_staff_id($raw): int
{
    $id = (int)$raw;
    return $id > 0 && isset(crm_people()[$id]) ? $id : 0;
}

/** Changes a lead's status on its own (used by appointment outcomes). Writes one timeline entry. */
function crm_move(array $lead, int $userId, string $to, string $comment, string $info, ?string $followUp = null): void
{
    $from = (string)$lead['status'];
    $done = in_array($to, CRM_DONE, true);
    db()->prepare('UPDATE enquiries SET status = ?, next_follow_up = ?, first_contact_at = COALESCE(first_contact_at, ?), updated_at = ? WHERE id = ?')
        ->execute([$to, $done ? null : ($followUp ?? $lead['next_follow_up']), now(), now(), (int)$lead['id']]);
    crm_log((int)$lead['id'], $userId, 'update', $comment, $info, $from !== $to ? $from : null, $from !== $to ? $to : null);
}

/**
 * Records what happened to an appointment and moves the lead along.
 * @return array{ok: bool, message: string, can_override?: bool}
 */
function crm_appointment_action(int $apptId, array $user, array $in): array
{
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM appointments WHERE id = ?');
    $st->execute([$apptId]);
    $a = $st->fetch();
    if (!$a) {
        return ['ok' => false, 'message' => 'That appointment no longer exists.'];
    }
    if ($a['status'] !== 'Scheduled') {
        return ['ok' => false, 'message' => 'That appointment was already marked as ' . strtolower($a['status']) . '.'];
    }
    $st = $pdo->prepare('SELECT * FROM enquiries WHERE id = ?');
    $st->execute([(int)$a['enquiry_id']]);
    $lead = $st->fetch();
    $do = (string)($in['do'] ?? '');
    $comment = clean_text((string)($in['comment'] ?? ''), 2000);
    $label = $a['type'] . ' on ' . crm_when($a['starts_at']);
    $uid = (int)$user['id'];

    if ($do === 'reschedule') {
        $staff = array_key_exists('appt_staff', $in) ? crm_staff_id($in['appt_staff']) : (int)$a['staff_id'];
        $slot = crm_check_slot(trim((string)($in['appt_date'] ?? '')), trim((string)($in['appt_time'] ?? '')), $staff, !empty($in['override']), $apptId);
        if (isset($slot['error'])) {
            return ['ok' => false, 'message' => $slot['error'], 'can_override' => !empty($slot['can_override'])];
        }
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE appointments SET starts_at = ?, minutes = ?, staff_id = ?, updated_at = ? WHERE id = ?')
            ->execute([$slot['starts_at'], $slot['minutes'], $staff ?: null, now(), $apptId]);
        crm_move($lead, $uid, (string)$lead['status'], $comment, $label . ' moved to ' . crm_when($slot['starts_at']));
        $pdo->commit();
        return ['ok' => true, 'message' => 'Moved to ' . crm_when($slot['starts_at']) . '.'];
    }

    $outcomes = ['completed' => 'Completed', 'no_show' => 'No-show', 'cancelled' => 'Cancelled'];
    if (!isset($outcomes[$do])) {
        return ['ok' => false, 'message' => 'Choose what happened.'];
    }
    if ($do !== 'cancelled' && $a['starts_at'] > date('Y-m-d 23:59:59')) {
        return ['ok' => false, 'message' => 'That appointment is on a later day, so it can only be moved or cancelled for now.'];
    }
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE appointments SET status = ?, updated_at = ? WHERE id = ?')->execute([$outcomes[$do], now(), $apptId]);
    $to = (string)$lead['status'];
    $follow = null;
    if (!in_array($to, CRM_DONE, true)) {
        if ($do === 'completed' && $a['type'] === 'Campus visit') {
            $to = 'Campus Visited';
        } elseif ($to === 'Appointment Scheduled' && !crm_open_appointments((int)$lead['id'])) {
            $to = 'Follow up';
        }
        if ($to !== 'Appointment Scheduled' && (!$lead['next_follow_up'] || $lead['next_follow_up'] < date('Y-m-d'))) {
            $follow = date('Y-m-d', strtotime('+1 day'));       // nothing planned any more: bring it up tomorrow
        }
    }
    $words = ['completed' => $a['type'] === 'Campus visit' ? 'visited' : 'completed', 'no_show' => 'no-show', 'cancelled' => 'cancelled'][$do];
    crm_move($lead, $uid, $to, $comment, $label . ': ' . $words . ($follow ? "\nNext follow-up: " . format_date($follow) : ''), $follow);
    $pdo->commit();
    return ['ok' => true, 'message' => crm_lead_name($lead) . ': ' . $words . '.' . ($to !== $lead['status'] ? ' Status is now ' . $to . '.' : '')];
}

// ---------------------------------------------------------------- the one lead update form
/**
 * Saves status, comment, follow-up date, closing reason and a new appointment together, as one timeline entry.
 * @return array{ok: bool, message: string, can_override?: bool}
 */
function crm_update_lead(array $lead, array $user, array $in): array
{
    $pdo = db();
    $id = (int)$lead['id'];
    $uid = (int)$user['id'];
    $old = (string)$lead['status'];
    $new = (string)($in['status'] ?? $old);
    if (!in_array($new, ENQUIRY_STATUSES, true)) {
        return ['ok' => false, 'message' => 'Choose a status.'];
    }
    $changed = $new !== $old;
    $comment = clean_text((string)($in['comment'] ?? ''), 2000);
    $done = in_array($new, CRM_DONE, true);

    $follow = trim((string)($in['next_follow_up'] ?? ''));
    if ($done || $follow === '') {
        $follow = null;
    } elseif (!crm_date($follow)) {
        return ['ok' => false, 'message' => 'That follow-up date is not valid.'];
    } elseif ($follow !== (string)$lead['next_follow_up'] && $follow < date('Y-m-d')) {
        return ['ok' => false, 'message' => 'The next follow-up date is in the past.'];
    }

    $reason = null;
    if (in_array($new, CRM_LOST, true)) {
        $reason = (string)($in['lost_reason'] ?? '');
        if (!in_array($reason, LOST_REASONS, true)) {
            return ['ok' => false, 'message' => 'Choose a reason for ' . ($new === 'Closed' ? 'closing' : 'rejecting') . ' this enquiry.'];
        }
    }

    $appt = null;
    $open = crm_open_appointments($id);
    if ($new === 'Appointment Scheduled') {
        $date = trim((string)($in['appt_date'] ?? ''));
        $time = trim((string)($in['appt_time'] ?? ''));
        if ($date !== '' || $time !== '') {
            $type = (string)($in['appt_type'] ?? '');
            $staff = crm_staff_id($in['appt_staff'] ?? 0);
            $slot = crm_check_slot($date, $time, $staff, !empty($in['override']));
            if (isset($slot['error'])) {
                return ['ok' => false, 'message' => $slot['error'], 'can_override' => !empty($slot['can_override'])];
            }
            $appt = $slot + ['type' => in_array($type, APPT_TYPES, true) ? $type : 'Campus visit', 'staff' => $staff];
        } elseif (!$open) {
            return ['ok' => false, 'message' => 'Choose the appointment date and time.'];
        }
    }

    $followChanged = (string)$follow !== (string)$lead['next_follow_up'];
    $reasonChanged = (string)$reason !== (string)$lead['lost_reason'];
    if (!$changed && $comment === '' && !$followChanged && !$reasonChanged && !$appt) {
        return ['ok' => false, 'message' => 'Nothing to save yet. Change the status, add a comment or set a follow-up date.'];
    }

    $info = [];
    $pdo->beginTransaction();
    try {
        $contacted = $changed || $comment !== '' || $appt;
        $pdo->prepare('UPDATE enquiries SET status = ?, next_follow_up = ?, lost_reason = ?, first_contact_at = COALESCE(first_contact_at, ?), updated_at = ? WHERE id = ?')
            ->execute([$new, $follow, $reason, $contacted ? now() : null, now(), $id]);
        if ($reason !== null && ($changed || $reasonChanged)) {
            $info[] = 'Reason: ' . $reason;
        }
        if ($appt) {
            $pdo->prepare("INSERT INTO appointments (enquiry_id, type, starts_at, minutes, staff_id, status, created_by, created_at, updated_at) VALUES (?,?,?,?,?,'Scheduled',?,?,?)")
                ->execute([$id, $appt['type'], $appt['starts_at'], $appt['minutes'], $appt['staff'] ?: null, $uid, now(), now()]);
            $info[] = $appt['type'] . ' booked: ' . crm_when($appt['starts_at']) . ($appt['staff'] ? ' with ' . crm_people()[$appt['staff']] : '');
        }
        foreach ($open as $o) {                       // keep the appointments page in step with the lead
            $outcome = null;
            if (in_array($new, CRM_LOST, true)) {
                $outcome = 'Cancelled';
            } elseif ($changed && $new === 'Campus Visited' && $o['type'] === 'Campus visit' && $o['starts_at'] <= date('Y-m-d 23:59:59')) {
                $outcome = 'Completed';
            }
            if ($outcome) {
                $pdo->prepare('UPDATE appointments SET status = ?, updated_at = ? WHERE id = ?')->execute([$outcome, now(), (int)$o['id']]);
                $info[] = $o['type'] . ' on ' . crm_when($o['starts_at']) . ': ' . strtolower($outcome);
            }
        }
        if ($followChanged && $follow) {
            $info[] = 'Next follow-up: ' . format_date($follow);
        } elseif ($followChanged && !$done) {
            $info[] = 'Follow-up date removed';
        }
        crm_log($id, $uid, 'update', $comment, implode("\n", $info), $changed ? $old : null, $changed ? $new : null);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    return ['ok' => true, 'message' => crm_lead_name($lead) . ': ' . ($changed ? 'moved to ' . $new : 'saved') . '.'];
}

// ---------------------------------------------------------------- lists used by My day and the morning email
/** @param int|null $userId null = everyone */
function crm_due_leads(?int $userId, string $when): array
{
    $sql = "SELECT * FROM enquiries WHERE status NOT IN ('Admission Confirmed', 'Closed', 'Rejected') AND next_follow_up " . ($when === 'today' ? '= ?' : '< ?')
        . ($userId === null ? '' : ' AND assigned_to = ?') . ' ORDER BY next_follow_up, id';
    $st = db()->prepare($sql);
    $st->execute($userId === null ? [date('Y-m-d')] : [date('Y-m-d'), $userId]);
    return $st->fetchAll();
}

/** Scheduled appointments between two moments, with the lead's details. */
function crm_appointments(?int $staffId, string $from, string $to, bool $openOnly = true, string $dir = 'ASC', int $limit = 300): array
{
    $sql = 'SELECT a.*, e.parent_name, e.child_name, e.phone, e.class_applying, e.status AS lead_status, u.name AS staff_name FROM appointments a'
        . ' JOIN enquiries e ON e.id = a.enquiry_id LEFT JOIN admin_users u ON u.id = a.staff_id WHERE a.starts_at >= ? AND a.starts_at <= ?'
        . ($openOnly ? " AND a.status = 'Scheduled'" : '') . ($staffId === null ? '' : ' AND a.staff_id = ?')
        . ' ORDER BY a.starts_at ' . ($dir === 'DESC' ? 'DESC' : 'ASC') . ' LIMIT ' . $limit;
    $st = db()->prepare($sql);
    $st->execute($staffId === null ? [$from, $to] : [$from, $to, $staffId]);
    return $st->fetchAll();
}

// ---------------------------------------------------------------- reports
/** Leads received in a period, each with 'stage' = the furthest pipeline stage it ever reached (0 to 4). */
function crm_report_leads(string $from, string $to): array
{
    $pdo = db();
    $range = [$from . ' 00:00:00', $to . ' 23:59:59'];
    $st = $pdo->prepare('SELECT id, source, status, assigned_to, lost_reason, campaign_id, campaign_name, ad_id, created_at, first_contact_at FROM enquiries WHERE created_at >= ? AND created_at <= ?');
    $st->execute($range);
    $rank = array_flip(CRM_STAGES);
    $leads = [];
    foreach ($st->fetchAll() as $r) {
        $r['stage'] = $rank[$r['status']] ?? 0;
        $leads[(int)$r['id']] = $r;
    }
    $bump = static function (int $id, int $stage) use (&$leads): void {
        if (isset($leads[$id]) && $stage > $leads[$id]['stage']) {
            $leads[$id]['stage'] = $stage;
        }
    };
    $st = $pdo->prepare("SELECT a.entity_id, a.status_from, a.status_to FROM activity a JOIN enquiries e ON e.id = a.entity_id WHERE a.entity = 'enquiry' AND a.status_to IS NOT NULL AND e.created_at >= ? AND e.created_at <= ?");
    $st->execute($range);
    foreach ($st->fetchAll() as $a) {
        $bump((int)$a['entity_id'], max($rank[$a['status_to']] ?? 0, $rank[$a['status_from']] ?? 0));
    }
    $st = $pdo->prepare('SELECT p.enquiry_id, p.type, p.status FROM appointments p JOIN enquiries e ON e.id = p.enquiry_id WHERE e.created_at >= ? AND e.created_at <= ?');
    $st->execute($range);
    foreach ($st->fetchAll() as $p) {
        $bump((int)$p['enquiry_id'], $p['status'] === 'Completed' && $p['type'] === 'Campus visit' ? 3 : 2);
    }
    return $leads;
}

/** Counts for a group of leads: total, then how many reached each stage or a later one. */
function crm_funnel(array $leads): array
{
    $n = array_fill(0, count(CRM_STAGES), 0);
    foreach ($leads as $l) {
        for ($i = 0; $i <= $l['stage']; $i++) {
            $n[$i]++;
        }
    }
    return $n;
}

function crm_median(array $v): ?float
{
    sort($v);
    $c = count($v);
    if (!$c) {
        return null;
    }
    $m = intdiv($c, 2);
    return $c % 2 ? (float)$v[$m] : ($v[$m - 1] + $v[$m]) / 2;
}
