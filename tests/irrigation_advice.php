<?php
declare(strict_types=1);

// Included by garden_contract.php on both disposable database engines.
(function () {
    $post = $_POST;
    $uid = ins('INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,?,?)',
        ['Layout tester','layout-test@example.com','fixture',now()]);
    $source = farm_json_records(garden_json([
        ['kind'=>'site','ref'=>'S','name'=>'Private-site','notes'=>'Rows from north to south'],
        ['kind'=>'area','ref'=>'G','site'=>'S','name'=>'Grove','level_m'=>-1],
        ['kind'=>'row','ref'=>'R','area'=>'G','name'=>'Row','orientation'=>'West to east'],
        ['kind'=>'position','ref'=>'Private-P','row'=>'R','name'=>'Pair','state'=>'shared'],
        ['kind'=>'outlet','ref'=>'O','position'=>'Private-P','count'=>1],
        ['kind'=>'plant','ref'=>'Private-P-A','position'=>'Private-P','name_en'=>'Lime','age'=>'2 years',
            'group'=>'Young citrus','notes'=>'Private-notes'],
        ['kind'=>'plant','ref'=>'Private-P-B','position'=>'Private-P','name_en'=>'Grape'],
        ['kind'=>'position','ref'=>'Bed','row'=>'R','name'=>'Bed','state'=>'reserved'],
        ['kind'=>'species','ref'=>'Herb','name_en'=>'Basil'],
        ['kind'=>'batch','ref'=>'B','species'=>'Herb','name'=>'Planting','season'=>'Autumn'],
        ['kind'=>'occupancy','ref'=>'U','position'=>'Bed','batch'=>'B'],
    ]));
    $context = fn(int $id)=>irrigation_context($id,grid_planner_data($id),plants_of($id),farm_saved_layout($id));
    farm_apply($uid,[['kind'=>'plant','ref'=>'Private-P-A','cell'=>'A1','name_en'=>'Lime','qty'=>1]]);
    $review = farm_review($uid,$source);
    verify(!$review['conflicts'] && $review['new']===1 && $review['filled']===1,
        'full upload adds the missing plant and fills the older record');
    farm_apply($uid,$source);
    [$lime,$grape] = plants_of($uid);
    verify($lime['irrigation_group']==='Young citrus' && $lime['crop']==='lemon' && $lime['age']==='2 years'
        && farm_group_info($grape)['source']==='suggested', 'reconciled groups retain their provenance');
    $_POST = ['act'=>'grid_unmap','from_cell'=>'B1','plant_id'=>(string)$grape['id']];
    grid_plant_write($uid);
    $gap = $context($uid);
    verify(isset($gap['missing']['Private-P-B']) && $gap['unplaced']===1, 'missing source reference and unmapped inventory reported');
    farm_apply($uid,$source);
    verify(count(plants_of($uid))===2 && !farm_review($uid,$source)['actions'] && !$context($uid)['missing'],
        'reimport restores a missing map position without duplicating either plant');

    $auto = ['north'=>'left','viewNorth'=>'bottom'];
    verify(garden_orientation($uid)===$auto, 'north inferred from row order');
    $grid = garden_display_grid(grid_planner_data($uid));
    verify(count($grid)===12 && count(array_unique(array_merge(...$grid)))===96 && $grid[1][1]==='L1' && $grid[12][8]==='A8',
        'left to bottom rotation preserves the original cell identifiers');
    $_POST = ['north'=>'right','view_north'=>'top'];
    garden_orient($uid);
    verify(garden_orientation($uid)===['north'=>'right','viewNorth'=>'top'], 'member choice overrides automatic north');
    $_POST = ['automatic'=>'1'];
    garden_orient($uid);
    verify(garden_orientation($uid)===$auto, 'automatic north can be restored');

    $empty = $context($uid);
    $points = $empty['inputs']['points'];
    verify(!$empty['feeds'] && !$empty['inputs']['pipes'] && !$empty['inputs']['nodes'] && count($points)===2
        && count($points['p1']['plants'])===2 && $points['p1']['location']['outlets']===1
        && $points['p1']['location']['level_m']===-1 && $points['p2']['seasonal']==='Basil',
        'one shared supply point and a separate seasonal bed without installed equipment');
    $reply = irrigation_fixture($empty);
    $starter = irrigation_validate($reply,$empty);
    verify(array_column($starter['circuits'],'method')===['drip','isolate'], 'starter plan covers all points');
    $invalid = $reply;
    $invalid['circuits'][0]['method'] = 'retain';
    rejected(fn()=>irrigation_validate($invalid,$empty),'cannot retain a nonexistent network');
    rejected(fn()=>irrigation_validate(['assignment'=>['p1'=>1]]+$reply,$empty),'omitted supply point refused');
    rejected(fn()=>irrigation_validate(['checks'=>['open_valve']]+$reply,$empty),'unsupported control action refused');

    $zone = ins('INSERT INTO garden_zones (user_id,name,settings,secret_hash,created_at) VALUES (?,?,?,?,?)',
        [$uid,'Private-valve','{"memo":"Private-settings"}',hash('sha256','synthetic'),now()]);
    $_POST = ['act'=>'plan_node','id'=>'0','version'=>'0','kind'=>'pump','name'=>'Private-pump','cell'=>'A3',
        'zone_id'=>(string)$zone,'automation'=>'timer','schedule'=>'Private-time','flow'=>'180','notes'=>'Private-design'];
    water_write($uid);
    $_POST = ['act'=>'plan_pipe','id'=>'0','version'=>'1','kind'=>'main','cells'=>'["A3","A1"]','zone_id'=>(string)$zone];
    water_write($uid);
    $network = $context($uid);
    $inputs = $network['inputs'];
    verify($inputs['controls']===[['zone'=>1,'paired'=>true]] && $inputs['nodes'][0]['flow']==180
        && $inputs['nodes'][0]['automation']==='timer' && $inputs['pipes'][0]['cells']===['A3','A1']
        && $empty['signature']!==$network['signature'], 'installed network contributes measurements and pairing status');
    $payload = garden_json([$inputs,irrigation_schema($network)]);
    verify(!str_contains($payload,'Private-') && !str_contains($payload,hash('sha256','synthetic')),
        'references, names of equipment, notes, settings and controller credential excluded from AI input');
    $reply['circuits'][0]['feed'] = 1;
    $reply['circuits'][0]['method'] = 'retain';
    $proposal = irrigation_validate($reply,$network);
    $reply['circuits'][0]['feed'] = 99;
    rejected(fn()=>irrigation_validate($reply,$network),'unlisted connection refused');
    garden_save_option($uid,'proposal',$proposal+['signature'=>$network['signature'],'created'=>now()]);
    $_POST = ['act'=>'grid_plant','from_cell'=>'B1','cell'=>'C1','plant_id'=>(string)$grape['id']];
    grid_plant_write($uid);
    $moved = $context($uid);
    verify($moved['signature']!==garden_map_option($uid,'proposal')['signature'] && count($moved['local'])===3,
        'moving a plant invalidates advice and detaches it from the original shared outlet');
    verify(!farm_review($uid,$source)['actions'] && farm_review($uid,$source)['kept']===['Private-P-B · C1'],
        'reconciliation preserves member moves');

    // Use the contract's signed-in fixture for the consent and credit path. No provider call.
    $member = (int)require_login()['id'];
    $mock = cfg('ai_mock');
    $GLOBALS['CFG']['ai_mock'] = true;
    $state = fn()=>[all('SELECT * FROM garden_zones ORDER BY id'),all('SELECT * FROM garden_runs ORDER BY id'),
        water_plan($member),water_plan($uid),all('SELECT * FROM garden_map ORDER BY user_id,plant_id')];
    $before = $state();
    $credits = ai_tools_used_today(current_user());
    $_POST = ['act'=>'optimise'];
    rejected(fn()=>irrigation_write($member),'optimisation requires consent');
    verify(!garden_map_option($member,'proposal') && ai_tools_used_today(current_user())===$credits,
        'no access to another proposal or credit charged without consent');
    $_POST['consent'] = '1';
    irrigation_write($member);
    verify(garden_map_option($member,'proposal')['signature']===$context($member)['signature']
        && garden_map_option($uid,'proposal')['signature']===$network['signature']
        && ai_tools_used_today(current_user())===$credits+1, 'consented proposal is saved separately for one credit');
    $_POST = ['act'=>'drop_proposal'];
    irrigation_write($member);
    verify(!garden_map_option($member,'proposal') && $state()===$before, 'advice never operates a valve or edits the installed plan');
    $GLOBALS['CFG']['ai_mock'] = $mock;
    $_POST = $post;
})();
