<?php
declare(strict_types=1);

/** Everything in Bidar, by area. Shown on /menu ("All pages"); the five main tabs are in main_tabs(). */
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
        ['اللغة', 'Language', '#language'],
        ['تسجيل الخروج', 'Sign out', '#logout'],
    ] : [
        ['تسجيل الدخول', 'Log in', '/login'],
        ['إنشاء حساب', 'Sign up', '/signup'],
        ['اللغة', 'Language', '#language'],
    ];
    if ($u && !$u['is_admin']) array_splice($account,1,0,[['طلبات الانضمام','Applications','/account#applications']]);
    if ($u && $u['is_admin']) array_unshift($account, ['الإدارة','Admin','/admin']);
    return [
        ['daleeluk', 'دليلك', 'Daleeluk', [
            ['صفحات المحاصيل', 'Crop pages', '/crops', $cropSub],
            ['الأبحاث الزراعية', 'Research library', '/research'],
            ['مكتبة الأمراض والآفات', 'Disease & pest library', '/library'],
            ['تقويم العناية', 'Care calendar', '/care'],
            ['اشرح تحليل التربة', 'Explain my soil test', '/soil'],
            ['مقالات إرشادية', 'Guide articles', '/guides'],
        ]],
        ['heal', 'عالج نبتتك', 'Heal your plant', [
            ['صوّر نبتتك', 'Snap a photo', '/heal'],
            ['تشخيصاتي السابقة', 'My past diagnoses', '/heal/mine'],
            ['خيارات العلاج', 'Treatment options', '/heal/treatments'],
            ['اسأل محلاً مرخصاً', 'Ask a licensed shop', '/heal/shops'],
            ['تأكيد من خبير', 'Expert confirmation', '/heal/expert'],
        ]],
        ['book', 'استشارة الخبراء', 'Expert Advice', [
            ['احجز مع خبير', 'Book an Expert', '/experts'],
            ['نصائح الذكاء الاصطناعي', 'AI Advice', '/garden/chat'],
            ['الأدلة والمراجع', 'Guides & Resources', '/expert-advice#guides'],
            ['حجوزاتي', 'My bookings', '/quotes'],
            ['قدّم طلبك كخبير', 'Apply as an expert', '/expert/apply'],
        ]],
        ['community', 'المجتمع', 'Community', [
            ['اسأل المجتمع والخبراء', 'Ask the community & experts', '/questions'],
            ['مزارعون متمرسون', 'Experienced growers', '/growers'],
            ['المساعدة الفردية','One-to-one help','/growers/help'],
            ['مجموعات المزارعين', "Growers' groups", '/groups', $groupSub],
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
            ['استيراد مخطط المزرعة', 'Import a farm plan', '/garden/import'],
            ['بيانات الحديقة', 'Garden profile', '/garden/profile'],
            ['سجل النباتات', 'Plant inventory', '/garden/plants'],
            ['الحصاد الموسمي', 'Seasonal harvest', '/garden/harvest'],
            ['ماذا تزرع؟', 'What do you grow?', '/my-crops'],
            ['الري', 'Watering', '/garden/watering'],
            ['التقليم', 'Pruning', '/garden/pruning'],
            ['التغذية والوقاية من الآفات', 'Minerals, fertiliser & pest control', '/garden/nutrition'],
            ['جدول المهام', 'Task calendar', '/garden/tasks'],
            ['البرامج', 'Programmes', '/garden/plan'],
            ['الطقس', 'Weather', '/garden/forecast'],
            ['التحاليل والسماد', 'Lab & fertiliser', '/garden/lab'],
            ['خريطة الحديقة', 'Garden map', '/garden/layout'],
            ['مناطق الري', 'Irrigation zones', '/garden/zones'],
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

function mlabel(array $it): string { return L($it[0], $it[1]); }

function menu_items_html(array $items, int $depth = 0): string
{
    $h = '<ul class="mi d' . $depth . '">';
    foreach ($items as $it) {
        $href = $it[2]; $sub = $it[3] ?? null;
        if ($href === '#logout') {
            $h .= '<li><form method="post" action="' . e(url('/logout')) . '">' . csrf_field() . '<button class="link" type="submit">' . e(mlabel($it)) . '</button></form></li>';
        } elseif ($href === '#language') {
            $h .= '<li><details class="more"><summary>' . e(mlabel($it)) . '</summary>' . language_links() . '</details></li>';
        } elseif ($sub) {
            $h .= '<li><details class="more"><summary>' . e(mlabel($it)) . '</summary>' . menu_items_html($sub, $depth + 1) . '</details></li>';
        } else {
            $h .= '<li><a class="mlink link" href="' . e(url($href)) . '">' . e(mlabel($it)) . '</a></li>';
        }
    }
    return $h . '</ul>';
}

/** The five tabs: [href, icon, label, path prefixes that light it up]. Visitors get Daleeluk in place of My plants. */
function main_tabs(): array
{
    $u = current_user();
    $guides = ['/crops', '/library', '/research', '/guides', '/soil', '/care', '/alerts'];
    $plants = ['/garden', '/my-crops'];
    return [
        ['/', $u ? 'calendar' : 'home', $u ? L('اليوم', 'Today') : t('nav_home'), ['/']],
        $u ? ['/garden', 'garden', L('نباتاتي', 'My plants'), array_merge($plants, ['/care'])] : ['/crops', 'book', L('دليلك', 'Daleeluk'), $guides],
        ['/heal', 'cam', L('شخّص', 'Diagnose'), ['/heal']],
        ['/questions', 'community', L('المجتمع', 'Community'), ['/groups', '/questions', '/ask', '/events', '/my-groups', '/growers']],
        ['/market', 'market', L('السوق', 'Market'), ['/market', '/sell', '/shops', '/orders', '/my-listings']],
    ];
}

function tab_on(string $path, array $prefixes): bool
{
    foreach ($prefixes as $p) if ($p === '/' ? $path === '/' : str_starts_with($path, $p)) return true;
    return false;
}

/** Phone tab bar. */
function tab_nav(string $path): string
{
    $h = '<nav class="tabs-nav" aria-label="' . e(L('التنقل الرئيسي', 'Main navigation')) . '">';
    foreach (main_tabs() as [$href, $ic, $label, $pre]) {
        $on = $path !== '/garden/chat' && !preg_match('~^/growers/[0-9]+/request$~D',$path) && tab_on($path, $pre);
        $h .= '<a href="' . e(url($href)) . '" class="' . ($href === '/heal' ? 'shoot' : '') . ($on ? ' on' : '') . '"' . ($on ? ' aria-current="page"' : '') . '>' . ($href === '/heal' ? '<span>' . icon($ic) . '</span>' : icon($ic)) . e($label) . '</a>';
    }
    return $h . '</nav>';
}

/** Desktop navigation: the same places, with Daleeluk always present and Diagnose as the button. */
function top_nav(string $path): string
{
    $tabs = main_tabs(); $heal = $tabs[2]; unset($tabs[2]);
    if (current_user()) $tabs[] = ['/crops', 'book', L('دليلك', 'Daleeluk'), ['/crops', '/library', '/research', '/guides', '/soil', '/alerts']];
    $tabs[] = ['/expert-advice', 'book', L('استشارة الخبراء', 'Expert Advice'), ['/expert','/quotes']];
    if (preg_match('~^/growers/[0-9]+/request$~D',$path)) $path='/expert-advice';
    if ($path==='/garden/chat') $path='/expert-advice';
    $tabs[] = $heal;
    $h = '<nav class="topnav" aria-label="' . e(L('التنقل الرئيسي', 'Main navigation')) . '">';
    foreach ($tabs as [$href, $ic, $label, $pre]) {
        $on = tab_on($path, $pre);
        $h .= '<a href="' . e(url($href)) . '" class="' . ($href === '/heal' ? 'shoot' : '') . ($on ? ' on' : '') . '"' . ($on ? ' aria-current="page"' : '') . '>' . ($href === '/heal' ? icon($ic) : '') . e($label) . '</a>';
    }
    return $h . '</nav>';
}

/** /menu: every page, by area. */
function h_menu(): void
{
    $h = '<div class="stack"><h1>' . e(L('كل الصفحات', 'All pages')) . '</h1><div class="grid2">';
    foreach (menu_def() as [$key, $ar, $en, $items]) $h .= '<section class="card"><h2>' . e(L($ar, $en)) . '</h2>' . menu_items_html($items) . '</section>';
    page(t('menu'), $h . '</div></div>', ['noindex' => true]);
}

/** /saved: pages kept on this device (filled in by app.js from local storage). */
function h_saved(): void
{
    page(L('المحفوظات', 'Saved pages'), '<div class="stack solo"><div class="pagehead"><h1>' . e(L('المحفوظات', 'Saved pages')) . '</h1><p>' . e(L('محفوظة على هذا الجهاز فقط.', 'Kept on this device only.')) . '</p></div><ul class="rows" id="saved-list" hidden></ul><div class="empty" id="saved-empty">' . icon('save') . '<p>' . e(L('افتح محصولاً أو سؤالاً أو إعلاناً واضغط «حفظ» لتجده هنا.', 'Open a crop, question or listing and choose Save to find it here.')) . '</p><a class="btn" href="' . e(url('/crops')) . '">' . e(L('تصفّح الأدلة', 'Browse guides')) . '</a></div></div>', ['noindex' => true]);
}
