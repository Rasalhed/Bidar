<?php
declare(strict_types=1);

(function () {
    $site = ['kind'=>'site','ref'=>'S','name'=>'Example','notes'=>'Rows run north to south.'];
    $area = ['kind'=>'area','ref'=>'G','name'=>'Grove','site'=>'S','level_m'=>0];
    $row = static fn($id,$notes,$area='G')=>['kind'=>'row','ref'=>$id,'area'=>$area,
        'orientation'=>'West to east','name'=>$id,'notes'=>$notes];
    $pos = static fn($id,$state='occupied')=>['kind'=>'position','ref'=>$id,'name'=>$id,
        'row'=>explode('-',$id)[0],'state'=>$state];
    $plant = static fn($id,$slot='')=>['kind'=>'plant','ref'=>$id.$slot,'position'=>$id,'name_en'=>'Pear'];
    $feature = static fn($kind,$notes='')=>['kind'=>'feature','ref'=>$kind,'name'=>$kind,
        'area'=>'G','feature_type'=>$kind,'notes'=>$notes];
    $read = static fn($records)=>scene_import(farm_json_records(garden_json($records)));
    $source = [
        $site,$area,['ref'=>'U','level_m'=>-1]+$area,
        $row('R1','Path before position 1.'),$pos('R1-T'),$plant('R1-T'),
        $row('R2','Path after position 1.'),$pos('R2-P','shared'),$plant('R2-P','-B'),
        $pos('R2-T'),$plant('R2-T'),
        $row('R3','Path after position 2.','U'),$pos('R3-T'),$plant('R3-T'),
        $pos('R3-B','reserved'),$pos('R3-E'),$plant('R3-E'),
        ['kind'=>'species','ref'=>'H','name_en'=>'Mint'],
        ['kind'=>'batch','ref'=>'B','species'=>'H','name'=>'Mint','season'=>'Spring'],
        ['kind'=>'occupancy','ref'=>'U','position'=>'R3-B','batch'=>'B'],
        ['kind'=>'outlet','ref'=>'O','position'=>'R2-P','count'=>2],
        $feature('path'),$feature('door'),$feature('steps'),$feature('wall','Between R2 and R3.'),
        $feature('fence','South side.'),$feature('building','North side.'),
        $feature('bed','West of path. Rows R1.')+['length_m'=>4,'width_m'=>2.5],
        $feature('tank','West of R2.')+['row'=>'R2'],$feature('unrecognised'),
    ];
    $map = $read($source);
    $s = $map['slots'];
    $f = array_column($map['features'],null,'ref');
    $path = $f['path']['points'][0][0];
    verify($map['north']==='bottom' && array_column($map['rows'],'ref')===['R3','R2','R1']
        && $s['A1']['x']>$path && $s['D1']['x']<$path && $s['D2']['x']>$path
        && $s['D2']['ref']==='R3-E' && $s['D2']['y']<$s['A1']['y'],
        'the same canvas preserves short rows, source orientation and seasonal gaps');
    verify(count($s)===6 && $s['B1']['ref']==='R2-P-A' && $s['B1']['x']===$s['C1']['x']
        && $s['B1']['y']+$s['B1']['h']<$s['C1']['y'] && $f['tank']['points'][0][0]<$s['B1']['x'],
        'a vacant shared slot stays directly above its partner beside the tank');
    verify($f['door']['kind']==='gate' && $f['door']['points'][0][1]===$f['wall']['points'][0][1]
        && $f['steps']['points'][0][1]<$f['door']['points'][0][1] && $f['U']['level_m']===-1
        && $f['bed']['width_m']===2.5 && $f['bed']['length_m']===4 && $f['bed']['points'][1][0]<$path
        && $f['R3-B']['name']==='Mint Spring' && $f['R3-B']['kind']==='seasonal'
        && $f['O']['kind']==='dripper' && $f['unrecognised']['kind']==='marker' && $f['unrecognised']['points']===[],
        'measurements, levels, batch labels, outlets and unplaced features survive');
    foreach ($f as $id=>$item) {
        if ($id!=='unrecognised') scene_points($item['kind'],$item['points']);
    }
    $changed = $read([...array_slice($source,0,-1),['name'=>'Renamed']+$feature('unrecognised')]);
    verify(count(array_unique(array_column($f,'id')))===count($map['features'])
        && array_column($changed['features'],'id')===array_column($map['features'],'id'),
        'feature identities are distinct and stable across label corrections');

    $line = [[101.12345,100],[500,200],[600,199]];
    $free = $read([$site,$area,$feature('path')+['points'=>$line,'width'=>16,'level_m'=>-0.4],
        $feature('pond')+['points'=>[[2,4],[3,8],[7,4],[2,4]]],
        $row('Q',''),$pos('Q-A')+['x'=>321.5,'y'=>765],$plant('Q-A')+['cell'=>'N12'],
        ['kind'=>'plant','name_en'=>'Pear','ref'=>'Flat','cell'=>'A1'],
        ['kind'=>'plant','name_en'=>'Lime','ref'=>'XY','x'=>1100,'y'=>160]]);
    $f = array_column($free['features'],null,'ref');
    $s = array_column($free['slots'],null,'ref');
    verify($f['path']['points']===$line && $f['path']['width']===16 && $f['path']['level_m']===-0.4
        && count($f['pond']['points'])===3 && $free['slots']['N12']['x']===321.5
        && $s['Flat']['x']==50 && $s['Flat']['y']==56.25 && $s['XY']['x']===1100 && $s['XY']['y']===160,
        'explicit vertices and coordinates stay exact without disturbing flat table addresses');
    $large = $read([['kind'=>'plant','name_en'=>'Pear','ref'=>'Far','cell'=>'Z99']]);
    verify($large['slots']['Z99']['x']<1200 && $large['slots']['Z99']['y']<900
        && !scene_import([])['slots'], 'large tables stay inside the canvas and empty gardens have no phantom slots');
    $mixed = $read([$site,$area,$row('R4','Path after position 2.'),
        $pos('R4-P','shared'),$plant('R4-P','-B'),$pos('R4-T'),$plant('R4-T'),
        ['kind'=>'plant','ref'=>'Flat','cell'=>'A1','name_en'=>'Lime','x'=>322,'y'=>21],
        $feature('path')+['width'=>110],$feature('bed','East of path. Rows R4.')]);
    $s = array_column($mixed['slots'],null,'ref');
    $f = array_column($mixed['features'],null,'ref');
    $x = $f['path']['points'][0][0];
    verify(count($s)===4 && $s['R4-P-A']['y']<$s['R4-P-B']['y'] && $mixed['slots']['A1']['ref']==='Flat'
        && $s['Flat']['x']===322 && $f['bed']['points'][0][0]>$x+55 && $s['R4-T']['x']<$x-55,
        'explicit plants retain their addresses alongside vacant shared positions, wide paths and east beds');

    $garden = [
        'plants'=>[['id'=>1,'ref'=>'Far','cell'=>'Z99','type'=>'pear','label'=>'Pear','qty'=>1,'zone_id'=>0,
            'needs'=>['source'=>'recorded','group'=>'Orchard']]],
        'water'=>['nodes'=>[],'pipes'=>[],'version'=>0],'north'=>'','zones'=>[],'scene'=>$large,
    ];
    $plantData = [['id'=>1,'name_en'=>'Pear','age'=>'1 year','irrigation'=>'','water'=>'']];
    $query = static fn($plan)=>irrigation_context(0,$plan,$plantData,[]);
    $original = $query($garden);
    $garden['scene']['features'][] = ['id'=>'user:private-id','kind'=>'path','name'=>'private-label',
        'notes'=>'private-notes','points'=>[[4,10],[120,600]],'width'=>21,'length_m'=>2.25];
    $garden['scene']['moves']['Z99'] = [120,450];
    $ctx = $query($garden);
    $drawing = $ctx['inputs']['drawing'];
    verify($drawing['features'][0]['origin']==='manual' && $drawing['features'][0]['length_m']===2.25
        && $drawing['cells']['Z99']===[120,450] && $ctx['signature']!==$original['signature']
        && !str_contains(garden_json($ctx['inputs']),'private-'),
        'irrigation advice uses edited positions and anonymous geometry without IDs, notes or labels');
    $proposal = irrigation_validate(irrigation_fixture($ctx),$ctx)+['signature'=>$ctx['signature']];
    $html = view('irrigation_advice',compact('ctx','proposal')+['plan'=>$garden]);
    verify(str_contains($html,'href="#circuit-1"') && str_contains($html,'>Z99</bdi>'),
        'proposed circuits link every assigned cell including extended addresses');
})();
