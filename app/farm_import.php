<?php
declare(strict_types=1);

require_once __DIR__.'/farm_json.php';
require_once __DIR__.'/farm_pdf.php';
require_once __DIR__.'/farm_reconcile.php';

// Map exports can repeat the same plants across a master, sections and a JSON inventory.
function farm_combine(array $inventory, array $sections): array
{
    $byRef = $cells = [];
    $source = $inventory ?: $sections;
    $same = L('تختلف المعرّفات أو الأسماء أو الأعمار أو المواقع بين الملفات. اختر نسخة واحدة متوافقة.',
        'The files disagree on plant IDs, names, ages, quantities or cells. Choose a matching set.');
    foreach ($source as $p) {
        if ($p['kind'] !== 'plant') continue;
        $key = mb_strtolower($p['ref']);
        garden_require(!isset($byRef[$key]) || $byRef[$key] === $p, $same);
        garden_require(!isset($cells[$p['cell']]) || $cells[$p['cell']] === $key, $same);
        $byRef[$key] = $p;
        $cells[$p['cell']] = $key;
    }
    if ($inventory) {
        foreach ($sections as $p) {
            $record = $byRef[mb_strtolower($p['ref'])] ?? [];
            foreach (['ref','cell','name_en','age','qty'] as $field) {
                garden_require(($record[$field] ?? '') === ($p[$field] ?? ''), $same);
            }
        }
    }
    garden_require($byRef && count($byRef) <= 96, L('اختر مخططاً يضم من 1 إلى 96 نبتة.', 'Choose a plan with 1 to 96 plant records.'));
    // Use the same bounds, ID checks and type checks for extracted tables as for inventory files.
    return $inventory ?: farm_json_records(garden_json(array_values($byRef)));
}

function farm_files(array $files, bool $allowSketch = false, ?array &$missingParts = null): array
{
    $error = L('اختر ملف JSON أو مخطط بيدار بصيغة PDF أو ZIP. الحد الأقصى 12 ملفاً و5 ميغابايت إجمالاً.',
        'Choose a garden JSON file, a Bidar map PDF or a ZIP of map PDFs. Up to 12 files and 5 MB in total.');
    $names = $files['name'] ?? [];
    $many = is_array($names);
    if (!$many) $names = [$names];
    garden_require(count($names) > 0 && count($names) <= 12 && array_is_list($names), $error);
    $inventory = $sections = $physical = [];
    $missingParts = $pages = [];
    $hasBundle = false;
    $book = null;
    $total = 0;
    foreach ($names as $i => $name) {
        $tmp = $many ? ($files['tmp_name'][$i] ?? null) : ($files['tmp_name'] ?? null);
        $code = $many ? ($files['error'][$i] ?? null) : ($files['error'] ?? null);
        garden_require($code === UPLOAD_ERR_OK && is_string($name) && is_string($tmp) && is_uploaded_file($tmp)
            && ($size = filesize($tmp)) > 0 && ($total += $size) <= 5000000, $error);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $header = file_get_contents($tmp, false, null, 0, 5);
        if ($ext === 'json') {
            garden_require(!$inventory, L('اختر ملف JSON واحداً.', 'Choose only one JSON inventory.'));
            $inventory = farm_json_records((string)file_get_contents($tmp));
            continue;
        }
        if ($ext === 'zip' && str_starts_with($header, "PK\x03\x04")) {
            $rows = farm_zip_rows($tmp);
            $hasBundle = true;
        } elseif ($header === '%PDF-') {
            $rows = farm_pdf_records((string)file_get_contents($tmp),$coverage);
            if (!$rows && $allowSketch && count($names) === 1) return [];
            if ($rows && $coverage!==null) {
                $book ??= $coverage;
                farm_pdf_check($coverage['title']===$book['title'] && $coverage['total']===$book['total']);
                array_push($pages,...$coverage['parts']);
            }
            if (array_diff(array_column($rows,'kind'), ['plant'])) {
                $layout = farm_json_records(garden_json($rows));
                garden_require(!$physical || farm_same_layout($physical,$layout), L('اختر مخططاً ميدانياً واحداً.', 'Choose one physical master plan.'));
                $physical = $layout;
                $rows = array_values(array_filter($layout, fn($r) => $r['kind'] === 'plant'));
            }
        } else {
            garden_require(false, $error);
        }
        garden_require(!empty($rows), L('تعذّرت قراءة مخطط الزراعة في هذا الملف. جرّب رفع الرسم عبر مساعد بيدار أو اختر ملف الجرد JSON.',
            'We couldn’t read a planting layout in this file. Try the drawing in Bidar Assistant or choose a JSON inventory.'));
        array_push($sections, ...$rows);
    }
    if ($book && !$inventory && !$physical && !$hasBundle) {
        $missingParts = array_values(array_diff(range(1,$book['total']),$pages));
    }
    // A full inventory carries translations and site details that a printed table may lack.
    // When the JSON is only a plant list, retain the accompanying master's landmarks as well.
    if ($inventory && $physical && !array_diff(array_column($inventory,'kind'),['plant','species','group'])) {
        farm_combine($inventory,$sections);
        $byRef = array_column(array_filter($inventory,fn($r)=>$r['kind']==='plant'),null,'ref');
        farm_pdf_check(count($byRef)===count(array_filter($physical,fn($r)=>$r['kind']==='plant')));
        foreach ($physical as &$p) if ($p['kind']==='plant') {
            $p = array_intersect_key($byRef[$p['ref']],array_flip(['name_ar','name_bn','irrigation_group','crop','notes'])) + $p;
        }
        unset($p);
        return $physical;
    }
    return farm_combine($inventory ?: $physical, $sections);
}

// Drafts live only in this member's session. Never echo raw uploads or post plant fields back from the browser.
function farm_preview(int $uid, array $records, array $missingParts = []): never
{
    $_SESSION['farm_preview'] = ['uid'=>$uid, 'token'=>bin2hex(random_bytes(16)), 'expires'=>now()+1200, 'records'=>$records, 'missingParts'=>$missingParts];
    redirect('/garden/import?review=1');
}

function farm_saved_layout(int $uid, ?int &$savedAt = null): array
{
    try { $row = one('SELECT layout_json,created_at FROM garden_farm_layouts WHERE user_id=?', [$uid]); }
    catch (PDOException $e) {
        if (chat_missing_table($e)) return [];
        throw $e;
    }
    if (!$row) return [];
    $savedAt = (int)$row['created_at'];
    return json_decode($row['layout_json'], true, 8, JSON_THROW_ON_ERROR);
}

function farm_storage(): void
{
    // Keep DDL separate from the import transaction. Existing installations need no ALTER.
    $tail = db_driver()==='mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    db()->exec("CREATE TABLE IF NOT EXISTS garden_farm_layouts (
        user_id INT NOT NULL PRIMARY KEY, layout_json MEDIUMTEXT NOT NULL, created_at INT NOT NULL
    )$tail");
}

function farm_review(int $uid, array $records): array
{
    $current = $taken = $mapped = [];
    $plants = plants_of($uid);
    foreach ($plants as $p) $current[mb_strtolower($p['plant_ref'])][] = $p;
    foreach (garden_landmarks($uid) as $r) $taken[chat_cell((int)$r['x'], (int)$r['y'])] = true;
    foreach (all('SELECT plant_id,x,y FROM garden_map WHERE user_id=?', [$uid]) as $r) {
        $cell = chat_cell((int)$r['x'], (int)$r['y']);
        $taken[$cell] = true;
        $mapped[$r['plant_id']] = $cell;
    }
    $actions = $conflicts = $kept = [];
    $new = $unchanged = $filled = 0;
    $site = null;
    $physical = false;
    foreach ($records as $p) {
        if ($p['kind'] === 'site') $site = $p;
        if (in_array($p['kind'],['species','group'],true)) continue;
        if ($p['kind'] !== 'plant') { $physical = true; continue; }
        $ref = $p['ref'];
        $cell = $p['cell'];
        $match = $current[mb_strtolower($ref)] ?? [];
        $old = $match[0] ?? null;
        $id = (int)($old['id'] ?? 0);
        $was = $mapped[$id] ?? null;
        $conflict = count($match) > 1 || ($was === null && isset($taken[$cell]));
        if ($was && $was !== $cell) $kept[] = "$ref · $was";
        $missing = [];
        if ($old) {
            // A second import may supply the multilingual names and metadata absent from a PDF.
            foreach (['name_en','name_ar','name_bn','age','crop','place','irrigation_group','notes'] as $field) {
                $value = $p[$field] ?? '';
                if ($value === '') continue;
                if (($old[$field] ?? '') === '' ||
                    ($field==='irrigation_group' && farm_group_info($old)['source']==='suggested' && farm_group_info($p)['source']==='recorded')) $missing[$field] = $value;
                elseif (in_array($field,['name_en','name_ar','name_bn','age','crop','place'],true)
                    && $old[$field] !== $value) $conflict = true;
            }
            if ($old['plant_ref'] !== $ref || (int)$old['qty'] !== $p['qty']) $conflict = true;
        }
        if ($conflict) { $conflicts[] = "$ref · $cell"; continue; }
        if ($old && $was && !$missing) { $unchanged++; continue; }
        if ($old) $filled++; else $new++;
        $actions[] = ['id'=>$id, 'record'=>$p, 'addCell'=>!$was, 'missing'=>$missing];
    }
    if (count($plants) + $new > 1000) $conflicts[] = L('لا توجد مساحة كافية في سجل النباتات.', 'Your inventory would exceed 1,000 records.');
    $saved = $physical ? farm_saved_layout($uid) : [];
    $replaceLayout = $saved && farm_source_upgrade($saved,$records);
    if ($saved && !$replaceLayout && !farm_same_layout($saved,$records)) {
        $conflicts[] = L('لديك مخطط ميداني مختلف. راجعه في خريطة الحديقة أولاً.',
            'A different physical plan is already saved. Review it on your garden map first.');
    }
    $saveLayout = $physical && (!$saved || $replaceLayout);
    $createProfile = $site && !val('SELECT 1 FROM garden_profiles WHERE user_id=?', [$uid]);
    return compact('actions','new','filled','unchanged','conflicts','kept','site','createProfile','physical','saveLayout','replaceLayout');
}

function farm_apply(int $uid, array $records): void
{
    if (array_diff(array_column($records, 'kind'), ['plant'])) farm_storage();
    garden_tx(function() use ($uid, $records) {
        chat_lock_map($uid);
        $review = farm_review($uid, $records);
        garden_require(!$review['conflicts'], L('تغيّرت الخريطة. راجع التعارضات قبل الحفظ.', 'The map changed. Review conflicts before saving.'));
        if ($review['createProfile']) {
            $site = $review['site'];
            q("INSERT INTO garden_profiles (user_id,name,location,elevation,soil,irrigation,updated_at) VALUES (?,?,?,?,'','',?)",
                [$uid,$site['name'],$site['locality'] ?? '',(string)($site['elevation_m'] ?? ''),now()]);
        }
        foreach ($review['actions'] as $action) {
            $p = $action['record'];
            $id = $action['id'];
            if (!$id) $id = add_plant($uid, ['plant_ref'=>$p['ref']] + $p);
            elseif ($action['missing']) {
                // Field names come only from the fixed list in farm_review. Preserve values added since preview.
                foreach ($action['missing'] as $field => $value) {
                    if ($field==='irrigation_group') {
                        q("UPDATE garden_plants SET irrigation_group=? WHERE id=? AND user_id=? AND (irrigation_group='' OR irrigation_group LIKE 'Suggested · %')", [$value,$id,$uid]);
                    } else q("UPDATE garden_plants SET $field=? WHERE id=? AND user_id=? AND ($field='' OR $field IS NULL)", [$value,$id,$uid]);
                }
            }
            if ($action['addCell']) {
                q('INSERT INTO garden_map (user_id,plant_id,x,y,zone_id) VALUES (?,?,?,?,0)',
                    [$uid,$id,ord($p['cell'][0])-64,(int)$p['cell'][1]]);
            }
        }
        if ($review['replaceLayout']) {
            q('UPDATE garden_farm_layouts SET layout_json=?,created_at=? WHERE user_id=?', [garden_json($records),now(),$uid]);
        } elseif ($review['saveLayout']) {
            q('INSERT INTO garden_farm_layouts (user_id,layout_json,created_at) VALUES (?,?,?)', [$uid,garden_json($records),now()]);
        }
    });
}

function h_farm_import(): void
{
    header('Cache-Control: private, no-store');
    $uid = (int)require_login()['id'];
    if (is_post()) csrf_check();
    $draft = $_SESSION['farm_preview'] ?? [];
    if ($draft && ($draft['uid'] !== $uid || $draft['expires'] <= now())) {
        unset($_SESSION['farm_preview']);
        $draft = [];
    }
    $error = '';
    $review = null;
    $records = [];
    $expired = L('انتهت المعاينة. اختر الملفات من جديد.', 'This preview is no longer active. Choose the files again.');
    try {
        if (is_post()) {
            if (post('act') === 'preview') {
                $records = farm_files($_FILES['files'] ?? [],false,$missingParts);
                farm_preview($uid,$records,$missingParts);
            }
            if (post('act') === 'reconcile') {
                $source = farm_saved_layout($uid);
                garden_require((bool)$source,$expired);
                farm_preview($uid, farm_enrich($source));
            }
            if (post('act') === 'forget') {
                garden_require(post('confirm') === '1' && farm_saved_layout($uid, $savedAt) && $savedAt === garden_integer('saved'));
                q('DELETE FROM garden_farm_layouts WHERE user_id=? AND created_at=?', [$uid,garden_integer('saved')]);
                flash('ok', L('حُذف المخطط الميداني فقط.', 'Removed the physical plan. Your inventory and grid are unchanged.'));
                redirect('/garden/layout');
            }
            garden_require($draft && hash_equals($draft['token'],post('token')), $expired);
            if (post('act') === 'cancel') {
                unset($_SESSION['farm_preview']);
                redirect('/garden/import');
            }
            garden_require(post('act') === 'apply' && post('reviewed') === '1',
                L('راجع المخطط أولاً.', 'Review the plan before saving.'));
            farm_apply($uid, $draft['records']);
            unset($_SESSION['farm_preview']);
            flash('ok',L('حُفظ المخطط في خريطتك وسجل نباتاتك.', 'Plan saved to your map and plant inventory.'));
            redirect('/garden/layout');
        }
        if (qs('review') === '1') {
            garden_require((bool)$draft, $expired);
            $records = $draft['records'];
            $review = farm_review($uid, $records);
        }
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        if (!in_array((string)$e->getCode(), ['23000','23505'], true)) throw $e;
        $error = L('تغيّرت الخريطة. أعد المعاينة.', 'Your map changed. Preview the files again.');
    }
    page(L('استيراد مخطط المزرعة','Import a farm plan'),
        view('farm_import',compact('uid','draft','records','review','error')), ['noindex'=>true, 'back'=>'/garden/layout']);
}
