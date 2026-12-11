<?php
// Copy this file to config.php (same folder) and fill in your own values.
// config.php is never shown to visitors, and it is not part of the upload package.
return [
    // --- Database (GoDaddy cPanel -> MySQL Databases) ---------------------------------------
    'db_driver' => 'mysql',            // 'mysql' on GoDaddy
    'db_host'   => 'localhost',
    'db_name'   => 'cpanelusername_meridian',
    'db_user'   => 'cpanelusername_meridian',
    'db_pass'   => 'PUT-THE-DATABASE-PASSWORD-HERE',

    // --- Email alerts for every new enquiry / application -----------------------------------
    'notify_email' => 'connect@meridiankompally.com',
    'from_email'   => 'no-reply@meridiankompally.com',   // must be an address on your own domain

    // --- One-time setup page (/admin/setup.php) ----------------------------------------------
    // Make up a long random phrase. Open /admin/setup.php?token=THAT-PHRASE to create the tables
    // and the first admin login, then delete admin/setup.php from the server.
    'setup_token' => 'CHANGE-THIS-TO-A-LONG-RANDOM-PHRASE',

    // --- Used to hash visitor addresses for the rate limit. Any random text. ----------------
    'secret' => 'CHANGE-THIS-TO-RANDOM-TEXT',

    // --- Meta (Facebook / Instagram) lead ads: leave blank until you connect Meta ------------
    // Create a System User in Meta Business Settings, give it your Page and Ad Account, and generate a token
    // with these permissions: leads_retrieval, pages_show_list, pages_read_engagement, pages_manage_ads, ads_read (pages_manage_metadata is optional).
    'meta_access_token' => '',                 // the long-lived System User token (keep it secret)
    'meta_app_secret'   => '',                 // Meta app dashboard -> Settings -> Basic -> App secret
    'meta_verify_token' => '',                 // any long random text; type the same text into Meta's webhook setup
    'meta_api_version'  => 'v23.0',            // Meta retires old versions about yearly: update this when told to
    // 'site_url' => 'https://meridiankompally.com',   // used in links inside alert emails
// While the new site is reviewed in a subfolder (meridiankompally.com/newsite/):
// 'site_path'   => '/newsite/',   // the folder the site lives in; remove it (or set '/') when it replaces the main site
// 'review_mode' => true,          // hides every page from Google and switches off the Google Ads tags; remove at launch
// After changing either one, sign in as admin and press Website > Rebuild all pages.
];
