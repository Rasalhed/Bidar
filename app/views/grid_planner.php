<?php
declare(strict_types=1);
$types = [
    'source'=>L('مصدر مياه','Water source'), 'tank'=>L('خزان','Tank'), 'pump'=>L('مضخة','Pump'),
    'filter'=>L('مرشح','Filter'), 'valve'=>L('صمام','Valve'), 'junction'=>L('وصلة','Junction'),
    'dripper'=>L('نقّاط','Dripper'), 'sprinkler'=>L('رشاش','Sprinkler'),
    'sensor'=>L('حساس','Sensor'), 'controller'=>L('وحدة تحكم','Controller')
];
$pipes = ['main'=>L('خط رئيسي','Main line'),'branch'=>L('خط فرعي','Branch line'),'drip'=>L('خط تنقيط','Drip line')];
$control = ['manual'=>L('يدوي','Manual'),'timer'=>L('مؤقّت','Timer'),'controller'=>L('وحدة تحكم','Controller'),'sensor'=>L('تحكم بالحساس','Sensor-based')];
$zoneField = static function (bool $plant = false): void { ?>
<label><?= e($plant ? L('صمام الري المركّب (اختياري)','Installed irrigation valve (optional)') : L('منطقة الري','Irrigation zone')) ?><select name="zone_id"><option value="0"><?= e(L('غير مرتبطة','Unassigned')) ?></option></select></label>
<?php };
$noteField = static function (): void { ?>
<label><?= e(L('ملاحظات التصميم','Design notes')) ?><textarea name="notes" dir="auto" rows="2" maxlength="500"></textarea></label>
<?php };
$path = e(url('/garden/layout'));
?>
<div id="planner" hidden data-mode="view" data-plan="<?= e(garden_json($plan)) ?>" data-plant-url="<?= e(url('/garden/plant/')) ?>">
<div class="gp-bar">
<h1><?= e(L('خريطة الحديقة','Garden map')) ?></h1>
<label class="gp-lookup"><?= icon('search') ?><select id="gp-locate" aria-label="<?= e(L('ابحث على الخريطة','Find on map')) ?>"></select></label>
<div class="gp-tools" role="group" aria-label="<?= e(L('أدوات المخطط','Plan tools')) ?>">
<button type="button" data-mode="feature" aria-pressed="true"><?= icon('pin') ?><?= e(L('المعالم','Features')) ?></button>
<button type="button" data-mode="plant" aria-pressed="false"><?= icon('garden') ?><?= e(L('النباتات','Plants')) ?></button>
<button type="button" data-mode="node" aria-pressed="false"><?= icon('drop') ?><?= e(L('معدات الري','Equipment')) ?></button>
<button type="button" data-mode="pipe" aria-pressed="false"><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 17V5h12"/><circle cx="5" cy="19" r="2.5"/><circle cx="19" cy="5" r="2.5"/></svg><?= e(L('الأنابيب','Pipes')) ?></button>
</div>
<div id="gp-zoom" dir="ltr">
<button type="button" id="gp-less" aria-label="<?= e(L('تصغير','Zoom out')) ?>">−</button>
<button type="button" id="gp-fit"><?= e(L('عرض الكل','Fit')) ?></button>
<button type="button" id="gp-plus" aria-label="<?= e(L('تكبير','Zoom in')) ?>">+</button>
</div>
<button type="button" id="gp-expand" aria-haspopup="dialog" aria-controls="gp-wide">
<svg class="i" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
<path d="M4 9V4h5m6 0h5v5M4 15v5h5m6 0h5v-5"/><path d="M4 9h5V4m6 0v5h5M4 15h5v5m6 0v-5h5"/></svg>
<span><?= e(L('تكبير العرض','Expand')) ?></span></button>
<button type="button" class="btn small" id="gp-edit" aria-pressed="false" aria-controls="gp-inspector gp-basic">
<svg class="i" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round">
<path d="m4 15 12-12 5 5-12 12-6 1zM13 6l5 5"/></svg><?= icon('check') ?><span><?= e(L('تعديل','Edit')) ?></span></button>
</div>
<?php if (isset($uid)): ?>
<details id="gp-basic" class="card" hidden>
<summary><?= icon('pin') ?> <?= e(L('اسم الحديقة وموقعها وارتفاعها','Garden name, location and elevation')) ?> <?= icon('chev') ?></summary>
<form id="gp-profile" class="form" method="post" action="<?= $path ?>">
<?php garden_hidden('profile');
garden_input(L('اسم الحديقة','Garden name'),'name',$profile,120,'text',true);
echo garden_location_fields($uid,false,true);
garden_input(L('الارتفاع إن عُرف (م)','Elevation, if known (m)'),'elevation',$profile,40);
garden_button('Save garden details','حفظ بيانات الحديقة'); ?>
</form>
</details>
<?php endif; ?>
<p id="gp-status" role="status" aria-live="polite" hidden></p>
<div class="gp-workspace">
<div class="gp-left">
<div class="gp-board card">
<div id="gp-quick" role="group" aria-label="<?= e(L('رسم معلم','Draw a feature')) ?>">
<?php foreach (['path'=>L('ممر','Path'),'bed'=>L('حوض','Bed'),'wall'=>L('جدار','Wall'),'gate'=>L('بوابة','Gate'),'tank'=>L('خزان','Tank')] as $kind=>$title): ?>
<button type="button" data-kind="<?= $kind ?>" aria-pressed="false"><i aria-hidden="true"></i><?= e($title) ?></button>
<?php endforeach; ?>
<button type="button" id="gp-more"><?= icon('plus') ?><?= e(L('المزيد','More')) ?></button>
</div>
<div class="gp-intro"><p id="gp-hint"></p></div>
<div class="gp-frame">
<div id="gp-scroll" dir="ltr" role="region" aria-label="<?= e(L('مخطط الحديقة','Garden plan')) ?>">
<svg xmlns="http://www.w3.org/2000/svg" id="scene-board" aria-label="<?= e(L('خريطة الحديقة. استخدم مفتاح الجدولة ثم الإدخال لعرض التفاصيل.', 'Garden map. Use Tab and Enter to inspect items.')) ?>" viewBox="0 0 1200 900" tabindex="0" role="group"
  data-edit-label="<?= e(L('خريطة قابلة للتعديل. استخدم الأسهم ثم مفتاح الإدخال لتحديد نقطة.', 'Editable map. Use arrows and Enter to place a point.')) ?>"></svg>
</div>
<div id="gp-info" aria-live="polite" hidden></div>
</div>
<div class="gp-caption">
<label class="check gp-snapping"><input id="gp-snap" type="checkbox"><?= e(L('محاذاة للشبكة','Snap to grid')) ?></label>
<label class="check"><input id="gp-overlay" type="checkbox" checked><?= e(L('شبكة الري','Irrigation overlay')) ?></label>
<span id="gp-total"></span>
</div>
<div class="gp-jump">
<button type="button" id="gp-selected" class="link"><bdi dir="auto"></bdi> <?= icon('chev') ?></button>
<button type="button" id="gp-save" class="btn small" hidden><?= e(L('حفظ','Save')) ?></button>
</div>
<div class="gp-route" hidden>
<div class="gp-key"><?php foreach ($pipes as $k=>$v): ?><span><i class="<?= $k ?>"></i><?= e($v) ?></span><?php endforeach; ?></div>
<div class="gp-drawing" hidden>
<bdi id="gp-points" dir="ltr"></bdi>
<div class="cta"><button id="gp-undo" type="button" class="link"><?= e(L('تراجع','Undo point')) ?></button>
<button id="gp-clear" type="button" class="link"><?= e(L('إعادة الرسم','Redraw')) ?></button></div>
</div></div>
</div>
<div id="gp-near" class="gp-near"></div>
</div>
<aside id="gp-inspector" class="card" hidden>
<div class="gp-title"><span id="gp-address" dir="ltr"></span><h2 id="gp-title"></h2></div>
<label id="gp-finder" hidden><?= e(L('النباتات على المخطط','Plants on the map')) ?><select id="gp-find"></select></label>
<div id="gp-here"></div>
<button type="button" class="link small" id="gp-discard" hidden><?= e(L('تجاهل التعديل','Discard change')) ?></button>
<?= view('scene_tools') ?>
<form method="post" action="<?= $path ?>" class="form" id="gp-plant">
<?php garden_hidden('grid_plant',['from_cell'=>'','cell'=>'']); ?>
<label id="gp-choice"><?= e(L('اختيار النبتة','Choose a plant')) ?><select name="plant_id"></select></label>
<label><?= e(L('النوع أو الصنف','Plant type or variety')) ?><input name="name" dir="auto" maxlength="120" placeholder="<?= e(L('مثلاً رمان جبلي','e.g. Mountain pomegranate')) ?>"></label>
<label><?= e(L('المحصول (اختياري)','Crop (optional)')) ?><select name="crop"><option value=""><?= e(L('حسب اسم النبتة','Use plant name')) ?></option>
<?php foreach (crops() as $slug=>$names): ?><option value="<?= e($slug) ?>"><?= e(crop_name($slug)) ?></option><?php endforeach; ?></select></label>
<div class="gp-pair">
<label><?= e(L('العمر','Plant age')) ?><input name="age" dir="auto" maxlength="40" placeholder="<?= e(L('مثلاً ٦ أشهر','e.g. 6 months')) ?>"></label>
<label><?= e(L('رمز النبتة','Plant ID')) ?><input name="plant_ref" dir="auto" maxlength="60" placeholder="<?= e(L('تلقائي','Automatic')) ?>"></label>
</div>
<label><?= e(L('مجموعة الاحتياج المائي','Plant water needs group')) ?><input name="irrigation_group" dir="auto" maxlength="120" aria-describedby="gp-needs-hint">
<span class="hint" id="gp-needs-hint"></span></label>
<?php $zoneField(true); ?>
<div class="gp-actions" id="gp-plant-links"><button type="button" class="link" id="gp-move"><?= e(L('نقل النبتة','Move plant')) ?></button><a class="link" id="gp-detail"><?= e(L('سجل النبتة','Plant record')) ?></a></div>
<button class="btn" type="submit" id="gp-plant-save"><?= e(L('إضافة النبتة','Add plant')) ?></button>
<button class="link danger gp-remove" type="button" id="gp-unmap"><?= e(L('إزالة من الخريطة فقط','Remove from map only')) ?></button>
</form>
<form method="post" action="<?= $path ?>" class="form" id="gp-node" hidden>
<?php garden_hidden('plan_node',['version'=>0,'id'=>0,'cell'=>'']); ?>
<label><?= e(L('نوع المعدّة','Equipment type')) ?><select name="kind"><?= opts2($types,'source') ?></select></label>
<label><?= e(L('الاسم','Name')) ?><input name="name" maxlength="80" dir="auto" required></label>
<label><?= e(L('الطراز أو النوع','Model or specification')) ?><input name="model" maxlength="100" dir="auto"></label>
<div class="gp-pair">
<label><?= e(L('التدفق (لتر/ساعة)','Flow (L/h)')) ?><input type="number" min="0" step="any" inputmode="decimal" name="flow"></label>
<label><?= e(L('الضغط (بار)','Pressure (bar)')) ?><input type="number" min="0" step="any" inputmode="decimal" name="pressure"></label>
<label><?= e(L('القدرة (كيلوواط)','Power (kW)')) ?><input type="number" min="0" step="any" inputmode="decimal" name="power"></label>
</div>
<?php $zoneField(); ?>
<label><?= e(L('نظام التحكم','Automation')) ?><select name="automation"><?= opts2($control,'manual') ?></select></label>
<label><?= e(L('برنامج الجهاز أو شروط التشغيل','Device schedule or trigger')) ?><input name="schedule" maxlength="160" dir="auto" placeholder="<?= e(L('مثلاً السبت والخميس عند الفجر','e.g. Mon & Thu at sunrise')) ?>"></label>
<?php $noteField(); ?>
<p class="hint"><?= e(L('هذه بيانات للمخطط فقط. لا تؤدي إلى تشغيل المضخة أو فتح الصمامات.','These settings describe the installation. Saving them cannot start a pump or open a valve.')) ?></p>
<button type="button" class="link" id="gp-move-node"><?= e(L('نقل المعدّة','Move equipment')) ?></button>
<button class="btn" type="submit"><?= e(L('حفظ المعدّة','Save equipment')) ?></button>
<button class="link danger gp-remove" type="button" id="gp-remove-node"><?= e(L('حذف المعدّة','Delete equipment')) ?></button>
</form>
<form method="post" action="<?= $path ?>" class="form" id="gp-pipe" hidden>
<?php garden_hidden('plan_pipe',['version'=>0,'id'=>0,'cells'=>'']); ?>
<label><?= e(L('نوع الخط','Pipe type')) ?><select name="kind"><?= opts2($pipes,'main') ?></select></label>
<label><?= e(L('اسم الخط','Line name')) ?><input name="name" dir="auto" maxlength="80"></label>
<div class="gp-pair"><label><?= e(L('القطر (مم)','Diameter (mm)')) ?><input type="number" min="0" step="any" inputmode="decimal" name="diameter"></label>
<label><?= e(L('الطول (م)','Length (m)')) ?><input type="number" min="0" step="any" inputmode="decimal" name="length"></label></div>
<?php $zoneField(); $noteField(); ?>
<p class="hint"><?= e(L('ارسم المسار على الشبكة. أدخل الطول المقاس إن عُرف، فالرسم تقريبي.', 'Plot the route on the grid. Enter the measured length if known. The drawing is schematic.')) ?></p>
<button class="btn" type="submit"><?= e(L('حفظ الأنبوب','Save pipe')) ?></button>
<button class="link" type="button" id="gp-new-pipe"><?= icon('plus') ?><?= e(L('رسم خط جديد','Draw another pipe')) ?></button>
<button class="link danger gp-remove" type="button" id="gp-remove-pipe"><?= e(L('حذف الأنبوب','Delete pipe')) ?></button>
</form>
</aside>
</div>
<div class="gp-head gp-links">
<?= view('garden_orientation',compact('plan')) ?>
<a class="link" href="<?= e(url('/garden/import')) ?>"><?= icon('image') ?> <?= e(L('استيراد مخطط','Import a plan')) ?></a>
</div>
<section class="card gp-network">
<div class="gp-head"><h2><?= e(L('شبكة الري','Irrigation network')) ?></h2><a class="link" href="<?= e(url('/garden/zones')) ?>"><?= e(L('المناطق وربط الأجهزة','Zones and device pairing')) ?> <?= icon('forward') ?></a></div>
<p class="muted small" id="gp-paired"></p>
<div class="gp-index"><div><h3><?= e(L('المعدات','Equipment')) ?></h3><div id="gp-nodes"></div></div>
<div><h3><?= e(L('خطوط المياه','Water lines')) ?></h3><div id="gp-pipes"></div></div></div>
</section>
</div>
<dialog id="gp-wide" aria-label="<?= e(L('خريطة الحديقة','Garden map')) ?>"></dialog>
