<?php
// One blog post. $c is the post's content; md() turns the article text into HTML.
$slug = substr($path, 5);
$page['title'] = $c['seo_title'] !== '' ? $c['seo_title'] : $c['title'] . ' | Meridian School Kompally';
$page['description'] = $c['seo_description'] !== '' ? $c['seo_description'] : $c['excerpt'];
$page['nav'] = 'blog';
$page['og_type'] = 'article';
$page['og_image'] = 'assets/img/' . $c['image'] . '-1280.webp';

$body = md($c['body'], $toc);
$minutes = max(1, (int)round(str_word_count(strip_tags($body)) / 200));
$date = date('j F Y', strtotime($c['date']));

// Neighbours (newest first) and up to three more to read: same category first.
$all = site_posts();
$others = array_values(array_filter($all, fn($p) => $p['slug'] !== $slug));
$pos = array_search($slug, array_column($all, 'slug'), true);
$newer = $pos !== false && $pos > 0 ? $all[$pos - 1] : null;
$older = $pos !== false ? ($all[$pos + 1] ?? null) : null;
usort($others, fn($a, $b) => [(int)($b['category'] === $c['category']), $b['date']] <=> [(int)($a['category'] === $c['category']), $a['date']]);
$more = array_slice($others, 0, 3);

$page['head'] = '  <script type="application/ld+json">' . json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'headline' => $c['title'],
    'description' => $page['description'],
    'datePublished' => $c['date'],
    'image' => SITE_URL . $page['og_image'],
    'mainEntityOfPage' => SITE_URL . $path . '/',
    'author' => ['@type' => 'Organization', 'name' => $s['school_name']],
    'publisher' => ['@type' => 'Organization', 'name' => $s['school_name'], 'url' => SITE_URL],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . "</script>\n";
?>
    <article>
      <header class="bg-meridian-tin pt-32 md:pt-44 pb-10 md:pb-14">
        <div class="max-w-4xl mx-auto px-4 sm:px-6">
          <nav aria-label="Breadcrumb"><ol class="crumbs crumbs-dark"><li><a href="<?= u() ?>">Home</a></li><li><a href="<?= u('blog/') ?>">Blog</a></li><li aria-current="page"><?= e($c['category'] !== '' ? $c['category'] : 'Article') ?></li></ol></nav>
          <h1 class="text-3xl md:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight"><?= e($c['title']) ?></h1>
          <p class="lead mt-5 max-w-3xl"><?= e($c['excerpt']) ?></p>
          <p class="post-meta"><time datetime="<?= e($c['date']) ?>"><?= e($date) ?></time><span aria-hidden="true">·</span><span><?= $minutes ?> min read</span></p>
        </div>
      </header>

      <div class="max-w-5xl mx-auto px-4 sm:px-6 -mb-2">
        <div class="post-cover"><?= pic($c['image'], $c['image_alt'], '(min-width: 1024px) 1024px, 100vw', '', false) ?></div>
      </div>

      <div class="bg-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 md:py-16 lg:grid lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-14">
          <?php if (count($toc) >= 3): ?>
          <nav class="post-toc" aria-labelledby="toc-title">
            <p id="toc-title">In this article</p>
            <ol><?php foreach ($toc as [$id, $text]): ?><li><a href="#<?= e($id) ?>"><?= e(strip_tags(str_replace(['**', '*'], '', $text))) ?></a></li><?php endforeach; ?></ol>
          </nav>
          <?php else: ?><div aria-hidden="true"></div><?php endif; ?>
          <div class="post-body"><?= $body ?></div>
        </div>
      </div>
    </article>

    <?php if ($newer || $older): ?>
    <nav class="bg-white border-t border-slate-100" aria-label="More posts">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 grid sm:grid-cols-2 gap-4">
        <?php if ($older): ?><a class="post-step" href="<?= u('blog/' . $older['slug'] . '/') ?>"><span>&larr; Previous article</span><?= e($older['title']) ?></a><?php else: ?><span></span><?php endif; ?>
        <?php if ($newer): ?><a class="post-step sm:text-right" href="<?= u('blog/' . $newer['slug'] . '/') ?>"><span>Next article &rarr;</span><?= e($newer['title']) ?></a><?php endif; ?>
      </div>
    </nav>
    <?php endif; ?>

    <?php if ($more): ?>
    <section class="py-16 md:py-20 bg-meridian-tin" aria-labelledby="more-title">
      <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="flex items-end justify-between gap-4 mb-8 md:mb-10">
          <h2 id="more-title" class="h2">Keep reading</h2>
          <a href="<?= u('blog/') ?>" class="hidden sm:inline-flex text-meridian-red font-bold uppercase tracking-wider text-sm">All articles &rarr;</a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
          <?php foreach ($more as $i => $p) echo post_card($p, $i === 2 ? 'md:hidden lg:flex' : ''); ?>
        </div>
      </div>
    </section>
    <?php endif; ?>
<?php cta_band($s);
