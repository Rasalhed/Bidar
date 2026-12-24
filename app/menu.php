<?php
declare(strict_types=1);

/**
 * The agreed navigation (22 Oct 2026): Home plus five drop-down menus. Every item has an Arabic and an English label.
 * An item with 'sub' opens a sub-menu (marked with a small arrow in the design).
 */
function menu_def(): array
{
    $u = current_user();
    $cropSub = [['كل المحاصيل', 'All crops', '/crops']];
    foreach (page_crops() as $slug => $c) $cropSub[] = [$c[0], $c[1], '/crops/' . $slug];
    // Growers' groups as named in the menus PDF (22 Oct 2026), then "Create your group" for group admins.
    $groupSub = [['كل المجموعات', 'All groups', '/groups']];
    foreach (menu_groups() as $g) $groupSub[] = [$g['name_ar'], $g['name_en'], '/groups/' . $g['slug']];
    $groupSub[] = ['أنشئ مجموعتك · لمشرفي المجموعات', 'Create your group (group admins)', '/groups/new'];
    $account = $u ? [
        ['ملفي الشخصي', 'My profile', '/account'],
        ['مجموعاتي', 'My groups', '/my-groups'],
        ['إعلاناتي وطلباتي', 'Listings & orders', '/my-listings'],
        ['التنبيهات', 'Notifications', '/notifications', [['تنبيهاتي', 'My notifications', '/notifications'], ['إعدادات التنبيهات', 'Notification settings', '/notifications/settings']]],
        ['اللغة', 'Language', '/lang/' . (lang() === 'ar' ? 'en' : 'ar')],
        ['تسجيل الخروج', 'Sign out', '#logout'],
    ] : [
        ['تسجيل الدخول', 'Log in', '/login'],
        ['إنشاء حساب', 'Sign up', '/signup'],
        ['اللغة', 'Language', '/lang/' . (lang() === 'ar' ? 'en' : 'ar')],
    ];
    if ($u && $u['is_admin']) array_unshift($account, ['الإدارة','Admin','/admin']);
    return [
        ['daleeluk', 'دليلك', 'Daleeluk', [
            ['صفحات المحاصيل', 'Crop pages', '/crops', $cropSub],
            ['مكتبة الأمراض والآفات', 'Disease & pest library', '/library'],
            ['تقويم العناية', 'Care calendar', '/care'],
            ['اشرح تحليل التربة', 'Explain my soil test', '/soil'],
            ['محاصيلي', 'My crops', '/my-crops'],
            ['مقالات إرشادية', 'Guide articles', '/guides'],
        ]],
        ['heal', 'عالج نبتتك', 'Heal your plant', [
            ['صوّر نبتتك', 'Snap a photo', '/heal'],
            ['تشخيصاتي السابقة', 'My past diagnoses', '/heal/mine'],
            ['خيارات العلاج', 'Treatment options', '/heal/treatments'],
            ['اسأل محلاً مرخصاً', 'Ask a licensed shop', '/heal/shops'],
            ['تأكيد من خبير', 'Expert confirmation', '/heal/expert'],
        ]],
        ['community', 'المجتمع', 'Community', [
            ['اسأل المجتمع والخبراء', 'Ask the community & experts', '/questions'],
            ['مجموعات المزارعين', "Growers' groups", '/groups', $groupSub],
            ['الخبراء', 'Verified experts', '/experts'],
            ['مزارعون متمرسون', 'Experienced growers', '/growers'],
            ['الفعاليات والورش', 'Events & workshops', '/events'],
        ]],
        ['market', 'السوق', 'Marketplace', [
            ['كل الإعلانات', 'All listings', '/market'],
            ['نباتات وشتلات', 'Plants & seedlings', '/market?cat=plants'],
            ['أدوات ومستلزمات', 'Tools & supplies', '/market?cat=supplies'],
            ['أسمدة وتربة', 'Fertiliser & soil', '/market?cat=fert'],
            ['تمور وعسل ومنتجات', 'Dates, honey & produce', '/market?cat=produce'],
            ['محلات موثقة', 'Verified shops', '/shops'],
            ['أضف إعلانك', 'Post a listing', '/sell'],
        ]],
        ['garden', 'إدارة حديقتي', 'Manage My Garden', $u ? [
            ['حديقتي', 'My garden', '/garden'],
            ['بيانات الحديقة', 'Garden profile', '/garden/profile'],
            ['سجل النباتات', 'Plant inventory', '/garden/plants'],
            ['الري', 'Watering', '/garden/watering'],
            ['التقليم', 'Pruning', '/garden/pruning'],
            ['التغذية والوقاية من الآفات', 'Minerals, fertiliser & pest control', '/garden/nutrition'],
            ['جدول المهام', 'Task calendar', '/garden/tasks'],
        ] : [
            ['سجّل الدخول لإدارة حديقتك', 'Sign in to manage your garden', '/garden'],
        ]],
        ['account', 'حسابي', 'My account', $account],
    ];
}

/** The six starter groups shown in the Community menu, in the order of the menus PDF. Uses the names stored in the database. */
function menu_groups(): array
{
    static $rows = null;
    if ($rows !== null) return $rows;
    $order = ['grapes', 'sidr', 'mango', 'bees', 'dates', 'home'];
    try {
        $found = [];
        foreach (all("SELECT slug,name_ar,name_en FROM groups_ WHERE status = 'active' AND slug IN ('" . implode("','", $order) . "')") as $r) $found[$r['slug']] = $r;
        $rows = [];
        foreach ($order as $s) if (isset($found[$s])) $rows[] = $found[$s];
    } catch (Throwable $e) { $rows = []; }
    return $rows;
}

function mlabel(array $it): string { return $it[lang() === 'ar' ? 0 : 1]; }

function menu_items_html(array $items, int $depth = 0): string
{
    $h = '<ul class="mi d' . $depth . '">';
    foreach ($items as $it) {
        $href = $it[2]; $sub = $it[3] ?? null;
        if ($href === '#logout') {
            $h .= '<li><form method="post" action="' . e(url('/logout')) . '">' . csrf_field() . '<button class="mlink" type="submit">' . e(mlabel($it)) . '</button></form></li>';
        } elseif ($sub) {
            $h .= '<li><details class="sub"><summary>' . e(mlabel($it)) . '</summary>' . menu_items_html($sub, $depth + 1) . '</details></li>';
        } else {
            $h .= '<li><a class="mlink" href="' . e(url($href)) . '">' . e(mlabel($it)) . '</a></li>';
        }
    }
    return $h . '</ul>';
}

/** Desktop and drawer navigation: Home + six drop-downs (native <details>, so it works without JavaScript). */
function site_nav(string $path): string
{
    $h = '<nav class="main" id="mainnav" aria-label="Main"><a class="mhome' . ($path === '/' ? ' on' : '') . '" href="' . e(url('/')) . '">' . icon('home') . '<span>' . e(t('nav_home')) . '</span></a>';
    foreach (menu_def() as [$key, $ar, $en, $items]) {
        $section = explode('/',trim($path,'/'))[0];
        $match = ['daleeluk'=>['crops','my-crops','soil','library','guides','care'],'heal'=>['heal'],'market'=>['market','sell','shops','orders'],'community'=>['questions','ask','groups','growers','experts','events'],'garden'=>['garden'],'account'=>['login','signup','account','notifications']];
        $h .= '<details class="dd' . (in_array($section,$match[$key],true) ? ' current' : '') . '" data-key="' . e($key) . '"><summary>' . icon($key) . '<span>' . e($key === 'account' && !current_user() ? L('دخول','Sign in') : (lang() === 'ar' ? $ar : $en)) . '</span></summary><div class="panel">' . menu_items_html($items) . '</div></details>';
    }
    return $h . '</nav>';
}

/** Phone bottom bar, as in the prototype: Home · Community · camera (Heal your plant) · Marketplace · My account. */
function bottom_nav(string $path): string
{
    $u = current_user();
    $items = [
        ['/', 'home', 'nav_home', ['/']],
        ['/groups', 'community', 'm_community', ['/groups', '/questions', '/experts', '/ask', '/growers', '/events', '/expert']],
        ['/heal', 'cam', 'm_heal', ['/heal']],
        ['/market', 'market', 'm_market', ['/market', '/sell', '/shops', '/orders']],
        [$u ? '/account' : '/login', 'account', 'nav_account', ['/account', '/login', '/signup', '/notifications', '/my-', '/quotes']],
    ];
    $h = '<nav class="bottom" aria-label="' . e(L('التنقل الرئيسي', 'Main navigation')) . '">';
    foreach ($items as [$href, $ic, $key, $pre]) {
        $on = false;
        foreach ($pre as $p) if ($p === '/' ? $path === '/' : str_starts_with($path, $p)) $on = true;
        if ($ic === 'cam') {
            $h .= '<a href="' . e(url($href)) . '" class="camb' . ($on ? ' on' : '') . '" aria-label="' . e(L('عالج نبتتك', 'Heal your plant')) . '"><span>' . icon('cam') . '</span>' . e(t($key)) . '</a>';
        } else {
            $h .= '<a href="' . e(url($href)) . '"' . ($on ? ' class="on" aria-current="page"' : '') . '>' . icon($ic) . '<span>' . e(t($key)) . '</span></a>';
        }
    }
    return $h . '</nav>';
}

/** /menu: the whole menu as a page (also the no-JavaScript fallback for the phone menu button). */
function h_menu(): void
{
    ob_start();
    echo '<h1>' . e(t('menu')) . '</h1><div class="menupage">';
    foreach (menu_def() as [$key, $ar, $en, $items]) echo '<section class="card"><h2>' . icon($key) . ' ' . e(lang() === 'ar' ? $ar : $en) . '</h2>' . menu_items_html($items) . '</section>';
    echo '</div>';
    page(t('menu'), ob_get_clean(), ['noindex' => true]);
}
