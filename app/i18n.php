<?php
declare(strict_types=1);

function init_lang(): void
{
    $l = $_COOKIE['lang'] ?? '';
    if (!in_array($l, ['ar', 'en'], true)) $l = 'ar';
    $GLOBALS['LANG'] = $l;
    $u = current_user();
    if ($u && in_array($u['lang'], ['ar', 'en'], true) && !isset($_COOKIE['lang'])) $GLOBALS['LANG'] = $u['lang'];
}
function lang(): string { return $GLOBALS['LANG'] ?? 'ar'; }
function dir_attr(): string { return lang() === 'ar' ? 'rtl' : 'ltr'; }

function t(string $key): string
{
    static $tr = [];
    $l = lang();
    if (!isset($tr[$l])) $tr[$l] = require APP_DIR . "/lang/$l.php";
    if (isset($tr[$l][$key])) return $tr[$l][$key];
    static $fallback = null;
    if ($fallback === null) $fallback = require APP_DIR . '/lang/en.php';
    return $fallback[$key] ?? $key;
}

function set_lang(string $l): void
{
    if (!in_array($l, ['ar', 'en'], true)) return;
    setcookie('lang', $l, ['expires' => now() + 86400 * 365, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
    $_COOKIE['lang'] = $l;
    $u = current_user();
    if ($u) q('UPDATE users SET lang = ? WHERE id = ?', [$l, $u['id']]);
}
