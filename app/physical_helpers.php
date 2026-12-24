<?php
declare(strict_types=1);

const FARM_WATER_FEATURES = ['tank','water','source','pump','pipe','valve','irrigation','dripper','sprinkler','filter','sensor','controller'];

// Layout annotations are hints only. Keep source identifiers and the editable grid untouched.
function physical_path_split(array $line, array $positions): ?int
{
    $note = $line['notes'] ?? '';
    if (!preg_match('/\bpath (after|before) (?:the )?(?:position )?([a-z0-9_-]+)/i', $note, $m)) return null;
    $marker = strtolower($m[2]);
    $ordinals = ['first','second','third','fourth','fifth','sixth','seventh','eighth','ninth','tenth','eleventh','twelfth'];
    $ordinal = array_search($marker, $ordinals, true);
    $n = $ordinal !== false ? $ordinal + 1 : (int)$marker;
    if (!$n) {
        foreach ($positions as $i=>$position) {
            $id = strtolower($position['ref']);
            if ($id === $marker || $id === strtolower($line['ref']).'-'.$marker) { $n = $i + 1; break; }
        }
    }
    if (!$n || $n > count($positions)) return null;
    return strtolower($m[1]) === 'before' ? $n - 1 : $n;
}

/** No compass is inferred from plant IDs or grid coordinates. */
function farm_source_north(array $records): string
{
    $rows = $site = [];
    foreach ($records as $record) {
        if ($record['kind'] === 'site' && !$site) $site = $record;
        if ($record['kind'] === 'row') $rows[] = $record;
    }
    return physical_orientation($site, $rows)['north'];
}

function physical_orientation(array $site, array $rows): array
{
    $orientation = array_unique(array_column($rows, 'orientation'));
    $direction = count($orientation) === 1 && count(array_column($rows,'orientation')) === count($rows)
        ? trim((string)reset($orientation)) : '';
    $notes = $site['notes'] ?? '';
    // The master drawing labels west on the left and north at the bottom.
    $southUp = strtolower($direction) === 'west to east'
        && preg_match('/\b(north to south|south to north)\b/i', $notes, $order);
    $reverse = $southUp && strtolower($order[1]) === 'north to south';
    $north = strtolower(trim((string)($site['north_edge'] ?? $site['north'] ?? '')));
    if (!in_array($north,['top','right','bottom','left'],true)) {
        $north = $southUp ? 'bottom' : '';
        if (preg_match('/\bnorth[\s:-]+(?:(?:is |points )?(?:at |on |to )?(?:the )?)(top|right|bottom|left|up|down)\b/i',$notes,$m)) {
            $edge = strtolower($m[1]);
            $north = ['up'=>'top','down'=>'bottom'][$edge] ?? $edge;
        }
    }
    $southUp = $southUp && $north === 'bottom';
    return compact('north','direction','reverse','southUp');
}

/** Return the four labels in top, right, bottom, left order without moving any landmarks. */
function physical_compass(string $north, array $orientation, array $edges): array
{
    $arrows = ['top'=>'↑','right'=>'→','bottom'=>'↓','left'=>'←'];
    $override = isset($arrows[$north]) && $north !== $orientation['north'];
    if (!$override) $north = $orientation['north'];
    if (!$north) return [];
    $directions = ['north'=>L('الشمال','North'), 'east'=>L('الشرق','East'),
        'south'=>L('الجنوب','South'), 'west'=>L('الغرب','West')];
    $cardinals = array_keys($directions);
    $source = $orientation['north'];
    $sourceOffset = array_search($source, array_keys($arrows), true);
    $offset = array_search($north, array_keys($arrows), true);
    $labels = [];
    foreach (array_keys($arrows) as $i=>$side) {
        $original = $orientation['southUp'] ? ['south','east','north','west'][$i]
            : ($source ? $cardinals[($i+4-$sourceOffset)%4] : '');
        $label = $override ? $cardinals[($i+4-$offset)%4] : $original;
        $names = [$directions[$label]];
        foreach ($edges[$original] ?? [] as $name) {
            $names[] = preg_replace('/^(north|south|east|west)\s+/i','',$name);
        }
        $labels[$side] = implode(' · ', $names);
    }
    $labels['badge'] = $arrows[$north].' '.$directions['north'];
    return $labels;
}

/** Only position landmarks with evidence in the source. Leave all other details in the key. */
function physical_diagram(array $index, array $byRow, string $north = ''): array
{
    $site = array_values($index['site'] ?? [])[0] ?? [];
    $rows = array_intersect_key($index['row'] ?? [], $byRow);
    $orientation = physical_orientation($site, $index['row'] ?? []);
    if ($orientation['reverse']) $rows = array_reverse($rows, true);
    $features = $edges = $splits = $tanks = $beds = $divisions = $waterByRow = [];
    foreach ($index['feature'] ?? [] as $feature) {
        $kind = $feature['feature_type'] ?? '';
        $features[$kind][] = $feature;
        $line = $feature['row'] ?? '';
        if (isset($rows[$line]) && in_array($kind,FARM_WATER_FEATURES,true)) {
            if ($kind==='tank' && !isset($tanks[$line]) && preg_match('/^west of /i',$feature['notes']??'')) {
                $tanks[$line] = $feature;
            } else $waterByRow[$line][] = $feature;
        }
        if (in_array($kind, ['wall','fence','building','gate'],true) && (preg_match('/^(north|south|east|west)\b/i',$feature['name'],$side)
            || preg_match('/^(north|south|east|west) (?:side|of)\b/i',$feature['notes'] ?? '',$side))) {
            $edges[strtolower($side[1])][] = $feature['name'];
        }
        if ($kind === 'wall' && preg_match('/\bbetween ([\w-]+) and ([\w-]+)/i',$feature['notes'] ?? '',$m)) {
            $divisions[$m[1]][$m[2]] = $divisions[$m[2]][$m[1]] = $feature['name'];
        }
    }
    $tank = $features['tank'][0] ?? $features['water'][0] ?? null;
    foreach ($rows as $ref=>$line) {
        if ($tank && !isset($tank['row']) && preg_match('/\btank west of\b/i',$line['notes']??'')) $tanks[$ref] = $tank;
        $split = physical_path_split($line, $byRow[$ref]);
        if ($split === null) continue;
        $splits[$ref] = $split;
        if (!$split) foreach ($features['bed'] ?? [] as $bed) {
            $where = ($bed['notes'] ?? '').' '.($index['area'][$bed['area'] ?? '']['notes'] ?? '');
            if (stripos($where,'west of') !== false && preg_match('/(?<![\w-])'.preg_quote((string)$ref,'/').'(?![\w-])/i',$where)) {
                $beds[$ref] = $bed;
                break;
            }
        }
    }
    $compass = physical_compass($north, $orientation, $edges);
    $direction = $compass['badge'] ?? $orientation['direction'];
    return compact('rows','direction','compass','features','splits','tanks','beds','divisions','waterByRow');
}
