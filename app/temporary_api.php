<?php
declare(strict_types=1);

namespace Bidar\TemporaryApi;

// This route is served through the existing cPanel Directory Privacy boundary.
// Close permanently at midnight in Muscat after December 31, even if nobody uses it.
const CLOSE_AT = '2027-01-01T00:00:00+04:00';

function closed(): bool
{
    return time() >= strtotime(CLOSE_AT);
}

function protected_directory(): bool
{
    if (!in_array(strtolower((string)($_SERVER['HTTPS'] ?? '')), ['on', '1'], true)) return false;
    if (!empty($_SERVER['REMOTE_USER']) || !empty($_SERVER['REDIRECT_REMOTE_USER'])) return true;
    // Some LiteSpeed configurations consume Basic auth before PHP runs. Require
    // the same live web-root protection as the release guard in that case.
    $rules = @file_get_contents(PUBLIC_DIR . '/.htaccess');
    return is_string($rules)
        && preg_match('/^\h*AuthType\h+Basic\h*\r?$/im', $rules)
        && preg_match('/^\h*Require\h+valid-user\h*\r?$/im', $rules);
}

function check_key(#[\SensitiveParameter] string $key): string
{
    if (!preg_match('/\Ask-[A-Za-z0-9_-]{16,1021}\z/', $key)) {
        return 'Paste the full secret key starting with sk-.';
    }
    // Never send a prompt or photo. Only return our own messages, even for a 401.
    $retry = 'Could not reach OpenAI. Please try again in a few minutes.';
    if (!function_exists('curl_init')) return 'The server needs PHP cURL. Contact the site owner.';
    $ch = curl_init('https://api.openai.com/v1/models');
    if (!$ch) return $retry;
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key],
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15,
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($status === 200 && is_string($body) && is_array(json_decode($body, true)['data'] ?? null)) return '';
    return match ($status) {
        401 => 'OpenAI rejected this key. Copy the full secret from the key creation window and try again.',
        403 => 'This key needs permission to list models. Check the project permissions in OpenAI.',
        429 => 'OpenAI is limiting requests. Please try again later.',
        default => $retry,
    };
}

function installed(string $home): bool
{
    $path = $home . '/data/bidar-openai';
    return file_exists($path) || is_link($path);
}

// Keep the same private file format as Bidar's OpenAI client. A second request
// cannot replace an existing, non-empty directory, even after a simultaneous POST.
function save_once(string $home, #[\SensitiveParameter] string $key): bool
{
    $data = $home . '/data';
    $public = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    if (!$public || str_starts_with($data . '/', rtrim($public, '/') . '/') || is_link($data)
        || installed($home) || !function_exists('sodium_crypto_secretbox')) return false;
    if (!is_dir($data) && !@mkdir($data, 0700) && !is_dir($data)) return false;
    $tmp = $data . '/.setup-' . bin2hex(random_bytes(16));
    if (!@mkdir($tmp, 0700)) return false;
    $mask = umask(0077);
    try {
        $wrap = random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $sealed = $nonce . sodium_crypto_secretbox($key, $nonce, $wrap);
        return @file_put_contents("$tmp/wrap", $wrap) === strlen($wrap)
            && @file_put_contents("$tmp/sealed", $sealed) === strlen($sealed)
            && !closed() && !installed($home) && @rename($tmp, "$data/bidar-openai");
    } finally {
        umask($mask);
        if (is_dir($tmp)) { @unlink("$tmp/wrap"); @unlink("$tmp/sealed"); @rmdir($tmp); }
    }
}

function show(): void
{
    ini_set('display_errors', '0');
    ini_set('zend.exception_ignore_args', '1');
    header('Cache-Control: private, no-store, max-age=0');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    if (closed() || !protected_directory()) { http_response_code(404); return; }
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) { http_response_code(405); return; }
    $home = dirname(__DIR__);
    $config = is_file("$home/bidar-config.php") ? require "$home/bidar-config.php" : [];
    if (!empty($config['ai_mock'])) { http_response_code(404); return; }
    session_name('bidar_api_setup');
    session_start(['cookie_path' => '/API', 'cookie_httponly' => true, 'cookie_secure' => true,
        'cookie_samesite' => 'Strict', 'use_strict_mode' => true, 'use_only_cookies' => true]);
    header('Cache-Control: private, no-store, max-age=0');
    $done = installed($home) || trim((string)($config['openai_api_key'] ?? '')) !== '';
    $saved = $done && !empty($_SESSION['saved']) && $method === 'GET';
    unset($_SESSION['saved']);
    if ($done && !$saved) http_response_code(410);
    $error = '';
    if (!$done && $method === 'POST') {
        if (!isset($_SESSION['csrf']) || !is_string($_POST['csrf'] ?? null)
            || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
            http_response_code(400);
            $error = 'The session expired. Please enter the key again.';
        } elseif (($_SESSION['next_check'] ?? 0) > time()) {
            http_response_code(429);
            $error = 'Wait a moment before trying again.';
        } else {
            $key = is_string($_POST['api_key'] ?? null) ? trim($_POST['api_key']) : '';
            unset($_POST['api_key']);
            $_SESSION['next_check'] = time() + 2;
            $error = check_key($key);
            if ($error === '') {
                if (save_once($home, $key)) {
                    $_SESSION = ['saved' => true];
                    header('Location: /API', true, 303);
                    return;
                }
                $error = 'Could not save the key. Check private storage and PHP Sodium with the site owner.';
            }
        }
    }
    if (!$done) $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
    ?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>OpenAI key · Bidar</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;min-height:100svh;display:grid;place-items:center;padding:20px;background:#f5f0e6;color:#193b2c;font:16px/1.5 system-ui,sans-serif}
main{width:min(100%,440px);background:#fff;border:1px solid #deded0;border-radius:22px;padding:clamp(22px,5vw,38px);box-shadow:0 12px 40px #18382409}
header{display:flex;align-items:center;gap:9px;font:700 22px Georgia,serif;color:#1e5b3a}
h1{margin:28px 0 6px;font-size:26px;letter-spacing:-.6px;line-height:1.25}
p{color:#53665c;font-size:15px;margin:10px 0 0}
input,button{display:block;width:100%;font:inherit;padding:13px 15px;border-radius:12px}
input{margin:20px 0 12px;border:1px solid #adbdb2}
button{background:#1e5b3a;border:0;color:white;cursor:pointer;font-weight:650}
button:hover{background:#133f28}input:focus-visible,button:focus-visible{outline:3px solid #dca53e;outline-offset:2px}
[role=alert]{color:#922927;margin-bottom:12px}
small{display:block;margin-top:18px;color:#58695f}
</style></head><body>
<main>
<header><svg width="32" height="32" viewBox="0 0 100 88" aria-hidden="true"><circle cx="50" cy="32" r="28" fill="#f6ba56"/><path fill="#40805a" d="M50 76Q8 76 6 37Q47 37 50 76"/><path fill="#164637" d="M50 76Q50 30 94 25Q93 71 50 76"/></svg>Bidar <span lang="ar" dir="rtl">بيدار</span></header>
<?php if ($saved): ?>
<h1>Key saved</h1>
<p>OpenAI accepted the key. Bidar saved it on the server and closed this form. You can close this tab.</p>
<?php elseif ($done): ?>
<h1>Setup closed</h1><p>A key is already configured. This page cannot display or replace it.</p>
<?php else: ?>
<h1><label for="api-key">OpenAI API key</label></h1>
<p>Paste the secret key for Bidar. We’ll check it with OpenAI and save it on this server.</p>
<form method="post" action="/API" autocomplete="off">
<input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
<input id="api-key" name="api_key" type="password" dir="ltr" placeholder="sk-…" required autocomplete="off" spellcheck="false" autocapitalize="none">
<?php if ($error !== ''): ?><p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<button type="submit">Save key</button></form>
<small>The key is encrypted on save. This page closes after one successful entry.</small>
<?php endif; ?>
</main></body></html>
<?php
}

show();
