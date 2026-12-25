<?php
declare(strict_types=1);

function not_found(): void { http_response_code(404); page(t('err_404'), '<div class="stack solo"><h1>' . e(t('err_404')) . '</h1><p>' . e(L('ربما حُذفت الصفحة أو تغيّر عنوانها. ابحث عمّا تريد أو عد إلى البداية.', 'It may have been removed or its address changed. Search for it, or go back to the start.')) . '</p><div class="cta"><a class="btn" href="' . e(url('/')) . '">' . e(t('nav_home')) . '</a><a class="btn ghost" href="' . e(url('/search')) . '">' . e(t('search')) . '</a></div></div>', ['noindex' => true, 'back' => '/']); }

// Each sheet is a 4 × 3 grid in physical left-to-right order in both languages.
// Keys are stable across catalogue translations, additions and reordering.
const BOTANICAL_SHEETS = [
    'orchard' => ['date','lemon','mango','grape','sidr','banana','papaya','pomegranate','guava','fig','coconut','bitterorange'],
    'temperate' => ['rose','olive','apricot','peach','apple','pear','plum','cherry','loquat','kiwi','mulberry','tamarind'],
    'vegetables' => ['tomato','cucumber','pepper','eggplant','garlic','onion','potato','radish','beet','carrot','broccoli','cauliflower'],
    'kitchen' => ['thyme','basil','coriander','dill','mint','kale','lettuce','spinach','turmeric','cinnamon','cardamom','salicornia'],
    'field' => ['wheat','barley','rice','millet','maize','quinoa','sesame','alfalfa','chickpea','bean','pea','squash'],
    'garden' => ['almond','walnut','hazelnut','pecan','pistachio','muskmelon','watermelon','bougainvillea','bee','veg','orn','other'],
];

/** Decorative catalogue images always accompany a text label. */
function botanical(string $key): string
{
    if (in_array($key, ['garden-rows', 'market-nursery'], true)) {
        return '<img class="plant-art" src="'.e(asset('img/'.$key.'.webp')).'" width="256" height="256" alt="">';
    }
    // The two non-crop illustrations occupy the bottom row of extra.webp.
    if ($key==='people' || $key==='produce') {
        $left=$key==='people' ? 0 : 100;
        return '<span aria-hidden="true" class="plant-art sheet2" style="background-position:'.$left.'% 100%"></span>';
    }
    foreach (BOTANICAL_SHEETS as $sheet=>$keys) {
        $index=array_search($key,$keys,true);
        if ($index===false) continue;
        $x=($index%4)*100/3;
        $y=intdiv($index,4)*50;
        return '<span aria-hidden="true" class="plant-art botanical botanical-'.$sheet.'" style="background-position:'.$x.'% '.$y.'%"></span>';
    }
    // A newly published species can precede its own artwork.
    return isset(page_crops()[$key]) ? icon('leaf') : '';
}

/** Visitors: what Bidar is, one real example, and what they can read straight away. */
function home_visitor(array $alerts, string $tip, int $month): void
{
    $season = [];
    foreach (['date', 'lemon', 'mango'] as $c) foreach (tasks_for($c, $month) as [, $tx]) {
        if (in_array($tx, array_column($season, 1), true)) continue;
        $season[] = [$c, $tx]; break;
    }
    $points = [
        ['people', L('اسأل المجتمع والخبراء', 'Ask the community and experts'), L('سؤال مع صورة، وإجابات من المزارعين والخبراء.', 'A question with a photo, answered by growers and experts.'), '/questions'],
        ['sidr', L('عالج نبتتك', 'Heal your plant'), L('صوّر الورقة المصابة واعرف ما بها.', 'Photograph a sick leaf and find out what it is.'), '/heal'],
        ['lemon', L('دليلك', 'Daleeluk'), L('دليل لكل محصول، مكتوب لبيئة عُمان.', 'A guide for every crop, written for Oman.'), '/crops'],
        ['market-nursery', L('السوق', 'Marketplace'), L('بِع واشترِ بالقرب منك، مجاناً.', 'Buy and sell near you, free.'), '/market'],
        ['garden-rows', L('إدارة حديقتي', 'Manage My Garden'), L('نباتاتك ومواعيد ريّها وتقليمها.', 'Your plants, watering and pruning dates.'), '/garden'],
    ];
    page(t('site_name'), view('welcome', ['alerts' => $alerts, 'tip' => $tip, 'season' => $season, 'points' => $points,
        'fixes' => all("SELECT slug,name_ar,name_en,kind,crop FROM library WHERE published = 1 ORDER BY (kind = 'disorder') DESC, id LIMIT 3"),
        'guides' => (int)val('SELECT COUNT(*) FROM guides WHERE published = 1') > 0,
        'example' => one("SELECT q.id, q.title, a.id AS answer_id, a.body AS answer, u.id AS uid, u.name AS uname, u.expert_level FROM questions q JOIN answers a ON a.question_id = q.id JOIN users u ON u.id = a.user_id WHERE q.status = 'visible' AND q.group_id = 0 AND a.status = 'visible' AND ".approved_expert_sql()." ORDER BY (a.id = q.best_answer) DESC, a.id DESC LIMIT 1"),
        'problem' => one("SELECT * FROM library WHERE published = 1 ORDER BY (slug = 'citrus-leafminer') DESC, id LIMIT 1")]));
}

function h_home(): void
{
    $u = current_user(); $tip = tr_text(setting('tip_' . lang(), '') ?: (lang() !== 'ar' ? setting('tip_en', '') : '')); $month = (int)date('n');
    $alerts = member_alerts($u, 3);
    if (!$u) { home_visitor($alerts, $tip, $month); return; }
    $uid = (int)$u['id'];
    $alerts = pref($uid, 'mute_all') === '1' ? [] : array_values(array_filter($alerts, fn($a) => pref($uid, 'n_' . $a['kind'], '1') !== '0'));
    $garden = garden_current($uid);
    $mine = user_crops($garden);
    $answers = [];
    $base = "SELECT * FROM questions WHERE status = 'visible' AND group_id = 0 AND answers_count > 0";
    if ($mine) $answers = all($base . ' AND crop IN (' . implode(',', array_fill(0, count($mine), '?')) . ') ORDER BY last_activity DESC LIMIT 3', $mine);
    $matched = (bool)$answers;
    if (!$answers) $answers = all($base . ' ORDER BY last_activity DESC LIMIT 3');
    $read = one('SELECT slug,name_ar,name_en,crop FROM library WHERE published = 1 ORDER BY (crop = ?) DESC, id LIMIT 1', [$mine[0] ?? '']);
    page(L('اليوم', 'Today'), view('today', ['u' => $u, 'alerts' => $alerts, 'tip' => $tip, 'garden' => $garden, 'plants' => plants_of($garden), 'work' => work_for($garden), 'mine' => $matched, 'answers' => $answers, 'read' => $read,
        'news' => all('SELECT * FROM notifications WHERE user_id = ? AND read_at = 0 ORDER BY id DESC LIMIT 4', [$uid]),
        'checks' => all("SELECT d.id, d.crop, d.created_at FROM diagnoses d WHERE d.user_id = ? AND d.status = 'review'
            AND (d.plant_id=0 OR EXISTS (SELECT 1 FROM garden_plants p WHERE p.id=d.plant_id AND p.user_id=?))
            ORDER BY d.id DESC LIMIT 3", [$uid,$garden])]));
}

function guide_title(array $g): string { return pick($g, 'title'); }
function guide_body(array $g): string { return pick($g, 'body'); }

// Preserve curated translations and their existing source-text disclosure.
function guide_reader_id(array $g, string $field='title'): int
{
    if (empty($g['published']) || empty($g['author_id'])) return 0;
    $english = public_guidance_text((string)($g[$field.'_en'] ?? ''));
    return tr_text($english)===$english ? (int)$g['id'] : 0;
}

function guide_title_html(array $g): string
{
    return post_text('guide.title',guide_reader_id($g),guide_title($g));
}

function h_guides(): void
{
    $topic = qs('topic'); $s = qs('s');
    $where = ['published = 1']; $args = [];
    if (isset(guide_topics()[$topic])) { $where[] = 'topic = ?'; $args[] = $topic; }
    if ($s !== '') { $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($s, 0, 60)) . '%'; $where[] = "(title_ar LIKE ? ESCAPE '!' OR title_en LIKE ? ESCAPE '!')"; $args[] = $like; $args[] = $like; }
    page(t('nav_guides'), view('guides', ['topic' => $topic, 's' => $s, 'rows' => all('SELECT * FROM guides WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 100', $args)]));
}

function h_guide(string $slug): void
{
    $g = one('SELECT g.*, u.name AS aname, u.id AS aid, u.banned, u.expert_level FROM guides g LEFT JOIN users u ON u.id = g.author_id WHERE g.slug = ? AND g.published = 1', [$slug]);
    if (!$g) { not_found(); return; }
    page(guide_title($g), view('guide', ['g' => $g]));
}

function h_experts(): void
{
    $all=expert_directory_rows();
    $query=mb_substr(qs('s'),0,80);
    $tag=mb_substr(qs('tag'),0,255);
    $wilayat=qs('wilayat');
    if (!isset(wilayats()[$wilayat])) $wilayat='';
    $tags=[];
    foreach ($all as $x) {
        foreach (expert_booking_tags($x['expert_specialties']) as $name) $tags[plain($name)] ??= $name;
    }
    if ($tag!=='') $tags[plain($tag)] ??= $tag;
    natcasesort($tags);
    $rows=expert_directory_filter($all,$query,$tag,$wilayat);
    $total=count($all);
    page(L('احجز مع خبير','Book an expert'),view('experts',compact('rows','query','tag','tags','wilayat','total')),
        ['back'=>'/expert-advice']);
}

function h_expert(int $id): void
{
    $x=expert_directory_rows($id)[0] ?? null;
    if (!$x) { not_found(); return; }
    $uid=(int)(current_user()['id'] ?? 0);
    $ratingDue=$uid && $uid!==$id ? val("SELECT q.id FROM quotes q LEFT JOIN reviews r ON r.quote_id=q.id
        WHERE q.user_id=? AND q.expert_id=? AND q.status='done' AND q.client_done=1 AND q.expert_done=1
        AND r.id IS NULL ORDER BY q.id DESC LIMIT 1",[$uid,$id]) : null;
    $ans=all("SELECT a.id,a.question_id,a.body,q.title FROM answers a JOIN questions q ON q.id=a.question_id
        WHERE a.user_id=? AND a.status='visible' AND q.status='visible' AND q.group_id=0 ORDER BY a.id DESC LIMIT 5",[$id]);
    $gs=all('SELECT id,slug,title_ar,title_en,author_id,published FROM guides WHERE author_id=? AND published=1 ORDER BY id DESC LIMIT 10',[$id]);
    $stats=one("SELECT COUNT(*) AS answers,COUNT(CASE WHEN q.best_answer=a.id THEN 1 END) AS best
        FROM answers a JOIN questions q ON q.id=a.question_id
        WHERE a.user_id=? AND a.status='visible' AND q.status='visible' AND q.group_id=0",[$id]);
    $stats['guides']=(int)val('SELECT COUNT(*) FROM guides WHERE author_id=? AND published=1',[$id]);
    page($x['name'],view('expert',compact('x','uid','ratingDue','ans','gs','stats')),['back'=>'/experts']);
}

function h_static(string $which): void
{
    if ($which === 'about') {
        $title = L('عن بيدار', 'About Bidar');
        page($title, view('about', compact('title')));
        return;
    }
    $key = $which; // terms | privacy
    ob_start(); ?>
<article class="stack solo"><h1><?= e(t($key)) ?></h1>
<p class="notice"><?= e(t('legal_draft')) ?></p>
<div class="prose"><?= nl2p(t($key . '_body')) ?></div>
<?php if ($which==='privacy'): ?>
<section><h2><?= e(L('إجابات سريعة','Quick answers')) ?></h2>
<p><?= e(L('قد تظهر الردود العامة ضمن الإجابات السريعة. تبقى الاستشارات خاصة، ولا يُشارك سوى سؤال وجواب عامّين منفصلين بعد موافقة الخبير والعميل معاً.',
    'Quick answers can reuse public replies. A private consultation stays private unless the expert and client both agree to share a separate, general question and answer.')) ?></p></section>
<?= post_translation_notice() ?>
<?php endif; ?>
<?php if (cfg('contact_email')): ?><p class="small"><?= e(t('contact')) ?>: <span dir="ltr"><?= e(cfg('contact_email')) ?></span></p><?php endif; ?></article>
<?php page(t($key), ob_get_clean());
}

function h_manifest(): void
{
    header('Content-Type: application/manifest+json; charset=utf-8');
    header('Cache-Control: private, no-cache');
    $b = base_path();
    echo json_encode([
        'name' => 'بيدار · Bidar', 'short_name' => t('site_name'), 'lang' => lang(), 'dir' => dir_attr(),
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
    $u = [$b . '/', $b . '/questions', $b . '/market', $b . '/guides', $b . '/expert-advice', $b . '/experts', $b . '/crops', $b . '/library', $b . '/research', $b . '/groups', $b . '/events', $b . '/growers', $b . '/shops', $b . '/garden'];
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
    // The page asks for these exact addresses, so the offline page is always styled.
    $css = (int)filemtime(PUBLIC_DIR . '/assets/app.css'); $js = (int)filemtime(PUBLIC_DIR . '/assets/app.js');
    echo <<<JS
const B = $b, CACHE = 'bidar-$css-$js';
self.addEventListener('install', e => { e.waitUntil(caches.open(CACHE).then(c => c.addAll([B + '/offline', B + '/assets/app.css?v=$css', B + '/assets/app.js?v=$js', B + '/assets/fonts/almarai-regular.woff2', B + '/assets/fonts/almarai-bold.woff2', B + '/assets/fonts/almarai-extrabold.woff2', B + '/assets/img/logo-wide.svg'])).then(() => self.skipWaiting())); });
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

/** One offline response is cached for every language, even if the member switches later. */
function h_offline(): void
{
    $html = '<div class="stack solo">';
    foreach ([lang()=>site_languages()[lang()]] + site_languages() as $code=>$name) {
        $tag = $code === lang() ? 'h1' : 'h2';
        $title = $code === 'ar' ? 'لا يوجد اتصال' : tr_text('No connection', $code);
        $body = $code === 'ar' ? 'تحقق من الإنترنت ثم حاول مرة أخرى. ما كتبته في النماذج محفوظ على هذا الجهاز.'
            : tr_text('Check your internet and try again. Text you typed into forms is kept on this device.', $code);
        $html .= '<div class="empty" lang="'.e($code).'" dir="'.dir_attr($code).'"><'.$tag.'>'.e($title).'</'.$tag.'><p>'.e($body).'</p>'
            .'<a class="link" href="'.e(url('/')).'">'.e($code === 'ar' ? 'حاول مرة أخرى' : tr_text('Try again',$code)).'</a></div>';
    }
    page(t('offline_title'), $html.'</div>', ['noindex' => true, 'back' => false]);
}
