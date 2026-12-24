<?php
declare(strict_types=1);

// Synthetic members in the disposable garden contract database.
(function () {
    $post = $_POST;
    $session = $_SESSION;
    $member = fn($email)=>ins('INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,?,?)',
        ['Garden owner',$email,'fixture',now()]);
    $uid = $member('delete-garden@example.com');
    $other = $member('keep-garden@example.com');
    $_SESSION['uid'] = $uid;
    $source = farm_json_records(garden_json([
        ['kind'=>'site','ref'=>'S','name'=>'Demo'],
        ['kind'=>'plant','ref'=>'P1','name_en'=>'Lime','cell'=>'A1'],
    ]));
    foreach ([$uid,$other] as $owner) {
        farm_apply($owner,$source);
        garden_save_option($owner,'compass',['north'=>'top','viewNorth'=>'bottom']);
        q("INSERT INTO garden_landmarks (user_id,x,y,kind,label) VALUES (?,2,2,'path','Lane')",[$owner]);
        $_POST = ['act'=>'plan_node','id'=>'0','version'=>'0','kind'=>'tank','name'=>'Tank','cell'=>'B1'];
        water_write($owner);
    }
    $plant = (int)plants_of($uid)[0]['id'];
    $otherBefore = grid_planner_data($other);
    q("INSERT INTO questions (user_id,plant_id,title,body,plant_note,created_at,last_activity) VALUES (?,?,'Keep','Question','Snapshot',?,?)",[$uid,$plant,now(),now()]);
    q("INSERT INTO diagnoses (user_id,plant_id,note,created_at) VALUES (?,?,'Keep',?)",[$uid,$plant,now()]);
    q("INSERT INTO ai_log (user_id,kind,ts) VALUES (?,'garden',?)",[$uid,now()]);
    q("INSERT INTO garden_chat_turns (user_id,thread,seq,question,answer,tool,draft,applied,created_at)
        VALUES (?,?,1,'Layout','Keep','map','[{}]',1,?)",[$uid,bin2hex(random_bytes(12)),now()]);
    q("INSERT INTO care_trees (user_id,crop,created_at) VALUES (?,'lemon',?)",[$uid,now()]);
    q("INSERT INTO my_crops (user_id,crop) VALUES (?,'lemon')",[$uid]);
    q("INSERT INTO garden_log (user_id,plant_id,kind,day,created_at) VALUES (?,?,'water','2025-01-01',?)",[$uid,$plant,now()]);
    q("INSERT INTO garden_tasks (user_id,category,due_date,title,created_at) VALUES (?,'watering','2025-01-01','Check',?)",[$uid,now()]);
    $zone = ins("INSERT INTO garden_zones (user_id,name,settings,secret_hash,created_at) VALUES (?,'Test','{}',?,?)",
        [$uid,hash('sha256','delete fixture'),now()]);
    $sample = ins("INSERT INTO garden_samples (user_id,zone_id,measured_at,vwc,rain_mm,standing,origin) VALUES (?,?,?,10,0,0,'manual')",[$uid,$zone,now()]);
    q("INSERT INTO garden_runs (user_id,zone_id,sample_id,start_at,seconds,litres,status,created_at,updated_at)
        VALUES (?,?,?,?,10,1,'completed',?,?)",[$uid,$zone,$sample,now()-86400,now(),now()]);
    $_SESSION['farm_preview'] = ['uid'=>$uid,'records'=>$source];
    $_SESSION['zone_key_'.$uid] = [$zone,'fixture'];
    $_SESSION['garden_extract_'.$uid] = ['fixture'];

    $request = fn()=>['act'=>'delete_garden','token'=>garden_delete_request($uid)['token'],'confirm'=>'1'];
    $_POST = ['confirm'=>'0'] + $request();
    rejected(fn()=>garden_delete_confirm($uid),'garden deletion requires explicit confirmation');
    $_POST = ['token'=>'invalid'] + $request();
    rejected(fn()=>garden_delete_confirm($uid),'garden deletion rejects wrong token');
    $_POST = $request();
    rejected(fn()=>garden_delete_confirm($other),'garden deletion token is owner-specific');
    $_POST = $request();
    add_plant($uid,['plant_ref'=>'P2','name_en'=>'Pear']);
    rejected(fn()=>garden_delete_confirm($uid),'inventory changes require a fresh deletion review');
    verify(count(plants_of($uid))===2 && isset($_SESSION['farm_preview']) && grid_planner_data($other)===$otherBefore,
        'rejected deletion preserves garden records and import preview');

    if (db_driver()==='sqlite') {
        db()->exec("CREATE TRIGGER interrupt_garden_delete BEFORE DELETE ON garden_profiles
            BEGIN SELECT RAISE(ABORT, 'interrupted garden deletion'); END");
        $_POST = $request();
        try { garden_delete_confirm($uid); throw new RuntimeException('expected rollback'); }
        catch (PDOException $e) { verify(str_contains($e->getMessage(),'interrupted garden deletion')
            && count(plants_of($uid))===2 && farm_saved_layout($uid)===$source && isset($_SESSION['farm_preview'])
            && (int)val('SELECT plant_id FROM diagnoses WHERE user_id=?',[$uid])===$plant, 'interrupted deletion rolls back every change'); }
        db()->exec('DROP TRIGGER interrupt_garden_delete');
    }

    $_POST = $request();
    garden_delete_confirm($uid);
    $count = fn($table)=>(int)val("SELECT COUNT(*) FROM $table WHERE user_id=?",[$uid]);
    $tables = ['garden_profiles','garden_plants','garden_tasks','garden_map','garden_log','garden_farm_layouts',
        'garden_map_options','garden_landmarks','garden_water_plans','garden_runs','garden_samples','garden_zones','care_trees','my_crops'];
    verify(!array_sum(array_map($count,$tables)),'confirmed deletion clears inventory, profile, tasks, maps, water and legacy records');
    verify(!isset($_SESSION['farm_preview']) && !isset($_SESSION['zone_key_'.$uid]) && !isset($_SESSION['garden_extract_'.$uid]),
        'garden deletion clears stale session previews and pairing details');
    verify(val('SELECT email FROM users WHERE id=?',[$uid])==='delete-garden@example.com' && $count('ai_log')===1
        && val('SELECT plant_note FROM questions WHERE user_id=? AND plant_id=0',[$uid])==='Snapshot'
        && val('SELECT note FROM diagnoses WHERE user_id=? AND plant_id=0',[$uid])==='Keep'
        && val("SELECT answer FROM garden_chat_turns WHERE user_id=? AND draft='' AND applied=0",[$uid])==='Keep',
        'account, AI usage, community posts, diagnoses and chat survive without obsolete links or map drafts');
    verify(grid_planner_data($other)===$otherBefore && farm_saved_layout($other)===$source,
        'another member retains the same plant IDs, layout, water system and compass');
    farm_apply($uid,$source);
    rejected(fn()=>garden_delete_confirm($uid),'a used deletion token cannot remove a reimported garden');
    verify(count(plants_of($uid))===1 && $count('garden_map')===1 && farm_saved_layout($uid)===$source
        && !farm_review($uid,$source)['actions'],'the same file can be imported cleanly and exactly once');
    $_POST = $post;
    $_SESSION = $session;
})();
