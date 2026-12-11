<?php
$page['title'] = $c['seo_title'];
$page['description'] = $c['seo_description'];
$page['nav'] = 'blog';
$posts = site_posts();
$first = array_shift($posts);

page_hero('Blog', $c['hero_eyebrow'], e($c['hero_title']), $c['hero_intro'], $c['hero_image'], '');
?>
    <section class="py-16 md:py-24 bg-meridian-tin">
      <div class="max-w-7xl mx-auto px-4 sm:px-6">
      <?php if (!$first): ?>
        <p class="lead text-center">New articles are on their way. Please check back soon.</p>
      <?php else: ?>
        <a href="<?= u('blog/' . $first['slug'] . '/') ?>" class="post-feature group">
          <div class="post-feature-media"><?= pic($first['image'], '', '(min-width: 1024px) 640px, 100vw', '', false) ?></div>
          <div class="post-feature-body">
            <p class="eyebrow">Latest<?= $first['category'] !== '' ? ' · ' . e($first['category']) : '' ?></p>
            <h2><?= e($first['title']) ?></h2>
            <p class="lead"><?= e($first['excerpt']) ?></p>
            <p class="post-feature-meta"><time datetime="<?= e($first['date']) ?>"><?= e(date('j F Y', strtotime($first['date']))) ?></time><span class="news-more">Read article <span aria-hidden="true">&rarr;</span></span></p>
          </div>
        </a>
        <?php if ($posts): ?>
        <h2 class="sr-only">More articles</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8 mt-10 md:mt-14">
          <?php foreach ($posts as $p) echo post_card($p); ?>
        </div>
        <?php endif; ?>
      <?php endif; ?>
      </div>
    </section>
<?php cta_band($s);
