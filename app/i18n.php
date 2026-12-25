<?php
declare(strict_types=1);

function site_languages(): array
{
    return ['ar'=>'العربية', 'en'=>'English', 'bn'=>'বাংলা', 'hi'=>'हिन्दी', 'ur'=>'اردو'];
}

function is_site_language(string $code): bool { return isset(site_languages()[$code]); }
function lang(): string { return $GLOBALS['LANG'] ?? 'ar'; }
function dir_attr(?string $code = null): string { return in_array($code ?? lang(), ['ar','ur'], true) ? 'rtl' : 'ltr'; }
function language_name(): string
{
    return ['ar'=>'Arabic', 'en'=>'English', 'bn'=>'Bengali', 'hi'=>'Hindi', 'ur'=>'Urdu'][lang()] ?? 'English';
}

/** Accept the digits entered by common keyboards for the five supported languages. */
function ascii_digits(string $input): string
{
    static $digits;
    if ($digits === null) {
        $digits = [];
        foreach (['٠١٢٣٤٥٦٧٨٩','۰۱۲۳۴۵۶۷۸۹','০১২৩৪৫৬৭৮৯','०१२३४५६७८९'] as $set) {
            foreach (mb_str_split($set) as $n=>$char) $digits[$char] = (string)$n;
        }
    }
    return strtr($input, $digits);
}

function init_lang(): void
{
    $cookie = $_COOKIE['lang'] ?? null;
    $GLOBALS['LANG'] = is_string($cookie) && is_site_language($cookie) ? $cookie : 'ar';
    if (!is_string($cookie) || !is_site_language($cookie)) {
        $saved = current_user()['lang'] ?? null;
        if (is_string($saved) && is_site_language($saved)) $GLOBALS['LANG'] = $saved;
    }
}

/** Local interface strings only. Published posts use the separate post_text() renderer. */
function tr_text(string $english, ?string $locale = null): string
{
    static $overrides, $catalog = [];
    $code = $locale ?? lang();
    $index = ['bn'=>0, 'hi'=>1, 'ur'=>2][$code] ?? null;
    if ($index === null || $english === '') return $english;
    if ($overrides === null) {
        $overrides = [];
        foreach (['additional','formats','common','places','interactive','garden','planner','studies','advice','public_sources','review','growers','membership','market','post_reader','applications','seller','event_actions','events','admin_events','lessons','quick','harvest','personal','varieties'] as $group) {
            $overrides += require __DIR__."/translations/$group.php";
        }
    }
    if (isset($overrides[$english][$index])) return $overrides[$english][$index];
    // Split the larger catalog into stable buckets so edits stay small.
    $bucket = crc32($english) & 7;
    $catalog[$code][$bucket] ??= require __DIR__."/translations/$code/$bucket.php";
    return $catalog[$code][$bucket][$english] ?? $english;
}

function L(string $ar, string $en): string
{
    return lang() === 'ar' ? $ar : tr_text($en);
}

/** New locales reuse the English keys, including keys contributed by feature files. */
function load_lang(string $l): array
{
    if (!is_site_language($l)) $l = 'en';
    if ($l !== 'ar' && $l !== 'en') {
        return array_map(static fn(string $s): string => tr_text($s, $l), load_lang('en'));
    }
    $out = require APP_DIR . "/lang/$l.php";
    foreach (glob(APP_DIR . "/lang/{$l}_*.php") ?: [] as $f) $out = array_merge($out, require $f);
    return $out;
}

function t(string $key): string
{
    static $tr = [];
    $l = lang();
    $tr[$l] ??= load_lang($l);
    if (isset($tr[$l][$key])) return $tr[$l][$key];
    $tr['en'] ??= load_lang('en');
    return $tr['en'][$key] ?? $key;
}

function set_lang(string $l): void
{
    if (!is_site_language($l)) return;
    setcookie('lang', $l, ['expires' => now() + 86400 * 365, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
    $GLOBALS['LANG'] = $_COOKIE['lang'] = $l;
    if (isset($_SESSION['pending_signup'])) $_SESSION['pending_signup']['lang'] = $l;
    $u = current_user();
    if ($u) q('UPDATE users SET lang = ? WHERE id = ?', [$l, $u['id']]);
}
