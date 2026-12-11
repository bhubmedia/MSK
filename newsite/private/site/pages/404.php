<?php
// Shown for any address that does not exist (.htaccess ErrorDocument), so its links start from the site root.
$page['title'] = 'Page not found | Meridian School Kompally';
$page['description'] = 'This page could not be found.';
$page['robots'] = 'noindex, nofollow';
$page['canonical'] = null;
$links = [['Home', ''], ['Admissions', 'admissions/'], ['About Meridian', 'about/best-cbse-ib-schools-in-kompally/'], ['Blog', 'blog/'], ['Contact', 'contact/']];
?>
    <section class="bg-meridian-tin pt-36 pb-20 md:pt-48 md:pb-28">
      <div class="max-w-3xl mx-auto px-4 sm:px-6 text-center">
        <p class="font-serif-accent italic text-7xl md:text-9xl text-[#c42329] leading-none mb-6" aria-hidden="true">404</p>
        <h1 class="text-3xl md:text-5xl font-extrabold text-slate-900 tracking-tight mb-4"><?= e($c['title']) ?></h1>
        <?= paras($c['message'], 'lead mb-10') ?>
        <ul class="flex flex-wrap justify-center gap-3">
        <?php foreach ($links as $i => [$label, $href]): ?>
          <li><a href="<?= u($href) ?>" class="<?= $i === 0 ? 'bg-[#c42329] text-white border-[#c42329] hover:bg-[#0f172a] hover:border-[#0f172a]' : 'bg-white text-slate-900 border-slate-200 hover:border-[#c42329] hover:text-[#c42329]' ?> inline-block border px-6 py-3 rounded-md font-bold text-sm tracking-wider uppercase transition-colors"><?= e($label) ?></a></li>
        <?php endforeach; ?>
        </ul>
      </div>
    </section>