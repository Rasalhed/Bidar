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
<div id="planner" hidden data-plan="<?= e(garden_json($plan)) ?>" data-plant-url="<?= e(url('/garden/plant/')) ?>">
<?= view('garden_orientation',compact('plan')) ?>
<div class="gp-head">
<div class="gp-tools" role="group" aria-label="<?= e(L('أدوات المخطط','Plan tools')) ?>">
<button type="button" data-mode="plant" aria-pressed="true"><?= icon('garden') ?><?= e(L('النباتات','Plants')) ?></button>
<button type="button" data-mode="node" aria-pressed="false"><?= icon('drop') ?><?= e(L('معدات الري','Equipment')) ?></button>
<button type="button" data-mode="pipe" aria-pressed="false"><svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 17V5h12"/><circle cx="5" cy="19" r="2.5"/><circle cx="19" cy="5" r="2.5"/></svg><?= e(L('الأنابيب','Pipes')) ?></button>
</div>
<a class="link" href="<?= e(url('/garden/import')) ?>"><?= icon('image') ?> <?= e(L('استيراد مخطط','Import a plan')) ?></a>
</div>
<div class="gp-workspace">
<div class="gp-left">
<div class="gp-board card">
<?php if (!empty($drawing)): ?>
<div id="gp-views" role="group" aria-label="<?= e(L('طريقة عرض الخريطة','Map view')) ?>" hidden>
<button type="button" data-view="plan" aria-pressed="false"><?= e(L('حسب المخطط','Plan layout')) ?></button>
<button type="button" data-view="grid" aria-pressed="true"><?= e(L('شبكة الخانات','Cell grid')) ?></button>
</div>
<?php endif; ?>
<div class="gp-intro"><p id="gp-hint"></p><button type="button" id="gp-fit" class="link" aria-pressed="false"><?= e(L('عرض الكل','Fit map')) ?></button></div>
<?php if (!empty($drawing)): ?>
<button type="button" class="link small" id="gp-outside" hidden><?= e(L('توجد عناصر خارج المخطط. اعرض شبكة الخانات لرؤيتها.', 'Some items are outside the plan. Show them in the cell grid.')) ?></button>
<?php endif; ?>
<div id="gp-scroll" dir="ltr" tabindex="0" role="region" aria-label="<?= e(L('شبكة الحديقة','Farm grid')) ?>">
<div id="gp-lattice">
<div class="gp-columns" aria-hidden="true"><?php foreach(range('A','L') as $c): ?><span><?= $c ?></span><?php endforeach; ?></div>
<div class="gp-rows" aria-hidden="true"><?php foreach(range(1,8) as $n): ?><span><?= $n ?></span><?php endforeach; ?></div>
<div id="gp-field">
<?php if (!empty($drawing)) echo view('grid_drawing',compact('drawing','plan')); ?>
<svg id="gp-lines" viewBox="0 0 1200 800" aria-hidden="true" preserveAspectRatio="none"></svg>
<?php for ($y=1;$y<=8;$y++): for ($x=1;$x<=12;$x++): $cell = chat_cell($x,$y); ?>
<button type="button" class="gp-cell" data-cell="<?= $cell ?>" aria-label="<?= $cell ?>" aria-pressed="false"></button>
<?php endfor; endfor; ?>
</div></div></div>
<?php if (!empty($drawing)): ?>
<button type="button" id="gp-selected"><bdi dir="auto"></bdi><span><?= e(L('تعديل','Edit')) ?> <?= icon('chev') ?></span></button>
<?php endif; ?>
<div class="gp-caption">
<label class="check"><input id="gp-overlay" type="checkbox" checked><?= e(L('شبكة الري','Irrigation overlay')) ?></label>
<span id="gp-total"></span>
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
<aside id="gp-inspector" class="card">
<div class="gp-title"><span id="gp-address" dir="ltr"></span><h2 id="gp-title"></h2></div>
<div id="gp-here"></div>
<p id="gp-status" role="status" aria-live="polite" hidden></p>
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
<section class="card gp-network">
<div class="gp-head"><h2><?= e(L('شبكة الري','Irrigation network')) ?></h2><a class="link" href="<?= e(url('/garden/zones')) ?>"><?= e(L('المناطق وربط الأجهزة','Zones and device pairing')) ?> <?= icon('forward') ?></a></div>
<p class="muted small" id="gp-paired"></p>
<div class="gp-index"><div><h3><?= e(L('المعدات','Equipment')) ?></h3><div id="gp-nodes"></div></div>
<div><h3><?= e(L('خطوط المياه','Water lines')) ?></h3><div id="gp-pipes"></div></div></div>
</section>
<template id="gp-sprout"><?= icon('garden') ?></template>
<template id="gp-pin"><?= icon('pin') ?></template>
</div>
