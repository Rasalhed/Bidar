<?php
declare(strict_types=1);

/* Unified search with Omani dialect and variety synonyms (#45). */

function synonym_groups(): array
{
    return [
        ['نخل', 'نخيل', 'نخلة', 'تمر', 'تمور', 'date', 'dates', 'palm', 'palms'],
        ['خلاص', 'khalas', 'khalass'], ['خنيزي', 'khunaizi', 'khanizi'], ['نغال', 'naghal', 'nighal'], ['مبسلي', 'mabsali', 'mebsali'], ['فرض', 'fardh', 'fard'],
        ['سوسة النخيل', 'سوسة', 'weevil', 'red palm weevil'], ['دوباس', 'dubas', 'دوباس النخيل'], ['عنكبوت', 'غبار', 'mite', 'date mite'],
        ['ليمون', 'ليم', 'حمض', 'lime', 'lemon', 'citrus'], ['مانجو', 'انبا', 'عمبا', 'مانجا', 'mango'], ['عنب', 'grape', 'grapes'], ['سدر', 'نبق', 'sidr', 'jujube'], ['موز', 'banana'], ['رمان', 'pomegranate'],
        ['عسل', 'نحل', 'honey', 'bee', 'bees'], ['ري', 'سقي', 'water', 'watering', 'irrigation'], ['تقليم', 'تشذيب', 'prune', 'pruning'], ['ملوحة', 'ملح', 'salinity', 'salt', 'saline'], ['سماد', 'تسميد', 'fertiliser', 'fertilizer', 'fert'],
    ];
}

function expand_terms(string $s): array
{
    $s = mb_strtolower(trim($s)); $out = [$s];
    foreach (synonym_groups() as $g) {
        foreach ($g as $w) if ($w !== '' && preg_match('~(?<![a-z])'.preg_quote(mb_strtolower($w),'~').'(?![a-z])~u',$s)) { foreach ($g as $x) $out[] = mb_strtolower($x); break; }
    }
    return array_slice(array_values(array_unique(array_filter($out, fn($x) => $x !== ''))), 0, 12);
}

function like_any(array $cols, array $terms, array &$args): string
{
    $parts = [];
    foreach ($terms as $t) {
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($t, 0, 60)) . '%';
        foreach ($cols as $c) { $parts[] = "$c LIKE ? ESCAPE '!'"; $args[] = $like; }
    }
    return '(' . implode(' OR ', $parts) . ')';
}

function h_search(): void
{
    $s = mb_substr(trim(qs('s')), 0, 80); $res = [];
    if (mb_strlen($s) >= 2) {
        $terms = expand_terms($s);
        $a = []; $res['q'] = all("SELECT id,title FROM questions WHERE status = 'visible' AND group_id = 0 AND " . like_any(['title', 'body'], $terms, $a) . ' ORDER BY last_activity DESC LIMIT 8', $a);
        $a = []; $res['g'] = all('SELECT slug,title_ar,title_en,topic FROM guides WHERE published = 1 AND ' . like_any(['title_ar', 'title_en', 'body_ar', 'body_en'], $terms, $a) . ' LIMIT 8', $a);
        $a = []; $res['l'] = all("SELECT id,title FROM listings WHERE status = 'active' AND category <> 'chem' AND " . like_any(['title', 'description'], $terms, $a) . ' ORDER BY id DESC LIMIT 8', $a);
        $a = []; $res['x'] = all("SELECT id,name,expert_title FROM users WHERE expert_level <> '' AND banned = 0 AND " . like_any(['name', 'expert_title', 'expert_specialties'], $terms, $a) . ' LIMIT 6', $a);
        $a = []; $res['b'] = all('SELECT slug,name_ar,name_en FROM library WHERE published = 1 AND ' . like_any(['name_ar', 'name_en', 'symptoms_ar', 'symptoms_en'], $terms, $a) . ' LIMIT 8', $a);
        $res['c'] = [];
        foreach (page_crops() as $k => $n) foreach ($terms as $t) if (mb_stripos($n[0], $t) !== false || mb_stripos($n[1], $t) !== false) { $res['c'][$k] = $n; break; }
    }
    $total = 0; foreach ($res as $r) $total += count($r);
    ob_start(); ?>
<h1><?= e(t('search')) ?></h1>
<form class="filters" method="get" action="<?= e(url('/search')) ?>"><input name="s" value="<?= e($s) ?>" placeholder="<?= e(L('ابحث: خلاص، سوسة النخيل، ري الليمون…', 'Search: khalas, red palm weevil, watering lime…')) ?>" autofocus><button class="btn small"><?= e(t('search')) ?></button></form>
<?php if ($s !== '' && !$total): ?><div class="card center"><p><?= e(L('لا نتائج. جرّب كلمة أخرى أو اسأل المجتمع.', 'No results. Try another word or ask the community.')) ?></p><a class="btn" href="<?= e(url('/ask')) ?>"><?= e(t('ask_new')) ?></a></div><?php endif; ?>
<?php $sec = function (string $title, array $items) { if (!$items) return; echo '<h2>' . e($title) . '</h2><ul class="rows card">'; foreach ($items as [$u, $l]) echo '<li><a href="' . e(url($u)) . '">' . e($l) . '</a></li>'; echo '</ul>'; };
    $sec(L('المحاصيل', 'Crops'), array_map(fn($k, $n) => ['/crops/' . $k, $n[lang() === 'ar' ? 0 : 1]], array_keys($res['c'] ?? []), $res['c'] ?? []));
    $sec(L('المكتبة', 'Library'), array_map(fn($r) => ['/library/' . $r['slug'], L($r['name_ar'], $r['name_en'])], $res['b'] ?? []));
    $sec(L('الأسئلة', 'Questions'), array_map(fn($r) => ['/questions/' . $r['id'], $r['title']], $res['q'] ?? []));
    $sec(L('الأدلة', 'Guides'), array_map(fn($r) => ['/guides/' . $r['slug'], guide_title($r)], $res['g'] ?? []));
    $sec(L('السوق', 'Market'), array_map(fn($r) => ['/market/' . $r['id'], $r['title']], $res['l'] ?? []));
    $sec(L('الخبراء', 'Experts'), array_map(fn($r) => ['/expert/' . $r['id'], $r['name'] . ($r['expert_title'] ? ' · ' . $r['expert_title'] : '')], $res['x'] ?? []));
?>
<?php page(t('search'), ob_get_clean(), ['noindex' => true]);
}
