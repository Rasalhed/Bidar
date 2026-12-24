<?php
declare(strict_types=1);
require_once __DIR__.'/grid_drawing.php';
require_once __DIR__.'/physical_helpers.php';

// Coordinates describe a 1200 × 900 schematic. Physical measurements always
// come from the source. A missing location stays unplaced and can be drawn later.
function scene_import_rectangle(float $left, float $top, float $right, float $bottom): array
{
    return [[$left,$top],[$right,$top],[$right,$bottom],[$left,$bottom]];
}

function scene_import_kind(string $type): string
{
    $type = strtolower(trim($type));
    $kind = ['door'=>'gate','water'=>'source','outlet'=>'dripper','stairs'=>'steps','pathway'=>'path'][$type] ?? $type;
    return scene_kind_shape($kind) ? $kind : 'marker';
}

function scene_import_item(array $source, string $kind, array $points, string $part=''): array
{
    $ref = (string)$source['ref'];
    // The same reference can occur in several record types. Editing the label
    // or moving a point in a later export must not change its identity.
    $key = garden_json([$source['kind'],$ref,$part]);
    // Preserve explicitly traced vertices at full precision.
    if (!isset($source['points'])) {
        $points = array_map(fn($p)=>[round($p[0],2),round($p[1],2)],$points);
    }
    return [
        'id'=>'src:'.substr(hash('sha256',$key),0,24), 'ref'=>$ref, 'kind'=>$kind,
        'name'=>$source['name'] ?? $ref, 'notes'=>$source['notes'] ?? '',
        'points'=>$source['points'] ?? $points,
        'width'=>$source['width'] ?? match($kind) {'path'=>40,'wall'=>6,'fence','pipe'=>4,default=>2},
        'length_m'=>$source['length_m'] ?? null, 'width_m'=>$source['width_m'] ?? null,
        'level_m'=>$source['level_m'] ?? null,
    ];
}

// Use the verified importer mapping (including vacant A/B slots). General JSON
// inventories may have no path or explicit addresses unrelated to row order.
function scene_import_spots(array $records, array $index, array $byRow): array
{
    $spots = $occupied = $season = $cells = [];
    $plants = $index['plant'] ?? [];
    // A flat record can legitimately occupy an address the old drawing
    // helper would otherwise infer for a vacant position.
    $drawing = count(array_column($plants,'position'))===count($plants) ? grid_drawing($records) : null;
    if ($drawing) {
        foreach ($drawing['rows'] as $line) {
            foreach ([...$line['west'],...$line['east']] as $spot) {
                $spots[$spot['ref']] = $spot['slots'];
                if ($spot['season']!=='') $season[$spot['ref']] = [$spot['season']];
            }
        }
        return [$spots,$season];
    }
    foreach ($plants as $p) {
        if (isset($p['position'],$p['cell'])) $occupied[$p['position']][$p['cell']] = $p['ref'];
        if (isset($p['cell'])) $cells[$p['cell']] = true;
    }
    foreach ($index['occupancy'] ?? [] as $use) {
        $batch = $index['batch'][$use['batch']];
        $season[$use['position']][] = trim($batch['name'].' '.($batch['season'] ?? ''));
    }
    $column = 1;
    $last = 26*99;
    foreach ($index['row'] ?? [] as $row) {
        $width = $number = 0;
        foreach ($byRow[$row['ref']] ?? [] as $pos) {
            $ref = $pos['ref'];
            if (($pos['state'] ?? '')==='reserved') $season[$ref] ??= [L('محجوز','Reserved')];
            if (isset($season[$ref])) continue;
            $number++;
            $slots = $occupied[$ref] ?? [];
            $pair = ($pos['state'] ?? '')==='shared' || in_array($ref.'-B',$slots,true) || in_array($ref.'-A',$slots,true);
            $width = max($width,$pair ? 2 : 1);
            // Occupied positions retain even non-standard addresses. Complete
            // only vacancies attested by an actual position or shared pair.
            $ordered = [];
            foreach ($slots as $cell=>$plant) {
                $i = (int)($plant===$ref.'-B');
                while (isset($ordered[$i])) $i++;
                $ordered[$i] = [$cell,$plant];
            }
            foreach ($pair ? ['-A','-B'] : [''] as $i=>$suffix) {
                if (isset($ordered[$i])) continue;
                $cell = $column+$i<=26 && $number<=99 ? chat_cell($column+$i,$number) : '';
                // Prefer the row's usual address. If another explicit entry
                // owns it, allocate a spare address without displacing it.
                while ((!$cell || isset($cells[$cell])) && $last) {
                    --$last;
                    $cell = chat_cell(1+intdiv($last,99),1+$last%99);
                }
                if (!$cell || isset($cells[$cell])) continue;
                $cells[$cell] = true;
                $ordered[$i] = [$cell,$ref.$suffix];
            }
            ksort($ordered);
            $spots[$ref] = array_column($ordered,1,0);
        }
        $column += $width;
    }
    return [$spots,$season];
}

// A coordinate-only record also has a storage address. Only cells that rely
// on that address for placement should affect the scale of a flat table.
function scene_import_table(array $plants, array $slots): array
{
    $cols = 12;
    $rows = 8;
    foreach ($plants as $p) {
        $cell = $p['cell'] ?? '';
        if (!$cell || isset($slots[$cell]) || isset($p['x'])) continue;
        $cols = max($cols,ord($cell[0])-64);
        $rows = max($rows,(int)substr($cell,1));
    }
    $w = 1200/$cols;
    $h = 900/$rows;
    foreach ($plants as $p) {
        $cell = $p['cell'] ?? '';
        if (!$cell || isset($slots[$cell])) continue;
        $slots[$cell] = ['x'=>$p['x'] ?? round((ord($cell[0])-64.5)*$w,2),
            'y'=>$p['y'] ?? round(((int)substr($cell,1)-0.5)*$h,2),
            'w'=>round(.92*$w,2),'h'=>round(min(64,.92*$h),2),'ref'=>$p['ref'],'row'=>''];
    }
    return $slots;
}

function scene_import_edges(array $index): array
{
    $site = array_values($index['site'] ?? [])[0] ?? [];
    $orientation = physical_orientation($site,$index['row'] ?? []);
    if ($orientation['southUp']) return ['south','east','north','west'];
    $offset = array_search($orientation['north'],['top','right','bottom','left'],true);
    if ($offset===false) return [];
    $sides = ['north','east','south','west'];
    return array_map(static fn($i)=>$sides[($i+4-$offset)%4],range(0,3));
}

// The source can reserve either entire side of a path for a future bed.
// Require both a reference to that row and a clear side on the drawing.
function scene_import_beds(array $chart, array $byRow, array $index): array
{
    $beds = ['west'=>$chart['beds'],'east'=>[]];
    foreach ($chart['splits'] as $ref=>$split) {
        if ($split!==0 && $split!==count($byRow[$ref])) continue;
        $side = $split===0 ? 'west' : 'east';
        foreach ($chart['features']['bed'] ?? [] as $bed) {
            $where = ($bed['notes'] ?? '').' '.($index['area'][$bed['area'] ?? '']['notes'] ?? '');
            if (stripos($where,$side.' of')===false) continue;
            if (($bed['row'] ?? '')===(string)$ref || preg_match('/(?<![\w-])'.preg_quote((string)$ref,'/').'(?![\w-])/i',$where)) {
                $beds[$side][$ref] = $bed;
                break;
            }
        }
    }
    return $beds;
}

function scene_import(array $records): array
{
    $index = $byRow = $slots = $features = $rows = [];
    foreach ($records as $r) {
        $index[$r['kind']][$r['ref']] = $r;
        if ($r['kind']==='position') $byRow[$r['row']][] = $r;
    }
    $north = farm_source_north($records);
    $chart = physical_diagram($index,$byRow);
    [$spots,$season] = scene_import_spots($records,$index,$byRow);
    // Allow room for the boundary labels between the fence and the plants.
    $corners = [[70,42],[1176,42],[1176,842],[70,842]];
    $left = 82; $right = 1164; $top = 54; $bottom = 830;
    $plots = scene_import_beds($chart,$byRow,$index);
    $routes = array_values(array_filter($index['feature'] ?? [],
        static fn($f)=>scene_import_kind($f['feature_type'] ?? '')==='path'));
    $clearance = count($routes)===1 ? max(28,($routes[0]['width'] ?? 40)/2+8) : 28;

    // Divide each side independently. A short row fills its own side of the
    // path. A pair uses a taller band, never an extra position across the line.
    $margins = ['west'=>(bool)$chart['tanks'],'east'=>false];
    foreach ($index['feature'] ?? [] as $f) {
        if (isset($f['row']) && preg_match('/^(west|east) of /i',$f['notes'] ?? '',$m)) $margins[strtolower($m[1])] = true;
    }
    $maxWest = (int)(bool)$plots['west'];
    $maxEast = (int)(bool)$plots['east'];
    $units = 0;
    $weights = $gaps = [];
    $previous = '';
    foreach ($chart['rows'] as $ref=>$line) {
        $split = $chart['splits'][$ref] ?? null;
        if ($split!==null) {
            $maxWest = max($maxWest,$split);
            $maxEast = max($maxEast,count($byRow[$ref])-$split);
        }
        $weight = 1;
        foreach ($byRow[$ref] as $pos) $weight = max($weight,count($spots[$pos['ref']] ?? []));
        $weights[$ref] = $weight===1 ? 1 : $weight*0.8;
        $gaps[$ref] = isset($chart['divisions'][$previous][$ref]) ? 0.55 : 0;
        $units += $weights[$ref]+$gaps[$ref];
        $previous = $ref;
    }
    $pitch = ($bottom-$top)/max(1,$units);
    $west = $maxWest+(int)$margins['west'];
    $east = $maxEast+(int)$margins['east'];
    $unitWidth = ($right-$left-2*($clearance+2))/max(1,$west+$east);
    $path = round($left+$clearance+2+$unitWidth*$west);
    $start = $left+($margins['west'] ? min(100,$unitWidth) : 0);
    $end = $right-($margins['east'] ? min(100,$unitWidth) : 0);
    $y = $top;
    $bands = $dividers = $steps = $beds = $areas = $outlets = $crossings = [];
    $previous = '';
    foreach ($chart['rows'] as $ref=>$line) {
        $area = $index['area'][$line['area'] ?? ''] ?? [];
        $level = $area['level_m'] ?? null;
        $gap = $gaps[$ref]*$pitch;
        if ($gap) $dividers[$previous][$ref] = $dividers[$ref][$previous] = round($y+$gap/2,2);
        $lower = $y+$gap;
        $height = $weights[$ref]*$pitch;
        $y = $lower+$height;
        $positions = $byRow[$ref];
        $ys = array_column($positions,'y');
        $center = count($ys)===count($positions) ? array_sum($ys)/count($ys) : round($lower+$height/2,2);
        $bands[$ref] = ['y'=>$center,'level_m'=>$level];
        $rows[] = ['ref'=>(string)$ref,'x'=>32,'y'=>$center,'level_m'=>$level];
        if (isset($area['ref']) && ($level!=0 || preg_match('/\bterrace\b/i',$area['name']))) {
            $id = $area['ref'];
            $last = array_key_last($areas[$id] ?? []);
            if ($last!==null && $areas[$id][$last][1]===$lower) $areas[$id][$last][1] = $y;
            else $areas[$id][$ref] = [$lower,$y];
        }
        $split = $chart['splits'][$ref] ?? null;
        if ($split!==null) {
            $crossings[] = [$lower,$y];
            $prior = $bands[$previous]['level_m'] ?? null;
            if ($prior!==null && $level!==null && $prior!=$level) {
                // Keep the steps and any gate on the divider individually selectable.
                $steps[$previous] = [$path,round($lower-$gap-($gap ? min(16,$pitch/4) : 0),2)];
            }
        }
        foreach ($plots as $side=>$items) {
            if (isset($items[$ref])) $beds[$items[$ref]['ref']][] = [$lower,$y,$side];
        }
        $previous = $ref;
        $sides = $split===null ? [[$start,$end,$positions]] :
            [[$start,$path-$clearance,array_slice($positions,0,$split)],[$path+$clearance,$end,array_slice($positions,$split)]];
        foreach ($sides as [$a,$b,$group]) {
            $spacing = ($b-$a)/max(1,count($group));
            foreach ($group as $i=>$pos) {
                $id = $pos['ref'];
                $x = $pos['x'] ?? round($a+($i+0.5)*$spacing,2);
                $cy = $pos['y'] ?? $center;
                $w = min(228,$spacing*0.96);
                $h = min(108,$height*0.92);
                $outlets[$id] = [min(1200,$x+$w*0.38),min(900,$cy+$h*0.38)];
                if (isset($season[$id])) {
                    $pos['name'] = mb_substr(implode(' · ',$season[$id]),0,120);
                    $features[] = scene_import_item($pos,'seasonal',scene_import_rectangle(
                        max(0,$x-$w/2),max(0,$cy-$h/2),min(1200,$x+$w/2),min(900,$cy+$h/2)));
                    continue;
                }
                $places = $spots[$id] ?? [];
                $n = count($places);
                $step = min(70,$height/max(1,$n));
                $j = 0;
                foreach ($places as $cell=>$plant) {
                    $p = $index['plant'][$plant] ?? [];
                    $sy = round($cy+($j++-($n-1)/2)*$step,2);
                    $slots[$cell] = ['x'=>$p['x'] ?? $x,'y'=>$p['y'] ?? max(0,min(900,$sy)),
                        'w'=>round(min(160,$w),2),'h'=>round(0.92*$step,2),'ref'=>$plant,'row'=>(string)$ref];
                }
            }
        }
    }
    $slots = scene_import_table($index['plant'] ?? [],$slots);
    foreach ($areas as $ref=>$blocks) {
        foreach ($blocks as $row=>[$a,$b]) {
            $features[] = scene_import_item($index['area'][$ref],'terrace',
                scene_import_rectangle($left,$a,$right,$b),$row===array_key_first($blocks) ? '' : (string)$row);
        }
    }
    foreach ($index['outlet'] ?? [] as $outlet) {
        $outlet['name'] = $outlet['position'].' · ×'.$outlet['count'];
        $points = isset($outlets[$outlet['position']]) ? [$outlets[$outlet['position']]] : [];
        $features[] = scene_import_item($outlet,'dripper',$points);
    }
    $edges = scene_import_edges($index);
    $source = $index['feature'] ?? [];
    if (!$routes && $crossings) $source[] = ['kind'=>'annotation','ref'=>'path','name'=>L('ممر','Path'),'feature_type'=>'path'];
    foreach ($source as $f) {
        $type = strtolower(trim($f['feature_type'] ?? ''));
        $kind = scene_import_kind($type);
        if ($type==='water' && preg_match('/\b(tank|cistern)\b|خزان/i',$f['name'])) $kind = 'tank';
        $points = [];
        $note = $f['notes'] ?? '';
        $line = $f['row'] ?? '';
        if (isset($f['points'])) {
            $points = $f['points'];
        } elseif ($kind==='path' && $crossings && count($routes)<=1) {
            $points = [[$path,$crossings[0][0]],[$path,end($crossings)[1]]];
        } elseif ($kind==='wall' && preg_match('/\bbetween ([\w-]+) and ([\w-]+)/i',$note,$m) && isset($dividers[$m[1]][$m[2]])) {
            $mid = $dividers[$m[1]][$m[2]];
            $points = [[$corners[0][0],$mid],[$corners[1][0],$mid]];
        } elseif ($kind==='gate' && $crossings && count($dividers)===2 && count($chart['features'][$type] ?? [])===1) {
            $points = [[$path,array_values(reset($dividers))[0]]];
        } elseif ($kind==='steps' && $steps && count($chart['features'][$type] ?? [])===1) {
            foreach ($steps as $row=>$point) $features[] = scene_import_item($f,'steps',[$point],(string)$row);
            continue;
        } elseif ($kind==='bed' && isset($beds[$f['ref']])) {
            $bounds = $beds[$f['ref']];
            [$a,$b] = $bounds[0][2]==='west' ? [$left+3,$path-$clearance] : [$path+$clearance,$right-3];
            $inset = min(3,$pitch/10);
            $points = scene_import_rectangle($a,$bounds[0][0]+$inset,$b,end($bounds)[1]-$inset);
        } elseif (in_array($kind,['wall','fence','building'],true) &&
            (preg_match('/^(north|south|east|west) (?:side|of)\b/i',$note,$m)
            || preg_match('/^(north|south|east|west)\b/i',$f['name'],$m))) {
            $edge = array_search(strtolower($m[1]),$edges,true);
            if ($edge!==false) {
                $points = $kind!=='building' ? [$corners[$edge],$corners[($edge+1)%4]] : match($edge) {
                    0=>scene_import_rectangle(510,4,710,35),
                    1=>scene_import_rectangle(1180,356,1198,538),
                    2=>scene_import_rectangle(510,853,710,894),
                    3=>scene_import_rectangle(3,356,15,538),
                };
            }
        } elseif ($kind==='pipe' && isset($bands[$line]) && preg_match('/^along /i',$note)) {
            $points = [[$start,$bands[$line]['y']],[$end,$bands[$line]['y']]];
        } elseif (scene_kind_shape($kind)==='point') {
            foreach ($chart['tanks'] as $row=>$tank) if ($tank['ref']===$f['ref']) $line = $row;
            if (isset($bands[$line])) {
                if (preg_match('/^west of /i',$note) || ($chart['tanks'][$line]['ref'] ?? null)===$f['ref']) {
                    $points = [[($left+$start)/2,$bands[$line]['y']]];
                } elseif (preg_match('/^east of /i',$note)) {
                    $points = [[($right+$end)/2,$bands[$line]['y']]];
                }
            }
        }
        $features[] = scene_import_item($f,$kind,$points);
    }
    return compact('slots','features','north','rows');
}
