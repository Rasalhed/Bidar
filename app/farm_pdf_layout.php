<?php
declare(strict_types=1);
require_once __DIR__.'/farm_pdf_water.php';

// A new text block resets the line origin. Editors may group many labels
// in one block, positioning each relative to the previous line (Td or TD).
function farm_pdf_labels(string $page): array
{
    $number = '([-+]?(?:\d{1,10}(?:\.\d{0,8})?|\.\d{1,8}))\s+';
    $operators = '~(?:\bBT\b|\bET\b|(?<!\S)(?:'.str_repeat($number,4).')?'.$number.$number.'(Tm|Td|TD)\b'
        .'|\(([^()\r\n]{1,255})\)\s*Tj\b|\[([^\[\]]{1,2048})\]\s*TJ\b|%[^\r\n]*)~';
    $labels = [];
    $inside = $positioned = false;
    $offset = $steps = 0;
    while (preg_match($operators,$page,$op,PREG_OFFSET_CAPTURE,$offset)) {
        if (++$steps>8192) return [];
        [$token,$at] = $op[0];
        $offset = $at + strlen($token);
        if ($token==='BT' || $token==='ET') {
            $inside = $token==='BT';
            $positioned = false;
            [$a,$b,$c,$d,$x,$y] = [1,0,0,1,0,0];
        } elseif ($inside && isset($op[8])) {
            if (!$positioned) continue;
            $positioned = false;
            $text = $op[8][0];
            if (isset($op[9])) {
                // TJ can split a single label into fragments separated by kerning values.
                $parts = $op[9][0];
                if (preg_match('/[^\d\s.+-]/',preg_replace('/\([^()]{0,255}\)/','',$parts))) continue;
                preg_match_all('/\(([^()]{0,255})\)/',$parts,$pieces);
                $text = implode('',$pieces[1]);
                if (strlen($text)>255) return [];
            }
            $labels[] = [$x,$y,trim(preg_replace('/\s+/', ' ', $text))];
            if (count($labels)>1024) return [];
        } elseif ($inside && isset($op[7])) {
            $dx = (float)$op[5][0];
            $dy = (float)$op[6][0];
            if ($op[7][0]==='Tm') {
                if ($op[1][1]<0) return [];
                [$a,$b,$c,$d] = [(float)$op[1][0],(float)$op[2][0],(float)$op[3][0],(float)$op[4][0]];
                [$x,$y] = [$dx,$dy];
            } else {
                $x += $a*$dx + $c*$dy;
                $y += $b*$dx + $d*$dy;
            }
            $positioned = true;
        }
    }
    return $labels;
}

/**
 * Recover a Bidar master drawing separately from its rotated map tables. Only
 * use the exporter's positioned text operators. No measurement from page scale.
 */
function farm_pdf_layout(string $page, ?string $title, array $plants): array
{
    $page = str_replace(["\\\r\n","\\\r","\\\n"],'',$page);
    $placed = farm_pdf_labels($page);
    $t = array_column($placed,2);
    $labels = implode("\n",$t);
    // Revision labels can appear before or between the title and totals.
    if (!preg_match('~^([^\n]{1,120}) / Physical layout$~m',$labels,$name)
        || !preg_match('/^(\d+) perennials? .+? (\d+) planting positions?$/m',$labels,$counts)) return $plants;
    farm_pdf_check(mb_check_encoding($page,'UTF-8'));
    $site = trim($name[1]);
    $standalone = $title===null;
    farm_pdf_check((int)$counts[1]>=1 && (int)$counts[1]<=1000
        && ($standalone || (strcasecmp($site,$title)===0 && count($plants)===(int)$counts[1])));
    if (!preg_match('/^NORTH \//m',$labels) || !preg_match('/^SOUTH \//m',$labels)
        || !str_contains($labels,'WEST WALL') || !str_contains($labels,'EAST WALL')) return $plants;
    $path = preg_match('~0 1 -1 0 ([\d.]+) [\d.]+ (?:cm|Tm)[^()]{0,160}\(P A T H\)\s*Tj~', $page,$match)
        ? (float)$match[1] : null;
    $records = [
        ['kind'=>'site','ref'=>'SITE','name'=>$site,'notes'=>'Rows run west to east. Lines run north to south. Schematic, not to scale.'],
        ['kind'=>'area','ref'=>'MAIN','site'=>'SITE','name'=>'Main garden'],
    ];
    $rows = $positions = $assigned = $batches = $levels = [];
    $lookup = array_column($plants,null,'ref');
    $equipment = [];
    $divider = null;
    foreach ($t as $i=>$s) {
        [$x,$y] = $placed[$i];
        if ($kind = farm_pdf_water_kind($s)) {
            $equipment[] = [$x,$y,$kind,$s];
            continue;
        }
        if (str_contains($s,'SEPARATING WALL')) $divider = $y;
        if (preg_match('/^[A-Z]+\d+$/D',$s)) {
            farm_pdf_check(!isset($rows[$s]));
            $rows[$s] = $y;
            if (preg_match('/^(?:level )?([+\-−]?\s*\d+(?:\.\d+)?)\s*(cm|m)$/iuD',$t[$i+1]??'',$level)) {
                $levels[$s] = (float)str_replace(['−',' '],['-',''],$level[1]) / (strtolower($level[2])==='cm'?100:1);
            }
        }
        if (!preg_match('/^([A-Z]+\d+)-[A-Z]+\d+$/D',$s,$parts)) continue;
        $row = $parts[1];
        farm_pdf_check(!isset($positions[$row][$s]));
        $p = ['kind'=>'position','ref'=>$s,'name'=>$s,'row'=>$row,'state'=>'occupied'];
        $label = $t[$i+1]??'';
        if (preg_match('~^((?:\d{2})?\d{2}/\d{2}) (.{1,100})$~D',$label,$batch)) {
            $p['state'] = 'reserved';
            $season = $batch[1];
            $crop = $batch[2];
            if (strlen($season)===5 && preg_match('~\b(\d{2}'.preg_quote($season,'~').') '.preg_quote($crop,'~').'\b~i',$labels,$year)) {
                $season = $year[1];
            }
            $key = $season.' '.$crop;
            if (!isset($batches[$key])) {
                $n = count($batches)+1;
                $batches[$key] = 'BATCH-'.$n;
                $records[] = ['kind'=>'species','ref'=>'CROP-'.$n,'name_en'=>ucfirst($crop)];
                $records[] = ['kind'=>'batch','ref'=>$batches[$key],'name'=>ucfirst($crop),'species'=>'CROP-'.$n,
                    'season'=>$season,'state'=>'seasonal'];
            }
            $records[] = ['kind'=>'occupancy','ref'=>'USE-'.$s,'batch'=>$batches[$key],'position'=>$s];
        } else {
            $shared = $standalone ? str_starts_with($label,'A ') && str_starts_with($t[$i+2]??'','B ')
                : isset($lookup[$s.'-A']) || isset($lookup[$s.'-B']);
            if ($shared) $p['state'] = 'shared';
            foreach ($shared?['A','B']:[''] as $offset=>$slot) {
                $id = $slot ? $s.'-'.$slot : $s;
                $line = $t[$i+1+$offset]??'';
                $prefix = $slot ? $slot.' ' : '';
                if ($line === $prefix.'Vacant') {
                    farm_pdf_check(!isset($lookup[$id]));
                    if ($shared) $p['notes'] = 'Slot '.$slot.' vacant.';
                    else $p['state'] = 'vacant';
                    continue;
                }
                // When only the drawing was exported, derive one record per occupied slot.
                // Let the same row-to-cell mapping as the JSON importer place it on the editable grid.
                if ($standalone) {
                    farm_pdf_check(str_starts_with($line,$prefix)
                        && preg_match('~^([^\\\\]{1,120}) ([0-9]{1,4})y$~uD',substr($line,strlen($prefix)),$detail)===1);
                    $age = (int)$detail[2];
                    $plants[] = $lookup[$id] = ['kind'=>'plant','ref'=>$id,'name_en'=>$detail[1],
                        'qty'=>1,'age'=>$age.($age===1?' year':' years')];
                }
                $plant = $lookup[$id]??null;
                farm_pdf_check($plant && !isset($assigned[$id])
                    && $line === $prefix.$plant['name_en'].' '.(int)$plant['age'].'y');
                $assigned[$id] = ['position'=>$s, 'place'=>$s.($slot?' / '.$slot:'')];
            }
        }
        $positions[$row][$s] = [$x,$p];
    }
    farm_pdf_check(count($assigned)===count($plants) && count($plants)===(int)$counts[1]
        && count(array_unique(array_column($assigned,'position')))===(int)$counts[2]
        && !array_diff_key($positions,$rows));
    // Source is south-up. Save north first to match the inventory's row order.
    asort($rows,SORT_NUMERIC);
    $stepNote = farm_pdf_terraces($labels,$rows,$levels);
    if ($stepNote!==null) $records[1]['level_m'] = 0;
    $outlets = farm_pdf_outlet_counts($labels);
    $features = [];
    $previous = null;
    foreach ($rows as $row=>$y) {
        $places = $positions[$row]??[];
        farm_pdf_check((bool)$places);
        usort($places,static fn($a,$b)=>$a[0]<=>$b[0]);
        $area = 'MAIN';
        if (isset($levels[$row])) {
            $area = 'AREA-'.$row;
            $records[] = ['kind'=>'area','ref'=>$area,'name'=>'Terrace '.$row,'level_m'=>$levels[$row],'site'=>'SITE'];
        }
        $notes = [];
        if ($path !== null) {
            $west = count(array_filter($places,static fn($p)=>$p[0]<$path));
            $notes[] = $west ? 'Path after position '.$west.'.' : 'Path before position 1.';
        }
        foreach ($equipment as $k=>[$ex,$ey,$kind,$name]) {
            if (abs($ey-$y)>=12) continue;
            $west = $ex<$places[0][0];
            $where = $west ? 'West of ' : ($ex>$places[count($places)-1][0] ? 'East of ' : 'Along ');
            if ($kind==='tank' && $west) $notes[] = 'Tank west of position 1.';
            $features[] = ['ref'=>$kind==='tank' && $k===0 ? 'TANK':'WATER-'.($k+1),'name'=>$name,'feature_type'=>$kind,
                'notes'=>$where.$row.'.','row'=>$row,'area'=>$area];
            unset($equipment[$k]);
        }
        if ($divider !== null && $previous && $rows[$previous]<$divider && $divider<$y) {
            $features[] = ['ref'=>'DIVIDER','name'=>'Separating wall','feature_type'=>'wall','notes'=>'Between '.$previous.' and '.$row.'.'];
        }
        $previous = $row;
        $records[] = ['kind'=>'row','ref'=>$row,'name'=>$row,'area'=>$area,'orientation'=>'West to east','notes'=>implode(' ',$notes)];
        foreach ($places as [, $position]) {
            $records[] = $position;
            $count = $outlets[$position['ref']] ?? $outlets[$row] ?? 0;
            if ($count) $records[] = ['kind'=>'outlet','ref'=>'OUT-'.$position['ref'],'position'=>$position['ref'],'count'=>$count];
        }
    }
    foreach ($plants as $plant) $records[] = $plant + $assigned[$plant['ref']];
    foreach ($equipment as $k=>[,,$kind,$name]) {
        $features[] = ['ref'=>'WATER-'.($k+1),'name'=>$name,'feature_type'=>$kind];
    }
    if ($path !== null) $features[] = ['ref'=>'PATH','name'=>'Path','feature_type'=>'path'];
    foreach (['NORTH / HOUSE'=>['HOUSE','House','building','North side.'],'SOUTH FENCE'=>['FENCE','South fence','fence','South side.'],
              'WEST WALL'=>['WEST','West wall','wall','West side.'],'EAST WALL'=>['EAST','East wall','wall','East side.'],
              'DOOR'=>['DOOR','Door','door','']] as $label=>[$ref,$name,$type,$notes]) {
        if (str_contains($labels,$label)) $features[] = ['ref'=>$ref,'name'=>$name,'feature_type'=>$type,'notes'=>$notes];
    }
    if ($stepNote!==null || preg_match('/\b(?:steps|stairs|staircase)\b/i',$labels)) {
        $features[] = ['ref'=>'STEPS','name'=>'Terrace steps','feature_type'=>'steps','notes'=>$stepNote??''];
    }
    foreach ($t as $i=>$s) {
        if (!preg_match('/^FUTURE .{1,80} BED$/D',$s)) continue;
        $bed = ['kind'=>'area','ref'=>'BED-AREA','site'=>'SITE','name'=>ucfirst(strtolower($s))];
        $feature = ['ref'=>'BED','name'=>$bed['name'],'feature_type'=>'bed','area'=>$bed['ref']];
        if ($path !== null) {
            $feature['notes'] = ($placed[$i][0]<$path?'West':'East').' of path.';
            // Use only the rows physically covered by the labelled bed rectangle.
            if (preg_match('~^(?:n )?[\d.]+ ([\d.]+) [\d.]+ ([\d.]+) re\s+f\*\s+(?:BT\s+)?[\d. ]+ rg\s+(?:BT\s+)?[^()]{1,100}\('
                .preg_quote($s,'~').'\)\s*Tj~m',$page,$rect)) {
                $low = (float)$rect[1];
                $high = $low + (float)$rect[2];
                $covered = array_keys(array_filter($rows,static fn($y)=>$y>=$low && $y<=$high));
                if ($covered) $feature['notes'] .= ' Rows '.implode(', ',$covered).'.';
            }
        }
        if (preg_match('~^([\d.]+) m \S+ ([\d.]+) m / ([\d.]+) m\S*$~D',$t[$i+1]??'',$size)) {
            $feature['length_m'] = (float)$size[1];
            $feature['width_m'] = (float)$size[2];
            $bed['area_m2'] = (float)$size[3];
        }
        $records[] = $bed;
        $features[] = $feature;
    }
    foreach ($features as $f) $records[] = $f + ['kind'=>'feature','area'=>'MAIN'];
    return $records;
}
