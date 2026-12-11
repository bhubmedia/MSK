<?php
// Shows a page with its unpublished edits, exactly as it will look once published. Nothing here is public.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/cms.php';
require PRIVATE_DIR . '/site/site.php';
require_role('admin', 'editor');

$path = (string)($_GET['p'] ?? '');
if (!array_key_exists($path, site_pages()) || !cms_ready()) {
    http_response_code(404);
    exit('Nothing to preview.');
}
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');

$html = site_render($path, cms_page_content($path, 'draft'));
// The page uses relative links (../assets/...), so point them at the page's real folder.
$base = '<base href="' . e(site_path()) . e($path === '' ? '' : $path . '/') . '">';
$banner = '<div style="position:fixed;left:0;right:0;bottom:0;z-index:9999;background:#0f172a;color:#fff;font:600 14px/1.4 system-ui,sans-serif;padding:10px 16px;display:flex;gap:12px;justify-content:center;align-items:center;flex-wrap:wrap">'
    . 'Preview of unpublished edits. Visitors do not see this yet.'
    . '<a href="/admin/page-edit.php?p=' . e(rawurlencode($path)) . '" style="color:#fff;background:#c42329;padding:6px 12px;border-radius:6px;text-decoration:none">Back to the editor</a></div>';
$html = preg_replace('/<head>/', '<head>' . "\n  " . $base, $html, 1);
$html = preg_replace('/<\/body>/', $banner . '</body>', $html, 1);
echo $html;
