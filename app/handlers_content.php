<?php
declare(strict_types=1);

function not_found(): void { http_response_code(404); page(t('err_404'), '<div class="card center"><h1>' . e(t('err_404')) . '</h1><p><a class="btn" href="' . e(url('/')) . '">' . e(t('nav_home')) . '</a></p></div>', ['noindex' => true]); }

/** Sprites are separate from member-uploaded photographs. */
function botanical(string $key): string {
    $keys = ['date','lemon','mango','grape','pomegranate','banana','fig','guava','papaya','sidr','bee','people','produce'];
    $i = array_search($key,$keys,true);
    if ($i === false) return '';
    $n = $i < 9 ? 3 : 2;
    if ($n === 2) $i -= 9;
    $x = ($i % $n) * 100 / ($n-1);
    $y = intdiv($i,$n) * 100 / ($n-1);
    return '<span aria-hidden="true" class="plant-art sheet'.$n.'" style="background-position:'.$x.'% '.$y.'%"></span>';
}

function garden_heading(string $title, string $href, string $label = ''): void { ?>
<div class="garden-heading"><h2><?= e($title) ?></h2><a href="<?= e(url($href)) ?>"><?= e($label ?: L('عرض الكل','View all')) ?><?= icon('forward') ?></a></div>
<?php }

function crop_tiles(array $slugs, bool $full = false): void { ?>
<div class="plants<?= $full ? ' catalog' : '' ?>">
<?php foreach ($slugs as $slug): if (!isset(page_crops()[$slug])) continue; ?>
<a class="plant" href="<?= e(url('/crops/'.$slug)) ?>"><?= botanical($slug) ?><strong><?= e(crop_name($slug)) ?></strong></a>
<?php endforeach; ?>
</div>
<?php }

function home_tools(): void {
    $tiles = [
        ['cam','/heal',L('عالج نبتتك','Heal your plant'),L('افحص الأعراض','Check symptoms')],
        ['chat','/ask',L('اسأل المجتمع','Ask growers'),L('اطرح سؤالك','Post a question')],
        ['calendar','/care',L('تقويم العناية','Care calendar'),L('مهام هذا الشهر','This month’s tasks')],
        ['store','/market',L('السوق','Marketplace'),L('تصفّح الإعلانات','Browse listings')]
    ]; ?>
<nav class="tools" aria-label="<?= e(L('خدمات بيدار','Bidar tools')) ?>">
<?php foreach ($tiles as [$ic,$href,$title,$subtitle]): ?>
<a href="<?= e(url($href)) ?>"><span class="tool-icon"><?= icon($ic) ?></span><span><strong><?= e($title) ?></strong><small><?= e($subtitle) ?></small></span><?= icon('forward') ?></a>
<?php endforeach; ?>
</nav>
<?php }

function care_preview(string $slug): void {
    $month = (int)date('n');
    $available = array_intersect_key(page_crops(), care_rules());
    if (!isset($available[$slug])) $slug = 'date';
    ?>
<section class="planner" id="season">
<div class="plan-head"><div><span class="eyebrow"><?= icon('calendar') ?><?= e(L('تقويم العناية','Care calendar')) ?></span>
<h2><?= e(L('مهام شهر ','Tasks for ').month_name($month)) ?></h2></div>
<form action="<?= e(url('/').'#season') ?>" method="get"><label class="sr" for="plan-crop"><?= e(t('f_crop')) ?></label><select id="plan-crop" name="plan" data-autosubmit><?= opts($available,$slug) ?></select><noscript><button class="btn"><?= e(t('filter')) ?></button></noscript></form></div>
<div class="tasks">
<?php $tasks = tasks_for($slug,$month);
foreach ($tasks as [$type,$task]): ?>
<div><span><?= icon($type === 'water' ? 'drop' : 'leaf') ?></span><p><strong><?= e(task_label($type)) ?></strong><?= e($task) ?></p></div>
<?php endforeach; if (!$tasks): ?><p><?= e(L('لا توجد مهام محددة لهذا الشهر. راجع دليل المحصول للعناية اليومية.','No tasks scheduled this month. Check the crop guide for day-to-day care.')) ?></p><?php endif; ?>
</div>
<div class="plan-links"><a href="<?= e(url('/care?crop='.$slug)) ?>"><?= e(L('التقويم الكامل','Full calendar')) ?><?= icon('forward') ?></a><a href="<?= e(url('/crops/'.$slug)) ?>"><?= e(L('دليل المحصول','Crop guide')) ?></a></div>
</section>
<?php }

function h_home(): void {
    $user = current_user();
    $mine = $user ? array_column(all('SELECT crop FROM my_crops WHERE user_id = ?', [$user['id']]), 'crop') : [];
    $mine = array_values(array_intersect($mine, array_keys(page_crops())));
    $featured = $mine ?: ['date', 'lemon', 'mango', 'grape', 'sidr', 'bee'];
    $wil = (string)($user['wilayat'] ?? '');
    $alerts = alerts_for($wil, 3);
    if ($user) $alerts = array_values(array_filter($alerts, fn($a) => pref((int)$user['id'], 'mute_all') !== '1' && pref((int)$user['id'], 'n_' . $a['kind'], '1') !== '0'));
    $answers = all("SELECT * FROM questions WHERE status = 'visible' AND group_id = 0 AND answers_count > 0 ORDER BY last_activity DESC LIMIT 3");
    if (!$answers) $answers = all("SELECT * FROM questions WHERE status = 'visible' AND group_id = 0 ORDER BY last_activity DESC LIMIT 3");
    $tip = setting('tip_' . lang(), '');
    $month = (int)date('n');
    $tipCrop = $featured[0];
    $task = tasks_for($tipCrop, $month)[0] ?? null;
    $hour = (int)date('G');
    $prompt = L('ابحث عن محصول أو آفة أو سؤال…', 'Search crops, pests or questions…');
    ob_start(); ?>
<div class="stack">
<?php if ($user): ?>
<div><h1 class="greet"><?= e(sprintf($hour < 12 ? L('صباح الخير، %s', 'Good morning, %s') : L('مساء الخير، %s', 'Good evening, %s'), first_name((string)$user['name']))) ?></h1></div>
<?php else: ?>
<div><h1 class="greet"><?= e(L('أهلاً بك في بيدار', 'Welcome to Bidar')) ?></h1><p><?= e(setting('tagline_' . lang(), '') ?: L('منصة المزارعين ومحبي الزراعة في عُمان', 'The platform for Oman’s farmers and gardening lovers')) ?></p></div>
<?php endif; ?>
<?php foreach (array_slice($alerts, 0, 1) as $a): ?>
<a class="alertcard" href="<?= e(url('/alerts')) ?>"><span class="k"><?= icon('megaphone') ?><?= e(($a['kind'] === 'weather' ? L('تنبيه طقس', 'Weather alert') : L('تنبيه رسمي', 'Official alert')) . ($a['wilayat'] !== '' ? ' · ' . wilayat_name($a['wilayat']) : '')) ?></span><strong><?= e(pick($a, 'title')) ?></strong><?php if (pick($a, 'body') !== ''): ?><span class="b"><?= e(clip(pick($a, 'body'), 160)) ?></span><?php endif; ?></a>
<?php endforeach; ?>
<section>
<?= $mine ? sh(L('محاصيلي', 'My crops'), '/my-crops', L('تعديل', 'Edit')) : sh(L('محاصيل شائعة', 'Popular crops'), '/crops', L('كل المحاصيل', 'All crops')) ?>
<div class="mycrops">
<?php foreach (array_slice($featured, 0, 6) as $slug): ?><a href="<?= e(url('/crops/' . $slug)) ?>"><span><?= botanical($slug) ?></span><?= e(crop_name($slug)) ?></a><?php endforeach; ?>
<a class="add" href="<?= e(url($user ? '/my-crops' : '/crops')) ?>" aria-label="<?= e(L('إضافة محصول', 'Add a crop')) ?>"><span><?= icon('plus') ?></span><?= e(L('إضافة', 'Add')) ?></a>
</div></section>
<a class="healcard" href="<?= e(url('/heal')) ?>"><div class="row"><div><strong><?= e(L('عالج نبتتك', 'Heal your plant')) ?></strong><small><?= e(L('صوّر الورقة أو الثمرة المصابة واحصل على التشخيص وطرق العلاج', 'Photograph the affected leaf or fruit and get a diagnosis and treatment options')) ?></small></div><span class="cam"><?= icon('cam') ?></span></div>
<div class="steps"><span><?= e(L('١ صوّر', '1 Snap')) ?></span><?= icon('chev') ?><span><?= e(L('٢ شخّص', '2 Diagnose')) ?></span><?= icon('chev') ?><span><?= e(L('٣ عالج', '3 Treat')) ?></span></div></a>
<div class="tiles2">
<a href="<?= e(url('/library')) ?>"><span class="ico t"><?= icon('book') ?></span><?= e(L('الأدلة ومكتبة الآفات', 'Guides and pest library')) ?></a>
<a href="<?= e(url('/questions')) ?>"><span class="ico"><?= icon('q') ?></span><?= e(L('اسأل المجتمع والخبراء', 'Ask the community and experts')) ?></a>
</div>
<?php if ($task): ?>
<a class="tipcard" href="<?= e(url('/care?crop=' . $tipCrop)) ?>"><span class="ico"><?= icon('palm') ?></span><span><small><?= e(sprintf(L('%s هذا الشهر', 'Your %s this month'), crop_name($tipCrop))) ?></small><strong><?= e($task[1]) ?></strong></span></a>
<?php endif; ?>
<?php if ($tip !== ''): ?><p class="notice"><?= e($tip) ?></p><?php endif; ?>
<form class="sbox" method="get" role="search" action="<?= e(url('/search')) ?>"><?= icon('search') ?><input type="search" name="s" minlength="2" maxlength="80" required placeholder="<?= e($prompt) ?>" aria-label="<?= e($prompt) ?>"><button type="submit"><?= e(t('search')) ?></button></form>
<?php if ($answers): ?><section><?= sh(L('أحدث الإجابات', 'Latest answers'), '/questions') ?><?php foreach ($answers as $r) echo q_row($r); ?></section><?php endif; ?>
<?php if (!$user): ?>
<div class="joincard"><h2><?= e(L('انضم مجاناً', 'Join for free')) ?></h2><p><?= e(L('اسأل الخبراء، تابع محاصيلك، وانشر إعلاناتك مجاناً. أنت من يقرر مشاركة معلوماتك.', 'Ask experts, follow your crops and post free listings. Nothing about you is shared unless you choose to share it.')) ?></p>
<a class="btn block" href="<?= e(url('/signup')) ?>"><?= e(L('إنشاء حساب', 'Create an account')) ?></a><a class="small" href="<?= e(url('/login')) ?>"><?= e(L('لديك حساب؟ سجّل الدخول', 'Already a member? Log in')) ?></a></div>
<?php endif; ?>
</div>
<?php page(t('site_name'), ob_get_clean(), ['head' => ['home' => true]]);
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
<div class="stack">
<h1 class="deskonly"><?= e(t('nav_guides')) ?></h1>
<form class="sbox" method="get"><?= icon('search') ?><input name="s" value="<?= e($s) ?>" placeholder="<?= e(L('ابحث في الأدلة', 'Search guides')) ?>" aria-label="<?= e(t('search')) ?>"><input type="hidden" name="topic" value="<?= e($topic) ?>"><button type="submit"><?= e(t('search')) ?></button></form>
<nav class="pills green" aria-label="<?= e(L('المواضيع', 'Topics')) ?>"><a class="<?= $topic === '' ? 'on' : '' ?>" href="<?= e(url('/guides')) ?>"><?= e(t('all')) ?></a>
<?php foreach (guide_topics() as $k => $n): ?><a class="<?= $topic === $k ? 'on' : '' ?>" href="<?= e(url('/guides?topic=' . $k)) ?>"><?= e($n[lang() === 'ar' ? 0 : 1]) ?></a><?php endforeach; ?></nav>
<?php if (!$rows): ?><div class="card center"><p><?= e(t('guides_soon')) ?></p></div><?php else: ?>
<div class="lc"><?php foreach ($rows as $g): ?><a href="<?= e(url('/guides/' . $g['slug'])) ?>"><span class="ico t"><?= icon('book') ?></span><span class="grow"><b><?= e(guide_title($g)) ?></b><span class="sub"><?= e(topic_name($g['topic'])) ?></span></span><span class="end"><?= icon('chev') ?></span></a><?php endforeach; ?></div><?php endif; ?>
<a class="tipcard" href="<?= e(url('/library')) ?>"><span class="ico t"><?= icon('leaf') ?></span><span><small><?= e(L('دليلك', 'Daleeluk')) ?></small><strong><?= e(L('مكتبة الأمراض والآفات', 'Disease & pest library')) ?></strong></span></a>
<p class="muted small"><?= e(t('guides_note')) ?></p>
</div>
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
    $rows = all("SELECT id,name,expert_level,expert_title,expert_specialties,wilayat FROM users WHERE expert_level <> '' AND banned = 0 ORDER BY (expert_level = 'certified') DESC, id");
    ob_start(); ?>
<div class="stack">
<?= community_top('experts') ?>
<?php if (!$rows): ?><div class="card center"><p><?= e(t('experts_soon')) ?></p></div><?php else: ?>
<div class="lc"><?php foreach ($rows as $i => $x): ?><a href="<?= e(url('/expert/' . $x['id'])) ?>"><span class="av <?= $i % 2 ? 't' : 'g' ?>"><?= e(initial((string)$x['name'])) ?></span><span class="grow"><b><?= e($x['name']) ?></b><span class="sub"><span class="badge ok"><?= e(expert_level_name($x['expert_level'])) ?></span><?= $x['expert_title'] ? ' ' . e($x['expert_title']) : '' ?></span><?php if ($x['expert_specialties']): ?><span class="sub"><?= e($x['expert_specialties']) ?></span><?php endif; ?></span><span class="end"><?= icon('chev') ?></span></a><?php endforeach; ?></div>
<?php endif; ?>
<p class="muted small"><?= e(t('experts_note')) ?></p>
<a class="center-link" href="<?= e(url('/growers')) ?>"><?= e(L('مزارعون متمرسون', 'Experienced growers')) ?></a>
</div>
<?= fab_ask() ?>
<?php page(t('nav_experts'), ob_get_clean(), ['head' => community_head()]);
}

function h_expert(int $id): void
{
    $x = one("SELECT * FROM users WHERE id = ? AND expert_level <> '' AND banned = 0", [$id]);
    if (!$x) { not_found(); return; }
    $n = (int)val('SELECT COUNT(*) FROM answers WHERE user_id = ? AND status = \'visible\'', [$id]);
    $ans = all("SELECT a.id, a.question_id, a.body, q.title FROM answers a JOIN questions q ON q.id = a.question_id WHERE a.user_id = ? AND a.status = 'visible' AND q.status = 'visible' ORDER BY a.id DESC LIMIT 5", [$id]);
    $gs = all('SELECT slug,title_ar,title_en FROM guides WHERE author_id = ? AND published = 1 ORDER BY id DESC LIMIT 10', [$id]);
    $best = (int)val("SELECT COUNT(*) FROM questions q JOIN answers a ON a.id = q.best_answer WHERE a.user_id = ?", [$id]);
    $tags = array_values(array_filter(array_map('trim', preg_split('/[,،]/u', (string)$x['expert_specialties']) ?: [])));
    ob_start(); ?>
<div class="stack">
<section class="xhero"><span class="av g xl"><?= e(initial((string)$x['name'])) ?></span><h1><?= e($x['name']) ?></h1>
<span class="lvl"><?= icon('shield') ?><?= e(expert_level_name($x['expert_level'])) ?></span>
<?php if ($x['expert_title']): ?><span class="muted small"><?= e($x['expert_title']) ?></span><?php endif; ?>
<?php if ($tags): ?><div class="tags"><?php foreach (array_slice($tags, 0, 5) as $tg): ?><span><?= e($tg) ?></span><?php endforeach; ?></div><?php endif; ?></section>
<div class="stats"><div><b><?= $n ?></b><small><?= e(L('إجابة', 'Answers')) ?></small></div><div><b><?= $best ?></b><small><?= e(L('أفضل إجابة', 'Best answers')) ?></small></div><div><b><?= count($gs) ?></b><small><?= e(t('nav_guides')) ?></small></div></div>
<?php if (trim((string)$x['expert_bio']) !== ''): ?><section><h2 style="margin:0;font-size:16px"><?= e(L('نبذة', 'About')) ?></h2><div class="prose" style="font-size:14px"><?= nl2p((string)$x['expert_bio']) ?></div></section><?php endif; ?>
<div class="lc"><div><span class="grow muted"><?= e(L('عضو منذ', 'Member since')) ?></span><b><?= e(fmt_date((int)$x['created_at'])) ?></b></div><div><span class="grow muted"><?= e(L('التوثيق', 'Verification')) ?></span><b><?= e(L('راجع فريق بيدار مؤهلاته', 'Credentials checked by the Bidar team')) ?></b></div></div>
<?php if ($ans): ?><section><h2 style="margin:0;font-size:16px"><?= e(L('من إجاباته', 'From their answers')) ?></h2><?php foreach ($ans as $a): ?><a class="qrow" href="<?= e(url('/questions/' . $a['question_id'] . '#a' . $a['id'])) ?>"><strong><?= e($a['title']) ?></strong><span class="meta"><?= e(clip((string)$a['body'], 90)) ?></span></a><?php endforeach; ?></section><?php endif; ?>
<?php if ($gs): ?><section><h2 style="margin:0;font-size:16px"><?= e(L('من أدلته', 'From their guides')) ?></h2><div class="lc"><?php foreach ($gs as $g): ?><a href="<?= e(url('/guides/' . $g['slug'])) ?>"><span class="ico"><?= icon('book') ?></span><span class="grow"><?= e(guide_title($g)) ?></span><span class="end"><?= icon('chev') ?></span></a><?php endforeach; ?></div></section><?php endif; ?>
<a class="btn block" href="<?= e(url('/ask')) ?>"><?= icon('q') ?><?= e(sprintf(L('اسأل %s', 'Ask %s'), first_name((string)$x['name']))) ?></a>
<a class="btn ghost block" href="<?= e(url('/growers/' . $x['id'] . '/request')) ?>"><?= e(L('اطلب مساعدة فردية', 'Request one-to-one help')) ?></a>
</div>
<?php page($x['name'], ob_get_clean(), ['head' => ['title' => L('ملف الخبير', 'Expert profile'), 'back' => '/experts']]);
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
    foreach (all("SELECT id FROM questions WHERE status='visible' AND group_id=0 ORDER BY id DESC LIMIT 2000") as $r) $u[] = $b . '/questions/' . $r['id'];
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
const B = $b, CACHE = 'bidar-orchard-1';
self.addEventListener('install', e => { e.waitUntil(caches.open(CACHE).then(c => c.addAll([B + '/offline', B + '/assets/style.css', B + '/assets/img/logo-wide.svg'])).then(() => self.skipWaiting())); });
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k.startsWith('bidar-') && k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim())); });
self.addEventListener('fetch', e => {
  const r = e.request;
  if (r.method !== 'GET') return;
  const u = new URL(r.url);
  if (u.origin !== location.origin) return;
  if (r.mode === 'navigate') { e.respondWith(fetch(r).catch(() => caches.match(B + '/offline'))); return; }
  if (u.pathname.startsWith(B + '/assets/')) { e.respondWith(caches.match(r).then(h => h || fetch(r).then(x => { if (!x.ok) return x; const c = x.clone(); caches.open(CACHE).then(ca => ca.put(r, c)); return x; }))); }
});
JS;
}

function h_offline(): void
{
    page(t('offline_title'), '<div class="card center"><h1>' . e(t('offline_title')) . '</h1><p>' . e(t('offline_body')) . '</p></div>', ['noindex' => true]);
}
