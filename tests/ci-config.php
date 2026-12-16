<?php
// Config used by the automated tests only (sqlite, throw-away data). Not for production.
return ['db_driver' => 'sqlite', 'sqlite_path' => (is_dir(__DIR__ . '/tests') ? __DIR__ : dirname(__DIR__)) . '/data/test.sqlite', 'base_url' => 'http://127.0.0.1:8099', 'install_key' => 'local-test-key-123456', 'debug' => true, 'ai_mock' => true, 'contact_email' => 'info@example.com', 'owner_name_ar' => 'شركة غذاء المستقبل ذ.م.م', 'owner_name_en' => 'Future Foods LLC'];
