<?php
declare(strict_types=1);

// Address the drawing by the original grid cells, not the current plant IDs.
// Editing or moving a plant changes the contents of a slot, never its location.
function grid_drawing(array $records): ?array
{
    $index = $byRow = $plants = $season = [];
    foreach ($records as $r) {
        $index[$r['kind']][$r['ref']] = $r;
        if ($r['kind']==='position') $byRow[$r['row']][] = $r;
        if ($r['kind']==='plant' && isset($r['position'])) $plants[$r['position']][] = $r;
        if ($r['kind']==='occupancy') $season[$r['position']][] = $r['batch'];
    }
    $chart = physical_diagram($index,$byRow);
    if (!$plants || !$byRow || count($chart['splits'])!==count($byRow)) return null;

    // Only infer an empty slot's cell if the source uses the importer's
    // row/slot convention. Explicit table addresses always take precedence.
    $spots = $used = [];
    $column = 1;
    $regular = true;
    foreach ($index['row'] as $row) {
        $number = $width = 0;
        foreach ($byRow[$row['ref']] ?? [] as $pos) {
            $id = $pos['ref'];
            $batches = [];
            foreach ($season[$id] ?? [] as $batch) {
                $crop = $index['batch'][$batch];
                $batches[] = trim($crop['name'].' '.($crop['season'] ?? ''));
            }
            $reserved = $batches || ($pos['state'] ?? '')==='reserved';
            $spots[$id] = ['ref'=>$id,'slots'=>[],'season'=>$reserved
                ? (implode(' · ',$batches) ?: L('محجوز','Reserved')) : ''];
            if ($reserved) continue;
            $number++;
            $pair = ($pos['state'] ?? '')==='shared';
            foreach ($plants[$id] ?? [] as $p) {
                $pair = $pair || $p['ref']===$id.'-A' || $p['ref']===$id.'-B';
            }
            $width = max($width,$pair ? 2 : 1);
            $slots = [];
            foreach ($plants[$id] ?? [] as $p) {
                $slot = $p['ref']===$id.'-B' ? 1 : 0;
                if (isset($slots[$slot]) || empty($p['cell']) || isset($used[$p['cell']])) return null;
                $slots[$slot] = $p;
                $used[$p['cell']] = true;
                if ($p['cell']!==chat_cell($column+$slot,$number)) $regular = false;
            }
            foreach ($pair ? ['-A','-B'] : [''] as $slot=>$suffix) {
                $cell = $slots[$slot]['cell'] ?? chat_cell($column+$slot,$number);
                $spots[$id]['slots'][$cell] = $slots[$slot]['ref'] ?? $id.$suffix;
            }
        }
        $column += $width;
    }
    $extras = [];
    for ($x=1;$x<=12;$x++) for ($y=1;$y<=8;$y++) $extras[chat_cell($x,$y)] = true;
    $rows = [];
    $previous = '';
    foreach ($chart['rows'] as $ref=>$row) {
        $positions = [];
        foreach ($byRow[$ref] as $pos) {
            $spot = $spots[$pos['ref']];
            foreach ($spot['slots'] as $cell=>$label) {
                if (!isset($extras[$cell]) || (!$regular && !isset($used[$cell]))) return null;
                unset($extras[$cell]);
            }
            $positions[] = $spot;
        }
        $split = $chart['splits'][$ref];
        $rows[] = ['ref'=>$ref,'level'=>$index['area'][$row['area'] ?? '']['level_m'] ?? null,
            'west'=>array_slice($positions,0,$split),'east'=>array_slice($positions,$split),
            'bed'=>$chart['beds'][$ref] ?? null,'tank'=>$chart['tanks'][$ref] ?? null,
            'divider'=>$chart['divisions'][$previous][$ref] ?? null];
        $previous = $ref;
    }
    return ['rows'=>$rows, 'extras'=>array_keys($extras), 'compass'=>$chart['compass'], 'north'=>farm_source_north($records),
        'margin'=>(bool)$chart['tanks'],'steps'=>isset($chart['features']['steps']),
        'door'=>$chart['features']['door'][0]['name'] ?? $chart['features']['gate'][0]['name'] ?? ''];
}
