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
    if (isset(garden_tools()[$tab])) garden_tool_write($uid, $tab);
    $action = post('act');
    $id = (int)post('id');
    if ($action === 'profile') {
        $name = garden_value('name', 120);
        if ($name === '') garden_error(garden_words('Enter a garden name.', 'أدخل اسم الحديقة.'), 'profile');
        $a = [$name, garden_value('location',160), garden_value('elevation',40), garden_value('water_source',120),
            garden_value('soil',2000), garden_value('irrigation',2000), garden_value('visit_schedule',120), now()];
        // Portable update/insert without destructive replacement; primary key prevents duplicates.
        if (one('SELECT user_id FROM garden_profiles WHERE user_id=?', [$uid])) {
            q('UPDATE garden_profiles SET name=?,location=?,elevation=?,water_source=?,soil=?,irrigation=?,visit_schedule=?,updated_at=? WHERE user_id=?', [...$a,$uid]);
        } else {
            q('INSERT INTO garden_profiles (name,location,elevation,water_source,soil,irrigation,visit_schedule,updated_at,user_id) VALUES (?,?,?,?,?,?,?,?,?)', [...$a,$uid]);
        }
        garden_saved('profile');
    }
    if ($action === 'plant') {
        $ref = garden_value('plant_ref',60); $name = garden_value('name_en',120);
        $ar = garden_value('name_ar',120); $bn = garden_value('name_bn',120);
        $qty = filter_var(post('qty','1'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>100000]]);
        $crop = post('crop'); if (!isset(page_crops()[$crop])) $crop = '';
        if ($ref === '' || ($name === '' && $ar === '' && $bn === '') || $qty === false)
            garden_error(garden_words('Provide a plant ID, at least one name, and a valid quantity.', 'أدخل رمز النبات واسماً واحداً على الأقل وعدداً صحيحاً.'), 'plants');
        if (one('SELECT id FROM garden_plants WHERE user_id=? AND plant_ref=? AND id<>?', [$uid,$ref,$id]))
            garden_error(garden_words('This plant ID is already in use.', 'رمز النبات مستخدم بالفعل.'), 'plants');
        $a = [$ref,$name,$ar,$bn,$crop,garden_value('age',40),$qty,garden_value('irrigation_group',120),garden_value('notes',2000)];
        if ($id > 0) {
            if (!one('SELECT id FROM garden_plants WHERE user_id=? AND id=?',[$uid,$id])) garden_error(garden_words('Plant not found.','النبات غير موجود.'), 'plants');
            q('UPDATE garden_plants SET plant_ref=?,name_en=?,name_ar=?,name_bn=?,crop=?,age=?,qty=?,irrigation_group=?,notes=? WHERE user_id=? AND id=?',[...$a,$uid,$id]);
        } else {
            garden_limit('garden_plants',$uid,1000,'plants');
            q('INSERT INTO garden_plants (plant_ref,name_en,name_ar,name_bn,crop,age,qty,irrigation_group,notes,user_id,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',[...$a,$uid,now()]);
        }
        garden_saved('plants');
    }
    if ($action === 'delete_plant') {
        q('DELETE FROM garden_map WHERE user_id=? AND plant_id=?',[$uid,$id]);
        q('DELETE FROM garden_plans WHERE user_id=? AND plant_id=?',[$uid,$id]);
        q('DELETE FROM garden_plants WHERE user_id=? AND id=?',[$uid,$id]);
        garden_saved('plants');
    }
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
    return '';
}
function garden_input(string $label, string $key, array $row, int $max, string $type='text', bool $required=false): void { ?>
<label><?= e($label) ?><input type="<?= e($type) ?>" name="<?= e($key) ?>" value="<?= e($row[$key] ?? '') ?>" maxlength="<?= $max ?>" <?= $required?'required':'' ?>></label>
<?php }
function garden_area(string $label, string $key, array $row): void { ?>
<label><?= e($label) ?><textarea name="<?= e($key) ?>" maxlength="2000" rows="3"><?= e($row[$key] ?? '') ?></textarea></label>
<?php }
function garden_action(string $action, int $id, string $label, bool $delete=false): void { ?>
<form method="post" class="inline" <?= $delete?'data-confirm="'.e(t('confirm_delete')).'"':'' ?>><?= csrf_field() ?><input type="hidden" name="act" value="<?= e($action) ?>"><input type="hidden" name="id" value="<?= $id ?>"><button type="submit" class="link<?= $delete?' danger':'' ?>"><?= e($label) ?></button></form>
<?php }
function garden_nav(string $tab): void
{
    $links=['home'=>garden_words('Overview','نظرة عامة'),'profile'=>garden_words('Profile','بيانات الحديقة'),'plants'=>garden_words('Plants','النباتات'),
        'watering'=>garden_words('Watering','الري'),'pruning'=>garden_words('Pruning','التقليم'),'nutrition'=>garden_words('Nutrition & pests','التغذية والآفات'),'tasks'=>garden_words('Tasks','المهام')] + garden_tools(); ?>
<details class="garden-sections">
<summary><?= icon('garden') ?><strong><?= e($links[$tab]) ?></strong><span><?= e(garden_words('All sections','كل الأقسام')) ?> <?= icon('chev') ?></span></summary>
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
<div class="card"><h2><?= e(garden_text(garden_categories()[$cat])) ?></h2><p><?= e(garden_checks($cat)) ?></p>
<div class="garden-links"><?php foreach ($links[$cat] as [$href,$en,$ar]): ?><a href="<?= e(url($href)) ?>"><?= e(garden_words($en,$ar)) ?> <?= icon('forward') ?></a><?php endforeach; ?></div></div>
<?php }
function garden_overview(int $uid, ?array $profile): void { ?>
<?php if (!$profile): ?><div class="notice"><?= e(garden_words('Start by recording your location, soil, water source and irrigation. Unknown information can be left blank.', 'ابدأ بتسجيل الموقع والتربة ومصدر المياه والري. يمكنك ترك المعلومات غير المعروفة فارغة.')) ?> <a href="<?= e(url('/garden/profile')) ?>"><?= e(garden_words('Set up my garden','إعداد حديقتي')) ?></a></div><?php endif; ?>
<?php garden_hub($uid); ?>
<div class="garden-stats">
<a class="card" href="<?= e(url('/garden/plants')) ?>"><strong><?= (int)val('SELECT COALESCE(SUM(qty),0) FROM garden_plants WHERE user_id=?',[$uid]) ?></strong><span><?= e(garden_words('Plants recorded','النباتات المسجلة')) ?></span></a>
<a class="card" href="<?= e(url('/garden/tasks')) ?>"><strong><?= (int)val('SELECT COUNT(*) FROM garden_tasks WHERE user_id=? AND completed_at=0',[$uid]) ?></strong><span><?= e(garden_words('Open tasks','المهام المفتوحة')) ?></span></a>
<a class="card" href="<?= e(url('/garden/tasks')) ?>"><strong><?= (int)val('SELECT COUNT(*) FROM garden_tasks WHERE user_id=? AND completed_at=0 AND due_date<?',[$uid,date('Y-m-d')]) ?></strong><span><?= e(garden_words('Overdue tasks','المهام المتأخرة')) ?></span></a>
</div>
<div class="garden-pillars"><?php foreach (garden_categories() as $cat=>$names): ?><a class="card" href="<?= e(url(garden_path($cat))) ?>"><?= icon($cat==='watering'?'drop':($cat==='pruning'?'leaf':'flask')) ?><strong><?= e(garden_text($names)) ?></strong><?= icon('forward') ?></a><?php endforeach; ?></div>
<?php garden_task_list($uid,'tasks',true); ?>
<?php }
function garden_profile_form(?array $profile): void
{
    $r=$profile ?? []; ?>
<form class="card form" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="profile"><h2><?= e(garden_words('Garden profile','بيانات الحديقة')) ?></h2>
<?php garden_input(garden_words('Garden name','اسم الحديقة'),'name',$r,120,'text',true);
garden_input(garden_words('Town / general location (not exact address)','الولاية أو الموقع العام (دون عنوان دقيق)'),'location',$r,160);
garden_input(garden_words('Elevation, if known (m)','الارتفاع إن عُرف (م)'),'elevation',$r,40);
garden_input(garden_words('Water source / test status','مصدر المياه وحالة التحليل'),'water_source',$r,120);
garden_area(garden_words('Soil observations / test results and source','ملاحظات التربة ونتائج التحاليل ومصدرها'),'soil',$r);
garden_area(garden_words('Irrigation system, valves, emitter flow and unknowns','نظام الري والصمامات وتدفق النقاط وما لم يُعرف بعد'),'irrigation',$r);
garden_input(garden_words('Gardener visits / preferred days','زيارات عامل الحديقة والأيام المفضلة'),'visit_schedule',$r,120); ?>
<button class="btn" type="submit"><?= e(garden_words('Save profile','حفظ البيانات')) ?></button></form>
<?php }
function garden_plant_view(int $uid): void
{
    $edit=(int)qs('edit'); $r=$edit>0 ? (one('SELECT * FROM garden_plants WHERE user_id=? AND id=?',[$uid,$edit]) ?? []) : [];
    $rows=all('SELECT * FROM garden_plants WHERE user_id=? ORDER BY plant_ref,id',[$uid]); ?>
<form class="card form" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="plant"><input type="hidden" name="id" value="<?= (int)($r['id']??0) ?>"><h2><?= e($r?garden_words('Edit plant or group','تعديل نبات أو مجموعة'):garden_words('Add plant or group','إضافة نبات أو مجموعة')) ?></h2>
<?php garden_input(garden_words('Plant ID / position','رمز النبات أو موقعه'),'plant_ref',$r,60,'text',true);
garden_input('Plant name (English)','name_en',$r,120); garden_input('اسم النبات (العربية)','name_ar',$r,120); garden_input('গাছের নাম (বাংলা)','name_bn',$r,120); ?>
<label><?= e(garden_words('Optional Bidar crop guide','دليل المحصول في بيدار (اختياري)')) ?><select name="crop"><option value=""><?= e(garden_words('Not specified','غير محدد')) ?></option><?php foreach (page_crops() as $k=>$v): ?><option value="<?= e($k) ?>" <?= ($r['crop']??'')===$k?'selected':'' ?>><?= e(crop_name($k)) ?></option><?php endforeach; ?></select></label>
<div class="garden-fields"><?php garden_input(garden_words('Age / planting year','العمر أو سنة الزراعة'),'age',$r,40); ?>
<label><?= e(garden_words('Quantity','العدد')) ?><input type="number" name="qty" value="<?= (int)($r['qty']??1) ?>" min="1" max="100000" required></label></div>
<?php garden_input(garden_words('Plant water needs group','مجموعة الاحتياج المائي'),'irrigation_group',$r,120);
garden_area(garden_words('Notes / variety / condition','ملاحظات أو الصنف أو الحالة'),'notes',$r); ?>
<button class="btn" type="submit"><?= e(garden_words('Save plant','حفظ النبات')) ?></button>
<?php if ($r): ?><a href="<?= e(url('/garden/plants')) ?>"><?= e(garden_words('Cancel edit','إلغاء التعديل')) ?></a><?php endif; ?></form>
<section class="card"><h2><?= e(garden_words('My plant inventory','سجل نباتاتي')) ?></h2>
<?php if (!$rows): ?><p class="muted"><?= e(garden_words('No plants recorded yet.','لم تُسجّل نباتات بعد.')) ?></p><?php endif; ?>
<?php foreach ($rows as $p): ?><article class="garden-record"><h3><?= e($p['plant_ref'].' · '.garden_label($p,'name')) ?> <span class="badge sand">×<?= (int)$p['qty'] ?></span></h3>
<p class="small"><?= e(implode(' · ',array_filter([$p['name_en'],$p['name_ar'],$p['name_bn']],fn($v)=>$v!==''))) ?></p>
<p class="muted small"><?= e(implode(' · ',array_filter([$p['age'],$p['irrigation_group']]))) ?></p>
<?php if ($p['notes']): ?><p><?= e($p['notes']) ?></p><?php endif; ?>
<div class="row garden-actions"><a href="<?= e(url('/garden/plants?edit='.(int)$p['id'])) ?>"><?= e(garden_words('Edit','تعديل')) ?></a>
<?php if ($p['crop']!==''): ?><a href="<?= e(url('/crops/'.$p['crop'])) ?>"><?= e(garden_words('Crop guide','دليل المحصول')) ?></a><?php endif; garden_action('delete_plant',(int)$p['id'],garden_words('Remove','حذف'),true); ?></div></article><?php endforeach; ?></section>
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
    $cat=$r['category']??(isset(garden_categories()[$tab])?$tab:'watering'); ?>
<section class="card"><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="task"><input type="hidden" name="id" value="<?= (int)($r['id']??0) ?>">
<h2><?= e($r?garden_words('Edit task','تعديل المهمة'):garden_words('Add a task for owner approval','إضافة مهمة لاعتماد المالك')) ?></h2>
<p class="muted small"><?= e(garden_words('Choose a planning check or enter an approved task. Suggested checks are not treatment instructions.','اختر فحصاً للتخطيط أو أدخل مهمة معتمدة. الفحوص المقترحة ليست تعليمات علاجية.')) ?></p>
<label><?= e(garden_words('Category','الفئة')) ?><select name="category"><?php foreach (garden_categories() as $k=>$n): ?><option value="<?= e($k) ?>" <?= $cat===$k?'selected':'' ?>><?= e(garden_text($n)) ?></option><?php endforeach; ?></select></label>
<label><?= e(garden_words('Planning check (optional; match category above)','فحص للتخطيط (اختياري؛ اختر الفئة المناسبة أعلاه)')) ?><select name="template_key"><option value=""><?= e(garden_words('Custom task','مهمة مخصصة')) ?></option><?php foreach (garden_templates() as $k=>[$c,$n]): ?><option value="<?= e($k) ?>" <?= ($r['template_key']??'')===$k?'selected':'' ?>><?= e(garden_text(garden_categories()[$c]).' — '.garden_text($n)) ?></option><?php endforeach; ?></select></label>
<?php garden_input('Task title (English / custom)','title',$r,160);garden_input('عنوان المهمة (العربية)','title_ar',$r,160);garden_input('কাজের শিরোনাম (বাংলা)','title_bn',$r,160); ?>
<p class="small muted"><?= e(garden_words('If you select a planning check, its three standard translations replace the custom titles.','عند اختيار فحص للتخطيط، تستبدل ترجماته الثلاث العناوين المخصصة.')) ?></p>
<label><?= e(garden_words('Plant ID / group (optional)','رمز النبات أو المجموعة (اختياري)')) ?><input name="plant_ref" list="garden-refs" maxlength="180" value="<?= e($r['plant_ref']??'') ?>"><datalist id="garden-refs"><?php foreach (all('SELECT plant_ref,name_en,name_ar,name_bn FROM garden_plants WHERE user_id=? ORDER BY plant_ref',[$uid]) as $p): ?><option value="<?= e($p['plant_ref']) ?>"><?= e(garden_label($p,'name')) ?></option><?php endforeach; ?></datalist></label>
<label><?= e(garden_words('Due date','تاريخ الاستحقاق')) ?><input type="date" name="due_date" required value="<?= e($r['due_date']??date('Y-m-d')) ?>"></label>
<?php garden_area(garden_words('Owner-approved instructions / notes (not auto-translated)','تعليمات المالك المعتمدة أو ملاحظات (لا تترجم تلقائياً)'),'notes',$r); ?>
<button class="btn" type="submit"><?= e(garden_words('Save task','حفظ المهمة')) ?></button>
<?php if ($r): ?><a href="<?= e(url(garden_path($tab))) ?>"><?= e(garden_words('Cancel edit','إلغاء التعديل')) ?></a><?php endif; ?>
</form></section>
<?php }
function garden_task_list(int $uid,string $tab,bool $overview=false): void
{
    if (!$overview && in_array($tab,['tasks','watering'],true)) garden_scheduled_runs($uid);
    $args=[$uid];$where='user_id=?';
    if (isset(garden_categories()[$tab])) { $where.=' AND category=?';$args[]=$tab; }
    if ($overview) $where.=' AND completed_at=0';
    $per=$overview?8:50; $total=(int)val("SELECT COUNT(*) FROM garden_tasks WHERE $where",$args);
    $pg=$overview?1:min(page_no(),max(1,(int)ceil($total/$per))); $offset=($pg-1)*$per;
    $rows=all("SELECT * FROM garden_tasks WHERE $where ORDER BY (completed_at>0),due_date,id LIMIT $per OFFSET $offset",$args); ?>
<section class="card"><h2><?= e($overview?garden_words('Upcoming and overdue tasks','المهام القادمة والمتأخرة'):garden_words('Task calendar & history','تقويم المهام والسجل')) ?></h2>
<?php if (!$rows): ?><p class="muted"><?= e(garden_words('No tasks yet. Add planning checks and owner-approved work with dates.','لا توجد مهام بعد. أضف فحوص التخطيط والأعمال المعتمدة مع التواريخ.')) ?></p><?php endif; ?>
<?php foreach ($rows as $r): $done=(int)$r['completed_at']>0; ?>
<article class="garden-record"><div class="row"><span class="badge <?= $done?'ok':'sand' ?>"><?= e($r['due_date']) ?></span><span class="small muted"><?= e(garden_text(garden_categories()[$r['category']])) ?></span></div>
<h3><?= e(garden_label($r,'title')) ?></h3>
<?php if($r['plant_ref']!==''): ?><p class="small"><?= e($r['plant_ref']) ?></p><?php endif; ?>
<?php if($r['notes']): ?><p><?= nl2br(e($r['notes'])) ?></p><?php endif; ?>
<p class="small muted"><?= e($done?garden_words('Completed','مكتملة').' · '.fmt_date((int)$r['completed_at']):($r['due_date']<date('Y-m-d')?garden_words('Overdue','متأخرة'):garden_words('Open','مفتوحة'))) ?></p>
<div class="row garden-actions"><?php garden_action($done?'reopen_task':'complete_task',(int)$r['id'],$done?garden_words('Reopen','إعادة فتح'):garden_words('Mark complete','وضع علامة مكتملة')); ?>
<a href="<?= e(url(garden_path($tab).'?edit='.(int)$r['id'])) ?>"><?= e(garden_words('Edit','تعديل')) ?></a><?php garden_action('delete_task',(int)$r['id'],garden_words('Remove','حذف'),true); ?></div>
</article><?php endforeach; ?>
<?php if(!$overview) echo pager($total,$pg,$per,url(garden_path($tab))); ?>
<?php if ($overview): ?><a href="<?= e(url('/garden/tasks')) ?>"><?= e(garden_words('View full task calendar','عرض تقويم المهام الكامل')) ?></a><?php endif; ?>
</section>
<?php }
function garden_sheet_links(): void { ?>
<section class="card"><h2><?= e(garden_words('Gardener task sheet','ورقة مهام عامل الحديقة')) ?></h2>
<form class="form" method="get" action="<?= e(url('/garden/sheet')) ?>">
<div class="garden-fields"><label><?= e(garden_words('From','من')) ?><input name="from" type="date" required value="<?= e(date('Y-m-d')) ?>"></label>
<label><?= e(garden_words('To','إلى')) ?><input name="to" type="date" required value="<?= e(date('Y-m-d',strtotime('+6 days'))) ?>"></label></div>
<label><?= e(garden_words('Sheet language','لغة الورقة')) ?><select name="language"><option value="en">English</option><option value="ar">العربية</option><option value="bn">বাংলা</option></select></label>
<button class="btn" type="submit"><?= e(garden_words('Open printable task sheet','فتح ورقة مهام قابلة للطباعة')) ?></button></form>
</section>
<?php }
function h_garden(string $tab='home'): void
{
    header('Cache-Control: private, no-store');
    $u=current_user(); $title=garden_words('Manage My Garden','إدارة حديقتي');
    if (!$u && ($tab!=='home' || is_post())) $u=require_login();
    if (!$u) {
        ob_start(); ?>
<div class="stack"><h1><?= e($title) ?></h1><p><?= e(garden_words('Create a private garden inventory and organise plant-specific checks, tasks and records in one place.', 'أنشئ سجلاً خاصاً للحديقة ونظّم الفحوص والمهام والسجلات الخاصة بالنباتات في مكان واحد.')) ?></p>
<div class="garden-pillars"><?php foreach (garden_categories() as $cat=>$n): garden_services($cat); endforeach; ?></div>
<div class="card"><h2><?= e(garden_words('Start your garden plan','ابدأ خطة حديقتك')) ?></h2><p><?= e(garden_words('Save your plants and schedule tasks; print weekly instructions in English, Arabic or Bengali.','سجّل نباتاتك وجدول المهام واطبع التعليمات الأسبوعية بالإنجليزية أو العربية أو البنغالية.')) ?></p><div class="row garden-actions"><a class="btn" href="<?= e(url('/signup')) ?>"><?= e(garden_words('Create account','إنشاء حساب')) ?></a><a class="btn ghost" href="<?= e(url('/garden/profile')) ?>"><?= e(garden_words('Log in','تسجيل الدخول')) ?></a></div></div></div>
<?php page($title,ob_get_clean());return;
    }
    $uid=(int)$u['id']; if(is_post()) garden_write($uid,$tab);
    $profile=one('SELECT * FROM garden_profiles WHERE user_id=?',[$uid]);
    ob_start(); ?>
<div class="stack garden-page"><div class="garden-title"><h1><?= e($title) ?></h1>
<?php if($profile): ?><p class="muted" dir="auto"><?= e(implode(' · ',array_filter([$profile['name'],$profile['location']]))) ?></p><?php endif; ?>
</div>
<?php garden_nav($tab); ?>
<?php if($tab==='home'): garden_overview($uid,$profile);garden_sheet_links();
elseif($tab==='profile'): garden_profile_form($profile);
elseif($tab==='plants'): garden_plant_view($uid);
elseif(isset(garden_tools()[$tab])): garden_tool_view($uid,$tab);
else:
    if(isset(garden_categories()[$tab])) garden_services($tab);
    if($tab==='watering') garden_weather_view($uid);
    garden_task_form($uid,$tab); garden_task_list($uid,$tab); if($tab==='tasks') garden_sheet_links();
endif; ?>
<p class="muted small"><?= e(garden_words('Private planning records. Bidar does not change your irrigation controller, approve treatments or invent missing test results. Review weather, site conditions and expert advice before execution.','سجلات تخطيط خاصة. لا يغير بيدار جهاز التحكم بالري ولا يعتمد العلاجات ولا يخترع نتائج تحاليل مفقودة. راجع الطقس وظروف الموقع ورأي الخبراء قبل التنفيذ.')) ?></p>
</div>
<?php page($title,ob_get_clean(),['noindex'=>true,'head'=>['title'=>garden_words('My garden','إدارة حديقتي')]]);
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
    foreach(all('SELECT plant_ref,name_en,name_ar,name_bn FROM garden_plants WHERE user_id=?',[$uid]) as $p) $plants[$p['plant_ref']]=$p;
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
<?php page($title,ob_get_clean(),['noindex'=>true]);
}
