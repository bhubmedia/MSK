<?php
// Writes every page (including blog posts) to its static index.html, using published CMS content (or the defaults),
// takes hidden posts off, and updates the blog entries in sitemap.xml.
// Run from the site folder:  php private/build.php
// Then rebuild the CSS:      npx tailwindcss -i assets/home67.src.css -o assets/home67.css --minify
// On the live server, publishing from the admin does this; this script is for template changes before launch.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/cms.php';
require __DIR__ . '/site/site.php';

$errors = cms_republish_all();
echo count(site_pages()) . ' pages, ' . count(site_posts()) . " live posts.\n";
echo $errors ? implode("\n", $errors) . "\n" : "Done.\n";
