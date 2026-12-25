<?php
declare(strict_types=1);

function dispatch(): void
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $b = base_path();
    if ($b !== '' && str_starts_with($path, $b)) $path = substr($path, strlen($b));
    $path = '/' . trim(rawurldecode($path), '/');
    if ($path !== '/' && str_ends_with($path, '/')) $path = rtrim($path, '/');

    // The site needs its database; send a fresh install to the installer.
    if ($path !== '/install' && !tables_ready()) {
        if (cfg('install_key')) { http_response_code(503); page('Setup', '<div class="card"><h1>Setup needed</h1><p>Open <code>/install?key=…</code> once to create the database tables.</p></div>', ['noindex' => true]); return; }
        http_response_code(503); echo 'Not configured: create bidar-config.php (see config.sample.php).'; return;
    }

    ensure_schema();
    // All three portals share the selector, including on their signed-out pages.
    if (preg_match('~^/lang/([a-z]{2})$~D', $path, $m) && is_site_language($m[1])) {
        header('Cache-Control: private, no-store');
        header('X-Robots-Tag: noindex, nofollow');
        set_lang($m[1]);
        $next = qs('next');
        if ($next === '') {
            $ref = parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''));
            $host = parse_url('https://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
            if ($host && ($ref['host'] ?? '') === $host) {
                $next = ($ref['path'] ?? '/') . (isset($ref['query']) ? '?' . $ref['query'] : '');
            }
        }
        $next = safe_next($next);
        redirect(preg_match('~[\x00-\x1f]|^/lang/~', $next) ? '/' : $next);
    }
    if (bidar_admin_host() && admin_dispatch($path)) return;
    if (bidar_expert_host() && expert_dispatch($path)) return;
    if ($path==='/admin') header('Cache-Control: private, no-store');
    if ($path === '/garden/device') { garden_device(); return; }
    if ($path==='/post-translation') { h_post_translation(); return; }
    maybe_housekeeping();

    if (preg_match('#^/questions/([1-9]\d*)(?:/answers/([1-9]\d*))?/delete$#', $path, $m)) {
        h_forum_delete((int)$m[1],isset($m[2])?(int)$m[2]:null);
        return;
    }
    if (preg_match('#^/questions/(\d+)$#', $path, $m)) { h_question((int)$m[1]); return; }
    if (preg_match('#^/market/(\d+)$#', $path, $m)) { h_listing((int)$m[1]); return; }
    if (preg_match('#^/crops/([a-z]+)$#', $path, $m)) { h_crop($m[1]); return; }
    if (preg_match('#^/library/([a-z0-9-]+)$#', $path, $m)) { h_library_item($m[1]); return; }
    if (preg_match('#^/garden/plant/(\d+)$#', $path, $m)) { h_plant((int)$m[1]); return; }
    if (preg_match('#^/heal/(\d+)$#', $path, $m)) { h_heal_view((int)$m[1]); return; }
    if (preg_match('#^/share/([a-f0-9]{32})$#', $path, $m)) { h_share_view($m[1]); return; }
    if (preg_match('#^/groups/([a-z0-9]+)$#', $path, $m) && $m[1] !== 'new') { h_group($m[1]); return; }
    if (preg_match('#^/growers/(\d+)/help$#', $path, $m)) { h_grower_help_new((int)$m[1]); return; }
    if (preg_match('#^/growers/help(?:/(\d+))?$#', $path, $m)) { h_grower_help(isset($m[1]) ? (int)$m[1] : null); return; }
    if (preg_match('#^/growers/(\d+)/request$#', $path, $m)) { h_quote_new((int)$m[1]); return; }
    if (preg_match('#^/quotes/(\d+)$#', $path, $m)) { h_quote((int)$m[1]); return; }
    if (preg_match('#^/orders/new/(\d+)$#', $path, $m)) { h_order_new((int)$m[1]); return; }
    if (preg_match('#^/orders/(\d+)$#', $path, $m)) { h_order((int)$m[1]); return; }
    if (preg_match('#^/expert/(\d+)$#', $path, $m)) { h_expert((int)$m[1]); return; }
    if (preg_match('#^/guides/([a-z0-9-]+)$#', $path, $m)) { h_guide($m[1]); return; }

    switch ($path) {
        case '/': h_home(); break;
        case '/expert-advice': h_expert_advice(); break;
        case '/expert/apply': h_expert_entry(); break;
        case '/menu': h_menu(); break;
        case '/saved': h_saved(); break;
        case '/garden/do': h_garden_do(); break;
        case '/ask/similar': h_ask_similar(); break;
        case '/crops': h_crops(); break;
        case '/library': h_library(); break;
        case '/research': h_research(); break;
        case '/protocols': h_protocols(); break;
        case '/care': h_care(); break;
        case '/garden/chat': h_garden_chat(); break;
        case '/garden/import': h_farm_import(); break;
        case '/garden/new': h_garden_new(); break;
        case '/garden/switch': h_garden_switch(); break;
        case '/garden/delete': h_garden_delete(); break;
        case '/garden/plan': h_garden('plan'); break;
        case '/garden/forecast': h_garden('forecast'); break;
        case '/garden/lab': h_garden('lab'); break;
        case '/garden/layout': h_garden('layout'); break;
        case '/garden/zones': h_garden('zones'); break;
        case '/garden': h_garden(); break;
        case '/garden/profile': h_garden('profile'); break;
        case '/garden/harvest': h_garden('harvest'); break;
        case '/garden/plants': h_garden('plants'); break;
        case '/garden/watering': h_garden('watering'); break;
        case '/garden/pruning': h_garden('pruning'); break;
        case '/garden/nutrition': h_garden('nutrition'); break;
        case '/garden/tasks': h_garden('tasks'); break;
        case '/garden/sheet': h_garden_sheet(); break;
        case '/soil': h_soil(); break;
        case '/my-crops': h_my_crops(); break;
        case '/heal': h_heal(); break;
        case '/heal/mine': h_heal_mine(); break;
        case '/heal/treatments': h_heal_treatments(); break;
        case '/heal/shops': h_heal_shops(); break;
        case '/heal/expert': h_heal_expert(); break;
        case '/groups': h_groups(); break;
        case '/groups/new': h_group_new(); break;
        case '/my-groups': h_my_groups(); break;
        case '/events': h_events(); break;
        case '/events/new': h_event_apply(); break;
        case '/events/register': h_event_register(); break;
        case '/events/attendees': h_event_attendees(); break;
        case '/growers': h_growers(); break;
        case '/quotes': h_quotes(); break;
        case '/seller/apply': h_seller_apply(); break;
        case '/verify': h_verify(); break;
        case '/shops': h_shops(); break;
        case '/my-listings': h_my_listings(); break;
        case '/notifications': h_notifications(); break;
        case '/notifications/settings': h_notif_settings(); break;
        case '/alerts': h_alerts(); break;
        case '/search': h_search(); break;
        case '/signup': h_signup(); break;
        case '/verify-email': h_verify_email(); break;
        case '/login': h_login(); break;
        case '/logout': h_logout(); break;
        case '/forgot': h_forgot(); break;
        case '/reset': h_reset(); break;
        case '/account': h_account(); break;
        case '/questions': h_questions(); break;
        case '/ask': h_ask(); break;
        case '/market': h_market(); break;
        case '/sell': h_sell(); break;
        case '/guides': h_guides(); break;
        case '/experts': h_experts(); break;
        case '/report': h_report(); break;
        case '/admin/seller-document': h_seller_document(); break;
        case '/admin': h_admin(); break;
        case '/terms': case '/privacy': case '/about': h_static(ltrim($path, '/')); break;
        case '/manifest.webmanifest': h_manifest(); break;
        case '/robots.txt': h_robots(); break;
        case '/sitemap.xml': h_sitemap(); break;
        case '/sw.js': h_sw(); break;
        case '/offline': h_offline(); break;
        case '/install': h_install(); break;
        default: not_found();
    }
}

function tables_ready(): bool
{
    static $ok = null;
    if ($ok !== null) return $ok;
    try { db()->query('SELECT 1 FROM users LIMIT 1'); return $ok = true; }
    catch (Throwable $e) { return $ok = false; }
}

/** One-time installer: creates tables and the first admin. Protected by install_key from the config file. */
function h_install(): void
{
    $key = (string)cfg('install_key', '');
    $given = qs('key', post('key'));
    if ($key === '' || strlen($key) < 12 || !hash_equals($key, $given)) { http_response_code(403); echo 'Forbidden'; return; }
    install_schema();
    if (val('SELECT COUNT(*) FROM users WHERE is_admin = 1')) {
        page('Install', '<div class="card"><h1>Installed ✔</h1><p>An admin already exists. For safety, remove <code>install_key</code> from bidar-config.php now.</p><p><a class="btn" href="' . e(url('/')) . '">Open the site</a></p></div>', ['noindex' => true]);
        return;
    }
    $err = [];
    if (is_post()) {
        csrf_check();
        $name = post('name'); $email = strtolower(post('email')); $pass = $_POST['password'] ?? ''; $phone = normalize_phone(post('phone'));
        if (mb_strlen($name) < 2) $err[] = t('err_name');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = t('err_email');
        if (!is_string($pass) || strlen($pass) < 12) $err[] = 'Admin password: at least 12 characters.';
        if (!$err) {
            ins('INSERT INTO users (name,email,phone,wilayat,kind,lang,pass_hash,is_admin,created_at) VALUES (?,?,?,?,?,?,?,1,?)',
                [$name, $email, $phone, 'muscat', 'member', 'ar', password_hash($pass, PASSWORD_DEFAULT), now()]);
            flash('ok', 'Admin created. Remove install_key from bidar-config.php.');
            redirect('/login');
        }
    }
    ob_start(); ?>
<div class="card narrow"><h1>Install Bidar</h1><p>Tables created. Create the first admin account:</p><?= errs($err) ?>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="key" value="<?= e($given) ?>">
<label>Name<input name="name" required></label><label>Email<input type="email" name="email" required dir="ltr"></label>
<label>Phone<input name="phone" dir="ltr"></label><label>Password (12+ characters)<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
<button class="btn" type="submit">Create admin</button></form></div>
<?php page('Install', ob_get_clean(), ['noindex' => true]);
}
