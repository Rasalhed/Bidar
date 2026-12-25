<?php
declare(strict_types=1);

/* Garden tables use a garden key. The owner's account ID is used only for
   membership, diagnoses and questions, whose links use the globally unique plant ID. */

/**
 * Bring the two older lists into garden_plants, once. Nothing is deleted.
 * - A Care calendar entry whose crop is not in the garden inventory is copied across.
 * - If that crop is already there it may be the same planting, so it waits for the grower to decide (plant_id = 0).
 * - A crop ticked in "My crops" only, becomes a plant whose quantity is not set yet.
 */
function join_plant_lists(): void
{
    if (setting_now('plants_joined') === '1') return;
    foreach (all('SELECT DISTINCT user_id FROM care_trees WHERE plant_id = 0') as $r) {
        $uid = (int)$r['user_id'];
        $have = array_column(all("SELECT DISTINCT crop FROM garden_plants WHERE user_id = ? AND crop <> ''", [$uid]), 'crop');
        foreach (all('SELECT * FROM care_trees WHERE user_id = ? AND plant_id = 0 ORDER BY id', [$uid]) as $c) {
            if (in_array($c['crop'], $have, true)) continue;
            plant_from_care($c);
        }
    }
    foreach (all('SELECT user_id, crop FROM my_crops ORDER BY user_id, crop') as $r) {
        $uid = (int)$r['user_id'];
        if (val('SELECT COUNT(*) FROM garden_plants WHERE user_id = ? AND crop = ?', [$uid, $r['crop']])) continue;
        add_plant($uid, ['crop' => $r['crop'], 'qty' => 0]);
    }
    set_setting('plants_joined', '1');
}
function setting_now(string $k): string { return (string)(val('SELECT v FROM settings WHERE k = ?', [$k]) ?? ''); }

/** Insert a plant with only the values that are known. Returns its id. */
function add_plant(int $uid, array $v): int
{
    $ref = (string)($v['plant_ref'] ?? '');
    if ($ref === '') {
        $n = (int)val('SELECT COUNT(*) FROM garden_plants WHERE user_id = ?', [$uid]);
        do { $ref = 'P' . ++$n; } while (val('SELECT COUNT(*) FROM garden_plants WHERE user_id = ? AND plant_ref = ?', [$uid, $ref]));
    }
    return ins('INSERT INTO garden_plants (user_id,plant_ref,name_en,name_ar,name_bn,crop,age,qty,irrigation_group,notes,age_band,irrigation,water,place,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [$uid, $ref, $v['name_en'] ?? '', $v['name_ar'] ?? '', $v['name_bn'] ?? '', $v['crop'] ?? '', $v['age'] ?? '', (int)($v['qty'] ?? 1), $v['irrigation_group'] ?? '', $v['notes'] ?? '',
         $v['age_band'] ?? '', $v['irrigation'] ?? '', $v['water'] ?? '', $v['place'] ?? '', $v['created_at'] ?? now()]);
}
function plant_from_care(array $c): int
{
    $id = add_plant((int)$c['user_id'], ['crop' => $c['crop'], 'qty' => (int)$c['qty'], 'age_band' => $c['age'], 'irrigation' => $c['irrigation'], 'water' => $c['water'], 'created_at' => (int)$c['created_at']]);
    q('UPDATE care_trees SET plant_id = ? WHERE id = ?', [$id, $c['id']]);
    return $id;
}

const PLANTS_WITH_VARIETY = "SELECT p.*, COALESCE(v.variety,'') AS variety FROM garden_plants p
    LEFT JOIN garden_varieties v ON v.plant_id=p.id AND v.user_id=p.user_id WHERE p.user_id=?";
function plants_of(int $uid): array { return all(PLANTS_WITH_VARIETY.' ORDER BY p.id', [$uid]); }
/** The crops in this garden, used to put them first in member views. */
function user_crops(int $uid): array
{
    static $c = [];
    return $c[$uid] ??= array_column(all("SELECT crop, MIN(id) AS i FROM garden_plants WHERE user_id = ? AND crop <> '' GROUP BY crop ORDER BY i", [$uid]), 'crop');
}
function plant_of(int $uid, int $id): ?array { return $id > 0 ? one(PLANTS_WITH_VARIETY.' AND p.id=?', [$uid, $id]) : null; }

/** Match the same names and pictures as Daleeluk, independently of care
 * classifications. An ambiguous translation cannot choose a species. */
function plant_art_names(): array
{
    static $names=null;
    if ($names!==null) return $names;
    $names=[];
    $pictures=array_fill_keys(array_merge(...array_values(BOTANICAL_SHEETS)),true);
    foreach (page_crops() as $slug=>[$ar,$en]) {
        if (!isset($pictures[$slug])) continue;
        foreach (array_keys(site_languages()) as $lang) {
            $key=farm_name_key($lang==='ar'?$ar:tr_text($en,$lang));
            if ($key==='') continue;
            $names[$key]=isset($names[$key]) && $names[$key]!==$slug ? '' : $slug;
        }
    }
    // Short names used on drawings, including illustrated spices without guides.
    foreach ($pictures as $slug=>$_) $names[$slug] ??= $slug;
    foreach ([
        'cherry'=>'cherries|كرز', 'hazelnut'=>'hazelnuts|بندق',
        'pecan'=>'pecans|american pecan|american pecans|carya illinoinensis|بيكان|بيكان أمريكي|بيكان الأمريكي|جوز البيكان الأمريكي',
        'pistachio'=>'pistachios|فستق', 'loquat'=>'loquats|بشملة|اسكدنيا|eriobotrya japonica',
        'kiwi'=>'kiwis|kiwi fruit', 'mulberry'=>'mulberries|توت', 'cinnamon'=>'قرفة', 'cardamom'=>'هيل|هال',
        'bean'=>'beans', 'beet'=>'beets|بنجر', 'squash'=>'قرع|كوسا', 'watermelon'=>'بطيخ|جح',
    ] as $slug=>$aliases) {
        foreach (explode('|',$aliases) as $alias) $names[farm_name_key($alias)] ??= $slug;
    }
    return $names;
}

/** Only a display match. The selected crop, care rules and garden records stay unchanged. */
function plant_display_crop(array $plant): string
{
    $crop=$plant['crop']??'';
    if (isset(page_crops()[$crop])) return $crop;
    $names=plant_art_names();
    foreach (['name_en','name_ar','name_bn'] as $field) {
        $key=farm_name_key($plant[$field]??'');
        if (!empty($names[$key])) return $names[$key];
    }
    // Keep the importer's exact botanical aliases and variety handling. Only
    // use the match for display, never to assign a plant or change its care.
    $match=farm_match_plant($plant)[2]??'';
    if ($match!=='') return $match;
    return in_array($crop,['veg','orn'],true)?$crop:'other';
}

function plant_art(array $plant): string { return crop_art(plant_display_crop($plant)); }

/** Keep the underlying inventory in insertion order for imports and map operations.
 *  Group cards by species even when individual varieties have different names. */
function plants_by_type(array $plants): array
{
    $types = $refs = [];
    foreach ($plants as $p) {
        $crop = plant_display_crop($p);
        $type = crop_name($crop) ?: $crop;
        if (in_array($crop, ['other', 'veg', 'orn'], true)) {
            $name = farm_first_name($p, [plant_name_field(), 'name_en', 'name_ar', 'name_bn']);
            $type = farm_name_key($name) ?: $type;
        }
        $types[] = ascii_digits($type);
        // Sort each numeric part of a reference (L2-T03, L2-T10, L10-T1).
        $refs[] = preg_replace('/(?<![0-9])0+(?=[0-9])/', '', ascii_digits($p['plant_ref']));
    }
    $ids = array_column($plants, 'id');
    array_multisort($types, SORT_NATURAL | SORT_FLAG_CASE, $refs, SORT_NATURAL | SORT_FLAG_CASE, $ids, SORT_NUMERIC, $plants);
    return $plants;
}

/** The three existing editable name fields. Other languages use the general name. */
function plant_name_field(): string
{
    return match (lang()) { 'ar'=>'name_ar', 'bn'=>'name_bn', default=>'name_en' };
}

/** Name in the reader's language, else any name given, else the crop. */
function plant_name(array $p): string
{
    $k = plant_name_field();
    if (($p[$k] ?? '') !== '') return $p[$k];
    if ($p['crop'] !== '') return crop_name($p['crop']);
    foreach (['name_en', 'name_ar', 'name_bn', 'plant_ref'] as $k) if ($p[$k] !== '') return $p[$k];
    return '';
}
/** Known facts about a plant, in words. Used on its page and, with consent, on a question. */
function plant_facts(array $p): array
{
    $f = [L('العدد', 'Quantity') => plants_text((int)$p['qty'])];
    if ($v=plant_variety($p)) $f[L('الصنف','Variety')]=$v['name'];
    $age = $p['age'] !== '' ? $p['age'] : (ages()[$p['age_band']] ?? '');
    if ($age !== '') $f[L('العمر', 'Age')] = $age;
    if (isset(irrigations()[$p['irrigation']])) $f[L('الري', 'Irrigation')] = irrigations()[$p['irrigation']][0];
    if (isset(waters()[$p['water']])) $f[L('مصدر الماء', 'Water source')] = waters()[$p['water']];
    if ($p['place'] !== '') $f[L('المكان', 'Place')] = $p['place'];
    if ($group=farm_group_label($p)) $f[L('مجموعة الاحتياج المائي', 'Water needs group')] = $group;
    return $f;
}

/* ---------- care tasks for this month ---------- */
/** [[key, type, text], ...] for a crop and month. The key is stable, so "done" is remembered. */
function care_items(string $crop, int $month): array
{
    $out = [];
    foreach (care_rules()[$crop] ?? [] as [$type, $months, $ar, $en]) if (in_array($month, $months, true)) $out[] = ['key' => substr(md5($type . $en), 0, 10), 'type' => $type, 'text' => L($ar, $en)];
    return $out;
}
function care_state(int $uid): array
{
    $s = [];
    foreach (all('SELECT * FROM garden_care WHERE user_id = ? AND ym = ?', [$uid, date('Ym')]) as $r) $s[$r['crop'] . '/' . $r['task_key']] = $r;
    return $s;
}
function type_icon(string $type): string { return ['water' => 'drop', 'watering' => 'drop', 'prune' => 'leaf', 'pruning' => 'leaf', 'feed' => 'flask', 'feeding' => 'flask', 'nutrition' => 'flask', 'protect' => 'shield', 'harvest' => 'store', 'look' => 'note'][$type] ?? 'palm'; }

/**
 * What a member should do. Returns ['due' => [...], 'later' => [...], 'done' => [...]].
 * Joins dated garden tasks with this month's care for the crops they grow. $only limits it to one plant.
 */
function work_for(int $uid, ?array $only = null): array
{
    $today = date('Y-m-d'); $soon = date('Y-m-d', strtotime('+7 days'));
    $w = ['due' => [], 'later' => [], 'done' => []];
    $names = [];
    foreach (plants_of($uid) as $p) $names[$p['plant_ref']] = plant_name($p);
    $args = [$uid, $soon, strtotime($today)]; $sql = 'SELECT * FROM garden_tasks WHERE user_id = ? AND ((completed_at = 0 AND due_date <= ?) OR completed_at >= ?)';
    if ($only) { $sql .= ' AND plant_ref = ?'; $args[] = $only['plant_ref']; }
    foreach (all($sql . ' ORDER BY due_date, id LIMIT 60', $args) as $t) {
        $row = ['src' => 'task', 'id' => (int)$t['id'], 'type' => $t['category'], 'text' => garden_label($t, 'title'), 'for' => $names[$t['plant_ref']] ?? $t['plant_ref'], 'day' => $t['due_date'], 'note' => (string)$t['notes'], 'crop' => ''];
        $w[(int)$t['completed_at'] > 0 ? 'done' : ($t['due_date'] <= $today ? 'due' : 'later')][] = $row;
    }
    $state = care_state($uid);
    foreach ($only ? array_filter([$only['crop']]) : user_crops($uid) as $crop) {
        foreach (care_items($crop, (int)date('n')) as $c) {
            $s = $state[$crop . '/' . $c['key']] ?? null;
            $row = ['src' => 'care', 'id' => $crop . '/' . $c['key'], 'type' => $c['type'], 'text' => $c['text'], 'for' => crop_name($crop), 'day' => '', 'note' => '', 'crop' => $crop];
            if ($s && $s['state'] === 'done') $w['done'][] = $row;
            elseif ($s && $s['until_day'] > $today) $w['later'][] = ['day' => $s['until_day']] + $row;
            else $w['due'][] = $row;
        }
    }
    foreach ($w as $k => $rows) $w[$k] = join_same($rows);
    return $w;
}

/** The same care advice for several crops is one task that names them all. */
function join_same(array $rows): array
{
    $out = [];
    foreach ($rows as $r) {
        $k = $r['src'] === 'care' ? 'c' . $r['text'] . $r['day'] : 't' . $r['id'];
        if (isset($out[$k])) { $out[$k]['id'] .= ',' . $r['id']; $out[$k]['for'] .= L('، ', ', ') . $r['for']; }
        else $out[$k] = $r;
    }
    return array_values($out);
}

function task_html(array $t, string $back, bool $done = false): string
{
    $f = csrf_field() . '<input type="hidden" name="src" value="' . $t['src'] . '"><input type="hidden" name="id" value="' . e((string)$t['id']) . '"><input type="hidden" name="back" value="' . e($back) . '">';
    $h = '<article class="task' . ($done ? ' done' : '') . '"><span class="ico">' . icon($done ? 'check' : type_icon($t['type'])) . '</span><div><h3 dir="auto">' . e($t['text']) . '</h3><p class="meta">' . e($t['for']);
    if ($t['src'] === 'care') $h .= ($t['for'] !== '' ? ' · ' : '') . e($t['day'] !== '' ? due_text($t['day']) : L('خلال هذا الشهر', 'This month'));
    else $h .= ($t['for'] !== '' ? ' · ' : '') . '<span class="' . (!$done && $t['day'] < date('Y-m-d') ? 'late' : '') . '">' . e($done ? L('أُنجزت', 'Done') : due_text($t['day'])) . '</span>';
    $h .= '</p></div>';
    if ($done) return $h . '<form class="actions" method="post" action="' . e(url('/garden/do')) . '">' . $f . '<button class="link" name="act" value="undo">' . e(L('تراجع', 'Undo')) . '</button></form></article>';
    $h .= '<form class="actions" method="post" action="' . e(url('/garden/do')) . '">' . $f . '<button class="btn small" name="act" value="done">' . icon('check') . e(L('تم', 'Done')) . '</button><button class="btn ghost small" name="act" value="later">' . e($t['src'] === 'care' ? L('ذكّرني بعد أسبوع', 'Remind me in a week') : L('أجّل إلى الغد', 'Move to tomorrow')) . '</button></form>';
    $why = $t['src'] === 'care' ? care_reason($t['crop'], $t['type']) : $t['note'];
    if (trim($why) !== '') $h .= '<details class="more"><summary>' . e($t['src'] === 'care' ? L('لماذا وكيف؟', 'Why and how?') : L('ملاحظات', 'Notes')) . '</summary>' . nl2p($why) . ($t['crop'] !== '' && isset(page_crops()[$t['crop']]) ? '<a class="link" href="' . e(url('/crops/' . $t['crop'])) . '">' . e(sprintf(L('دليل %s', '%s guide'), crop_name($t['crop']))) . '</a>' : '') . '</details>';
    return $h . '</article>';
}
/** The matching paragraph of the crop guide. */
function care_reason(string $crop, string $type): string
{
    $sec = ['water' => 'watering', 'prune' => 'pruning', 'feed' => 'feeding'][$type] ?? '';
    $r = $sec !== '' ? one('SELECT * FROM crop_sections WHERE crop = ? AND section = ?', [$crop, $sec]) : null;
    if ($r && !knowledge_visible(knowledge_meta('crop',$crop.'-'.$sec))) $r = null;
    if ($r) return pick($r, 'body');
    return $type === 'protect' ? L('الفحص المبكر يتيح لك التصرف قبل انتشار المشكلة. صوّر أي علامة غريبة واستخدم «شخّص».', 'Checking early lets you act before a problem spreads. Photograph anything unusual and use Diagnose.') : '';
}

/** Done, postpone and undo, for both kinds of task. */
function h_garden_do(): void
{
    header('Cache-Control: private, no-store');
    $uid = garden_current((int)require_login()['id']);
    if (!is_post()) redirect('/');
    csrf_check();
    $act = post('act'); $id = post('id');
    if (post('src') === 'task') {
        $t = one('SELECT * FROM garden_tasks WHERE user_id = ? AND id = ?', [$uid, (int)$id]);
        if ($t && in_array($act, ['done', 'undo'], true)) q('UPDATE garden_tasks SET completed_at = ? WHERE user_id = ? AND id = ?', [$act === 'done' ? now() : 0, $uid, (int)$id]);
        if ($t && $act === 'later') q('UPDATE garden_tasks SET due_date = ? WHERE user_id = ? AND id = ?', [date('Y-m-d', strtotime('+1 day')), $uid, (int)$id]);
    } else foreach (array_slice(explode(',', $id), 0, 20) as $one) {
        if (!preg_match('~^([a-z]+)/([0-9a-f]{10})$~D', $one, $m) || !in_array($m[1], user_crops($uid), true) || !in_array($m[2], array_column(care_items($m[1], (int)date('n')), 'key'), true)) continue;
        q('DELETE FROM garden_care WHERE user_id = ? AND crop = ? AND ym = ? AND task_key = ?', [$uid, $m[1], date('Ym'), $m[2]]);
        if ($act === 'done' || $act === 'later') q('INSERT INTO garden_care (user_id,crop,ym,task_key,state,until_day,updated_at) VALUES (?,?,?,?,?,?,?)', [$uid, $m[1], date('Ym'), $m[2], $act, $act === 'later' ? date('Y-m-d', strtotime('+7 days')) : '', now()]);
    }
    if ($act === 'done') flash('ok', L('أحسنت، سجّلنا إنجاز المهمة.', 'Well done. The task is recorded.'));
    if ($act === 'later') flash('ok', L('أجّلنا المهمة.', 'The task is postponed.'));
    redirect(safe_next(post('back', '/')));
}

/* ---------- my plants ---------- */
function plant_cards(array $plants, int $current = 0): string
{
    $h = '';
    foreach ($plants as $p) {
        $next = work_for((int)$p['user_id'], $p)['due'][0]['text'] ?? '';
        $variety = plant_variety($p)['name']??'';
        $ref = $p['plant_ref'] !== plant_name($p) ? '<bdi>' . e($p['plant_ref']) . '</bdi> · ' : '';
        $h .= '<a class="plantcard" href="' . e(url('/garden/plant/' . $p['id'])) . '"' . ((int)$p['id'] === $current ? ' aria-current="page"' : '') . '><span class="ico">' . plant_art($p) . '</span><span class="grow"><b dir="auto">' . e(plant_name($p)) . '</b><span class="sub">' . $ref . e(implode(' · ', array_filter([$variety, plants_text((int)$p['qty']), $p['place']]))) . '</span>'
            . ($next !== '' ? '<span class="next">' . e($next) . '</span>' : '') . '</span></a>';
    }
    return $h;
}

/** Older Care calendar entries that may repeat a plant already listed. The grower decides. */
function pending_merges(int $uid): array { return all('SELECT * FROM care_trees WHERE user_id = ? AND plant_id = 0 ORDER BY id', [$uid]); }

function garden_merge(int $uid): never
{
    $c = one('SELECT * FROM care_trees WHERE id = ? AND user_id = ? AND plant_id = 0', [(int)post('id'), $uid]);
    if ($c) {
        $p = plant_of($uid, (int)post('into'));
        if ($p && $p['crop'] === $c['crop']) {
            // Fill only what is missing; the garden inventory wins where both have a value.
            q('UPDATE garden_plants SET age_band = ?, irrigation = ?, water = ? WHERE id = ? AND user_id = ?', [$p['age_band'] ?: $c['age'], $p['irrigation'] ?: $c['irrigation'], $p['water'] ?: $c['water'], $p['id'], $uid]);
            q('UPDATE care_trees SET plant_id = ? WHERE id = ?', [$p['id'], $c['id']]);
        } elseif (post('into') === 'new') plant_from_care($c);
        flash('ok', t('saved'));
    }
    redirect('/garden');
}

function garden_plants_home(int $uid, ?array $profile): string
{
    $plants = plants_by_type(plants_of($uid));
    return view('my_plants', ['uid' => $uid, 'plants' => $plants, 'profile' => $profile, 'merges' => pending_merges($uid), 'total' => array_sum(array_map(fn($p) => (int)$p['qty'], $plants)),
        'overdue' => (int)val('SELECT COUNT(*) FROM garden_tasks WHERE user_id=? AND completed_at=0 AND due_date<?', [$uid, date('Y-m-d')]),
        'open' => (int)val('SELECT COUNT(*) FROM garden_tasks WHERE user_id=? AND completed_at=0', [$uid]),
        'changes' => count(garden_changes($uid, garden_forecast($uid)))]);
}

function log_kinds(): array
{
    return ['watering' => L('ري', 'Watering'), 'feeding' => L('تسميد', 'Feeding'), 'pruning' => L('تقليم', 'Pruning'), 'harvest' => L('حصاد', 'Harvest'), 'look' => L('ملاحظة', 'Something I noticed')];
}

/** Everything that happened to one plant, newest first. */
function plant_history(int $uid, array $p, int $limit = 20): array
{
    if ((int)$p['user_id'] !== $uid) return [];
    $owner = garden_owner_id($uid);
    $h = [];
    foreach (all('SELECT * FROM garden_log WHERE user_id = ? AND plant_id = ? ORDER BY day DESC, id DESC LIMIT 40', [$uid, $p['id']]) as $r) $h[] = [strtotime($r['day']) + min(86399, (int)$r['id']), log_kinds()[$r['kind']] ?? $r['kind'], (string)$r['note'], '', (int)$r['id']];
    foreach (all('SELECT * FROM garden_tasks WHERE user_id = ? AND plant_ref = ? AND completed_at > 0 ORDER BY completed_at DESC LIMIT 20', [$uid, $p['plant_ref']]) as $r) $h[] = [(int)$r['completed_at'], L('مهمة منجزة', 'Task done'), garden_label($r, 'title'), '', 0];
    foreach (all('SELECT * FROM diagnoses WHERE user_id = ? AND plant_id = ? ORDER BY id DESC LIMIT 20', [$owner, $p['id']]) as $r) $h[] = [(int)$r['created_at'], L('فحص بالصورة', 'Photo check'), (json_decode((string)$r['result'], true)['diagnosis'] ?? '') ?: L('بانتظار خبير', 'Waiting for an expert'), '/heal/' . $r['id'], 0];
    foreach (all("SELECT * FROM questions WHERE user_id = ? AND plant_id = ? AND status = 'visible' ORDER BY id DESC LIMIT 20", [$owner, $p['id']]) as $r) $h[] = [(int)$r['created_at'], L('سؤال', 'Question'), $r['title'], '/questions/' . $r['id'], 0];
    if ($p['crop'] !== '') foreach (all("SELECT * FROM garden_care WHERE user_id = ? AND crop = ? AND state = 'done' ORDER BY updated_at DESC LIMIT 20", [$uid, $p['crop']]) as $r)
        foreach (care_items($p['crop'], (int)substr($r['ym'], 4)) as $c) if ($c['key'] === $r['task_key']) $h[] = [(int)$r['updated_at'], L('عناية الشهر', 'Monthly care'), $c['text'], '', 0];
    $h[] = [(int)$p['created_at'], L('أُضيفت إلى نباتاتي', 'Added to My plants'), '', '', 0];
    usort($h, fn($a, $b) => $b[0] <=> $a[0]);
    return array_slice($h, 0, $limit);
}

function h_plant(int $id): void
{
    header('Cache-Control: private, no-store');
    $uid = garden_current((int)require_login()['id']);
    $p = plant_of($uid, $id);
    if (!$p) { not_found(); return; }
    if (is_post()) {
        csrf_check();
        if (post('act') === 'log' && isset(log_kinds()[post('kind')]) && garden_date_ok(post('day')) && post('day') <= date('Y-m-d')) {
            garden_limit('garden_log', $uid, 5000, 'plants');
            ins('INSERT INTO garden_log (user_id,plant_id,kind,day,note,created_at) VALUES (?,?,?,?,?,?)', [$uid, $id, post('kind'), post('day'), garden_value('note', 1000), now()]);
            flash('ok', L('أضفناه إلى سجل النبتة.', 'Added to this plant’s history.'));
        } elseif (post('act') === 'unlog') q('DELETE FROM garden_log WHERE id = ? AND user_id = ? AND plant_id = ?', [(int)post('id'), $uid, $id]);
        redirect('/garden/plant/' . $id);
    }
    $lab = one('SELECT measured FROM garden_lab WHERE user_id = ? ORDER BY measured DESC LIMIT 1', [$uid]);
    page(plant_name($p), view('plant', ['p' => $p, 'work' => work_for($uid, $p), 'history' => plant_history($uid, $p), 'plants' => plants_by_type(plants_of($uid)), 'lab' => $lab,
        'rhythm' => $p['irrigation'] !== '' ? water_rhythm($p['irrigation'], (int)date('n')) : null]), ['noindex' => true]);
}

/** "What do you grow?" Used right after joining and from All pages. Ticking adds a plant; clearing removes only untouched ones. */
function h_my_crops(): void
{
    $uid = garden_current((int)require_login()['id']);
    if (is_post()) {
        csrf_check();
        $have = array_column(all("SELECT DISTINCT crop FROM garden_plants WHERE user_id = ? AND crop <> ''", [$uid]), 'crop');
        $tg = post('toggle');
        if ($tg !== '') {
            if (isset(page_crops()[$tg])) {
                if (in_array($tg,$have,true)) {
                    if (!isset($_POST['from_guide'])) drop_crop($uid,$tg);
                } else {
                    try {
                        $variety=variety_input($tg);
                        garden_tx(static function () use ($uid,$tg,$variety) {
                            $plant=add_plant($uid,['crop'=>$tg,'qty'=>0]);
                            save_plant_variety($uid,$plant,$tg,$variety);
                        });
                    } catch (DomainException $e) { flash('err',$e->getMessage()); }
                }
            }
            redirect(safe_next(post('back', '/my-crops')));
        }
        $want = array_values(array_filter((array)($_POST['crops'] ?? []), fn($c) => is_string($c) && isset(crops()[$c]) && $c !== 'other'));
        foreach (array_diff($want, $have) as $c) add_plant($uid, ['crop' => $c, 'qty' => 0]);
        $kept = 0;
        foreach (array_diff($have, $want) as $c) if (!drop_crop($uid, $c)) $kept++;
        flash('ok', $kept ? L('حفظنا اختيارك. أبقينا النباتات التي سجّلت لها تفاصيل؛ احذفها من صفحتها إن أردت.', 'Saved. We kept plants that already have details; remove them from their own page if you want to.') : t('saved'));
        redirect(safe_next(post('back', '/my-crops')));
    }
    page(L('ماذا تزرع؟', 'What do you grow?'), garden_switcher($uid) . view('grow', ['mine' => user_crops($uid), 'back' => '/garden']), ['noindex' => true]);
}
/** Remove a crop only when nothing was recorded for it. */
function drop_crop(int $uid, string $crop): bool
{
    $ok = true;
    foreach (all('SELECT * FROM garden_plants WHERE user_id = ? AND crop = ?', [$uid, $crop]) as $p) {
        $used = (int)$p['qty'] !== 0 || val('SELECT 1 FROM garden_varieties WHERE user_id=? AND plant_id=?',[$uid,$p['id']]) || (string)$p['notes'] !== '' || count(plant_history($uid, $p, 3)) > 1 || val('SELECT COUNT(*) FROM garden_plans WHERE plant_id = ?', [$p['id']]) || val('SELECT COUNT(*) FROM garden_map WHERE plant_id = ?', [$p['id']]);
        if ($used) $ok = false; else delete_plant($uid, (int)$p['id']);
    }
    if (!$ok) flash('info', L('لهذا المحصول تفاصيل مسجّلة، فأبقيناه في نباتاتك.', 'This crop has recorded details, so we kept it in your plants.'));
    return $ok;
}
function delete_plant(int $uid, int $id): void
{
    // Check membership before unlinking account-level records. A plant in a
    // different garden may belong to this same member.
    if (!plant_of($uid, $id)) return;
    $owner = garden_owner_id($uid);
    foreach (['garden_varieties', 'garden_map', 'garden_plans', 'garden_log'] as $t) q("DELETE FROM $t WHERE user_id = ? AND plant_id = ?", [$uid, $id]);
    q('UPDATE diagnoses SET plant_id = 0 WHERE user_id = ? AND plant_id = ?', [$owner, $id]);
    q('UPDATE questions SET plant_id = 0 WHERE user_id = ? AND plant_id = ?', [$owner, $id]);
    q('DELETE FROM garden_plants WHERE user_id = ? AND id = ?', [$uid, $id]);
}
