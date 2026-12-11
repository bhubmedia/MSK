<?php
// Photo and document library (CMS Phase 3). See CMS-PLAN.md.
// Photos live in assets/img as <name>-640.webp and <name>-1280.webp (what pic() expects). Uploads are re-encoded,
// which also strips camera data such as GPS location. Documents (PDF only) live in assets/docs/<name>.pdf.
// File names are always made here from a cleaned name, so an upload can never become a script.
declare(strict_types=1);

const MEDIA_PHOTO_MAX_BYTES = 15 * 1024 * 1024;
const MEDIA_DOC_MAX_BYTES = 10 * 1024 * 1024;
const MEDIA_MAX_PIXELS = 30_000_000;                       // about a 30-megapixel photo
const MEDIA_WIDTHS = [640, 1280];

function media_img_dir(): string { return dirname(PRIVATE_DIR) . '/assets/img'; }
function media_doc_dir(): string { return dirname(PRIVATE_DIR) . '/assets/docs'; }

/** Lowercase words joined by dashes, at most 60 characters. */
function media_slug(string $s): string
{
    return trim(substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-'), 0, 60), '-');
}

/** Every photo the website can use, newest upload first, then the rest by name. [name, alt, width, height, bytes, created_at, uploader] */
function media_photos(): array
{
    $rows = [];
    if (cms_ready()) {
        foreach (db()->query("SELECT m.*, u.name AS uploader FROM cms_media m LEFT JOIN admin_users u ON u.id = m.created_by WHERE m.kind = 'photo'")->fetchAll() as $r) {
            $rows[$r['name']] = $r;
        }
    }
    $out = [];
    foreach (glob(media_img_dir() . '/*-640.webp') ?: [] as $f) {
        $name = substr(basename($f), 0, -9);
        if (!is_file(media_img_dir() . "/$name-1280.webp")) {
            continue;
        }
        $out[] = ($rows[$name] ?? []) + ['name' => $name, 'alt' => '', 'created_at' => '', 'uploader' => null,
            'bytes' => filesize(media_img_dir() . "/$name-1280.webp")];
    }
    usort($out, fn($a, $b) => [$b['created_at'], $a['name']] <=> [$a['created_at'], $b['name']]);
    return $out;
}

/** Uploaded documents, newest first. */
function media_documents(): array
{
    if (!cms_ready()) {
        return [];
    }
    $docs = db()->query("SELECT m.*, u.name AS uploader FROM cms_media m LEFT JOIN admin_users u ON u.id = m.created_by WHERE m.kind = 'document' ORDER BY m.id DESC")->fetchAll();
    return array_values(array_filter($docs, fn($d) => is_file(media_doc_dir() . '/' . $d['name'] . '.pdf')));
}

/** Plain-language message for a failed upload, or null when the file arrived. */
function media_upload_error(array $file, int $max): ?string
{
    $code = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($code === UPLOAD_ERR_NO_FILE) {
        return 'Choose a file first.';
    }
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE || (int)($file['size'] ?? 0) > $max) {
        return 'The file is too large. The limit is ' . intdiv($max, 1024 * 1024) . ' MB.';
    }
    if ($code !== UPLOAD_ERR_OK || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
        return 'The upload did not finish. Please try again.';
    }
    return null;
}

/** A free name: $base, else $base-2, $base-3, ... */
function media_free_name(string $base, callable $taken): string
{
    $name = $base;
    for ($i = 2; $taken($name); $i++) {
        $name = $base . '-' . $i;
    }
    return $name;
}

/**
 * Saves an uploaded photo as WebP in the sizes the website uses.
 * @return array{0:?string,1:?string} [saved name, error]
 */
function media_save_photo(array $file, string $name, string $alt, int $userId): array
{
    if (!function_exists('imagewebp') || !function_exists('imagecreatefromjpeg')) {
        return [null, 'This server cannot convert photos yet. Ask the web host to switch on PHP\'s GD extension with WebP (see Website > System check).'];
    }
    if ($err = media_upload_error($file, MEDIA_PHOTO_MAX_BYTES)) {
        return [null, $err];
    }
    $alt = clean_line($alt, 200);
    if ($alt === '') {
        return [null, 'Describe what the photo shows. It is read out to people who cannot see it.'];
    }
    $tmp = (string)$file['tmp_name'];
    $info = @getimagesize($tmp);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        return [null, 'That file is not a JPG, PNG or WebP photo.'];
    }
    [$w, $h] = $info;
    if ($w * $h > MEDIA_MAX_PIXELS) {
        return [null, 'The photo is too big to process (' . $w . ' x ' . $h . ' pixels). Save a smaller copy, about 3000 pixels wide, and upload that.'];
    }
    if ($w < 400) {
        return [null, 'The photo is too small (' . $w . ' pixels wide). Use one at least 1280 pixels wide so it looks sharp.'];
    }
    @ini_set('memory_limit', '256M');
    $src = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
        IMAGETYPE_PNG => @imagecreatefrompng($tmp),
        IMAGETYPE_WEBP => @imagecreatefromwebp($tmp),
    };
    if (!$src) {
        return [null, 'The photo could not be read. It may be damaged; try saving it again as a JPG.'];
    }
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {   // phones store "rotate me" separately
        $turn = [3 => 180, 6 => -90, 8 => 90][(int)(@exif_read_data($tmp)['Orientation'] ?? 1)] ?? 0;
        if ($turn && ($r = imagerotate($src, $turn, 0))) {
            imagedestroy($src);
            $src = $r;
            [$w, $h] = [imagesx($src), imagesy($src)];
        }
    }

    $base = media_slug($name !== '' ? $name : pathinfo((string)($file['name'] ?? ''), PATHINFO_FILENAME)) ?: 'photo';
    $name = media_free_name($base, fn($n) => is_file(media_img_dir() . "/$n-640.webp"));
    $written = [];
    foreach (MEDIA_WIDTHS as $target) {
        $tw = min($target, $w);
        $th = max(1, (int)round($h * $tw / $w));
        $dst = imagecreatetruecolor($tw, $th);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $w, $h);
        $out = media_img_dir() . "/$name-$target.webp";
        $part = $out . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $ok = imagewebp($dst, $part, 78) && @rename($part, $out);
        imagedestroy($dst);
        if (!$ok) {
            @unlink($part);
            array_map('unlink', $written);
            imagedestroy($src);
            return [null, 'The photo could not be saved. Check that assets/img is writable (Website > System check).'];
        }
        $written[] = $out;
    }
    imagedestroy($src);
    db()->prepare('INSERT INTO cms_media (kind, name, alt, width, height, bytes, created_by, created_at) VALUES (?,?,?,?,?,?,?,?)')
        ->execute(['photo', $name, $alt, $w, $h, filesize(media_img_dir() . "/$name-1280.webp"), $userId, now()]);
    log_activity('cms', 0, $userId, 'upload', 'Photo ' . $name);
    return [$name, null];
}

/**
 * Saves an uploaded PDF.
 * @return array{0:?string,1:?string} [saved name, error]
 */
function media_save_document(array $file, string $name, string $title, int $userId): array
{
    if ($err = media_upload_error($file, MEDIA_DOC_MAX_BYTES)) {
        return [null, $err];
    }
    $title = clean_line($title, 200);
    if ($title === '') {
        return [null, 'Give the document a title, for example "Fee structure 2027-28".'];
    }
    $tmp = (string)$file['tmp_name'];
    if ((string)@file_get_contents($tmp, false, null, 0, 5) !== '%PDF-') {
        return [null, 'Only PDF files can be uploaded as documents.'];
    }
    if (!is_dir(media_doc_dir()) && !@mkdir(media_doc_dir(), 0755, true)) {
        return [null, 'Could not create the assets/docs folder. Check that the website folder is writable.'];
    }
    $base = media_slug($name !== '' ? $name : $title) ?: 'document';
    $name = media_free_name($base, fn($n) => is_file(media_doc_dir() . "/$n.pdf"));
    if (!@move_uploaded_file($tmp, media_doc_dir() . "/$name.pdf")) {
        return [null, 'The document could not be saved. Check that assets/docs is writable.'];
    }
    db()->prepare('INSERT INTO cms_media (kind, name, alt, bytes, created_by, created_at) VALUES (?,?,?,?,?,?)')
        ->execute(['document', $name, $title, filesize(media_doc_dir() . "/$name.pdf"), $userId, now()]);
    log_activity('cms', 0, $userId, 'upload', 'Document ' . $name);
    return [$name, null];
}

/**
 * Where a photo or document is used: page labels, plus "page design" for templates and design-option pages.
 * Checks live and draft content of every page, the imported posts, the templates and the static pages in the site root.
 * ponytail: reads every page on each call; fine for the admin's delete button.
 */
function media_used(string $kind, string $name): array
{
    $needle = $kind === 'photo' ? $name : 'assets/docs/' . $name . '.pdf';
    // a photo is used when a field holds exactly its name, or post text shows it as ![...](name)
    $hit = fn(string $s) => $kind === 'photo' ? (str_contains($s, '"' . $name . '"') || str_contains($s, '](' . $name . ')')) : str_contains($s, $needle);
    $used = [];
    foreach (site_pages() as $path => $tpl) {
        foreach (['published', 'draft'] as $which) {
            if ($hit(json_encode(cms_page_content($path, $which), JSON_UNESCAPED_SLASHES))) {
                $used[] = ($tpl === 'post' ? 'Blog: ' . cms_page_content($path)['title'] : cms_page_def($path)['label']) . ($which === 'draft' ? ' (unpublished edits)' : '');
                break;
            }
        }
    }
    $design = array_merge(glob(PRIVATE_DIR . '/site/pages/*.php') ?: [], [PRIVATE_DIR . '/site/layout.php', PRIVATE_DIR . '/site/site.php'], glob(dirname(PRIVATE_DIR) . '/*.html') ?: []);
    foreach ($design as $f) {
        $s = (string)file_get_contents($f);
        if (str_contains($s, "assets/img/$name-") || str_contains($s, "'$name'") || ($kind === 'document' && str_contains($s, $needle))) {
            $used[] = 'Page design (' . basename($f) . ')';
        }
    }
    return array_values(array_unique($used));
}

/** Deletes an unused photo or document. Returns an error, or null. */
function media_delete(string $kind, string $name, int $userId): ?string
{
    if (!preg_match('/^[a-z0-9-]+$/', $name)) {
        return 'Not found.';
    }
    if ($used = media_used($kind, $name)) {
        return 'Still used on: ' . implode(', ', $used) . '. Change those first.';
    }
    $files = $kind === 'photo' ? array_map(fn($w) => media_img_dir() . "/$name-$w.webp", MEDIA_WIDTHS) : [media_doc_dir() . "/$name.pdf"];
    foreach ($files as $f) {
        if (is_file($f) && !@unlink($f)) {
            return 'Could not delete ' . basename($f) . '.';
        }
    }
    db()->prepare('DELETE FROM cms_media WHERE kind = ? AND name = ?')->execute([$kind, $name]);
    log_activity('cms', 0, $userId, 'delete', ucfirst($kind) . ' ' . $name);
    return null;
}

/** The photo picker dialog for the page editor: a searchable grid. Buttons with data-pick open it for an input. */
function media_picker(): string
{
    $html = '<dialog id="photo-picker" style="width:min(960px,94vw);border:0;border-radius:12px;padding:0">'
        . '<div style="position:sticky;top:0;background:#fff;padding:14px 16px;border-bottom:1px solid #eee;display:flex;gap:10px;align-items:center">'
        . '<strong style="flex:1">Choose a photo</strong><input type="search" id="photo-filter" placeholder="Search by name" aria-label="Search photos by name" style="max-width:240px">'
        . '<a class="btn" href="/admin/media.php" target="_blank" rel="noopener">Upload new</a><button type="button" class="btn" data-close>Close</button></div>'
        . '<div id="photo-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;padding:16px">';
    foreach (media_photos() as $p) {
        $html .= '<button type="button" data-name="' . e($p['name']) . '" data-alt="' . e($p['alt']) . '" style="border:1px solid #e5e7eb;border-radius:8px;background:#fff;padding:6px;text-align:left;cursor:pointer">'
            . '<img src="/assets/img/' . e($p['name']) . '-640.webp" alt="" loading="lazy" style="width:100%;aspect-ratio:16/10;object-fit:cover;border-radius:4px;display:block">'
            . '<span class="small mono" style="display:block;margin-top:4px;word-break:break-all">' . e($p['name']) . '</span></button>';
    }
    return $html . '</div></dialog>' . <<<'JS'
<script>
(() => {
  const dlg = document.getElementById('photo-picker'); let target = null;
  const altFor = input => [input.name.replace(/\[image\]$/, '[alt]'), input.name.replace(/image$/, 'alt'), input.name + '_alt']
    .map(n => n !== input.name && document.querySelector('[name="' + CSS.escape(n) + '"]')).find(Boolean);
  const show = input => { const img = document.getElementById(input.id + '_thumb'); if (img) img.src = input.value ? '/assets/img/' + input.value + '-640.webp' : ''; };
  document.addEventListener('click', e => {
    const open = e.target.closest('[data-pick]');
    if (open) { target = document.getElementById(open.dataset.pick); dlg.showModal(); document.getElementById('photo-filter').focus(); return; }
    const pick = e.target.closest('#photo-grid button');
    if (pick && target) {
      target.value = pick.dataset.name; show(target);
      const alt = altFor(target); if (alt && pick.dataset.alt) alt.value = pick.dataset.alt;
      dlg.close(); target.focus();
    }
    if (e.target.closest('[data-close]')) dlg.close();
  });
  document.addEventListener('change', e => { if (e.target.matches('input[data-photo]')) show(e.target); });
  document.getElementById('photo-filter').addEventListener('input', e => {
    const q = e.target.value.trim().toLowerCase();
    document.querySelectorAll('#photo-grid button').forEach(b => { b.hidden = q !== '' && !b.dataset.name.includes(q); });
  });
})();
</script>
JS;
}
