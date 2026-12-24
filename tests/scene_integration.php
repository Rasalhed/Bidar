<?php
declare(strict_types=1);

// Spatial JSON, inventory, map and irrigation share one set of drawing bounds.
(function () {
    $prior = $_POST;
    $member = static fn($name) => ins('INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,?,?)',
        [$name,"$name@example.com",'fixture',now()]);
    $empty = $member('features-only');
    $uid = $member('free-placements');
    $read = static fn(array $input) => farm_json_records(garden_json($input));
    $preview = static fn(int $owner,array $records) => view('farm_import',[
        'uid'=>$owner,'draft'=>['token'=>'fixture'],'error'=>'','records'=>$records,'review'=>farm_review($owner,$records),
    ]);
    $path = ['kind'=>'feature','feature_type'=>'path','ref'=>'P1','name'=>'Entry path','points'=>[[5,10],[75.5,33],[90,160]],
        'width'=>21,'width_m'=>1.2,'length_m'=>14,'level_m'=>-0.5];
    $tank = ['kind'=>'feature','feature_type'=>'tank','ref'=>'W1','name'=>'Storage','points'=>[[100,200]]];
    $bed = ['kind'=>'feature','feature_type'=>'bed','ref'=>'B1','name'=>'Herbs','points'=>[[12,20],[150,30],[20,80]]];
    $records = farm_combine($read([$path,$tank,$bed]),[]);
    $review = farm_review($empty,$records);
    verify($review['saveLayout'] && !$review['conflicts'] && !$review['new'] && !farm_saved_layout($empty),
        'standalone paths, equipment and beds preview without a site, area or plant inventory');
    $html = $preview($empty,$records);
    verify(str_contains($html,'Entry path') && str_contains($html,'75.5, 33') && str_contains($html,'<polygon')
        && str_contains($html,'name="reviewed"') && !str_contains($html,'name="replace_plan"'),
        'feature-only preview displays the drawing, coordinates and first-save confirmation');
    farm_apply($empty,$records);
    $plan = grid_planner_data($empty);
    $mapHtml = view('grid_planner',compact('plan'));
    verify(str_contains($mapHtml,'id="planner" hidden data-mode="view"')
        && str_contains($mapHtml,'id="gp-inspector" class="card" hidden')
        && str_contains($mapHtml,'id="gp-edit" aria-pressed="false"')
        && str_contains($mapHtml,'id="gp-info" aria-live="polite" hidden'),
        'the map opens for inspection with the editor closed until Edit is selected');
    verify(substr_count($mapHtml,'id="scene-board"')===1 && str_contains($mapHtml,'id="gp-locate"')
        && str_contains($mapHtml,'id="gp-expand"') && str_contains($mapHtml,'id="gp-wide"')
        && str_contains($mapHtml,'id="gp-fit"') && str_contains($mapHtml,'id="gp-overlay"'),
        'the map viewer offers search, expand, fit and irrigation on one drawing');
    $features = array_column($plan['scene']['features'],null,'ref');
    verify(!$plan['plants'] && !$plan['scene']['slots'] && $features['P1']['points']===$path['points']
        && $features['P1']['level_m']===-0.5 && $features['P1']['width']===21 && $features['B1']['points']===$bed['points']
        && $features['W1']['kind']==='tank' && !farm_review($empty,$records)['saveLayout'],
        'feature-only JSON persists as editable geometry and replays without duplicates');
    $revised = $read([$bed,$tank,['points'=>[[5,10],[88,41],[93,190]],'width'=>32]+$path]);
    $revision = farm_review($empty,$revised)['revision'];
    $html = $preview($empty,$revised);
    verify(array_column($revision['geometry'],'ref')===['P1'] && str_contains($html,'name="replace_plan"')
        && str_contains($html,$revision['token']) && str_contains($html,'75.5, 33') && str_contains($html,'88, 41'),
        'feature corrections show old and new coordinates and require replacement confirmation');
    rejected(fn()=>farm_apply($empty,$revised,null,false),'an unconfirmed feature replacement is refused');
    $bad = $revised;
    $bad[0]['ref'] = 'Unrelated';
    verify((bool)farm_review($empty,$bad)['conflicts'],'a different set of feature references cannot replace the drawing');
    $bad = $revised;
    $bad[1]['name'] = 'Different water source';
    rejected(fn()=>farm_apply($empty,$bad,$revision['token'],false),'a geometry token cannot replace unrelated metadata');
    farm_apply($empty,$revised,$revision['token'],false);
    $fresh = farm_saved_layout($empty);
    verify($fresh[0]['points']===$revised[2]['points'] && $fresh[0]['width']===32 && $fresh[1]===$records[1]
        && $fresh[2]===$records[2] && !farm_review($empty,$revised)['revision'],
        'a reviewed route replaces only its coordinates and stroke in the original drawing order');
    $plant = ['kind'=>'plant','name_en'=>'Lime','ref'=>'L1','x'=>150.5,'y'=>209.25];
    foreach ([
        'broken route'=>['points'=>[[1,1]]]+$path,
        'unknown shape'=>['feature_type'=>'nonsense']+$path,
        'off-map vertex'=>['points'=>[[1201,4]]]+$tank,
        'invalid polygon'=>['points'=>[[1,2],[1,3],[1,4]]]+$bed,
        'invalid stroke'=>['width'=>0]+$path,
        'missing area reference'=>['area'=>'Missing']+$path,
        'orphan coordinate'=>array_diff_key($plant,['y'=>true]),
        'unbounded plant'=>['x'=>-10]+$plant,
        'non-numeric location'=>['y'=>'50']+$plant,
    ] as $case=>$record) rejected(fn()=>$read([$record]),"spatial JSON rejects $case");

    $plants = [];
    for ($i=0;$i<103;$i++) {
        $plants[] = ['ref'=>'L'.($i+1),'x'=>($i%12)*100+15.5,'y'=>intdiv($i,12)*95+16.25]+$plant;
    }
    $plants[] = ['ref'=>'L104','x'=>1200,'y'=>900,'cell'=>'Z99']+$plant;
    $source = $read($plants);
    $cells = array_column($source,'cell','ref');
    verify(count(array_unique($cells))===104 && $cells['L104']==='Z99' && $cells===array_column($read($plants),'cell','ref'),
        'more than 96 independently positioned plants receive stable distinct addresses');
    farm_apply($uid,$source);
    $plan = grid_planner_data($uid);
    $slots = $plan['scene']['slots'];
    $last = $cells['L103'];
    verify(count($plan['plants'])===104 && count($slots)===104 && $slots[$last]['x']===$plants[102]['x']
        && $slots[$last]['y']===$plants[102]['y'] && $slots['Z99']['x']===1200 && $slots['Z99']['y']===900
        && !farm_review($uid,$source)['actions'], 'free-positioned plants round trip with exact coordinates, including the map edge');

    $plantId = (string)array_column($plan['plants'],'id','ref')['L103'];
    $move = ['act'=>'grid_plant','plant_id'=>$plantId,'from_cell'=>$last,'cell'=>$last,'x'=>'327.5','y'=>'680.25',
        'age'=>'4 years','scene_version'=>$plan['scene']['version']];
    $_POST = $move;
    grid_plant_write($uid);
    $_POST = ['x'=>'875','age'=>'9 years']+$move;
    rejected(fn()=>grid_plant_write($uid),'a stale plant edit cannot overwrite a newer free placement');
    unset($_POST['x'],$_POST['y']);
    rejected(fn()=>grid_plant_write($uid),'an outdated editor cannot bypass the revision by omitting both coordinates');
    $_POST['act'] = 'grid_unmap';
    rejected(fn()=>grid_plant_write($uid),'a stale editor cannot unmap a moved plant');
    verify(scene_data($uid)['moves'][$last]===[327.5,680.25] && plant_of($uid,(int)$plantId)['age']==='4 years',
        'a failed move rolls back the simultaneous inventory edit');
    $_POST = ['x'=>'1201','scene_version'=>scene_data($uid)['version']]+$move;
    rejected(fn()=>grid_plant_write($uid),'plant edits reject out-of-bounds drawing coordinates');

    $route = ['A1','@0,0','@321,220',$last,'@1200,900'];
    $pipe = ['act'=>'plan_pipe','id'=>'0','version'=>'0','kind'=>'main','cells'=>garden_json($route)];
    $_POST = $pipe;
    rejected(fn()=>water_write($empty),'a pipe cannot reference a free placement belonging only to a different member');
    water_write($uid);
    $_POST = ['act'=>'plan_node','id'=>'0','version'=>'1','kind'=>'tank','name'=>'Cistern','cell'=>'@807,421'];
    water_write($uid);
    $water = water_plan($uid);
    verify($water['pipes'][0]['cells']===$route && $water['nodes'][0]['cell']==='@807,421' && !water_plan($empty)['pipes'],
        'irrigation routes mix free bends, legacy cells and linked plant addresses');
    foreach (['@1201,700','@100,901','@-1,40','@120,','@x,0','@0,0','@00,00'] as $bad) {
        $_POST = ['version'=>'2','cells'=>garden_json(['@0,0',$bad])]+$pipe;
        rejected(fn()=>water_write($uid),"invalid pipe coordinate $bad rejected");
    }
    verify(water_plan($uid)===$water,'rejected pipe bends leave the saved network intact');
    $correction = $source;
    $correction[0]['x'] = 80.75;
    $correction[102]['y'] = 400;
    $review = farm_review($uid,$correction);
    $token = $review['revision']['token'];
    $html = $preview($uid,$correction);
    verify(!$review['actions'] && !$review['createProfile'] && count($review['revision']['geometry'])===2
        && str_contains($html,'80.75, 16.25') && str_contains($html,'name="replace_plan"'),
        'coordinate-only JSON previews changed locations without inventory or profile edits');
    $inventory = plants_of($uid);
    $map = all('SELECT * FROM garden_map WHERE user_id=? ORDER BY plant_id',[$uid]);
    $interim = $source;
    $interim[0]['x'] = 57;
    farm_apply($uid,$interim,farm_review($uid,$interim)['revision']['token'],false);
    rejected(fn()=>farm_apply($uid,$correction,$token,false),'changed source coordinates invalidate an earlier review');
    farm_apply($uid,$correction,farm_review($uid,$correction)['revision']['token'],false);
    $scene = scene_data($uid);
    verify($scene['slots'][$cells['L1']]['x']===80.75 && $scene['slots'][$last]['y']===400 && $scene['moves'][$last]===[327.5,680.25]
        && $inventory===plants_of($uid) && $map===all('SELECT * FROM garden_map WHERE user_id=? ORDER BY plant_id',[$uid])
        && $water===water_plan($uid), 'reviewed coordinates preserve manual moves, inventory, addresses and irrigation');
    $rowOwner = $member('geo-row');
    $linked = $read([
        ['kind'=>'site','ref'=>'S','name'=>'Test orchard'],
        ['kind'=>'area','ref'=>'A','name'=>'Hill','site'=>'S'],
        ['kind'=>'row','ref'=>'R','name'=>'Row 1','area'=>'A'],
        ['kind'=>'position','ref'=>'P','name'=>'P','row'=>'R','x'=>44,'y'=>90],
        ['kind'=>'plant','ref'=>'P','position'=>'P','name_en'=>'Fig'],
    ]);
    farm_apply($rowOwner,$linked);
    q('DELETE FROM garden_profiles WHERE user_id=?',[$rowOwner]);
    $linked[3]['x'] = 211;
    $wrong = $linked;
    $wrong[0]['name'] = 'Different orchard';
    verify((bool)farm_review($rowOwner,$wrong)['conflicts'],'a matching row and plant reference cannot replace a different site');
    $wrong = $linked;
    $wrong[4]['name_en'] = 'Mango';
    $pdfToken = farm_review($rowOwner,$wrong,true)['revision']['token'];
    rejected(fn()=>farm_apply($rowOwner,$wrong,$pdfToken,false),'a non-PDF draft cannot claim the wider PDF correction permission');
    farm_apply($rowOwner,$linked,farm_review($rowOwner,$linked)['revision']['token'],false);
    verify(scene_data($rowOwner)['slots']['A1']['x']===211 && !val('SELECT 1 FROM garden_profiles WHERE user_id=?',[$rowOwner]),
        'reviewed row positions move the matching slot without recreating a profile');
    $_POST = $prior;
})();
