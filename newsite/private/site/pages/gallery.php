<?php
$page['title'] = $c['seo_title'];
$page['description'] = $c['seo_description'];
$page['nav'] = 'gallery';
$albums = array_values(array_unique(array_column($c['photos'], 'album')));

page_hero('Gallery', $c['hero_eyebrow'], e($c['hero_title']), $c['hero_intro'], $c['hero_image'], '');
?>
    <section class="py-12 md:py-20 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <?php if (count($albums) > 1): ?>
        <div class="gal-filters" role="group" aria-label="Show photos from">
          <button type="button" aria-pressed="true" data-album="">All <span><?= count($c['photos']) ?></span></button>
          <?php foreach ($albums as $a): ?>
          <button type="button" aria-pressed="false" data-album="<?= e($a) ?>"><?= e($a) ?> <span><?= count(array_filter($c['photos'], fn($p) => $p['album'] === $a)) ?></span></button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <ul class="gal-grid">
        <?php foreach ($c['photos'] as $p): ?>
          <li data-album="<?= e($p['album']) ?>">
            <a href="<?= u('assets/img/' . $p['image'] . '-1280.webp') ?>" class="gal-item" data-caption="<?= e($p['title']) ?>">
              <?= pic($p['image'], $p['alt'], '(min-width: 1024px) 300px, (min-width: 640px) 33vw, 50vw') ?>
              <span class="gal-cap"><?= e($p['title']) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <dialog class="lightbox" aria-label="Photo viewer">
      <figure><img src="" alt=""><figcaption></figcaption></figure>
      <button type="button" class="lb-close" aria-label="Close">&times;</button>
      <button type="button" class="lb-prev" aria-label="Previous photo">&#8249;</button>
      <button type="button" class="lb-next" aria-label="Next photo">&#8250;</button>
    </dialog>
    <script>
    (function () {
      var buttons = document.querySelectorAll('.gal-filters button');
      var items = Array.prototype.slice.call(document.querySelectorAll('.gal-grid li'));
      buttons.forEach(function (b) {
        b.addEventListener('click', function () {
          buttons.forEach(function (o) { o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
          items.forEach(function (li) { li.hidden = b.dataset.album !== '' && li.dataset.album !== b.dataset.album; });
        });
      });
      var box = document.querySelector('.lightbox');
      if (!box || !box.showModal) { return; }                 // very old browsers just open the photo
      var img = box.querySelector('img'), cap = box.querySelector('figcaption'), at = 0;
      var shown = function () { return items.filter(function (li) { return !li.hidden; }); };
      function show(li) {
        var a = li.querySelector('a'), thumb = a.querySelector('img');
        img.src = a.getAttribute('href'); img.alt = thumb.alt; cap.textContent = a.dataset.caption;
        at = shown().indexOf(li);
      }
      function step(d) { var list = shown(); show(list[(at + d + list.length) % list.length]); }
      items.forEach(function (li) {
        li.querySelector('a').addEventListener('click', function (e) { e.preventDefault(); show(li); box.showModal(); });
      });
      box.querySelector('.lb-close').addEventListener('click', function () { box.close(); });
      box.querySelector('.lb-prev').addEventListener('click', function () { step(-1); });
      box.querySelector('.lb-next').addEventListener('click', function () { step(1); });
      box.addEventListener('click', function (e) { if (e.target === box) { box.close(); } });
      box.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') { step(-1); } if (e.key === 'ArrowRight') { step(1); } });
    })();
    </script>
<?php cta_band($s);
