<?php
// Layout shared by the IB and CBSE pages. The including page sets $crumb.
$page['title'] = $c['seo_title'];
$page['description'] = $c['seo_description'];
$page['nav'] = 'academics';

page_hero($crumb, $c['hero_eyebrow'], e($c['hero_title']), $c['hero_intro'], $c['hero_image'], '');
?>
    <!-- ABOUT -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
        <div class="w-full lg:w-1/2">
          <span class="eyebrow"><?= e($crumb) ?></span>
          <h2 class="h2 mb-6"><?= e($c['about_title']) ?></h2>
          <div class="lead space-y-5"><?= paras($c['about_body']) ?></div>
          <?php if ($c['about_points'] !== ''): ?>
          <ul class="chips mt-8"><?php foreach (lines($c['about_points']) as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
          <?php endif; ?>
        </div>
        <div class="w-full lg:w-1/2 relative">
          <div class="absolute -bottom-4 -right-4 md:-bottom-6 md:-right-6 w-3/4 h-3/4 bg-meridian-tint rounded-3xl z-0"></div>
          <?= pic($c['about_image'], $c['about_alt'], '(min-width: 1024px) 600px, 100vw', 'relative z-10 rounded-3xl shadow-2xl w-full object-cover aspect-[4/3] border-[6px] border-white') ?>
        </div>
      </div>
    </section>

    <!-- BENEFITS -->
    <section class="py-16 md:py-24 bg-slate-50 border-y border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <?= sec_head('Why choose ' . $crumb, $c['benefits_title'], $c['benefits_intro']) ?>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($c['benefits'] as $i => $b): ?>
          <article class="core"><span class="core-icon font-black text-[#c42329]" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></span><h3><?= e($b['title']) ?></h3><p><?= e($b['text']) ?></p></article>
        <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- AGE GROUPS -->
    <section class="py-16 md:py-24 bg-slate-900 relative overflow-hidden">
      <div class="absolute -top-24 -left-24 w-96 h-96 bg-[#c42329]/20 rounded-full blur-3xl pointer-events-none" aria-hidden="true"></div>
      <div class="relative max-w-7xl mx-auto px-4 sm:px-6">
        <?= sec_head('A complete journey', $c['stages_title'], $c['stages_intro'], true, true) ?>
        <ol class="stages">
        <?php foreach ($c['stages'] as $st): ?>
          <li class="stage"><span class="stage-label"><?= e($st['label']) ?></span><h3><?= e($st['title']) ?></h3><p><?= e($st['text']) ?></p></li>
        <?php endforeach; ?>
        </ol>
        <?php if ($c['stages_note'] !== ''): ?><p class="text-slate-400 text-sm md:text-base text-center max-w-3xl mx-auto mt-10"><?= e($c['stages_note']) ?></p><?php endif; ?>
      </div>
    </section>

    <!-- SUBJECTS -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 grid lg:grid-cols-[2fr_3fr] gap-12 lg:gap-16 items-start">
        <div class="lg:sticky lg:top-32">
          <span class="eyebrow">What students learn</span>
          <h2 class="h2 mb-6"><?= e($c['subjects_title']) ?></h2>
          <div class="lead space-y-5"><?= paras($c['subjects_body']) ?></div>
        </div>
        <ul class="grid sm:grid-cols-2 gap-4">
        <?php foreach ($c['subjects'] as $sub): ?>
          <li class="subject"><h3><?= e($sub['title']) ?></h3><p><?= e($sub['text']) ?></p></li>
        <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <!-- WHY MERIDIAN -->
    <section class="py-16 md:py-24 bg-meridian-tin border-y border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
        <div class="w-full lg:w-1/2 order-2 lg:order-1">
          <?= pic($c['standout_image'], $c['standout_alt'], '(min-width: 1024px) 600px, 100vw', 'rounded-3xl shadow-2xl w-full object-cover aspect-[4/3] border-[6px] border-white') ?>
        </div>
        <div class="w-full lg:w-1/2 order-1 lg:order-2">
          <span class="eyebrow">The Meridian difference</span>
          <h2 class="h2 mb-6"><?= e($c['standout_title']) ?></h2>
          <div class="lead space-y-5 mb-8"><?= paras($c['standout_body']) ?></div>
          <?php if ($c['standout_points'] !== ''): ?>
          <ul class="ticks"><?php foreach (lines($c['standout_points']) as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
          <?php endif; ?>
          <?php if ($c['standout_quote'] !== ''): ?>
          <blockquote class="border-l-4 border-[#c42329] pl-6 py-1 mt-8"><p class="font-serif-accent italic text-xl md:text-2xl text-slate-900 leading-snug">“<?= e($c['standout_quote']) ?>”</p></blockquote>
          <?php endif; ?>
        </div>
      </div>
    </section>
<?php faq_section($c['faqs']);
cta_band($s);
