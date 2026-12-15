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
    ];
    return '<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function page(string $title, string $html, array $o = []): void
{
    $u = current_user();
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = substr($path, strlen(base_path())) ?: '/';
    $nav = [['/', 'nav_home', 'home'], ['/questions', 'nav_questions', 'q'], ['/market', 'nav_market', 'shop'], ['/guides', 'nav_guides', 'book'], [$u ? '/account' : '/login', 'nav_account', 'user']];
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
<link rel="stylesheet" href="<?= e(asset('style.css')) ?>?v=1">
</head>
<body>
<header class="top">
  <div class="wrap bar">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e(t('site_name')) ?>"><img src="<?= e(asset('img/logo-wide.svg')) ?>" alt="<?= e(t('site_name')) ?>"></a>
    <nav class="main" aria-label="Main">
      <?php foreach ($nav as [$href, $key, $ic]): $on = ($href === '/' ? $path === '/' : str_starts_with($path, $href) || ($key === 'nav_account' && in_array($path, ['/login', '/signup', '/account'], true))); ?>
        <a href="<?= e(url($href)) ?>" class="<?= $on ? 'on' : '' ?>"><?= icon($ic) ?><span><?= e(t($key)) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <a class="lang" href="<?= e(url('/lang/' . $other)) ?>"><?= $other === 'en' ? 'English' : 'العربية' ?></a>
  </div>
</header>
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
<script src="<?= e(asset('app.js')) ?>?v=1" defer></script>
</body>
</html><?php
}
