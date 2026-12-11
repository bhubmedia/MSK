<?php
// Renders the public website pages from templates in private/site/.
// private/build.php writes them out as static index.html files; the CMS publish step (Phase 2) will call the same code.
declare(strict_types=1);

const SITE_URL = 'https://meridiankompally.com/';

// URL path => template in private/site/pages/. Add a page here and run the build. Blog posts are added by site_pages().
const SITE_PAGES = [
    ''                                       => 'home',
    'about/best-cbse-ib-schools-in-kompally' => 'about',
    'about/leadership-team'                  => 'leadership',
    'admissions'                             => 'admissions',
    'contact'                                => 'contact',
    'thank-you'                              => 'thank-you',
    'blog'                                   => 'blog',
    'academics/holistic-education-kompally'  => 'holistic',
    'activitybased'                          => 'activity',
    'top-ib-school-kompally-hyd'             => 'ib',
    'best-cbse-school-kompally-hyd'          => 'cbse',
    'beyond-academics'                       => 'beyond',
    'gallery'                                => 'gallery',
    'careers'                                => 'careers',
    'lp/cbse-ib-kompally'                    => 'landing',
    '404.html'                               => '404',        // the page for missing addresses (a non-numeric key, so PHP keeps it a string)
];



/**
 * Every page: SITE_PAGES plus the blog posts (the imported ones in private/site/posts/, and any created in the CMS).
 * Hidden or never-published posts are included, so they can still be edited and previewed.
 */
function site_pages(): array
{
    $pages = SITE_PAGES;
    foreach (glob(__DIR__ . '/posts/*.php') ?: [] as $f) {
        $pages['blog/' . basename($f, '.php')] = 'post';
    }
    if (cms_ready()) {
        foreach (db()->query("SELECT path FROM cms_pages WHERE path LIKE 'blog/%'")->fetchAll() as $r) {
            $pages[$r['path']] = 'post';
        }
    }
    return $pages;
}

/**
 * Posts visitors can see, newest first: published (or imported) and "Show on website" ticked.
 * Each is its published content plus 'path' and 'slug'.
 * ponytail: loads every post on each call; fine for a few dozen posts, cache per request past ~100.
 */
function site_posts(): array
{
    $posts = [];
    foreach (site_pages() as $path => $tpl) {
        if ($tpl !== 'post') {
            continue;
        }
        $row = cms_page_row($path);
        $imported = is_file(__DIR__ . '/posts/' . substr($path, 5) . '.php');
        if (!$imported && !($row['published_rev'] ?? null)) {
            continue;                                         // a new post that has only a draft
        }
        $c = cms_page_content($path);
        if (!empty($c['show'])) {
            $posts[] = $c + ['path' => $path, 'slug' => substr($path, 5)];
        }
    }
    usort($posts, fn($a, $b) => [$b['date'], $a['title']] <=> [$a['date'], $b['title']]);
    return $posts;
}

/** Takes a page off the website (a hidden post): deletes its index.html and its folder if empty. */
function site_remove(string $path): void
{
    $dir = dirname(PRIVATE_DIR) . '/' . $path;
    @unlink($dir . '/index.html');
    @rmdir($dir);
}

/**
 * Full HTML for one page. Links and assets are relative, so pages also open straight from disk.
 * $content: the page's field values (cms_page_content()); null means what is published.
 */
function site_render(string $path, ?array $content = null): string
{
    // the 404 page is shown at any address, so only it uses links from the site root
    $GLOBALS['site_base'] = $path === '404.html' ? site_path() : ($path === '' ? '' : str_repeat('../', substr_count($path, '/') + 1));
    $s = cms_settings();
    $c = cms_for_template($content ?? cms_page_content($path), $s);
    // canonical: path after SITE_URL, or null for pages search engines should skip.
    $page = ['title' => '', 'description' => '', 'nav' => '', 'robots' => 'index, follow', 'head' => '', 'canonical' => $path === '' ? '' : "$path/"];
    ob_start();
    require __DIR__ . '/pages/' . site_pages()[$path] . '.php';
    $body = ob_get_clean();
    if (config('review_mode', false)) {                 // a preview copy (such as /newsite/) must never show up in Google
        $page['robots'] = 'noindex, nofollow';
        if (str_contains($page['head'], 'googletagmanager')) {   // test enquiries must not count as Google Ads conversions
            $page['head'] = '';
        }
    }
    ob_start();
    require __DIR__ . '/layout.php';
    return ob_get_clean();
}

/**
 * Writes a page's index.html in one swap, so visitors never see a half-written page.
 * @return string|null error message, or null on success
 */
function site_write(string $path, string $html): ?string
{
    $file = dirname(PRIVATE_DIR) . '/' . ($path === '404.html' ? '404.html' : ($path === '' ? '' : $path . '/') . 'index.html');
    if (!is_dir(dirname($file)) && !@mkdir(dirname($file), 0755, true)) {
        return 'Could not create the folder for /' . $path . '.';
    }
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $html) !== strlen($html) || !@rename($tmp, $file)) {
        @unlink($tmp);
        return 'Could not write /' . $path . '/index.html. Check that the website folder is writable (Website > System check).';
    }
    return null;
}

/** Top-banner fields shared by inner pages (field files). */
function hero_fields(string $eyebrow, string $title, string $intro, string $image): array
{
    return [
        ['key' => 'hero_eyebrow', 'group' => 'Top banner', 'label' => 'Small heading above the title', 'type' => 'text', 'max' => 80, 'default' => $eyebrow],
        ['key' => 'hero_title', 'group' => 'Top banner', 'label' => 'Page heading', 'type' => 'text', 'max' => 120, 'required' => true, 'default' => $title],
        ['key' => 'hero_intro', 'group' => 'Top banner', 'label' => 'Introduction', 'type' => 'textarea', 'max' => 400, 'default' => $intro],
        ['key' => 'hero_image', 'group' => 'Top banner', 'label' => 'Background photo', 'type' => 'image', 'required' => true, 'default' => $image,
         'hint' => 'Sits behind the heading, darkened on the left so the text stays readable.'],
    ];
}

/** A photo and its description for one section (field files). Keys: <prefix>_image and <prefix>_alt. */
function photo_fields(string $prefix, string $group, string $image, string $alt): array
{
    return [
        ['key' => $prefix . '_image', 'group' => $group, 'label' => 'Photo', 'type' => 'image', 'required' => true, 'default' => $image],
        ['key' => $prefix . '_alt', 'group' => $group, 'label' => 'What the photo shows', 'type' => 'text', 'max' => 200, 'required' => true, 'default' => $alt,
         'hint' => 'One sentence, read out to people who cannot see the photo.'],
    ];
}

/** Search-engine fields every page has (field files). */
function seo_fields(string $title, string $description): array
{
    return [
        ['key' => 'seo_title', 'group' => 'Search engines', 'label' => 'Page title (browser tab and Google)', 'type' => 'text', 'max' => 90, 'required' => true,
         'default' => $title, 'hint' => 'Best under 60 characters.'],
        ['key' => 'seo_description', 'group' => 'Search engines', 'label' => 'Description shown in Google', 'type' => 'textarea', 'max' => 300, 'required' => true,
         'default' => $description, 'hint' => 'Best between 120 and 160 characters.'],
    ];
}

/** Default items for a list field: items(['title', 'text'], [['A', 'a'], ...]). */
function items(array $keys, array $rows): array
{
    return array_map(fn($r) => array_combine($keys, $r) + ['show' => true], $rows);
}

/** Questions and answers field (field files). */
function faq_field(array $qa): array
{
    return ['key' => 'faqs', 'group' => 'Questions and answers', 'label' => 'Questions', 'type' => 'list', 'item' => 'Question', 'add' => true,
        'fields' => [
            ['key' => 'q', 'label' => 'Question', 'type' => 'text', 'max' => 160, 'required' => true],
            ['key' => 'a', 'label' => 'Answer', 'type' => 'textarea', 'max' => 1200, 'required' => true],
        ], 'default' => items(['q', 'a'], $qa)];
}

/** Questions that open in place, plus the same questions as FAQ data for Google. */
function faq_section(array $faqs, string $intro = ''): void
{
    if (!$faqs) {
        return;
    }
    $ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f['q'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs)];
    ?>
    <section class="py-16 md:py-24 bg-slate-50 border-t border-slate-100">
      <div class="max-w-3xl mx-auto px-4 sm:px-6">
        <?= sec_head('Questions', 'Frequently asked questions', $intro) ?>
        <div class="faq-list">
        <?php foreach ($faqs as $f): ?>
          <details class="faq"><summary><?= e($f['q']) ?></summary><div class="faq-a"><?= paras($f['a']) ?></div></details>
        <?php endforeach; ?>
        </div>
      </div>
      <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    </section>
    <?php
}

/** A section's small label, heading and introduction. */
function sec_head(string $eyebrow, string $title, string $intro = '', bool $center = true, bool $dark = false): string
{
    return '<div class="' . ($center ? 'text-center max-w-3xl mx-auto ' : '') . 'mb-10 md:mb-14">'
        . ($eyebrow !== '' ? '<span class="' . ($dark ? 'eyebrow-light block' : 'eyebrow') . '">' . e($eyebrow) . '</span>' : '')
        . '<h2 class="' . ($dark ? 'text-3xl md:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-tight' : 'h2') . ' mb-4">' . e($title) . '</h2>'
        . '<div class="space-y-4">' . paras($intro, $dark ? 'text-slate-300 text-base md:text-lg font-light leading-relaxed' : 'lead') . '</div></div>';
}

/** Lines written as "Heading: text" (a lines field), as [heading, text]. A line without a colon is a heading alone. */
function pairs(string $text): array
{
    return array_map(fn($l) => array_map('trim', explode(':', $l, 2)) + [1 => ''], lines($text));
}

/** Paragraphs from a textarea: blank lines separate them. */
function paras(string $text, string $class = ''): string
{
    $out = '';
    foreach (preg_split('/\R\s*\R/', trim($text)) ?: [] as $p) {
        if (trim($p) !== '') {
            $out .= '<p' . ($class !== '' ? ' class="' . e($class) . '"' : '') . '>' . nl2br(e(trim($p)), false) . '</p>';
        }
    }
    return $out;
}

/** Items of a lines field. */
function lines(string $text): array
{
    return array_values(array_filter(array_map('trim', explode("\n", $text)), fn($l) => $l !== ''));
}

/** Relative URL to a site path, e.g. u('admissions/') or u('assets/x.css'). u() is the home page. */
function u(string $path = ''): string
{
    $url = $GLOBALS['site_base'] . $path;
    return e($url === '' ? './' : $url);
}

/** Responsive photo from assets/img/<name>-640.webp and -1280.webp. */
function pic(string $name, string $alt, string $sizes, string $class = '', bool $lazy = true, int $w = 1280, int $h = 720): string
{
    $a = u("assets/img/$name-640.webp");
    $b = u("assets/img/$name-1280.webp");
    return '<img src="' . $b . '" srcset="' . $a . ' 640w, ' . $b . ' 1280w" sizes="' . e($sizes) . '" alt="' . e($alt) . '"'
        . ($class !== '' ? ' class="' . e($class) . '"' : '')
        . ($lazy ? ' loading="lazy"' : ' fetchpriority="high"') . ' decoding="async" width="' . $w . '" height="' . $h . '">';
}

/** Dark photo banner with breadcrumb and the page's h1, used at the top of every inner page. */
function page_hero(string $crumb, string $eyebrow, string $titleHtml, string $intro, string $image, string $alt): void
{
    ?>
    <section class="page-hero">
      <?= pic($image, $alt, '100vw', 'page-hero-img', false) ?>
      <div class="page-hero-shade"></div>
      <div class="page-hero-inner">
        <nav aria-label="Breadcrumb"><ol class="crumbs"><li><a href="<?= u() ?>">Home</a></li><li aria-current="page"><?= e($crumb) ?></li></ol></nav>
        <p class="eyebrow-light"><?= e($eyebrow) ?></p>
        <h1><?= $titleHtml ?></h1>
        <?php if ($intro !== ''): ?><p class="page-hero-intro"><?= e($intro) ?></p><?php endif; ?>
      </div>
    </section>
    <?php
}

/** Closing call to action on inner pages. */
function cta_band(array $s): void
{
    ?>
    <section class="bg-[#c42329] relative overflow-hidden">
      <div class="absolute -right-24 -top-24 w-96 h-96 rounded-full bg-white/10 blur-3xl pointer-events-none" aria-hidden="true"></div>
      <div class="relative max-w-7xl mx-auto px-4 sm:px-6 py-14 md:py-20 flex flex-col lg:flex-row items-center justify-between gap-8 text-center lg:text-left">
        <div>
          <p class="text-red-100 font-bold tracking-widest uppercase text-sm mb-3">Admissions <?= e($s['admissions_year']) ?> open</p>
          <h2 class="text-3xl md:text-4xl font-extrabold text-white tracking-tight max-w-2xl">Visit the campus and see how your child will learn here.</h2>
        </div>
        <div class="flex flex-col sm:flex-row gap-4 shrink-0">
          <a href="<?= u('admissions/') ?>" class="bg-white text-[#c42329] px-8 py-4 rounded-md font-bold text-sm tracking-wider hover:bg-slate-900 hover:text-white transition-colors shadow-lg uppercase">Enquire now</a>
          <a href="tel:+<?= e($s['phone_number']) ?>" class="border border-white/40 text-white px-8 py-4 rounded-md font-bold text-sm tracking-wider hover:bg-white/10 transition-colors uppercase">Call <?= e($s['phone_display']) ?></a>
        </div>
      </div>
    </section>
    <?php
}

/** The admissions enquiry form. Posts to /api/submit.php; assets/forms.js sends it and goes to the thank-you page. */
function enquiry_form(string $form, string $button): void
{
    $classes = ['Early Years' => ['Pre-K', 'Nursery', 'EPY-1', 'EPY-2'], 'Primary Years' => ['PYP-1', 'PYP-2', 'PYP-3', 'PYP-4', 'PYP-5'], 'Middle School' => ['Grade 6', 'Grade 7', 'Grade 8']];
    $id = fn(string $n) => $form . '-' . $n;
    ?>
    <form class="enq-form" action="<?= u('api/submit.php') ?>" method="post" data-lead-form="<?= e($form) ?>">
      <input type="hidden" name="form" value="<?= e($form) ?>">
      <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      <div class="field"><label for="<?= $id('child') ?>">Child's name</label><input id="<?= $id('child') ?>" name="child_name" type="text" required maxlength="120" autocomplete="off"></div>
      <div class="grid sm:grid-cols-[8.5rem_1fr] gap-4 sm:gap-3">
        <div class="field"><label for="<?= $id('rel') ?>">Relation</label>
          <select id="<?= $id('rel') ?>" name="relation" required><option value="" disabled selected>Select</option><option>Mother</option><option>Father</option><option>Guardian</option></select></div>
        <div class="field"><label for="<?= $id('parent') ?>">Parent / guardian name</label><input id="<?= $id('parent') ?>" name="parent_name" type="text" required maxlength="120" autocomplete="name"></div>
      </div>
      <div class="grid sm:grid-cols-2 gap-4 sm:gap-3">
        <div class="field"><label for="<?= $id('phone') ?>">Mobile number</label><input id="<?= $id('phone') ?>" name="phone" type="tel" inputmode="numeric" required maxlength="10" placeholder="10 digits" autocomplete="tel-national"></div>
        <div class="field"><label for="<?= $id('email') ?>">Email</label><input id="<?= $id('email') ?>" name="email" type="email" required maxlength="190" autocomplete="email"></div>
      </div>
      <div class="field"><label for="<?= $id('class') ?>">Class applying for</label>
        <select id="<?= $id('class') ?>" name="class_applying" required><option value="" disabled selected>Select class</option>
          <?php foreach ($classes as $group => $list): ?><optgroup label="<?= e($group) ?>"><?php foreach ($list as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="<?= $id('msg') ?>">Message <span class="font-normal text-slate-400">(optional)</span></label><textarea id="<?= $id('msg') ?>" name="message" rows="3" maxlength="2000"></textarea></div>
      <button type="submit" class="enq-submit"><?= e($button) ?></button>
      <p class="text-xs text-slate-500">We use these details only to reply to your enquiry.</p>
    </form>
    <?php
}

/** Blog card, used on the blog page and the home page. */
function post_card(array $p, string $class = ''): string
{
    return '<a href="' . u('blog/' . $p['slug'] . '/') . '" class="news-card' . ($class !== '' ? ' ' . e($class) : '') . '">'
        . '<div class="news-media">' . pic($p['image'], '', '(min-width: 1024px) 400px, (min-width: 768px) 50vw, 100vw')
        . ($p['category'] !== '' ? '<span class="news-tag">' . e($p['category']) . '</span>' : '') . '</div>'
        . '<div class="news-body"><time datetime="' . e($p['date']) . '">' . e(date('j F Y', strtotime($p['date']))) . '</time>'
        . '<h3>' . e($p['title']) . '</h3><p>' . e($p['excerpt']) . '</p>'
        . '<span class="news-more">Read article <span aria-hidden="true">&rarr;</span></span></div></a>';
}

/**
 * Post text to HTML. Supports: blank line between blocks, ## and ### headings, "- " and "1. " lists,
 * **bold**, *italic*, [link text](/page/ or https://...), and ![description](photo-name) on its own line
 * (several photo lines together sit side by side). Everything else is plain text, so no HTML gets through.
 * $toc collects the ## headings as [id, text] for the "In this article" list.
 */
function md(string $text, ?array &$toc = []): string
{
    $toc = [];
    $inline = function (string $s): string {
        $s = e($s);
        $s = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
            $url = html_entity_decode($m[2], ENT_QUOTES);
            if (str_starts_with($url, '/')) {
                $href = $GLOBALS['site_base'] . ltrim($url, '/');
                $href = $href === '' ? './' : $href;
            } elseif (preg_match('#^(https://|http://|mailto:|tel:|\#)#i', $url)) {
                $href = $url;
            } else {
                return $m[1];                                 // not a link we allow: keep the words
            }
            return '<a href="' . e($href) . '">' . $m[1] . '</a>';
        }, $s);
        $s = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $s);
        return preg_replace('/(?<![*\w])\*(?!\s)([^*]+?)\*(?![*\w])/', '<em>$1</em>', $s);
    };
    $html = '';
    $ids = [];
    foreach (preg_split('/\R\s*\R/', trim(str_replace("\r", '', $text))) ?: [] as $block) {
        $lines = array_values(array_filter(array_map('trim', explode("\n", trim($block))), fn($l) => $l !== ''));
        if (!$lines) {
            continue;
        }
        $all = fn(string $rx) => count(preg_grep($rx, $lines)) === count($lines);
        if (preg_match('/^(#{2,3})\s+(.+)$/', $lines[0], $m) && count($lines) === 1) {
            if ($m[1] === '##') {
                $id = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($m[2])), '-') ?: 'section';
                $id = isset($ids[$id]) ? $id . '-' . (++$ids[$id]) : $id;
                $ids[$id] ??= 1;
                $toc[] = [$id, $m[2]];
                $html .= '<h2 id="' . e($id) . '">' . $inline($m[2]) . '</h2>';
            } else {
                $html .= '<h3>' . $inline($m[2]) . '</h3>';
            }
        } elseif ($all('/^!\[[^\]]*\]\([a-z0-9-]+\)$/')) {
            $sizes = count($lines) > 1 ? '(min-width: 768px) 360px, 100vw' : '(min-width: 768px) 720px, 100vw';
            $figs = array_map(function ($l) use ($sizes) {
                preg_match('/^!\[([^\]]*)\]\(([a-z0-9-]+)\)$/', $l, $m);
                return pic($m[2], $m[1], $sizes);
            }, $lines);
            $html .= '<div class="post-figs' . (count($figs) > 1 ? ' post-figs-2' : '') . '">' . implode('', $figs) . '</div>';
        } elseif ($all('/^[-*]\s+/')) {
            $html .= '<ul>' . implode('', array_map(fn($l) => '<li>' . $inline(preg_replace('/^[-*]\s+/', '', $l)) . '</li>', $lines)) . '</ul>';
        } elseif ($all('/^\d+[.)]\s+/')) {
            $html .= '<ol>' . implode('', array_map(fn($l) => '<li>' . $inline(preg_replace('/^\d+[.)]\s+/', '', $l)) . '</li>', $lines)) . '</ol>';
        } else {
            $html .= '<p>' . implode('<br>', array_map($inline, $lines)) . '</p>';
        }
    }
    return $html;
}
// Pages that tell search engines to stay away (noindex), so they are left out of the sitemap.
const SITEMAP_SKIP = ['thank-you', 'landing', '404'];

/**
 * Writes sitemap.xml from the page list: every public page and every live blog post, in menu order.
 * lastmod is the last real change: the page's template or wording file, its last publish in the CMS, or the post's date.
 * @return string|null error message
 */
function site_sitemap(): ?string
{
    $published = [];
    if (cms_ready()) {
        foreach (db()->query('SELECT p.path, r.created_at FROM cms_pages p JOIN cms_revisions r ON r.id = p.published_rev')->fetchAll() as $r) {
            $published[$r['path']] = substr((string)$r['created_at'], 0, 10);
        }
    }
    $posts = array_column(site_posts(), null, 'path');
    $urls = '';
    $order = array_diff_key(site_pages(), $posts);           // pages first, then each live post straight after /blog/
    $at = array_search('blog', array_keys($order), true);
    $order = array_slice($order, 0, $at + 1, true) + array_fill_keys(array_keys($posts), 'post') + array_slice($order, $at + 1, null, true);
    foreach ($order as $path => $tpl) {
        if (in_array($tpl, SITEMAP_SKIP, true) || ($tpl === 'post' && !isset($posts[$path]))) {
            continue;
        }
        $dates = [$published[$path] ?? ''];
        if ($tpl === 'post') {
            $dates[] = (string)$posts[$path]['date'];          // the article's own date, or its last publish if later
        } else {
            $dates[] = date('Y-m-d', (int)@filemtime(__DIR__ . '/pages/' . $tpl . '.php'));
            $src = __DIR__ . '/fields/' . $tpl . '.php';
            if (is_file($src) && !isset($published[$path])) { // starting wording still live: its file date counts
                $dates[] = date('Y-m-d', (int)filemtime($src));
            }
        }
        $urls .= "  <url>\n    <loc>" . e(SITE_URL . ($path === '' ? '' : $path . '/')) . "</loc>\n    <lastmod>" . e(max($dates)) . "</lastmod>\n  </url>\n";
    }
    $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n" . $urls . "</urlset>\n";
    $file = dirname(PRIVATE_DIR) . '/sitemap.xml';
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $xml) !== strlen($xml) || !@rename($tmp, $file)) {
        @unlink($tmp);
        return 'Could not update sitemap.xml.';
    }
    return null;
}
