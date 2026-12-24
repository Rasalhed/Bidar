<?php
declare(strict_types=1);

// Compare stable plant-to-position links separately from optional metadata and inferred groups.
function farm_source_positions(array $records): array
{
    $links = [];
    foreach ($records as $p) if ($p['kind'] === 'plant') $links[$p['ref']] = [$p['cell'], $p['position'] ?? ''];
    ksort($links);
    return $links;
}

// Keep explicit locations separate from inferred row positions. A plant and a
// position may share a reference, so match on both kind and reference.
function farm_geometry(array $records): array
{
    $geometry = [];
    foreach ($records as $r) {
        $key = $r['kind'].':'.$r['ref'];
        if (isset($r['x'],$r['y'])) $geometry[$key] = ['x'=>$r['x'],'y'=>$r['y']];
        if (isset($r['points']) || isset($r['width'])) $geometry[$key] = array_intersect_key($r,['points'=>1,'width'=>1]);
    }
    return $geometry;
}

// Replace only the traced coordinates in the original record order. Requiring
// the same site, references, links and metadata prevents partial inventories
// from replacing a physical drawing or restoring a deleted inventory plant.
function farm_geometry_review(int $uid, array $saved, array $records): ?array
{
    $before = farm_geometry($saved);
    $after = farm_geometry($records);
    if ($before==$after || count($saved)!==count($records)) return null;
    $incoming = [];
    foreach ($records as $r) $incoming[$r['kind'].':'.$r['ref']] = $r;
    $layout = $geometry = [];
    foreach ($saved as $r) {
        $key = $r['kind'].':'.$r['ref'];
        if (!isset($incoming[$key])) return null;
        $prior = $before[$key] ?? [];
        $next = $after[$key] ?? [];
        $base = array_diff_key($r,$prior);
        $candidate = array_diff_key($incoming[$key],$next);
        ksort($base);
        ksort($candidate);
        if (garden_json($base)!==garden_json($candidate)) return null;
        if ($prior!=$next) {
            $geometry[] = ['kind'=>$r['kind'],'ref'=>$r['ref'],'from'=>$prior,'to'=>$next];
            $r = array_diff_key($r,$prior) + $next;
        }
        $layout[] = $r;
    }
    $stamp = garden_map_option($uid,'scene')['stamp'] ?? '';
    $token = hash('sha256',garden_json(['geometry',$uid,$saved,$records,$stamp]));
    return [
        'site'=>array_values(array_filter($saved,fn($r)=>$r['kind']==='site'))[0] ?? null,
        'physical'=>true,'saveLayout'=>true,'replaceLayout'=>true,'createProfile'=>false,
        'actions'=>[],'conflicts'=>[],'kept'=>[],'new'=>0,'filled'=>0,
        'unchanged'=>count(farm_source_positions($saved)),
        'revision'=>compact('geometry','token'),'layout'=>$layout,
    ];
}

function farm_same_layout(array $saved, array $records): bool
{
    if ($saved == $records) return true;
    if (farm_geometry($saved)!=farm_geometry($records)) return false;
    if (farm_source_positions($saved) !== farm_source_positions($records)) return false;
    // A subsequent table or inventory may supply different translations or classifications.
    // These may fill blanks in the inventory, never replace a member's physical plan.
    $nonPlants = static fn($rows) => array_values(array_filter($rows, fn($r) => !in_array($r['kind'],['plant','species','group'],true)));
    if ($nonPlants($saved) == $nonPlants($records)) return true;
    return farm_source_upgrade($records,$saved);
}

// Older copies of the same drawing lack the main datum, tank row and flight notes.
// Preserve row and position order. A table and a drawing can list plants in different orders.
function farm_drawing_upgrade(array $before, array $after): bool
{
    if (count($before)!==count($after)) return false;
    $index = $order = $nextOrder = [];
    foreach ($after as $r) {
        $index[$r['kind']][$r['ref']] = $r;
        if (in_array($r['kind'],['row','position'],true)) $nextOrder[] = [$r['kind'],$r['ref']];
    }
    $filled = false;
    foreach ($before as $r) {
        $kind = $r['kind'];
        $next = $index[$kind][$r['ref']] ?? null;
        if (!$next) return false;
        if (in_array($kind,['row','position'],true)) $order[] = [$kind,$r['ref']];
        $fields = match ($kind) {
            'area'=>['level_m'], 'feature'=>['row','notes'], default=>[],
        };
        foreach ($fields as $key) {
            if (($r[$key]??'')==='' && ($next[$key]??'')!=='') {
                $r[$key] = $next[$key];
                $filled = true;
            }
        }
        if ($r != $next) return false;
    }
    return $filled && $order===$nextOrder;
}

function farm_source_upgrade(array $before, array $after): bool
{
    // An illustrated master can be complemented by the linked species catalogue from the same inventory.
    $old = array_count_values(array_column($before,'kind'));
    $new = array_count_values(array_column($after,'kind'));
    if (empty($old['position'])) return false;
    if (farm_geometry($before)!=farm_geometry($after)) return false;
    if (($new['species'] ?? 0) <= ($old['species'] ?? 0)) return farm_drawing_upgrade($before,$after);
    foreach ($before as $r) if ($r['kind']==='plant' && isset($r['species'])) return false;
    foreach (['position','row','outlet','occupancy','batch','feature'] as $kind) {
        if (($old[$kind] ?? 0) > ($new[$kind] ?? 0)) return false;
    }
    return farm_source_positions($before) === farm_source_positions($after);
}

// A corrected PDF can remove information. Match the site and the shared plant links
// before offering to replace the drawing. The generic SITE reference is not an identity.
function farm_pdf_revision(array $before, array $after): ?array
{
    $old = $new = [];
    foreach ($before as $r) $old[$r['kind']][$r['ref']] = $r;
    foreach ($after as $r) $new[$r['kind']][$r['ref']] = $r;
    $site = static fn($index) => mb_strtolower(trim(array_values($index['site'] ?? [])[0]['name'] ?? ''));
    if ($site($old)==='' || $site($old) !== $site($new)) return null;
    $links = farm_source_positions($before);
    $next = farm_source_positions($after);
    $shared = array_intersect_key($links,$next);
    if (!$shared || $shared !== array_intersect_key($next,$links)) return null;
    foreach ($shared as [, $position]) {
        if (!isset($old['position'][$position], $new['position'][$position])
            || $old['position'][$position]['row'] !== $new['position'][$position]['row']) return null;
    }
    $outlets = static function ($index) {
        $counts = [];
        foreach ($index['outlet'] ?? [] as $r) $counts[$r['position']] = ($counts[$r['position']] ?? 0) + $r['count'];
        return $counts;
    };
    $from = $outlets($old);
    $to = $outlets($new);
    $features = static fn($index) => array_column($index['feature'] ?? [],'name');
    return [
        'added'=>array_keys(array_diff_key($next,$links)), 'removed'=>array_keys(array_diff_key($links,$next)),
        'beforeOutlets'=>array_sum($from), 'afterOutlets'=>array_sum($to),
        'outletPositions'=>array_keys(array_diff_assoc($from,$to) + array_diff_assoc($to,$from)),
        'addedFeatures'=>array_diff($features($new),$features($old)),
        'removedFeatures'=>array_diff($features($old),$features($new)),
        'updated'=>[], 'preserved'=>[],
    ];
}

// Apply a correction only to values still matching the previously imported drawing.
// A member's own edits (including blanking a field) take precedence.
function farm_pdf_corrections(array $live, array $prior, array $incoming, array &$revision): array
{
    $changes = [];
    foreach (['name_en','age','crop','irrigation_group'] as $field) {
        $from = $prior[$field] ?? '';
        $to = $incoming[$field] ?? '';
        if ($from === $to || $live[$field] === $to) continue;
        if ($live[$field] !== $from) {
            $revision['preserved'][$incoming['ref']] = $incoming['ref'];
            continue;
        }
        if ($field==='crop' || $field==='irrigation_group') {
            // Only recompute a suggestion when correcting the name from which it was inferred.
            if (!isset($changes['name_en'])) continue;
            if ($field==='crop' && $from !== farm_crop_slug(['name_en'=>$live['name_en']])) continue;
            if ($field==='irrigation_group' && $from!=='' && !str_starts_with($from,FARM_SUGGESTED)) continue;
        } elseif ($to==='') continue;
        $changes[$field] = [$from,$to];
    }
    return $changes;
}

// Older table imports have no physical drawing. Reconstruct only what explicit row/slot IDs establish.
// No coordinates, paths, seasonal crops or equipment are invented.
function farm_rows_from_ids(array $plants): array
{
    $lines = [];
    foreach ($plants as $p) {
        if (!preg_match('/^([\pL]+\d+)-([TP]\d+)(?:-([AB]))?$/uD', $p['plant_ref'], $m)) continue;
        $lines[$m[1]][$m[1].'-'.$m[2]][] = $p;
    }
    if (count($lines)<2) return [];
    $out = [];
    ksort($lines,SORT_NATURAL);
    foreach ($lines as $line=>$positions) {
        $out[] = ['kind'=>'row','ref'=>$line,'name'=>$line];
        ksort($positions,SORT_NATURAL);
        foreach ($positions as $ref=>$group) {
            $out[] = ['kind'=>'position','ref'=>$ref,'name'=>$ref,'row'=>$line,'state'=>count($group)>1?'shared':'occupied'];
            foreach ($group as $p) $out[] = ['kind'=>'plant','ref'=>$p['plant_ref'],'position'=>$ref,'name_en'=>$p['name_en'],'name_ar'=>$p['name_ar']];
        }
    }
    return $out;
}

function farm_group_summary(array $plants): string
{
    $counts = ['recorded'=>0,'suggested'=>0,'unknown'=>0];
    foreach ($plants as $p) {
        if (isset($p['kind']) && $p['kind']!=='plant') continue;
        $counts[farm_group_info($p)['source']]++;
    }
    return sprintf(L('مجموعات الاحتياج · %d مسجلة · %d مقترحة · %d غير معروفة',
        'Water needs groups · %d recorded · %d suggested · %d unresolved'), ...array_values($counts));
}

// A suggested value shown in the form stays provisional until the member supplies their own group.
function farm_form_group(array $p, array $old, string $entered): string
{
    $prior = farm_group_info($old);
    if ($entered !== '' && !($prior['source']==='suggested' && $entered===$prior['group'])) return $entered;
    if ($entered!=='' && str_starts_with($old['irrigation_group']??'',FARM_SUGGESTED)
        && !array_diff_assoc(array_intersect_key($p,array_flip(['name_ar','name_en','name_bn','crop'])),$old)) {
        return $old['irrigation_group'];
    }
    $suggested = farm_enrich([['kind'=>'plant','irrigation_group'=>''] + $p])[0];
    return $suggested['irrigation_group'] ?? '';
}
