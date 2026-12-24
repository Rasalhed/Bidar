<?php
declare(strict_types=1);

// Called by garden_contract.php against both disposable databases.
(function(int $uid) {
    $prior = $_POST;
    $other = ins('INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,?,?)',
        ['Water test','water-test@example.com','fixture',now()]);
    $zone = ins('INSERT INTO garden_zones (user_id,name,settings,created_at) VALUES (?,?,?,?)',
        [$uid,'Test manifold','{}',now()]);
    $runs = all('SELECT * FROM garden_runs ORDER BY id');
    $zones = all('SELECT * FROM garden_zones ORDER BY id');
    $empty = ['version'=>0,'nodes'=>[],'pipes'=>[]];
    verify(water_plan($uid)===$empty, 'new water plan starts empty');
    $pump = ['act'=>'plan_node','version'=>'0','id'=>'0','kind'=>'pump','cell'=>'A8','name'=>'مضخة',
        'flow'=>'950','pressure'=>'2.5','power'=>'0','zone_id'=>(string)$zone,'model'=>'P4',
        'automation'=>'timer','schedule'=>'Friday','notes'=>'Near the gate'];
    $_POST = $pump;
    water_write($uid);
    $plan = water_plan($uid);
    $p = $plan['nodes'][0];
    verify($plan['version']===1 && $p['name']==='مضخة' && $p['pressure']===2.5 && $p['power']==0
        && $p['schedule']==='Friday' && water_plan($other)===$empty,'pump details stay private');
    rejected(fn()=>water_write($uid),'concurrent stale drawing rejected');
    rejected(fn()=>water_write($other),'other member cannot associate a foreign zone');
    $_POST = ['version'=>'1','id'=>(string)$p['id'],'cell'=>'B1','power'=>''] + $pump;
    water_write($uid);
    $p = water_plan($uid)['nodes'][0];
    verify($p['cell']==='B1' && $p['power']===null,'move equipment and clear an unknown measurement');
    $pipe = ['act'=>'plan_pipe','version'=>'2','id'=>'0','kind'=>'drip','cells'=>'["B1","C1","C5"]',
        'diameter'=>'12.5','length'=>'8.4','zone_id'=>(string)$zone];
    foreach (['zero-length segment'=>['cells'=>'["B1","B1"]'], 'off-grid point'=>['cells'=>'["A1","M2"]'],
              'non-array route'=>['cells'=>'{"0":"B1","1":"C1"}'], 'negative length'=>['length'=>'-1'],
              'non-finite diameter'=>['diameter'=>'1e999'], 'oversized notes'=>['notes'=>str_repeat('x',501)]] as $reason=>$bad) {
        $_POST = $bad + $pipe;
        rejected(fn()=>water_write($uid),'invalid pipe refused for '.$reason);
    }
    $_POST = $pipe;
    water_write($uid);
    garden_tx(function() use ($uid,$zone) {
        chat_lock_map($uid);
        water_forget_zone($uid, $zone);
    });
    $plan = water_plan($uid);
    $line = $plan['pipes'][0];
    verify($plan['version']===4 && $plan['nodes'][0]['zone_id']===0 && $line['zone_id']===0
        && $line['cells']===['B1','C1','C5'] && $line['diameter']===12.5, 'unlink zone without losing pipe geometry');
    $_POST = ['act'=>'plan_remove_node','version'=>'4','id'=>(string)$p['id']];
    water_write($uid);
    verify(water_plan($uid)['nodes']===[] && water_plan($uid)['pipes']===[$line], 'removing equipment preserves pipe routes');
    $_POST = ['act'=>'plan_remove_pipe','version'=>'5','id'=>(string)$line['id']];
    water_write($uid);
    verify(water_plan($uid)['pipes']===[] && $runs===all('SELECT * FROM garden_runs ORDER BY id')
        && $zones===all('SELECT * FROM garden_zones ORDER BY id'), 'drawing never programs irrigation equipment');
    water_forget_user($uid);
    verify(water_plan($uid)===$empty,'account deletion drops the private network');
    $_POST = $prior;
})($uid);
