<?php
declare(strict_types=1);

function icon(string $n): string
{
    $p = [
        'garden' => '<path d="M12 21v-9M12 14C5 14 3 9 3 5c5 0 9 3 9 9Zm0 2c0-6 4-9 9-9 0 5-4 9-9 9ZM4 21h16"/>',
        'leaf' => '<path d="M20 3C17 6 7 2 5 10c-2 9 9 11 13 5 2-3 2-8 2-12ZM3 21l11-11"/>',
        'drop' => '<path d="M12 2C9 7 5 11 5 15a7 7 0 1014 0c0-4-4-8-7-13Z"/>',
        'forward' => '<path d="M4 12h16m-7-7 7 7-7 7"/>',
        'chat' => '<path d="M4 16a8 8 0 1 1 4 3l-5 2zM8 10a2.5 2.5 0 1 1 4 2c-.7.4-1 .8-1 1.4M11 16h.01"/>',
        'store' => '<path d="M4 11v10h16V11M5 3h14l3 6a3.3 3.3 0 0 1-6.6 0 3.4 3.4 0 0 1-6.8 0A3.3 3.3 0 0 1 2 9ZM9 21v-6h6v6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4M17 3v4M3 10h18M7 14h2m3 0h2m3 0h.1M7 17h2"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/>',
        'save' => '<path d="M6 4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17l-6-4-6 4z"/>',
        'world' => '<circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/>',
        'close' => '<path d="M6 6l12 12M6 18 18 6"/>',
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
        'back' => '<path d="M9 6l6 6-6 6"/>',
        'chev' => '<path d="M15 6l-6 6 6 6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'pin' => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'palm' => '<path d="M12 22V10"/><path d="M12 10C9 6 5 6 3 7c3 0 6 1 9 3zM12 10c3-4 7-4 9-3-3 0-6 1-9 3zM12 10c-1-4-4-6-6-7 2 2 4 4 6 7zM12 10c1-4 4-6 6-7-2 2-4 4-6 7z"/>',
        'flask' => '<path d="M9 3h6M10 3v6L4 19a1.5 1.5 0 0 0 1.3 2h13.4A1.5 1.5 0 0 0 20 19l-6-10V3"/><path d="M7 15h10"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
        'spark' => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/>',
        'send' => '<path d="M4 12l16-8-6 16-2-7z"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5h.01"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'megaphone' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1zM15 9a3 3 0 0 1 0 6M18 6a7 7 0 0 1 0 12"/>',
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
<link rel="stylesheet" href="<?= e(asset('style.css')) ?>?v=orchard1">
<link rel="stylesheet" href="<?= e(asset('ui.css')) ?>?v=<?= (int)filemtime(PUBLIC_DIR . '/assets/ui.css') ?>">
</head>
<body class="<?= $path === '/' ? ($u ? 'landing' : 'landing visiting') : 'inside' ?><?= empty($o['head']) ? ' plainhead' : '' ?>">
<a class="skip" href="#content"><?= e(L('تخطّ إلى المحتوى','Skip to content')) ?></a>
<header class="top">
<?= app_head($path, $title, $o) ?>
  <div class="wrap bar">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e(t('site_name')) ?>"><img src="<?= e(asset('img/logo-wide.svg')) ?>" alt="<?= e(t('site_name')) ?>"></a>
    <?= site_nav($path) ?>
    <div class="utilities">
    <?php if ($path !== '/'): ?><a href="<?= e(url('/search')) ?>" aria-label="<?= e(t('search')) ?>"><?= icon('search') ?></a><?php endif; ?>
    <button type="button" hidden id="saved-open" aria-label="<?= e(L('المحفوظات','Saved pages')) ?>"><?= icon('save') ?><i></i></button>
    <?php if ($u): $nn = function_exists('unread_count') ? unread_count((int)$u['id']) : 0; ?><a class="bell" href="<?= e(url('/notifications')) ?>" aria-label="<?= e(t('m_notifications')) ?>"><?= icon('bell') ?><?php if ($nn): ?><b><?= (int)$nn ?></b><?php endif; ?></a><?php endif; ?>
    <a class="lang" href="<?= e(url('/lang/' . $other)) ?>"><?= icon('world') ?><?= $other === 'en' ? 'English' : 'العربية' ?></a>
    </div>
  </div>
</header>
<dialog id="saved-panel" aria-labelledby="saved-title">
<div class="head"><h2 id="saved-title"><?= e(L('محفوظاتي على هذا الجهاز','Saved on this device')) ?></h2>
<form method="dialog"><button aria-label="<?= e(L('إغلاق','Close')) ?>"><?= icon('close') ?></button></form></div>
<p class="muted"><?= e(L('افتح صفحة محصول أو سؤال أو إعلان واضغط على حفظ للعودة إليه هنا.','Open a crop, question or listing and choose Save to find it here.')) ?></p>
<ul class="rows"></ul></dialog>
<?= function_exists('alerts_strip') ? alerts_strip($u) : '' ?>
<main class="wrap" id="content">
<?php if (preg_match('~^/(crops|library|questions|market|guides)/[a-z0-9-]+$~D',$path,$match)): ?>
<div class="page-actions">
<a href="<?= e(url('/'.$match[1])) ?>"><?= icon('forward') ?><?= e(['crops'=>L('المحاصيل','Crops'),'library'=>L('المكتبة','Library'),'questions'=>t('nav_questions'),'market'=>t('nav_market'),'guides'=>t('nav_guides')][$match[1]]) ?></a>
<button hidden type="button" id="save-current" data-title="<?= e($title) ?>"><?= icon('save') ?><span></span></button>
<a href="<?= e('https://wa.me/?text='.rawurlencode($title.' '.rtrim(cfg('base_url',''),'/').$path)) ?>" target="_blank" rel="noopener noreferrer"><?= e(L('واتساب','WhatsApp')) ?></a>
</div>
<?php endif; ?>
<?php foreach (flashes() as [$ty, $m]): ?><div class="flash <?= e($ty) ?>"><?= e($m) ?></div><?php endforeach; ?>
<?= empty($o['head']) ? preg_replace('/<h1(?=[\s>])/', '<h1 data-bar-title', $html, 1) : $html ?>
</main>
<footer class="foot">
  <div class="wrap">
    <a class="<?= $path === '/' ? 'deskonly' : '' ?>" href="<?= e(url('/')) ?>"><img width="134" src="<?= e(asset('img/logo-wide.svg')) ?>" alt="<?= e(t('site_name')) ?>"></a>
    <p class="sandbox"><?= e(t('sandbox_notice')) ?></p>
    <p><a href="<?= e(url('/terms')) ?>"><?= e(t('terms')) ?></a> · <a href="<?= e(url('/privacy')) ?>"><?= e(t('privacy')) ?></a> · <a href="<?= e(url('/about')) ?>"><?= e(t('about')) ?></a></p>
    <p class="small"><?= e(t('owned_by')) ?> <?= e(lang() === 'ar' ? (cfg('owner_name_ar') ?: 'غذاء المستقبل') : (cfg('owner_name_en') ?: 'Future Foods LLC')) ?></p>
  </div>
</footer>
<?= bottom_nav($path) ?>
<?php if ($path === '/garden/layout'): ?><script src="<?= e(asset('garden.js')) ?>?v=1" defer></script><?php endif; ?>
<script src="<?= e(asset('app.js')) ?>?v=proto1" defer></script>
</body>
</html><?php
}

/** Parent page for the phone back arrow. */
function parent_path(string $path): string
{
    $seg = explode('/', trim($path, '/'));
    $map = ['questions' => '/questions', 'q' => '/questions', 'market' => '/market', 'crops' => '/crops', 'library' => '/library', 'guides' => '/guides', 'groups' => '/groups', 'expert' => '/experts', 'heal' => '/heal', 'garden' => '/garden', 'orders' => '/my-listings', 'quotes' => '/quotes', 'notifications' => '/account'];
    if (count($seg) > 1 && isset($map[$seg[0]])) return $map[$seg[0]];
    return '/';
}

/**
 * Phone header, as in the agreed prototype (Dec 2026):
 *  - Home: logo + بيدار, language pill, bell, menu.
 *  - Main sections (Community, Marketplace, My account): big page title with its action button.
 *  - Inner pages: white bar with a back arrow and the page title.
 * $o['head'] = ['title' => .., 'action' => html, 'tab' => true (big title, no back), 'back' => url, 'band' => true (no bar, page draws its own band)]
 */
function app_head(string $path, string $title, array $o): string
{
    $h = $o['head'] ?? [];
    $u = current_user();
    $other = lang() === 'ar' ? 'en' : 'ar';
    $tools = '<a class="ah-lang" href="' . e(url('/lang/' . $other)) . '" lang="' . $other . '">' . ($other === 'en' ? 'EN' : 'ع') . '</a>';
    if ($u) { $nn = function_exists('unread_count') ? unread_count((int)$u['id']) : 0; $tools .= '<a class="ah-icon" href="' . e(url('/notifications')) . '" aria-label="' . e(t('m_notifications')) . '">' . icon('bell') . ($nn ? '<b>' . (int)$nn . '</b>' : '') . '</a>'; }
    $tools .= '<a class="ah-icon menubtn" id="menubtn" href="' . e(url('/menu')) . '" aria-label="' . e(t('menu')) . '" aria-controls="mainnav" aria-expanded="false">' . icon('menu') . '</a>';
    if ($path === '/') {
        return '<div class="apphead home"><a class="ah-brand" href="' . e(url('/')) . '"><img src="' . e(asset('img/logo-wide.svg')) . '" alt="' . e(t('site_name')) . '" width="134" style="width:134px;max-width:100%;height:auto;border-radius:0"></a><span class="ah-gap"></span>' . $tools . '</div>';
    }
    $t = $h['title'] ?? $title;
    if (!empty($h['band'])) {
        return '<div class="apphead band"><a class="ah-back" href="' . e(url($h['back'] ?? parent_path($path))) . '" aria-label="' . e(L('رجوع', 'Back')) . '">' . icon('back') . '</a><span class="ah-gap"></span>' . $tools . '</div>';
    }
    if (!empty($h['tab'])) {
        return '<div class="apphead tab"><h1 class="ah-title">' . e($t) . '</h1><span class="ah-gap"></span>' . ($h['action'] ?? '') . $tools . '</div>';
    }
    return '<div class="apphead bar"><a class="ah-back" href="' . e(url($h['back'] ?? parent_path($path))) . '" aria-label="' . e(L('رجوع', 'Back')) . '">' . icon('back') . '</a><span class="ah-title">' . e($t) . '</span><span class="ah-gap"></span>' . ($h['action'] ?? '') . $tools . '</div>';
}
