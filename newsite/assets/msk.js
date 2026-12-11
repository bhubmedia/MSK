// Shared behaviour for the public pages: mobile menu, sideways programme scroller, hero video pause button.
(function () {
  // Opened straight from disk (file://), a link to a folder shows a file listing, so point it at the folder's index.html.
  // On the web server nothing changes.
  if (location.protocol === 'file:') {
    document.querySelectorAll('a[href]').forEach(function (a) {
      var h = a.getAttribute('href');
      if (!/^(https?:|mailto:|tel:|#|\/\/)/.test(h)) a.setAttribute('href', h.replace(/^([^?#]*\/)?(?=[?#]|$)/, function (m) { return (m || './') + 'index.html'; }));
    });
  }

  var menu = document.getElementById('mobile-menu'), openBtn = document.getElementById('mobileMenuBtn'), closeBtn = document.getElementById('closeMenuBtn');
  if (menu && openBtn && closeBtn) {
    var setMenu = function (open) {
      menu.classList.toggle('menu-open', open);
      document.body.style.overflow = open ? 'hidden' : '';
      openBtn.setAttribute('aria-expanded', open);
      (open ? closeBtn : openBtn).focus();
    };
    openBtn.addEventListener('click', function () { setMenu(true); });
    closeBtn.addEventListener('click', function () { setMenu(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && menu.classList.contains('menu-open')) setMenu(false); });
  }

  var sc = document.getElementById('campus-scroll-container');
  if (sc) sc.addEventListener('wheel', function (e) {
    if (innerWidth < 768) return;
    var atEnd = sc.scrollLeft + sc.clientWidth >= sc.scrollWidth - 1, atStart = sc.scrollLeft <= 0;
    if ((e.deltaY > 0 && !atEnd) || (e.deltaY < 0 && !atStart)) { e.preventDefault(); sc.scrollLeft += e.deltaY; }
  }, { passive: false });

  var v = document.getElementById('hero-video'), t = document.getElementById('video-toggle');
  if (v && t) {
    var lite = matchMedia('(prefers-reduced-motion: reduce)').matches || (navigator.connection && navigator.connection.saveData);
    if (!lite) { var p = v.play(); if (p) p.catch(function () {}); }
    var sync = function () {
      t.setAttribute('aria-label', v.paused ? 'Play background video' : 'Pause background video');
      t.querySelector('[data-icon=pause]').toggleAttribute('hidden', v.paused);
      t.querySelector('[data-icon=play]').toggleAttribute('hidden', !v.paused);
    };
    v.addEventListener('play', sync); v.addEventListener('pause', sync); sync();
    t.addEventListener('click', function () { v.paused ? v.play() : v.pause(); });
  }
})();
