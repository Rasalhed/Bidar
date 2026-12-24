<?php
declare(strict_types=1);

// Synthetic exporter text only. Position IDs and quantities must agree with the map tables.
(function () {
    $plants = [
        ['kind'=>'plant','ref'=>'R1-T5-A','name_en'=>'Banana','qty'=>1,'age'=>'1 year','cell'=>'A1'],
        ['kind'=>'plant','ref'=>'R1-T5-B','name_en'=>'Lime','qty'=>1,'age'=>'7 years','cell'=>'B1'],
    ];
    $tokens = ['LOCATION','Demo / Physical layout','2 perennials - 1 planting positions','SOUTH / FIELD',
        'WEST WALL','EAST WALL','NORTH / FIELD','R1','R1-T5','A Banana 1y','B Lime 7y','R1-T6','27/28 Bean'];
    $page = implode("\n",array_map(static fn($t)=>"BT 1 0 0 1 120 300 Tm /F2 10 Tf 12 TL ($t) Tj T* ET",$tokens));
    $records = farm_json_records(garden_json(farm_pdf_layout($page,'Demo',$plants)));
    $counts = array_count_values(array_column($records,'kind'));
    verify($counts['plant']===2 && $counts['position']===2 && $counts['batch']===1 && $counts['occupancy']===1,
        'master cover keeps paired plants and a separate seasonal bed');
    rejected(fn()=>farm_pdf_layout(str_replace('B Lime 7y','B Lime 2y',$page),'Demo',$plants), 'contradictory cover age rejected');
    rejected(fn()=>farm_pdf_layout(str_replace('2 perennials','4 perennials',$page),'Demo',$plants), 'cover plant count mismatch rejected');
    verify(farm_pdf_layout('unrecognised cover','Demo',$plants)===$plants, 'unknown template retains verified plant table only');
})();
