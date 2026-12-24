<?php
declare(strict_types=1);

/** Read a private inventory without losing the distinction between a physical position and a map cell. */
function farm_json_records(string $data): array
{
    $invalid = L('اختر ملف JSON صالحاً لسجلات الحديقة مع النوع والمعرّف لكل سجل.', 'Choose a garden JSON list with a kind and ref for each record.');
    garden_require(strlen($data) <= 524288, L('الحد الأقصى لملف JSON هو 512 كيلوبايت.', 'The JSON limit is 512 KB.'));
    if (str_starts_with($data, "\xEF\xBB\xBF")) $data = substr($data, 3);
    $records = json_decode($data, true, 6);
    garden_require(str_starts_with(ltrim($data), '[') && is_array($records) && array_is_list($records)
        && count($records) > 0 && count($records) <= 2048, $invalid);

    // The same ID can identify a position and a plant. It must be unique within each kind.
    $fields = [
        'site'=>['name','locality','elevation_m','timezone','system'],
        'area'=>['name','site','level_m','area_m2'],
        'species'=>['name_en','name_ar','name_bn','scientific'],
        'row'=>['name','area','orientation'],
        'position'=>['name','row','state'],
        'plant'=>['name_en','name_ar','name_bn','position','species','qty','age','place','crop','cell','irrigation_group'],
        'outlet'=>['position','count'],
        'batch'=>['name','species','season','state'],
        'occupancy'=>['position','batch'],
        'feature'=>['name','feature_type','area','width_m','length_m'],
    ];
    $links = ['area'=>['site'], 'row'=>['area'], 'position'=>['row'], 'outlet'=>['position'],
        'batch'=>['species'], 'occupancy'=>['batch','position'], 'feature'=>['area']];
    $limits = ['ref'=>60, 'place'=>120, 'notes'=>2000, 'locality'=>160, 'age'=>40, 'crop'=>30];
    $ids = $seen = [];
    foreach ($records as $i => $r) {
        garden_require(is_array($r) && is_string($kind = $r['kind'] ?? null) && isset($fields[$kind])
            && is_string($ref = $r['ref'] ?? null) && mb_strlen($ref) <= $limits['ref'] && trim($ref) === $ref
            && preg_match('~\A[\p{L}\p{N}][\p{L}\p{M}\p{N}._ /:-]*\z~u', $ref) === 1, $invalid);
        $key = mb_strtolower($ref);
        garden_require(!isset($seen[$kind][$key]), L('تكرّر معرّف من النوع نفسه في الملف.', 'A reference appears twice for the same kind of record.'));
        $seen[$kind][$key] = true;
        $ids[$kind][$ref] = $i;
        $error = sprintf(L('تحقق من حقول السجل رقم %d في ملف JSON.', 'Check the fields in JSON record %d.'), $i + 1);
        foreach ($r as $field => $value) {
            garden_require(in_array($field, ['kind','ref','notes'], true) || in_array($field, $fields[$kind], true), $error);
            if (in_array($field, ['elevation_m','level_m','width_m','length_m','area_m2'], true)) {
                garden_require((is_int($value) || is_float($value)) && is_finite($value)
                    && (in_array($field, ['elevation_m','level_m'], true) || $value > 0), $error);
            } elseif ($field === 'qty' || $field === 'count') {
                garden_require(is_int($value) && $value >= 1 && $value <= 100000, $error);
            } else {
                garden_require(is_string($value) && mb_strlen($value) <= ($limits[$field] ?? 120)
                    && !preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f\x{202a}-\x{202e}]/u', $value), $error);
            }
        }
        if ($kind === 'plant' || $kind === 'species') {
            garden_require(trim(($r['name_en'] ?? '').($r['name_ar'] ?? '').($r['name_bn'] ?? '')) !== '', $error);
        } elseif (in_array('name', $fields[$kind], true)) {
            garden_require(trim($r['name'] ?? '') !== '', $error);
        }
        if ($kind === 'plant') {
            garden_require(($r['crop'] ?? '') === '' || isset(crops()[$r['crop']]), $error);
            garden_require(isset($r['position']) || isset($r['cell']), $error);
            $records[$i]['qty'] ??= 1;
        }
        if ($kind === 'outlet') garden_require(isset($r['count']), $error);
    }
    $gridError = L('تحقق من مواقع النباتات. يجب أن تكون الخانات من A1 إلى L8 ومن دون تكرار.',
        'Check the plant positions. Each plant needs a different cell from A1 to L8.');
    garden_require(count($ids['site'] ?? []) <= 1 && !empty($ids['plant']) && count($ids['plant']) <= 96,
        L('اختر ملف حديقة واحدة يضم من نبتة واحدة إلى 96 نبتة.', 'Choose one garden with 1 to 96 plant records.'));

    // Resolve links after indexing so a species or area may follow the records using it.
    $positions = $plants = $reserved = [];
    foreach ($records as $i => $r) {
        $kind = $r['kind'];
        $required = $kind === 'plant' ? array_intersect(['position','species'], array_keys($r)) : ($links[$kind] ?? []);
        foreach ($required as $target) {
            garden_require(isset($r[$target], $ids[$target][$r[$target]]),
                sprintf(L('مرجع مفقود في سجل JSON رقم %d.', 'Missing reference in JSON record %d.'), $i + 1));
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
                garden_require($x + $slot < 12 && $y <= 8, $gridError);
                $records[$i]['cell'] = chr(65 + $x + $slot).$y;
            }
        }
        $x += $width;
    }
    $cells = [];
    foreach ($ids['plant'] as $i) {
        $cell = $records[$i]['cell'] ?? '';
        garden_require(preg_match('/\A[A-L][1-8]\z/', $cell) === 1 && !isset($cells[$cell]), $gridError);
        $cells[$cell] = true;
    }
    return $records;
}
