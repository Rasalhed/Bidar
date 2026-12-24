<?php
declare(strict_types=1);

// Exercise the same save handlers used by the map and the import review.
(function () {
    $prior = $_POST;
    $member = static fn($name) => ins('INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,?,?)',
        [$name,"$name@example.com",'fixture',now()]);
    $uid = $member('scene-owner');
    $other = $member('scene-neighbour');
    $write = static function(array $fields, int $id=0) use ($uid): array {
        $id = $id ?: $uid;
        $_POST = $fields + ['act'=>'scene_save','scene_version'=>scene_data($id)['version']];
        scene_write($id);
        return scene_data($id);
    };
    $item = static fn($scene,$id) => array_column($scene['features'],null,'id')[$id] ?? null;
    $path = ['kind'=>'path','name'=>'ممر','points'=>'[[0,0],[20.5,745],[1200,900]]','width'=>'23',
        'notes'=>'South wall','length_m'=>'145','width_m'=>'1.25','level_m'=>'-2.75'];
    garden_save_option($uid,'compass',['north'=>'top']);
    $scene = $write($path);
    $lane = $scene['features'][0];
    $id = $lane['id'];
    verify(str_starts_with($id,'user:') && $lane['points'][1]===[20.5,745] && $lane['level_m']===-2.75
        && $lane['length_m']===145 && $lane['width_m']===1.25 && $lane['notes']==='South wall'
        && garden_map_option($uid,'compass')===['north'=>'top'], 'a bent pathway keeps its route, dimensions and notes in its own map option');
    $first = $scene['version'];
    $scene = $write(['id'=>$id,'name'=>'Revised path'] + $path);
    verify($first!==$scene['version'] && count($scene['features'])===1 && $item($scene,$id)['name']==='Revised path',
        'editing a path keeps its identity and advances the map version');
    rejected(fn()=>$write(['scene_version'=>$first,'id'=>$id,'act'=>'scene_remove']),'a stale editor cannot delete a later edit');
    rejected(fn()=>$write(['id'=>$id]+$path,$other),'another owner cannot edit a guessed ID');
    rejected(fn()=>$write(['act'=>'scene_remove','id'=>$id],$other),'another owner cannot delete a guessed ID');
    rejected(fn()=>$write($path,2147483647),'a missing account cannot own drawings');
    verify(scene_data($other)['features']===[] && scene_data($uid)===$scene, 'failed edits leave both private maps unchanged');
    foreach ([
        'unknown feature'=>['kind'=>'unknown'], 'missing name'=>['name'=>' '], 'oversized note'=>['notes'=>str_repeat('a',2001)],
        'invalid stroke'=>['width'=>'121'], 'negative dimension'=>['width_m'=>'-1'], 'invalid elevation'=>['level_m'=>'1E999'],
        'off-map point'=>['points'=>'[[0,0],[1,901]]'], 'object as point list'=>['points'=>'{"0":[0,0],"1":[3,4]}'],
        'string coordinate'=>['points'=>'[[1,2],["3",4]]'], 'zero segment'=>['points'=>'[[20,30],[20,30]]'],
        'short line'=>['points'=>'[[3,3]]'], 'multiple markers'=>['kind'=>'tank'], 'flat polygon'=>['kind'=>'bed','points'=>'[[0,0],[1,1],[2,2]]'],
        'too many vertices'=>['points'=>garden_json(array_map(fn($v)=>[$v,$v],range(1,129)))],
    ] as $label=>$invalid) rejected(fn()=>$write($invalid+$path),"map rejects $label");
    verify(scene_data($uid)===$scene, 'invalid drawings never change the map version');
    $scene = $write(['kind'=>'bed','name'=>'Vegetables','points'=>'[[0,1],[2,3],[3,1],[0,1]]']);
    $bed = $scene['features'][1];
    verify(count($bed['points'])===3 && $bed['length_m']===null, 'closed areas store distinct vertices without guessed measurements');
    $scene = $write(['act'=>'scene_remove','id'=>$bed['id']]);
    verify(!$item($scene,$bed['id']) && !$scene['removed'], 'removing a manual shape leaves no import to restore');

    // The same-site revision replaces the source. Only changed fields and stable
    // placement references carry over to the next drawing.
    $records = [
        ['kind'=>'site','ref'=>'S','name'=>'Scene garden'],
        ['kind'=>'area','ref'=>'G','name'=>'Grove','site'=>'S'],
        ['kind'=>'row','ref'=>'R1','area'=>'G','name'=>'Row 1'],
        ['kind'=>'position','ref'=>'R1-T1','name'=>'Position 1','row'=>'R1','state'=>'occupied'],
        ['kind'=>'plant','ref'=>'R1-T1','position'=>'R1-T1','name_en'=>'Fig'],
        ['kind'=>'feature','ref'=>'F1','area'=>'G','feature_type'=>'path','name'=>'Farm lane',
            'width'=>12,'points'=>[[5,6],[105,206]],'width_m'=>4,'notes'=>'First route'],
    ];
    $apply = static function(array $input) use ($uid): array {
        $source = farm_json_records(garden_json($input));
        farm_apply($uid,$source,farm_review($uid,$source,true)['revision']['token'] ?? null);
        return scene_data($uid);
    };
    $scene = $apply($records);
    $imported = array_column($scene['features'],'id','ref')['F1'];
    verify($item($scene,$id) && $item($scene,$imported)['points']===[[5,6],[105,206]] && isset($scene['slots']['A1']),
        'imported and manual features coexist with plant positions');
    $scene = $write(['id'=>$imported,'kind'=>'path','name'=>'Private lane','points'=>'[[5.0,6],[105,206]]']);
    verify($item($scene,$imported)['edited'] && $item($scene,$imported)['width_m']===4, 'renaming an import preserves its measurements');
    $scene = $write(['act'=>'scene_move','cell'=>'A1','x'=>'250.5','y'=>'610']);
    $previous = $scene['version'];
    $new = $records;
    $new[5]['points'] = [[9,10],[130,220]];
    $new[5]['notes'] = 'Later route';
    $new[5]['width_m'] = 5;
    $scene = $apply($new);
    $revised = $item($scene,$imported);
    verify($scene['moves']['A1']===[250.5,610] && $revised['name']==='Private lane' && $revised['width_m']===5
        && $revised['points']===$new[5]['points'] && $revised['notes']==='Later route',
        're-import updates untouched fields while retaining manual edits and plant moves');
    rejected(fn()=>$write(['act'=>'scene_remove','id'=>$imported,'scene_version'=>$previous]),'a stale edit cannot overwrite a re-import');
    $scene = $write(['act'=>'scene_restore','id'=>$imported]);
    verify($item($scene,$imported)['name']==='Farm lane' && empty($item($scene,$imported)['edited']), 'restore uses the latest source');
    $scene = $write(['act'=>'scene_remove','id'=>$imported]);
    verify(!$item($scene,$imported) && $scene['removed'][0]['id']===$imported, 'hidden source items can be restored');
    $scene = $write(['act'=>'scene_restore','id'=>$imported]);
    verify($item($scene,$imported)['points']===$new[5]['points'] && !$scene['removed'], 'restore recovers a hidden route');
    $write(['act'=>'scene_remove','id'=>$imported]);
    $scene = $apply(array_slice($records,0,-1));
    verify(!$item($scene,$imported) && !$scene['removed'] && $item($scene,$id), 'a revised plan can drop a feature while retaining hand-drawn objects');
    $scene = $apply($records);
    verify($item($scene,$imported)['name']==='Farm lane', 'a returning reference does not inherit a retired deletion');

    $scene = $write(['act'=>'scene_move','cell'=>'A1','x'=>'','y'=>'']);
    verify(!$scene['moves'], 'reset restores an imported plant position');
    rejected(fn()=>$write(['act'=>'scene_move','cell'=>'A1','x'=>'5','y'=>'6'],$other),'a plant move needs an existing position on the owner map');
    $place = ['act'=>'grid_plant','cell'=>'Z99','from_cell'=>'','plant_id'=>'0','x'=>'450.5','y'=>'301',
        'name'=>'Mango','plant_ref'=>'G1','scene_version'=>$scene['version']];
    $_POST = $place;
    grid_plant_write($uid);
    verify(scene_data($uid)['moves']['Z99']===[450.5,301], 'a plant placed beyond the old grid saves coordinates in the same transaction');
    $_POST = ['cell'=>'Z98','plant_ref'=>'G2']+$place;
    rejected(fn()=>grid_plant_write($uid),'stale placement is refused');
    verify(!val("SELECT 1 FROM garden_plants WHERE user_id=? AND plant_ref='G2'",[$uid]) &&
        !val('SELECT 1 FROM garden_map WHERE user_id=? AND x=26 AND y=98',[$uid]), 'stale placement rolls back the plant and position');

    chat_storage();
    q("INSERT INTO garden_landmarks (user_id,x,y,kind,label) VALUES (?,2,2,'path','Side lane')",[$uid]);
    $scene = scene_data($uid);
    $mark = array_column($scene['features'],null,'ref')['B2'];
    verify($mark['cell']==='B2' && $mark['approximate'] && count($mark['points'])===2, 'assistant landmarks retain their cell and editable approximate geometry');
    $write(['act'=>'scene_remove','id'=>$mark['id']]);
    verify(!$item(scene_data($uid),$mark['id']) && count(garden_landmarks($uid))===1, 'a hidden landmark remains hidden after refresh without erasing its source');
    $_POST = $prior;
})();
