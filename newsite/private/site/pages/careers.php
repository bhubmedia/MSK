<?php
$page['title'] = $c['seo_title'];
$page['description'] = $c['seo_description'];
$page['nav'] = 'careers';
// Must match POSITIONS in api/submit.php, which refuses anything else.
$positions = ['Math Teacher', 'Science Teacher', 'English Teacher', 'Social Studies Teacher', 'Physical Education Teacher', 'Art Teacher', 'Music Teacher',
    'Computer Science Teacher', 'Principal', 'Vice Principal', 'Administrative Staff', 'Counselor', 'Librarian', 'Other'];

page_hero('Careers', $c['hero_eyebrow'], e($c['hero_title']), $c['hero_intro'], $c['hero_image'], '');
?>
    <section class="py-16 md:py-24 bg-meridian-tin">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 grid lg:grid-cols-[2fr_3fr] gap-12 lg:gap-16 items-start">
        <div>
          <span class="eyebrow">Work with us</span>
          <h2 class="h2 mb-6"><?= e($c['intro_title']) ?></h2>
          <div class="lead space-y-5 mb-8"><?= paras($c['intro_body']) ?></div>
          <?php if ($c['perks'] !== ''): ?>
          <ul class="ticks"><?php foreach (lines($c['perks']) as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
          <?php endif; ?>
          <p class="text-sm text-slate-500 mt-10">Questions about a role? Email <a class="font-semibold text-[#c42329] hover:underline" href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a>.</p>
        </div>

        <div id="apply" class="bg-white rounded-3xl shadow-xl border border-slate-100 p-6 md:p-10">
          <h2 class="text-2xl md:text-3xl font-extrabold text-slate-900 mb-2"><?= e($c['form_title']) ?></h2>
          <?= paras($c['form_note'], 'text-slate-500 mb-6') ?>
          <form class="enq-form" action="<?= u('api/submit.php') ?>" method="post" enctype="multipart/form-data" data-lead-form="careers">
            <input type="hidden" name="form" value="careers">
            <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <div class="grid sm:grid-cols-2 gap-4 sm:gap-3">
              <div class="field"><label for="car-name">Full name</label><input id="car-name" name="name" type="text" required maxlength="120" autocomplete="name"></div>
              <div class="field"><label for="car-email">Email</label><input id="car-email" name="email" type="email" required maxlength="190" autocomplete="email"></div>
            </div>
            <div class="grid sm:grid-cols-2 gap-4 sm:gap-3">
              <div class="field"><label for="car-phone">Mobile number</label><input id="car-phone" name="phone" type="tel" inputmode="numeric" required maxlength="10" placeholder="10 digits" autocomplete="tel-national"></div>
              <div class="field"><label for="car-position">Position</label>
                <select id="car-position" name="position" required><option value="" disabled selected>Select position</option>
                <?php foreach ($positions as $p): ?><option><?= e($p) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="field"><label for="car-qual">Highest qualification</label><input id="car-qual" name="qualification" type="text" required maxlength="160" placeholder="For example M.Sc., B.Ed."></div>
            <div class="field"><label for="car-cv">CV <span class="font-normal text-slate-400">(PDF or Word, up to 5 MB)</span></label><input id="car-cv" name="cv" type="file" required accept=".pdf,.doc,.docx" class="file:mr-4 file:rounded-md file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-white file:font-semibold"></div>
            <div class="field"><label for="car-note">Why would you like to join Meridian?</label><textarea id="car-note" name="cover_note" rows="4" required maxlength="3000"></textarea></div>
            <button type="submit" class="enq-submit">Submit application</button>
            <p class="text-xs text-slate-500">We use these details only to consider your application.</p>
          </form>
        </div>
      </div>
    </section>
