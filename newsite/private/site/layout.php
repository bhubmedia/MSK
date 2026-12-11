<?php
// Page frame for every public page: head, header, mobile menu, footer. Variables: $page, $body, $s (settings).
$nav = $page['nav'];
$top = fn(string $key) => $nav === $key ? ' aria-current="page" data-on' : '';
$menu = [
    'about' => ['About Us', 'about/best-cbse-ib-schools-in-kompally/', [
        ['About Meridian School', 'about/best-cbse-ib-schools-in-kompally/'], ['Leadership Team', 'about/leadership-team/']]],
    'academics' => ['Academics', 'academics/holistic-education-kompally/', [
        ['Holistic Education', 'academics/holistic-education-kompally/'], ['Activity Based Learning', 'activitybased/'],
        ['IB Curriculum', 'top-ib-school-kompally-hyd/'], ['CBSE Curriculum', 'best-cbse-school-kompally-hyd/']]],
    'beyond' => ['Beyond Academics', 'beyond-academics/', []],
    'admissions' => ['Admissions', 'admissions/', []],
    'gallery' => ['Gallery', 'gallery/', []],
    'blog' => ['Blog', 'blog/', []],
    'contact' => ['Contact', 'contact/', []],
];
$canonical = $page['canonical'];
$chevron = '<svg class="h-3.5 w-3.5 transition-transform duration-300 group-hover:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>';
$socials = [
    'facebook_url' => ['Facebook', 'M22.675 0h-21.35C.597 0 0 .597 0 1.325v21.351C0 23.403.597 24 1.325 24H12.82v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.597 1.323-1.325V1.325C24 .597 23.403 0 22.675 0z'],
    'instagram_url' => ['Instagram', 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z'],
    'youtube_url' => ['YouTube', 'M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2C0 8.1 0 12 0 12s0 3.9.5 5.8a3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1c.5-1.9.5-5.8.5-5.8s0-3.9-.5-5.8zM9.6 15.6V8.4l6.2 3.6-6.2 3.6z'],
    'linkedin_url' => ['LinkedIn', 'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z'],
    'x_url' => ['X', 'M18.9 1.2h3.7l-8 9.2 9.4 12.4h-7.4l-5.8-7.6-6.6 7.6H.5l8.6-9.8L0 1.2h7.6l5.2 6.9 6.1-6.9zm-1.3 19.4h2L6.5 3.3H4.3l13.3 17.3z'],
];
$logo = u('assets/media/medlogo.0o20vo08rd6ea.png?v=1.0005');
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#c42329">
  <title><?= e($page['title']) ?></title>
  <meta name="description" content="<?= e($page['description']) ?>">
  <meta name="robots" content="<?= e($page['robots']) ?>">
<?php if ($canonical !== null): ?>
  <link rel="canonical" href="<?= e(SITE_URL . $canonical) ?>">
  <meta property="og:type" content="<?= e($page['og_type'] ?? 'website') ?>">
  <meta property="og:url" content="<?= e(SITE_URL . $canonical) ?>">
  <meta property="og:title" content="<?= e($page['title']) ?>">
  <meta property="og:description" content="<?= e($page['description']) ?>">
  <meta property="og:image" content="<?= e(SITE_URL . ($page['og_image'] ?? 'assets/img/og-home.jpg')) ?>">
  <meta property="og:locale" content="en_IN">
  <meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
  <link rel="icon" href="<?= u('favicon.ico?favicon.073mckulwwwjc.ico') ?>" sizes="any">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;1,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= u('assets/home67.css?v=9') ?>">
  <script src="<?= u('assets/msk.js?v=3') ?>" defer></script>
  <script src="<?= u('assets/utm.js?v=1.0005') ?>" defer></script>
  <script src="<?= u('assets/forms.js?v=1.0007') ?>" defer></script>
<?php if (empty($page['ads_off'])): // Google Ads tag on every page, as on the live site ?>
  <script async src="https://www.googletagmanager.com/gtag/js?id=AW-17771329305"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', 'AW-17771329305');
  </script>
<?php endif; ?>
<?php if (!empty($page['meta_pixel'])): // on in the /newsite review copy too, as the client asked ?>
  <!-- Meta Pixel Code -->
  <script>
  !function(f,b,e,v,n,t,s)
  {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
  n.callMethod.apply(n,arguments):n.queue.push(arguments)};
  if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
  n.queue=[];t=b.createElement(e);t.async=!0;
  t.src=v;s=b.getElementsByTagName(e)[0];
  s.parentNode.insertBefore(t,s)}(window, document,'script',
  'https://connect.facebook.net/en_US/fbevents.js');
  fbq('init', '1107505272302435');
  fbq('track', 'PageView');
  </script>
  <noscript><img height="1" width="1" alt="" style="display:none"
  src="https://www.facebook.com/tr?id=1107505272302435&ev=PageView&noscript=1"
  /></noscript>
  <!-- End Meta Pixel Code -->
<?php endif; ?>
<?= $page['head'] ?>
</head>
<body class="antialiased overflow-x-hidden relative">
  <a href="#main" class="skip-link">Skip to content</a>
<?php if (empty($page['hide_enquire_tab'])): ?>
  <a href="<?= u('admissions/') ?>" class="fixed right-0 top-1/2 z-[100] bg-[#c42329] hover:bg-[#0f172a] text-white font-bold py-5 md:py-6 px-2.5 md:px-3 rounded-l-lg shadow-2xl ring-1 ring-white/70 transition-colors duration-300 sticky-contact tracking-widest text-xs md:text-sm uppercase">Enquire</a>
<?php endif; ?>

  <header class="fixed top-0 w-full z-50 bg-white/95 backdrop-blur-lg border-b border-slate-200 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-20 lg:h-24 flex justify-between items-center gap-4">
      <a href="<?= u() ?>" class="flex items-center gap-3 shrink-0" aria-label="<?= e($s['school_name']) ?> home">
        <img src="<?= $logo ?>" alt="Meridian School" class="h-10 md:h-12 lg:h-14 w-auto object-contain" width="200" height="56">
      </a>
<?php if (!empty($page['bare'])): ?>
      <a href="tel:+<?= e($s['phone_number']) ?>" class="bg-[#c42329] text-white px-5 py-3 rounded-md font-bold text-xs tracking-wider hover:bg-[#0f172a] transition-colors shadow-md uppercase">Call <?= e($s['phone_display']) ?></a>
<?php else: ?>
      <nav class="hidden lg:flex gap-4 xl:gap-8 font-medium text-xs tracking-wider text-slate-600 uppercase items-center h-full" aria-label="Main">
      <?php foreach ($menu as $key => [$label, $href, $children]): ?>
        <?php if ($children): ?>
        <div class="relative group flex items-center h-full whitespace-nowrap">
          <a href="<?= u($href) ?>" class="nav-top flex items-center gap-1 hover:text-[#c42329] transition-colors group-focus-within:text-[#c42329]"<?= $top($key) ?>><span><?= e($label) ?></span><?= $chevron ?></a>
          <span class="nav-line absolute bottom-6 left-0 w-0 h-0.5 bg-[#c42329] transition-all group-hover:w-full"></span>
          <div class="absolute top-[80px] lg:top-[96px] left-0 w-56 bg-white border border-gray-100 shadow-lg opacity-0 invisible group-hover:opacity-100 group-hover:visible group-focus-within:opacity-100 group-focus-within:visible group-[.nav-open]:opacity-100 group-[.nav-open]:visible group-[.nav-open]:translate-y-0 transition-all duration-300 -translate-y-2 group-hover:translate-y-0 z-50">
            <ul class="py-2 text-xs text-gray-700 normal-case tracking-normal font-normal">
            <?php foreach ($children as $i => [$cl, $ch]): ?>
              <li><a href="<?= u($ch) ?>" class="block px-6 py-3 hover:text-[#c42329] transition-colors<?= $i < count($children) - 1 ? ' border-b border-gray-50' : '' ?>"><?= e($cl) ?></a></li>
            <?php endforeach; ?>
            </ul>
          </div>
        </div>
        <?php else: ?>
        <a href="<?= u($href) ?>" class="nav-top hover:text-[#c42329] transition-colors relative group flex items-center h-full whitespace-nowrap"<?= $top($key) ?>><span><?= e($label) ?></span><span class="nav-line absolute bottom-6 left-0 w-0 h-0.5 bg-[#c42329] transition-all group-hover:w-full"></span></a>
        <?php endif; ?>
      <?php endforeach; ?>
      </nav>
      <div class="flex items-center gap-4">
        <a href="<?= u('admissions/') ?>" class="hidden md:inline-block bg-slate-900 text-white px-6 py-3 rounded-md font-semibold text-xs tracking-wider hover:bg-[#c42329] transition-all shadow-md hover:shadow-lg shrink-0">ENQUIRE NOW</a>
        <button id="mobileMenuBtn" type="button" class="lg:hidden p-2 text-slate-900" aria-label="Open menu" aria-controls="mobile-menu" aria-expanded="false">
          <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
      </div>
<?php endif; ?>
    </div>
  </header>
<?php if (empty($page['bare'])): ?>

  <div id="mobile-menu" class="fixed inset-y-0 right-0 w-full sm:w-80 bg-white z-[110] shadow-2xl translate-x-full lg:hidden flex flex-col" aria-label="Menu">
    <div class="p-6 flex justify-between items-center border-b border-slate-100">
      <img src="<?= $logo ?>" alt="Meridian School" class="h-8 w-auto object-contain" width="114" height="32">
      <button id="closeMenuBtn" type="button" class="p-2 text-slate-500 hover:text-[#c42329]" aria-label="Close menu">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>
    <div class="p-6 flex-grow overflow-y-auto">
      <ul class="mobile-nav space-y-4 text-sm font-bold tracking-wider uppercase text-slate-800">
        <li><a href="<?= u() ?>" class="block hover:text-[#c42329]"<?= $top('home') ?>>Home</a></li>
      <?php foreach ($menu as $key => [$label, $href, $children]): ?>
        <?php if ($children): ?>
        <li><span class="block text-slate-400 mb-2 text-xs"><?= e($label) ?></span>
          <ul class="space-y-1 pl-4 border-l-2 border-slate-100 text-xs text-slate-600 normal-case tracking-normal">
          <?php foreach ($children as [$cl, $ch]): ?><li><a href="<?= u($ch) ?>" class="block hover:text-[#c42329]"><?= e($cl) ?></a></li><?php endforeach; ?>
          </ul></li>
        <?php else: ?>
        <li><a href="<?= u($href) ?>" class="block hover:text-[#c42329]"<?= $top($key) ?>><?= e($label) ?></a></li>
        <?php endif; ?>
      <?php endforeach; ?>
        <li><a href="<?= u('careers/') ?>" class="block hover:text-[#c42329]"<?= $top('careers') ?>>Careers</a></li>
        <li><a href="<?= e($s['parent_login_url']) ?>" class="block hover:text-[#c42329]">Parent Login</a></li>
      </ul>
    </div>
    <div class="p-6 bg-slate-50 border-t border-slate-100">
      <a href="<?= u('admissions/') ?>" class="block w-full text-center bg-[#c42329] text-white py-3 rounded-md font-bold text-sm tracking-wider uppercase">Enquire Now</a>
    </div>
  </div>
<?php endif; ?>

  <main id="main">
<?= $body ?>
  </main>

  <footer class="bg-[#0f172a] text-slate-300 pt-16 md:pt-20 pb-10 border-t-4 border-[#c42329]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 lg:gap-8 mb-12 md:mb-16">
        <div class="lg:pr-6">
          <a href="<?= u() ?>" class="inline-block mb-6" aria-label="<?= e($s['school_name']) ?> home">
            <img src="<?= $logo ?>" alt="Meridian School" class="h-16 md:h-20 w-auto object-contain bg-white px-4 py-2 rounded-xl shadow-lg" loading="lazy" width="230" height="80">
          </a>
          <p class="text-slate-400 text-sm leading-relaxed mb-8 font-light"><?= e($s['school_name']) ?>. <?= e($s['footer_tagline']) ?>.</p>
          <div class="flex flex-wrap gap-3">
          <?php foreach ($socials as $key => [$label, $d]): if ($s[$key] === '') { continue; } ?>
            <a href="<?= e($s[$key]) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>" class="social-btn"><svg fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $d ?>"/></svg></a>
          <?php endforeach; ?>
          </div>
        </div>
        <div>
          <h2 class="foot-title"><span class="w-2 h-2 rounded-full bg-[#ee7d31]"></span>Explore Meridian</h2>
          <ul class="foot-list">
            <li><a href="<?= u('about/best-cbse-ib-schools-in-kompally/') ?>">About Meridian</a></li>
            <li><a href="<?= u('about/leadership-team/') ?>">Leadership Team</a></li>
            <li><a href="<?= u('beyond-academics/') ?>">Beyond Academics</a></li>
            <li><a href="<?= u('gallery/') ?>">Gallery</a></li>
            <li><a href="<?= u('careers/') ?>">Careers</a></li>
            <li><a href="<?= u('admissions/') ?>" class="font-semibold hover:text-[#ff6b70]!">Admissions Process</a></li>
          </ul>
        </div>
        <div>
          <h2 class="foot-title"><span class="w-2 h-2 rounded-full bg-[#c42329]"></span>Academics</h2>
          <ul class="foot-list">
            <li><a href="<?= u('academics/holistic-education-kompally/') ?>">Holistic Education</a></li>
            <li><a href="<?= u('activitybased/') ?>">Activity Based Learning</a></li>
            <li><a href="<?= u('top-ib-school-kompally-hyd/') ?>">IB Curriculum</a></li>
            <li><a href="<?= u('best-cbse-school-kompally-hyd/') ?>">CBSE Curriculum</a></li>
            <li><a href="<?= u('blog/') ?>">Blog</a></li>
          </ul>
        </div>
        <div>
          <h2 class="foot-title"><span class="w-2 h-2 rounded-full bg-[#ee7d31]"></span>Contact &amp; Support</h2>
          <ul class="space-y-5 text-slate-400 text-sm font-light">
            <li class="flex items-start gap-4">
              <svg class="w-5 h-5 shrink-0 mt-0.5 text-[#ff6b70]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              <span class="leading-relaxed"><strong class="text-slate-200 font-medium block"><?= e($s['trust_name']) ?></strong><?= e($s['address']) ?></span>
            </li>
            <li class="flex items-start gap-4">
              <svg class="w-5 h-5 shrink-0 mt-0.5 text-[#ff6b70]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
              <span class="leading-relaxed"><strong class="text-slate-200 font-medium block">Admissions Helpdesk:</strong><a href="tel:+<?= e($s['phone_number']) ?>" class="hover:text-white"><?= e($s['phone_display']) ?></a> · <a href="https://wa.me/<?= e($s['whatsapp_number']) ?>" class="hover:text-white">WhatsApp</a></span>
            </li>
            <li class="flex items-start gap-4">
              <svg class="w-5 h-5 shrink-0 mt-0.5 text-[#ff6b70]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
              <span class="leading-relaxed"><strong class="text-slate-200 font-medium block">Email Us:</strong><a href="mailto:<?= e($s['email']) ?>" class="hover:text-white"><?= e($s['email']) ?></a></span>
            </li>
          </ul>
        </div>
      </div>
      <div class="border-t border-slate-800 pt-8 flex flex-col md:flex-row justify-between items-center text-xs text-slate-400 tracking-wider text-center md:text-left gap-4">
        <p>&copy; <?= date('Y') ?> <?= e($s['school_name']) ?>. All rights reserved.</p>
        <a href="<?= e($s['parent_login_url']) ?>" class="hover:text-white py-2">Parent Login</a>
      </div>
    </div>
  </footer>
</body>
</html>
