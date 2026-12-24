<?php
declare(strict_types=1);

// A one-page drawing with no grid tables. The page references its two Flate streams in
// reverse file order, with a break in the middle of a plant name.
(function () {
    $pdf = static function (string $page): string {
        $split = strpos($page,'Banana');
        $cut = $split===false ? intdiv(strlen($page),2) : $split+3;
        $objects = [
            1=>'<</Type/Catalog/Pages 2 0 R>>',
            2=>'<</Type/Pages/Count 1/Kids[3 0 R]>>',
            3=>'<</Type/Page/Parent 2 0 R/MediaBox[0 0 600 600]/Resources<</Font<</F2 4 0 R>>>>/Contents[6 0 R 5 0 R]>>',
            4=>'<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>',
        ];
        foreach ([substr($page,$cut),substr($page,0,$cut)] as $part) {
            $bytes = gzcompress($part);
            $objects[] = '<</Filter/FlateDecode/Length '.strlen($bytes).">>\nstream\n".$bytes."\nendstream";
        }
        $data = "%PDF-1.7\n";
        $xref = "xref\n0 7\n0000000000 65535 f \n";
        foreach ($objects as $n=>$object) {
            $xref .= sprintf("%010d 00000 n \n",strlen($data));
            $data .= "$n 0 obj\n$object\nendobj\n";
        }
        return $data.$xref."trailer\n<</Size 7/Root 1 0 R>>\nstartxref\n".strlen($data)."\n%%EOF\n";
    };
    $text = static fn($x,$y,$s)=>"BT 1 0 0 1 $x $y Tm /F2 10 Tf 12 TL ($s) Tj T* ET\n";
    $page = $text(20,560,'LOCATION').$text(20,540,'Demo / Physical layout').$text(280,540,'4 perennials - 3 planting positions')
        .$text(200,500,'SOUTH / FIELD').$text(10,400,'R2')
        .$text(125,400,'R2-P1').$text(125,380,'A Banana 1y').$text(125,360,'B Lime 7y')
        .$text(300,400,'R2-P2').$text(300,380,'A Vacant').$text(300,360,'B Kiwi 5y')
        .$text(10,300,'R1').$text(40,300,'Water tank').$text(125,300,'R1-T1').$text(125,280,'Mango 9y')
        .$text(300,300,'R1-E1').$text(300,280,'27/28 Bean').$text(425,300,'R1-E2').$text(425,280,'27/28 Bean')
        ."q 0 1 -1 0 240 260 cm\n".$text(0,0,'P A T H')."Q\n"
        .$text(10,40,'WEST WALL').$text(200,40,'NORTH / FIELD').$text(460,40,'EAST WALL');
    $raw = farm_pdf_records($pdf($page),$coverage);
    $records = farm_json_records(garden_json($raw));
    foreach ($records as $r) $by[$r['kind']][$r['ref']] = $r;
    $plants = $by['plant'];
    verify($coverage===null && count($plants)===4 && $plants['R1-T1']['cell']==='A1'
        && $plants['R2-P1-A']['cell']==='B1' && $plants['R2-P1-B']['cell']==='C1'
        && $plants['R2-P1-A']['name_en']==='Banana' && $plants['R2-P1-A']['age']==='1 year'
        && $plants['R2-P2-B']['cell']==='C2' && !isset($plants['R2-P2-A']),
        'standalone PDF uses page order and retains shared and vacant slots');
    verify(count($by['batch'])===1 && count($by['occupancy'])===2 && farm_source_north($records)==='bottom'
        && !array_diff(['path','tank'],array_column($by['feature'],'feature_type')),
        'standalone drawing retains seasonal occupancy, orientation, path and tank');
    $more = $page.$text(40,400,'PUMP1').$text(480,400,'Valve 2').$text(450,230,'Drip line')
        .$text(10,30,'Row R2 has one outlet per position.').$text(10,20,'Area R rises 50 cm at each flight of steps.');
    $expanded = farm_json_records(garden_json(farm_pdf_records($pdf($more))));
    foreach ($expanded as $r) $water[$r['kind']][$r['ref']] = $r;
    verify(array_column($water['outlet'],'count','position')===['R2-P1'=>1,'R2-P2'=>1]
        && !array_diff(['tank','pump','pipe','valve','steps'],array_column($water['feature'],'feature_type'))
        && $water['feature']['TANK']['row']==='R1' && !farm_pdf_water_kind('Line 8'),
        'irrigation markers and one outlet per physical position, including shared holes');
    verify($water['area']['AREA-R1']['level_m']==0.5 && $water['area']['AREA-R2']['level_m']==1,
        'relative rises from a specified height per flight');
    $down = str_replace('rises 50 cm','descends 0.5 m',$more);
    $lower = farm_json_records(garden_json(farm_pdf_records($pdf($down))));
    $levels = array_column(array_filter($lower,fn($r)=>$r['kind']==='area'),'level_m','ref');
    verify($levels['MAIN']==0 && $levels['AREA-R1']==-0.5 && $levels['AREA-R2']==-1,
        'relative drops measured from main level');
    $legacy = $lower;
    foreach ($legacy as &$r) {
        if ($r['kind']==='area' && $r['ref']==='MAIN') unset($r['level_m']);
        if ($r['kind']==='feature') unset($r['row']);
        if ($r['ref']==='STEPS') $r['notes'] = '';
    }
    unset($r);
    verify(farm_source_upgrade($legacy,$lower) && !farm_source_upgrade($legacy,$expanded)
        && !farm_source_upgrade($lower,$lower), 'same drawing can fill missing metadata without replacing conflicting levels');
    $single = $text(20,560,'LOCATION').$text(20,540,'Small / Physical layout').$text(280,540,'1 perennial - 1 planting position')
        .$text(200,500,'SOUTH / FIELD').$text(10,300,'R1').$text(125,300,'R1-T1').$text(125,280,'Banana 2y')
        .$text(10,40,'WEST WALL').$text(200,40,'NORTH / FIELD').$text(460,40,'EAST WALL');
    verify(count(array_filter(farm_pdf_records($pdf($single)),fn($r)=>$r['kind']==='plant'))===1,'singular planting position');
    foreach (['4 perennials'=>'5 perennials','3 planting positions'=>'2 planting positions'] as $from=>$to) {
        rejected(fn()=>farm_pdf_records($pdf(str_replace($from,$to,$page))), 'standalone drawing rejects conflicting '.$from);
    }
    verify(farm_pdf_records($pdf($text(20,500,'Other document')))===[], 'unrelated PDF has no plant records');
})();
