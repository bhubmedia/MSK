<?php
$page['title'] = $c['seo_title'];
$page['description'] = $c['seo_description'];
$page['nav'] = 'contact';
$page['hide_enquire_tab'] = true;
$maps = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($s['school_name'] . ', ' . $s['address']);

page_hero('Contact', $c['hero_eyebrow'], e($c['hero_title']), $c['hero_intro'], $c['hero_image'], '');
?>
    <section class="py-16 md:py-24 bg-meridian-tin">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] gap-10 lg:gap-16 items-start">
        <div class="space-y-4">
          <div class="bg-white rounded-2xl p-6 md:p-8 border border-slate-100 shadow-sm">
            <h2 class="eyebrow">Visit</h2>
            <p class="font-extrabold text-slate-900 text-xl mb-1"><?= e($s['school_name']) ?></p>
            <p class="text-sm text-slate-500 mb-3"><?= e($s['trust_name']) ?></p>
            <p class="text-slate-700 leading-relaxed mb-5"><?= e($s['address']) ?></p>
            <a href="<?= e($maps) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 py-2 text-[#c42329] font-bold hover:text-[#0f172a] transition-colors uppercase tracking-wider text-sm">Get directions <span aria-hidden="true">→</span></a>
          </div>
          <div class="grid sm:grid-cols-2 gap-4">
            <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
              <h2 class="eyebrow">Call or WhatsApp</h2>
              <a href="tel:+<?= e($s['phone_number']) ?>" class="block font-extrabold text-slate-900 text-lg hover:text-[#c42329] py-1"><?= e($s['phone_display']) ?></a>
              <a href="https://wa.me/<?= e($s['whatsapp_number']) ?>" class="inline-block text-sm font-semibold text-[#c42329] py-2">Message on WhatsApp →</a>
            </div>
            <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm">
              <h2 class="eyebrow">Email</h2>
              <a href="mailto:<?= e($s['email']) ?>" class="block font-bold text-slate-900 hover:text-[#c42329] py-1 break-all"><?= e($s['email']) ?></a>
            </div>
          </div>
          <div class="bg-[#0f172a] rounded-2xl p-6 md:p-8 border-t-4 border-[#c42329]">
            <h2 class="eyebrow-light">Office hours</h2>
            <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
            <?php foreach ($c['hours'] as $h): ?>
              <dt class="text-slate-400"><?= e($h['days']) ?></dt><dd class="text-white font-semibold"><?= e($h['time']) ?></dd>
            <?php endforeach; ?>
            </dl>
          </div>
        </div>

        <div class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 md:p-10">
          <h2 class="text-2xl font-extrabold text-slate-900 mb-1"><?= e($c['form_title']) ?></h2>
          <p class="text-sm text-slate-500 mb-6">All fields are required unless marked optional.</p>
          <?php enquiry_form('contact', 'Send enquiry'); ?>
        </div>
      </div>
    </section>
