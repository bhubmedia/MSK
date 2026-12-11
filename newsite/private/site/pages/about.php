<?php
$page['title'] = $c['seo_title'];
$page['description'] = $c['seo_description'];
$page['nav'] = 'about';

page_hero('About Meridian', $c['hero_eyebrow'], e($c['hero_title']), $c['hero_intro'], $c['hero_image'], '');
?>
    <!-- ABOUT -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
        <div class="w-full lg:w-1/2 relative">
          <div class="absolute -top-4 -left-4 md:-top-6 md:-left-6 w-3/4 h-3/4 bg-meridian-tint rounded-3xl z-0"></div>
          <?= pic($c['about_image'], $c['about_alt'], '(min-width: 1024px) 600px, 100vw', 'relative z-10 rounded-3xl shadow-2xl w-full object-cover aspect-[4/3] border-[6px] border-white') ?>
        </div>
        <div class="w-full lg:w-1/2">
          <span class="eyebrow">Who we are</span>
          <h2 class="h2 mb-6"><?= e($c['about_title']) ?></h2>
          <div class="lead space-y-6"><?= paras($c['about_body']) ?></div>
        </div>
      </div>
    </section>

    <!-- VISION + PHILOSOPHY -->
    <section class="py-16 md:py-24 bg-slate-900 relative overflow-hidden">
      <div class="absolute -top-24 -right-24 w-96 h-96 bg-[#c42329]/20 rounded-full blur-3xl pointer-events-none" aria-hidden="true"></div>
      <div class="relative max-w-7xl mx-auto px-4 sm:px-6 grid lg:grid-cols-2 gap-12 lg:gap-16">
        <div>
          <span class="eyebrow-light block">Our vision</span>
          <h2 class="text-3xl md:text-4xl font-extrabold text-white tracking-tight mb-6"><?= e($c['vision_title']) ?></h2>
          <?= paras($c['vision_intro'], 'text-slate-300 text-base md:text-lg font-light leading-relaxed mb-8') ?>
          <blockquote class="border-l-4 border-[#c42329] pl-6 py-2 mb-8">
            <p class="font-serif-accent italic text-2xl md:text-3xl text-white leading-snug">“<?= e($c['vision_quote']) ?>”</p>
          </blockquote>
          <?= paras($c['vision_more'], 'text-slate-400 font-light leading-relaxed') ?>
        </div>
        <div>
          <span class="eyebrow-light block">Our philosophy</span>
          <h2 class="text-3xl md:text-4xl font-extrabold text-white tracking-tight mb-6"><?= e($c['philosophy_title']) ?></h2>
          <?= paras($c['philosophy_intro'], 'text-slate-300 text-base md:text-lg font-light leading-relaxed mb-8') ?>
          <ol class="space-y-4">
          <?php foreach (lines($c['beliefs']) as $i => $b): ?>
            <li class="flex items-center gap-5 bg-white/5 border border-white/10 rounded-2xl p-5"><span class="pillar-num !bg-white/10 !text-[#ff6b70] !border-white/10"><?= sprintf('%02d', $i + 1) ?></span><span class="text-white font-semibold text-lg"><?= e($b) ?></span></li>
          <?php endforeach; ?>
          </ol>
        </div>
      </div>
    </section>

    <!-- WHY WE STAND OUT -->
    <section class="py-16 md:py-24 bg-meridian-tin border-b border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
        <div class="w-full lg:w-1/2">
          <span class="eyebrow">Why Meridian</span>
          <h2 class="h2 mb-6"><?= e($c['standout_title']) ?></h2>
          <?= paras($c['standout_body'], 'lead mb-8') ?>
          <ul class="grid sm:grid-cols-2 gap-4">
          <?php foreach (lines($c['standout_points']) as $p): ?>
            <li class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm font-semibold text-slate-900"><?= e($p) ?></li>
          <?php endforeach; ?>
          </ul>
        </div>
        <div class="w-full lg:w-1/2">
          <?= pic($c['standout_image'], $c['standout_alt'], '(min-width: 1024px) 600px, 100vw', 'rounded-3xl shadow-2xl w-full object-cover aspect-[4/3] border-[6px] border-white') ?>
        </div>
      </div>
    </section>

    <!-- THE MERIDIAN EDGE -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="text-center mb-12 md:mb-16">
          <span class="eyebrow">The Meridian edge</span>
          <h2 class="h2 mb-4"><?= e($c['edge_title']) ?></h2>
          <?= paras($c['edge_intro'], 'lead max-w-2xl mx-auto') ?>
        </div>
        <div class="space-y-16 md:space-y-24">
        <?php foreach ($c['edge'] as $i => $row): ?>
          <div class="edge<?= $i % 2 ? ' edge-flip' : '' ?>">
            <div class="edge-text"><h3><?= e($row['title']) ?></h3><?= paras($row['text']) ?></div>
            <div class="edge-media"><?= pic($row['image'], $row['alt'], '(min-width: 1024px) 560px, 100vw') ?></div>
          </div>
        <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- CAMPUS -->
    <section class="py-16 md:py-24 bg-slate-50 border-y border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="text-center mb-12 md:mb-16">
          <span class="eyebrow">Campus</span>
          <h2 class="h2 mb-4"><?= e($c['campus_title']) ?></h2>
          <?= paras($c['campus_intro'], 'lead max-w-2xl mx-auto') ?>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($c['facilities'] as $fac): ?>
          <article class="facility"><div class="facility-media"><?= pic($fac['image'], $fac['alt'], '(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw') ?></div>
            <div class="facility-body"><h3><?= e($fac['title']) ?></h3><?= paras($fac['text']) ?></div></article>
        <?php endforeach; ?>
          <a href="<?= u('gallery/') ?>" class="facility justify-center items-center text-center p-8 bg-[#0f172a]! hover:bg-[#c42329]! transition-colors">
            <span class="text-white text-2xl font-extrabold mb-2">See the campus</span>
            <span class="text-slate-300 text-sm uppercase tracking-widest font-bold">Open the gallery →</span>
          </a>
        </div>
      </div>
    </section>

    <!-- STUDENT-CENTRED -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
        <div class="w-full lg:w-1/2 order-2 lg:order-1">
          <?= pic($c['approach_image'], $c['approach_alt'], '(min-width: 1024px) 600px, 100vw', 'rounded-3xl shadow-2xl w-full object-cover aspect-[4/3] border-[6px] border-white') ?>
        </div>
        <div class="w-full lg:w-1/2 order-1 lg:order-2">
          <span class="eyebrow">Our approach</span>
          <h2 class="h2 mb-6"><?= e($c['approach_title']) ?></h2>
          <?= paras($c['approach_intro'], 'lead mb-6') ?>
          <ul class="space-y-3 mb-8">
            <?php foreach (lines($c['approach_points']) as $item): ?>
            <li class="flex items-center gap-3 text-slate-800 font-medium"><span class="w-6 h-6 rounded-full bg-red-50 text-[#c42329] flex items-center justify-center text-sm shrink-0" aria-hidden="true">✓</span><?= e($item) ?></li>
            <?php endforeach; ?>
          </ul>
          <?= paras($c['approach_closing'], 'lead') ?>
          <a href="<?= u('about/leadership-team/') ?>" class="inline-flex items-center gap-2 mt-8 py-2 text-[#c42329] font-bold hover:text-[#0f172a] transition-colors group uppercase tracking-wider text-sm">Meet our leadership <span class="group-hover:translate-x-1 transition-transform" aria-hidden="true">→</span></a>
        </div>
      </div>
    </section>
<?php cta_band($s);
