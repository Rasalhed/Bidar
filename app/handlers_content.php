<?php
declare(strict_types=1);

function not_found(): void { http_response_code(404); page(t('err_404'), '<div class="card center"><h1>' . e(t('err_404')) . '</h1><p><a class="btn" href="' . e(url('/')) . '">' . e(t('nav_home')) . '</a></p></div>', ['noindex' => true]); }

function h_home(): void
{
    $u = current_user();
    $qs = all("SELECT * FROM questions WHERE status = 'visible' ORDER BY last_activity DESC LIMIT 5");
    $ls = all("SELECT * FROM listings WHERE status = 'active' ORDER BY id DESC LIMIT 6");
    $gs = all('SELECT slug, topic, title_ar, title_en FROM guides WHERE published = 1 ORDER BY id DESC LIMIT 4');
    $experts = all("SELECT id, name, expert_level, expert_title FROM users WHERE expert_level <> '' AND banned = 0 ORDER BY id LIMIT 4");
    ob_start(); ?>
<section class="hero"><h1><?= e(setting('tagline_' . lang(), '') !== '' ? setting('tagline_' . lang()) : t('tagline')) ?></h1><p><?= e(t('hero_sub')) ?></p>
<div class="cta"><a class="btn" href="<?= e(url('/ask')) ?>"><?= e(t('ask_new')) ?></a><a class="btn ghost" href="<?= e(url('/market')) ?>"><?= e(t('nav_market')) ?></a>
<?php if (!$u): ?><a class="btn ghost" href="<?= e(url('/signup')) ?>"><?= e(t('signup_btn')) ?></a><?php endif; ?></div></section>
<form class="filters" method="get" action="<?= e(url('/search')) ?>"><input name="s" placeholder="<?= e(L('ابحث في المحاصيل والآفات والأسئلة…', 'Search crops, pests and questions…')) ?>"><button class="btn small"><?= e(t('search')) ?></button></form>
<?php $tip = setting('tip_' . lang(), ''); if ($tip !== ''): ?><div class="notice"><strong><?= e(L('نصيحة الموسم', 'Seasonal tip')) ?>:</strong> <?= e($tip) ?></div><?php endif; ?>
<?php if ($u): $mine = all('SELECT crop FROM my_crops WHERE user_id = ?', [$u['id']]); if ($mine): ?><section><div class="head"><h2><?= e(L('محاصيلي', 'My crops')) ?></h2><a href="<?= e(url('/my-crops')) ?>"><?= e(t('see_all')) ?></a></div><div class="chips"><?php foreach ($mine as $m): ?><a class="chipopt" href="<?= e(url('/crops/' . $m['crop'])) ?>"><span><?= e(crop_name($m['crop'])) ?></span></a><?php endforeach; ?></div></section><?php endif; endif; ?>
<section><div class="head"><h2><?= e(t('latest_questions')) ?></h2><a href="<?= e(url('/questions')) ?>"><?= e(t('see_all')) ?></a></div>
<?php if (!$qs): ?><div class="card center"><p><?= e(t('no_questions')) ?></p></div><?php endif; ?>
<div class="list"><?php foreach ($qs as $r) echo question_card($r); ?></div></section>
<section><div class="head"><h2><?= e(t('latest_listings')) ?></h2><a href="<?= e(url('/market')) ?>"><?= e(t('see_all')) ?></a></div>
<?php if (!$ls): ?><div class="card center"><p><?= e(t('no_listings')) ?></p></div><?php endif; ?>
<div class="lgrid"><?php foreach ($ls as $r) echo listing_card($r); ?></div></section>
<section><div class="head"><h2><?= e(t('nav_guides')) ?></h2><a href="<?= e(url('/guides')) ?>"><?= e(t('see_all')) ?></a></div>
<?php if (!$gs): ?><div class="card center"><p><?= e(t('guides_soon')) ?></p></div><?php endif; ?>
<ul class="rows card"><?php foreach ($gs as $g): ?><li><a href="<?= e(url('/guides/' . $g['slug'])) ?>"><?= e(guide_title($g)) ?></a> <span class="badge sand"><?= e(topic_name($g['topic'])) ?></span></li><?php endforeach; ?></ul></section>
<?php if ($experts): ?><section><div class="head"><h2><?= e(t('nav_experts')) ?></h2><a href="<?= e(url('/experts')) ?>"><?= e(t('see_all')) ?></a></div>
<div class="list"><?php foreach ($experts as $x): ?><a class="qcard" href="<?= e(url('/expert/' . $x['id'])) ?>"><div><strong><?= e($x['name']) ?></strong> <span class="badge ok"><?= e(expert_level_name($x['expert_level'])) ?></span><div class="muted small"><?= e($x['expert_title']) ?></div></div></a><?php endforeach; ?></div></section><?php endif; ?>
<?php page(t('site_name'), ob_get_clean());
}

function guide_title(array $g): string { $a = lang() === 'ar' ? 'title_ar' : 'title_en'; $b = lang() === 'ar' ? 'title_en' : 'title_ar'; return $g[$a] !== '' ? $g[$a] : $g[$b]; }
function guide_body(array $g): string { $a = lang() === 'ar' ? 'body_ar' : 'body_en'; $b = lang() === 'ar' ? 'body_en' : 'body_ar'; return (string)(($g[$a] ?? '') !== '' ? $g[$a] : ($g[$b] ?? '')); }

function h_guides(): void
{
    $topic = qs('topic'); $s = qs('s');
    $where = ['published = 1']; $args = [];
    if (isset(guide_topics()[$topic])) { $where[] = 'topic = ?'; $args[] = $topic; }
    if ($s !== '') { $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($s, 0, 60)) . '%'; $where[] = "(title_ar LIKE ? ESCAPE '!' OR title_en LIKE ? ESCAPE '!')"; $args[] = $like; $args[] = $like; }
    $rows = all('SELECT * FROM guides WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 100', $args);
    ob_start(); ?>
<h1><?= e(t('nav_guides')) ?></h1>
<form class="filters" method="get"><input name="s" value="<?= e($s) ?>" placeholder="<?= e(t('search')) ?>"><input type="hidden" name="topic" value="<?= e($topic) ?>"><button class="btn small" type="submit"><?= e(t('filter')) ?></button></form>
<div class="chips tabs"><a class="chipopt <?= $topic === '' ? 'on' : '' ?>" href="<?= e(url('/guides')) ?>"><span><?= e(t('all')) ?></span></a>
<?php foreach (guide_topics() as $k => $n): ?><a class="chipopt <?= $topic === $k ? 'on' : '' ?>" href="<?= e(url('/guides?topic=' . $k)) ?>"><span><?= e($n[lang() === 'ar' ? 0 : 1]) ?></span></a><?php endforeach; ?></div>
<?php if (!$rows): ?><div class="card center"><p><?= e(t('guides_soon')) ?></p></div><?php endif; ?>
<ul class="rows card"><?php foreach ($rows as $g): ?><li><a href="<?= e(url('/guides/' . $g['slug'])) ?>"><?= e(guide_title($g)) ?></a> <span class="badge sand"><?= e(topic_name($g['topic'])) ?></span></li><?php endforeach; ?></ul>
<p class="notice"><?= e(t('guides_note')) ?></p>
<?php page(t('nav_guides'), ob_get_clean());
}

function h_guide(string $slug): void
{
    $g = one('SELECT g.*, u.name AS aname, u.id AS aid FROM guides g LEFT JOIN users u ON u.id = g.author_id WHERE g.slug = ? AND g.published = 1', [$slug]);
    if (!$g) { not_found(); return; }
    ob_start(); ?>
<article class="card"><span class="badge sand"><?= e(topic_name($g['topic'])) ?></span><h1><?= e(guide_title($g)) ?></h1>
<?php if ($g['aname']): ?><p class="muted small"><?= e(t('by')) ?> <a href="<?= e(url('/expert/' . $g['aid'])) ?>"><?= e($g['aname']) ?></a> · <?= e(fmt_date((int)$g['created_at'])) ?></p><?php endif; ?>
<div class="prose"><?= nl2p(guide_body($g)) ?></div>
<div class="notice"><?= e(t('guides_note')) ?></div></article>
<?php page(guide_title($g), ob_get_clean());
}

function h_experts(): void
{
    $rows = all("SELECT id,name,expert_level,expert_title,expert_specialties FROM users WHERE expert_level <> '' AND banned = 0 ORDER BY (expert_level = 'certified') DESC, id");
    ob_start(); ?>
<h1><?= e(t('nav_experts')) ?></h1><p class="muted"><?= e(t('experts_note')) ?></p>
<?php if (!$rows): ?><div class="card center"><p><?= e(t('experts_soon')) ?></p></div><?php endif; ?>
<div class="list"><?php foreach ($rows as $x): ?><a class="qcard" href="<?= e(url('/expert/' . $x['id'])) ?>"><div><strong><?= e($x['name']) ?></strong> <span class="badge ok"><?= e(expert_level_name($x['expert_level'])) ?></span>
<div class="muted small"><?= e($x['expert_title']) ?></div><div class="small"><?= e($x['expert_specialties']) ?></div></div></a><?php endforeach; ?></div>
<?php page(t('nav_experts'), ob_get_clean());
}

function h_expert(int $id): void
{
    $x = one("SELECT * FROM users WHERE id = ? AND expert_level <> '' AND banned = 0", [$id]);
    if (!$x) { not_found(); return; }
    $n = (int)val('SELECT COUNT(*) FROM answers WHERE user_id = ? AND status = \'visible\'', [$id]);
    $ans = all("SELECT a.id, a.question_id, a.body, q.title FROM answers a JOIN questions q ON q.id = a.question_id WHERE a.user_id = ? AND a.status = 'visible' AND q.status = 'visible' ORDER BY a.id DESC LIMIT 5", [$id]);
    $gs = all('SELECT slug,title_ar,title_en FROM guides WHERE author_id = ? AND published = 1 ORDER BY id DESC LIMIT 10', [$id]);
    ob_start(); ?>
<article class="card"><h1><?= e($x['name']) ?> <span class="badge ok"><?= e(expert_level_name($x['expert_level'])) ?></span></h1>
<p class="muted"><?= e($x['expert_title']) ?></p>
<?php if ($x['expert_specialties']): ?><p><strong><?= e(t('f_specialties')) ?>:</strong> <?= e($x['expert_specialties']) ?></p><?php endif; ?>
<?php if (trim((string)$x['expert_bio']) !== ''): ?><?= nl2p((string)$x['expert_bio']) ?><?php endif; ?>
<p class="small muted"><?= e(sprintf(t('answers_given'), $n)) ?> · <?= e(t('member_since')) ?> <?= e(fmt_date((int)$x['created_at'])) ?></p>
<a class="btn" href="<?= e(url('/ask')) ?>"><?= e(t('ask_new')) ?></a> <a class="btn ghost" href="<?= e(url('/growers/' . $x['id'] . '/request')) ?>"><?= e(L('اطلب مساعدة فردية', 'Request one-to-one help')) ?></a></article>
<?php if ($ans): ?><div class="card"><h2><?= e(t('recent_answers')) ?></h2><ul class="rows"><?php foreach ($ans as $a): ?><li><a href="<?= e(url('/questions/' . $a['question_id'] . '#a' . $a['id'])) ?>"><?= e($a['title']) ?></a></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if ($gs): ?><div class="card"><h2><?= e(t('nav_guides')) ?></h2><ul class="rows"><?php foreach ($gs as $g): ?><li><a href="<?= e(url('/guides/' . $g['slug'])) ?>"><?= e(guide_title($g)) ?></a></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php page($x['name'], ob_get_clean());
}

function h_static(string $which): void
{
    $key = $which; // terms | privacy | about
    ob_start(); ?>
<article class="card"><h1><?= e(t($key)) ?></h1>
<?php if ($which !== 'about'): ?><p class="notice"><?= e(t('legal_draft')) ?></p><?php endif; ?>
<div class="prose"><?= nl2p(t($key . '_body')) ?></div>
<?php if (cfg('contact_email')): ?><p class="small"><?= e(t('contact')) ?>: <span dir="ltr"><?= e(cfg('contact_email')) ?></span></p><?php endif; ?></article>
<?php page(t($key), ob_get_clean());
}

function h_manifest(): void
{
    header('Content-Type: application/manifest+json; charset=utf-8');
    $b = base_path();
    echo json_encode([
        'name' => 'بيدار · Bidar', 'short_name' => 'بيدار', 'lang' => 'ar', 'dir' => 'rtl',
        'start_url' => $b . '/', 'scope' => $b . '/', 'display' => 'standalone',
        'background_color' => '#F5F0E6', 'theme_color' => '#1E5B3A',
        'icons' => [
            ['src' => $b . '/assets/img/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
            ['src' => $b . '/assets/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function h_robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /account\nDisallow: /login\nDisallow: /signup\nDisallow: /report\nSitemap: " . rtrim((string)cfg('base_url', ''), '/') . url('/sitemap.xml') . "\n";
}

function h_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $b = rtrim((string)cfg('base_url', ''), '/') . base_path();
    $u = [$b . '/', $b . '/questions', $b . '/market', $b . '/guides', $b . '/experts', $b . '/crops', $b . '/library', $b . '/groups', $b . '/events', $b . '/growers', $b . '/shops'];
    foreach (all('SELECT slug FROM library WHERE published = 1') as $r) $u[] = $b . '/library/' . $r['slug'];
    foreach (page_crops() as $k => $_) $u[] = $b . '/crops/' . $k;
    foreach (all("SELECT id FROM questions WHERE status='visible' ORDER BY id DESC LIMIT 2000") as $r) $u[] = $b . '/questions/' . $r['id'];
    foreach (all("SELECT id FROM listings WHERE status='active' ORDER BY id DESC LIMIT 2000") as $r) $u[] = $b . '/market/' . $r['id'];
    foreach (all('SELECT slug FROM guides WHERE published = 1') as $r) $u[] = $b . '/guides/' . $r['slug'];
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($u as $x) echo '<url><loc>' . e($x) . '</loc></url>';
    echo '</urlset>';
}

function h_sw(): void
{
    header('Content-Type: application/javascript; charset=utf-8');
    header('Service-Worker-Allowed: ' . base_path() . '/');
    $b = json_encode(base_path());
    echo <<<JS
const B = $b, CACHE = 'bidar-v1';
self.addEventListener('install', e => { e.waitUntil(caches.open(CACHE).then(c => c.addAll([B + '/offline', B + '/assets/style.css', B + '/assets/img/logo-wide.svg'])).then(() => self.skipWaiting())); });
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim())); });
self.addEventListener('fetch', e => {
  const r = e.request;
  if (r.method !== 'GET') return;
  const u = new URL(r.url);
  if (u.origin !== location.origin) return;
  if (r.mode === 'navigate') { e.respondWith(fetch(r).catch(() => caches.match(B + '/offline'))); return; }
  if (u.pathname.startsWith(B + '/assets/')) { e.respondWith(caches.match(r).then(h => h || fetch(r).then(x => { const c = x.clone(); caches.open(CACHE).then(ca => ca.put(r, c)); return x; }))); }
});
JS;
}

function h_offline(): void
{
    page(t('offline_title'), '<div class="card center"><h1>' . e(t('offline_title')) . '</h1><p>' . e(t('offline_body')) . '</p></div>', ['noindex' => true]);
}
