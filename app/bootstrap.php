<?php
declare(strict_types=1);
define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(APP_DIR));
mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Muscat');

$GLOBALS['CFG'] = (static function () {
    $f = ROOT_DIR . '/bidar-config.php';
    if (is_file($f)) return require $f;
    // Private database-only settings for setup before the public launch.
    $dbFile = ROOT_DIR . '/bidar-db.php';
    if (!is_file($dbFile)) return [];
    return ['setup_only' => true] + (require $dbFile);
})();

function cfg(string $k, $d = null) { return $GLOBALS['CFG'][$k] ?? $d; }

foreach (['db', 'util', 'i18n', 'auth', 'upload', 'layout', 'ui', 'data', 'menu', 'seed', 'content', 'ai', 'handlers_auth', 'handlers_qa', 'handlers_market', 'handlers_content', 'handlers_daleeluk', 'handlers_garden', 'garden', 'plants', 'notify', 'handlers_heal', 'handlers_community', 'handlers_admin', 'handlers_admin2', 'search', 'routes'] as $f) {
    require APP_DIR . "/$f.php";
}

if (cfg('debug')) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else { ini_set('display_errors', '0'); }

foreach (['admin_access','oman_catalog','knowledge','admin_knowledge','knowledge_context','expert_booking','expert_applications','expert_advice','post_translation','events'] as $module) {
    require_once APP_DIR . "/$module.php";
}

function bidar_run(): void
{
    if (cfg('setup_only')) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Bidar is coming soon.';
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if (bidar_expert_host() && !$https) {
        header('Location: https://expert.thebidar.com/', true, 303);
        return;
    }
    if (bidar_admin_host() && !$https) {
        header('Location: https://admin.thebidar.com/', true, 303);
        return;
    }
    session_name(bidar_admin_host() ? '__Host-bidar-admin' : (bidar_expert_host() ? '__Host-bidar-expert' : 'bidar'));
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; font-src 'self'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
    init_lang();
    try {
        dispatch();
    } catch (Throwable $e) {
        error_log('Bidar error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        http_response_code(500);
        if (cfg('debug')) { echo '<pre>' . e((string)$e) . '</pre>'; return; }
        page(t('err_500_title'), '<div class="card center"><h1>' . e(t('err_500_title')) . '</h1><p>' . e(t('err_500_body')) . '</p></div>');
    }
}
