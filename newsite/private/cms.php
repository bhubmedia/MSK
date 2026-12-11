<?php
// Website CMS: field lists, the generic form field renderer and validator, and site-wide settings.
// Every editable thing is described by a field list, so one renderer and one validator serve every form.
// See CMS-PLAN.md.
declare(strict_types=1);

/*
 * Field keys: key, label, type, group, max, required, default, hint, pattern (+ pattern_hint).
 * Types: text, textarea, email, digits (phone numbers, kept as digits only), url (https only),
 * date (YYYY-MM-DD), checkbox ('1' or ''), image (name of a photo in assets/img), markdown (post text, see md()).
 */
const CMS_SETTINGS_FIELDS = [
    ['key' => 'school_name', 'group' => 'School', 'label' => 'School name', 'type' => 'text', 'max' => 120, 'required' => true,
     'default' => 'Meridian School Kompally'],
    ['key' => 'trust_name', 'group' => 'School', 'label' => 'Trust name', 'type' => 'text', 'max' => 160,
     'default' => 'M/s Future Frontiers Educational Trust'],
    ['key' => 'footer_tagline', 'group' => 'School', 'label' => 'Footer tagline', 'type' => 'text', 'max' => 160,
     'default' => '6-acre campus • Safe transport • World-class infrastructure'],

    ['key' => 'admissions_year', 'group' => 'Admissions', 'label' => 'Admissions year', 'type' => 'text', 'max' => 9, 'required' => true,
     'default' => '2027-28', 'pattern' => '/^\d{4}-\d{2}$/', 'pattern_hint' => 'Write it like 2027-28.',
     'hint' => 'Shown on every "Admissions open" banner and button.'],

    ['key' => 'address', 'group' => 'Contact', 'label' => 'Address', 'type' => 'textarea', 'max' => 300, 'required' => true,
     'default' => 'Survey No 108 and 109/B, opposite Subiksha Towers, Satyam Enclave, Kompally, Hyderabad, Telangana 500014'],
    ['key' => 'phone_display', 'group' => 'Contact', 'label' => 'Phone number as shown', 'type' => 'text', 'max' => 30, 'required' => true,
     'default' => '+91 911 444 2345'],
    ['key' => 'phone_number', 'group' => 'Contact', 'label' => 'Phone number for tap-to-call', 'type' => 'digits', 'required' => true,
     'default' => '919114442345', 'hint' => 'Country code first, digits only, for example 919114442345.'],
    ['key' => 'whatsapp_number', 'group' => 'Contact', 'label' => 'WhatsApp number', 'type' => 'digits', 'required' => true,
     'default' => '919114442345', 'hint' => 'Country code first, digits only.'],
    ['key' => 'email', 'group' => 'Contact', 'label' => 'Email', 'type' => 'email', 'max' => 190, 'required' => true,
     'default' => 'connect@meridiankompally.com'],
    ['key' => 'parent_login_url', 'group' => 'Contact', 'label' => 'Parent login link', 'type' => 'url', 'max' => 300,
     'default' => 'https://schoolknot.com/parent/meridian_kompally_school.php'],

    ['key' => 'facebook_url', 'group' => 'Social media', 'label' => 'Facebook', 'type' => 'url', 'max' => 300,
     'default' => 'https://www.facebook.com/share/1AWhtkB89x/'],
    ['key' => 'instagram_url', 'group' => 'Social media', 'label' => 'Instagram', 'type' => 'url', 'max' => 300,
     'default' => 'https://www.instagram.com/meridianschool_kompally/'],
    ['key' => 'youtube_url', 'group' => 'Social media', 'label' => 'YouTube', 'type' => 'url', 'max' => 300,
     'default' => 'https://www.youtube.com/@MeridianSchoolKompally'],
    ['key' => 'linkedin_url', 'group' => 'Social media', 'label' => 'LinkedIn', 'type' => 'url', 'max' => 300,
     'default' => 'https://www.linkedin.com/company/meridian-school-kompally/'],
    ['key' => 'x_url', 'group' => 'Social media', 'label' => 'X (Twitter)', 'type' => 'url', 'max' => 300,
     'default' => 'https://x.com/MeridianKompaly'],
];

/**
 * Cleans one submitted value for a field.
 * @return array{0:string,1:?string} [clean value, error message or null]
 */
function cms_clean(array $f, string $raw): array
{
    $type = $f['type'];
    if ($type === 'checkbox') {
        return [$raw !== '' ? '1' : '', null];
    }
    $max = (int)($f['max'] ?? 500);
    $value = in_array($type, ['textarea', 'markdown'], true) ? clean_text($raw, $max) : clean_line($raw, $max);
    $label = $f['label'];

    if ($value === '') {
        return ['', empty($f['required']) ? null : $label . ' is required.'];
    }
    switch ($type) {
        case 'email':
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                return [$value, $label . ' must be a valid email address.'];
            }
            break;
        case 'digits':
            $value = preg_replace('/\D+/', '', $value) ?? '';
            if (strlen($value) < 10 || strlen($value) > 15) {
                return [$value, $label . ' must be 10 to 15 digits, country code first.'];
            }
            break;
        case 'date':
            $d = DateTime::createFromFormat('!Y-m-d', $value);
            if (!$d || $d->format('Y-m-d') !== $value) {
                return [$value, $label . ' must be a date.'];
            }
            break;
        case 'image':
            if (!preg_match('/^[a-z0-9-]+$/', $value) || !is_file(dirname(PRIVATE_DIR) . '/assets/img/' . $value . '-640.webp')) {
                return [$value, $label . ': no photo called "' . $value . '" on the website.'];
            }
            break;
        case 'url':
            $scheme = strtolower((string)parse_url($value, PHP_URL_SCHEME));
            if (!filter_var($value, FILTER_VALIDATE_URL) || $scheme !== 'https') {
                return [$value, $label . ' must be a full link starting with https://'];
            }
            break;
    }
    if (!empty($f['pattern']) && !preg_match($f['pattern'], $value)) {
        return [$value, $label . ': ' . ($f['pattern_hint'] ?? 'not in the expected format.')];
    }
    return [$value, null];
}

/** One labelled form control for a field. Values are always escaped. */
function cms_field_html(array $f, string $value, ?string $error = null): string
{
    $id = 'f_' . $f['key'];
    $name = e($f['key']);
    $req = empty($f['required']) ? '' : ' required';
    $max = isset($f['max']) ? ' maxlength="' . (int)$f['max'] . '"' : '';
    $hintId = $id . '_hint';
    $describedBy = (!empty($f['hint']) || $error) ? ' aria-describedby="' . $hintId . '"' : '';
    $invalid = $error ? ' aria-invalid="true"' : '';
    $attrs = ' id="' . $id . '" name="' . $name . '"' . $req . $max . $describedBy . $invalid;

    if ($f['type'] === 'checkbox') {
        return '<div class="row"><label style="display:flex;gap:8px;align-items:center;font-weight:600"><input type="checkbox" id="' . $id . '" name="' . $name . '" value="1"'
            . ($value !== '' ? ' checked' : '') . $describedBy . '> ' . e($f['label']) . '</label>'
            . (!empty($f['hint']) ? '<div id="' . $hintId . '" class="small">' . e($f['hint']) . '</div>' : '') . '</div>';
    }
    if ($f['type'] === 'image') {
        $control = '<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">'
            . '<img id="' . $id . '_thumb" src="' . ($value !== '' ? '/assets/img/' . e($value) . '-640.webp' : '') . '" alt="" style="width:96px;height:60px;object-fit:cover;border-radius:6px;background:#f1f5f9;flex:none">'
            . '<input type="text"' . $attrs . ' value="' . e($value) . '" data-photo spellcheck="false" style="flex:1;min-width:160px;width:auto">'
            . '<button type="button" class="btn" data-pick="' . $id . '">Choose photo</button></div>';
    } elseif ($f['type'] === 'textarea' || $f['type'] === 'markdown') {
        $control = '<textarea' . $attrs . ' rows="3"' . ($f['type'] === 'markdown' ? ' class="mono" style="font-size:13px;line-height:1.55"' : '') . '>' . e($value) . '</textarea>';
    } else {
        $type = ['email' => 'email', 'url' => 'url', 'digits' => 'tel', 'date' => 'date'][$f['type']] ?? 'text';
        $extra = $f['type'] === 'digits' ? ' inputmode="numeric"' : '';
        $control = '<input type="' . $type . '"' . $attrs . $extra . ' value="' . e($value) . '">';
    }
    $hint = '';
    if ($error || !empty($f['hint'])) {
        $hint = '<div id="' . $hintId . '" class="small"' . ($error ? ' style="color:#b91c1c"' : '') . '>' . e($error ?? $f['hint']) . '</div>';
    }
    return '<div class="row"><label class="l" for="' . $id . '">' . e($f['label']) . (empty($f['required']) ? '' : ' *') . '</label>'
        . $control . $hint . '</div>';
}

/** True once the Database update has created the CMS tables. */
function cms_ready(): bool
{
    static $ready = null;
    if ($ready === null) {
        try {
            db()->query('SELECT k FROM cms_settings LIMIT 1');
            db()->query('SELECT id FROM cms_revisions LIMIT 1');
            db()->query('SELECT id FROM cms_media LIMIT 1');
            $ready = true;
        } catch (Throwable $ex) {
            $ready = false;
        }
    }
    return $ready;
}

/** All site settings: saved values over the defaults. */
function cms_settings(): array
{
    $out = [];
    foreach (CMS_SETTINGS_FIELDS as $f) {
        $out[$f['key']] = (string)($f['default'] ?? '');
    }
    if (cms_ready()) {
        foreach (db()->query('SELECT k, v FROM cms_settings')->fetchAll() as $r) {
            if (array_key_exists($r['k'], $out)) {
                $out[$r['k']] = (string)$r['v'];
            }
        }
    }
    return $out;
}

/**
 * Validates every settings field and saves them only if all are valid.
 * @return array{values:array, errors:array, changed:string[]}
 */
function cms_save_settings(array $post, int $userId): array
{
    $current = cms_settings();
    $values = [];
    $errors = [];
    foreach (CMS_SETTINGS_FIELDS as $f) {
        [$v, $err] = cms_clean($f, (string)($post[$f['key']] ?? ''));
        $values[$f['key']] = $v;
        if ($err) {
            $errors[$f['key']] = $err;
        }
    }
    $changed = [];
    if ($errors) {
        return ['values' => $values, 'errors' => $errors, 'changed' => $changed];
    }
    $pdo = db();
    $pdo->beginTransaction();
    $del = $pdo->prepare('DELETE FROM cms_settings WHERE k = ?');
    $ins = $pdo->prepare('INSERT INTO cms_settings (k, v, updated_by, updated_at) VALUES (?,?,?,?)');
    foreach ($values as $k => $v) {
        if ($v !== $current[$k]) {
            $del->execute([$k]);
            $ins->execute([$k, $v, $userId, now()]);
            $changed[] = $k;
        }
    }
    $pdo->commit();
    if ($changed) {
        log_activity('cms', 0, $userId, 'settings', 'Changed: ' . implode(', ', $changed));
    }
    return ['values' => $values, 'errors' => [], 'changed' => $changed];
}

// ====================================================================== pages
/*
 * Each page template has a field file, private/site/fields/<template>.php, returning
 * ['label' => 'About', 'fields' => [...]]. Field defaults are the page's current wording.
 * Extra field types for pages:
 *   lines  - textarea, one item per line (simple bullet lists)
 *   list   - repeating items: 'fields' => subfields, 'add' => bool (extra blank slots), 'item' => 'Leader'.
 *            Subfields of type 'fixed' (such as a card's link) are kept from the saved item and never posted.
 *            Every item can be hidden (show) and re-ordered (order).
 * In any text, {year} becomes the admissions year from Website settings.
 */

/** ['label' => ..., 'fields' => [...]] for a page path. */
function cms_page_def(string $path): array
{
    static $cache = [];
    if (!isset($cache[$path])) {
        $tpl = site_pages()[$path];
        $def = require PRIVATE_DIR . '/site/fields/' . $tpl . '.php';
        $seed = PRIVATE_DIR . '/site/posts/' . substr($path, 5) . '.php';
        if ($tpl === 'post' && is_file($seed)) {              // an imported post: its old wording is the default
            $values = require $seed;
            foreach ($def['fields'] as &$f) {
                $f['default'] = $values[$f['key']] ?? $f['default'] ?? '';
            }
            unset($f);
        }
        $cache[$path] = $def;
    }
    return $cache[$path];
}

/** Field defaults for a page. */
function cms_page_defaults(string $path): array
{
    $out = [];
    foreach (cms_page_def($path)['fields'] as $f) {
        $out[$f['key']] = $f['default'] ?? ($f['type'] === 'list' ? [] : '');
    }
    return $out;
}

function cms_page_row(string $path): ?array
{
    if (!cms_ready()) {
        return null;
    }
    $st = db()->prepare('SELECT p.*, u.name AS draft_name FROM cms_pages p LEFT JOIN admin_users u ON u.id = p.draft_by WHERE p.path = ?');
    $st->execute([$path]);
    return $st->fetch() ?: null;
}

/** Saved revision content, or null. */
function cms_revision(int $id, string $path): ?array
{
    $st = db()->prepare('SELECT content FROM cms_revisions WHERE id = ? AND path = ?');
    $st->execute([$id, $path]);
    $json = $st->fetchColumn();
    return $json === false ? null : (json_decode((string)$json, true) ?: null);
}

/**
 * Page content: 'published' (what is live), or 'draft' (unpublished edits, falling back to published).
 * Saved values sit over the defaults, so a field added to a template later still has its default.
 */
function cms_page_content(string $path, string $which = 'published'): array
{
    $content = cms_page_defaults($path);
    $row = cms_page_row($path);
    $saved = null;
    if ($row && $which === 'draft' && $row['draft'] !== null) {
        $saved = json_decode((string)$row['draft'], true);
    } elseif ($row && $row['published_rev']) {
        $saved = cms_revision((int)$row['published_rev'], $path);
    }
    foreach ((array)$saved as $k => $v) {
        if (array_key_exists($k, $content)) {
            $content[$k] = $v;
        }
    }
    return $content;
}

/** Content ready for a template: hidden list items dropped, {year} filled in. */
function cms_for_template(array $content, array $settings): array
{
    $fill = function ($v) use (&$fill, $settings) {
        if (is_array($v)) {
            return array_map($fill, $v);
        }
        return str_replace('{year}', $settings['admissions_year'], (string)$v);
    };
    foreach ($content as $k => $v) {
        if (is_array($v)) {
            $v = array_values(array_filter($v, fn($item) => !isset($item['show']) || $item['show']));
        }
        $content[$k] = $fill($v);
    }
    return $content;
}

/**
 * Validates a posted page form against the field list.
 * @return array{0:array,1:array} [clean content, errors keyed by input name]
 */
function cms_clean_page(string $path, array $post, array $current): array
{
    $content = [];
    $errors = [];
    foreach (cms_page_def($path)['fields'] as $f) {
        $k = $f['key'];
        if ($f['type'] !== 'list') {
            [$content[$k], $err] = cms_clean_value($f, (string)($post[$k] ?? ''));
            if ($err) {
                $errors[$k] = $err;
            }
            continue;
        }
        $items = [];
        $rows = is_array($post[$k] ?? null) ? $post[$k] : [];
        foreach ($rows as $i => $row) {
            if (!is_array($row) || !is_int($i) || $i < 0 || $i > 199) {
                continue;
            }
            $item = [];
            $blank = true;
            foreach ($f['fields'] as $sf) {
                if ($sf['type'] === 'fixed') {
                    $item[$sf['key']] = (string)($current[$k][$i][$sf['key']] ?? '');
                    continue;
                }
                [$item[$sf['key']], ] = cms_clean_value(['required' => false] + $sf, (string)($row[$sf['key']] ?? ''));
                $blank = $blank && $item[$sf['key']] === '';
            }
            if ($blank && !isset($current[$k][$i])) {
                continue;                                   // an unused empty slot
            }
            foreach ($f['fields'] as $sf) {                 // now check required subfields, for items that are in use
                if ($sf['type'] !== 'fixed') {
                    [, $err] = cms_clean_value($sf, $item[$sf['key']]);
                    if ($err) {
                        $errors[$k . '.' . $i . '.' . $sf['key']] = ($f['item'] ?? 'Item') . ' ' . ($i + 1) . ': ' . $err;
                    }
                }
            }
            $item['show'] = !empty($row['show']);
            $item['_order'] = (int)($row['order'] ?? $i + 1) * 100 + $i;
            $items[] = $item;
        }
        usort($items, fn($a, $b) => $a['_order'] <=> $b['_order']);
        foreach ($items as &$item) {
            unset($item['_order']);
        }
        unset($item);
        $content[$k] = $items;
    }
    return [$content, $errors];
}

/** cms_clean() plus the lines type. */
function cms_clean_value(array $f, string $raw): array
{
    if ($f['type'] === 'lines') {
        $lines = array_filter(array_map(fn($l) => clean_line($l, 300), preg_split('/\R/', $raw) ?: []), fn($l) => $l !== '');
        $value = implode("\n", $lines);
        return [$value, ($value === '' && !empty($f['required'])) ? $f['label'] . ' is required.' : null];
    }
    return cms_clean(['type' => $f['type'] === 'lines' ? 'textarea' : $f['type'], 'max' => $f['max'] ?? 2000] + $f, $raw);
}

/** The edit form fields for a page (without the <form> tag). */
function cms_page_form(string $path, array $content, array $errors): string
{
    $html = '';
    $group = null;
    foreach (cms_page_def($path)['fields'] as $f) {
        $g = $f['group'] ?? 'Page';
        if ($g !== $group) {
            $html .= ($group === null ? '' : '</fieldset></div>')
                . '<div class="card" style="margin-bottom:16px"><fieldset style="border:0;margin:0;padding:0"><legend><h3 style="margin:0 0 12px">' . e($g) . '</h3></legend>';
            $group = $g;
        }
        if ($f['type'] !== 'list') {
            $html .= cms_input($f, $f['key'], 'f_' . $f['key'], (string)$content[$f['key']], $errors[$f['key']] ?? null);
            continue;
        }
        $items = (array)$content[$f['key']];
        $slots = count($items) + (!empty($f['add']) ? 2 : 0);
        if (!empty($f['hint'])) {
            $html .= '<p class="small" style="margin:0 0 10px">' . e($f['hint']) . '</p>';
        }
        for ($i = 0; $i < $slots; $i++) {
            $item = $items[$i] ?? null;
            $base = $f['key'] . '[' . $i . ']';
            $idBase = 'f_' . $f['key'] . '_' . $i;
            $title = $item ? (string)($item[$f['fields'][0]['key']] ?? '') : 'New ' . strtolower($f['item'] ?? 'item') . ' (leave empty to skip)';
            $hasError = (bool)array_filter(array_keys($errors), fn($ek) => str_starts_with((string)$ek, $f['key'] . '.' . $i . '.'));
            $html .= '<details class="card" style="margin:0 0 10px;padding:12px 14px"' . ($hasError ? ' open' : '') . '><summary style="cursor:pointer;font-weight:600">'
                . e(($f['item'] ?? 'Item') . ' ' . ($i + 1) . ': ' . ($title !== '' ? $title : '(empty)'))
                . ($item && empty($item['show']) && isset($item['show']) ? ' <span class="pill p-pending">Hidden</span>' : '') . '</summary><div style="margin-top:12px">';
            foreach ($f['fields'] as $sf) {
                if ($sf['type'] === 'fixed') {
                    if (!empty($item[$sf['key']])) {
                        $html .= '<p class="small">' . e($sf['label']) . ': <span class="mono">' . e($item[$sf['key']]) . '</span> (set in the page design)</p>';
                    }
                    continue;
                }
                $html .= cms_input($sf, $base . '[' . $sf['key'] . ']', $idBase . '_' . $sf['key'], (string)($item[$sf['key']] ?? ''),
                    $errors[$f['key'] . '.' . $i . '.' . $sf['key']] ?? null, $item === null);
            }
            $show = $item === null || !isset($item['show']) || $item['show'];
            $html .= '<div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap">'
                . '<label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="' . e($base) . '[show]" value="1"' . ($show ? ' checked' : '') . '> Show on page</label>'
                . '<label style="display:flex;gap:6px;align-items:center">Position <input type="number" name="' . e($base) . '[order]" value="' . ($i + 1) . '" min="1" max="200" style="width:70px"></label>'
                . '</div></div></details>';
        }
    }
    return $html . '</fieldset></div>';
}

/** One labelled input with a custom name (list subfields use name[i][key]). */
function cms_input(array $f, string $name, string $id, string $value, ?string $error, bool $optional = false): string
{
    $f2 = $f + ['key' => ''];
    if ($optional) {
        unset($f2['required']);
    }
    if ($f['type'] === 'lines') {
        $f2['type'] = 'textarea';
        $f2['hint'] = trim(($f['hint'] ?? '') . ' One item per line.');
    }
    $html = cms_field_html(['key' => '__'] + $f2, $value, $error);
    $rows = in_array($f['type'], ['textarea', 'lines', 'markdown'], true) ? max(3, min($f['type'] === 'markdown' ? 30 : 12, substr_count($value, "\n") + 2 + intdiv(strlen($value), 90))) : 0;
    $html = str_replace(['id="f___"', 'name="__"', 'for="f___"', 'f____hint', 'f____thumb', 'data-pick="f___"'],
        ['id="' . e($id) . '"', 'name="' . e($name) . '"', 'for="' . e($id) . '"', e($id) . '_hint', e($id) . '_thumb', 'data-pick="' . e($id) . '"'], $html);
    return $rows ? str_replace('rows="3"', 'rows="' . $rows . '"', $html) : $html;
}

/** Saves unpublished edits. */
function cms_save_draft(string $path, array $content, int $userId): void
{
    $pdo = db();
    $json = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $exists = cms_page_row($path) !== null;
    if ($exists) {
        $pdo->prepare('UPDATE cms_pages SET draft = ?, draft_by = ?, draft_at = ? WHERE path = ?')->execute([$json, $userId, now(), $path]);
    } else {
        $pdo->prepare('INSERT INTO cms_pages (path, draft, draft_by, draft_at) VALUES (?,?,?,?)')->execute([$path, $json, $userId, now()]);
    }
}

/**
 * Makes $content live: writes the page's index.html, then records the version.
 * @return string|null error message, or null when published
 */
function cms_publish(string $path, array $content, int $userId, string $note, bool $clearDraft = true): ?string
{
    $isPost = site_pages()[$path] === 'post';
    if ($isPost && empty($content['show'])) {
        site_remove($path);                                   // hidden: off the website, but kept in the CMS
    } elseif ($err = site_write($path, site_render($path, $content))) {
        return $err;
    }
    $pdo = db();
    $pdo->prepare('INSERT INTO cms_revisions (path, content, note, created_by, created_at) VALUES (?,?,?,?,?)')
        ->execute([$path, json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $note, $userId, now()]);
    $rev = (int)$pdo->lastInsertId();
    if (cms_page_row($path)) {
        $pdo->prepare('UPDATE cms_pages SET published_rev = ?' . ($clearDraft ? ', draft = NULL, draft_by = NULL, draft_at = NULL' : '') . ' WHERE path = ?')->execute([$rev, $path]);
    } else {
        $pdo->prepare('INSERT INTO cms_pages (path, published_rev) VALUES (?,?)')->execute([$path, $rev]);
    }
    log_activity('cms', $rev, $userId, 'publish', '/' . $path . ': ' . $note);
    return site_sitemap();                                   // new date (or new/hidden post) in the sitemap
}

/**
 * Rewrites every CMS page from its published content (after Website settings change, since every page shows them).
 * @return string[] errors
 */
function cms_republish_all(): array
{
    $errors = [];
    $live = array_column(site_posts(), 'path', 'path');
    foreach (site_pages() as $path => $tpl) {
        if ($tpl === 'post' && !isset($live[$path])) {
            site_remove($path);
        } elseif ($err = site_write($path, site_render($path))) {
            $errors[] = $err;
        }
    }
    if ($err = site_sitemap()) {
        $errors[] = $err;
    }
    return $errors;
}
