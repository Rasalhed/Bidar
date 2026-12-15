<?php
// Local dev only: php -S 127.0.0.1:8099 -t public tests/router.php   (serves real files, routes the rest to index.php)
$p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$f = __DIR__ . '/../public' . $p;
if ($p !== '/' && is_file($f) && !str_ends_with($f, '.php')) return false;
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/../public/index.php';
