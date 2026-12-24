<?php
declare(strict_types=1);
$shapes = [
    'line'=>[L('خطوط','Lines'),[
        'path'=>L('ممر','Path'), 'wall'=>L('جدار','Wall'),
        'fence'=>L('سياج','Fence'), 'pipe'=>L('أنبوب','Pipe'),
    ]],
    'area'=>[L('مساحات','Areas'),[
        'bed'=>L('حوض زراعة','Planting bed'), 'seasonal'=>L('حوض موسمي','Seasonal bed'),
        'building'=>L('مبنى','Building'), 'terrace'=>L('مصطبة','Terrace'), 'pond'=>L('بركة','Pond'),
    ]],
    'point'=>[L('معالم','Landmarks'),[
        'gate'=>L('بوابة','Gate'), 'steps'=>L('درج','Steps'), 'marker'=>L('علامة','Marker'),
        'tank'=>L('خزان','Tank'), 'source'=>L('مصدر مياه','Water source'), 'pump'=>L('مضخة','Pump'),
        'valve'=>L('صمام','Valve'), 'filter'=>L('مرشّح','Filter'), 'controller'=>L('وحدة تحكّم','Controller'),
        'sensor'=>L('حسّاس','Sensor'), 'junction'=>L('وصلة','Junction'),
        'dripper'=>L('نقّاط','Dripper'), 'sprinkler'=>L('رشّاش','Sprinkler'),
    ]],
];
?>
<form id="scene-tools" class="form" method="post" action="<?= e(url('/garden/layout')) ?>" hidden>
<?php garden_hidden('scene_save',['scene_version'=>'','id'=>'','points'=>'']); ?>
<div class="st-source">
<label class="field"><?= e(L('معالم المخطط','Plan features')) ?>
<select id="st-pick"></select></label>
<button type="button" id="st-new" class="gp-chip"><?= icon('plus') ?><?= e(L('جديد','New')) ?></button>
</div>
<div id="st-editor">
<label class="field"><?= e(L('نوع المعلم','Feature type')) ?>
<select name="kind"><?php foreach ($shapes as $shape=>[$title,$types]): ?>
<optgroup label="<?= e($title) ?>" data-shape="<?= $shape ?>">
<?php foreach ($types as $type=>$label): ?><option value="<?= e($type) ?>"><?= e($label) ?></option><?php endforeach; ?>
</optgroup>
<?php endforeach; ?></select></label>
<label class="field"><?= e(L('الاسم','Name')) ?><input name="name" maxlength="120" required dir="auto"></label>
<div class="st-draw">
<div id="st-shape" class="st-row" role="group" aria-label="<?= e(L('رسم المساحة','Draw area')) ?>">
<button type="button" id="st-rect"><?= e(L('مستطيل','Rectangle')) ?></button>
<button type="button" id="st-poly"><?= e(L('شكل حر','Polygon')) ?></button>
</div>
<p id="st-guide" class="small" aria-live="polite"></p>
<div class="st-row">
<button type="button" id="st-undo"><?= e(L('تراجع','Undo')) ?></button>
<button type="button" id="st-redraw"><?= e(L('إعادة الرسم','Redraw')) ?></button>
<button type="button" id="st-extend"><?= e(L('تم','Finish')) ?></button>
</div>
<label id="st-weight"><?= e(L('سُمك الخط على المخطط','Line weight on map')) ?>
<input type="range" name="width" min="1" max="120" step="any" dir="ltr">
</label>
<details id="st-points">
<summary><?= e(L('تعديل النقاط','Edit points')) ?> <bdi id="st-count"></bdi></summary>
<label class="field"><?= e(L('النقطة','Point')) ?><select id="st-point"></select></label>
<div class="gp-pair" dir="ltr">
<label>X (0–1200)<input id="st-x" type="number" step="any" min="0" max="1200" inputmode="decimal"></label>
<label>Y (0–900)<input id="st-y" type="number" step="any" min="0" max="900" inputmode="decimal"></label>
</div>
<div class="st-row">
<button type="button" id="st-apply"><?= e(L('تطبيق','Apply')) ?></button>
<button type="button" id="st-drop"><?= e(L('حذف النقطة','Remove point')) ?></button>
</div>
</details>
</div>
<details id="st-details">
<summary><?= e(L('القياسات والملاحظات','Measurements and notes')) ?></summary>
<div class="gp-pair">
<label><?= e(L('الطول (م)','Length (m)')) ?><input name="length_m" type="number" min="0.000001" max="1000000" step="any" inputmode="decimal"></label>
<label><?= e(L('العرض (م)','Width (m)')) ?><input name="width_m" type="number" min="0.000001" max="1000000" step="any" inputmode="decimal"></label>
</div>
<label class="field"><?= e(L('المنسوب (م)','Level (m)')) ?><input name="level_m" type="number" min="-12000" max="12000" step="any" dir="ltr"></label>
<label class="field"><?= e(L('ملاحظات','Notes')) ?><textarea name="notes" maxlength="2000" rows="3" dir="auto"></textarea></label>
</details>
<button type="submit" class="btn" id="st-save"><?= e(L('حفظ المعلم','Save feature')) ?></button>
</div>
<div class="gp-actions">
<button type="button" class="link" id="st-restore"><?= e(L('استعادة الأصل','Restore original')) ?></button>
<button type="button" class="link danger" id="st-remove"><?= e(L('حذف المعلم','Remove feature')) ?></button>
</div>
</form>
