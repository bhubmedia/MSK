<?php
$page['title'] = 'Thank You | Meridian School Kompally';
$page['description'] = 'Thank you for your submission. Our team will reach out shortly with the next steps.';
$page['robots'] = 'noindex, nofollow';
$page['canonical'] = null;
$page['hide_enquire_tab'] = true;
// Google Ads tag, kept exactly as on the old thank-you page (counts enquiries from ads).
$page['head'] = <<<'HTML'
  <script async src="https://www.googletagmanager.com/gtm.js?id=AW-17771329305"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
  </script>

HTML;
?>
    <section class="bg-meridian-tin pt-36 pb-20 md:pt-48 md:pb-28">
      <div class="max-w-3xl mx-auto px-4 sm:px-6 text-center">
        <div class="w-20 h-20 rounded-full bg-[#c42329] text-white flex items-center justify-center mx-auto mb-8 shadow-xl" aria-hidden="true">
          <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </div>
        <h1 class="text-4xl md:text-6xl font-extrabold text-slate-900 tracking-tight mb-4"><?= e($c['title']) ?></h1>
        <?= paras($c['message'], 'lead mb-2') ?>
        <?php if ($c['response'] !== ''): ?><p class="text-sm font-bold uppercase tracking-widest text-[#c42329]"><?= e($c['response']) ?></p><?php endif; ?>

        <ol class="grid sm:grid-cols-3 gap-4 text-left mb-12 mt-12">
        <?php foreach ($c['steps'] as $i => $st): ?>
          <li class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm"><span class="pillar-num mb-4"><?= sprintf('%02d', $i + 1) ?></span><h2 class="font-bold text-slate-900 mb-1"><?= e($st['title']) ?></h2><?php if ($st['text'] !== ''): ?><p class="text-sm text-slate-500"><?= e($st['text']) ?></p><?php endif; ?></li>
        <?php endforeach; ?>
        </ol>

        <div class="flex flex-col sm:flex-row gap-4 justify-center">
          <a href="<?= u() ?>" class="bg-[#c42329] text-white px-8 py-4 rounded-md font-bold text-sm tracking-wider hover:bg-[#0f172a] transition-colors uppercase">Back to home</a>
          <a href="tel:+<?= e($s['phone_number']) ?>" class="border border-slate-300 text-slate-900 px-8 py-4 rounded-md font-bold text-sm tracking-wider hover:bg-white transition-colors uppercase">Call <?= e($s['phone_display']) ?></a>
        </div>
      </div>
    </section>
