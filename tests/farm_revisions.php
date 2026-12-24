<?php
declare(strict_types=1);

// Synthetic physical PDF pages, including a vacant slot before and after a correction.
(function () {
    $uid = ins('INSERT INTO users (name,email,pass_hash,created_at) VALUES (?,?,?,?)',
        ['Revision tester','revision@example.com','fixture',now()]);
    $drawing = static function(int $outlets, string $name='Orchard'): array {
        $labels = ['LOCATION',"$name / Physical layout",'3 perennials - 3 planting positions',
            'SOUTH / FIELD','WEST WALL','EAST WALL','NORTH / FIELD','R1'];
        $slots = $outlets ? ['Lime 1y','Fig 2y','Mango 5y','Vacant'] : ['Key lime 3y','Fig 3y','Vacant','Plum 1y'];
        foreach ($slots as $i=>$label) array_push($labels,'R1-T'.($i+1),$label);
        if ($outlets) $labels[] = "Row R1 has $outlets outlets per position.";
        $page = '';
        foreach ($labels as $i=>$s) $page .= 'BT 1 0 0 1 '.($i*25)." 300 Tm /F2 10 Tf ($s) Tj ET\n";
        return farm_json_records(garden_json(farm_pdf_layout($page,null,[])));
    };
    $original = $drawing(1);
    $interim = $drawing(2);
    $corrected = $drawing(0);
    $context = fn()=>irrigation_context($uid,grid_planner_data($uid),plants_of($uid),farm_saved_layout($uid));
    farm_apply($uid,$original);
    q("UPDATE garden_plants SET age='7 years',notes='Grafted' WHERE user_id=? AND plant_ref='R1-T2'",[$uid]);
    q('UPDATE garden_map SET x=2 WHERE user_id=? AND x=1 AND y=2',[$uid]);
    $before = array_column(plants_of($uid),null,'plant_ref');
    $review = farm_review($uid,$corrected,true);
    $change = $review['revision'];
    verify(!$review['conflicts'] && $review['replaceLayout'] && $change['beforeOutlets']===4 && $change['afterOutlets']===0
        && $change['added']===['R1-T4'] && $change['removed']===['R1-T3']
        && in_array('R1-T1',$change['updated'],true) && in_array('R1-T2',$change['preserved'],true),
        'same-site PDF previews additions, removals, corrections and protected edits');
    verify(farm_review($uid,$drawing(0,'Different site'),true)['conflicts'] && farm_review($uid,$corrected)['conflicts'],
        'another site or an inventory cannot replace the drawing');
    rejected(fn()=>farm_apply($uid,$corrected,''),'replacing a drawing requires explicit confirmation');
    verify(farm_saved_layout($uid)===$original && plants_of($uid)===array_values($before),
        'preview and rejected replacement leave the garden unchanged');

    farm_apply($uid,$interim,farm_review($uid,$interim,true)['revision']['token']);
    rejected(fn()=>farm_apply($uid,$corrected,$change['token']),'a superseded preview cannot overwrite a newer drawing');
    verify($context()['inputs']['reported_outlets']===8 && plants_of($uid)===array_values($before),
        'the intervening outlet edit survives without a partial plant update');
    farm_apply($uid,$corrected,farm_review($uid,$corrected,true)['revision']['token']);
    $after = array_column(plants_of($uid),null,'plant_ref');
    $grid = array_column(grid_planner_data($uid)['plants'],'cell','ref');
    verify($after['R1-T1']['id']===$before['R1-T1']['id'] && $after['R1-T1']['name_en']==='Key lime'
        && $after['R1-T1']['age']==='3 years' && $after['R1-T2']===$before['R1-T2'] && $grid['R1-T2']==='B2',
        'correct imported fields in place while retaining manual changes and moves');
    verify(count($after)===4 && $after['R1-T3']===$before['R1-T3'] && $grid['R1-T3']==='A3'
        && $grid['R1-T4']==='A4' && farm_saved_layout($uid)===$corrected && $context()['inputs']['reported_outlets']===0,
        'replace the drawing and remove old outlets while retaining inventory history');
    $again = farm_review($uid,$corrected,true);
    verify(!$again['conflicts'] && !$again['saveLayout'] && !$again['revision'] && !$again['actions'],
        'repeating the corrected PDF has no further effect');
})();
