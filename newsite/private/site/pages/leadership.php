<?php
$page['title'] = $c['seo_title'];
$page['description'] = $c['seo_description'];
$page['nav'] = 'about';

page_hero('Leadership Team', $c['hero_eyebrow'], e($c['hero_title']), $c['hero_intro'], $c['hero_image'], '');
?>
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-6xl mx-auto px-4 sm:px-6 space-y-20 md:space-y-28">
      <?php foreach ($c['leaders'] as $n => $l): $flip = $n % 2 === 1; ?>
        <article class="grid lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] gap-10 lg:gap-16 items-start" aria-labelledby="leader-<?= $n ?>">
          <div class="relative max-w-sm w-full mx-auto lg:sticky lg:top-32 <?= $flip ? 'lg:order-2' : '' ?>">
            <div class="absolute -bottom-4 <?= $flip ? '-left-4' : '-right-4' ?> w-2/3 h-2/3 bg-[#c42329] rounded-3xl" aria-hidden="true"></div>
            <?= pic($l['image'], 'Portrait of ' . $l['name'], '(min-width: 1024px) 384px, 90vw', 'relative rounded-3xl w-full aspect-[4/5] object-cover bg-slate-100 shadow-xl', true, 1280, 1600) ?>
          </div>
          <div class="<?= $flip ? 'lg:order-1' : '' ?>">
            <p class="eyebrow"><?= e($l['role']) ?></p>
            <h2 id="leader-<?= $n ?>" class="h2 mb-8"><?= e($l['name']) ?></h2>
            <div class="lead space-y-5"><?= paras($l['bio']) ?></div>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
    </section>
<?php cta_band($s);
