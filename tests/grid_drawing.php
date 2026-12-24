<?php
declare(strict_types=1);

// A short row beside a bed, a row of paired plants, and a row with a seasonal slot.
(function () {
    $row = static fn($ref,$notes)=>['kind'=>'row','ref'=>$ref,'area'=>'G','name'=>$ref,
        'orientation'=>'West to east','notes'=>$notes];
    $position = static fn($ref,$state='occupied')=>['kind'=>'position','ref'=>$ref,
        'row'=>explode('-',$ref)[0],'name'=>$ref,'state'=>$state];
    $plant = static fn($pos,$slot='')=>['kind'=>'plant','ref'=>$pos.$slot,'position'=>$pos,'name_en'=>'Lime'];
    $records = farm_json_records(garden_json([
        ['kind'=>'site','ref'=>'S','name'=>'Demo','notes'=>'Rows run north to south.'],
        ['kind'=>'area','ref'=>'G','site'=>'S','name'=>'Grove'],
        $row('R1','Path before position 1.'),
        $position('R1-T1'),$plant('R1-T1'),$position('R1-T2'),$plant('R1-T2'),
        $row('R2','Path after position 2.'),
        $position('R2-P1','shared')+['notes'=>'Slot B vacant.'],$plant('R2-P1','-A'),
        $position('R2-P2','shared')+['notes'=>'Slot A vacant.'],$plant('R2-P2','-B'),
        $position('R2-P3','shared'),$plant('R2-P3','-B'),$plant('R2-P3','-A'),
        $row('R3','Path after position 2.'),
        $position('R3-T1'),$plant('R3-T1'),$position('R3-S1','reserved'),
        $position('R3-T2'),$plant('R3-T2'),$position('R3-T3'),$plant('R3-T3'),
        ['kind'=>'species','ref'=>'Herb','name_en'=>'Basil'],
        ['kind'=>'batch','ref'=>'B','name'=>'Basil','species'=>'Herb','season'=>'Autumn'],
        ['kind'=>'occupancy','ref'=>'U','batch'=>'B','position'=>'R3-S1'],
        ['kind'=>'feature','ref'=>'PATH','area'=>'G','name'=>'Path','feature_type'=>'path'],
        ['kind'=>'feature','ref'=>'BED','area'=>'G','name'=>'Herb bed','feature_type'=>'bed','notes'=>'West of path. Rows R1.'],
        ['kind'=>'feature','ref'=>'TANK','area'=>'G','row'=>'R2','name'=>'Tank','feature_type'=>'tank','notes'=>'West of R2.'],
    ]));
    $drawing = grid_drawing($records);
    verify($drawing && array_column($drawing['rows'],'ref')===['R3','R2','R1'],
        'drawing shows the northern row at the bottom in source orientation');
    [$south,$pairs,$short] = $drawing['rows'];
    verify($short['west']===[] && $short['bed']['ref']==='BED' && $pairs['tank']['ref']==='TANK'
        && array_column($short['east'],'ref')===['R1-T1','R1-T2']
        && $short['east'][0]['slots']===['A1'=>'R1-T1'] && $short['east'][1]['slots']===['A2'=>'R1-T2'],
        'short row starts east of the path with its original addresses and a bed west of it');
    verify($pairs['west'][0]['slots']===['B1'=>'R2-P1-A','C1'=>'R2-P1-B']
        && $pairs['west'][1]['slots']===['B2'=>'R2-P2-A','C2'=>'R2-P2-B']
        && $pairs['east'][0]['slots']===['B3'=>'R2-P3-A','C3'=>'R2-P3-B'],
        'shared positions retain A then B including either vacant slot regardless of record order');
    $reserved = $south['west'][1];
    verify($reserved['ref']==='R3-S1' && $reserved['slots']===[] && str_contains($reserved['season'],'Basil')
        && str_contains($reserved['season'],'Autumn')
        && array_column($south['east'],'ref')===['R3-T2','R3-T3'] && $south['east'][0]['slots']===['D2'=>'R3-T2'],
        'seasonal position occupies drawing space without consuming an editable cell');
    $cells = $drawing['extras'];
    foreach ($drawing['rows'] as $line) foreach ([...$line['west'],...$line['east']] as $spot) {
        array_push($cells,...array_keys($spot['slots']));
    }
    $expected = [];
    foreach (range('A','L') as $letter) foreach (range(1,8) as $n) $expected[] = $letter.$n;
    sort($cells);
    verify($cells===$expected && in_array('A3',$drawing['extras'],true),
        'every grid address appears exactly once across the drawing and extra cells');
    $html = view('grid_drawing',['drawing'=>$drawing,'plan'=>['viewNorth'=>'bottom']]);
    verify(str_contains($html,'data-initial="plan"') && str_contains($html,'data-slot="B2" data-position="R2-P2-A"')
        && !str_contains($html,'data-slot="A3"') && str_contains($html,'Basil Autumn') && str_contains($html,'Herb bed'),
        'plan view distinguishes the actual vacant slot and seasonal space from surplus cells');
    $explicit = farm_json_records(garden_json([
        $records[0],$records[1],$row('R1','Path after position 1.'),
        $position('R1-T1'),$plant('R1-T1')+['cell'=>'L6'],
        $position('R1-T2'),$plant('R1-T2')+['cell'=>'G5'],
    ]));
    $custom = grid_drawing($explicit);
    verify($custom['rows'][0]['west'][0]['slots']===['L6'=>'R1-T1']
        && $custom['rows'][0]['east'][0]['slots']===['G5'=>'R1-T2']
        && in_array('A1',$custom['extras'],true),
        'explicit addresses survive drawing placement without being renumbered');
    $plain = [];
    foreach ($records as $r) {
        if (($r['feature_type']??'')==='path') continue;
        if ($r['kind']==='row') unset($r['notes']);
        $plain[] = $r;
    }
    verify(grid_drawing([])===null && grid_drawing($plain)===null,
        'an empty garden or a drawing with no path information keeps the regular grid');
})();
