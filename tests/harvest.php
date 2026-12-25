<?php
declare(strict_types=1);

(static function (int $uid): void {
    $post=$_POST;
    $get=$_GET;
    $language=lang();
    db()->beginTransaction();
    try {
        $GLOBALS['LANG']='en';
        $other=ins("INSERT INTO users (name,email,pass_hash,created_at) VALUES ('Harvest','harvest@example.org','fixture',?)",[now()]);
        $a=add_plant($uid,['crop'=>'date','plant_ref'=>'D1']);
        $b=add_plant($uid,['crop'=>'date','plant_ref'=>'D2']);
        $bed=add_plant($uid,['crop'=>'tomato','plant_ref'=>'Bed 3','qty'=>20]);
        $save=static function (string $target,string $weight,string $season='summer',int $id=0) use($uid) {
            $_POST=['act'=>'harvest','id'=>(string)$id,'target'=>$target,'year'=>date('Y'),'kg'=>$weight,'season'=>$season];
            return harvest_apply($uid);
        };
        $save("plant:$a",'١٢٫٧٥');
        $save("plant:$b",'2.005');
        $save('all:tomato','5');
        verify((int)val("SELECT SUM(grams) FROM garden_harvests WHERE user_id=? AND crop='date'",[$uid])===14755
            && harvest_kg(14755)==='14.755' && harvest_kg(5000)==='5','harvest combines individual trees to the gram and stores crop totals once');
        rejected(fn()=>$save("plant:$a",'1'),'duplicate weight cannot double count a tree');
        rejected(fn()=>$save('all:date','20'),'crop totals cannot overlap individual tree weights');
        rejected(fn()=>$save('all:date','20','annual'),'annual and seasonal totals cannot overlap');
        rejected(fn()=>$save("plant:$bed",'1','winter'),'a multi-plant bed cannot be recorded as one tree');
        rejected(fn()=>$save('all:tomato','-2'),'negative harvest rejected');
        rejected(fn()=>$save('all:tomato','0.0001'),'sub-gram harvest rejected');
        $id=(int)val('SELECT id FROM garden_harvests WHERE user_id=? AND plant_id=?',[$uid,$a]);
        $save('','0','summer',$id);
        verify((int)harvest_record($uid,$id)['grams']===0,'zero harvest is an editable outcome');
        $_GET=['year'=>date('Y')];
        ob_start(); harvest_view($uid); $html=ob_get_clean();
        verify(str_contains($html,'D1') && str_contains($html,'2.005') && isset(garden_delete_summary($uid)['garden_harvests']),
            'harvest history shows tree references and is included in garden erasure');
        rejected(fn()=>harvest_apply($other),'another member cannot edit the weight');
        $_POST['id']='0'; $_POST['target']="plant:$b";
        rejected(fn()=>harvest_apply($other),'cannot claim a plant from another garden');
        $_POST=['act'=>'delete_harvest','id'=>(string)$id];
        rejected(fn()=>harvest_apply($other),'another member cannot delete the weight');
        harvest_apply($uid);
        verify((int)val('SELECT COUNT(*) FROM garden_harvests WHERE user_id=?',[$uid])===2,'harvest deletion leaves other records alone');
    } finally {
        db()->rollBack();
        $_POST=$post;
        $_GET=$get;
        $GLOBALS['LANG']=$language;
    }
})($uid);
