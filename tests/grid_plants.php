<?php
declare(strict_types=1);

// Run inside the garden contract's disposable SQLite and MySQL databases.
(function () {
    $oldPost = $_POST;
    $oldLang = lang();
    $GLOBALS['LANG'] = 'en';
    $newUser = fn(string $email) => ins('INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,?,?)',
        ['Grid tester',$email,'fixture',now()]);
    $owner = $newUser('grid@example.com');
    $other = $newUser('grid-other@example.com');
    $zone = ins('INSERT INTO garden_zones (user_id,name,settings,created_at) VALUES (?,?,?,?)', [$owner,'North','{}',now()]);
    $write = static function (int $user, array $fields) {
        $_POST = $fields + ['act'=>'grid_plant','plant_id'=>'0','from_cell'=>''];
        grid_plant_write($user);
    };
    $position = fn(int $id) => one('SELECT x,y,zone_id FROM garden_map WHERE user_id=? AND plant_id=?', [$owner,$id]);

    $write($owner, ['cell'=>'A1','name'=>'Apple','age'=>'4 years','plant_ref'=>'Tree-1','zone_id'=>(string)$zone]);
    $write($owner, ['cell'=>'B1','crop'=>'mango']);
    [$apple,$mango] = plants_of($owner);
    $id = (string)$apple['id'];
    verify($apple['age']==='4 years' && $apple['plant_ref']==='Tree-1' && $mango['plant_ref']!=='' &&
        (int)$position((int)$id)['x']===1 && (int)$position((int)$mango['id'])['x']===2, 'adjacent grid plants by name or type');
    $move = ['plant_id'=>$id,'from_cell'=>'A1','cell'=>'B1','age'=>'5 years'];
    rejected(fn()=>$write($owner,$move), 'occupied destination rejected');
    rejected(fn()=>$write($other,$move), 'cannot edit another member’s plant');
    rejected(fn()=>$write($other,['cell'=>'A1','crop'=>'fig','zone_id'=>(string)$zone]), 'cannot use another member’s valve');
    rejected(fn()=>$write($owner,['cell'=>'C1','crop'=>'fig','plant_ref'=>'tree-1']), 'duplicate plant reference refused');
    rejected(fn()=>$write($owner,['cell'=>'C1','crop'=>'unknown']), 'unsupported type refused');
    rejected(fn()=>$write($owner,['cell'=>'C1','name'=>'Oak','age'=>str_repeat('x',41)]), 'invalid age refused');
    rejected(fn()=>$write($owner,['cell'=>'A9','name'=>'Oak']), 'off-grid entry refused');
    rejected(fn()=>$write($owner,['cell'=>'C1','plant_ref'=>'renamed']+$move), 'cannot rename a linked reference inline');
    q("INSERT INTO garden_landmarks (user_id,x,y,kind,label) VALUES (?,3,1,'path','Walkway')", [$owner]);
    rejected(fn()=>$write($owner,['cell'=>'C1']+$move), 'landmark protected');
    verify(count(plants_of($owner))===2 && plant_of($owner,(int)$id)['age']==='4 years', 'rejected changes preserve inventory');
    $GLOBALS['LANG'] = 'ar';
    $write($owner, ['cell'=>'L8','name'=>'تفاح']+$move);
    $p = plant_of($owner,(int)$id);
    $m = $position((int)$id);
    verify(count(plants_of($owner))===2 && $p['name_ar']==='تفاح' && $p['name_en']==='Apple' && $p['age']==='5 years'
        && (int)$m['x']===12 && (int)$m['y']===8 && (int)$m['zone_id']===$zone, 'move retains plant ID, translation and valve');
    rejected(fn()=>$write($owner,['cell'=>'D1']+$move), 'stale grid move rejected');
    $write($owner, ['act'=>'grid_unmap','plant_id'=>$id,'from_cell'=>'L8']);
    verify(!$position((int)$id) && plant_of($owner,(int)$id)===$p, 'unmap preserves inventory');
    $persistent = add_plant($owner, ['name_bn'=>'আম','crop'=>'mango','qty'=>3,'age_band'=>'old','notes'=>'Keep']);
    $before = plant_of($owner,$persistent);
    $write($owner, ['plant_id'=>(string)$persistent,'cell'=>'A1']);
    verify($before===plant_of($owner,$persistent) && (int)$position($persistent)['x']===1, 'place an inventory plant without losing metadata');
    $_POST = $oldPost;
    $GLOBALS['LANG'] = $oldLang;
})();
