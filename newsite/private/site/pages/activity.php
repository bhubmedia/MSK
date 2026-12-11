<?php
$page['title'] = $c['seo_title'];
$page['description'] = $c['seo_description'];
$page['nav'] = 'academics';
$cardSizes = '(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw';

page_hero('Activity Based Learning', $c['hero_eyebrow'], e($c['hero_title']), $c['hero_intro'], $c['hero_image'], '');
?>
    <!-- LEARNING BY DOING -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
        <div class="w-full lg:w-1/2">
          <span class="eyebrow">Our approach</span>
          <h2 class="h2 mb-6"><?= e($c['intro_title']) ?></h2>
          <div class="lead space-y-5"><?= paras($c['intro_body']) ?></div>
          <?php if ($c['intro_points'] !== ''): ?>
          <ul class="chips mt-8"><?php foreach (lines($c['intro_points']) as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
          <?php endif; ?>
        </div>
        <div class="w-full lg:w-1/2 relative">
          <div class="absolute -bottom-4 -right-4 md:-bottom-6 md:-right-6 w-3/4 h-3/4 bg-meridian-tint rounded-3xl z-0"></div>
          <?= pic($c['intro_image'], $c['intro_alt'], '(min-width: 1024px) 600px, 100vw', 'relative z-10 rounded-3xl shadow-2xl w-full object-cover aspect-[4/3] border-[6px] border-white') ?>
        </div>
      </div>
    </section>

    <!-- SUBJECTS -->
    <section class="py-16 md:py-24 bg-slate-50 border-y border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <?= sec_head('In every subject', $c['subjects_title'], $c['subjects_intro']) ?>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <?php foreach ($c['subjects'] as $card): ?>
          <article class="facility"><div class="facility-media"><?= pic($card['image'], $card['alt'], '(min-width: 1024px) 300px, (min-width: 640px) 50vw, 100vw') ?></div>
            <div class="facility-body"><h3><?= e($card['title']) ?></h3><p><?= e($card['text']) ?></p></div></article>
        <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- CAMPUS -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <?= sec_head('Campus', $c['spaces_title'], $c['spaces_intro']) ?>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($c['spaces'] as $card): ?>
          <article class="facility"><div class="facility-media"><?= pic($card['image'], $card['alt'], $cardSizes) ?></div>
            <div class="facility-body"><h3><?= e($card['title']) ?></h3><p><?= e($card['text']) ?></p></div></article>
        <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- STAGES -->
    <section class="py-16 md:py-24 bg-meridian-tin border-y border-slate-100">
      <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <?= sec_head('Stage by stage', $c['stages_title']) ?>
        <div class="space-y-16 md:space-y-24">
        <?php foreach ($c['stages'] as $i => $row): ?>
          <div class="edge<?= $i % 2 ? ' edge-flip' : '' ?>">
            <div class="edge-text">
              <p class="stage-kicker"><?= e($row['label']) ?></p><h3><?= e($row['title']) ?></h3><p><?= e($row['text']) ?></p>
              <?php if ($row['points'] !== ''): ?>
              <ul class="mini-points"><?php foreach (pairs($row['points']) as [$h, $t]): ?><li><strong><?= e($h) ?></strong><?php if ($t !== ''): ?><span><?= e($t) ?></span><?php endif; ?></li><?php endforeach; ?></ul>
              <?php endif; ?>
            </div>
            <div class="edge-media"><?= pic($row['image'], $row['alt'], '(min-width: 1024px) 560px, 100vw') ?></div>
          </div>
        <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- WHY IT WORKS -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <?= sec_head('The Meridian advantage', $c['why_title'], $c['why_body']) ?>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <?php foreach (pairs($c['why_points']) as $i => [$h, $t]): ?>
          <article class="core"><span class="core-icon font-black text-[#c42329]" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></span><h3><?= e($h) ?></h3><?php if ($t !== ''): ?><p><?= e($t) ?></p><?php endif; ?></article>
        <?php endforeach; ?>
        </div>
      </div>
    </section>

<?php $lines = lines($c['difference']); if ($lines): $last = array_pop($lines); ?>
    <!-- THE MERIDIAN DIFFERENCE -->
    <section class="py-16 md:py-24 bg-slate-900 relative overflow-hidden">
      <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-[#c42329]/20 rounded-full blur-3xl pointer-events-none" aria-hidden="true"></div>
      <div class="relative max-w-4xl mx-auto px-4 sm:px-6 text-center">
        <span class="eyebrow-light block">The Meridian difference</span>
        <?php foreach ($lines as $l): ?><p class="text-slate-300 text-lg md:text-2xl font-light leading-relaxed mb-4"><?= e($l) ?></p><?php endforeach; ?>
        <p class="font-serif-accent italic text-3xl md:text-5xl text-white leading-tight mt-8"><?= e($last) ?></p>
      </div>
    </section>
<?php endif;
faq_section($c['faqs']);
cta_band($s);
