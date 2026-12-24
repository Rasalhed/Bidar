<?php
declare(strict_types=1);

/* Manage My Garden: private, owner-managed records. No automatic treatments or irrigation. */
function garden_text(array $v, ?string $language = null): string
{
    return $v[$language ?? lang()] ?? $v['en'];
}
function garden_words(string $en, string $ar, string $bn = '', ?string $language = null): string
{
    return garden_text(['en'=>$en, 'ar'=>$ar, 'bn'=>$bn ?: $en], $language);
}
function garden_categories(): array
{
    return [
        'watering'=>['en'=>'Watering','ar'=>'الري','bn'=>'সেচ'],
        'pruning'=>['en'=>'Pruning','ar'=>'التقليم','bn'=>'ছাঁটাই'],
        'nutrition'=>['en'=>'Minerals, fertiliser & pest control','ar'=>'العناصر المعدنية والتسميد ومكافحة الآفات','bn'=>'খনিজ পুষ্টি, সার ও বালাই ব্যবস্থাপনা'],
    ];
}
/** Planning checks, not prescriptions. Identical keys in all task-sheet languages. */
function garden_templates(): array
{
    return [
        'check_outlets'=>['watering',['en'=>'Check each emitter for leaks or blockages and record flow','ar'=>'افحص تسرب النقاطات وانسدادها وسجّل التدفق','bn'=>'প্রতিটি ড্রিপারের ছিদ্র বা বাধা পরীক্ষা করে প্রবাহ লিখুন']],
        'check_drainage'=>['watering',['en'=>'Inspect drainage, ponding and surface crust before the next watering','ar'=>'افحص الصرف وتجمع المياه وقشرة التربة قبل الري التالي','bn'=>'পরের সেচের আগে নিষ্কাশন, জমা পানি ও মাটির উপরিভাগ দেখুন']],
        'check_growth'=>['pruning',['en'=>'Record new shoots, flowering and fruit set for the pruning review','ar'=>'سجّل النموات الجديدة والتزهير وعقد الثمار لمراجعة التقليم','bn'=>'ছাঁটাই পর্যালোচনার জন্য নতুন ডাল, ফুল ও ফল ধরার অবস্থা লিখুন']],
        'inspect_water'=>['watering', ['en'=>'Check root-zone moisture, recent rain and irrigation outlets','ar'=>'افحص رطوبة منطقة الجذور والأمطار الأخيرة ومخارج الري','bn'=>'শিকড়ের এলাকার আর্দ্রতা, সাম্প্রতিক বৃষ্টি ও সেচের মুখ পরীক্ষা করুন']],
        'review_prune'=>['pruning', ['en'=>'Check species, growth stage and weather before approving pruning','ar'=>'تحقق من النوع ومرحلة النمو والطقس قبل اعتماد التقليم','bn'=>'ছাঁটাই অনুমোদনের আগে প্রজাতি, বৃদ্ধির পর্যায় ও আবহাওয়া যাচাই করুন']],
        'inspect_pests'=>['nutrition', ['en'=>'Inspect leaves, stems and fruit for symptoms; record findings','ar'=>'افحص الأوراق والسيقان والثمار بحثاً عن الأعراض وسجّل النتائج','bn'=>'পাতা, কাণ্ড ও ফলে উপসর্গ পরীক্ষা করে ফলাফল লিখুন']],
        'review_nutrition'=>['nutrition', ['en'=>'Review soil and water tests and fertiliser labels before approving feeding','ar'=>'راجع تحاليل التربة والمياه وملصقات الأسمدة قبل اعتماد التسميد','bn'=>'সার প্রয়োগ অনুমোদনের আগে মাটি ও পানির পরীক্ষা এবং সারের লেবেল পর্যালোচনা করুন']],
    ];
}
function garden_checks(string $cat, ?string $language = null): string
{
    $rules = [
        'watering'=>['en'=>'Check soil moisture at root depth and actual rainfall before watering. If soil is saturated or water is standing, pause irrigation and assess drainage. Resume only after checking the root zone. Do not assume a universal weekly frequency or runtime.',
            'ar'=>'افحص رطوبة التربة عند عمق الجذور والأمطار الفعلية قبل الري. إذا كانت التربة مشبعة أو توجد مياه راكدة، أوقف الري وقيّم الصرف. استأنف فقط بعد فحص منطقة الجذور. لا تفترض تكراراً أسبوعياً أو مدة ري موحدة.',
            'bn'=>'সেচের আগে শিকড়ের গভীরতায় মাটির আর্দ্রতা ও প্রকৃত বৃষ্টি পরীক্ষা করুন। মাটি জলসিক্ত হলে বা পানি জমলে সেচ বন্ধ রেখে নিষ্কাশন পরীক্ষা করুন। শিকড়ের এলাকা যাচাই করে তবেই সেচ চালু করুন। সবার জন্য একই সাপ্তাহিক সেচ বা সময় ধরে নেবেন না।'],
        'pruning'=>['en'=>'Confirm species, age, growth stage, local weather and the purpose of the cut. Seek local expert guidance for unfamiliar species or major pruning; defer when timing is uncertain.',
            'ar'=>'تحقق من النوع والعمر ومرحلة النمو والطقس المحلي والغرض من التقليم. اطلب إرشاد خبير محلي للأنواع غير المألوفة أو التقليم الكبير، وأجّل العمل عند الشك في التوقيت.',
            'bn'=>'প্রজাতি, বয়স, বৃদ্ধির পর্যায়, স্থানীয় আবহাওয়া ও ছাঁটাইয়ের উদ্দেশ্য নিশ্চিত করুন। অপরিচিত প্রজাতি বা বড় ছাঁটাইয়ের জন্য স্থানীয় বিশেষজ্ঞের পরামর্শ নিন; সময় অনিশ্চিত হলে স্থগিত রাখুন।'],
        'nutrition'=>['en'=>'Use soil and water results, plant condition and product labels to review nutrient needs. Observe and identify pests first; prioritise integrated pest management. Do not apply an unconfirmed fertiliser dose or pesticide. Consult a verified expert and follow Oman registration and label requirements.',
            'ar'=>'استخدم نتائج تحليل التربة والمياه وحالة النبات وملصقات المنتجات لمراجعة احتياجات التغذية. راقب الآفات وحددها أولاً، وأعط الأولوية للمكافحة المتكاملة. لا تستخدم جرعة سماد غير مؤكدة أو مبيداً غير معتمد. استشر خبيراً موثقاً واتبع متطلبات التسجيل في عُمان والملصق.',
            'bn'=>'পুষ্টির প্রয়োজন পর্যালোচনায় মাটি ও পানির পরীক্ষার ফল, গাছের অবস্থা ও পণ্যের লেবেল ব্যবহার করুন। আগে বালাই পর্যবেক্ষণ ও শনাক্ত করুন; সমন্বিত বালাই ব্যবস্থাপনাকে অগ্রাধিকার দিন। অনিশ্চিত মাত্রায় সার বা অননুমোদিত কীটনাশক প্রয়োগ করবেন না। যাচাইকৃত বিশেষজ্ঞের পরামর্শ ও ওমানের নিবন্ধন এবং লেবেলের নির্দেশনা অনুসরণ করুন।'],
    ];
    return garden_text($rules[$cat], $language);
}
function garden_date_ok(string $s): bool
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $s, $m) === 1
        && (int)$m[1] >= 1900 && checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}
function garden_value(string $key, int $max): string { return mb_substr(post($key), 0, $max); }
function garden_path(string $tab): string { return '/garden' . ($tab === 'home' ? '' : '/' . $tab); }
function garden_error(string $message, string $tab): never
{
    flash('err', $message); redirect(garden_path($tab));
}
function garden_saved(string $tab): never
{
    flash('ok', garden_words('Garden record saved.', 'تم حفظ سجل الحديقة.')); redirect(garden_path($tab));
}
function garden_limit(string $table, int $uid, int $limit, string $tab): void
{
    // Only fixed, internal table names are ever supplied.
    if ((int)val("SELECT COUNT(*) FROM $table WHERE user_id = ?", [$uid]) >= $limit)
        garden_error(garden_words('Record limit reached. Remove an old entry before adding another.', 'بلغت الحد الأقصى للسجلات. احذف سجلاً قديماً قبل إضافة آخر.'), $tab);
}
function garden_write(int $uid, string $tab): never
{
    csrf_check();
    if ($tab === 'layout' && in_array(post('act'), ['grid_plant','grid_unmap','scene_save','scene_remove','scene_restore','scene_move','plan_node','plan_pipe','plan_remove_node','plan_remove_pipe'],true)) {
        grid_planner_save($uid);
    }
    if (isset(garden_tools()[$tab])) garden_tool_write($uid, $tab);
    $action = post('act');
    $id = (int)post('id');
    if ($action === 'merge') garden_merge($uid);
    if ($action === 'profile') {
        $name = garden_value('name', 120);
        if ($name === '') garden_error(garden_words('Enter a garden name.', 'أدخل اسم الحديقة.'), 'profile');
        $a = [$name, garden_value('location',160), garden_value('elevation',40), garden_value('water_source',120),
            garden_value('soil',2000), garden_value('irrigation',2000), garden_value('visit_schedule',120), now()];
        try {
            $connect=post('consent')==='1';
            $blank = !$connect && post('place_mode')==='town' && post('wilayat')==='' && post('town')===''
                && !garden_place($uid)['saved'];
            $choice=isset($_POST['place_mode']) && !$blank ? garden_place_input($connect) : null;
            if ($choice) scene_storage();
            garden_tx(function() use($uid,$a,$choice,$connect) {
                if ($choice) garden_store_place($uid,$choice,$connect);
                // Portable update/insert without destructive replacement; primary key prevents duplicates.
                if (one('SELECT user_id FROM garden_profiles WHERE user_id=?', [$uid])) {
                    q('UPDATE garden_profiles SET name=?,location=?,elevation=?,water_source=?,soil=?,irrigation=?,visit_schedule=?,updated_at=? WHERE user_id=?', [...$a,$uid]);
                } else {
                    q('INSERT INTO garden_profiles (name,location,elevation,water_source,soil,irrigation,visit_schedule,updated_at,user_id) VALUES (?,?,?,?,?,?,?,?,?)', [...$a,$uid]);
                }
            });
            if ($choice && $connect) garden_refresh_due($uid);
        } catch (DomainException $e) { garden_error($e->getMessage(),'profile'); }
        garden_saved('profile');
    }
    if ($action === 'plant') {
        $ref = garden_value('plant_ref',60);
        $qty = filter_var(post('qty','1'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>100000]]);
        $crop = post('crop'); if (!isset(crops()[$crop]) || $crop === 'other') $crop = '';
        $v = ['plant_ref'=>$ref,'name_en'=>garden_value('name_en',120),'name_ar'=>garden_value('name_ar',120),'name_bn'=>garden_value('name_bn',120),'crop'=>$crop,
            'age'=>garden_value('age',40),'qty'=>(int)$qty,'irrigation_group'=>garden_value('irrigation_group',120),'notes'=>garden_value('notes',2000),
            'age_band'=>isset(ages()[post('age_band')])?post('age_band'):'','irrigation'=>isset(irrigations()[post('irrigation')])?post('irrigation'):'','water'=>isset(waters()[post('water')])?post('water'):'','place'=>garden_value('place',120)];
        if ($qty === false || ($crop === '' && $v['name_en'] === '' && $v['name_ar'] === '' && $v['name_bn'] === ''))
            garden_error(garden_words('Choose a plant or give it a name, and enter a valid quantity.', 'اختر النبتة أو اكتب اسمها، وأدخل عدداً صحيحاً.'), 'plants');
        if ($ref !== '' && one('SELECT id FROM garden_plants WHERE user_id=? AND plant_ref=? AND id<>?', [$uid,$ref,$id]))
            garden_error(garden_words('This plant ID is already in use.', 'رمز النبات مستخدم بالفعل.'), 'plants');
        if ($id > 0) {
            $old = plant_of($uid, $id);
            if (!$old) garden_error(garden_words('Plant not found.','النبات غير موجود.'), 'plants');
            $v['irrigation_group'] = farm_form_group($v,$old,$v['irrigation_group']);
            if ($ref === '') $v['plant_ref'] = $old['plant_ref'];
            q('UPDATE garden_plants SET plant_ref=?,name_en=?,name_ar=?,name_bn=?,crop=?,age=?,qty=?,irrigation_group=?,notes=?,age_band=?,irrigation=?,water=?,place=? WHERE user_id=? AND id=?',[...array_values($v),$uid,$id]);
            // Tasks point at the plant ID, so they follow a renamed plant.
            if ($v['plant_ref'] !== $old['plant_ref']) q('UPDATE garden_tasks SET plant_ref=? WHERE user_id=? AND plant_ref=?',[$v['plant_ref'],$uid,$old['plant_ref']]);
        } else {
            garden_limit('garden_plants',$uid,1000,'plants');
            $id = add_plant($uid, $v);
        }
        flash('ok', t('saved')); redirect('/garden/plant/'.$id);
    }
    if ($action === 'delete_plant') { delete_plant($uid, $id); garden_saved('plants'); }
    if ($action === 'observation') {
        $date = post('observed_date'); $rain=post('rain'); $moisture=post('moisture');
        if (!garden_date_ok($date) || $date > date('Y-m-d') || !in_array($rain,['unknown','none','yes'],true) || !in_array($moisture,['unknown','dry','moist','saturated','standing'],true))
            garden_error(garden_words('Enter a valid observation date and conditions.','أدخل تاريخاً وحالة صحيحة للملاحظة.'), 'watering');
        garden_limit('garden_observations',$uid,1500,'watering');
        q('INSERT INTO garden_observations (user_id,observed_date,rain,moisture,notes,created_at) VALUES (?,?,?,?,?,?)',[$uid,$date,$rain,$moisture,garden_value('notes',2000),now()]);
        garden_saved('watering');
    }
    if ($action === 'delete_observation') {
        q('DELETE FROM garden_observations WHERE user_id=? AND id=?',[$uid,$id]);
        garden_saved('watering');
    }
    if ($action === 'task') {
        $cat=post('category'); $template=post('template_key'); $date=post('due_date'); $title=garden_value('title',160);
        $ar=garden_value('title_ar',160); $bn=garden_value('title_bn',160);
        if ($template !== '') {
            $t = garden_templates()[$template] ?? null;
            if (!$t || $t[0] !== $cat) garden_error(garden_words('Choose a check that belongs to the task category.','اختر فحصاً يتبع فئة المهمة.'), $tab);
            $title=$t[1]['en']; $ar=$t[1]['ar']; $bn=$t[1]['bn'];
        }
        if (!isset(garden_categories()[$cat]) || !garden_date_ok($date) || ($title==='' && $ar==='' && $bn===''))
            garden_error(garden_words('Enter a valid category, date and task title, or choose a planning check.','أدخل فئة وتاريخاً وعنوان مهمة صحيحاً، أو اختر فحصاً للتخطيط.'), $tab);
        $a=[$cat,garden_value('plant_ref',180),$date,$template,$title,$ar,$bn,garden_value('notes',2000)];
        if ($id > 0) {
            if (!one('SELECT id FROM garden_tasks WHERE user_id=? AND id=?',[$uid,$id])) garden_error(garden_words('Task not found.','المهمة غير موجودة.'), $tab);
            q('UPDATE garden_tasks SET category=?,plant_ref=?,due_date=?,template_key=?,title=?,title_ar=?,title_bn=?,notes=? WHERE user_id=? AND id=?',[...$a,$uid,$id]);
        } else {
            garden_limit('garden_tasks',$uid,3000,$tab);
            q('INSERT INTO garden_tasks (category,plant_ref,due_date,template_key,title,title_ar,title_bn,notes,user_id,created_at) VALUES (?,?,?,?,?,?,?,?,?,?)',[...$a,$uid,now()]);
        }
        garden_saved($tab);
    }
    if ($action === 'complete_task' || $action === 'reopen_task') {
        q('UPDATE garden_tasks SET completed_at=? WHERE user_id=? AND id=?',[$action==='complete_task'?now():0,$uid,$id]);
        garden_saved($tab);
    }
    if ($action === 'delete_task') {
        q('DELETE FROM garden_tasks WHERE user_id=? AND id=?',[$uid,$id]);
        garden_saved($tab);
    }
    garden_error(garden_words('Invalid action.','إجراء غير صالح.'),$tab);
}
function garden_label(array $item, string $prefix, ?string $language = null): string
{
    $language = $language ?? lang();
    $keys = [$prefix.'_'.$language, $prefix.'_en', $prefix, $prefix.'_ar', $prefix.'_bn'];
    foreach ($keys as $key) if (($item[$key] ?? '') !== '') return (string)$item[$key];
    if ($prefix === 'name' && isset(crops()[$item['crop'] ?? ''])) return crops()[$item['crop']][$language === 'ar' ? 0 : 1];
    return '';
}
function garden_input(string $label, string $key, array $row, int $max, string $type='text', bool $required=false): void { ?>
<label><?= e($label) ?><input type="<?= e($type) ?>" name="<?= e($key) ?>" value="<?= e($row[$key] ?? '') ?>" maxlength="<?= $max ?>" <?= $required?'required':'' ?>></label>
<?php }
function garden_area(string $label, string $key, array $row): void { ?>
<label><?= e($label) ?><textarea name="<?= e($key) ?>" maxlength="2000" rows="3"><?= e($row[$key] ?? '') ?></textarea></label>
<?php }
function garden_action(string $action, int $id, string $label, bool $delete=false): void { ?>
<form method="post" class="inline<?= $delete?' danger':'' ?>" <?= $delete?'data-confirm="'.e(t('confirm_delete')).'"':'' ?>><?= csrf_field() ?><input type="hidden" name="act" value="<?= e($action) ?>"><input type="hidden" name="id" value="<?= $id ?>"><button type="submit" class="link<?= $delete?' danger':'' ?>"><?= e($label) ?></button></form>
<?php }
function garden_nav(string $tab): void
{
    $links=['home'=>garden_words('My plants','نباتاتي'),'tasks'=>garden_words('Tasks','المهام'),'plants'=>garden_words('Inventory','السجل'),'profile'=>garden_words('Profile','بيانات الحديقة'),
        'watering'=>garden_words('Watering','الري'),'pruning'=>garden_words('Pruning','التقليم'),'nutrition'=>garden_words('Nutrition & pests','التغذية والآفات')] + garden_tools(); ?>
<details class="more"><summary><?= e(garden_words('Other garden tools','أدوات الحديقة الأخرى')) ?></summary>
<nav class="garden-tabs" aria-label="<?= e(garden_words('Garden sections','أقسام الحديقة')) ?>">
<?php foreach ($links as $k=>$label): ?><a class="<?= $tab===$k?'on':'' ?>" <?= $tab===$k?'aria-current="page"':'' ?> href="<?= e(url(garden_path($k))) ?>"><?= e($label) ?></a><?php endforeach; ?>
</nav></details>
<?php }
function garden_services(string $cat): void
{
    $links = [
      'watering'=>[['/care','Care calendar','تقويم العناية'],['/alerts','Weather & official alerts','تنبيهات الطقس والتنبيهات الرسمية'],['/soil','Soil and water explainer','شرح تحليل التربة والمياه']],
      'pruning'=>[['/crops','Crop guides','أدلة المحاصيل'],['/experts','Verified experts','خبراء موثقون'],['/groups','Growers’ groups','مجموعات المزارعين']],
      'nutrition'=>[['/soil','Explain soil tests','شرح تحليل التربة'],['/heal','Heal your plant','عالج نبتتك'],['/library','Pest library','مكتبة الآفات'],['/experts','Verified experts','خبراء موثقون'],['/market?cat=fert','Fertiliser & soil marketplace','سوق الأسمدة والتربة']],
    ]; ?>
<div class="card"><h2><?= e(garden_words('Before you start','قبل أن تبدأ')) ?></h2><p><?= e(garden_checks($cat)) ?></p>
<div class="garden-links"><?php foreach ($links[$cat] as [$href,$en,$ar]): ?><a href="<?= e(url($href)) ?>"><?= e(garden_words($en,$ar)) ?> <?= icon('forward') ?></a><?php endforeach; ?></div></div>
<?php }
function garden_profile_form(int $uid,?array $profile): void
{
    $r=$profile ?? []; ?>
<form class="card form" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="profile"><?php garden_input(garden_words('Garden name','اسم الحديقة'),'name',$r,120,'text',true);
echo garden_location_fields($uid,false);
garden_input(garden_words('Location notes (optional)','ملاحظات الموقع (اختياري)'),'location',$r,160);
garden_input(garden_words('Elevation, if known (m)','الارتفاع إن عُرف (م)'),'elevation',$r,40);
garden_input(garden_words('Water source / test status','مصدر المياه وحالة التحليل'),'water_source',$r,120);
garden_area(garden_words('Soil observations / test results and source','ملاحظات التربة ونتائج التحاليل ومصدرها'),'soil',$r);
garden_area(garden_words('Irrigation system, valves, emitter flow and unknowns','نظام الري والصمامات وتدفق النقاط وما لم يُعرف بعد'),'irrigation',$r);
garden_input(garden_words('Gardener visits / preferred days','زيارات عامل الحديقة والأيام المفضلة'),'visit_schedule',$r,120); ?>
<button class="btn" type="submit"><?= e(garden_words('Save profile','حفظ البيانات')) ?></button></form>
<?php }
/** The full inventory, or the add/edit form. */
function garden_plant_view(int $uid): void
{
    $edit=(int)qs('edit'); $rows=all('SELECT * FROM garden_plants WHERE user_id=? ORDER BY plant_ref,id',[$uid]);
    $r=$edit>0?plant_of($uid,$edit):null;
    if ($r || qs('add')==='1' || !$rows) { echo view('plant_form',['r'=>$r??['crop'=>qs('crop')]]); return; } ?>
<div class="pagehead"><h1><?= e(garden_words('My plant inventory','سجل نباتاتي')) ?></h1><a class="btn" href="<?= e(url('/garden/plants?add=1')) ?>"><?= icon('plus') ?><?= e(L('أضف نبتة','Add a plant')) ?></a></div>
<section class="card">
<?php foreach ($rows as $p): ?><article class="garden-record"><h3 dir="auto"><a href="<?= e(url('/garden/plant/'.(int)$p['id'])) ?>"><?= e($p['plant_ref'].' · '.plant_name($p)) ?></a> <span class="badge">×<?= (int)$p['qty'] ?></span></h3>
<p class="small"><?= e(implode(' · ',array_filter([$p['name_en'],$p['name_ar'],$p['name_bn']],fn($v)=>$v!==''))) ?></p>
<p class="muted small"><?= e(implode(' · ',array_filter([$p['age'] ?: (ages()[$p['age_band']]??''),farm_group_label($p),$p['place']]))) ?></p>
<?php if ($p['notes']): ?><p dir="auto"><?= e($p['notes']) ?></p><?php endif; ?>
<div class="garden-actions"><a href="<?= e(url('/garden/plants?edit='.(int)$p['id'])) ?>"><?= e(garden_words('Edit','تعديل')) ?></a>
<?php garden_action('delete_plant',(int)$p['id'],garden_words('Remove','حذف'),true); ?></div></article><?php endforeach; ?></section>
<?php }
function garden_conditions(): array
{
    return [
       'unknown'=>['en'=>'Unknown','ar'=>'غير معروف','bn'=>'অজানা'],
       'none'=>['en'=>'No rain observed','ar'=>'لم تُلاحظ أمطار','bn'=>'বৃষ্টি দেখা যায়নি'],
       'yes'=>['en'=>'Rain observed','ar'=>'هطلت أمطار','bn'=>'বৃষ্টি হয়েছে'],
       'dry'=>['en'=>'Dry','ar'=>'جافة','bn'=>'শুষ্ক'],
       'moist'=>['en'=>'Moist','ar'=>'رطبة','bn'=>'আর্দ্র'],
       'saturated'=>['en'=>'Saturated','ar'=>'مشبعة','bn'=>'জলসিক্ত'],
       'standing'=>['en'=>'Standing water','ar'=>'مياه راكدة','bn'=>'জমে থাকা পানি'],
    ];
}
function garden_weather_view(int $uid): void
{
    $rows=all('SELECT * FROM garden_observations WHERE user_id=? ORDER BY observed_date DESC,id DESC LIMIT 30',[$uid]);
    $conditions=garden_conditions(); $latest=$rows[0]??null; ?>
<section class="card"><h2><?= e(garden_words('Rain and soil observations','ملاحظات الأمطار والتربة')) ?></h2>
<p class="muted"><?= e(garden_words('Record actual conditions in the garden. These are manual observations, not a live forecast.', 'سجّل الحالة الفعلية في الحديقة. هذه ملاحظات يدوية وليست توقعات حية.')) ?></p>
<?php if ($latest && in_array($latest['moisture'],['saturated','standing'],true)): ?><div class="notice"><?= e(garden_words('Last recorded soil condition was saturated or standing water. Recheck before any irrigation; if still saturated, pause irrigation and address drainage.', 'آخر حالة مسجلة للتربة كانت مشبعة أو بها مياه راكدة. أعد الفحص قبل الري؛ وإذا استمرت الحالة فأوقف الري وعالج الصرف.')) ?> (<?= e($latest['observed_date']) ?>)</div><?php endif; ?>
<form class="form" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="observation">
<label><?= e(garden_words('Observation date','تاريخ الملاحظة')) ?><input type="date" name="observed_date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required></label>
<label><?= e(garden_words('Recent rain','الأمطار الأخيرة')) ?><select name="rain"><?php foreach (['unknown','none','yes'] as $k): ?><option value="<?= e($k) ?>"><?= e(garden_text($conditions[$k])) ?></option><?php endforeach; ?></select></label>
<label><?= e(garden_words('Root-zone moisture','رطوبة منطقة الجذور')) ?><select name="moisture"><?php foreach (['unknown','dry','moist','saturated','standing'] as $k): ?><option value="<?= e($k) ?>"><?= e(garden_text($conditions[$k])) ?></option><?php endforeach; ?></select></label>
<?php garden_area(garden_words('Location/group, rainfall amount or notes','الموقع أو المجموعة أو كمية الأمطار أو الملاحظات'),'notes',[]); ?>
<button class="btn" type="submit"><?= e(garden_words('Save observation','حفظ الملاحظة')) ?></button></form>
<?php foreach ($rows as $r): ?><article class="garden-record"><strong><?= e($r['observed_date']) ?> · <?= e(garden_text($conditions[$r['rain']])) ?> · <?= e(garden_text($conditions[$r['moisture']])) ?></strong><?php if($r['notes']): ?><p><?= e($r['notes']) ?></p><?php endif; garden_action('delete_observation',(int)$r['id'],garden_words('Remove','حذف'),true); ?></article><?php endforeach; ?></section>
<?php }
function garden_task_form(int $uid,string $tab): void
{
    $edit=(int)qs('edit'); $r=$edit>0 ? (one('SELECT * FROM garden_tasks WHERE user_id=? AND id=?',[$uid,$edit]) ?? []) : [];
    $cat=$r['category']??(isset(garden_categories()[$tab])?$tab:'watering');
    $mine=lang()==='ar'?'title_ar':'title'; $names=['title'=>'Task title (English)','title_ar'=>'عنوان المهمة (العربية)','title_bn'=>'কাজের শিরোনাম (বাংলা)']; ?>
<details class="card" id="task-form" <?= $r||qs('add')==='1'?'open':'' ?>><summary><?= e($r?garden_words('Edit task','تعديل المهمة'):garden_words('Add a task','أضف مهمة')) ?></summary>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="task"><input type="hidden" name="id" value="<?= (int)($r['id']??0) ?>">
<label><?= e(garden_words('What needs doing?','ما المطلوب؟')) ?><input name="<?= $mine ?>" value="<?= e($r[$mine]??'') ?>" maxlength="160"></label>
<label><?= e(garden_words('Or choose a ready-made check','أو اختر فحصاً جاهزاً')) ?><select name="template_key"><option value=""><?= e(garden_words('My own task','مهمتي الخاصة')) ?></option><?php foreach (garden_templates() as $k=>[$c,$n]): ?><option value="<?= e($k) ?>" <?= ($r['template_key']??'')===$k?'selected':'' ?>><?= e(garden_text(garden_categories()[$c]).' — '.garden_text($n)) ?></option><?php endforeach; ?></select></label>
<div class="row2"><label><?= e(garden_words('Type','النوع')) ?><select name="category"><?php foreach (garden_categories() as $k=>$n): ?><option value="<?= e($k) ?>" <?= $cat===$k?'selected':'' ?>><?= e(garden_text($n)) ?></option><?php endforeach; ?></select></label>
<label><?= e(garden_words('Due date','تاريخ الاستحقاق')) ?><input type="date" name="due_date" required value="<?= e($r['due_date']??date('Y-m-d')) ?>"></label>
<label><span><?= e(garden_words('Plant','النبتة')) ?> <span class="optional"><?= e(L('(اختياري)','(optional)')) ?></span></span><select name="plant_ref"><option value=""><?= e(garden_words('Whole garden','الحديقة كلها')) ?></option><?php $refs=[]; foreach (plants_of($uid) as $p): $refs[]=$p['plant_ref']; ?><option value="<?= e($p['plant_ref']) ?>" <?= ($r['plant_ref']??'')===$p['plant_ref']?'selected':'' ?>><?= e($p['plant_ref'].' · '.plant_name($p)) ?></option><?php endforeach; if (($r['plant_ref']??'')!=='' && !in_array($r['plant_ref'],$refs,true)): ?><option value="<?= e($r['plant_ref']) ?>" selected><?= e($r['plant_ref']) ?></option><?php endif; ?></select></label></div>
<?php garden_area(garden_words('Notes','ملاحظات'),'notes',$r); ?>
<details class="more"><summary><?= e(garden_words('Titles for the gardener’s sheet','عناوين لورقة عامل الحديقة')) ?></summary><div class="row2"><?php foreach ($names as $k=>$label) if ($k!==$mine) garden_input($label,$k,$r,160); ?></div></details>
<button class="btn" type="submit"><?= e(garden_words('Save task','حفظ المهمة')) ?></button>
<?php if ($r): ?><a class="link" href="<?= e(url(garden_path($tab))) ?>"><?= e(garden_words('Cancel edit','إلغاء التعديل')) ?></a><?php endif; ?>
</form></details>
<?php }
function garden_task_list(int $uid,string $tab): void
{
    if (in_array($tab,['tasks','watering'],true)) garden_scheduled_runs($uid);
    $args=[$uid];$where='user_id=?';
    if (isset(garden_categories()[$tab])) { $where.=' AND category=?';$args[]=$tab; }
    $per=50; $total=(int)val("SELECT COUNT(*) FROM garden_tasks WHERE $where",$args);
    $pg=min(page_no(),max(1,(int)ceil($total/$per))); $offset=($pg-1)*$per;
    $rows=all("SELECT * FROM garden_tasks WHERE $where ORDER BY (completed_at>0),due_date,id LIMIT $per OFFSET $offset",$args); ?>
<section class="group"><h2><?= e(garden_words('Task calendar & history','تقويم المهام والسجل')) ?></h2>
<?php if (!$rows): ?><p class="muted"><?= e(garden_words('No tasks yet. Add one below, or create a programme for a whole season.','لا توجد مهام بعد. أضف مهمة أدناه أو أنشئ برنامجاً لموسم كامل.')) ?></p><?php endif; ?>
<div class="tasks"><?php foreach ($rows as $r): $done=(int)$r['completed_at']>0; $late=!$done && $r['due_date']<date('Y-m-d'); ?>
<article class="task<?= $done?' done':'' ?>"><span class="ico"><?= icon($done?'check':type_icon($r['category'])) ?></span><div><h3 dir="auto"><?= e(garden_label($r,'title')) ?></h3>
<p class="meta"><span class="<?= $late?'late':'' ?>"><?= e($done?garden_words('Completed','مكتملة').' · '.fmt_date((int)$r['completed_at']):due_text($r['due_date'])) ?></span> · <?= e(garden_text(garden_categories()[$r['category']])) ?><?= $r['plant_ref']!==''?' · '.e($r['plant_ref']):'' ?></p>
<?php if($r['notes']): ?><p class="small" dir="auto"><?= nl2br(e($r['notes'])) ?></p><?php endif; ?></div>
<div class="actions"><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="<?= $done?'reopen_task':'complete_task' ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small<?= $done?' ghost':'' ?>" type="submit"><?= e($done?garden_words('Reopen','إعادة فتح'):L('تم','Done')) ?></button></form>
<a class="link" href="<?= e(url(garden_path($tab).'?edit='.(int)$r['id'].'#task-form')) ?>"><?= e(garden_words('Edit','تعديل')) ?></a><?php garden_action('delete_task',(int)$r['id'],garden_words('Remove','حذف'),true); ?></div>
</article><?php endforeach; ?></div>
<?= pager($total,$pg,$per,url(garden_path($tab))) ?>
</section>
<?php }
function garden_sheet_links(): void { ?>
<details class="card"><summary><?= e(garden_words('Gardener task sheet','ورقة مهام عامل الحديقة')) ?></summary>
<form class="form" method="get" action="<?= e(url('/garden/sheet')) ?>">
<div class="garden-fields"><label><?= e(garden_words('From','من')) ?><input name="from" type="date" required value="<?= e(date('Y-m-d')) ?>"></label>
<label><?= e(garden_words('To','إلى')) ?><input name="to" type="date" required value="<?= e(date('Y-m-d',strtotime('+6 days'))) ?>"></label></div>
<label><?= e(garden_words('Sheet language','لغة الورقة')) ?><select name="language"><option value="en">English</option><option value="ar">العربية</option><option value="bn">বাংলা</option></select></label>
<button class="btn" type="submit"><?= e(garden_words('Open printable task sheet','فتح ورقة مهام قابلة للطباعة')) ?></button></form>
</details>
<?php }
function h_garden(string $tab='home'): void
{
    header('Cache-Control: private, no-store');
    $u=require_login();
    $title=garden_words('Manage My Garden','إدارة حديقتي');
    $uid=(int)$u['id']; if(is_post()) garden_write($uid,$tab);
    $profile=one('SELECT * FROM garden_profiles WHERE user_id=?',[$uid]);
    if($tab==='home') { page(garden_words('My plants','نباتاتي'),garden_plants_home($uid,$profile),['noindex'=>true,'back'=>'/']); return; }
    $names=['tasks'=>garden_words('Tasks','المهام'),'profile'=>garden_words('Garden profile','بيانات الحديقة')]+array_map('garden_text',garden_categories())+garden_tools();
    ob_start(); ?>
<div class="stack solo garden-page<?= $tab === 'layout' ? ' planner-page' : '' ?>">
<?php if ($tab==='layout'): ?>
<header class="pagehead"><h1><?= e($names[$tab]) ?></h1><?= garden_delete_link() ?></header>
<?php elseif(isset($names[$tab])): ?><h1><?= e($names[$tab]) ?></h1><?php endif; ?>
<?php if($tab==='profile'): garden_profile_form($uid,$profile);
elseif($tab==='plants'): garden_plant_view($uid);
elseif(isset(garden_tools()[$tab])): garden_tool_view($uid,$tab);
else:
    echo garden_local_card($uid,'compact');
    if($tab==='watering') garden_weather_view($uid);
    garden_task_list($uid,$tab); garden_task_form($uid,$tab);
    if(isset(garden_categories()[$tab])) garden_services($tab);
    if($tab==='tasks') garden_sheet_links();
endif;
if ($tab==='profile') echo garden_delete_link();
garden_nav($tab); ?>
<p class="muted small"><?= e(garden_words('Private planning records. Bidar does not change your irrigation controller, approve treatments or invent missing test results. Review weather, site conditions and expert advice before execution.','سجلات تخطيط خاصة. لا يغير بيدار جهاز التحكم بالري ولا يعتمد العلاجات ولا يخترع نتائج تحاليل مفقودة. راجع الطقس وظروف الموقع ورأي الخبراء قبل التنفيذ.')) ?></p>
</div>
<?php page($names[$tab]??garden_words('My plants','نباتاتي'),ob_get_clean(),['noindex'=>true,'back'=>'/garden']);
}
function h_garden_sheet(): void
{
    header('Cache-Control: private, no-store');
    $uid=(int)require_login()['id']; $language=qs('language','en');
    if(!in_array($language,['en','ar','bn'],true)) $language='en';
    $from=qs('from',date('Y-m-d'));$to=qs('to',date('Y-m-d',strtotime('+6 days')));
    $w=fn(string $en,string $ar,string $bn):string=>garden_words($en,$ar,$bn,$language);
    if(!garden_date_ok($from)||!garden_date_ok($to)||$to<$from){
        garden_error($w('Invalid date range.','نطاق تاريخ غير صالح.','তারিখের সীমা সঠিক নয়।'),'tasks');
    }
    $profile=one('SELECT * FROM garden_profiles WHERE user_id=?',[$uid]);
    $rows=all('SELECT * FROM garden_tasks WHERE user_id=? AND due_date>=? AND due_date<=? ORDER BY due_date,id',[$uid,$from,$to]);
    $plants=[];
    foreach(all('SELECT plant_ref,name_en,name_ar,name_bn,crop FROM garden_plants WHERE user_id=?',[$uid]) as $p) $plants[$p['plant_ref']]=$p;
    $title=$w('Gardener task sheet','ورقة مهام عامل الحديقة','মালির কাজের তালিকা');
    ob_start(); ?>
<div class="card garden-print" lang="<?= e($language) ?>" dir="<?= $language==='ar'?'rtl':'ltr' ?>">
<h1><?= e($title) ?></h1><p><?= e($profile['name']??$w('My garden','حديقتي','আমার বাগান')) ?> · <bdi><?= e($from.' — '.$to) ?></bdi></p>
<p class="print-help"><?= e($w('Use your browser’s Print command to print or save as PDF.','استخدم أمر الطباعة في المتصفح للطباعة أو الحفظ بصيغة PDF.','প্রিন্ট করতে বা PDF হিসেবে সংরক্ষণ করতে ব্রাউজারের Print কমান্ড ব্যবহার করুন।')) ?></p>
<p class="muted"><?= e($w('Check overdue open tasks in the full calendar. Verify weather and local conditions before work. Untranslated owner notes are shown as entered; ask the owner if unclear.','راجع المهام المتأخرة المفتوحة في التقويم الكامل. تحقق من الطقس والظروف المحلية قبل العمل. تعرض ملاحظات المالك غير المترجمة كما أدخلت؛ اسأل المالك إذا لم تكن واضحة.','পূর্ণ ক্যালেন্ডারে বকেয়া খোলা কাজ দেখুন। কাজের আগে আবহাওয়া ও স্থানীয় পরিস্থিতি নিশ্চিত করুন। মালিকের অনূদিত নয় এমন নোট হুবহু দেখানো হয়েছে; অস্পষ্ট হলে মালিককে জিজ্ঞাসা করুন।')) ?></p>
<?php if(!$rows): ?><p><?= e($w('No tasks in this date range.','لا مهام في نطاق التاريخ هذا.','এই তারিখের মধ্যে কোনো কাজ নেই।')) ?></p><?php endif; ?>
<?php foreach($rows as $r): ?><article class="garden-record"><p><bdi><?= e($r['due_date']) ?></bdi> · <?= e(garden_text(garden_categories()[$r['category']],$language)) ?> · <?= (int)$r['completed_at']>0?'☑':'☐' ?></p>
<h3><?= e(garden_label($r,'title',$language)) ?></h3><?php if($r['plant_ref']!==''): ?><p><?= e($r['plant_ref']) ?><?php if(isset($plants[$r['plant_ref']])): ?> · <?= e(garden_label($plants[$r['plant_ref']],'name',$language)) ?><?php endif; ?></p><?php endif; ?><?php if($r['notes']): ?><p><?= nl2br(e($r['notes'])) ?></p><?php endif; ?></article><?php endforeach; ?>
<h2><?= e($w('Standing checks','فحوص دائمة','নিয়মিত যাচাই')) ?></h2>
<?php foreach(garden_categories() as $cat=>$label): ?><h3><?= e(garden_text($label,$language)) ?></h3><p><?= e(garden_checks($cat,$language)) ?></p><?php endforeach; ?>
<p class="print-help"><a href="<?= e(url('/garden/tasks')) ?>"><?= e($w('Return to tasks','العودة إلى المهام','কাজের তালিকায় ফিরুন')) ?></a></p>
</div>
<?php page($title,ob_get_clean(),['noindex'=>true,'back'=>'/garden/tasks']);
}
