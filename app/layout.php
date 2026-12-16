<?php
declare(strict_types=1);

function icon(string $n): string
{
    $p = [
        'home' => '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>',
        'q' => '<path d="M4 5h16v11H9l-5 4z"/>',
        'shop' => '<path d="M4 8h16l-1 12H5zM8 8a4 4 0 018 0"/>',
        'book' => '<path d="M5 4h11a3 3 0 013 3v13H8a3 3 0 01-3-3zM5 17a3 3 0 013-3h11"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'account' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'daleeluk' => '<path d="M5 4h11a3 3 0 013 3v13H8a3 3 0 01-3-3zM5 17a3 3 0 013-3h11M12 7v4M10 9h4"/>',
        'heal' => '<path d="M12 21c-5-3-8-6-8-10a5 5 0 018-3 5 5 0 018 3c0 4-3 7-8 10zM12 9v6M9 12h6"/>',
        'community' => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.5 3-5.5 6-5.5s6 2 6 5.5M15 14.5c3 0 6 1.5 6 4.5"/>',
        'market' => '<path d="M4 8h16l-1 12H5zM8 8a4 4 0 018 0"/>',
        'cam' => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'bell' => '<path d="M6 17V11a6 6 0 0112 0v6l2 2H4zM10 21h4"/>',
    ];
    return '<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function page(string $title, string $html, array $o = []): void
{
    $u = current_user();
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = substr($path, strlen(base_path())) ?: '/';
    $other = lang() === 'ar' ? 'en' : 'ar';
    $desc = $o['desc'] ?? t('meta_desc');
    ?><!doctype html>
<html lang="<?= e(lang()) ?>" dir="<?= e(dir_attr()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title === t('site_name') ? $title : $title . ' · ' . t('site_name')) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="theme-color" content="#1E5B3A">
<?php if (!empty($o['noindex'])): ?><meta name="robots" content="noindex"><?php endif; ?>
<link rel="icon" href="<?= e(url('/favicon.svg')) ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<link rel="manifest" href="<?= e(url('/manifest.webmanifest')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('style.css')) ?>?v=2">
</head>
<body>
<header class="top">
  <div class="wrap bar">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e(t('site_name')) ?>"><img src="<?= e(asset('img/logo-wide.svg')) ?>" alt="<?= e(t('site_name')) ?>"></a>
    <?= site_nav($path) ?>
    <?php if ($u): $nn = function_exists('unread_count') ? unread_count((int)$u['id']) : 0; ?><a class="bell" href="<?= e(url('/notifications')) ?>" aria-label="<?= e(t('m_notifications')) ?>"><?= icon('bell') ?><?php if ($nn): ?><b><?= (int)$nn ?></b><?php endif; ?></a><?php endif; ?>
    <a class="lang" href="<?= e(url('/lang/' . $other)) ?>"><?= $other === 'en' ? 'English' : 'العربية' ?></a>
    <a class="menubtn" id="menubtn" href="<?= e(url('/menu')) ?>" aria-label="<?= e(t('menu')) ?>" aria-controls="mainnav" aria-expanded="false"><?= icon('menu') ?></a>
  </div>
</header>
<?= function_exists('alerts_strip') ? alerts_strip($u) : '' ?>
<main class="wrap">
<?php foreach (flashes() as [$ty, $m]): ?><div class="flash <?= e($ty) ?>"><?= e($m) ?></div><?php endforeach; ?>
<?= $html ?>
</main>
<footer class="foot">
  <div class="wrap">
    <p class="sandbox"><?= e(t('sandbox_notice')) ?></p>
    <p><a href="<?= e(url('/terms')) ?>"><?= e(t('terms')) ?></a> · <a href="<?= e(url('/privacy')) ?>"><?= e(t('privacy')) ?></a> · <a href="<?= e(url('/about')) ?>"><?= e(t('about')) ?></a></p>
    <p class="small"><?= e(t('owned_by')) ?> <?= e(lang() === 'ar' ? cfg('owner_name_ar', '') : cfg('owner_name_en', '')) ?></p>
  </div>
</footer>
<?= bottom_nav($path) ?>
<script src="<?= e(asset('app.js')) ?>?v=2" defer></script>
</body>
</html><?php
}
