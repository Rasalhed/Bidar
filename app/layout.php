<?php
declare(strict_types=1);

/** Line icons drawn on a 24-unit grid. */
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
        'check' => '<path d="M4 12.5 9.5 18 20 6.5"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5.5l3.5 2"/>',
        'note' => '<path d="M5 3h14v18H5zM9 8h6M9 12h6M9 16h3"/>',
        'share' => '<path d="M12 15V4m0 0L8 8m4-4 4 4M5 13v7h14v-7"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6.5 7l1 13h9l1-13"/>',
        'warn' => '<path d="M12 4 2.5 20h19zM12 10v4.5M12 17.5h.01"/>',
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
        'mic' => '<rect x="9" y="2" width="6" height="13" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2M12 19v3M9 22h6"/>',
        'send' => '<path d="M4 12l16-8-6 16-2-7z"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5h.01"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'megaphone' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1zM15 9a3 3 0 0 1 0 6M18 6a7 7 0 0 1 0 12"/>',
    ];
    return '<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

/** Named in their own scripts so the choices remain recognisable in any language. */
function language_links(): string
{
    $params = $_GET;
    unset($params['lang']); // The expert portal accepts an initial language in its URL.
    $path = current_path();
    $next = url($path) . ($params ? '?' . http_build_query($params) : '');
    // Keep reset and setup tokens out of switch links. Those use the same-host referrer.
    $query = preg_match('~^/(?:reset|install|share)(?:/|$)~', $path) ? '' : '?next=' . rawurlencode($next);
    $html = '<nav class="language-links" aria-label="' . e(L('اللغة', 'Language')) . '">';
    foreach (site_languages() as $code => $name) {
        $selected = $code === lang();
        $html .= '<a rel="nofollow" href="' . e(url('/lang/' . $code) . $query) . '" hreflang="' . e($code) . '"'
            . ($selected ? ' aria-current="true"' : '') . '><bdi lang="' . e($code) . '">' . e($name) . '</bdi>'
            . ($selected ? icon('check') : '') . '</a>';
    }
    return $html . '</nav>';
}

function language_picker(): string
{
    $label = L('اللغة', 'Language') . ' · ' . site_languages()[lang()];
    return '<details class="language-picker"><summary class="iconbtn" aria-label="' . e($label) . '" title="' . e($label) . '">'
        . icon('world') . '<span aria-hidden="true">' . e(strtoupper(lang())) . '</span></summary>' . language_links() . '</details>';
}

/**
 * Page shell: header, tabs, messages, footer.
 * $o: back (path or false), desc, noindex, actions (save/share row), class (extra body class).
 */
function page(string $title, string $html, array $o = []): void
{
    $u = current_user();
    $path = rtrim(current_path(), '/') ?: '/';
    $home = $path === '/';
    $adminSite = bidar_admin_host();
    $expertSite = bidar_expert_host();
    $html = post_cached_html($html);
    $bulletin = $home || $adminSite || $expertSite ? '' : post_cached_html(alerts_strip($u));
    $postReader = !$adminSite && !$expertSite && ($path==='/ask' || str_contains($html,' data-post-text="')
        || str_contains($bulletin,' data-post-text="'));
    $back = $home ? false : ($o['back'] ?? parent_path($path));
    if ($expertSite && $back !== false) $back = $path === '/expert/apply' ? false : ($back === '/account' ? '/expert/apply' : $back);
    $css = (int)filemtime(PUBLIC_DIR . '/assets/app.css');
    $js = (int)filemtime(PUBLIC_DIR . '/assets/app.js');
    $unread = $u ? unread_count((int)$u['id']) : 0;
    $prompt = L('ابحث عن محصول أو آفة أو سؤال', 'Search crops, pests or questions');
    ?><!doctype html>
<html lang="<?= e(lang()) ?>" dir="<?= e(dir_attr()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title === t('site_name') ? $title : $title . ' · ' . t('site_name')) ?></title>
<meta name="description" content="<?= e($o['desc'] ?? t('meta_desc')) ?>">
<meta name="theme-color" content="#1E5B3A">
<?php if (!empty($o['noindex'])): ?><meta name="robots" content="noindex"><?php endif; ?>
<link rel="icon" href="<?= e(url('/favicon.svg')) ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
<link rel="manifest" href="<?= e(url('/manifest.webmanifest')) ?>">
<?php if (in_array(lang(), ['ar', 'en'], true)): ?><link rel="preload" href="<?= e(asset('fonts/almarai-regular.woff2')) ?>" as="font" type="font/woff2" crossorigin><?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('app.css')) ?>?v=<?= $css ?>">
<?php if (in_array(lang(), ['bn', 'hi', 'ur'], true)): $localeScript = 'locale-' . lang() . '.js'; ?>
<script src="<?= e(asset($localeScript)) ?>?v=<?= (int)filemtime(PUBLIC_DIR . '/assets/' . $localeScript) ?>" defer></script>
<?php endif; ?>
<?php
if (in_array($path,['/sell','/my-listings','/market'],true)): ?>
<link rel="stylesheet" href="<?= e(asset('market-areas.css')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/market-areas.css') ?>">
<?php endif;
$expertAssets=[];
if ($expertSite || in_array($path,['/expert-advice','/expert/apply'],true)) $expertAssets[]='expert-advice';
if (preg_match('~^/(?:expert-advice|experts|expert/[0-9]+|growers(?:/[0-9]+/request)?|quotes(?:/[0-9]+)?)$~D',$path)) $expertAssets[]='expert-booking';
if (in_array($path,['/expert/apply','/verify','/admin'],true)) $expertAssets[]='expert-apply';
foreach ($expertAssets as $style): ?>
<link rel="stylesheet" href="<?= e(asset($style.'.css')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/'.$style.'.css') ?>">
<?php endforeach; ?>
<?php foreach (['/expert/apply'=>'expert-apply','/expert-advice'=>'expert-advice'] as $route=>$file): if ($path===$route): ?>
<script src="<?= e(asset($file.'.js')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/'.$file.'.js') ?>" defer></script>
<?php endif; endforeach; ?>
<?php if ($path==='/events' || str_starts_with($path,'/events/')): ?>
<link rel="stylesheet" href="<?= e(asset('events.css')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/events.css') ?>">
<?php endif; ?>
<?php if ($postReader): ?>
<link rel="stylesheet" href="<?= e(asset('post-translation.css')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/post-translation.css') ?>">
<script src="<?= e(asset('post-translation.js')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/post-translation.js') ?>" defer></script>
<?php endif; ?>
<?php if ($adminSite || $path==='/admin' || $path==='/protocols' || $path==='/research'): ?>
<link rel="stylesheet" href="<?= e(asset('admin.css')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/admin.css') ?>">
<?php endif; ?>
<?php if ($home || in_array($path,['/signup','/account','/care'],true) || str_starts_with($path,'/garden')): ?>
<link rel="stylesheet" href="<?= e(asset('weather.css')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/weather.css') ?>">
<?php endif; ?>
<?php if (in_array($path,['/signup','/account','/garden/forecast','/garden/profile','/garden/new','/garden/layout','/garden/import'],true)): ?>
<script src="<?= e(asset('locations.js')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/locations.js') ?>" defer></script>
<?php endif; ?>
<?php if (str_contains($html,'data-variety-field')): ?>
<script src="<?= e(asset('varieties.js')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/varieties.js') ?>" defer></script>
<?php endif; ?>
<?php if ($path === '/garden/chat'): ?>
<link rel="stylesheet" href="<?= e(asset('chat.css')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/chat.css') ?>">
<?php endif; ?>
<?php if ($path === '/garden/layout'): ?>
<link rel="stylesheet" href="<?= e(asset('garden.css')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/garden.css') ?>">
<link rel="stylesheet" href="<?= e(asset('scene-tools.css')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/scene-tools.css') ?>">
<link rel="stylesheet" href="<?= e(asset('scene-advice.css')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/scene-advice.css') ?>">
<?php endif; ?>
<?php if (in_array($path, ['/garden/import','/garden/layout','/garden/chat'], true)): ?>
<link rel="stylesheet" href="<?= e(asset('farm-physical.css')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/farm-physical.css') ?>">
<?php endif; ?>
</head>
<body class="<?= $home ? ($u ? 'today' : 'visiting') : 'inside' ?>">
<a class="skip" href="#content"><?= e(L('تخطّ إلى المحتوى', 'Skip to content')) ?></a>
<header class="top"><div class="wrap bar">
<?php if ($back !== false): ?><a class="iconbtn back" href="<?= e(url($back)) ?>" aria-label="<?= e(L('رجوع', 'Back')) ?>"><span class="flip"><?= icon('back') ?></span></a><?php endif; ?>
<a class="brand" href="<?= e(url('/')) ?>"><img src="<?= e(asset('img/logo-wide.svg')) ?>" alt="<?= e(t('site_name')) ?>" width="232" height="68"></a>
<?php if ($expertSite || $adminSite): ?>
<span class="gap"></span>
<?php if ($u): ?><a class="link" href="<?= e(url($expertSite ? '/quotes' : '/admin?tab=dashboard')) ?>"><?= e($expertSite ? L('حجوزاتي','My bookings') : t('admin')) ?></a><?php endif; ?>
<?= language_picker() ?>
<?php if ($u): ?><form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="link" type="submit"><?= e(t('logout')) ?></button></form><?php endif; ?>
<?php else: ?>
<?= top_nav($path) ?>
<a class="expert-mobile" href="<?= e(url('/expert-advice')) ?>"<?= in_array($path,['/expert-advice','/garden/chat'],true)?' aria-current="page"':'' ?>><?= e(L('استشارة الخبراء','Expert Advice')) ?></a>
<span class="gap"></span>
<form class="sbox topsearch" role="search" action="<?= e(url('/search')) ?>"><?= icon('search') ?><input type="search" name="s" minlength="2" maxlength="80" required placeholder="<?= e(t('search')) ?>" aria-label="<?= e($prompt) ?>"></form>
<a class="iconbtn findbtn" href="<?= e(url('/search')) ?>" aria-label="<?= e($prompt) ?>"><?= icon('search') ?></a>
<?php if ($u): ?>
<a class="iconbtn" href="<?= e(url('/notifications')) ?>" aria-label="<?= e(t('m_notifications') . ($unread ? ' (' . $unread . ')' : '')) ?>"><?= icon('bell') ?><?php if ($unread): ?><b aria-hidden="true"><?= min(99, $unread) ?></b><?php endif; ?></a>
<?php endif; ?>
<?= language_picker() ?>
<?php if ($u): ?>
<a class="iconbtn" href="<?= e(url('/account')) ?>" aria-label="<?= e(t('nav_account')) ?>"><span class="av sm"><?= e(initial((string)$u['name'])) ?></span></a>
<?php else: ?>
<a class="iconbtn" href="<?= e(url('/login')) ?>" aria-label="<?= e(t('login')) ?>"><?= icon('user') ?></a>
<?php endif; ?>
<?php endif; ?>
</div></header>
<?= $bulletin ?>
<main class="wrap" id="content">
<?php foreach (flashes() as [$ty, $m]): ?>
<div class="flash <?= $ty==='joined'?'ok':e($ty) ?>" role="status"><?= e($ty==='joined' ? t('welcome_msg') : $m) ?>
<?php if ($ty==='joined' && $u && !$expertSite): ?>
<a class="link" href="<?= e(url('/account#applications')) ?>"><?= e(L('قدّم طلب خبير أو بائع','Apply for an expert or seller role')) ?> <?= icon('forward') ?></a>
<?php endif; ?></div>
<?php endforeach; ?>
<?php if ($postReader) echo view('post_translation'); ?>
<?= $html ?>
<?php if (preg_match('~^/(crops|library|questions|market|guides)/[a-z0-9-]+$~D', $path)): ?>
<div class="page-actions">
<button hidden type="button" id="save-current" data-title="<?= e($title) ?>"><?= icon('save') ?><span></span></button>
<a data-share href="<?= e('https://wa.me/?text=' . rawurlencode($title . ' ' . rtrim((string)cfg('base_url', ''), '/') . url($path))) ?>" target="_blank" rel="noopener noreferrer"><?= icon('share') ?><?= e(L('شارك عبر واتساب', 'Share on WhatsApp')) ?></a>
</div>
<?php endif; ?>
</main>
<footer class="foot"><div class="wrap">
<?php if ($adminSite || $expertSite): ?>
<a class="link" href="https://thebidar.com/"><?= e(L('العودة إلى بيدار','Back to Bidar')) ?></a>
<?php else: ?>
<nav aria-label="<?= e(L('روابط إضافية', 'More links')) ?>"><a href="<?= e(url('/menu')) ?>"><?= e(L('كل الصفحات', 'All pages')) ?></a><a href="<?= e(url('/saved')) ?>"><?= e(L('المحفوظات', 'Saved pages')) ?></a><a href="<?= e(url('/terms')) ?>"><?= e(t('terms')) ?></a><a href="<?= e(url('/privacy')) ?>"><?= e(t('privacy')) ?></a><a href="<?= e(url('/about')) ?>"><?= e(t('about')) ?></a></nav>
<?= language_links() ?>
<?php if ($u && $path !== '/account'): ?><form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="link" type="submit"><?= e(t('logout')) ?></button></form><?php endif; ?>
<p><?= e(t('sandbox_notice')) ?></p>
<?php endif; ?>
<p><?= e(t('owned_by')) ?> <?= e(lang() === 'ar' ? (cfg('owner_name_ar') ?: 'غذاء المستقبل') : (cfg('owner_name_en') ?: 'Future Foods LLC')) ?><?= e(L('، سلطنة عُمان', ', Sultanate of Oman')) ?></p>
</div></footer>
<?= $adminSite || $expertSite ? '' : tab_nav($path) ?>
<?php if ($path === '/garden/chat'): ?><script src="<?= e(asset('chat.js')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/chat.js') ?>" defer></script><?php endif; ?>
<?php if ($path === '/garden/layout'): ?>
<script src="<?= e(asset('garden-scene.js')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/garden-scene.js') ?>" defer></script>
<script src="<?= e(asset('scene-tools.js')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/scene-tools.js') ?>" defer></script>
<script src="<?= e(asset('garden-inspect.js')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/garden-inspect.js') ?>" defer></script>
<script src="<?= e(asset('garden.js')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/garden.js') ?>" defer></script><?php endif; ?>
<?php if (str_contains($html,'class="wilayat-control"')): ?>
<?= view('wilayat_search') ?>
<script defer src="<?= e(asset('wilayats.js')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/wilayats.js') ?>"></script>
<?php endif; ?>
<script src="<?= e(asset('app.js')) ?>?v=<?= $js ?>" defer></script>
<?php if ($path==='/sell' || ($path==='/my-listings' && qs('areas')!=='')): ?>
<script src="<?= e(asset('market-areas.js')) ?>?v=<?= (int)filemtime(PUBLIC_DIR.'/assets/market-areas.js') ?>" defer></script>
<?php endif; ?>
</body>
</html><?php
}

function current_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return substr($path, strlen(base_path())) ?: '/';
}

/** Where the phone back arrow goes. */
function parent_path(string $path): string
{
    $seg = explode('/', trim($path, '/'));
    if (count($seg) > 1) {
        $map = ['questions' => '/questions', 'market' => '/market', 'crops' => '/crops', 'library' => '/library', 'guides' => '/guides', 'groups' => '/groups', 'expert' => '/experts', 'heal' => '/heal', 'garden' => '/garden', 'orders' => '/my-listings', 'quotes' => '/quotes', 'notifications' => '/notifications', 'growers' => '/growers'];
        return $map[$seg[0]] ?? '/';
    }
    $map = ['care' => '/garden', 'my-crops' => '/garden', 'soil' => '/garden', 'library' => '/crops', 'guides' => '/crops', 'ask' => '/questions', 'sell' => '/market', 'shops' => '/market', 'my-listings' => '/account', 'my-groups' => '/account', 'saved' => '/account', 'experts' => '/expert-advice', 'growers' => '/expert-advice', 'quotes' => '/expert-advice', 'admin' => '/account'];
    $to = $map[$seg[0]] ?? '/';
    return $to === '/garden' && !current_user() ? '/crops' : ($to === '/account' && !current_user() ? '/' : $to);
}

/** Render a template from app/views with the given variables. */
function view(string $__name, array $__vars = []): string
{
    extract($__vars, EXTR_SKIP);
    ob_start();
    require APP_DIR . '/views/' . $__name . '.php';
    return (string)ob_get_clean();
}
