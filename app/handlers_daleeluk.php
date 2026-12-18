<?php
declare(strict_types=1);

/* Daleeluk (دليلك): crop pages, disease and pest library, care programme, soil and water explainer, My crops. */

function month_name(int $m): string
{
    $ar = ['', 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    $en = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    return (lang() === 'ar' ? $ar : $en)[max(1, min(12, $m))];
}
function sec_names(): array
{
    return ['planting' => L('الزراعة', 'Planting'), 'watering' => L('الري', 'Watering'), 'pruning' => L('التقليم والتلقيح', 'Pruning & pollination'), 'feeding' => L('التسميد', 'Feeding')];
}
function pick(array $row, string $base): string
{
    $a = $base . '_' . (lang() === 'ar' ? 'ar' : 'en'); $b = $base . '_' . (lang() === 'ar' ? 'en' : 'ar');
    return (string)(($row[$a] ?? '') !== '' ? $row[$a] : ($row[$b] ?? ''));
}
function draft_notice(bool $reviewed): string
{
    return $reviewed ? '<p class="badge ok">' . e(L('راجعه خبير موثق', 'Reviewed by a verified expert')) . '</p>'
        : '<div class="notice">' . e(L('مسودة عامة بانتظار مراجعة خبير موثق. لا تعتمد عليها وحدها، واسأل خبيراً قبل أي علاج أو تسميد. لا تتضمن المنصة جرعات للمبيدات.', 'General draft awaiting review by a verified expert. Do not rely on it alone: ask an expert before any treatment or feeding. Bidar never gives pesticide doses.')) . '</div>';
}

/** A row of crop icons that filters tips, library, questions and listings (spec #38). */
function crop_row(string $base, string $sel = ''): string
{
    $u = current_user();
    $list = $u ? array_column(all('SELECT crop FROM my_crops WHERE user_id = ?', [$u['id']]), 'crop') : [];
    if (!$list) $list = array_slice(array_keys(page_crops()), 0, 6);
    $h = '<div class="chips tabs">';
    foreach ($list as $c) if (isset(crops()[$c])) $h .= '<a class="chipopt ' . ($sel === $c ? 'on' : '') . '" href="' . e(url($base . (str_contains($base, '?') ? '&' : '?') . 'crop=' . $c)) . '"><span>' . e(crop_name($c)) . '</span></a>';
    return $h . '</div>';
}

function h_crops(): void
{
    ob_start();
    echo '<h1>' . e(L('صفحات المحاصيل', 'Crop pages')) . '</h1><p class="muted">' . e(L('اختر محصولك لترى مهام هذا الشهر والآفات الشائعة وأسئلة المجتمع.', 'Pick your crop to see this month\'s tasks, common pests and community questions.')) . '</p>';
    crop_tiles(array_keys(page_crops()),true);
    page(L('صفحات المحاصيل', 'Crop pages'), ob_get_clean());
}

function tasks_for(string $crop, int $month): array
{
    $out = [];
    foreach (care_rules()[$crop] ?? [] as [$type, $months, $ar, $en]) if (in_array($month, $months, true)) $out[] = [$type, lang() === 'ar' ? $ar : $en];
    return $out;
}
function task_label(string $type): string
{
    return ['water' => L('الري', 'Water'), 'prune' => L('تقليم', 'Prune'), 'feed' => L('تسميد', 'Feed'), 'protect' => L('وقاية', 'Protect'), 'other' => L('أخرى', 'Other')][$type] ?? '';
}

/** One crop's home page (spec #41). */
function h_crop(string $slug): void
{
    if (!isset(page_crops()[$slug])) { not_found(); return; }
    $u = current_user(); $m = (int)date('n');
    $secs = []; foreach (all('SELECT * FROM crop_sections WHERE crop = ?', [$slug]) as $r) $secs[$r['section']] = $r;
    $reviewed = $secs && min(array_map(fn($r) => (int)$r['reviewed_by'], $secs)) > 0;
    $wil = $u['wilayat'] ?? '';
    $alerts = function_exists('alerts_for') ? alerts_for($wil) : [];
    $lib = all("SELECT slug,name_ar,name_en,kind FROM library WHERE published = 1 AND (crop = ? OR crop = '') ORDER BY (crop = '') , id LIMIT 8", [$slug]);
    $qs = all("SELECT * FROM questions WHERE crop = ? AND group_id=0 AND status = 'visible' ORDER BY last_activity DESC LIMIT 4", [$slug]);
    $name = crop_name($slug);
    $ex = all("SELECT id,name,expert_level,expert_title FROM users WHERE expert_level <> '' AND banned = 0 ORDER BY (wilayat = ?) DESC, id LIMIT 3", [$wil]);
    $ls = all("SELECT * FROM listings WHERE status = 'active' AND (title LIKE ? OR title LIKE ?) ORDER BY id DESC LIMIT 4", ['%' . crops()[$slug][0] . '%', '%' . crops()[$slug][1] . '%']);
    $grp = one('SELECT slug,name_ar,name_en FROM groups_ WHERE crop = ? AND status = ? LIMIT 1', [$slug, 'active']);
    $mine = $u ? (bool)val('SELECT COUNT(*) FROM my_crops WHERE user_id = ? AND crop = ?', [$u['id'], $slug]) : false;
    ob_start(); ?>
<div class="head crop-heading"><h1><?= botanical($slug) ?><?= e($name) ?></h1>
<?php if ($u): ?><form method="post" action="<?= e(url('/my-crops')) ?>"><?= csrf_field() ?><input type="hidden" name="toggle" value="<?= e($slug) ?>"><input type="hidden" name="back" value="/crops/<?= e($slug) ?>"><button class="btn small <?= $mine ? '' : 'ghost' ?>" type="submit"><?= e($mine ? L('✓ في محاصيلي', '✓ In my crops') : L('+ أضف إلى محاصيلي', '+ Add to my crops')) ?></button></form><?php endif; ?></div>
<?= draft_notice($reviewed) ?>
<?php foreach ($alerts as $a): ?><div class="notice"><strong><?= e(pick($a, 'title')) ?></strong> <?= e(clip(pick($a, 'body'), 160)) ?></div><?php endforeach; ?>
<div class="cta" style="margin:10px 0"><a class="btn" href="<?= e(url('/heal?crop=' . $slug)) ?>"><?= e(L('عالج نبتتك', 'Heal your plant')) ?></a><a class="btn ghost" href="<?= e(url('/soil?crop=' . $slug)) ?>"><?= e(L('اشرح تحليل التربة', 'Explain my soil test')) ?></a><a class="btn ghost" href="<?= e(url('/ask?crop=' . $slug)) ?>"><?= e(L('اسأل المجتمع', 'Ask the community')) ?></a><?php if ($grp): ?><a class="btn ghost" href="<?= e(url('/groups/' . $grp['slug'])) ?>"><?= e(L($grp['name_ar'], $grp['name_en'])) ?></a><?php endif; ?></div>
<section class="card"><h2><?= e(sprintf(L('مهام شهر %s', 'This month: %s'), month_name($m))) ?></h2>
<?php $tk = tasks_for($slug, $m); if (!$tk): ?><p class="muted"><?= e(L('لا مهام خاصة هذا الشهر.', 'No special tasks this month.')) ?></p><?php else: ?><ul class="rows"><?php foreach ($tk as [$ty, $tx]): ?><li><span class="badge sand"><?= e(task_label($ty)) ?></span> <?= e($tx) ?></li><?php endforeach; ?></ul><?php endif; ?>
<p class="small"><a href="<?= e(url('/care?crop=' . $slug)) ?>"><?= e(L('تقويم العناية السنوي', 'Yearly care calendar')) ?> ›</a></p></section>
<?php foreach (sec_names() as $k => $title): if (empty($secs[$k])) continue; ?><details class="card"><summary><?= e($title) ?></summary><div class="prose"><?= nl2p(pick($secs[$k], 'body')) ?></div></details><?php endforeach; ?>
<section><h2><?= e(L('الآفات والأمراض الشائعة', 'Common pests and diseases')) ?></h2>
<?php if (!$lib): ?><p class="muted"><?= e(L('لا مواد بعد.', 'Nothing yet.')) ?></p><?php endif; ?>
<ul class="rows card"><?php foreach ($lib as $r): ?><li><a href="<?= e(url('/library/' . $r['slug'])) ?>"><?= e(L($r['name_ar'], $r['name_en'])) ?></a> <span class="badge sand"><?= e(kind_label($r['kind'])) ?></span></li><?php endforeach; ?></ul></section>
<section><div class="head"><h2><?= e(L('أسئلة المجتمع', 'Community questions')) ?></h2><a href="<?= e(url('/questions?crop=' . $slug)) ?>"><?= e(t('see_all')) ?></a></div>
<div class="list"><?php foreach ($qs as $r) echo question_card($r); ?></div><?php if (!$qs): ?><div class="card center"><p><?= e(t('no_questions')) ?></p></div><?php endif; ?></section>
<?php if ($ex): ?><section><h2><?= e(L('خبراء قريبون', 'Nearby experts')) ?></h2><div class="list"><?php foreach ($ex as $x): ?><a class="qcard" href="<?= e(url('/expert/' . $x['id'])) ?>"><div><strong><?= e($x['name']) ?></strong> <span class="badge ok"><?= e(expert_level_name($x['expert_level'])) ?></span><div class="muted small"><?= e($x['expert_title']) ?></div></div></a><?php endforeach; ?></div></section><?php endif; ?>
<?php if ($ls): ?><section><h2><?= e(L('إعلانات لهذا المحصول', 'Listings for this crop')) ?></h2><div class="lgrid"><?php foreach ($ls as $r) echo listing_card($r); ?></div></section><?php endif; ?>
<?php if ($grp): ?><section class="card crop-group"><h2><?= e(L('مجموعة المزارعين لهذا المحصول', "This crop's growers' group")) ?></h2><p><?= e(L('تواصل مع مزارعين يزرعون المحصول نفسه، واطرح أسئلتك وشارك تجربتك.', 'Meet growers of the same crop, ask questions and share your experience.')) ?></p><a class="btn" href="<?= e(url('/groups/' . $grp['slug'])) ?>"><?= e(L($grp['name_ar'], $grp['name_en'])) ?> ›</a></section><?php endif; ?>
<?php page($name, ob_get_clean()); }

function kind_label(string $k): string { return ['pest' => L('آفة', 'Pest'), 'disease' => L('مرض', 'Disease'), 'disorder' => L('اضطراب', 'Disorder')][$k] ?? $k; }

function h_library(): void
{
    $crop = qs('crop'); $s = qs('s'); $kind = qs('kind');
    $where = ['published = 1']; $args = [];
    if (isset(crops()[$crop])) { $where[] = "(crop = ? OR crop = '')"; $args[] = $crop; }
    if (isset(['pest' => 1, 'disease' => 1, 'disorder' => 1][$kind])) { $where[] = 'kind = ?'; $args[] = $kind; }
    if ($s !== '') { $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($s, 0, 60)) . '%'; $where[] = "(name_ar LIKE ? ESCAPE '!' OR name_en LIKE ? ESCAPE '!' OR symptoms_ar LIKE ? ESCAPE '!' OR symptoms_en LIKE ? ESCAPE '!')"; array_push($args, $like, $like, $like, $like); }
    $rows = all('SELECT * FROM library WHERE ' . implode(' AND ', $where) . ' ORDER BY name_en LIMIT 100', $args);
    ob_start(); ?>
<h1><?= e(L('مكتبة الأمراض والآفات', 'Disease & pest library')) ?></h1>
<form class="filters" method="get"><input name="s" value="<?= e($s) ?>" placeholder="<?= e(t('search')) ?>"><select name="crop"><option value=""><?= e(t('all_crops')) ?></option><?= opts(page_crops(), $crop) ?></select>
<select name="kind"><option value=""><?= e(t('all')) ?></option><?php foreach (['pest' => L('آفات', 'Pests'), 'disease' => L('أمراض', 'Diseases'), 'disorder' => L('اضطرابات', 'Disorders')] as $k => $n): ?><option value="<?= $k ?>" <?= $kind === $k ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select>
<button class="btn small" type="submit"><?= e(t('filter')) ?></button></form>
<?php if (!$rows): ?><div class="card center"><p><?= e(L('لا نتائج.', 'No results.')) ?></p></div><?php endif; ?>
<div class="list"><?php foreach ($rows as $r): $ph = photos_of('LB', (int)$r['id']); ?><a class="qcard" href="<?= e(url('/library/' . $r['slug'])) ?>"><?php if ($ph): ?><img src="<?= e(photo_url($ph[0]['path'])) ?>" alt=""><?php else: echo botanical($r['crop']); endif; ?><div><strong><?= e(L($r['name_ar'], $r['name_en'])) ?></strong> <span class="badge sand"><?= e(kind_label($r['kind'])) ?></span><div class="muted small"><?= e($r['crop'] !== '' ? crop_name($r['crop']) : L('عدة محاصيل', 'Several crops')) ?></div></div></a><?php endforeach; ?></div>
<p class="notice"><?= e(L('مواد عامة للتعريف بالمشكلة فقط. لا جرعات للمبيدات في بيدار.', 'General information to help you recognise a problem. Bidar never gives pesticide doses.')) ?></p>
<?php page(L('مكتبة الأمراض والآفات', 'Disease & pest library'), ob_get_clean());
}

function h_library_item(string $slug): void
{
    $r = one('SELECT * FROM library WHERE slug = ? AND published = 1', [$slug]);
    if (!$r) { not_found(); return; }
    $u = current_user();
    $ph = gallery('LB', (int)$r['id']);
    $shops = (int)val("SELECT COUNT(*) FROM users WHERE seller_verified = 1 AND banned = 0");
    ob_start(); ?>
<p><a href="<?= e(url('/library')) ?>">‹ <?= e(L('المكتبة', 'Library')) ?></a></p>
<article class="card"><span class="badge sand"><?= e(kind_label($r['kind'])) ?></span> <?php if ($r['crop'] !== ''): ?><a class="badge ok" href="<?= e(url('/crops/' . $r['crop'])) ?>"><?= e(crop_name($r['crop'])) ?></a><?php endif; ?>
<h1><?= e(L($r['name_ar'], $r['name_en'])) ?></h1><?= draft_notice((int)$r['reviewed_by'] > 0) ?><?= $ph ?>
<?php foreach (['symptoms' => L('الأعراض', 'Symptoms'), 'causes' => L('الأسباب', 'Causes'), 'prevention' => L('الوقاية', 'Prevention'), 'treatment' => L('العلاج (الطبيعي والحيوي أولاً)', 'Treatment (natural and biological first)')] as $k => $title): if (pick($r, $k) === '') continue; ?>
<h2><?= e($title) ?></h2><div class="prose"><?= nl2p(pick($r, $k)) ?></div><?php endforeach; ?>
<div class="notice"><?= e(t('chem_notice')) ?></div>
<div class="cta" style="margin-top:12px"><a class="btn" href="<?= e(url('/heal?crop=' . $r['crop'])) ?>"><?= e(L('عالج نبتتك', 'Heal your plant')) ?></a><a class="btn ghost" href="<?= e(url('/heal/shops')) ?>"><?= e(L('اسأل محلاً مرخصاً', 'Ask a licensed shop')) ?></a><a class="btn ghost" href="<?= e(url('/ask?crop=' . $r['crop'])) ?>"><?= e(L('اسأل المجتمع', 'Ask the community')) ?></a></div></article>
<?php page(L($r['name_ar'], $r['name_en']), ob_get_clean());
}

/** My crops (spec #38). */
function h_my_crops(): void
{
    $u = require_login();
    if (is_post()) {
        csrf_check();
        $tg = post('toggle');
        if ($tg !== '' && isset(page_crops()[$tg])) {
            if (val('SELECT COUNT(*) FROM my_crops WHERE user_id = ? AND crop = ?', [$u['id'], $tg])) q('DELETE FROM my_crops WHERE user_id = ? AND crop = ?', [$u['id'], $tg]);
            else q('INSERT INTO my_crops (user_id, crop) VALUES (?,?)', [$u['id'], $tg]);
            redirect(safe_next(post('back', '/my-crops')));
        }
        q('DELETE FROM my_crops WHERE user_id = ?', [$u['id']]);
        foreach ((array)($_POST['crops'] ?? []) as $c) if (is_string($c) && isset(page_crops()[$c])) q('INSERT INTO my_crops (user_id, crop) VALUES (?,?)', [$u['id'], $c]);
        flash('ok', t('saved')); redirect('/my-crops');
    }
    $mine = array_column(all('SELECT crop FROM my_crops WHERE user_id = ?', [$u['id']]), 'crop');
    ob_start(); ?>
<h1><?= e(L('محاصيلي', 'My crops')) ?></h1><p class="muted"><?= e(L('اختر ما تزرعه لتظهر لك النصائح والمكتبة والأسئلة المناسبة.', 'Pick what you grow so tips, the library and questions fit you.')) ?></p>
<form method="post" class="card form"><?= csrf_field() ?><fieldset class="chips"><legend><?= e(t('f_crop')) ?></legend>
<?php foreach (page_crops() as $k => $c): ?><label class="chipopt"><input type="checkbox" name="crops[]" value="<?= e($k) ?>" <?= in_array($k, $mine, true) ? 'checked' : '' ?>><span><?= e($c[lang() === 'ar' ? 0 : 1]) ?></span></label><?php endforeach; ?></fieldset>
<button class="btn" type="submit"><?= e(t('save')) ?></button></form>
<?php if ($mine): ?><h2><?= e(L('صفحات محاصيلي', 'My crop pages')) ?></h2><div class="lgrid"><?php foreach ($mine as $c): ?><a class="lcard" href="<?= e(url('/crops/' . $c)) ?>"><div class="lbody"><strong><?= e(crop_name($c)) ?></strong></div></a><?php endforeach; ?></div><?php endif; ?>
<?php page(L('محاصيلي', 'My crops'), ob_get_clean());
}

function irrigations(): array { return ['drip' => [L('تنقيط', 'Drip'), ''], 'flood' => [L('غمر', 'Flood'), ''], 'hand' => [L('يدوي بالخرطوم', 'Hose by hand'), ''], 'aflaj' => [L('فلج', 'Falaj'), '']]; }
function opts2(array $map, string $sel = ''): string { $h = ''; foreach ($map as $k => $v) $h .= '<option value="' . e((string)$k) . '"' . ((string)$k === $sel ? ' selected' : '') . '>' . e(is_array($v) ? $v[0] : $v) . '</option>'; return $h; }
function ages(): array { return ['young' => L('صغيرة (أقل من 3 سنوات)', 'Young (under 3 years)'), 'mid' => L('متوسطة (3-7 سنوات)', 'Medium (3-7 years)'), 'old' => L('كبيرة (أكثر من 7 سنوات)', 'Mature (over 7 years)')]; }
function waters(): array { return ['well' => L('بئر', 'Well'), 'falaj' => L('فلج', 'Falaj'), 'desal' => L('محلاة / شبكة', 'Desalinated / mains'), 'treated' => L('معالجة', 'Treated wastewater')]; }

/** Care calendar + Monthly Care Programme Level 1 (spec #45). */
function h_care(): void
{
    $u = current_user();
    $crop = qs('crop'); if (!isset(care_rules()[$crop])) $crop = $u ? '' : 'date';
    if ($u && is_post()) {
        csrf_check();
        $a = post('act');
        if ($a === 'add') {
            $c = post('crop'); $qty = max(1, min(5000, (int)post('qty', '1')));
            if (isset(care_rules()[$c]) && isset(ages()[post('age')]) && isset(irrigations()[post('irrigation')]) && isset(waters()[post('water')]))
                ins('INSERT INTO care_trees (user_id,crop,qty,age,irrigation,water,wilayat,created_at) VALUES (?,?,?,?,?,?,?,?)', [$u['id'], $c, $qty, post('age'), post('irrigation'), post('water'), $u['wilayat'], now()]);
            flash('ok', t('saved'));
        } elseif ($a === 'del') { q('DELETE FROM care_trees WHERE id = ? AND user_id = ?', [(int)post('id'), $u['id']]); }
        elseif ($a === 'remind') { set_pref((int)$u['id'], 'care_remind', post('on') === '1' ? '1' : '0'); flash('ok', t('saved')); }
        elseif ($a === 'snooze') { set_pref((int)$u['id'], 'care_snooze', (string)(now() + 7 * 86400)); flash('ok', L('تم التأجيل أسبوعاً.', 'Snoozed for a week.')); }
        elseif ($a === 'skip') { set_pref((int)$u['id'], 'care_skip', date('Ym')); flash('ok', L('تم تخطي تذكير هذا الشهر.', 'This month\'s reminder is skipped.')); }
        redirect('/care');
    }
    $m = (int)date('n'); $trees = $u ? all('SELECT * FROM care_trees WHERE user_id = ? ORDER BY id', [$u['id']]) : [];
    ob_start(); ?>
<h1><?= e(L('تقويم العناية', 'Care calendar')) ?></h1>
<div class="notice"><?= e(L('إرشادات عامة (المستوى الأول) تحتاج مراجعة خبير موثق. كمية الماء والسماد تعتمد على التربة وعمر الشجرة وجودة الماء؛ اسأل خبيراً. لا جرعات للمبيدات.', 'General guidance (Level 1) awaiting review by a verified expert. Water and fertiliser amounts depend on soil, tree age and water quality: ask an expert. No pesticide doses.')) ?></div>
<?php if ($u): ?>
<h2><?= e(L('برنامج العناية الشهري', 'Monthly care programme')) ?></h2>
<?php if (!$trees): ?><div class="card"><p class="muted"><?= e(L('أضف أشجارك لنُعدّ لك برنامجاً شهرياً.', 'Add your trees and we will build a monthly plan.')) ?></p></div><?php endif; ?>
<?php foreach ($trees as $tr): $rh = water_rhythm($tr['irrigation'], $m); ?>
<div class="card"><div class="head"><strong><?= e(crop_name($tr['crop'])) ?> × <?= (int)$tr['qty'] ?></strong>
<form method="post" data-confirm="<?= e(t('confirm_delete')) ?>"><?= csrf_field() ?><input type="hidden" name="act" value="del"><input type="hidden" name="id" value="<?= (int)$tr['id'] ?>"><button class="link danger" type="submit"><?= e(t('delete')) ?></button></form></div>
<p class="muted small"><?= e(ages()[$tr['age']] ?? '') ?> · <?= e(irrigations()[$tr['irrigation']][0] ?? '') ?> · <?= e(waters()[$tr['water']] ?? '') ?></p>
<p><span class="badge sand"><?= e(L('الري هذا الشهر', 'Watering this month')) ?></span> <?= e($rh[lang() === 'ar' ? 0 : 1]) ?></p>
<ul class="rows"><?php foreach (tasks_for($tr['crop'], $m) as [$ty, $tx]): ?><li><span class="badge sand"><?= e(task_label($ty)) ?></span> <?= e($tx) ?></li><?php endforeach; ?></ul>
<?php $nx = $m % 12 + 1; $nt = tasks_for($tr['crop'], $nx); if ($nt): ?><details><summary><?= e(sprintf(L('الشهر القادم: %s', 'Next month: %s'), month_name($nx))) ?></summary><ul class="rows"><?php foreach ($nt as [$ty, $tx]): ?><li><span class="badge sand"><?= e(task_label($ty)) ?></span> <?= e($tx) ?></li><?php endforeach; ?></ul></details><?php endif; ?></div>
<?php endforeach; ?>
<details class="card"><summary><?= e(L('أضف شجرة أو مجموعة أشجار', 'Add a tree or group of trees')) ?></summary>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="add">
<label><?= e(t('f_crop')) ?><select name="crop"><?= opts(array_intersect_key(crops(), care_rules()), $crop) ?></select></label>
<div class="row2"><label><?= e(L('العدد', 'Number')) ?><input type="number" name="qty" value="1" min="1" max="5000"></label><label><?= e(L('العمر', 'Age')) ?><select name="age"><?= opts2(ages()) ?></select></label></div>
<div class="row2"><label><?= e(L('طريقة الري', 'Irrigation')) ?><select name="irrigation"><?= opts2(irrigations()) ?></select></label><label><?= e(L('مصدر الماء', 'Water source')) ?><select name="water"><?= opts2(waters()) ?></select></label></div>
<button class="btn" type="submit"><?= e(t('save')) ?></button></form></details>
<div class="card"><strong><?= e(L('التذكيرات', 'Reminders')) ?></strong>
<form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="act" value="remind"><?php $on = pref((int)$u['id'], 'care_remind', '1') === '1'; ?>
<label class="check"><input type="checkbox" name="on" value="1" <?= $on ? 'checked' : '' ?> onchange="this.form.submit()"> <?= e(L('أرسل لي تذكيرات العناية', 'Send me care reminders')) ?></label></form>
<div class="actions"><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="snooze"><button class="btn ghost small" type="submit"><?= e(L('أجّل أسبوعاً', 'Snooze a week')) ?></button></form>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="skip"><button class="btn ghost small" type="submit"><?= e(L('تخطَّ هذا الشهر', 'Skip this month')) ?></button></form>
<a class="small" href="<?= e(url('/notifications/settings')) ?>"><?= e(L('إعدادات التنبيهات', 'Notification settings')) ?></a></div></div>
<?php else: ?><div class="notice"><a href="<?= e(url('/signup')) ?>"><?= e(L('أنشئ حساباً', 'Create an account')) ?></a> <?= e(L('لتحصل على برنامج شهري لأشجارك.', 'to get a monthly plan for your own trees.')) ?></div><?php endif; ?>
<h2><?= e(L('التقويم السنوي', 'Yearly calendar')) ?></h2>
<form class="filters" method="get"><select name="crop" data-autosubmit><option value=""><?= e(L('اختر محصولاً', 'Pick a crop')) ?></option><?= opts(array_intersect_key(crops(), care_rules()), $crop) ?></select></form>
<?php if ($crop !== ''): ?><div class="card"><?php for ($mm = 1; $mm <= 12; $mm++): $tk = tasks_for($crop, $mm); ?><details <?= $mm === $m ? 'open' : '' ?>><summary><strong><?= e(month_name($mm)) ?></strong> <span class="muted small">(<?= count($tk) ?>)</span></summary>
<ul class="rows"><?php foreach ($tk as [$ty, $tx]): ?><li><span class="badge sand"><?= e(task_label($ty)) ?></span> <?= e($tx) ?></li><?php endforeach; ?><?php if (!$tk): ?><li class="muted"><?= e(L('لا مهام خاصة.', 'No special tasks.')) ?></li><?php endif; ?></ul></details><?php endfor; ?></div><?php endif; ?>
<?php page(L('تقويم العناية', 'Care calendar'), ob_get_clean());
}

function pref(int $uid, string $k, string $d = ''): string { $v = val('SELECT v FROM user_prefs WHERE user_id = ? AND k = ?', [$uid, $k]); return $v === null ? $d : (string)$v; }
function set_pref(int $uid, string $k, string $v): void { q('DELETE FROM user_prefs WHERE user_id = ? AND k = ?', [$uid, $k]); q('INSERT INTO user_prefs (user_id,k,v) VALUES (?,?,?)', [$uid, $k, $v]); }

/** Plain-language reading of typed lab numbers. No fertiliser amounts. Returns [[level, text], ...]. */
function explain_lab(array $v): array
{
    $o = [];
    $pH = $v['soil_ph'] ?? null; $ec = $v['soil_ec'] ?? null; $om = $v['soil_om'] ?? null; $wec = $v['water_ec'] ?? null; $wph = $v['water_ph'] ?? null;
    if ($pH !== null) {
        if ($pH < 6.5) $o[] = ['warn', L("حموضة التربة {$pH}: حامضية نسبياً وهذا غير شائع في عُمان؛ تأكد من القراءة.", "Soil pH {$pH}: fairly acidic, which is unusual in Oman; double-check the reading.")];
        elseif ($pH <= 7.5) $o[] = ['ok', L("حموضة التربة {$pH}: مناسبة لمعظم الأشجار.", "Soil pH {$pH}: suitable for most trees.")];
        elseif ($pH <= 8.4) $o[] = ['warn', L("حموضة التربة {$pH}: قلوية وهذا شائع في عُمان. قد يصعب على الجذور امتصاص الحديد والزنك والفوسفور، فتظهر أعراض اصفرار.", "Soil pH {$pH}: alkaline, which is common in Oman. Roots can find iron, zinc and phosphorus hard to take up, so yellowing can appear.")];
        else $o[] = ['bad', L("حموضة التربة {$pH}: قلوية جداً، قد تدل على مشكلة صوديوم. استشر خبيراً موثقاً.", "Soil pH {$pH}: very alkaline, may point to a sodium problem. Ask a verified expert.")];
    }
    if ($ec !== null) {
        if ($ec < 2) $o[] = ['ok', L("ملوحة التربة {$ec} dS/m: منخفضة ولا تؤثر على معظم المحاصيل.", "Soil salinity {$ec} dS/m: low, fine for most crops.")];
        elseif ($ec < 4) $o[] = ['warn', L("ملوحة التربة {$ec} dS/m: متوسطة. المحاصيل الحساسة كالحمضيات والمانجو والموز قد تتأثر.", "Soil salinity {$ec} dS/m: moderate. Sensitive crops such as citrus, mango and banana may suffer.")];
        elseif ($ec < 8) $o[] = ['bad', L("ملوحة التربة {$ec} dS/m: مرتفعة. تناسب المحاصيل المتحملة كالنخيل والسدر فقط، وتحتاج غسلاً وتصريفاً جيداً.", "Soil salinity {$ec} dS/m: high. Only tolerant crops such as date palm and Sidr cope, and you need good leaching and drainage.")];
        else $o[] = ['bad', L("ملوحة التربة {$ec} dS/m: مرتفعة جداً. استشر خبيراً موثقاً قبل الزراعة.", "Soil salinity {$ec} dS/m: very high. Ask a verified expert before planting.")];
    }
    if ($om !== null) {
        if ($om < 1) $o[] = ['warn', L("المادة العضوية {$om}%: منخفضة، وهذا شائع في التربة الرملية. الكمبوست والسماد العضوي يحسنان الاحتفاظ بالماء والغذاء.", "Organic matter {$om}%: low, which is common in sandy soil. Compost and manure help hold water and nutrients.")];
        elseif ($om < 2) $o[] = ['ok', L("المادة العضوية {$om}%: متوسطة.", "Organic matter {$om}%: moderate.")];
        else $o[] = ['ok', L("المادة العضوية {$om}%: جيدة.", "Organic matter {$om}%: good.")];
    }
    if ($wec !== null) {
        if ($wec < 0.75) $o[] = ['ok', L("ملوحة ماء الري {$wec} dS/m: جيدة.", "Irrigation water salinity {$wec} dS/m: good.")];
        elseif ($wec < 1.5) $o[] = ['ok', L("ملوحة ماء الري {$wec} dS/m: مقبولة لمعظم الأشجار مع صرف جيد.", "Irrigation water salinity {$wec} dS/m: acceptable for most trees with good drainage.")];
        elseif ($wec <= 3) $o[] = ['warn', L("ملوحة ماء الري {$wec} dS/m: مالحة. تناسب المحاصيل المتحملة وتحتاج غسلاً دورياً للتربة.", "Irrigation water salinity {$wec} dS/m: salty. Suits tolerant crops and needs periodic leaching of the soil.")];
        else $o[] = ['bad', L("ملوحة ماء الري {$wec} dS/m: عالية جداً، وغالباً لا تصلح إلا للنخيل وبعناية. استشر خبيراً.", "Irrigation water salinity {$wec} dS/m: very high, usually only date palms with care. Ask an expert.")];
    }
    if ($wph !== null) {
        if ($wph >= 6.5 && $wph <= 8.4) $o[] = ['ok', L("حموضة الماء {$wph}: ضمن المعدل الطبيعي.", "Water pH {$wph}: within the normal range.")];
        else $o[] = ['warn', L("حموضة الماء {$wph}: خارج المعدل الطبيعي (6.5-8.4)، يُنصح بإعادة الفحص.", "Water pH {$wph}: outside the normal 6.5-8.4 range; re-test.")];
    }
    return $o;
}

/** "Explain my soil test" (spec #42). Typed numbers are explained by built-in rules; an uploaded report is read by AI when it is connected. */
function h_soil(): void
{
    $u = current_user(); $crop = qs('crop', post('crop'));
    $res = []; $ai = ''; $err = [];
    if (is_post()) {
        csrf_check();
        $vals = [];
        foreach (['soil_ph' => [0, 14], 'soil_ec' => [0, 60], 'soil_om' => [0, 30], 'water_ec' => [0, 60], 'water_ph' => [0, 14]] as $k => [$lo, $hi]) {
            $raw = str_replace(',', '.', post($k)); if ($raw === '' || !is_numeric($raw)) continue;
            $n = (float)$raw; if ($n >= $lo && $n <= $hi) $vals[$k] = round($n, 2);
        }
        $res = explain_lab($vals);
        $doc = save_document('report', $err); $imgs = [];
        if ($doc !== '' && !str_ends_with($doc, '.pdf')) $imgs[] = PUBLIC_DIR . '/uploads/' . $doc;
        if ($doc !== '') {
            if ($imgs) {
                $r = ai_run($u, 'lab', 'Crop: ' . ($crop !== '' ? crop_name($crop) : 'unknown') . '. Explain this lab report.', $imgs);
                $ai = $r['ok'] ? $r['text'] : ai_error_text($r['error']);
            } else $ai = L('تعذّر قراءة ملف PDF آلياً. اعرضه على خبير موثق عبر «اسأل المجتمع».', 'A PDF cannot be read automatically yet. Show it to a verified expert through "Ask the community".');
            if ($imgs) @unlink($imgs[0]);
            elseif ($doc !== '') @unlink(PUBLIC_DIR . '/uploads/' . $doc);
        }
        if (!$res && $ai === '' && !$err) $err[] = L('أدخل قيمة واحدة على الأقل أو أرفق التقرير.', 'Enter at least one value or attach the report.');
    }
    ob_start(); ?>
<h1><?= e(L('اشرح تحليل التربة والماء', 'Explain my soil and water test')) ?></h1>
<p class="muted"><?= e(L('اكتب قراءات تقرير المختبر لنشرحها لك بكلمات بسيطة. لا نذكر كميات الأسمدة: يحددها خبير موثق بعد التحليل.', 'Type the numbers from your lab report and we explain them in plain words. We never give fertiliser amounts: a verified expert sets those from your test.')) ?></p>
<?= errs($err) ?>
<form method="post" enctype="multipart/form-data" class="card form"><?= csrf_field() ?>
<label><?= e(t('f_crop')) ?><select name="crop"><option value=""><?= e(t('all_crops')) ?></option><?= opts(page_crops(), $crop) ?></select></label>
<div class="row2"><label><?= e(L('حموضة التربة pH', 'Soil pH')) ?><input name="soil_ph" inputmode="decimal" dir="ltr" value="<?= e(post('soil_ph')) ?>"></label><label><?= e(L('ملوحة التربة EC (dS/m)', 'Soil EC (dS/m)')) ?><input name="soil_ec" inputmode="decimal" dir="ltr" value="<?= e(post('soil_ec')) ?>"></label></div>
<div class="row2"><label><?= e(L('المادة العضوية %', 'Organic matter %')) ?><input name="soil_om" inputmode="decimal" dir="ltr" value="<?= e(post('soil_om')) ?>"></label><label><?= e(L('ملوحة ماء الري EC (dS/m)', 'Water EC (dS/m)')) ?><input name="water_ec" inputmode="decimal" dir="ltr" value="<?= e(post('water_ec')) ?>"></label></div>
<label><?= e(L('حموضة الماء pH', 'Water pH')) ?><input name="water_ph" inputmode="decimal" dir="ltr" value="<?= e(post('water_ph')) ?>"></label>
<label><?= e(L('أو أرفق صورة التقرير', 'Or attach a photo of the report')) ?> <span class="muted small">(<?= e(ai_enabled() ? L('يقرؤها المساعد الذكي', 'read by the AI helper') : L('المساعد الذكي غير مفعّل بعد', 'AI helper not connected yet')) ?>)</span><input type="file" name="report" accept="image/jpeg,image/png,image/webp,application/pdf"></label>
<button class="btn" type="submit"><?= e(L('اشرح', 'Explain')) ?></button></form>
<?php if ($res): ?><div class="card"><h2><?= e(L('ماذا تعني قراءاتك', 'What your numbers mean')) ?></h2><ul class="rows"><?php foreach ($res as [$lv, $tx]): ?><li><span class="badge <?= $lv === 'ok' ? 'ok' : 'sand' ?>"><?= e($lv === 'ok' ? L('جيد', 'OK') : ($lv === 'warn' ? L('انتبه', 'Watch') : L('مرتفع', 'Concern'))) ?></span> <?= e($tx) ?></li><?php endforeach; ?></ul>
<p class="notice"><?= e(L('هذا شرح عام وليس توصية تسميد. اعرض تقريرك على خبير موثق.', 'This is a general explanation, not a fertiliser recommendation. Show your report to a verified expert.')) ?></p>
<a class="btn" href="<?= e(url('/ask?crop=' . $crop . '&tag=soil')) ?>"><?= e(L('اسأل المجتمع والخبراء', 'Ask the community and experts')) ?></a></div><?php endif; ?>
<?php if ($ai !== ''): ?><div class="card"><h2><?= e(L('شرح المساعد الذكي (اقتراح آلي)', 'AI helper explanation (AI suggestion)')) ?></h2><div class="prose"><?= nl2p($ai) ?></div></div><?php endif; ?>
<?php page(L('اشرح تحليل التربة', 'Explain my soil test'), ob_get_clean());
}
