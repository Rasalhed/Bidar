<?php
// Config used by the automated tests only (sqlite, throw-away data). Not for production.
$root = is_dir(__DIR__ . '/tests') ? __DIR__ : dirname(__DIR__);
return [
    'mail_from' => 'notifications@example.com',
    'mail_transport' => static function ($to, $subject, $body, $headers, $envelope) use ($root): bool {
        if ($envelope !== '-fnotifications@example.com' || !str_contains($headers, 'From: Bidar <notifications@example.com>')) return false;
        return file_put_contents($root . '/data/mail.jsonl', json_encode([$to, $body]) . "\n", FILE_APPEND | LOCK_EX) !== false;
    },
    'db_driver' => 'sqlite', 'sqlite_path' => $root . '/data/test.sqlite', 'base_url' => 'http://127.0.0.1:8099', 'install_key' => 'local-test-key-123456', 'debug' => true, 'ai_mock' => true, 'contact_email' => 'info@example.com', 'owner_name_ar' => 'شركة غذاء المستقبل ذ.م.م', 'owner_name_en' => 'Future Foods LLC'];
