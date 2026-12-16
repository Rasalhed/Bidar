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
/** Inline bilingual text: L('عربي', 'English'). */
function L(string $ar, string $en): string { return (($GLOBALS['LANG'] ?? 'ar') === 'ar') ? $ar : $en; }
function lang(): string { return $GLOBALS['LANG'] ?? 'ar'; }
function dir_attr(): string { return lang() === 'ar' ? 'rtl' : 'ltr'; }

/** All lang/{l}.php and lang/{l}_*.php files are merged, so features can ship their own strings. */
function load_lang(string $l): array
{
    $out = require APP_DIR . "/lang/$l.php";
    foreach (glob(APP_DIR . "/lang/{$l}_*.php") ?: [] as $f) $out = array_merge($out, require $f);
    return $out;
}

function t(string $key): string
{
    static $tr = [];
    $l = lang();
    if (!isset($tr[$l])) $tr[$l] = load_lang($l);
    if (isset($tr[$l][$key])) return $tr[$l][$key];
    static $fallback = null;
    if ($fallback === null) $fallback = load_lang('en');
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
