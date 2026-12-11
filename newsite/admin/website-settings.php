<?php
// Website settings: contact details, social links, admissions year. Shown on every page, so saving republishes them all.
// Admins and website editors only. See private/CMS-PLAN.md.
declare(strict_types=1);
require __DIR__ . '/../private/bootstrap.php';
require PRIVATE_DIR . '/admin_ui.php';
require PRIVATE_DIR . '/cms.php';
require PRIVATE_DIR . '/site/site.php';
$user = require_role('admin', 'editor');

$values = cms_settings();
$errors = [];

if (cms_ready() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r = cms_save_settings($_POST, (int)$user['id']);
    if ($r['errors']) {
        $values = $r['values'];
        $errors = $r['errors'];
    } elseif (!$r['changed']) {
        flash('Nothing changed.');
        redirect('/admin/website-settings.php');
    } else {
        $failed = cms_republish_all();
        $n = count($r['changed']);
        flash($failed
            ? 'Saved, but some pages could not be updated: ' . $failed[0]
            : 'Saved ' . $n . ' change' . ($n === 1 ? '' : 's') . ' and updated all ' . count(site_pages()) . ' website pages.', $failed ? 'err' : 'ok');
        redirect('/admin/website-settings.php');
    }
}

website_page('Website settings', 'settings', $user);
?>
<div class="head"><div><h1>Website settings</h1><p class="sub">Contact details, social links and the admissions year. They appear on every page, so saving updates the whole website straight away.</p></div></div>
<?php if ($errors): ?><div class="flash flash-err" role="alert" style="max-width:760px">Please fix the <?= count($errors) ?> highlighted field<?= count($errors) === 1 ? '' : 's' ?>. Nothing was saved.</div><?php endif; ?>

<form method="post" class="f" style="max-width:760px" novalidate><?= csrf_field() ?>
<?php
$group = null;
foreach (CMS_SETTINGS_FIELDS as $f) {
    if ($f['group'] !== $group) {
        echo $group === null ? '' : '</fieldset></div>';
        $group = $f['group'];
        echo '<div class="card" style="margin-bottom:16px"><fieldset style="border:0;margin:0;padding:0"><legend><h3 style="margin:0 0 12px">' . e($group) . '</h3></legend>';
    }
    echo cms_field_html($f, $values[$f['key']], $errors[$f['key']] ?? null);
}
echo '</fieldset></div>';
?>
  <button class="btn btn-red" type="submit">Save and update website</button>
</form>
<?php admin_footer();
