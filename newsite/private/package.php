<?php
// Makes the folder to upload to GoDaddy, without design drafts, tools or local files.
//   Review copy:  php private/package.php /newsite/     -> E:\Websites\MSKNewSite-upload-newsite
//   Main site:    php private/package.php /             -> E:\Websites\MSKNewSite-upload
// A subfolder copy is built in review mode: hidden from Google, Google Ads tags off, 404 page and .htaccess pointing into the folder.
// The pages in this folder are rebuilt normally afterwards, so local work is unchanged.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
$root = dirname(__DIR__);
$path = '/' . trim($argv[1] ?? '/newsite/', '/') . '/';
$path = $path === '//' ? '/' : $path;
$review = $path !== '/';
$out = $argv[2] ?? dirname($root) . DIRECTORY_SEPARATOR . 'MSKNewSite-upload' . ($review ? '-' . trim(str_replace('/', '-', $path), '-') : '');
if (file_exists($out)) {
    fwrite(STDERR, "$out already exists. Delete or rename it first.\n");
    exit(1);
}

// 1. Build every page with the settings the server will use.
$cfg = tempnam(sys_get_temp_dir(), 'msk');
file_put_contents($cfg, '<?php return ' . var_export(['site_path' => $path, 'review_mode' => $review], true) . ';');
$php = escapeshellarg(PHP_BINARY);
passthru('cd ' . escapeshellarg($root) . ' && ' . (PHP_OS_FAMILY === 'Windows' ? 'set "MSK_CONFIG=' . $cfg . '" && ' : 'MSK_CONFIG=' . escapeshellarg($cfg) . ' ') . $php . ' private/build.php', $code);
unlink($cfg);
if ($code !== 0) {
    exit(1);
}

// 2. Copy, leaving out what the server must not get.
$skip = '~^(node_modules|404|_not-found|private/(rate|uploads))(/|$)|^(index[1-9]\.html|package(-lock)?\.json|README\.txt|LAUNCH-CHECKLIST\.md|\.gitignore|\.git)$|^private/(config\.php|.*\.sqlite)$|\.src\.css$~';
$text = '';                                                     // all page, style and script text, to find which root images are still used
$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
    if (preg_match($skip, $rel)) {
        continue;
    }
    $files[] = $rel;
    if (preg_match('/\.(html|css|js)$/', $rel)) {
        $text .= file_get_contents($f->getPathname());
    }
}
$count = 0;
$bytes = 0;
foreach ($files as $rel) {
    // the old site's photos (top folder and assets/media): copy only the ones a page, style or script still uses
    $name = basename($rel);
    if ((!str_contains($rel, '/') || str_starts_with($rel, 'assets/media/')) && preg_match('/\.(png|jpe?g|svg|webp|gif|mp4|woff2?)$/i', $rel)
        && !str_contains($text, $name) && !str_contains($text, rawurlencode($name)) && !str_contains($text, str_replace(' ', '%20', $name))) {
        continue;
    }
    $dest = $out . '/' . $rel;
    @mkdir(dirname($dest), 0755, true);
    copy($root . '/' . $rel, $dest);
    $count++;
    $bytes += filesize($dest);
}

// 3. .htaccess for the folder: its own 404 page, and (review only) a "do not index" header on everything, PDFs and photos included.
$ht = file_get_contents($root . '/.htaccess');
$ht = str_replace('ErrorDocument 404 /404.html', 'ErrorDocument 404 ' . $path . '404.html', $ht);
$ht = str_replace('RedirectMatch 404 ^/node_modules(/|$)', 'RedirectMatch 404 ^' . $path . 'node_modules(/|$)', $ht);
if ($review) {
    $ht .= "\n# --- Review copy: keep every file out of search engines ---\n<IfModule mod_headers.c>\nHeader set X-Robots-Tag \"noindex, nofollow\"\n</IfModule>\n";
}
file_put_contents($out . '/.htaccess', $ht);

// 4. Put the local pages back to normal.
passthru('cd ' . escapeshellarg($root) . ' && ' . (PHP_OS_FAMILY === 'Windows' ? 'set "MSK_CONFIG=" && ' : '') . $php . ' private/build.php > ' . (PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null'));

printf("\n%d files, %.1f MB in %s\nUpload the contents to public_html%s on GoDaddy. See LAUNCH-CHECKLIST.md.\n", $count, $bytes / 1048576, $out, $review ? rtrim($path, '/') : '');
