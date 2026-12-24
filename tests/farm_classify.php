<?php
declare(strict_types=1);

(function () {
    $lang = lang();
    $GLOBALS['LANG'] = 'en';
    $records = [
        ['kind'=>'plant','ref'=>'X','cell'=>'A1','species'=>'S'],
        ['kind'=>'plant','ref'=>'Y','cell'=>'B1','species'=>'S','name_en'=>'Local variety','needs_group'=>'Raised bed','crop'=>'other'],
        ['kind'=>'species','ref'=>'S','name_en'=>'Lime','name_ar'=>'ليمون','name_bn'=>'লেবু','group_ref'=>'G'],
        ['kind'=>'irrigation_group','ref'=>'G','name'=>'Orchard south'],
        ['kind'=>'plant','ref'=>'Z','cell'=>'C1','type'=>'Many-flowered shrub'],
        ['kind'=>'plant','ref'=>'T','cell'=>'D1','name'=>'شجرة الرّمان'],
    ];
    $loaded = farm_json_records(garden_json($records));
    verify($loaded[0]['crop']==='lemon' && $loaded[0]['name_bn']==='লেবু' && $loaded[0]['name_ar']==='ليمون'
        && farm_group_info($loaded[0])===['group'=>'Orchard south','source'=>'recorded'],'linked group and multilingual names inherited from species');
    verify($loaded[1]['name_en']==='Local variety' && $loaded[1]['crop']==='other' && $loaded[1]['irrigation_group']==='Raised bed',
        'explicit plant classification overrides catalogue');
    verify($loaded[4]['name_en']==='Many-flowered shrub' && farm_group_info($loaded[4])===['group'=>'Many-flowered shrub','source'=>'suggested']
        && empty($loaded[4]['crop']), 'unfamiliar explicit type gives a provisional cohort only');
    verify($loaded[5]['crop']==='pomegranate' && farm_enrich($loaded)===$loaded,'normalised Arabic and idempotent enrichment');
    verify(farm_group_info(['name_en'=>'Green apple'])===['group'=>'Pome fruit','source'=>'suggested']
        && farm_crop_slug(['name_en'=>'Grapefruit'])==='' && farm_group_info(['name_en'=>'Example 3'])['source']==='unknown',
        'older records classified without substring guesses');
    $old = ['kind'=>'plant','name_en'=>'Lime','irrigation_group'=>FARM_SUGGESTED.'Nut trees'];
    verify(farm_enrich([$old])[0]['irrigation_group']===FARM_SUGGESTED.'Citrus','provisional group follows changed species');
    $GLOBALS['LANG'] = 'ar';
    verify(farm_group_label($old)==='مقترح · الحمضيات' && farm_group_label($loaded[1])==='Raised bed','suggestions localise, recorded groups stay intact');
    $GLOBALS['LANG'] = $lang;
    unset($records[3]);
    rejected(fn()=>farm_json_records(garden_json(array_values($records))), 'dangling group reference rejected');
    rejected(fn()=>farm_json_records(garden_json([['kind'=>'plant','ref'=>'X','cell'=>'A1','type'=>'Lime','group'=>['bad']]])),
        'invalid group metadata rejected');
})();
