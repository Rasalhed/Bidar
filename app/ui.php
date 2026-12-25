<?php
declare(strict_types=1);

/* Shared interface components. Styles: public/assets/app.css. Use these instead of writing markup again. */

/** Arabic and English plurals. $ar = [one, two, few (3-10), many (11+)], $en = [one, other]; %d is the number. */
function plural(int $n, array $ar, array $en): string
{
    if (lang() !== 'ar') return sprintf(tr_text($n === 1 ? $en[0] : $en[1]), $n);
    $m = $n % 100;
    $form = $n === 1 ? $ar[0] : ($n === 2 ? $ar[1] : ($m >= 3 && $m <= 10 ? $ar[2] : $ar[3]));
    return sprintf($form, $n);
}
function answers_text(int $n): string
{
    return $n === 0 ? L('لا إجابات بعد', 'No answers yet') : plural($n, ['إجابة واحدة', 'إجابتان', '%d إجابات', '%d إجابة'], ['%d answer', '%d answers']);
}
function members_text(int $n): string { return $n === 0 ? L('لا أعضاء بعد', 'No members yet') : plural($n, ['عضو واحد', 'عضوان', '%d أعضاء', '%d عضواً'], ['%d member', '%d members']); }
function plants_text(int $n): string { return $n === 0 ? L('العدد غير محدد', 'Quantity not set') : plural($n, ['نبتة واحدة', 'نبتتان', '%d نباتات', '%d نبتة'], ['%d plant', '%d plants']); }

function initial(string $name): string
{
    $n = trim(preg_replace('/^(م\.|د\.|Dr\.?|Eng\.?)\s*/u', '', trim($name)) ?? '');
    return $n === '' ? '?' : mb_strtoupper(mb_substr($n, 0, 1));
}
require_once __DIR__ . '/first_name.php';

/** Where a piece of advice comes from. One label, one icon and one colour each, everywhere. */
function trust(string $kind, string $extra = ''): string
{
    $m = [
        'ai' => ['spark', L('اقتراح الذكاء الاصطناعي', 'AI suggestion')],
        'member' => ['user', L('عضو', 'Member')],
        'editorial' => ['note', L('راجعه فريق بيدار','Reviewed by Bidar')],
        'draft' => ['note', L('دليل مسودة', 'Draft guide')],
        'expert' => ['shield', L('راجعه خبير', 'Expert reviewed')],
    ][$kind];
    return '<span class="trust ' . $kind . '">' . icon($m[0]) . e($m[1] . ($extra !== '' ? ' · ' . $extra : '')) . '</span>';
}

/** Section heading with an optional link on the far side. */
function sh(string $title, string $href = '', string $label = ''): string
{
    return '<div class="sh"><h2>' . e($title) . '</h2>' . ($href !== '' ? '<a href="' . e(url($href)) . '">' . e($label !== '' ? $label : L('الكل', 'All')) . '</a>' : '') . '</div>';
}

/** Nothing here yet: says why and offers the one useful next step. */
function empty_state(string $text, string $href = '', string $label = '', string $art = ''): string
{
    return '<div class="empty">' . ($art !== '' ? botanical($art) : '') . '<p>' . e($text) . '</p>' . ($href !== '' ? '<a class="btn" href="' . e(url($href)) . '">' . e($label) . '</a>' : '') . '</div>';
}

function no_photo(): string { return '<span class="nophoto">' . icon('image') . e(L('لا توجد صورة', 'No photo')) . '</span>'; }

function first_photo(string $type, int $id): ?string
{
    $p = one('SELECT path FROM photos WHERE owner_type = ? AND owner_id = ? ORDER BY id LIMIT 1', [$type, $id]);
    return $p ? photo_url($p['path']) : null;
}

/** Use the same crop image as the guide in every plant picker and list. */
function crop_art(string $crop): string { return botanical($crop) ?: icon('leaf'); }

/** One question in a list. */
function q_row(array $r): string
{
    $id = (int)$r['id']; $n = (int)$r['answers_count'];
    $thumb = first_photo('q', $id);
    $expert = (int)val("SELECT COUNT(*) FROM answers a JOIN users u ON u.id = a.user_id WHERE a.question_id = ? AND a.status = 'visible' AND " . approved_expert_sql(), [$id]) > 0;
    $meta = array_filter([$r['crop'] ? crop_name((string)$r['crop']) : '', $r['wilayat'] ? wilayat_name((string)$r['wilayat']) : '', ago((int)$r['created_at'])]);
    return '<a class="qrow" href="' . e(url('/questions/' . $id)) . '"><div class="grow"><h3 dir="auto">' . post_text('q.title',$id,$r['title']) . '</h3><div class="meta">'
        . ($expert ? '<span class="trust expert">' . icon('shield') . e(L('أجاب خبير', 'Expert answered')) . '</span>' : '')
        . '<span>' . e($n ? answers_text($n) : L('بانتظار إجابة', 'Waiting for an answer')) . '</span><span>' . e(implode(' · ', $meta)) . '</span></div></div>'
        . ($thumb ? '<img src="' . e($thumb) . '" alt="" width="76" height="76" loading="lazy">' : '') . '</a>';
}

/** Hidden and pending items also appear in private order and seller screens. */
function listing_title_html(int $id, string $title, string $status): string
{
    return in_array($status,['active','sold'],true) ? post_text('listing.title',$id,$title) : e($title);
}

/** One listing in the market grid. */
function product_card(array $r): string
{
    $thumb = first_photo('l', (int)$r['id']);
    return '<a class="pcard" href="' . e(url('/market/' . $r['id'])) . '">' . ($thumb ? '<img src="' . e($thumb) . '" alt="" loading="lazy">' : no_photo())
        . '<div class="pb"><h3 dir="auto">' . post_text('listing.title',(int)$r['id'],$r['title']) . '</h3><span class="price">' . price_text($r) . '</span>'
        . ($r['wilayat'] ? '<span class="muted small">' . e(market_area_label($r,true)) . '</span>' : '')
        . (!empty($r['trusted']) ? '<span class="badge ok">' . e(L('بائع موثّق', 'Verified seller')) . '</span>' : '') . '</div></a>';
}

/** Listing as a row inside another page. */
function mini_listing(array $r): string
{
    $thumb = first_photo('l', (int)$r['id']);
    return '<a href="' . e(url('/market/' . $r['id'])) . '"><span class="ico">' . ($thumb ? '<img src="' . e($thumb) . '" alt="" loading="lazy">' : icon('store')) . '</span><span class="grow" dir="auto">' . post_text('listing.title',(int)$r['id'],$r['title']) . '</span><span class="price">' . price_text($r) . '</span></a>';
}

function expert_row(array $x): string
{
    return '<a href="' . e(url('/expert/' . $x['id'])) . '"><span class="av g">' . e(initial((string)$x['name'])) . '</span><span class="grow"><b>' . e($x['name']) . '</b><span class="sub">' . user_badge($x) . ' ' . post_text('expert.expert_title',(int)$x['id'],(string)($x['expert_title'] ?? '')) . '</span>'
        . (!empty($x['expert_specialties']) ? '<span class="sub">' . post_text('expert.expert_specialties',(int)$x['id'],$x['expert_specialties']) . '</span>' : '') . '</span><span class="end">' . icon('chev') . '</span></a>';
}

/** Community sections. */
function community_top(string $tab): string
{
    $h = '<div class="pagehead"><h1>' . e(L('المجتمع', 'Community')) . '</h1><a class="btn" href="' . e(url('/ask')) . '">' . icon('plus') . e(L('اسأل سؤالاً', 'Ask a question')) . '</a></div>';
    return $h . community_sections($tab);
}

function community_sections(string $tab): string
{
    $tabs = ['questions' => ['/questions', L('الأسئلة', 'Questions')], 'groups' => ['/groups', L('المجموعات', 'Groups')], 'growers' => ['/growers', grower_title()], 'experts' => ['/experts', L('الخبراء', 'Experts')],
        'events' => ['/events', L('الفعاليات', 'Events')]];
    $h = '<nav class="seg" data-community-sections aria-label="' . e(L('أقسام المجتمع', 'Community sections')) . '">';
    foreach ($tabs as $k => [$href, $label]) $h .= '<a href="' . e(url($href)) . '"' . ($k === $tab ? ' class="on" aria-current="page"' : '') . '>' . e($label) . '</a>';
    return $h . '</nav>';
}

/** The line under a crop's name. */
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

// Without JavaScript all choices remain available and the control stays hidden.
function crop_more(): string
{
    return '<div class="crop-next" hidden><button type="button" class="btn ghost small">'
        . e(L('عرض المزيد', 'Show more')) . '</button></div>';
}

/** Crop chooser with drawings. $type radio or checkbox. Nothing is selected unless $sel says so. */
function crop_picker(string $name, array $keys, array $sel, string $legend, string $type = 'radio', bool $required = false): string
{
    $h = '<fieldset class="croppick"' . ($type === 'radio' && $required ? ' data-required' : '') . '><legend>' . e($legend) . '</legend>';
    foreach ($keys as $k) {
        if (!isset(crops()[$k])) continue;
        $h .= '<label><input type="' . $type . '" name="' . e($name) . '" value="' . e($k) . '"' . (in_array($k, $sel, true) ? ' checked' : '') . ($required && $type === 'radio' ? ' required' : '') . '><span class="tile">' . crop_art($k) . e(crop_name($k)) . '</span></label>';
    }
    return $h . crop_more() . '</fieldset>';
}

/** Messages at the top of a form, linked to the field when $err has a field name as its key. */
function errs(array $err): string
{
    if (!$err) return '';
    $h = '';
    foreach (array_unique($err) as $k => $x) $h .= '<li>' . (is_string($k) ? '<a href="#f-' . e($k) . '">' . e($x) . '</a>' : e($x)) . '</li>';
    return '<div class="flash err" role="alert" tabindex="-1" data-errors><ul>' . $h . '</ul></div>';
}
/** Attributes for a field: id, plus the error state when this field failed. */
function fattr(string $k, array $err): string
{
    return ' id="f-' . e($k) . '"' . (isset($err[$k]) ? ' aria-invalid="true" aria-describedby="e-' . e($k) . '"' : '');
}
function ferr(string $k, array $err): string { return isset($err[$k]) ? '<span class="ferr" id="e-' . e($k) . '">' . e($err[$k]) . '</span>' : ''; }

/**
 * Photo picker: take or choose, see each photo large, remove, and keep them if the form comes back with an error.
 * $form is the draft name used by collect_photos().
 */
function photo_picker(string $form, int $max, bool $hint = true): string
{
    $kept = draft_photos($form);
    $accept = 'image/jpeg,image/png,image/webp';
    $h = '<div class="photos-pick" data-photos data-max="' . $max . '"><div class="shots' . (count($kept) === 1 ? ' one' : '') . '">';
    foreach ($kept as $p) $h .= '<figure class="shot" data-kept><img src="' . e(photo_url($p)) . '" alt="' . e(L('الصورة المختارة', 'Chosen photo')) . '"><label><input type="checkbox" name="keep[]" value="' . e($p) . '" checked>' . e(L('إبقاء', 'Keep')) . '</label></figure>';
    return $h . '</div><div class="pickrow"><label class="btn ghost">' . icon('cam') . '<span>' . e(L('التقط صورة', 'Take a photo')) . '</span><input type="file" name="photos[]" accept="' . $accept . '" capture="environment"></label>'
        . '<label class="btn ghost">' . icon('image') . '<span>' . e($max > 1 ? L('اختر صوراً', 'Choose photos') : L('اختر صورة', 'Choose a photo')) . '</span><input type="file" name="photos[]" accept="' . $accept . '"' . ($max > 1 ? ' multiple' : '') . '></label></div>'
        . '<p class="hint" data-photo-status role="status">' . ($hint ? e(sprintf(t('photos_hint'), $max)) : '') . '</p></div>';
}
