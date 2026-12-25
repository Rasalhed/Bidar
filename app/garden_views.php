<?php
declare(strict_types=1);

function garden_hidden(string $action,array $fields=[]): void
{
    echo csrf_field();
    foreach (['act'=>$action]+$fields as $k=>$v) echo '<input type="hidden" name="'.e($k).'" value="'.e($v).'">';
}

function garden_button(string $en,string $ar): void
{
    echo '<button class="btn" type="submit">'.e(garden_words($en,$ar)).'</button>';
}

function garden_confirm(string $key,string $en,string $ar,bool $required=true): void
{
    echo '<label class="garden-consent"><input type="checkbox" name="'.e($key).'" value="1" '.($required?'required':'').'><span>'.e(garden_words($en,$ar)).'</span></label>';
}

function garden_numeric(string $key,string $label,float $min,float $max,mixed $value='',bool $required=true,string $step='any'): void
{
    echo '<label>'.e($label).'<input type="number" inputmode="decimal" dir="ltr" name="'.e($key).'" min="'.$min.'" max="'.$max.'" step="'.$step.'" value="'.e($value).'" '.($required?'required':'').'></label>';
}

function garden_plants_menu(int $uid): void
{
    echo '<label>'.e(garden_words('Plant or group','النبات أو المجموعة')).'<select name="plant_id" required><option value="">—</option>';
    foreach(plants_by_type(plants_of($uid)) as $p)
        echo '<option value="'.(int)$p['id'].'">'.e(implode(' · ',array_filter([$p['plant_ref'],garden_label($p,'name'),plant_variety($p)['name']??'']))).'</option>';
    echo '</select></label>';
}

function garden_ai_status(): void
{
    if(cfg('ai_mock')) echo '<p class="notice">'.e(garden_words('Test mode. AI previews use example data.', 'وضع الاختبار. تُستخدم أمثلة لمعاينة المساعد الذكي.')).'</p>';
    elseif(!Bidar\Garden\key()) echo '<p class="notice">'.e(garden_words('AI unavailable. Manual tools remain available.', 'المساعد الذكي غير متاح. يمكنك استخدام الأدوات اليدوية.')).'</p>';
}

function garden_plan_view(int $uid): void
{
    $plans=all('SELECT a.*,p.plant_ref,p.crop FROM garden_plans a JOIN garden_plants p ON p.id=a.plant_id AND p.user_id=a.user_id WHERE a.user_id=? ORDER BY a.id DESC',[$uid]); ?>
<section class="card">
<h2><?= e(garden_words('Seasonal and annual programmes','البرامج الموسمية والسنوية')) ?></h2>
<?php if(!val('SELECT 1 FROM garden_plants WHERE user_id=?',[$uid])): ?>
<a class="btn" href="<?= e(url('/garden/plants')) ?>"><?= e(garden_words('Add your first plant','أضف أول نبات')) ?></a>
<?php else: ?>
<form class="form" method="post"><?php garden_hidden('draft'); garden_plants_menu($uid); ?>
<div class="garden-fields">
<label><?= e(garden_words('Start date','تاريخ البداية')) ?><input name="start" type="date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></label>
<label><?= e(garden_words('Duration','المدة')) ?><select name="months"><option value="3"><?= e(garden_words('3 calendar months','3 أشهر تقويمية')) ?></option><option value="12"><?= e(garden_words('12 calendar months','12 شهراً تقويمياً')) ?></option></select></label>
</div>
<p class="muted small"><?= e(garden_words('Starts in the selected month. Review the checks before adding them to tasks. Dates are for inspections and reviews only.', 'يبدأ البرنامج في الشهر المحدد. راجع الفحوص قبل إضافتها للمهام. المواعيد للفحص والمراجعة فقط.')) ?></p>
<button class="btn ghost" name="method" value="guide"><?= e(garden_words('Draft from Daleeluk','مسودة من دليلك')) ?></button>
<p class="small muted"><?= e(L('يشمل الصنف المختار إن كان معروفاً.','Includes the selected variety, if known.')) ?></p>
<?php garden_ai_status(); garden_confirm('consent','Share this plant’s crop or name, age, quantity, area type, elevation, any short-term forecast, last moisture and rain check, lab values and guide tags with our AI processing partners for this draft.','أوافق على إرسال نوع النبات أو اسمه وعمره وعدده ونوع المنطقة والارتفاع والتوقعات القصيرة المدى إن توفرت وآخر رصد للرطوبة والأمطار ونتائج المختبر ووسوم الدليل إلى شركائنا في معالجة البيانات بالذكاء الاصطناعي لهذه المسودة.',false); ?>
<button class="btn" name="method" value="ai"><?= e(garden_words('Personalise with AI','خصّص البرنامج بالذكاء الاصطناعي')) ?></button>
</form><?php endif; ?></section>
<?php foreach($plans as $index=>$plan):
    $input=json_decode($plan['evidence'],true);
    $draft=!$plan['approved_at'];
    $checks=json_decode($plan['items'],true); ?>
<details class="card garden-detail" <?= $index===0?'open':'' ?>><summary><?= e($plan['plant_ref'].' · '.$plan['first_day'].' · '.($plan['source']==='OpenAI' ? garden_words('AI','الذكاء الاصطناعي') : $plan['source']).' · '.($draft?garden_words('Draft','مسودة'):garden_words('Approved','معتمد'))) ?></summary>
<?php if (!empty($input['variety']['key'])) echo variety_tip(['crop'=>$input['species'],'variety'=>$input['variety']['key']]); ?>
<p class="small"><?= e(garden_words('Based on','استناداً إلى').' '.implode(' · ',array_filter([$input['species'],$input['age'],$input['town']??'',$input['elevation_m']!==null && $input['elevation_m']!==''?(!empty($input['elevation_estimated'])?'≈ ':'').$input['elevation_m'].L(' م',' m'):'',
     garden_words('Last field check','آخر فحص').' '.($input['latest_observation']['observed_date']??'—'),garden_words('Latest lab','آخر تحليل').' '.($input['latest_lab']['date']??'—')]))) ?></p>
<?php if($plan['crop']): ?><a href="<?= e(url('/care?crop='.$plan['crop'])) ?>"><?= e(garden_words('See monthly crop guide','راجع دليل المحصول الشهري')) ?></a><?php endif; ?>
<?php if (!empty($input['sources'])):
    $referenceIndex ??= knowledge_reference_index(knowledge_records());
    echo knowledge_links($input['sources'],$referenceIndex,L('مراجع أُرسلت لإعداد البرنامج','References supplied for this plan'));
endif; ?>
<form class="form" method="post"><?php garden_hidden('approve_plan',['id'=>$plan['id']]); ?>
<?php foreach($checks as $i=>$c): ?>
<label class="garden-consent garden-check"><?php if($draft): ?><input type="checkbox" name="include[]" value="<?= $i ?>" <?= $c['day']>=date('Y-m-d')?'checked':'disabled' ?>><?php endif; ?>
<span><bdi><?= e($c['day']) ?></bdi> · <?= e(garden_text(garden_templates()[$c['check']][1])) ?>
<small><?= e($c['guide']?garden_words('Monthly crop guide','دليل المحصول الشهري'):garden_words('Programme review','مراجعة البرنامج')) ?></small></span></label>
<?php endforeach; if($draft) garden_button('Approve selected checks','اعتمد الفحوص المحددة'); ?></form>
<?php garden_action('remove_plan',(int)$plan['id'],garden_words('Remove programme and keep calendar tasks','احذف البرنامج واحتفظ بمهام التقويم'),true); ?></details>
<?php endforeach;
}

function garden_forecast_view(int $uid): void
{
    garden_refresh_due($uid);
    $place=garden_place($uid);
    $f=garden_forecast($uid);
    $changes=garden_changes($uid,$f);
    if ($f) echo view('local_weather',compact('place','f')+['size'=>'full']); ?>
<?php if ($f): ?><details id="weather-location" class="card weather-edit">
<summary><?= icon('pin') ?> <?= e(L('تعديل موقع الحديقة','Change garden location')) ?></summary>
<?php else: ?><section class="card weather-edit"><h2><?= e(L('الطقس في حديقتك','Weather for your garden')) ?></h2><?php endif; ?>
<form method="post" class="form"><?php garden_hidden('connect'); ?>
<p class="muted small"><?= e(L('اختر موقع الزراعة حتى إن اختلف عن ولاية حسابك. يمكنك أيضاً إدخال إحداثيات قرب حديقتك.',
    'Choose where you grow, even if you live in a different wilayat. You can also enter nearby coordinates.')) ?></p>
<?= garden_location_fields($uid,true) ?>
<button class="btn" type="submit"><?= e($f?L('تحديث الموقع والطقس','Update location and forecast'):L('اربط التوقعات','Connect forecast')) ?></button>
</form>
<?php if ($f): ?></details><?php else: ?></section><?php endif; ?>
<?php if ($f): ?>
<section class="card"><h2><?= e(L('التوقعات اليومية','Daily outlook')) ?> · <bdi dir="ltr" lang="en">MET Norway</bdi></h2>
<p><bdi><?= e($f['grid_key']) ?></bdi> · <?= e($f['issued_at'] ? L('صدر في','Issued').' '.date('Y-m-d H:i',$f['issued_at']).' GMT+4' : '—') ?></p>
<?php if (!$f['days']): ?><p class="notice"><?= e(garden_words('Forecast missing or out of date. Irrigation scheduling is paused.', 'التوقعات قديمة أو غير متوفرة. توقفت جدولة الري مؤقتاً.')) ?></p><?php else: ?>
<div class="garden-outlook"><?php foreach ($f['days'] as $day=>[$rain,$lo,$hi,$hours]): ?>
<div><bdi><?= e($day) ?></bdi><strong dir="ltr"><?= e($lo.'–'.$hi) ?> °C</strong>
<span dir="ltr"><?= e(round($rain,2)) ?> mm · <?= $hours ?> h</span></div>
<?php endforeach; ?></div>
<p class="small"><?= e(garden_words('Rain totals cover only the forecast hours shown. Check the field before watering.', 'كميات المطر تخص الساعات المعروضة فقط. افحص الحقل قبل الري.')) ?></p>
<?php endif; ?>
<div class="garden-actions"><?php garden_action('refresh',0,garden_words('Refresh forecast','تحديث التوقعات')); garden_action('disconnect',0,garden_words('Disconnect','فصل الخدمة'),true); ?></div>
<p class="small"><?= e(garden_words('Hourly forecast summarised by Bidar','توقعات ساعية لخّصها بيدار')) ?> · <a href="https://api.met.no/weatherapi/locationforecast/2.0/documentation">MET Norway</a> · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a></p>
</section>
<section class="card"><h2><?= e(garden_words('Weather adjustments','تعديلات الطقس')) ?></h2>
<p><?= e(garden_words('For custom watering tasks on rainy days, review a move to the next fully covered dry day. Moisture checks keep their date.', 'لمهام الري المخصصة في الأيام الممطرة، راجع النقل إلى يوم جاف تغطيه التوقعات بالكامل. تبقى مواعيد فحص الرطوبة كما هي.')) ?></p>
<?php if (!$changes): ?><p class="muted"><?= e(garden_words('No date changes to review.','لا توجد تغييرات لمراجعتها.')) ?></p><?php endif; ?>
<?php foreach($changes as [$task,$next,$rain]): ?>
<form method="post" class="garden-record"><?php garden_hidden('shift',['id'=>$task['id'],'old_day'=>$task['due_date'],'new_day'=>$next,'issued'=>$f['issued_at'],'site'=>$f['grid_key']]); ?>
<strong><?= e(garden_label($task,'title')) ?></strong><p><bdi><?= e($task['due_date'].' · '.round($rain,2).' mm → '.$next) ?></bdi></p>
<?php garden_button('Approve new date','اعتمد الموعد الجديد'); ?></form>
<?php endforeach; foreach(all('SELECT * FROM garden_shifts WHERE user_id=? ORDER BY id DESC LIMIT 10',[$uid]) as $s): ?>
<p class="small"><?= e(garden_words('Approved change','تعديل معتمد')) ?> · <bdi><?= e($s['old_day'].' → '.$s['new_day'].' · '.$s['rain_mm'].' mm') ?></bdi></p>
<?php endforeach; ?></section>
<?php endif; }

function garden_lab_view(int $uid): void
{
    $values=$_SESSION['garden_extract_'.$uid]??[];
    unset($_SESSION['garden_extract_'.$uid]);
    $labs=all('SELECT * FROM garden_lab WHERE user_id=? ORDER BY measured DESC,id DESC',[$uid]); ?>
<section class="card">
<h2><?= e(garden_words('Soil and water tests','تحاليل التربة والماء')) ?></h2>
<details class="garden-detail"><summary><?= e(garden_words('Read a lab report with AI','قراءة تقرير مختبر بالذكاء الاصطناعي')) ?></summary>
<form class="form" method="post" enctype="multipart/form-data"><?php garden_hidden('extract'); garden_ai_status(); ?>
<label><?= e(garden_words('Remove personal details first','احذف البيانات الشخصية أولاً')) ?> · PDF / JPEG / PNG / WebP · 5 MB
<input type="file" name="report" accept="image/jpeg,image/png,image/webp,application/pdf" required></label>
<?php garden_confirm('consent','Send this report to our AI processing partners once. Bidar keeps only readings I confirm.', 'أوافق على إرسال التقرير مرة واحدة إلى شركائنا في معالجة البيانات بالذكاء الاصطناعي. يحتفظ بيدار بالقراءات التي أؤكدها فقط.'); garden_button('Preview readings','معاينة القراءات'); ?></form></details>
<form method="post" class="form"><?php garden_hidden('sample'); ?>
<div class="garden-fields">
<label><?= e(garden_words('Sample date','تاريخ العينة')) ?><input name="measured" type="date" max="<?= date('Y-m-d') ?>" required></label>
<?php garden_input(garden_words('Laboratory or source','المختبر أو المصدر'),'source',[],160,'text',true);
foreach(garden_lab_fields() as $k=>[$name,$max]) garden_numeric($k,$name,0,$max,$values[$k]??'',false); ?>
</div>
<?php garden_confirm('verified','I checked these values and units against the source. Blank means unknown.','تحققت من القيم والوحدات في المصدر. الخانة الفارغة تعني قيمة غير معروفة.'); garden_button('Save and interpret results','احفظ النتائج واعرض تفسيرها'); ?>
</form></section>
<?php if (!$labs) return; ?>
<section class="card"><h2><?= e(garden_words('Fertiliser worksheet','حساب كمية السماد')) ?></h2>
<p><?= e(garden_words('Convert one adviser-approved nutrient amount for the whole area into product mass. Use the same nutrient basis on both sides. Check other nutrients in blends separately.', 'حوّل كمية عنصر اعتمدها مختص لكامل المساحة إلى وزن المنتج. استخدم نفس صيغة العنصر في القيمتين وراجع باقي عناصر الخلطات على حدة.')) ?></p>
<form class="form" method="post"><?php garden_hidden('fertiliser'); ?>
<label><?= e(garden_words('Supporting test','التحليل المعتمد')) ?><select name="id" required>
<?php foreach ($labs as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['measured'].' · '.$r['source']) ?></option><?php endforeach; ?></select></label>
<div class="garden-fields">
<?php garden_input(garden_words('Product / formulation','اسم المنتج أو التركيبة'),'product',[],120,'text',true); ?>
<label><?= e(garden_words('Label basis','صيغة العنصر')) ?><select name="nutrient"><option>N</option><option>P2O5</option><option>K2O</option></select></label>
<?php garden_numeric('target_g',garden_words('Approved nutrient (g)','كمية العنصر المعتمدة (غ)'),0.01,1000000);
garden_numeric('pct',garden_words('Label content by weight (%)','نسبة العنصر وزناً (%)'),0.01,100);
garden_numeric('ceiling_g',garden_words('Maximum product for this area (g)','الحد الأقصى للمنتج لهذه المساحة (غ)'),0.01,1000000); ?>
</div>
<?php garden_confirm('verified','My adviser confirmed this target and the product limit for this area.', 'أكد المختص الكمية المطلوبة والحد الأقصى للمنتج لهذه المساحة.'); garden_button('Calculate and record','احسب واحفظ'); ?>
</form>
<?php foreach(all('SELECT * FROM garden_calcs WHERE user_id=? ORDER BY id DESC LIMIT 12',[$uid]) as $r): ?>
<article class="garden-record"><strong><?= e($r['product'].' · '.$r['product_g'].' g') ?></strong><p dir="ltr"><?= e($r['nutrient'].' · '.$r['target_g'].' g ÷ ('.$r['pct'].' / 100) · #'.$r['lab_id']) ?></p></article>
<?php endforeach; ?></section>
<?php foreach($labs as $i=>$r): $v=json_decode($r['readings'],true); ?>
<details class="card garden-detail" <?= $i===0?'open':'' ?>><summary><?= e('#'.$r['id'].' · '.$r['measured'].' · '.$r['source']) ?></summary>
<?php foreach($v as $k=>$n): ?><span class="badge sand"><?= e(garden_lab_fields()[$k][0].' · '.$n) ?></span> <?php endforeach; ?>
<?php foreach(explain_lab($v) as [$flag,$note]): ?><p><?= e($note) ?></p><?php endforeach; ?>
<a href="<?= e(url('/experts')) ?>"><?= e(garden_words('Review with a local expert','راجع مع خبير محلي')) ?></a>
<?php garden_action('remove_sample',(int)$r['id'],garden_words('Remove test and its calculations','حذف التحليل وحساباته'),true); ?>
</details><?php endforeach;
}

function garden_layout_view(int $uid): void
{
    $rows=all('SELECT m.*,p.plant_ref,p.name_en,p.name_ar,p.name_bn,p.crop,p.irrigation_group,z.name AS valve FROM garden_map m JOIN garden_plants p ON p.user_id=m.user_id AND p.id=m.plant_id LEFT JOIN garden_zones z ON z.id=m.zone_id AND z.user_id=m.user_id WHERE m.user_id=? ORDER BY m.y,m.x',[$uid]);
    $cells=[]; $marks=[];
    foreach($rows as $r) $cells[$r['x'].'-'.$r['y']]=$r;
    foreach(garden_landmarks($uid) as $mark) $marks[$mark['x'].'-'.$mark['y']]=$mark;
    $plants = plants_of($uid);
    $source = farm_saved_layout($uid,$savedAt);
    $records = $source ?: farm_rows_from_ids($plants);
    $plan = grid_planner_data($uid);
    $proposal = garden_map_option($uid,'proposal');
    $ctx = irrigation_context($uid,$plan,$plants,$records);
    $profile=one('SELECT * FROM garden_profiles WHERE user_id=?',[$uid])??[];
    echo view('grid_planner',compact('plan','uid','profile'));
    echo view('irrigation_advice',compact('ctx','proposal','plan'));
    if ($records): ?>
<details class="card" id="source-layout">
<summary><?= e($source ? L('المخطط الميداني المستورد','Imported physical layout') : L('الصفوف حسب رموز النباتات','Rows from plant IDs')) ?></summary>
<div class="cta"><a class="link" href="#planner"><?= e(L('عرض خريطة الحديقة','View garden map')) ?> <?= icon('forward') ?></a>
<?php if ($source): ?>
<form method="post" action="<?= e(url('/garden/import')) ?>"><?php garden_hidden('reconcile'); ?>
<button class="btn ghost small"><?= e(L('البحث عن نباتات ناقصة','Check for missing plants')) ?></button></form>
<?php else: ?>
<a class="link" href="<?= e(url('/garden/import')) ?>"><?= e(L('ارفع المخطط الكامل لاستعادة الممرات ومصادر المياه والأحواض الموسمية.', 'Upload the full plan to restore paths, water sources and seasonal beds.')) ?></a>
<?php endif; ?></div>
<?php if ($source): ?>
<p class="muted small"><?= e(L('يعرض ترتيب المواقع في الملف الأصلي. تعديلات الشبكة لا تغيّر هذا الترتيب.', 'This keeps the original arrangement from the file. Your edits appear on the garden map.')) ?></p>
<?php endif; ?>
<div id="source-plants"><?= view('farm_physical',compact('records','plants')+['preview'=>false]) ?></div>
<?php if ($source): ?>
<details class="more gp-legacy">
<summary><?= e(L('إدارة المخطط المستورد','Manage imported layout')) ?></summary>
<form action="<?= e(url('/garden/import')) ?>" method="post" class="form">
<?php garden_hidden('forget',['saved'=>$savedAt]); ?>
<label class="check"><input type="checkbox" name="confirm" value="1" required><span><?= e(L('احذف المخطط الميداني فقط واحتفظ بنباتاتي وخاناتها وملف الحديقة.', 'Remove only the imported physical layout. Keep my plants, grid and garden profile.')) ?></span></label>
<button type="submit" class="btn ghost danger small"><?= e(L('حذف المخطط الميداني','Remove physical layout')) ?></button>
</form></details>
<?php endif; ?>
</details>
<?php endif; ?>
<noscript>
<?= view('farm_link') ?>
<section class="card"><h2><?= e(garden_words('Plant positions','مواقع النباتات')) ?></h2>
<p><?= e(garden_words('Each planted cell shows its map code and plant ID. Select a cell to edit its position or assign a plant.', 'تظهر في الخانة المزروعة إحداثياتها ورمز النبتة. اختر خانة لتعديل الموقع أو إضافة نبتة.')) ?></p>
<div class="gridscroll" dir="ltr"><div class="garden-grid" dir="ltr">
<?php for($y=1;$y<=8;$y++): for($x=1;$x<=12;$x++):
    $r=$cells[$x.'-'.$y]??null;
    $label=chr(64+$x).$y;
    if(isset($marks[$x.'-'.$y])): $mark=$marks[$x.'-'.$y]; ?>
<button type="button" class="map-feature" disabled title="<?= e($mark['label']) ?>" aria-label="<?= e($label.' '.$mark['label']) ?>"><?= e($label) ?></button>
<?php continue; endif; ?>
<button type="button" data-x="<?= $x ?>" data-y="<?= $y ?>" data-plant="<?= (int)($r['plant_id']??0) ?>" data-zone="<?= (int)($r['zone_id']??0) ?>"
 class="<?= $r?'planted':'' ?>" title="<?= e($r ? $r['plant_ref'].' · '.garden_label($r,'name') : $label) ?>"
 aria-label="<?= e($r ? $label.' '.$r['plant_ref'].' '.garden_label($r,'name') : $label) ?>"><?= e($label) ?><?php if ($r): ?><small><?= e($r['plant_ref']) ?></small><?php endif; ?></button>
<?php endfor; endfor; ?></div></div>
<details class="more"><summary><?= e(L('تعديل','Edit')) ?></summary>
<form method="post" class="form" id="garden-placement"><?php garden_hidden('place'); garden_plants_menu($uid); ?>
<div class="garden-fields">
<label><?= e(garden_words('Column','العمود')) ?><select name="x"><?php for($x=1;$x<=12;$x++): ?><option value="<?= $x ?>"><?= chr(64+$x) ?></option><?php endfor; ?></select></label>
<?php garden_numeric('y',garden_words('Row','الصف'),1,8,1,true,'1'); ?></div>
<label><?= e(garden_words('Physical valve','صمام الري')) ?><select name="zone_id"><option value="0"><?= e(garden_words('Unassigned','غير مرتبط')) ?></option>
<?php foreach(all('SELECT id,name FROM garden_zones WHERE user_id=? ORDER BY name',[$uid]) as $z): ?><option value="<?= (int)$z['id'] ?>"><?= e($z['name']) ?></option><?php endforeach; ?></select></label>
<?php garden_button('Save editing','حفظ التعديلات'); ?></form>
<a href="<?= e(url('/garden/zones')) ?>"><?= e(garden_words('Manage valves and sensors','إدارة الصمامات والحساسات')) ?></a>
<?php foreach($rows as $r): ?><article class="garden-record">
<bdi><?= e(chat_cell((int)$r['x'],(int)$r['y'])) ?></bdi> · <a href="<?= e(url('/garden/plant/'.(int)$r['plant_id'])) ?>"><strong><?= e($r['plant_ref'].' · '.garden_label($r,'name')) ?></strong></a>
<p><?= e(garden_words('Needs group','مجموعة الاحتياج').' · '.(farm_group_label($r)?:'—').' / '.garden_words('Valve','الصمام').' · '.($r['valve']?:'—')) ?></p>
<form method="post"><?php garden_hidden('unmap',['plant_id'=>$r['plant_id']]); ?><button class="link"><?= e(garden_words('Remove from map','إزالة من الخريطة')) ?></button></form></article><?php endforeach; ?>
</details>
</section>
</noscript>
<?php foreach($marks as $mark): ?><article class="garden-record gp-legacy">
<strong><bdi><?= e(chat_cell((int)$mark['x'],(int)$mark['y'])) ?></bdi> · <?= e($mark['label']) ?></strong>
<span class="muted"><?= e(chat_kinds()[$mark['kind']]) ?></span>
<?php garden_action('remove_mark',(int)$mark['id'],L('إزالة من الخريطة','Remove from map'),true); ?></article><?php endforeach; ?>

<?php }

function garden_zone_view(int $uid): void
{
    $rows=all('SELECT * FROM garden_zones WHERE user_id=? ORDER BY id DESC',[$uid]);
    $pair=$_SESSION['zone_key_'.$uid]??null;
    unset($_SESSION['zone_key_'.$uid]); ?>
<section class="card"><h2><?= e(garden_words('Valves and root-zone readings','الصمامات وقراءات منطقة الجذور')) ?></h2>
<p><?= e(garden_words('One zone per independently controlled valve. Use measured flow for all outlets together and a calibrated root-zone sensor. Moisture is volumetric water content (VWC).','منطقة لكل صمام مستقل. استخدم تدفق المخارج المقاس معاً وحساساً معايراً عند الجذور. الرطوبة هي المحتوى المائي الحجمي.')) ?></p>
<details class="garden-detail" <?= !$rows?'open':'' ?>><summary><?= e(garden_words('Add an irrigation zone','إضافة منطقة ري')) ?></summary>
<form method="post" class="form"><?php garden_hidden('zone'); garden_input(garden_words('Valve / zone name','اسم الصمام أو المنطقة'),'name',[],80,'text',true); ?>
<div class="garden-fields"><?php foreach(garden_zone_fields() as $k=>[$label,$min,$max]) garden_numeric($k,$label,$min,$max); ?></div>
<?php garden_confirm('verified','I verified the flow, root depth, thresholds and maximum duration with a local specialist.', 'تحققت مع مختص محلي من التدفق وعمق الجذور والحدود والمدة القصوى.'); garden_button('Save zone','حفظ المنطقة'); ?></form></details>
<a href="<?= e(url('/garden/layout')) ?>"><?= e(garden_words('Link plants on the garden map','اربط النباتات على الخريطة')) ?></a></section>
<?php foreach($rows as $z):
    $id=(int)$z['id'];
    $s=garden_latest_sample($z);
    $settings=json_decode($z['settings'],true);
    $runs=all('SELECT * FROM garden_runs WHERE user_id=? AND zone_id=? ORDER BY id DESC LIMIT 8',[$uid,$id]); ?>
<section class="card"><h2><?= e($z['name']) ?></h2>
<p class="small"><bdi dir="ltr"><?= e($settings['area'].' m² · '.$settings['flow'].' L/h · '.$settings['trigger'].'% → '.$settings['target'].'%') ?></bdi></p>
<?php if ($s): ?><p class="notice" dir="auto"><?= e(date('Y-m-d H:i',$s['measured_at']).' · '.$s['vwc'].'% VWC · '.$s['rain_mm'].' mm · '.($s['origin']==='sensor'?garden_words('Sensor','حساس'):garden_words('Manual','يدوي'))) ?></p><?php endif; ?>
<details class="garden-detail"><summary><?= e(garden_words('Record a reading now','سجّل قراءة الآن')) ?></summary>
<form class="form" method="post"><?php garden_hidden('sample',['id'=>$id]); ?>
<div class="garden-fields"><?php garden_numeric('vwc',garden_words('Root zone (% VWC)','رطوبة الجذور (%)'),0,100); garden_numeric('rain_mm',garden_words('Rain in past 24 h (mm)','مطر آخر 24 ساعة (مم)'),0,1000); ?></div>
<label><?= e(garden_words('Standing water or saturation?','مياه راكدة أو تربة مشبعة؟')) ?><select name="standing" required><option value="">—</option><option value="yes"><?= e(garden_words('Yes','نعم')) ?></option><option value="no"><?= e(garden_words('No','لا')) ?></option></select></label>
<?php garden_button('Save reading','حفظ القراءة'); ?></form></details>
<?php $start=(int)(ceil((now()+600)/60)*60);
try { $calc=garden_runtime($z,$start); ?>
<form method="post" class="form garden-record">
<?php garden_hidden('schedule',['id'=>$id,'seconds'=>$calc['seconds'],'sample_id'=>$calc['sample_id']]); ?>
<h3><?= e(garden_words('Estimated refill','تقدير تعويض الماء')) ?></h3>
<strong dir="ltr"><?= e($calc['mm'].' mm · '.$calc['litres'].' L · '.floor($calc['seconds']/60).' min '.($calc['seconds']%60).' s') ?></strong>
<label><?= e(garden_words('Within one hour · Muscat time','خلال ساعة · توقيت مسقط')) ?><input type="datetime-local" name="start" value="<?= date('Y-m-d\TH:i',$start) ?>" required></label>
<?php garden_confirm('approve','Share this schedule with the paired controller for local confirmation. No valve opens automatically.', 'أشارك الموعد مع جهاز التحكم المرتبط للتأكيد محلياً. لن يُفتح أي صمام تلقائياً.'); garden_button('Approve schedule','اعتماد الموعد'); ?></form>
<?php } catch (DomainException $e) { ?><p class="notice"><?= e($e->getMessage()) ?></p><?php } ?>
<a href="<?= e(url('/garden/forecast')) ?>"><?= e(garden_words('Check forecast','راجع التوقعات')) ?></a>
<?php foreach($runs as $r): $status=$r['status'];
    if($status==='approved' && !garden_run_safe($z,$r)) $status='held';
    $label=['held'=>garden_words('Held or expired','معلق أو منتهي'),'approved'=>garden_words('Awaiting local confirmation','بانتظار التأكيد محلياً'),'completed'=>garden_words('Completed','مكتمل'),'skipped'=>garden_words('Skipped','تم التجاوز'),'cancelled'=>garden_words('Cancelled','ملغى')][$status]; ?>
<div class="garden-record"><?= e($label.' · '.date('Y-m-d H:i',$r['start_at']).' · '.$r['seconds'].' s') ?>
<?php if ($r['status']==='approved'): ?><form method="post"><?php garden_hidden('cancel',['id'=>$id,'run_id'=>$r['id']]); ?><button class="link"><?= e(garden_words('Cancel schedule','إلغاء الموعد')) ?></button></form><?php endif; ?></div>
<?php endforeach; ?>
<details class="garden-detail" <?= ($pair[0]??null)===$id?'open':'' ?>><summary><?= e(garden_words('Connect sensor and controller','ربط الحساس وجهاز التحكم')) ?></summary>
<p><?= e(garden_words('A token can submit readings and retrieve schedules for this valve only. Replace it to disconnect an old bridge.', 'يتيح الرمز إرسال القراءات وجلب المواعيد لهذا الصمام فقط. استبدله لفصل الجهاز القديم.')) ?></p>
<code dir="ltr">POST <?= e(url('/garden/device')) ?> · X-Bidar-Device</code>
<?php if (($pair[0]??null)===$id): ?><p><?= e(garden_words('Copy now. The token will not be shown again.', 'انسخ الرمز الآن. لن يظهر مجدداً.')) ?></p><code class="garden-secret" dir="ltr"><?= e($pair[1]) ?></code><?php endif; ?>
<div class="garden-actions"><?php garden_action('pair',$id,$z['secret_hash']?garden_words('Replace token','استبدل الرمز'):garden_words('Generate token','إنشاء رمز'),(bool)$z['secret_hash']);
if ($z['secret_hash']) garden_action('revoke',$id,garden_words('Revoke token','إلغاء الرمز'),true); ?></div></details>
<?php garden_action('remove_zone',$id,garden_words('Remove zone, readings and schedules','حذف المنطقة والقراءات والمواعيد'),true); ?></section>
<?php endforeach;
}

function garden_scheduled_runs(int $uid): void
{
    $runs=all("SELECT z.*,r.sample_id,r.start_at,r.seconds,r.status FROM garden_runs r
        JOIN garden_zones z ON z.id=r.zone_id AND z.user_id=r.user_id
        WHERE r.user_id=? AND r.status='approved' AND r.start_at>=? ORDER BY r.start_at",[$uid,now()-300]);
    if (!$runs) return; ?>
<section class="card">
<h2><?= e(garden_words('Upcoming irrigation','مواعيد الري القادمة')) ?></h2>
<?php foreach($runs as $r): ?>
<p><bdi><?= e($r['name']) ?></bdi> · <bdi dir="ltr"><?= e(date('Y-m-d H:i',$r['start_at'])) ?></bdi>
<span class="badge sand"><?= e(garden_run_safe($r,$r) ? garden_words('Awaiting local confirmation','بانتظار التأكيد محلياً') : garden_words('On hold','معلّق')) ?></span></p>
<?php endforeach; ?>
<a href="<?= e(url('/garden/zones')) ?>"><?= e(garden_words('Review or cancel in irrigation zones','راجع الموعد أو ألغِه في مناطق الري')) ?></a>
</section>
<?php }
