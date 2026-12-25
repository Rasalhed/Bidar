<div class="stack garden-page farm-import">
<header class="pagehead">
<h1><?= e(L('استيراد مخطط المزرعة','Import a farm plan')) ?></h1>
<p><?= e(L('نظّم نباتاتك ومواقعها في خطوة واحدة. لا يُحفظ شيء قبل موافقتك.','Bring your plant inventory and map together. Nothing is saved until you confirm.')) ?></p>
</header>
<?= garden_switcher($uid) ?>
<?php if ($error !== ''): ?><p class="flash err" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if (!$review): ?>
<?= view('farm_upload') ?>
<section class="card"><h2><?= e(L('لديك رسم أو صورة؟','Have a sketch or photo?')) ?></h2>
<p class="muted"><?= e(L('للمخططات الأخرى، يمكن للمساعد اقتراح مواقع قابلة للتعديل بعد موافقتك على مشاركة الملف.',
    'For drawings and other PDFs, the assistant can suggest editable positions with your permission to share the file.')) ?></p>
<a class="link" href="<?= e(url('/garden/chat?map=1#chat-compose')) ?>"><?= icon('spark') ?><?= e(L('افتح مساعد بيدار','Open Bidar Assistant')) ?></a></section>
<?php else:
$records = $review['layout'] ?? $records;
$counts = array_count_values(array_column($records, 'kind'));
$change = $review['actions'] || $review['saveLayout'] || $review['createProfile'];
$revision = $review['revision'] ?? null;
$changes = $revision['geometry'] ?? [];
$hasPlants = !empty($counts['plant']);
$previewDrawing = farm_geometry($records) || (!empty($counts['feature']) && empty($counts['position']));
$scene = $previewDrawing ? scene_import($records) : null;
$coordinates = static function (array $shape): string {
    if (isset($shape['x'])) return $shape['x'].', '.$shape['y'];
    $points = empty($shape['points']) ? L('لا توجد إحداثيات محددة','No explicit coordinates')
        : implode(' → ',array_map(fn($p)=>$p[0].', '.$p[1],$shape['points']));
    if (isset($shape['width'])) $points .= ' · '.L('سُمك الخط','Line weight').' '.$shape['width'];
    return $points;
};
?>
<section class="card">
<div class="farm-heading"><h2 dir="auto"><?= e($review['site']['name'] ?? L('معاينة المخطط','Plan preview')) ?></h2>
<span class="badge"><?= e(L('معاينة خاصة','Private preview')) ?></span></div>
<div class="farm-counts">
<?php foreach (['plant'=>L('سجلات نباتات','Plant records'),'row'=>L('صفوف','Rows'),'position'=>L('مواقع ميدانية','Physical positions'),'outlet'=>L('مخارج الري','Outlets'),'feature'=>L('معالم','Features')] as $key=>$label):
if (!empty($counts[$key])): ?><div><b><?= $counts[$key] ?></b><?= e($label) ?></div><?php endif; endforeach; ?>
</div>
<?php if ($hasPlants && !$changes): ?>
<p><?= e(sprintf(L('سجلات جديدة %d · تحديث بيانات %d · دون تغيير %d', '%d new · %d to update · %d unchanged'),$review['new'],$review['filled'],$review['unchanged'])) ?></p>
<p><?= e(farm_group_summary($records)) ?></p>
<p class="muted small"><?= e(L('المجموعات المقترحة مبنية على أنواع النباتات. لا يتغيّر ربط الصمامات.', 'Suggested groups use plant types. Existing valve assignments stay unchanged.')) ?></p>
<?php endif; ?>
<?php if (!empty($draft['missingParts'])): ?>
<p role="alert" class="notice"><?= e(L('المخطط جزئي. الأجزاء الناقصة من ملفات PDF','Partial plan. Missing PDF sections')) ?> · <bdi><?= e(implode(', ',$draft['missingParts'])) ?></bdi>.
<?= e(L('اختر كل الملفات معاً لاستيراد المخطط كاملاً.', 'Select all the files together to import the complete plan.')) ?></p>
<?php endif; ?>
<?php if ($review['kept']): ?><p><?= e(L('نُبقي المواقع المعدلة كما هي','Keeping your edited positions')) ?> · <bdi><?= e(implode(' · ',$review['kept'])) ?></bdi></p><?php endif; ?>
<?php if ($changes): ?>
<h3><?= e(L('تغييرات الرسم','Drawing changes')) ?></h3>
<p><?= e(L('ستتغيّر إحداثيات المخطط المستورد فقط. تبقى تعديلاتك اليدوية وملف الحديقة وسجل النباتات كما هي.',
    'Only the imported drawing will change. Your manual edits, garden profile and plant inventory stay as they are.')) ?></p>
<div class="farm-list">
<?php foreach ($changes as $i=>$entry): ?>
<div><span class="badge"><?= $i+1 ?></span><span><bdi><?= e($entry['ref']) ?></bdi> · <?= e(['plant'=>L('نبتة','Plant'),'position'=>L('موقع','Position'),'feature'=>L('معلم','Feature')][$entry['kind']]) ?>
<small class="muted"><?= e(L('سابقاً','Before')) ?> · <bdi dir="ltr"><?= e($coordinates($entry['from'])) ?></bdi></small>
<small><?= e(L('الآن','After')) ?> · <bdi dir="ltr"><?= e($coordinates($entry['to'])) ?></bdi></small></span></div>
<?php endforeach; ?>
</div>
<?php elseif ($revision): ?>
<h3><?= e(L('التغييرات في المخطط المحفوظ', 'Changes to your saved drawing')) ?></h3>
<p><?= e(L('سيحلّ هذا الرسم محل المخطط السابق. ستبقى النباتات المحذوفة من الرسم في سجلك وعلى شبكتك.',
    'This drawing will replace your saved plan. Plants removed from the drawing will stay in your inventory and on your grid.')) ?></p>
<?php if ($revision['outletPositions']): ?>
<p><?= e(sprintf(L('مخارج الري المذكورة في المخطط من %d إلى %d.', 'Outlets marked on the drawing change from %d to %d.'),
    $revision['beforeOutlets'],$revision['afterOutlets'])) ?> <bdi><?= e(implode(' · ',$revision['outletPositions'])) ?></bdi></p>
<?php endif; ?>
<?php foreach (['added'=>L('نباتات أُضيفت للرسم','Plants added to the drawing'), 'removed'=>L('نباتات حُذفت من الرسم','Plants removed from the drawing'),
    'addedFeatures'=>L('معالم جديدة','Features added'), 'removedFeatures'=>L('معالم محذوفة','Features removed'),
    'preserved'=>L('سنحتفظ بتعديلاتك على بيانات النباتات','Keeping your edited plant details')] as $key=>$label):
    if ($revision[$key]): ?><p><?= e($label) ?> · <bdi><?= e(implode(' · ',$revision[$key])) ?></bdi></p><?php endif; endforeach; ?>
<?php if ($revision['updated']): ?>
<h4><?= e(L('تصحيحات سجل النباتات','Plant inventory corrections')) ?></h4>
<?php $labels = ['name_en'=>L('الاسم','Name'),'age'=>L('العمر','Age'),'crop'=>L('المحصول','Crop'),'irrigation_group'=>L('المجموعة المقترحة','Suggested group')];
foreach ($review['actions'] as $a): foreach ($a['corrections'] as $field=>[$from,$to]): ?>
<div><bdi><?= e($a['record']['ref']) ?></bdi> · <?= e($labels[$field]) ?> · <bdi><?= e($from ?: '—') ?></bdi> → <bdi><?= e($to ?: '—') ?></bdi></div>
<?php endforeach; endforeach; endif; ?>
<?php elseif ($review['replaceLayout']): ?><p><?= e(L('سيُحدّث الملف الأكثر تفصيلاً المخطط لنفس مواقع الزراعة.', 'The more detailed file will update the diagram for the same planting positions.')) ?></p><?php endif; ?>
<?php if ($review['createProfile']): ?><p class="muted"><?= e(L('سنستخدم بيانات الملف لإنشاء ملف الحديقة ونحتفظ بأي موقع اخترته لها.', 'We’ll use the file to create your garden profile and keep any location you already selected.')) ?></p>
<?php elseif ($review['site']): ?><p class="muted"><?= e(L('سيبقى ملف حديقتك الحالي كما هو.', 'Your existing garden profile will stay as it is.')) ?></p>
<?php elseif (!$review['physical']): ?><p class="muted"><?= e(L('هذه شبكة النباتات فقط. تأكد من إدراج كل الأجزاء أو اختر ملف PDF الرئيسي أو JSON للصفوف والمعالم.', 'This is the plant grid only. Check that all sections are present, or choose the master PDF or JSON for physical rows and features.')) ?></p><?php endif; ?>
<?php if ($review['conflicts']): ?>
<div role="alert" class="flash err"><strong><?= e(L('تعذّر الحفظ. راجع هذه المعرّفات أو الخانات أولاً.', 'Resolve these ID or cell conflicts before saving.')) ?></strong>
<p dir="auto"><?= e(implode(' · ', $review['conflicts'])) ?></p></div>
<?php elseif (!$change): ?><p class="flash ok"><?= e(L('هذا المخطط محفوظ بالفعل.', 'This plan is already saved.')) ?></p><?php endif; ?>
</section>
<?php if ($scene):
$layers = ['area'=>[],'line'=>[],'point'=>[]];
foreach ($scene['features'] as $f) if ($f['points']) $layers[scene_kind_shape($f['kind'])][] = $f;
$names = [];
foreach ($records as $r) if ($r['kind']==='plant') $names[$r['cell']] = garden_label($r,'name');
?>
<section class="card">
<h2><?= e(L('الرسم المستورد','Imported drawing')) ?></h2>
<p class="muted small"><?= e(L('يبدأ القياس من أعلى اليسار. يمتد المحور الأفقي من ٠ إلى ١٢٠٠ والرأسي من ٠ إلى ٩٠٠. هذه إحداثيات للرسم وليست أمتاراً.',
    'Coordinates start at the top left. X runs from 0 to 1200 and Y from 0 to 900 in drawing units.')) ?></p>
<?php if ($scene['slots'] || array_filter($layers)): ?>
<svg viewBox="-12 -12 1224 924" width="100%" role="img" aria-label="<?= e(L('معاينة مواقع النباتات والمعالم','Plant and feature positions')) ?>">
<rect width="1200" height="900" fill="#f6f4eb" stroke="#b0bba9" stroke-width="2"/>
<?php foreach ($layers as $shape=>$items): foreach ($items as $f):
$pairs = implode(' ',array_map(fn($p)=>$p[0].','.$p[1],$f['points']));
$ink = $f['kind']==='path' ? '#bb945e' : ($f['kind']==='pipe' ? '#4786a1' : '#455b4f');
?>
<g><title><?= e($f['name']) ?></title>
<?php if ($shape==='area'): ?>
<polygon points="<?= e($pairs) ?>" fill="#82ae66" fill-opacity=".23" stroke="#72955d" stroke-width="3"/>
<?php elseif ($shape==='line'): ?>
<polyline points="<?= e($pairs) ?>" fill="none" stroke="<?= $ink ?>" stroke-width="<?= e($f['width']) ?>" stroke-linecap="round" stroke-linejoin="round"/>
<?php else: ?>
<circle cx="<?= e($f['points'][0][0]) ?>" cy="<?= e($f['points'][0][1]) ?>" r="11" fill="#237da0" stroke="white" stroke-width="2"/>
<?php endif; ?></g>
<?php endforeach; endforeach; ?>
<?php foreach ($scene['slots'] as $cell=>$slot): ?>
<circle cx="<?= e($slot['x']) ?>" cy="<?= e($slot['y']) ?>" r="9" fill="<?= isset($names[$cell])?'#21603e':'white' ?>" stroke="#21603e" stroke-width="2">
<title><?= e($slot['ref'].' · '.($names[$cell] ?? L('شاغر','Vacant'))) ?></title></circle>
<?php endforeach; ?>
</svg>
<?php endif; ?>
<?php if ($scene['features']): ?>
<h3><?= e(L('معالم المخطط','Plan features')) ?></h3>
<div class="farm-list">
<?php foreach ($scene['features'] as $i=>$f): ?>
<div><span class="badge"><?= $i+1 ?></span><span><bdi><?= e($f['name']) ?></bdi> · <bdi><?= e($f['ref']) ?></bdi>
<small><bdi dir="ltr"><?= e($f['points'] ? $coordinates(['points'=>$f['points']]) : L('يمكنك رسمه بعد الحفظ','Ready to place after saving')) ?></bdi></small>
<?php if ($f['notes']!==''): ?><small class="muted" dir="auto"><?= e($f['notes']) ?></small><?php endif; ?>
</span></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</section>
<?php endif; ?>
<?php if ($review['physical'] && (!$scene || isset($counts['position']) || isset($counts['site']))): ?><section class="card"><?= view('farm_physical',['records'=>$records,'plants'=>[],'preview'=>true]) ?></section><?php endif; ?>
<?php if ($hasPlants): ?>
<details class="card"<?= (!$review['physical'] || $scene)?' open':'' ?>><summary><?= e(L('النباتات ومواقعها', 'Plants and positions')) ?></summary>
<div class="farm-list">
<?php foreach ($records as $r): if ($r['kind'] !== 'plant') continue; ?>
<div><bdi class="badge"><?= e($r['cell']) ?></bdi><span><bdi><?= e($r['ref']) ?></bdi> · <bdi><?= e(garden_label($r,'name')) ?></bdi>
<?php if (isset($scene['slots'][$r['cell']])): ?><small><bdi dir="ltr"><?= e($coordinates($scene['slots'][$r['cell']])) ?></bdi></small><?php endif; ?>
<small><?= e(farm_group_label($r)) ?></small>
<?php if (!empty($r['age'])): ?><small class="muted"><bdi><?= e($r['age']) ?></bdi></small><?php endif; ?></span><bdi>×<?= (int)$r['qty'] ?></bdi></div>
<?php endforeach; ?></div></details>
<?php endif; ?>
<section class="card">
<?php if (!$review['conflicts'] && $change): ?>
<form action="<?= e(url('/garden/import')) ?>" method="post" class="form">
<?php garden_hidden('apply', ['token'=>$draft['token'],'revision'=>$revision['token'] ?? '']); ?>
<?php if (!garden_place($uid)['saved']) echo garden_location_fields($uid,false,true); ?>
<?php if ($revision) garden_confirm('replace_plan','Replace the saved drawing and apply the changes listed above.','استبدال الرسم المحفوظ وتطبيق التغييرات الموضحة أعلاه.'); ?>
<label class="check"><input type="checkbox" name="reviewed" value="1" required><span><?= e(L('راجعت المخطط وأوافق على حفظه. لن تتغير إعدادات الري.', 'I’ve reviewed this plan and agree to save it. Irrigation settings will stay unchanged.')) ?></span></label>
<button type="submit" class="btn block"><?= icon('check') ?><?= e(!$hasPlants || $changes ? L('حفظ المخطط','Save drawing') : L('حفظ المخطط والنباتات','Save map and plants')) ?></button>
</form>
<?php endif; ?>
<div class="cta">
<form action="<?= e(url('/garden/import')) ?>" method="post"><?php garden_hidden('cancel',['token'=>$draft['token']]); ?><button type="submit" class="link"><?= e(L('اختيار ملفات أخرى', 'Choose other files')) ?></button></form>
<a href="<?= e(url('/garden/layout')) ?>"><?= e(L('عرض خريطة الحديقة','View garden map')) ?></a>
</div></section>
<?php endif; ?>
<?php if (val('SELECT 1 FROM garden_plants WHERE user_id=? LIMIT 1',[$uid]) || val('SELECT 1 FROM garden_profiles WHERE user_id=?',[$uid])): ?>
<section class="card stack"><h2><?= e(L('البدء من جديد','Start over')) ?></h2>
<p><?= e(L('لإضافة النباتات الناقصة، ارفع الملف مجدداً. لمخطط جديد أضف حديقة أخرى واحتفظ بهذه الحديقة.',
    'Upload your file again to fill gaps. For a separate plan, add another garden and keep this one.')) ?></p>
<?= garden_delete_link() ?></section>
<?php endif; ?>
</div>
