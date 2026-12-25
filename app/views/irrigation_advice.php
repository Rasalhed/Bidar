<?php
$network = $ctx['inputs'];
$current = $proposal && $proposal['signature']===$ctx['signature'];
$opts = irrigation_options();
$existing = $network['nodes'] || $network['pipes'] || $network['controls'] || $network['reported_outlets'];
$mapped = count($plan['plants']) - $ctx['unplaced'];
$seasonal = count(array_filter($network['points'],fn($v)=>isset($v['seasonal'])));
$shared = count(array_filter($network['points'],fn($v)=>count($v['plants']??[])>1));
$hasTank = in_array('tank',$network['features'],true) || in_array('tank',array_column($network['drawing']['features'],'kind'),true);
?>
<details id="optimise" class="water-advice" <?= qs('design')==='1'?'open':'' ?>>
<summary class="btn"><?= icon('spark') ?> <?= e(L('تحسين الري','Optimise Irrigation')) ?>
<?php if ($proposal): ?><span><?= e($current ? L('عرض المقترح','View proposal') : L('تغيّر المخطط','Plan changed')) ?></span><?php endif; ?></summary>
<section class="card">
<h2><?= e($existing ? L('مراجعة شبكة الري','Review your irrigation network') : L('تخطيط شبكة الري','Plan an irrigation network')) ?></h2>
<p><?= e(L('يقترح بيدار توزيع النباتات على دوائر ري حسب النوع والعمر والموقع ومصادر المياه، حتى لو لم ترسم الأنابيب بعد.',
    'Bidar groups plants into irrigation circuits using their species, ages, positions and available water supply. You can start without drawing pipes.')) ?></p>
<div id="advice-inputs">
<div class="farm-audit">
<strong><?= e(sprintf(L('%d نبتة على الشبكة','%d mapped plant records'),$mapped)) ?></strong>
<?php if ($shared): ?><span><?= e(sprintf(L('%d مواقع مشتركة','%d shared positions'),$shared)) ?></span><?php endif; ?>
<?php if ($seasonal): ?><span><?= e(sprintf(L('%d محاصيل موسمية','%d seasonal crops'),$seasonal)) ?></span><?php endif; ?>
<?php if ($hasTank): ?><span><?= icon('drop') ?> <?= e(L('خزان في المخطط','Tank on plan')) ?></span><?php endif; ?>
<?php if ($network['reported_outlets']): ?><span><?= e(sprintf(L('%d مخارج موثقة','%d reported outlets'),$network['reported_outlets'])) ?></span><?php endif; ?>
<?php if ($network['nodes'] || $network['pipes']): ?>
<span><?= e(sprintf(L('على الشبكة · %d معدّات · %d أنابيب','On grid · %d devices · %d pipe runs'),count($network['nodes']),count($network['pipes']))) ?></span>
<?php endif; ?>
</div>
<?php if ($ctx['unplaced']): ?><p><?= e(sprintf(L('ضع السجلات غير المحددة على الخريطة لتضمينها في المقترح. عددها %d.', 'Place %d unmapped inventory records on the map to include them.'),$ctx['unplaced'])) ?></p><?php endif; ?>
<?php if ($ctx['missing']): ?><p class="notice"><?= e(L('هذه الرموز من الملف غير موجودة على الخريطة ولن تدخل في المقترح.', 'These source IDs are absent from the map and will be excluded.')) ?>
<bdi><?= e(implode(', ',array_keys($ctx['missing']))) ?></bdi></p><?php endif; ?>
</div>
<p class="notice" id="advice-refresh" <?= !$proposal || $current ? 'hidden':'' ?>><?= e(L('تغيّرت بيانات الحديقة. أنشئ مقترحاً جديداً باستخدام المخطط الحالي.', 'Garden data changed. Generate a new proposal for the current plan.')) ?></p>
<?php if ($current):
    $groups = $currentLines = [];
    $valves = array_column($plan['zones'],'name');
    foreach ($proposal['circuits'] as $i=>$line) {
        $types = $refs = $oldValves = $positions = [];
        $unassigned = 0;
        foreach ($line['points'] as $id) {
            $spot = $ctx['local'][$id];
            $positions[] = implode(' + ',$spot['cells'] ?: $spot['names']);
            array_push($types,...$spot['names']);
            $refs[] = implode(' + ',$spot['refs']);
            foreach ($network['points'][$id]['plants']??[] as $p) {
                if (!$p['zone']) { $unassigned++; continue; }
                $oldValves[$p['zone']] = $valves[$p['zone']-1];
                $currentLines[$p['zone']][$i+1] = true;
            }
        }
        $groups[] = ['types'=>array_unique($types),'refs'=>$refs,'valves'=>$oldValves,
            'unassigned'=>$unassigned,'positions'=>$positions] + $line;
    }
    ?>
<div id="advice-result">
<h3><?= e(sprintf(L('المقترح · %d دوائر','Proposed layout · %d circuits'),count($groups))) ?></h3>
<p class="muted small"><?= e(L('اختر دائرة لمراجعة نباتاتها وتوصيلها المقترح. تظهر النباتات المشتركة في الموقع نفسه معاً.', 'Choose a circuit to review its plants and proposed connection. Plants sharing a position are grouped together.')) ?></p>
<?php if ($hasTank): ?><p><?= e(L('تأكّد من موضع الخزان ومخرجه على الأرض قبل ربط أي فرع به.', 'Confirm the tank location and outlet on site before connecting a branch.')) ?></p><?php endif; ?>
<div class="advice-body">
<div class="circuit-index" role="navigation" aria-label="<?= e(L('دوائر الري المقترحة','Proposed irrigation circuits')) ?>">
<?php foreach ($groups as $i=>$g): $n = $i+1; ?>
<a href="#circuit-<?= $n ?>">
<strong><?= e(sprintf(L('الدائرة %d','Circuit %d'),$n)) ?></strong>
<span><?php foreach ($g['positions'] as $label): ?>
<bdi class="line-<?= $n ?>"><?= e($label) ?></bdi>
<?php endforeach; ?></span>
</a>
<?php endforeach; ?>
</div>
<div class="circuit-list">
<?php foreach ($groups as $i=>$g): $n = $i+1; ?>
<article id="circuit-<?= $n ?>" class="garden-record" tabindex="-1">
<h3><span class="line-<?= $n ?>"><?= $n ?></span> <?= e($opts['reason'][$g['reason']]) ?></h3>
<strong dir="auto"><?= e(implode(' · ',$g['types'])) ?></strong>
<p><?= e($opts['method'][$g['method']]) ?></p>
<?php if ($g['valves']): ?><p class="small"><?= e(L('الصمامات الحالية','Current valves')) ?> · <bdi><?= e(implode(' · ',$g['valves'])) ?></bdi></p><?php endif; ?>
<?php foreach ($g['valves'] as $zone=>$valve): if (count($currentLines[$zone])>1): ?>
<p class="small"><?= e(sprintf(L('راجع فصل الفروع المتصلة بالصمام %s لتخدم الدوائر %s بشكل مستقل.', 'Review splitting the branches on %s so circuits %s can run independently.'),$valve,implode(', ',array_keys($currentLines[$zone])))) ?></p>
<?php endif; endforeach; ?>
<?php if (count($g['valves'])>1): ?><p class="small"><?= e(L('تحقق من توافق الضغط والتدفق قبل جمع هذه الفروع.', 'Check pressure and flow compatibility before grouping these branches.')) ?></p><?php endif; ?>
<?php if ($g['unassigned'] && $existing): ?><p class="small"><?= e(sprintf(L('%d من النباتات دون صمام مسجل. تحقّق من اتصالها.', '%d plant records have no assigned valve. Trace their connections.'),$g['unassigned'])) ?></p><?php endif; ?>
<p class="small"><?= e($g['feed'] ? L('توصيل محتمل','Possible connection').' · '.$ctx['feeds'][$g['feed']] :
    L('حدّد نقطة تغذية مناسبة لهذا الفرع وتحقّق منها.', 'Choose and verify a supply point for this branch.')) ?></p>
<details><summary><?= e(L('المواقع','Positions').' · '.count($g['refs'])) ?></summary>
<p class="small" dir="ltr"><?= e(implode(' / ',$g['refs'])) ?></p></details>
</article>
<?php endforeach; ?>
</div></div>
<h3><?= e(L('التحقّق الميداني','On-site checks')) ?></h3>
<ol><?php foreach ($proposal['checks'] as $key): ?><li><?= e($opts['checks'][$key]) ?></li><?php endforeach; ?></ol>
<?php if (!empty($proposal['sources'])) echo knowledge_links($proposal['sources'],knowledge_reference_index(knowledge_records()),
    L('مراجع أُرسلت لإعداد المقترح','References supplied for this proposal')); ?>
</div><?php endif; ?>
<p class="muted small"><?= e(L('هذا مقترح للمراجعة الميدانية فقط. لا يتغيّر مخططك أو صماماتك أو جداول الري. تحقّق من التدفق والضغط والرطوبة قبل التنفيذ.',
    'This is a draft for field review. Your drawing, valves and schedules stay unchanged. Verify flow, pressure and root-zone moisture before installation.')) ?></p>
<form method="post" action="<?= e(url('/garden/layout')) ?>" class="form" id="advice-form">
<p class="small muted"><?= e(L('يشمل الصنف المختار إن كان معروفاً.','Includes the selected variety, if known.')) ?></p>
<?php garden_hidden('optimise'); garden_ai_status();
garden_confirm('consent','Share mapped plant names and types, ages, quantities, groups, seasonal crops, layout, levels, outlets and network specifications with our AI processing partners for this proposal.',
    'أوافق على مشاركة أسماء النباتات وأنواعها وأعمارها وأعدادها ومجموعاتها والمحاصيل الموسمية والخريطة والمناسيب والمخارج ومواصفات الشبكة مع شركائنا في معالجة البيانات بالذكاء الاصطناعي لهذا المقترح.');
garden_button($proposal?'Generate a new proposal':'Generate proposal',$proposal?'إنشاء مقترح جديد':'إنشاء المقترح'); ?>
</form>
<?php if ($proposal): ?><form method="post" action="<?= e(url('/garden/layout')) ?>"><?php garden_hidden('drop_proposal'); ?>
<button class="link danger"><?= e(L('حذف المقترح','Discard proposal')) ?></button></form><?php endif; ?>
</section>
</details>
