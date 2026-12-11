<?php
// Home page (the approved index6 design).
$page['title'] = $c['seo_title'];
$page['description'] = $c['seo_description'];
$page['nav'] = 'home';
$page['meta_pixel'] = true;   // Meta Pixel on the home page only (layout.php), as the client asked
$page['head'] = '  <script type="application/ld+json">' . json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'School',
    'name' => $s['school_name'],
    'url' => SITE_URL,
    'logo' => SITE_URL . 'assets/media/medlogo.0o20vo08rd6ea.png',
    'image' => SITE_URL . 'assets/img/og-home.jpg',
    'description' => 'IB and CBSE school in Kompally, Hyderabad, offering Pre-K to Grade 8 on a 6-acre campus.',
    'telephone' => '+' . $s['phone_number'],
    'email' => $s['email'],
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Survey No 108 and 109/B, opposite Subiksha Towers, Satyam Enclave',
        'addressLocality' => 'Kompally, Hyderabad', 'addressRegion' => 'Telangana', 'postalCode' => '500014', 'addressCountry' => 'IN'],
    'sameAs' => array_values(array_filter([$s['linkedin_url'], $s['facebook_url'], $s['youtube_url'], $s['instagram_url'], $s['x_url']])),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . "</script>\n";

// Borders between the four highlights (2 columns on phones, 4 on desktop).
$statClass = ['', ' border-l border-gray-100 lg:border-none', ' border-t border-gray-100 lg:border-t-0 pt-6 lg:pt-0', ' border-t border-l border-gray-100 lg:border-t-0 lg:border-l-0 pt-6 lg:pt-0'];
$closing = preg_replace('/\bMeridian\b/', '<span class="text-[#ee7d31] font-bold text-xl md:text-2xl">Meridian</span>', e($c['why_closing']), 1);
?>
    <!-- HERO SECTION -->
    <section class="relative min-h-[70vh] md:min-h-[85vh] py-32 flex items-center justify-center overflow-hidden mt-10 md:mt-16">
      <video id="hero-video" class="absolute inset-0 w-full h-full object-cover scale-105" muted loop playsinline preload="none" poster="<?= u('assets/video/home-poster.webp') ?>" aria-hidden="true">
        <source src="<?= u('assets/video/home-360.mp4') ?>" type="video/mp4" media="(max-width: 767px)">
        <source src="<?= u('assets/video/home-720.mp4') ?>" type="video/mp4">
      </video>
      <div class="absolute inset-0 bg-gradient-to-r from-black/80 via-black/50 to-black/10"></div>
      <div class="relative z-10 text-center md:text-left w-full pl-4 pr-10 sm:px-6 max-w-7xl mx-auto mt-12 md:mt-16">
        <div class="max-w-3xl mx-auto md:mx-0">
          <h1 class="text-4xl md:text-6xl lg:text-7xl font-extrabold text-white mb-6 leading-tight tracking-tight drop-shadow-lg">
            <?= e($c['hero_title']) ?><br>
            <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#e0383e] to-red-400"><?= e($c['hero_highlight']) ?></span>
          </h1>
          <?= paras($c['hero_intro'], 'text-base md:text-xl lg:text-2xl text-gray-200 mb-10 font-light leading-relaxed drop-shadow-md') ?>
          <div class="flex flex-col sm:flex-row gap-4 justify-center md:justify-start">
            <a href="<?= u('admissions/') ?>" class="bg-meridian-red text-white px-8 py-4 rounded-md font-bold text-sm tracking-wider hover:bg-[#a31d22] transition-all shadow-lg text-center uppercase">Admissions <?= e($s['admissions_year']) ?></a>
            <a href="<?= u('beyond-academics/') ?>" class="bg-white/10 backdrop-blur-md border border-white/20 text-white px-8 py-4 rounded-md font-bold text-sm tracking-wider hover:bg-white hover:text-slate-900 transition-all shadow-lg text-center uppercase">Explore Campus Life</a>
          </div>
        </div>
      </div>
      <button type="button" id="video-toggle" class="absolute right-14 bottom-20 md:bottom-24 z-10 w-11 h-11 rounded-full bg-black/40 hover:bg-black/60 text-white backdrop-blur flex items-center justify-center" aria-label="Pause background video">
        <svg class="w-4 h-4" viewBox="0 0 16 16" aria-hidden="true"><path data-icon="pause" d="M4 2h3v12H4zM9 2h3v12H9z" fill="currentColor"/><path data-icon="play" d="M4 2l10 6-10 6z" fill="currentColor" hidden/></svg>
      </button>
    </section>

    <!-- STATS -->
    <div class="relative z-20 -mt-10 md:-mt-16 mb-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-6 md:p-10 lg:p-12 grid grid-cols-2 lg:grid-cols-4 gap-6 md:gap-8 lg:divide-x divide-gray-100">
      <?php foreach ($c['stats'] as $i => $st): ?>
        <div class="text-center px-2 md:px-4<?= $statClass[$i] ?? '' ?>">
          <div class="text-4xl md:text-5xl font-extrabold text-gray-900 mb-2"><?= e($st['big']) ?><?php if ($st['accent'] !== ''): ?><span class="text-meridian-red text-2xl md:text-3xl"><?= e($st['accent']) ?></span><?php endif; ?></div>
          <p class="text-xs md:text-sm font-bold text-gray-500 uppercase tracking-widest"><?= e($st['label']) ?></p>
        </div>
      <?php endforeach; ?>
      </div>
    </div>

    <!-- WELCOME -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col lg:flex-row items-center gap-12 lg:gap-16">
        <div class="w-full lg:w-1/2 relative">
          <div class="absolute -top-4 -left-4 md:-top-6 md:-left-6 w-3/4 h-3/4 bg-meridian-tint rounded-3xl z-0"></div>
          <?= pic($c['welcome_image'], $c['welcome_alt'], '(min-width: 1024px) 600px, 100vw', 'relative z-10 rounded-3xl shadow-2xl w-full object-cover aspect-[4/3] border-[6px] border-white') ?>
          <?php if ($c['badge_big'] !== ''): ?>
          <div class="absolute -bottom-6 -right-6 md:-bottom-8 md:-right-8 bg-meridian-red text-white p-6 rounded-2xl shadow-2xl z-20 max-w-[200px] border border-white/20 hidden md:block">
            <p class="font-extrabold text-3xl mb-1"><?= e($c['badge_big']) ?></p>
            <p class="text-xs text-red-100 uppercase tracking-widest font-semibold"><?= e($c['badge_small']) ?></p>
          </div>
          <?php endif; ?>
        </div>
        <div class="w-full lg:w-1/2 mt-8 lg:mt-0">
          <span class="text-meridian-red font-bold tracking-widest uppercase text-sm mb-3 block">Welcome To Meridian Kompally</span>
          <h2 class="text-3xl md:text-4xl lg:text-5xl font-extrabold text-gray-900 mb-6 leading-tight tracking-tight"><?= e($c['welcome_title']) ?></h2>
          <div class="text-base md:text-lg text-gray-600 leading-relaxed space-y-6 font-light"><?= paras($c['welcome_body']) ?></div>
          <div class="mt-10">
            <a href="<?= u('about/best-cbse-ib-schools-in-kompally/') ?>" class="inline-flex items-center gap-2 py-2 text-meridian-red font-bold hover:text-[#0f172a] transition-colors group uppercase tracking-wider text-sm">
              Discover Meridian Kompally <span class="group-hover:translate-x-1 transition-transform" aria-hidden="true">→</span>
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- WHY PARENTS CHOOSE -->
    <section class="py-16 md:py-24 bg-meridian-tin relative overflow-hidden border-y border-slate-100">
      <div class="text-center mb-16 relative z-10 px-4">
        <p class="text-meridian-red font-bold tracking-widest uppercase text-sm mb-3">Why Meridian</p>
        <h2 class="text-3xl md:text-4xl lg:text-5xl font-extrabold text-slate-900 mb-6 tracking-tight"><?= e($c['why_title']) ?></h2>
        <?= paras($c['why_intro'], 'text-slate-600 max-w-3xl mx-auto text-base md:text-lg leading-relaxed font-light') ?>
      </div>
      <div class="absolute inset-0 overflow-hidden z-0 opacity-40 pointer-events-none hidden md:block">
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-[#ee7d31]/10 rounded-full blur-3xl"></div>
        <div class="absolute bottom-0 -left-24 w-96 h-96 bg-[#c42329]/10 rounded-full blur-3xl"></div>
      </div>
      <div class="max-w-5xl mx-auto px-4 sm:px-6 relative z-10">
        <ol class="grid grid-cols-1 gap-4 mb-16">
        <?php foreach (lines($c['pillars']) as $i => $p): $n = sprintf('%02d', $i + 1); ?>
          <li class="pillar"><span class="pillar-mark" aria-hidden="true"><?= $n ?></span><span class="pillar-num"><?= $n ?></span><h3><?= e($p) ?></h3></li>
        <?php endforeach; ?>
        </ol>
        <?php if ($c['why_closing'] !== ''): ?>
        <div class="bg-gradient-to-r from-[#0f172a] to-[#1e293b] rounded-2xl p-6 md:p-10 text-center premium-shadow border-t-4 border-[#c42329] hover:scale-[1.01] transition-transform duration-500 mt-8">
          <p class="text-white text-base md:text-xl font-medium leading-relaxed max-w-4xl mx-auto tracking-wide"><?= $closing ?></p>
        </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- CAMPUS HIGHLIGHTS -->
    <section class="py-16 md:py-24 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="text-center mb-12 md:mb-16">
          <span class="text-meridian-red font-bold tracking-widest uppercase text-sm mb-3 block">Campus</span>
          <h2 class="text-3xl md:text-4xl lg:text-5xl font-extrabold text-gray-900 mb-4"><?= e($c['campus_title']) ?></h2>
          <?= paras($c['campus_intro'], 'text-gray-600 max-w-2xl mx-auto text-base md:text-lg font-light') ?>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
        <?php foreach ($c['campus_cards'] as $card): ?>
          <div class="feature-card">
            <?php if ($card['icon'] !== ''): ?><div class="feature-icon" aria-hidden="true"><?= e($card['icon']) ?></div><?php endif; ?>
            <h3><?= e($card['title']) ?></h3>
            <ul><?php foreach (lines($card['items']) as $li): ?><li><?= e($li) ?></li><?php endforeach; ?></ul>
          </div>
        <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- PROGRAMMES (horizontal scroll on desktop) -->
    <section class="py-16 md:py-24 bg-slate-900 relative border-t border-slate-800" id="programmes">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 mb-10 md:mb-12 text-center md:text-left">
        <span class="text-[#ff6b70] font-bold tracking-widest uppercase text-sm mb-3 block">Academics</span>
        <h2 class="text-3xl md:text-4xl lg:text-5xl font-extrabold text-white mb-4 tracking-tight"><?= e($c['prog_title']) ?></h2>
        <?= paras($c['prog_intro'], 'text-slate-400 text-base md:text-lg font-light') ?>
      </div>
      <div class="campus-scroll w-full md:overflow-x-auto md:scroll-smooth relative" id="campus-scroll-container" tabindex="0" aria-label="Programmes, scroll sideways">
        <div class="flex flex-col md:flex-row gap-6 px-4 sm:px-6 md:px-12 lg:px-[10%] pb-4 md:pb-12 md:w-max items-stretch">
        <?php foreach ($c['programmes'] as $pg): ?>
          <article class="prog-card">
            <div class="prog-media">
              <?= pic($pg['image'], $pg['alt'], '(min-width: 768px) 380px, 100vw') ?>
              <?php if ($pg['tags'] !== ''): ?><div class="prog-tags"><?php foreach (array_filter(array_map('trim', explode(',', $pg['tags']))) as $tag): ?><span><?= e($tag) ?></span><?php endforeach; ?></div><?php endif; ?>
            </div>
            <div class="prog-body">
              <h3><?= e($pg['title']) ?></h3>
              <?php if ($pg['sub'] !== ''): ?><p class="prog-sub"><?= e($pg['sub']) ?></p><?php endif; ?>
              <?= paras($pg['text'], 'prog-text') ?>
              <a href="<?= u($pg['link']) ?>" class="prog-btn"><?= e($pg['button']) ?></a>
            </div>
          </article>
        <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- LATEST FROM THE BLOG: the three newest posts -->
    <section class="py-16 md:py-24 bg-white border-t border-gray-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-10 md:mb-12 gap-4">
          <div>
            <span class="text-meridian-red font-bold tracking-widest uppercase text-sm mb-3 block">Latest From Our Blog</span>
            <h2 class="text-3xl md:text-4xl lg:text-5xl font-extrabold text-gray-900 tracking-tight"><?= e($c['blog_title']) ?></h2>
          </div>
          <a href="<?= u('blog/') ?>" class="hidden md:inline-flex items-center gap-2 text-meridian-red font-bold hover:text-[#a31d22] transition-colors group uppercase tracking-wider text-sm">View All Articles <span class="group-hover:translate-x-1 transition-transform" aria-hidden="true">→</span></a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
        <?php foreach (array_slice(site_posts(), 0, 3) as $i => $p) echo post_card($p, $i === 2 ? 'md:col-span-2 lg:col-span-1 md:w-1/2 lg:w-full md:mx-auto' : ''); ?>
        </div>
        <div class="mt-10 text-center md:hidden">
          <a href="<?= u('blog/') ?>" class="inline-flex items-center justify-center w-full bg-slate-900 text-white font-bold py-3.5 rounded-lg hover:bg-slate-800 transition-colors uppercase tracking-wider text-sm shadow-md">View All Articles</a>
        </div>
      </div>
    </section>
