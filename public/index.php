<?php
// Bidar front controller. Document root = this folder.
declare(strict_types=1);
$app = is_dir(__DIR__ . '/../bidar_app') ? __DIR__ . '/../bidar_app' : __DIR__ . '/../app';
define('PUBLIC_DIR', __DIR__);
// The pre-launch key form works before the Bidar database and accounts exist.
if (in_array(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), ['/API', '/API/'], true)) {
    require $app . '/temporary_api.php';
    exit;
}
if (!is_file(dirname($app) . '/bidar-config.php') && parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) === '/') {
    header('Cache-Control: no-store');
    ?>
<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Welcome to Bidar Dec 16</title>
<style>
body{margin:0;min-height:100vh;min-height:100svh;display:grid;place-items:center;background:#faf7ed;color:#164637;text-align:center;font-family:system-ui,sans-serif}
h1{font:normal clamp(3rem,9vw,6rem)/1.15 Georgia,serif;letter-spacing:-.045em;margin:24px 0 12px}
p{margin:0;font-size:clamp(1.4rem,4vw,2rem)}
</style>
<main>
<svg width="100" height="88" viewBox="0 0 100 88" aria-hidden="true">
<circle cx="50" cy="32" r="28" fill="#f6ba56"/>
<path fill="#40805a" d="M50 76Q8 76 6 37Q47 37 50 76"/>
<path fill="#164637" d="M50 76Q50 30 94 25Q93 71 50 76"/>
</svg>
<h1>Welcome to Bidar Dec 16</h1>
<p lang="ar" dir="rtl">أهلاً بكم في بيدار</p>
</main>
</html>
<?php
    exit;
}
require $app . '/bootstrap.php';
bidar_run();
