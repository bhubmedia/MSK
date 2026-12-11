<?php
// OPTIONAL background job for the Meta Ads integration (command line only, never from the web).
// Not needed: leads are fetched when someone signs in to the admin and by the Refresh button.
// Only add it in cPanel "Cron Jobs" if you also want fetching while nobody is signed in.
//
//   php /home/YOURUSER/public_html/private/cron-meta-sync.php ads     (campaigns, ads and spend: every 30 minutes)
//   php /home/YOURUSER/public_html/private/cron-meta-sync.php leads   (fetches new leads from Meta: every 5 minutes)
//   php /home/YOURUSER/public_html/private/cron-meta-sync.php all     (both)
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/meta_lib.php';
@set_time_limit(280);

$what = $argv[1] ?? 'all';
$say = static function (string $s): void { echo '[' . date('Y-m-d H:i:s') . '] ' . $s . "\n"; };

if (!meta_schema_ready()) {
    $say('Database not updated yet: open Admin -> Meta Ads -> Settings and run the database update.');
    exit(1);
}
if (meta_token() === '') {
    $say('No Meta access token in private/config.php, nothing to do.');
    exit(0);
}

if ($what === 'ads' || $what === 'all') {
    try {
        $r = meta_sync_ads();
        $say('Ads synced: ' . $r['campaigns'] . ' campaigns, ' . $r['ads'] . ' ads');
        $say('Spend rows updated: ' . meta_sync_insights(30));
    } catch (Throwable $ex) {
        meta_log('error', 'Ads sync failed: ' . $ex->getMessage());
        $say('Ads sync failed: ' . $ex->getMessage());
    }
}

if ($what === 'leads' || $what === 'all') {
    try {
        $say('Re-tried leads: ' . meta_retry_failed());
        // lead forms change rarely: refresh them at most once an hour
        $lastForms = (int)strtotime(meta_setting('last_sync_forms') ?: '1970-01-01');
        if (time() - $lastForms > 3600) {
            $say('Forms refreshed: ' . meta_sync_forms());
        }
        // fetch leads newer than the last successful run (15 minutes of overlap), never further back than 3 days
        $last = (int)strtotime(meta_setting('last_sync_leads') ?: '1970-01-01');
        $since = max(time() - 3 * 86400, $last - 900);
        $r = meta_backfill_leads($since, true, 200);
        $say('Catch-up: ' . $r['created'] . ' new, ' . $r['existing'] . ' already here, ' . $r['failed'] . ' failed');
    } catch (Throwable $ex) {
        meta_log('error', 'Lead catch-up failed: ' . $ex->getMessage());
        $say('Lead catch-up failed: ' . $ex->getMessage());
    }
}
