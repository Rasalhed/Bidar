<?php
declare(strict_types=1);
require_once __DIR__.'/farm_classify.php';

/** Read a private inventory without losing the distinction between a physical position and a map cell. */
function farm_json_records(string $data): array
{
    $invalid = L('تعذّرت قراءة الملف. جرّب نسخة أخرى أو ارفع المخطط بصيغة PDF.', 'We couldn’t read this file. Try another copy or upload the plan as a PDF.');
    garden_require(strlen($data) <= 524288, L('الحد الأقصى لملف JSON هو 512 كيلوبايت.', 'The JSON limit is 512 KB.'));
    if (str_starts_with($data, "\xEF\xBB\xBF")) $data = substr($data, 3);
    $records = json_decode($data, true, 6);
    garden_require(str_starts_with(ltrim($data), '[') && is_array($records) && array_is_list($records)
        && count($records) > 0 && count($records) <= 2048, $invalid);

    // The same ID can identify a position and a plant. It must be unique within each kind.
    $labels = ['name','name_en','name_ar','name_bn'];
    $identity = [...$labels,'scientific','type','plant_type','species_name','crop','irrigation_group','needs_group','water_group','group','group_ref'];
    $fields = [
        'site'=>['name','locality','elevation_m','timezone','system','north','north_edge'],
        'area'=>['name','site','level_m','area_m2'],
        'species'=>$identity,
        'group'=>$labels,
        'row'=>['name','area','orientation'],
        'position'=>['name','row','state','x','y'],
        'plant'=>[...$identity,'position','species','qty','age','place','cell','x','y'],
        'outlet'=>['position','count'],
        'batch'=>['name','species','season','state'],
        'occupancy'=>['position','batch'],
        'feature'=>['name','feature_type','area','row','width_m','length_m','level_m','points','width'],
    ];
    $links = ['area'=>['site'], 'row'=>['area'], 'position'=>['row'], 'outlet'=>['position'],
        'batch'=>['species'], 'occupancy'=>['batch','position'], 'feature'=>[]];
    $limits = ['ref'=>60, 'place'=>120, 'notes'=>2000, 'locality'=>160, 'age'=>40, 'crop'=>30];
    $ids = $seen = [];
    foreach ($records as $i => $r) {
        if (in_array($r['kind'] ?? null, ['irrigation_group','needs_group','water_group'],true)) {
            $records[$i]['kind'] = $r['kind'] = 'group';
        }
        garden_require(is_array($r) && is_string($kind = $r['kind'] ?? null) && isset($fields[$kind])
            && is_string($ref = $r['ref'] ?? null) && mb_strlen($ref) <= $limits['ref'] && trim($ref) === $ref
            && preg_match('~\A[\p{L}\p{N}][\p{L}\p{M}\p{N}._ /:-]*\z~u', $ref) === 1, $invalid);
        $key = mb_strtolower($ref);
        garden_require(!isset($seen[$kind][$key]), L('تكرّر رقم أحد العناصر. راجع الملف وحاول مجدداً.', 'Two items share the same ID. Check your file and try again.'));
        $seen[$kind][$key] = true;
        $ids[$kind][$ref] = $i;
        $error = sprintf(L('راجع بيانات العنصر رقم %d في الملف.', 'Check the details for item %d in your file.'), $i + 1);
        foreach ($r as $field => $value) {
            garden_require(in_array($field, ['kind','ref','notes'], true) || in_array($field, $fields[$kind], true), $error);
            if ($field==='points') {
                garden_require(is_array($value) && array_is_list($value) && is_string($r['feature_type']??null),$error);
                $records[$i]['points'] = scene_points(scene_import_kind($r['feature_type']),$value);
            } elseif (in_array($field,['x','y','width'],true)) {
                garden_require((is_int($value) || is_float($value)) && is_finite($value) && $value>=($field==='width'?1:0)
                    && $value<=['x'=>1200,'y'=>900,'width'=>120][$field],$error);
            } elseif (in_array($field, ['elevation_m','level_m','width_m','length_m','area_m2'], true)) {
                garden_require((is_int($value) || is_float($value)) && is_finite($value)
                    && (in_array($field, ['elevation_m','level_m'], true) || $value > 0), $error);
            } elseif ($field === 'qty' || $field === 'count') {
                garden_require(is_int($value) && $value >= 1 && $value <= 100000, $error);
            } else {
                garden_require(is_string($value) && mb_strlen($value) <= ($limits[$field] ?? 120)
                    && !preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f\x{202a}-\x{202e}]/u', $value), $error);
            }
        }
        if ($kind === 'site') foreach (['north','north_edge'] as $edge) {
            if (isset($r[$edge])) garden_require(isset(garden_sides()[strtolower(trim($r[$edge]))]),$error);
        }
        if ($kind === 'plant' || $kind === 'species') {
            garden_require(($r['crop'] ?? '') === '' || isset(crops()[$r['crop']]), $error);
            if ($kind === 'species') garden_require(farm_first_name($r,[...$labels,'scientific','type','plant_type','species_name']) !== '', $error);
        } elseif ($kind === 'group') {
            garden_require(farm_first_name($r,$labels) !== '', $error);
        } elseif (in_array('name', $fields[$kind], true)) {
            garden_require(trim($r['name'] ?? '') !== '', $error);
        }
        garden_require(isset($r['x'])===isset($r['y']),$error);
        if ($kind === 'plant') {
            garden_require(isset($r['position']) || isset($r['cell']) || isset($r['x']),
                sprintf(L('حدّد موقع النبتة في العنصر رقم %d.', 'Add a planting location for item %d.'), $i + 1));
            $records[$i]['qty'] ??= 1;
        }
        if ($kind === 'outlet') garden_require(isset($r['count']), $error);
    }
    $gridError = L('راجع المواقع والمعرّفات المكررة.', 'Check the positions and duplicate addresses.');
    $ids['plant'] ??= [];
    garden_require(count($ids['site'] ?? []) <= 1 && ($ids['plant'] || !empty($ids['feature'])) && count($ids['plant']) <= 1000,
        L('اختر حديقة واحدة تضم معالم أو ما يصل إلى ١٠٠٠ نبتة.', 'Choose one garden with features or up to 1,000 plants.'));

    // Resolve links after indexing so a species or area may follow the records using it.
    $positions = $plants = $reserved = [];
    foreach ($records as $i => $r) {
        $kind = $r['kind'];
        $required = $kind === 'plant' ? array_intersect(['position','species'], array_keys($r)) : ($links[$kind] ?? []);
        if ($kind==='feature' && isset($r['area'])) $required[] = 'area';
        if ($kind==='feature' && isset($r['row'])) $required[] = 'row';
        // A flat export may give a common name instead of a species catalogue.
        if ($kind === 'plant' && isset($r['species']) && empty($ids['species']) && !isset($r['species_name'])
            && farm_match_plant(['species_name'=>$r['species']])) {
            $records[$i]['species_name'] = $r['species'];
            unset($records[$i]['species']);
            $required = array_diff($required,['species']);
        }
        if (isset($r['group_ref'])) garden_require(isset($ids['group'][$r['group_ref']]),
            sprintf(L('مجموعة العنصر رقم %d غير موجودة في الملف.', 'The group for item %d is missing from your file.'), $i+1));
        foreach ($required as $target) {
            garden_require(isset($r[$target], $ids[$target][$r[$target]]),
                sprintf(L('يرتبط العنصر رقم %d بعنصر غير موجود في الملف.', 'Item %d links to a missing item in your file.'), $i + 1));
        }
        if ($kind === 'position') {
            $positions[$r['row']][] = $r;
            if (($r['state'] ?? '') === 'reserved') $reserved[$r['ref']] = true;
        }
        if ($kind === 'occupancy') $reserved[$r['position']] = true;
        if ($kind === 'plant' && isset($r['position'])) $plants[$r['position']][] = $i;
    }
    // One column per row, or two for paired A/B slots. Keep vacant slots, skip seasonal beds.
    $x = 0;
    foreach ($ids['row'] ?? [] as $row => $_) {
        $width = $y = 0;
        foreach ($positions[$row] ?? [] as $p) {
            $ref = $p['ref'];
            if (isset($reserved[$ref])) {
                garden_require(!isset($plants[$ref]), $gridError);
                continue;
            }
            if (($p['state'] ?? '') === 'vacant') garden_require(!isset($plants[$ref]), $gridError);
            $y++;
            $width = max($width, ($p['state'] ?? '') === 'shared' ? 2 : 1);
            foreach ($plants[$ref] ?? [] as $i) {
                $plant = $records[$i]['ref'];
                $slot = $plant === $ref.'-B' ? 1 : 0;
                if ($slot || $plant === $ref.'-A') $width = 2;
                if (isset($records[$i]['cell'])) continue;
                if ($x+$slot<12 && $y<=8) $records[$i]['cell'] = chr(65 + $x + $slot).$y;
            }
        }
        $x += $width;
    }
    $cells = [];
    foreach ($ids['plant'] as $i) {
        if (!isset($records[$i]['cell'])) continue;
        $cell = $records[$i]['cell'];
        garden_require(preg_match('/\A[A-Z][1-9][0-9]?\z/', $cell) === 1 && !isset($cells[$cell]), $gridError);
        $cells[$cell] = true;
    }
    // Larger rows and free-positioned imports use stable addresses beyond the legacy grid.
    $next = 0;
    foreach ($ids['plant'] as $i) {
        if (isset($records[$i]['cell'])) continue;
        do {
            $cell = chr(77+intdiv($next,99)).(1+$next%99);
            $next++;
        } while (isset($cells[$cell]));
        $records[$i]['cell'] = $cell;
        $cells[$cell] = true;
    }
    $records = farm_enrich($records);
    foreach ($ids['plant'] as $i) {
        garden_require(farm_first_name($records[$i], ['name_en','name_ar','name_bn']) !== '',
            sprintf(L('أضف اسم النبتة أو نوعها في السجل رقم %d.', 'Provide a plant name or species in record %d.'), $i+1));
    }
    return $records;
}
