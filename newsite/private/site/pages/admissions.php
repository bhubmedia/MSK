<?php
$page['title'] = $c['seo_title'];
$page['description'] = $c['seo_description'];
$page['nav'] = 'admissions';
$page['hide_enquire_tab'] = true;
$link = fn(string $m, string $href) => '<a href="' . u($href) . '" class="text-[#c42329] font-semibold underline underline-offset-4">' . $m . '</a>';
// The first "IB" and "CBSE" in the note link to their curriculum pages (the URLs are lower case, so they never match again).
$note = preg_replace_callback('/\bIB\b/', fn() => $link('IB', 'top-ib-school-kompally-hyd/'), e($c['classes_note']), 1);
$note = preg_replace_callback('/\bCBSE\b/', fn() => $link('CBSE', 'best-cbse-school-kompally-hyd/'), $note, 1);

page_hero('Admissions', $c['hero_eyebrow'], e($c['hero_title']), $c['hero_intro'], $c['hero_image'], '');
?>
    <section class="py-16 md:py-24 bg-meridian-tin">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 grid lg:grid-cols-[minmax(0,6fr)_minmax(0,5fr)] gap-10 lg:gap-16 items-start">
        <div class="space-y-12">
          <div>
            <span class="eyebrow">Classes</span>
            <h2 class="h2 mb-6"><?= e($c['classes_title']) ?></h2>
            <div class="grid sm:grid-cols-3 gap-4">
            <?php foreach ($c['classes'] as $g): ?>
              <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
                <h3 class="font-extrabold text-slate-900 text-lg mb-1"><?= e($g['title']) ?></h3>
                <p class="text-sm text-slate-500"><?= e($g['classes']) ?></p>
              </div>
            <?php endforeach; ?>
            </div>
            <?php if ($c['classes_note'] !== ''): ?><p class="lead mt-6"><?= $note ?></p><?php endif; ?>
          </div>

          <div>
            <span class="eyebrow">How it works</span>
            <h2 class="h2 mb-6"><?= e($c['steps_title']) ?></h2>
            <ol class="space-y-4">
            <?php foreach ($c['steps'] as $i => $st): ?>
              <li class="pillar"><span class="pillar-num"><?= sprintf('%02d', $i + 1) ?></span><div class="relative"><h3><?= e($st['title']) ?></h3><?php if ($st['text'] !== ''): ?><p class="text-slate-500 text-sm mt-1"><?= e($st['text']) ?></p><?php endif; ?></div></li>
            <?php endforeach; ?>
            </ol>
          </div>

          <div class="bg-[#0f172a] rounded-2xl p-6 md:p-8 border-t-4 border-[#c42329] flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div>
              <p class="text-white font-bold text-lg"><?= e($c['help_title']) ?></p>
              <p class="text-slate-400 text-sm"><?= e($c['help_text']) ?></p>
            </div>
            <div class="flex flex-wrap gap-3">
              <a href="tel:+<?= e($s['phone_number']) ?>" class="bg-[#c42329] text-white px-5 py-3 rounded-md font-bold text-sm hover:bg-white hover:text-[#c42329] transition-colors"><?= e($s['phone_display']) ?></a>
              <a href="https://wa.me/<?= e($s['whatsapp_number']) ?>" class="border border-white/30 text-white px-5 py-3 rounded-md font-bold text-sm hover:bg-white/10 transition-colors">WhatsApp</a>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 md:p-10 lg:sticky lg:top-32 order-first lg:order-none" id="enquire">
          <h2 class="text-2xl font-extrabold text-slate-900 mb-1"><?= e($c['form_title']) ?></h2>
          <p class="text-sm text-slate-500 mb-6">All fields are required unless marked optional.</p>
          <?php enquiry_form('admissions', 'Submit admissions enquiry'); ?>
        </div>
      </div>
    </section>
