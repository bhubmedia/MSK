<?php
$page['title'] = $c['seo_title'];
$page['description'] = $c['seo_description'];
$page['nav'] = 'beyond';
$wide = 'rounded-3xl shadow-2xl w-full object-cover aspect-[4/3] border-[6px] border-white';

page_hero('Beyond Academics', $c['hero_eyebrow'], e($c['hero_title']), $c['hero_intro'], $c['hero_image'], '');
?>
    <!-- CAMPUS -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <?= sec_head('Campus', $c['campus_title'], $c['campus_intro']) ?>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <?php foreach ($c['campus'] as $card): ?>
          <article class="facility"><div class="facility-media"><?= pic($card['image'], $card['alt'], '(min-width: 1024px) 300px, (min-width: 640px) 50vw, 100vw') ?></div>
            <div class="facility-body"><h3><?= e($card['title']) ?></h3><p><?= e($card['text']) ?></p></div></article>
        <?php endforeach; ?>
        </div>
        <?php if ($c['campus_note'] !== ''): ?><p class="text-center text-slate-500 mt-10 max-w-2xl mx-auto"><?= e($c['campus_note']) ?></p><?php endif; ?>
      </div>
    </section>

    <!-- SPORTS -->
    <section class="py-16 md:py-24 bg-slate-900 relative overflow-hidden">
      <div class="absolute -top-24 -right-24 w-96 h-96 bg-[#c42329]/20 rounded-full blur-3xl pointer-events-none" aria-hidden="true"></div>
      <div class="relative max-w-7xl mx-auto px-4 sm:px-6">
        <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-start mb-12">
          <div>
            <span class="eyebrow-light block">Sports</span>
            <h2 class="text-3xl md:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-tight mb-6"><?= e($c['sports_title']) ?></h2>
            <div class="space-y-5"><?= paras($c['sports_body'], 'text-slate-300 text-base md:text-lg font-light leading-relaxed') ?></div>
          </div>
          <?php if ($c['sports_facilities'] !== ''): ?>
          <ul class="grid grid-cols-2 gap-3 lg:mt-12">
          <?php foreach (lines($c['sports_facilities']) as $f): ?>
            <li class="bg-white/5 border border-white/10 rounded-2xl p-5 text-white font-semibold"><?= e($f) ?></li>
          <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </div>
        <?php if ($c['sports_photos']): ?>
        <div class="grid sm:grid-cols-3 gap-4">
        <?php foreach ($c['sports_photos'] as $ph): ?>
          <?= pic($ph['image'], $ph['alt'], '(min-width: 640px) 33vw, 100vw', 'w-full aspect-[4/3] object-cover rounded-2xl') ?>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- HEALTH & FITNESS -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
        <div class="w-full lg:w-1/2">
          <span class="eyebrow">Health &amp; fitness</span>
          <h2 class="h2 mb-6"><?= e($c['fitness_title']) ?></h2>
          <div class="lead space-y-5 mb-8"><?= paras($c['fitness_body']) ?></div>
          <?php if ($c['fitness_points'] !== ''): ?>
          <ul class="mini-points"><?php foreach (pairs($c['fitness_points']) as [$h, $t]): ?><li><strong><?= e($h) ?></strong><?php if ($t !== ''): ?><span><?= e($t) ?></span><?php endif; ?></li><?php endforeach; ?></ul>
          <?php endif; ?>
        </div>
        <div class="w-full lg:w-1/2"><?= pic($c['fitness_image'], $c['fitness_alt'], '(min-width: 1024px) 600px, 100vw', $wide) ?></div>
      </div>
    </section>

    <!-- PRE-PRIMARY -->
    <section class="py-16 md:py-24 bg-meridian-tin border-y border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
        <div class="w-full lg:w-1/2 order-2 lg:order-1"><?= pic($c['early_image'], $c['early_alt'], '(min-width: 1024px) 600px, 100vw', $wide) ?></div>
        <div class="w-full lg:w-1/2 order-1 lg:order-2">
          <span class="eyebrow">Pre-Primary</span>
          <h2 class="h2 mb-6"><?= e($c['early_title']) ?></h2>
          <div class="lead space-y-5 mb-8"><?= paras($c['early_body']) ?></div>
          <?php if ($c['early_points'] !== ''): ?>
          <ul class="chips"><?php foreach (lines($c['early_points']) as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- CLOSING -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center">
        <p class="font-serif-accent italic text-3xl md:text-5xl text-slate-900 leading-tight mb-6"><?= e($c['closing_title']) ?></p>
        <?= paras($c['closing_body'], 'lead') ?>
      </div>
    </section>
<?php faq_section($c['faqs']);
cta_band($s);
