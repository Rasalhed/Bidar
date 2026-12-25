<?php
declare(strict_types=1);

/**
 * Use the live drawing for distances and crossings. The original row and
 * equipment inventory remains separate so a sketched pipe never becomes a feed.
 */
function irrigation_geometry(array $plan): array
{
    $scene = $plan['scene'];
    $cells = $features = [];
    $linked = array_column($plan['plants'],'cell');
    foreach ($plan['water']['nodes'] as $node) $linked[] = $node['cell'];
    foreach ($plan['water']['pipes'] as $pipe) array_push($linked,...$pipe['cells']);
    foreach (array_unique($linked) as $cell) {
        // Free bends already encode their coordinates as @x,y.
        if (!$cell || $cell[0]==='@') continue;
        $slot = $scene['slots'][$cell] ?? null;
        if (isset($scene['moves'][$cell])) $cells[$cell] = $scene['moves'][$cell];
        elseif ($slot) $cells[$cell] = [$slot['x'],$slot['y']];
        elseif (preg_match('/\A[A-L][1-8]\z/',$cell)) {
            $cells[$cell] = [(ord($cell[0])-64.5)*100,((int)$cell[1]-.5)*112.5];
        }
    }
    foreach ($scene['features'] as $feature) {
        if (!$feature['points']) continue;
        $kind = $feature['kind'];
        $origin = !empty($feature['edited']) ? 'edited'
            : (str_starts_with($feature['id'],'user:') ? 'manual' : (isset($feature['cell']) ? 'landmark' : 'import'));
        // Only reveal shape, anonymous geometry and measured dimensions.
        $points = array_map(static fn($p)=>[round($p[0],2),round($p[1],2)],$feature['points']);
        $shape = compact('kind','origin','points');
        if (scene_kind_shape($kind)==='line') $shape['width'] = $feature['width'];
        foreach (['level_m','length_m','width_m'] as $key) {
            if (isset($feature[$key])) $shape[$key] = $feature[$key];
        }
        $features[] = $shape;
    }
    return ['size'=>[1200,900],'north'=>$scene['north'] ?: null,'cells'=>$cells,'features'=>$features];
}

/**
 * Index individual plants under physical supply points. The provider gets small local numbers,
 * never member IDs, original references, files, free-form notes or device settings.
 */
function irrigation_context(int $uid, array $plan, array $plants, array $records): array
{
    $index = $byRow = $outlets = $beds = $known = $local = $points = [];
    foreach ($records as $r) {
        $index[$r['kind']][$r['ref']] = $r;
        if ($r['kind']==='position') $byRow[$r['row']][] = $r;
        if ($r['kind']==='outlet') $outlets[$r['position']] = ($outlets[$r['position']]??0) + $r['count'];
        if ($r['kind']==='occupancy') $beds[$r['batch']][] = $r['position'];
    }
    $chart = physical_diagram($index,$byRow);
    $locations = $tankRows = $sourceRows = [];
    foreach (array_values($chart['rows']) as $i=>$row) {
        $ref = $row['ref'];
        $split = $chart['splits'][$ref] ?? null;
        if (isset($chart['tanks'][$ref])) $tankRows[] = $i+1;
        $level = $index['area'][$row['area']??'']['level_m'] ?? null;
        $equipment = array_column($chart['waterByRow'][$ref]??[],'feature_type');
        if (isset($chart['tanks'][$ref])) $equipment[] = 'tank';
        $sourceRows[] = ['row'=>$i+1,'level_m'=>$level,'equipment'=>$equipment];
        foreach ($byRow[$ref] as $j=>$pos) {
            $locations[$pos['ref']] = ['row'=>$i+1,'slot'=>$j+1,
                'level_m'=>$level,
                'path_side'=>$split===null ? null : ($j<$split ? 'left':'right'),
                'outlets'=>$outlets[$pos['ref']] ?? null];
        }
    }
    $zones = $controls = [];
    foreach ($plan['zones'] as $i=>$z) {
        $zones[$z['id']] = $i+1;
        $controls[] = ['zone'=>$i+1,'paired'=>(bool)$z['paired']];
    }
    $nodes = $pipes = $feeds = [];
    foreach ($plan['water']['nodes'] as $i=>$n) {
        $canFeed = in_array($n['kind'],['source','tank','pump','filter','valve','junction'],true);
        if ($canFeed) $feeds[$i+1] = $n['name'].' · '.$n['cell'];
        $nodes[] = ['feed'=>$canFeed ? $i+1 : 0,'zone'=>$zones[$n['zone_id']]??0]
            + array_intersect_key($n,array_flip(['kind','cell','flow','pressure','power','automation']));
    }
    foreach ($plan['water']['pipes'] as $pipe) {
        $pipes[] = ['zone'=>$zones[$pipe['zone_id']]??0]
            + array_intersect_key($pipe,array_flip(['kind','cells','length','diameter']));
    }
    $inventory = array_column($plants,null,'id');
    $mapped = $keys = [];
    foreach ($plan['plants'] as $p) {
        if (!$p['cell']) continue;
        $r = $inventory[$p['id']];
        $origin = $index['plant'][$p['ref']] ?? [];
        $original = ($origin['cell']??$p['cell'])===$p['cell'] && !isset($plan['scene']['moves'][$p['cell']]);
        $pos = $original ? ($origin['position']??'') : '';
        $key = $pos!=='' ? 'position-'.$pos : 'cell-'.$p['cell'];
        $id = $known[$key] ??= 'p'.(count($points)+1);
        $points[$id] ??= ['location'=>$locations[$pos]??null,'plants'=>[]];
        $group = $p['needs']['source']==='suggested' ? (farm_match_plant($r)[0] ?? $p['needs']['group']) : $p['needs']['group'];
        $species = $index['species'][$origin['species']??''] ?? [];
        $points[$id]['plants'][] = ['cell'=>$p['cell'],'plant'=>garden_label($r,'name','en'),
            'species'=>garden_label($species,'name','en') ?: farm_first_name($origin,['scientific','species_name','plant_type','type']),
            'type'=>$p['type'],'variety'=>plant_variety($r)['name']??null,'age'=>$r['age'] ?: $r['age_band'],'quantity'=>$p['qty'],'group'=>$group,
            'group_source'=>$p['needs']['source'],'zone'=>$zones[$p['zone_id']]??0,
            'irrigation'=>$r['irrigation'],'water'=>$r['water']];
        $local[$id]['cells'][] = $p['cell'];
        $local[$id]['names'][] = $p['label'];
        $local[$id]['refs'][] = $p['ref'].' · '.$p['cell'];
        $mapped[$p['ref']] = true;
        $keys[] = [$p['id'],$p['ref']];
    }
    foreach ($beds as $batchRef=>$positions) {
        $batch = $index['batch'][$batchRef];
        $species = $index['species'][$batch['species']];
        $id = 'p'.(count($points)+1);
        $points[$id] = ['seasonal'=>garden_label($species,'name','en') ?: $batch['name'],'season'=>$batch['season']??'',
            'positions'=>array_map(fn($pos)=>$locations[$pos]??null,$positions)];
        $local[$id] = ['cells'=>[],'names'=>[garden_label($species,'name') ?: $batch['name']],'refs'=>$positions];
        $keys[] = [$batchRef,$positions];
    }
    $features = [];
    $hidden = [];
    foreach ($plan['scene']['removed'] ?? [] as $removed) $hidden[$removed['id']] = true;
    foreach ($index['feature']??[] as $feature) {
        if ($hidden && isset($hidden[scene_import_item($feature,'marker',[])['id']])) continue;
        $kind = $feature['feature_type']??'';
        if ($kind==='water' && preg_match('/\b(tank|cistern)\b|خزان/i',$feature['name'])) $kind = 'tank';
        if (in_array($kind,[...FARM_WATER_FEATURES,'path','bed','wall','fence','steps','building','door','gate'],true)) $features[] = $kind;
    }
    $landmarks = [];
    foreach (garden_landmarks($uid) as $m) {
        if (!isset($hidden['src:mark:'.$m['id']])) $landmarks[] = ['kind'=>$m['kind'],'cell'=>chat_cell((int)$m['x'],(int)$m['y'])];
    }
    $drawing = irrigation_geometry($plan);
    $inputs = compact('points','nodes','pipes','controls','features','tankRows','landmarks','sourceRows','drawing')
        + ['grid_north'=>$plan['north']?:null,'reported_outlets'=>array_sum($outlets)];
    $signature = hash('sha256',garden_json([$inputs,$keys,$plan['water']['version']]));
    $missing = array_diff_key($index['plant']??[],$mapped);
    $unplaced = count($plan['plants'])-count($mapped);
    return compact('inputs','local','signature','feeds','missing','unplaced');
}

function irrigation_options(): array
{
    return [
        'method'=>[
            'drip'=>L('خط تنقيط مستقل مع نقاطات قابلة للفحص.', 'Give this group its own drip lateral with accessible emitters.'),
            'retain'=>L('احتفظ بالفرع الحالي بعد التحقق من انتظام التوزيع.', 'Keep this branch if discharge is uniform at both ends.'),
            'split'=>L('افصل المخارج القابلة للضبط على الفرع المشترك.', 'Use separately adjustable outlets on the shared branch.'),
            'compensate'=>L('راجع إمكانية استخدام نقاطات معوّضة للضغط بعد القياس.', 'Check whether measured pressure allows pressure-compensating emitters.'),
            'isolate'=>L('خصّص فرعاً بصمام مستقل يمكن إغلاقه دون التأثير في بقية النباتات.', 'Add a shut-off branch that can be isolated without affecting other plants.'),
        ],
        'reason'=>[
            'needs'=>L('تقارب احتياجات النباتات','Similar plant needs'),
            'age'=>L('نباتات في مرحلة التأسيس','Establishing plants'),
            'shared'=>L('مواقع مشتركة','Shared planting positions'),
            'season'=>L('زراعة موسمية','Seasonal planting'),
            'terrain'=>L('فرق المناسيب','Changes in elevation'),
            'route'=>L('تقليل امتداد الأنابيب','Shorter pipe runs'),
            'coverage'=>L('مراجعة التغطية','Coverage gaps'),
            'existing'=>L('الاستفادة من الشبكة الحالية','Reuse existing lines'),
        ],
        'checks'=>[
            'source'=>L('حدّد مصدر المياه ومسار الخط الرئيسي قبل توزيع الفروع.', 'Locate the water supply and trace the main line before placing branches.'),
            'filter'=>L('راجع الترشيح وحدّد نقاط غسل نهايات الخطوط.', 'Check filtration and allow access to flush the line ends.'),
            'pressure'=>L('قارن الضغط عند أقرب وأبعد مخرج وفي كل منسوب.', 'Compare pressure at the nearest and farthest outlets and across elevations.'),
            'pump'=>L('قارن التدفق المقاس لكل فرع مع قدرة المصدر والمضخة.', 'Compare each branch’s measured flow with the supply and pump capacity.'),
            'valves'=>L('طابق الصمامات مع الفروع ميدانياً وراجع كل ارتباط بوحدة التحكم.', 'Trace valves to their actual branches and verify controller assignments.'),
            'shared'=>L('تحقّق من وصول المياه إلى جذور كل نبتة في المواقع المشتركة.', 'Check wetting around each root system at shared outlets.'),
            'season'=>L('حدّد عزل الأحواض المؤقتة بعد الحصاد.', 'Plan how to isolate temporary beds after harvest.'),
            'moisture'=>L('راجع رطوبة الجذور وتصريف التربة بعد المطر قبل ضبط أي جدول.', 'Check root-zone moisture and drainage after rain before setting any schedule.'),
            'crossing'=>L('راجع معابر الممر والجدران قبل مد الأنابيب.', 'Mark safe crossings at paths and walls before routing pipes.'),
        ],
    ];
}

function irrigation_schema(array $ctx): array
{
    $options = irrigation_options();
    if (!$ctx['inputs']['pipes'] && !$ctx['inputs']['nodes']) unset($options['method']['retain'],$options['reason']['existing']);
    $enum = fn($field)=>['type'=>'string','enum'=>array_keys($options[$field])];
    $line = Bidar\Garden\schema(['method'=>$enum('method'),'reason'=>$enum('reason'),
        'feed'=>['type'=>'integer','enum'=>[0,...array_keys($ctx['feeds'])]]]);
    // Required keys ensure even a large import has exactly one assignment per supply point.
    return Bidar\Garden\schema([
        'circuits'=>['type'=>'array','items'=>$line],
        'assignment'=>Bidar\Garden\schema(array_fill_keys(array_keys($ctx['local']),['type'=>'integer'])),
        'checks'=>['type'=>'array','items'=>$enum('checks')]
    ]);
}

function irrigation_validate(array $result, array $ctx): array
{
    $error = L('لم تكتمل تغطية المخطط. لم يُحفظ أي تغيير. أعد المحاولة.', 'The proposal was incomplete. Nothing was changed. Try again.');
    $lines = $result['circuits']??null;
    $assign = $result['assignment']??null;
    $checks = $result['checks']??null;
    $options = irrigation_options();
    garden_require(is_array($lines) && array_is_list($lines) && count($lines)>=1 && count($lines)<=16
        && is_array($assign) && count($assign)===count($ctx['local'])
        && is_array($checks) && array_is_list($checks) && count($checks)>=1 && count($checks)<=10, $error);
    $clean = [];
    foreach ($lines as $i=>$line) {
        garden_require(is_array($line) && is_string($line['method']??null) && is_string($line['reason']??null)
            && isset($options['method'][$line['method']],$options['reason'][$line['reason']])
            && is_int($line['feed']??null) && (!$line['feed'] || isset($ctx['feeds'][$line['feed']]))
            && ($line['method']!=='retain' || $ctx['inputs']['pipes'] || $ctx['inputs']['nodes']), $error);
        $clean[$i+1] = array_intersect_key($line,array_flip(['method','reason','feed'])) + ['points'=>[]];
    }
    foreach ($ctx['local'] as $id=>$local) {
        $n = $assign[$id]??null;
        garden_require(is_int($n) && isset($clean[$n]), $error);
        $clean[$n]['points'][] = $id;
    }
    foreach ($clean as $line) garden_require((bool)$line['points'],$error);
    foreach ($checks as $key) garden_require(is_string($key) && isset($options['checks'][$key]),$error);
    return ['circuits'=>array_values($clean),'checks'=>array_values(array_unique($checks))];
}

function irrigation_fixture(array $ctx): array
{
    $assignment = $circuits = $groups = [];
    foreach ($ctx['inputs']['points'] as $id=>$point) {
        $seasonal = isset($point['seasonal']);
        $key = $seasonal ? 'season' : 'group:'.($point['plants'][0]['group']??'');
        if (count($groups)>=16 && !isset($groups[$key])) $key = array_key_first($groups);
        if (!isset($groups[$key])) {
            $circuits[] = ['method'=>$seasonal?'isolate':'drip','reason'=>$seasonal?'season':'needs','feed'=>0];
            $groups[$key] = count($circuits);
        }
        $assignment[$id] = $groups[$key];
    }
    return compact('circuits','assignment') + ['checks'=>['pressure','moisture']];
}

function irrigation_write(int $uid): void
{
    if (post('act')==='drop_proposal') {
        garden_save_option($uid,'proposal',[]);
        return;
    }
    $plants = plants_of($uid);
    $source = farm_saved_layout($uid) ?: farm_rows_from_ids($plants);
    $plan=grid_planner_data($uid);
    $ctx = irrigation_context($uid,$plan,$plants,$source);
    garden_require((bool)$ctx['local'],L('ضع نباتاً على الخريطة أولاً.', 'Place a plant on your map first.'));
    garden_require(count($ctx['local'])<=120 && strlen(garden_json($ctx['inputs']))<=100000,
        L('المخطط كبير جداً لهذا التحليل.', 'This network is too large for one analysis.'));
    $prompt = 'Design a practical irrigation zoning proposal for this garden. Return 1 to 16 circuits in priority order. '
        .'Assign every point key to a 1-based circuit number. Use each circuit. A point is a single planting position including all co-planted species, or one seasonal batch spanning its listed positions. '
        .'Keep seasonal beds independently isolatable. Do not irrigate future beds or unoccupied spaces. Consider actual species, selected variety when known, age, quantity, recorded needs, shared outlets and slope. Suggested groups are provisional. '
        .'Keep compatible neighbours together and minimise crossings. Prefer usable existing branches and valves. Compare pressure, flow, automation and pipe routes where supplied. Units L/h, bar, kW, diameter mm, length m. '
        .'Use drawing.cells for present positions and drawing.features for current routes and obstacles. Coordinates [x,y] start at top left, y increases down. Free pipe bends and nodes use @x,y. '
        .'Drawing coordinates and stroke width are schematic, not metres. Fields ending _m are measurements in metres. Drawing features alone never establish an installed connection. '
        .'Use rows, slots, features and landmarks as source context. Prefer current drawing positions over source positions. Review relative level changes in sourceRows when dividing circuits. '
        .'Equipment marked on the source diagram is unverified. A tank on the left in tankRows is not a connected feed. Never invent pipe paths. '
        .'Use only a listed nonzero feed number as a possible connection, or 0 for a new or unconfirmed supply. With no network design a starter layout, never retain. '
        .'Choose 2 to 5 practical checks by priority. Do not assume unknown measurements or command hardware.';
    $network=$ctx['inputs'];
    $equipment=array_merge($network['features'],array_column($network['nodes'],'kind'),array_column($network['drawing']['features'],'kind'));
    $topics='irrigation flow pressure moisture';
    if ($network['sourceRows'] || in_array('steps',$equipment,true)) $topics.=' terraces elevation';
    if (in_array('pump',$equipment,true)) $topics.=' pump';
    if (array_filter(array_column($network['controls'],'paired'))) $topics.=' automated valve sensor';
    $mappedCrops=[];
    $inventory=array_column($plants,'crop','id');
    foreach ($network['points'] as $point) {
        if (count($point['plants']??[])>1) $topics.=' shared valve';
        foreach ($point['plants']??[] as $plant) {
            if ($plant['irrigation']==='drip') $topics.=' drip emitter';
            if (in_array($plant['water'],['well','falaj'],true)) $topics.=' '.$plant['water'];
        }
    }
    foreach ($plan['plants'] as $plant) {
        if ($plant['cell'] && !empty($inventory[$plant['id']])) $mappedCrops[]=$inventory[$plant['id']];
    }
    $pool=array_filter(knowledge_records(),static fn($r)=>in_array($r['type'],['research','protocol'],true));
    $refs=knowledge_select($pool,$topics,$mappedCrops,'irrigation');
    if ($refs) {
        $ctx['inputs']['references']=knowledge_facts($refs);
        $prompt.=knowledge_instructions().' Use relevant observations to prioritise checks. Do not infer unmeasured flow or pressure.';
    }
    $proposal = Bidar\Garden\ask('irrigate_ai',$prompt,irrigation_schema($ctx),$ctx['inputs'],
        fn($result)=>irrigation_validate($result,$ctx),fn()=>irrigation_fixture($ctx));
    garden_save_option($uid,'proposal',$proposal + ['signature'=>$ctx['signature'],'created'=>now(),'sources'=>array_map('knowledge_fingerprint',$refs)]);
}
