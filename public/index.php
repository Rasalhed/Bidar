<?php
// Bidar front controller. Document root = this folder.
declare(strict_types=1);
$app = is_dir(__DIR__ . '/../bidar_app') ? __DIR__ . '/../bidar_app' : __DIR__ . '/../app';
define('PUBLIC_DIR', __DIR__);
require $app . '/bootstrap.php';
bidar_run();
