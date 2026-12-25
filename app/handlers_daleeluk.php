<?php
declare(strict_types=1);

/* Daleeluk (دليلك): crop pages, disease and pest library, care programme, soil and water explainer, My crops. */

function month_name(int $m): string
{
    $ar = ['', 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    $en = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    $index = max(1, min(12, $m));
    return L($ar[$index], $en[$index]);
}
function sec_names(?string $locale=null): array
{
    return ($locale??lang())==='ar'
        ? ['profile'=>'نبذة عن النبات','planting'=>'الزراعة','watering'=>'الري','pruning'=>'التقليم والتلقيح','feeding'=>'التسميد']
        : array_map(static fn($s) => tr_text($s, $locale), ['profile'=>'Species profile','planting'=>'Planting','watering'=>'Watering','pruning'=>'Pruning & pollination','feeding'=>'Feeding']);
}
/** Legacy seed copy remains in existing databases. Preserve source records and links. */
function public_guidance_text(string $text): string
{
    return strtr($text, [
        'Ministry campaigns' => 'official campaigns',
        'spraying campaigns announced by the Ministry' => 'official spraying campaigns',
        'see the Ministry service' => 'see the linked public service',
        'The Ministry describes' => 'The linked public service describes',
        'The linked Ministry service' => 'The linked public service',
        'Ministry research describes' => 'Research in Oman describes',
        'Ministry research documented' => 'Research in Oman documented',
        'حملات الوزارة' => 'الحملات الرسمية',
        'حملات الرش التي تعلنها الوزارة' => 'حملات الرش الرسمية',
        'خدمة الوزارة' => 'الخدمة الحكومية',
        'درس باحثو الوزارة' => 'درس باحثون في عُمان',
        'وثّقت الوزارة' => 'وثّق باحثون في عُمان',
    ]);
}

function pick(array $row, string $base): string
{
    $a = $base . '_' . (lang() === 'ar' ? 'ar' : 'en'); $b = $base . '_' . (lang() === 'ar' ? 'en' : 'ar');
    return tr_text(public_guidance_text((string)(($row[$a] ?? '') !== '' ? $row[$a] : ($row[$b] ?? ''))));
}
/** Keep the source of longer technical guidance available alongside the translated text. */
function guidance_html(array $row, string $field): string
{
    $text = pick($row, $field);
    $html = nl2p($text);
    $source = public_guidance_text((string)($row[$field.'_en'] ?? ''));
    if ($text === $source || $source === '' || in_array(lang(), ['en','ar'], true)) return $html;
    return $html.'<details class="small"><summary>'.e(tr_text('Automatic translation · View English text'))
        .'</summary><div lang="en" dir="ltr">'.nl2p($source).'</div></details>';
}

function h_crops(): void { page(L('دليلك', 'Daleeluk'), view('crops')); }

function tasks_for(string $crop, int $month): array
{
    $out = [];
    foreach (care_rules()[$crop] ?? [] as [$type, $months, $ar, $en]) if (in_array($month, $months, true)) $out[] = [$type, L($ar, $en)];
    return $out;
}
function task_label(string $type): string
{
    return ['water' => L('الري', 'Water'), 'prune' => L('تقليم', 'Prune'), 'feed' => L('تسميد', 'Feed'), 'protect' => L('وقاية', 'Protect'), 'other' => L('أخرى', 'Other')][$type] ?? '';
}

/** One crop's guide (spec #41). */
function h_crop(string $slug): void
{
    if (!isset(page_crops()[$slug])) { not_found(); return; }
    $u = current_user();
    $garden = $u ? garden_current((int)$u['id']) : 0;
    $wil = $garden ? garden_place($garden)['wilayat'] : '';
    $secs = [];
    $sources = array_column(all(knowledge_meta_sql().' AND k.crop=?',['crop',$slug]),null,'ref');
    foreach (all('SELECT s.*, u.name AS rname FROM crop_sections s LEFT JOIN users u ON u.id = s.reviewed_by WHERE s.crop = ?', [$slug]) as $r) {
        $meta = $sources[$slug.'-'.$r['section']] ?? [];
        if (knowledge_visible($meta)) $secs[$r['section']] = $r + ['meta'=>$meta];
    }
    $mine = $u && in_array($slug, user_crops($garden), true);
    page(crop_name($slug), ($garden ? garden_switcher($garden) : '') . view('crop', ['slug' => $slug, 'name' => crop_name($slug), 'secs' => $secs, 'mine' => $mine,
        'reviewed' => $secs && min(array_map(fn($r) => (int)$r['reviewed_by'], $secs)) > 0, 'reviewers' => array_filter(array_column($secs, 'rname')),
        'hasCalendar'=>isset(care_rules()[$slug]),
        'work' => $mine ? work_for($garden, ['crop' => $slug, 'plant_ref' => '']) : ['due' => [], 'done' => []], 'tasks' => care_items($slug, (int)date('n')),
        'lib' => all("SELECT id,slug,name_ar,name_en,kind,symptoms_ar,symptoms_en FROM library WHERE published = 1 AND (crop = ? OR crop = '') ORDER BY (crop = ''), id LIMIT 6", [$slug]),
        'qs' => all("SELECT * FROM questions WHERE crop = ? AND group_id = 0 AND status = 'visible' ORDER BY last_activity DESC LIMIT 3", [$slug]),
        'ex' => all("SELECT id,name,expert_level,expert_title FROM users u WHERE ".approved_expert_sql()." ORDER BY (wilayat = ?) DESC, id LIMIT 2", [$wil]),
        'ls' => all("SELECT * FROM listings WHERE status = 'active' AND category <> 'chem' AND (title LIKE ? OR title LIKE ?) ORDER BY id DESC LIMIT 3", ['%' . crops()[$slug][0] . '%', '%' . crops()[$slug][1] . '%']),
        'grp' => one('SELECT id,slug,name_ar,name_en FROM groups_ WHERE crop = ? AND status = ? LIMIT 1', [$slug, 'active'])]));
}

function kind_label(string $k): string { return ['pest' => L('آفة', 'Pest'), 'disease' => L('مرض', 'Disease'), 'disorder' => L('اضطراب', 'Disorder')][$k] ?? $k; }

function h_library(): void
{
    $crop = qs('crop'); $s = qs('s'); $kind = qs('kind');
    $where = ['published = 1']; $args = [];
    if (isset(crops()[$crop])) { $where[] = "(crop = ? OR crop = '')"; $args[] = $crop; }
    if (isset(['pest' => 1, 'disease' => 1, 'disorder' => 1][$kind])) { $where[] = 'kind = ?'; $args[] = $kind; }
    if (trim($s) !== '') {
        $terms = in_array(lang(), ['ar','en'], true) ? [$s] : library_terms($s, expand_terms($s));
        $where[] = like_any(['name_ar','name_en','symptoms_ar','symptoms_en'], $terms, $args);
    }
    $total = (int)val('SELECT COUNT(*) FROM library WHERE '.implode(' AND ', $where),$args);
    $per = 24;
    $p = min(page_no(),max(1,(int)ceil($total/$per)));
    $rows = all('SELECT * FROM library WHERE '.implode(' AND ',$where).' ORDER BY '.(lang()==='ar'?'name_ar':'name_en').',id LIMIT '.$per.' OFFSET '.(($p-1)*$per),$args);
    $kinds = ['pest' => L('آفات', 'Pests'), 'disease' => L('أمراض', 'Diseases'), 'disorder' => L('اضطرابات', 'Disorders')];
    $link = fn(array $x) => url('/library?' . http_build_query(array_filter(array_merge(['crop' => $crop, 'kind' => $kind, 's' => $s], $x))));
    page(L('مكتبة الأمراض والآفات', 'Disease & pest library'), view('library', compact('crop', 's', 'kind', 'rows', 'kinds', 'link','total','p','per')));
}

function h_library_item(string $slug): void
{
    $r = one('SELECT * FROM library WHERE slug = ? AND published = 1', [$slug]);
    if (!$r) { not_found(); return; }
    page(L($r['name_ar'], $r['name_en']), view('problem', ['r' => $r, 'photos' => gallery('LB', (int)$r['id']),
        'rev' => (int)$r['reviewed_by'] > 0 ? one('SELECT id,name FROM users WHERE id = ?', [(int)$r['reviewed_by']]) : null,
        'other' => $r['crop'] !== '' ? all('SELECT slug,name_ar,name_en,kind FROM library WHERE published = 1 AND slug <> ? AND crop = ? ORDER BY id LIMIT 3', [$slug, $r['crop']]) : []]));
}

function irrigations(): array { return ['drip' => [L('تنقيط', 'Drip'), ''], 'flood' => [L('غمر', 'Flood'), ''], 'hand' => [L('يدوي بالخرطوم', 'Hose by hand'), ''], 'aflaj' => [L('فلج', 'Falaj'), '']]; }
function opts2(array $map, string $sel = ''): string { $h = ''; foreach ($map as $k => $v) $h .= '<option value="' . e((string)$k) . '"' . ((string)$k === $sel ? ' selected' : '') . '>' . e(is_array($v) ? $v[0] : $v) . '</option>'; return $h; }
function ages(): array { return ['young' => L('صغيرة (أقل من 3 سنوات)', 'Young (under 3 years)'), 'mid' => L('متوسطة (3-7 سنوات)', 'Medium (3-7 years)'), 'old' => L('كبيرة (أكثر من 7 سنوات)', 'Mature (over 7 years)')]; }
function waters(): array { return ['well' => L('بئر', 'Well'), 'falaj' => L('فلج', 'Falaj'), 'desal' => L('محلاة / شبكة', 'Desalinated / mains'), 'treated' => L('معالجة', 'Treated wastewater')]; }

/** Care calendar: the year for any crop, and reminder settings for members. Their own work is on Today and My plants. */
function h_care(): void
{
    $u = current_user(); $uid = (int)($u['id'] ?? 0);
    $garden = $u ? garden_current($uid) : 0;
    if ($u && is_post()) {
        csrf_check();
        $a = post('act');
        if ($a === 'add') {
            // Kept for older open pages: use the selected garden for additions.
            $c = post('crop'); $qty = max(1, min(5000, (int)post('qty', '1')));
            if (isset(care_rules()[$c], ages()[post('age')], irrigations()[post('irrigation')], waters()[post('water')])) { add_plant($garden, ['crop' => $c, 'qty' => $qty, 'age_band' => post('age'), 'irrigation' => post('irrigation'), 'water' => post('water')]); flash('ok', t('saved')); }
        }
        elseif ($a === 'remind') { set_pref($uid, 'care_remind', post('on') === '1' ? '1' : '0'); flash('ok', t('saved')); }
        elseif ($a === 'snooze') { set_pref($uid, 'care_snooze', (string)(now() + 7 * 86400)); flash('ok', L('تم التأجيل أسبوعاً.', 'Snoozed for a week.')); }
        elseif ($a === 'skip') { set_pref($uid, 'care_skip', date('Ym')); flash('ok', L('تم تخطي تذكير هذا الشهر.', 'This month\'s reminder is skipped.')); }
        redirect('/care');
    }
    $mine = $u ? array_values(array_intersect(user_crops($garden), array_keys(care_rules()))) : [];
    $crop = qs('crop'); if (!isset(care_rules()[$crop])) $crop = $mine[0] ?? 'date';
    page(L('تقويم العناية', 'Care calendar'), view('care', ['u' => $u, 'garden' => $garden, 'crop' => $crop, 'mine' => $mine, 'm' => (int)date('n'), 'remind' => $u && pref($uid, 'care_remind', '1') === '1',
        'plants' => $u ? array_values(array_filter(plants_of($garden), fn($p) => $p['crop'] === $crop && $p['irrigation'] !== '')) : []]));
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
<div class="stack solo"><div class="pagehead"><h1><?= e(L('اشرح تحليل التربة والماء', 'Explain my soil and water test')) ?></h1>
<p class="muted"><?= e(L('اكتب قراءات تقرير المختبر لنشرحها لك بكلمات بسيطة. لا نذكر كميات الأسمدة: يحددها خبير موثق بعد التحليل.', 'Type the numbers from your lab report and we explain them in plain words. We never give fertiliser amounts: a verified expert sets those from your test.')) ?></p></div>
<?= errs($err) ?>
<form method="post" enctype="multipart/form-data" class="card form"><?= csrf_field() ?>
<label><?= e(t('f_crop')) ?><select name="crop"><option value=""><?= e(t('all_crops')) ?></option><?= opts(page_crops(), $crop) ?></select></label>
<div class="row2"><label><?= e(L('حموضة التربة pH', 'Soil pH')) ?><input name="soil_ph" inputmode="decimal" dir="ltr" value="<?= e(post('soil_ph')) ?>"></label><label><?= e(L('ملوحة التربة EC (dS/m)', 'Soil EC (dS/m)')) ?><input name="soil_ec" inputmode="decimal" dir="ltr" value="<?= e(post('soil_ec')) ?>"></label></div>
<div class="row2"><label><?= e(L('المادة العضوية %', 'Organic matter %')) ?><input name="soil_om" inputmode="decimal" dir="ltr" value="<?= e(post('soil_om')) ?>"></label><label><?= e(L('ملوحة ماء الري EC (dS/m)', 'Water EC (dS/m)')) ?><input name="water_ec" inputmode="decimal" dir="ltr" value="<?= e(post('water_ec')) ?>"></label></div>
<label><?= e(L('حموضة الماء pH', 'Water pH')) ?><input name="water_ph" inputmode="decimal" dir="ltr" value="<?= e(post('water_ph')) ?>"></label>
<label><?= e(L('أو أرفق صورة التقرير', 'Or attach a photo of the report')) ?> <span class="muted small">(<?= e(ai_enabled() ? L('يقرؤها المساعد الذكي', 'read by the AI helper') : L('المساعد الذكي غير مفعّل بعد', 'AI helper not connected yet')) ?>)</span><input type="file" name="report" accept="image/jpeg,image/png,image/webp,application/pdf"></label>
<button class="btn" type="submit"><?= e(L('اشرح', 'Explain')) ?></button></form>
<?php if ($res): ?><div class="card"><h2><?= e(L('ماذا تعني قراءاتك', 'What your numbers mean')) ?></h2><ul class="rows"><?php foreach ($res as [$lv, $tx]): ?><li><span class="badge <?= $lv === 'ok' ? 'ok' : 'warn' ?>"><?= e($lv === 'ok' ? L('جيد', 'OK') : ($lv === 'warn' ? L('انتبه', 'Watch') : L('مشكلة', 'Concern'))) ?></span><span class="grow"><?= e($tx) ?></span></li><?php endforeach; ?></ul>
<p class="notice"><?= e(L('هذا شرح عام وليس توصية تسميد. اعرض تقريرك على خبير موثق.', 'This is a general explanation, not a fertiliser recommendation. Show your report to a verified expert.')) ?></p>
<a class="btn" href="<?= e(url('/ask?crop=' . $crop . '&tag=soil')) ?>"><?= e(L('اسأل المجتمع والخبراء', 'Ask the community and experts')) ?></a></div><?php endif; ?>
<?php if ($ai !== ''): ?><div class="aibox"><?= trust('ai') ?><h2><?= e(L('شرح التقرير', 'About your report')) ?></h2><div class="prose"><?= nl2p($ai) ?></div></div><?php endif; ?>
</div>
<?php page(L('اشرح تحليل التربة', 'Explain my soil test'), ob_get_clean());
}
