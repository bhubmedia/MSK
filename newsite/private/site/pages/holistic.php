<?php
$page['title'] = $c['seo_title'];
$page['description'] = $c['seo_description'];
$page['nav'] = 'academics';

page_hero('Holistic Education', $c['hero_eyebrow'], e($c['hero_title']), $c['hero_intro'], $c['hero_image'], '');
?>
    <!-- INTRODUCTION -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
        <div class="w-full lg:w-1/2 relative">
          <div class="absolute -top-4 -left-4 md:-top-6 md:-left-6 w-3/4 h-3/4 bg-meridian-tint rounded-3xl z-0"></div>
          <?= pic($c['intro_image'], $c['intro_alt'], '(min-width: 1024px) 600px, 100vw', 'relative z-10 rounded-3xl shadow-2xl w-full object-cover aspect-[4/3] border-[6px] border-white') ?>
        </div>
        <div class="w-full lg:w-1/2">
          <span class="eyebrow">Holistic education</span>
          <h2 class="h2 mb-6"><?= e($c['intro_title']) ?></h2>
          <div class="lead space-y-5"><?= paras($c['intro_body']) ?></div>
        </div>
      </div>
    </section>

    <!-- WHY MERIDIAN -->
    <section class="py-16 md:py-24 bg-slate-900 relative overflow-hidden">
      <div class="absolute -top-24 -right-24 w-96 h-96 bg-[#c42329]/20 rounded-full blur-3xl pointer-events-none" aria-hidden="true"></div>
      <div class="relative max-w-4xl mx-auto px-4 sm:px-6 text-center">
        <?= sec_head('Why Meridian', $c['why_title'], $c['why_body'], true, true) ?>
        <?php if ($c['why_points'] !== ''): ?>
        <ul class="chips chips-dark justify-center"><?php foreach (lines($c['why_points']) as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
      </div>
    </section>

    <!-- STAGES -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <?= sec_head('Stage by stage', $c['stages_title'], $c['stages_intro']) ?>
        <div class="space-y-16 md:space-y-24">
        <?php foreach ($c['stages'] as $i => $row): ?>
          <div class="edge<?= $i % 2 ? ' edge-flip' : '' ?>">
            <div class="edge-text"><p class="stage-kicker"><?= e($row['label']) ?></p><h3><?= e($row['title']) ?></h3><div class="space-y-4"><?= paras($row['text']) ?></div></div>
            <div class="edge-media"><?= pic($row['image'], $row['alt'], '(min-width: 1024px) 560px, 100vw') ?></div>
          </div>
        <?php endforeach; ?>
        </div>
      </div>
    </section>
<?php faq_section($c['faqs']);
cta_band($s);
