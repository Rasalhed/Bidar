<?php
$garden = $garden ?? false;
$required = $required ?? false;
$coordinates = $garden && empty($directoryOnly);
$manual = $coordinates && $place['mode']==='manual';
[$lat,$lon] = $manual ? explode(',',$place['grid']) : ['',''];
$w = $place['wilayat'] ?? '';
$town = $place['town'] ?? '';
$estimate = $manual ? null : ($place['elevation_m'] ?? null);
$override = trim((string)($editProfile['elevation'] ?? ''));
$estimateText = $estimate===null ? '' : L('الارتفاع التقديري عن سطح البحر','Estimated elevation above sea level').' · '.$estimate.L(' م',' m');
?>
<div class="location-picker" data-places="<?= e(asset('oman-towns.json').'?v='.filemtime(oman_index_path())) ?>">
<?php if ($coordinates): ?>
<?php if (!empty($mustLocate)): ?>
<p class="hint"><?= e(L('حدّد موقع هذه الحديقة. يكفي اختيار الولاية. الطقس اختياري، وهو مطلوب فقط عند إدخال الإحداثيات يدوياً.',
    'Choose this garden’s location. A wilayat is enough. Weather is optional unless you enter coordinates manually.')) ?></p>
<?php endif; ?>
<label><?= e(L('موقع الحديقة','Garden location')) ?>
<select name="place_mode">
<option value="town"><?= e(L('اختر ولاية أو بلدة','Choose a wilayat or town')) ?></option>
<option value="manual" <?= $manual?'selected':'' ?>><?= e(L('أدخل إحداثيات تقريبية','Enter approximate coordinates')) ?></option>
</select></label>
<?php endif; ?>
<div class="place-towns">
<?= view('wilayat_field',['value'=>$w,'prompt'=>L('اختر الولاية','Select wilayat'),'err'=>$err??[],
    'required'=>!empty($directoryOnly),'optional'=>$garden && !$required && empty($place['saved']) && empty($mustLocate)]) ?>
<div class="place-search">
<label for="place-search"><?= e(L('المدينة أو القرية (اختياري)','City or village (optional)')) ?></label>
<input type="hidden" name="town" value="<?= e($town) ?>">
<input id="place-search" type="search" role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="place-matches"
    value="<?= e($town!==''?$place['name']:'') ?>" placeholder="<?= e(L('ابحث بالعربية أو الإنجليزية','Search in English or Arabic')) ?>"
    maxlength="90" autocomplete="off" dir="auto" disabled>
<div id="place-matches" role="listbox" hidden></div>
<span class="hint" data-place-status role="status"><?= e(L('اترك البلدة فارغة لاستخدام مركز الولاية.', 'Leave blank to use the wilayat centre.')) ?></span>
</div>
</div>
<?php if ($coordinates): ?>
<div class="place-coords">
<label><?= e(L('اسم البلدة أو الموقع (اختياري)','Town or place name (optional)')) ?><input dir="auto" type="text" name="custom" maxlength="80" value="<?= e($manual?($place['custom']??''):'') ?>"></label>
<div class="garden-fields">
<?php garden_numeric('lat',L('خط العرض','Latitude'),16.55,26.55,$lat,false); garden_numeric('lon',L('خط الطول','Longitude'),51.8,60.05,$lon,false); ?>
</div></div>
<?php endif; ?>
<div class="place-height" data-height="<?= e($estimate) ?>" <?= !isset($editProfile) && $estimate===null?'hidden':'' ?>>
<?php if (isset($editProfile)): ?>
<label><?= e(L('الارتفاع عن سطح البحر (م)','Elevation above sea level (m)')) ?>
<input name="elevation" type="text" inputmode="decimal" dir="ltr" maxlength="40" value="<?= e($override) ?>"
    placeholder="<?= e($estimate) ?>" aria-describedby="elevation-hint" autocomplete="off"></label>
<input type="hidden" name="elevation_auto" value="1" disabled>
<?php endif; ?>
<div class="place-height-note">
<span id="elevation-hint" class="hint" role="status"><?= e($estimateText) ?></span>
<?php if (isset($editProfile)): ?><button type="button" class="link small" data-estimate hidden><?= e(L('استخدم التقدير','Use estimate')) ?></button><?php endif; ?>
</div>
</div>
<?php if ($garden): ?>
<label><?= e(L('طبيعة المنطقة','Garden setting')) ?>
<select name="setting"><option value=""><?= e(L('حسب الموقع','Use the location default')) ?></option>
<?php foreach (oman_areas() as $code=>$label): ?><option value="<?= $code ?>" <?= $place['setting']===$code?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
<?php endif; ?>
<?php if ($garden || isset($signup)): ?>
<label class="garden-consent"><input type="checkbox" name="consent" value="1" <?= $required?'required':'' ?> <?= !$required && !empty($place['connected'])?'checked':'' ?>>
<span><?= e(L('أوافق على جلب توقعات الطقس وإرشادات الحديقة لهذا الموقع. يرسل بيدار الإحداثيات المقرّبة إلى منزلتين عشريتين إلى هيئة الأرصاد النرويجية دورياً حتى أفصل الخدمة.',
    'Enable local forecasts and garden advice. Bidar sends coordinates rounded to two decimals to MET Norway periodically until I disconnect.')) ?></span></label>
<?php endif; ?>
<small class="place-credit"><?= e(L('بيانات المواقع','Place data')) ?> · <a href="https://www.geonames.org/">GeoNames</a> (<a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>) · <a href="https://www.ncsi.gov.om/">NCSI Oman</a></small>
</div>
