<?php
declare(strict_types=1);

/**
 * Recover a Bidar master drawing separately from its rotated map tables. Only
 * use the exporter's positioned text operators. No measurement from page scale.
 */
function farm_pdf_layout(string $page, string $title, array $plants): array
{
    preg_match_all('~^BT 1 0 0 1 (-?[\d.]{1,16}) (-?[\d.]{1,16}) Tm [^()\r\n]{1,80}\(([^()\r\n]{1,255})\) Tj\b~m', $page,$m);
    $t = array_map(static fn($s)=>trim(preg_replace('/\s+/', ' ', $s)), $m[3]);
    if (!preg_match('~^(.{1,120}) / Physical layout$~D',$t[1]??'',$name)
        || !preg_match('/^(\d+) perennials .+? (\d+) planting positions$/D',$t[2]??'',$counts)) return $plants;
    farm_pdf_check(count($t)<=1024 && mb_check_encoding($page,'UTF-8'));
    $site = trim($name[1]);
    farm_pdf_check(strcasecmp($site,$title)===0 && count($plants)===(int)$counts[1]);
    $labels = implode("\n",$t);
    if (!preg_match('/^NORTH \//m',$labels) || !preg_match('/^SOUTH \//m',$labels)
        || !str_contains($labels,'WEST WALL') || !str_contains($labels,'EAST WALL')) return $plants;
    $path = preg_match('~0 1 -1 0 ([\d.]+) [\d.]+ cm[^()]{0,160}\(P A T H\) Tj~', $page,$match)
        ? (float)$match[1] : null;
    $records = [
        ['kind'=>'site','ref'=>'SITE','name'=>$site,'notes'=>'Rows run west to east. Lines run north to south. Schematic, not to scale.'],
        ['kind'=>'area','ref'=>'MAIN','site'=>'SITE','name'=>'Main garden'],
    ];
    $rows = $positions = $assigned = $batches = $levels = [];
    $lookup = array_column($plants,null,'ref');
    $tank = $divider = null;
    foreach ($t as $i=>$s) {
        $x = (float)$m[1][$i];
        $y = (float)$m[2][$i];
        if ($s === 'Water tank') $tank = [$x,$y];
        if (str_contains($s,'SEPARATING WALL')) $divider = $y;
        if (preg_match('/^[A-Z]+\d+$/D',$s)) {
            farm_pdf_check(!isset($rows[$s]));
            $rows[$s] = $y;
            if (preg_match('/^(-?\d+(?:\.\d+)?) m$/D',$t[$i+1]??'',$level)) $levels[$s] = (float)$level[1];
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
            $shared = isset($lookup[$s.'-A']) || isset($lookup[$s.'-B']);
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
                $plant = $lookup[$id]??null;
                farm_pdf_check($plant && !isset($assigned[$id])
                    && $line === $prefix.$plant['name_en'].' '.(int)$plant['age'].'y');
                $assigned[$id] = ['position'=>$s, 'place'=>$s.($slot?' / '.$slot:'')];
            }
        }
        $positions[$row][$s] = [$x,$p];
    }
    farm_pdf_check(count($assigned)===count($plants)
        && count(array_unique(array_column($assigned,'position')))===(int)$counts[2]
        && !array_diff_key($positions,$rows));
    // Source is south-up. Save north first to match the inventory's row order.
    asort($rows,SORT_NUMERIC);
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
        if ($tank && abs($tank[1]-$y)<12 && $tank[0]<$places[0][0]) {
            $notes[] = 'Tank west of position 1.';
            $features[] = ['ref'=>'TANK','name'=>'Water tank','feature_type'=>'tank','notes'=>'West of '.$row.'.','area'=>$area];
            $tank = null;
        }
        if ($divider !== null && $previous && $rows[$previous]<$divider && $divider<$y) {
            $features[] = ['ref'=>'DIVIDER','name'=>'Separating wall','feature_type'=>'wall','notes'=>'Between '.$previous.' and '.$row.'.'];
        }
        $previous = $row;
        $records[] = ['kind'=>'row','ref'=>$row,'name'=>$row,'area'=>$area,'orientation'=>'West to east','notes'=>implode(' ',$notes)];
        $outlets = preg_match('/^L(\d+)$/D',$row,$n) && str_contains($labels,'Line '.$n[1].' has one outlet per position.');
        foreach ($places as [, $position]) {
            $records[] = $position;
            if ($outlets) $records[] = ['kind'=>'outlet','ref'=>'OUT-'.$position['ref'],'position'=>$position['ref'],'count'=>1];
        }
    }
    foreach ($plants as $plant) $records[] = $plant + $assigned[$plant['ref']];
    if ($path !== null) $features[] = ['ref'=>'PATH','name'=>'Path','feature_type'=>'path'];
    foreach (['NORTH / HOUSE'=>['HOUSE','House','building','North side.'],'SOUTH FENCE'=>['FENCE','South fence','fence','South side.'],
              'WEST WALL'=>['WEST','West wall','wall','West side.'],'EAST WALL'=>['EAST','East wall','wall','East side.'],
              'DOOR'=>['DOOR','Door','door',''],'flight of steps'=>['STEPS','Terrace steps','steps','']] as $label=>[$ref,$name,$type,$notes]) {
        if (str_contains($labels,$label)) $features[] = ['ref'=>$ref,'name'=>$name,'feature_type'=>$type,'notes'=>$notes];
    }
    foreach ($t as $i=>$s) {
        if (!preg_match('/^FUTURE .{1,80} BED$/D',$s)) continue;
        $bed = ['kind'=>'area','ref'=>'BED-AREA','site'=>'SITE','name'=>ucfirst(strtolower($s))];
        $feature = ['ref'=>'BED','name'=>$bed['name'],'feature_type'=>'bed','area'=>$bed['ref']];
        if ($path !== null) {
            $feature['notes'] = ($m[1][$i]<$path?'West':'East').' of path.';
            // Use only the rows physically covered by the labelled bed rectangle.
            if (preg_match('~^n [\d.]+ ([\d.]+) [\d.]+ ([\d.]+) re f\*\s+[\d. ]+ rg\s+BT [^()]{1,100}\('
                .preg_quote($s,'~').'\) Tj~m',$page,$rect)) {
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
