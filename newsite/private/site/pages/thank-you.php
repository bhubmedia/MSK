<?php
$page['title'] = 'Thank You | Meridian School Kompally';
$page['description'] = 'Thank you for your submission. Our team will reach out shortly with the next steps.';
$page['robots'] = 'noindex, nofollow';
$page['canonical'] = null;
$page['hide_enquire_tab'] = true;
// Counts one Google Ads lead, as on the live site (v2). The Ads tag itself is in layout.php on every page.
$page['head'] = <<<'HTML'
  <script>
    // Counts one Google Ads lead when someone has just sent an enquiry form (every form lands on this page).
    // Reloading this page, opening it directly, or sending a careers application does not count.
    (function () {
      var LABEL = '';   // paste the Google Ads conversion label here, e.g. 'AbC1dEfGhIjK' (the part after AW-17771329305/)
      var fromForm = false;
      try { fromForm = sessionStorage.getItem('msk_lead') === '1'; sessionStorage.removeItem('msk_lead'); } catch (e) {}
      if (!fromForm || typeof gtag !== 'function') return;
      gtag('event', 'generate_lead');
      if (LABEL) { gtag('event', 'conversion', { send_to: 'AW-17771329305/' + LABEL }); }
    })();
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
