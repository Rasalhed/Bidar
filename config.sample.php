<?php
// Copy this file to ../bidar-config.php (one level ABOVE the web folder on the server;
// in this repository for local testing, copy it to ./bidar-config.php). Never commit the real file.
return [
    // 'sqlite' for local testing, 'mysql' on Krystal
    'db_driver' => 'mysql',
    'db_host'   => 'localhost',
    'db_name'   => 'CPANELUSER_bidar',
    'db_user'   => 'CPANELUSER_bidar',
    'db_pass'   => 'CHANGE-ME',
    // sqlite only:
    // 'sqlite_path' => __DIR__ . '/data/bidar.sqlite',

    'site_name'   => 'Bidar',
    'base_url'    => 'https://example.com',      // no trailing slash
    'mail_from'   => 'no-reply@example.com',
    'contact_email' => 'info@example.com',
    'install_key' => 'CHANGE-ME-LONG-RANDOM-TEXT', // needed once for /install.php
    'debug'       => false,
    'owner_name_ar' => 'شركة غذاء المستقبل ذ.م.م',
    'owner_name_en' => 'Future Foods LLC',
];
