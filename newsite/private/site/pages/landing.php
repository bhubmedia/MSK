<?php
// Google Ads landing page: no main menu, hidden from search engines, Google Ads tag kept from the old page.
$page['title'] = 'Best IB & CBSE School in Kompally, Hyderabad | Meridian';
$page['description'] = 'Meridian School Kompally: IB & CBSE, a 6-acre campus, activity-based learning, and admissions for ' . $s['admissions_year'] . '. Book a campus visit.';
$page['robots'] = 'noindex, nofollow';
$page['canonical'] = null;
$page['bare'] = true;
$page['hide_enquire_tab'] = true;
$page['head'] = <<<'HTML'
  <script async src="https://www.googletagmanager.com/gtm.js?id=AW-17771329305"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
  </script>

HTML;
?>
    <section class="relative bg-slate-900 overflow-hidden pt-28 pb-14 md:pt-36 md:pb-20">
      <?= pic($c['hero_image'], '', '100vw', 'absolute inset-0 w-full h-full object-cover opacity-40', false) ?>
      <div class="absolute inset-0 bg-gradient-to-r from-black/85 via-black/70 to-black/40"></div>
      <div class="relative max-w-7xl mx-auto px-4 sm:px-6 grid lg:grid-cols-[1fr_440px] gap-10 lg:gap-14 items-center">
        <div>
          <?php if ($c['badge'] !== ''): ?><p class="inline-block bg-[#c42329] text-white text-xs md:text-sm font-bold uppercase tracking-widest px-4 py-2 rounded-full mb-6"><?= e($c['badge']) ?></p><?php endif; ?>
          <h1 class="text-4xl md:text-6xl font-extrabold text-white leading-tight tracking-tight mb-4"><?= e($c['title']) ?></h1>
          <?php if ($c['subtitle'] !== ''): ?><p class="text-lg md:text-2xl text-slate-200 font-light mb-8"><?= e($c['subtitle']) ?></p><?php endif; ?>
          <?php if ($c['highlights'] !== ''): ?>
          <ul class="grid sm:grid-cols-2 gap-3 mb-8">
          <?php foreach (lines($c['highlights']) as $h): ?>
            <li class="flex items-center gap-3 text-white font-semibold"><span class="w-6 h-6 rounded-full bg-[#c42329] flex items-center justify-center text-xs shrink-0" aria-hidden="true">✓</span><?= e($h) ?></li>
          <?php endforeach; ?>
          </ul>
          <?php endif; ?>
          <?= paras($c['visit_text'], 'text-slate-300 max-w-xl') ?>
        </div>

        <div id="ppc-lead-form" class="bg-white rounded-3xl shadow-2xl p-6 md:p-8">
          <h2 class="text-2xl font-extrabold text-slate-900 mb-1"><?= e($c['form_title']) ?></h2>
          <?= paras($c['form_intro'], 'text-sm text-slate-500 mb-5') ?>
          <form class="enq-form" action="<?= u('api/submit.php') ?>" method="post" data-lead-form="landing">
            <input type="hidden" name="form" value="landing">
            <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <div class="field"><label for="lp-parent">Parent name</label><input id="lp-parent" name="parent_name" type="text" required maxlength="120" autocomplete="name"></div>
            <div class="field"><label for="lp-phone">Mobile number</label><input id="lp-phone" name="phone" type="tel" inputmode="numeric" required maxlength="10" placeholder="10 digits" autocomplete="tel-national"></div>
            <div class="grid grid-cols-2 gap-3">
              <div class="field"><label for="lp-age">Child's age</label><input id="lp-age" name="child_age" type="text" required maxlength="30" placeholder="e.g. 4"></div>
              <div class="field"><label for="lp-curr">Curriculum</label>
                <select id="lp-curr" name="curriculum" required><option value="" disabled selected>Select</option><option>CBSE</option><option>IB</option><option>Both / undecided</option></select></div>
            </div>
            <button type="submit" class="enq-submit">Book my visit</button>
            <?php if ($c['form_note'] !== ''): ?><p class="text-xs font-bold uppercase tracking-widest text-[#c42329] text-center"><?= e($c['form_note']) ?></p><?php endif; ?>
          </form>
        </div>
      </div>
    </section>

    <section class="py-14 md:py-20 bg-meridian-tin">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 grid md:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($c['sections'] as $sec): ?>
        <article class="bg-white rounded-3xl p-6 md:p-8 border border-slate-100 shadow-sm">
          <h2 class="text-xl md:text-2xl font-extrabold text-slate-900 mb-4 leading-snug"><?= e($sec['title']) ?></h2>
          <?= paras($sec['text'], 'text-slate-600 mb-4') ?>
          <?php if ($sec['points'] !== ''): ?><ul class="ticks mb-4"><?php foreach (lines($sec['points']) as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul><?php endif; ?>
          <?= paras($sec['after'], 'text-slate-500 text-sm') ?>
        </article>
      <?php endforeach; ?>
      </div>
    </section>

    <section class="bg-[#c42329]">
      <div class="max-w-5xl mx-auto px-4 sm:px-6 py-14 md:py-20 text-center">
        <h2 class="text-3xl md:text-4xl font-extrabold text-white tracking-tight mb-4"><?= e($c['closing_title']) ?></h2>
        <?= paras($c['closing_text'], 'text-red-100 text-lg mb-8') ?>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
          <a href="#ppc-lead-form" class="bg-white text-[#c42329] px-8 py-4 rounded-md font-bold text-sm tracking-wider hover:bg-slate-900 hover:text-white transition-colors uppercase">Book a visit</a>
          <a href="tel:+<?= e($s['phone_number']) ?>" class="border border-white/40 text-white px-8 py-4 rounded-md font-bold text-sm tracking-wider hover:bg-white/10 transition-colors uppercase">Call <?= e($s['phone_display']) ?></a>
        </div>
      </div>
    </section>
