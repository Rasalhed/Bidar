<?php
declare(strict_types=1);

/* Small building blocks for the agreed interface (prototype, Oct 2026). Styles are in public/assets/ui.css. */

function initial(string $name): string
{
    $n = trim(preg_replace('/^(م\.|د\.|Dr\.?|Eng\.?)\s*/u', '', trim($name)) ?? '');
    return $n === '' ? '?' : mb_strtoupper(mb_substr($n, 0, 1));
}

function first_name(string $name): string
{
    $p = preg_split('/\s+/u', trim($name)) ?: [''];
    return $p[0];
}

/** Section heading with an optional "all" link on the far side. */
function sh(string $title, string $href = '', string $label = ''): string
{
    return '<div class="sh"><h2>' . e($title) . '</h2>' . ($href !== '' ? '<a href="' . e(url($href)) . '">' . e($label !== '' ? $label : L('الكل', 'All')) . '</a>' : '') . '</div>';
}

/** One question as a white row: title, then "expert answered · n replies" or the place and time. */
function q_row(array $r): string
{
    $id = (int)$r['id'];
    $thumb = one("SELECT path FROM photos WHERE owner_type = 'q' AND owner_id = ? ORDER BY id LIMIT 1", [$id]);
    $expert = (int)val("SELECT COUNT(*) FROM answers a JOIN users u ON u.id = a.user_id WHERE a.question_id = ? AND a.status = 'visible' AND u.expert_level <> ''", [$id]) > 0;
    $n = (int)$r['answers_count'];
    $meta = ($r['crop'] ? crop_name((string)$r['crop']) . ' · ' : '') . ($r['wilayat'] ? wilayat_name((string)$r['wilayat']) . ' · ' : '') . ago((int)$r['created_at']);
    $line = $expert ? '<span class="ok">' . e(L('رد خبير موثّق', 'Verified expert replied') . ' · ' . sprintf(t('n_answers'), $n)) . '</span>'
        : '<span class="meta">' . e($n ? sprintf(t('n_answers'), $n) : L('بانتظار إجابة', 'Waiting for an answer')) . ' · ' . e($meta) . '</span>';
    $body = '<strong>' . e($r['title']) . '</strong>' . $line;
    if ($thumb) return '<a class="qrow withimg" href="' . e(url('/questions/' . $id)) . '"><img src="' . e(photo_url($thumb['path'])) . '" alt="" loading="lazy"><div>' . $body . '</div></a>';
    return '<a class="qrow" href="' . e(url('/questions/' . $id)) . '">' . $body . '</a>';
}

/** Product card for the Marketplace grid. */
function product_card(array $r): string
{
    $thumb = one("SELECT path FROM photos WHERE owner_type = 'l' AND owner_id = ? ORDER BY id LIMIT 1", [$r['id']]);
    $art = $thumb ? '<img src="' . e(photo_url($thumb['path'])) . '" alt="" loading="lazy">' : (listing_art($r) ?: icon('store'));
    return '<a class="pcard" href="' . e(url('/market/' . $r['id'])) . '">' . (!empty($r['trusted']) ? '<span class="vbadge">' . e(L('بائع موثّق', 'Verified seller')) . '</span>' : '')
        . '<div class="ph">' . $art . '</div><div class="pb"><span class="pt">' . e($r['title']) . '</span><span class="pp">' . price_text($r) . '</span>'
        . ($r['wilayat'] ? '<span class="pm">' . e(wilayat_name((string)$r['wilayat'])) . '</span>' : '') . '</div></a>';
}

/** Small listing row (crop page, Heal your plant). */
function mini_listing(array $r): string
{
    $thumb = one("SELECT path FROM photos WHERE owner_type = 'l' AND owner_id = ? ORDER BY id LIMIT 1", [$r['id']]);
    $art = $thumb ? '<img src="' . e(photo_url($thumb['path'])) . '" alt="" loading="lazy">' : listing_art($r);
    return '<a class="mini" href="' . e(url('/market/' . $r['id'])) . '"><span class="ph">' . $art . '</span><span class="grow">' . e($r['title']) . '</span><span class="pp">' . price_text($r) . '</span></a>';
}

/** A drawing for a listing without photos: the crop named in its title, else nothing. */
function listing_art(array $r): string
{
    $t = mb_strtolower((string)$r['title']);
    foreach (page_crops() as $slug => $c) {
        if (mb_stripos($t, mb_strtolower($c[0])) !== false || mb_stripos($t, mb_strtolower($c[1])) !== false) return botanical($slug);
    }
    return '';
}

/** Expert chip: avatar initial, name and level. */
function expert_chip(array $x, int $i = 0): string
{
    return '<a href="' . e(url('/expert/' . $x['id'])) . '"><span class="av ' . ($i % 2 ? 't' : 'g') . '">' . e(initial((string)$x['name'])) . '</span><span><b>' . e($x['name']) . '</b><small>' . e(expert_level_name((string)$x['expert_level'])) . '</small></span></a>';
}

/** Community screens share one header, the three tabs of the prototype and the "new question" button. */
function community_top(string $tab): string
{
    $tabs = ['groups' => ['/groups', L('المجموعات', 'Groups')], 'questions' => ['/questions', L('الأسئلة', 'Questions')], 'experts' => ['/experts', L('الخبراء', 'Experts')]];
    $h = '<h1 class="deskonly">' . e(L('المجتمع', 'Community')) . '</h1><nav class="seg" aria-label="' . e(L('أقسام المجتمع', 'Community sections')) . '">';
    foreach ($tabs as $k => [$href, $label]) $h .= '<a href="' . e(url($href)) . '"' . ($k === $tab ? ' class="on" aria-current="page"' : '') . '>' . e($label) . '</a>';
    return $h . '</nav>';
}

function community_head(): array
{
    return ['tab' => true, 'title' => L('المجتمع', 'Community'), 'action' => '<a class="round" href="' . e(url('/search')) . '" aria-label="' . e(t('search')) . '">' . icon('search') . '</a>'];
}

function fab_ask(string $q = ''): string
{
    return '<a class="fab" href="' . e(url('/ask' . $q)) . '">' . icon('plus') . e(L('سؤال جديد', 'New question')) . '</a>';
}

/** The line under a crop's name on its page. */
function crop_subtitle(string $slug): string
{
    $v = [
        'date' => ['خلاص · خنيزي · نغال · مبسلي · فرض', 'Khalas · Khunaizi · Naghal · Mabsali · Fardh'],
        'lemon' => ['الليمون العماني والحمضيات', 'Omani lime and citrus'],
        'sidr' => ['السدر والتطعيم', 'Sidr and grafting'],
        'bee' => ['تربية النحل وعسل السدر', 'Beekeeping and sidr honey'],
    ];
    return isset($v[$slug]) ? L($v[$slug][0], $v[$slug][1]) : L('دليلك للعناية بالمحصول', 'Your crop care guide');
}
