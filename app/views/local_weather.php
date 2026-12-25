<?php
$href=e(url('/garden/forecast'));
$full=$size==='full';
$small=$size==='compact';
$observation ??= null;
$summary ??= weather_summary($f);
$showTemperature=!$observation && $summary && $summary['temperature']!==null;
$forecastSource='<a class="wx-provider" dir="ltr" lang="en" href="https://api.met.no/weatherapi/locationforecast/2.0/documentation">MET Norway</a>';
$omanMap=lang()==='ar' ? 'https://met.caa.gov.om/خريطة-الطقس/' : 'https://met.caa.gov.om/en/weather-map/';
$areaCode=$place['area'] ?? '';
$area=oman_areas()[$areaCode] ?? '';
if (!$f && !$observation && empty($place['connected'])): ?>
<a class="weather-invite" href="<?= $href ?>"><?= icon('pin') ?>
<span><b><?= e(L('الطقس وإرشادات الحديقة','Local weather and garden advice')) ?></b>
<small><?= e($place['label'] ? L('اربط التوقعات أو غيّر الموقع','Connect or change location').' · '.$place['label'] : L('اختر موقع حديقتك في عُمان','Choose your garden location in Oman')) ?></small></span>
<?= icon('forward') ?></a>
<?php return; endif;
$tips=weather_advice($f,$areaCode);
$symbol=explode('_',$summary['symbol']??'')[0];
$condition=match(true) {
    str_contains($symbol,'thunder') => L('عواصف رعدية','Thunderstorms'),
    str_contains($symbol,'rain') => L('أمطار','Rain'),
    str_contains($symbol,'snow') => L('ثلوج','Snow'),
    str_contains($symbol,'sleet') => L('أمطار ثلجية','Sleet'),
    $symbol==='fog'=>L('ضباب','Fog'),
    $symbol==='cloudy'=>L('غائم','Cloudy'),
    $symbol==='partlycloudy'=>L('غائم جزئياً','Partly cloudy'),
    $symbol==='fair'=>L('صافٍ غالباً','Mostly clear'),
    $symbol==='clearsky'=>L('صافٍ','Clear'),
    default=>'',
};
?>
<section class="wx-card wx-<?= e($size) ?>">
<div class="wx-head">
<div><div class="wx-kicker"><?= icon('pin') ?><bdi><?= e($place['label']) ?></bdi></div>
<?php if ($area): ?><small><?= e($area) ?></small><?php endif; ?></div>
<?php if ($showTemperature): ?>
<div class="wx-temp">
<span><?= e(L('توقعات الساعة','Hourly forecast')) ?> · <?= $forecastSource ?></span>
<strong dir="ltr"><?= e($summary['temperature']) ?>°C</strong>
<?php if ($condition): ?><span><?= e($condition) ?></span><?php endif; ?>
</div>
<?php endif; ?>
</div>
<?php if ($observation):
    $at=(int)$observation['observed_at'];
    $clock=date('Y-m-d',$at)===date('Y-m-d') ? 'H:i' : 'Y-m-d H:i';
?>
<div class="wx-station">
<div class="wx-reading">
<div>
<span class="wx-label"><?= e(L('قراءة المحطة','Station reading').' · '.L('عُمان','Oman')) ?></span>
<bdi><?= e($observation['name']) ?></bdi>
<time dir="ltr" datetime="<?= e(date('c',$at)) ?>"><?= e(date($clock,$at)) ?> GST</time>
</div>
<strong dir="ltr"><?= e(number_format($observation['temperature'],1,'.','')) ?>°C</strong>
</div>
<?php if ($full): ?>
<div class="wx-source">
<a dir="ltr" lang="en" href="<?= e($observation['url']) ?>">Oman SYNOP · WMO <?= (int)$observation['id'] ?></a>
<span><?= e($observation['distance']<0.1
    ? L('أقل من 0.1 كم من الموقع المحدد','Less than 0.1 km from the selected location')
    : sprintf(L('نحو %s كم من الموقع المحدد','About %s km from the selected location'),number_format($observation['distance'],1,'.',''))) ?></span>
</div>
<?php endif; ?>
</div>
<?php endif; ?>
<?php if ($summary): ?>
<?php if (!$showTemperature && ($condition || $small)): ?>
<div class="wx-hour"><?= $forecastSource ?> · <?= e($condition ? L('توقعات الساعة','Hourly forecast').' · '.$condition : L('توقعات','Forecast')) ?></div>
<?php endif; ?>
<?php if (!$small): ?>
<div class="wx-window"><?php if (!$showTemperature && !$condition): ?><?= $forecastSource ?> · <?php endif; ?><?= e($summary['hours']===24 ? L('التوقعات · 24 ساعة قادمة','Forecast · Next 24 hours') : sprintf(L('الساعات المتاحة · %d من 24','Forecast coverage · %d of 24 hours'),$summary['hours'])) ?></div>
<dl class="wx-stats">
<div><dt><?= e(L('الصغرى والعظمى','Low / high')) ?></dt><dd dir="ltr"><?= e($summary['low'].' / '.$summary['high']) ?> °C</dd></div>
<div><dt><?= e(L('الأمطار','Rain')) ?></dt><dd dir="ltr"><?= e($summary['rain']) ?> mm</dd></div>
<?php if ($summary['wind']!==null): ?><div><dt><?= e(L('أقصى سرعة رياح','Peak wind')) ?></dt><dd dir="ltr"><?= e(round($summary['wind']*3.6)) ?> km/h</dd></div><?php endif; ?>
<?php if ($summary['humidity']!==null): ?><div><dt><?= e(L('الرطوبة المتوقعة لهذه الساعة','Forecast humidity this hour')) ?></dt><dd dir="ltr"><?= e($summary['humidity']) ?>%</dd></div><?php endif; ?>
</dl>
<?php endif; ?>
<?php else: ?>
<p class="wx-missing"><?= e(L('التوقعات الحالية غير متاحة. تحقّق من الحالة محلياً قبل الري.', 'Current forecast unavailable. Check conditions on site before watering.')) ?></p>
<?php endif; ?>
<?php if ($summary || $area): ?>
<div class="wx-tips">
<?php if ($full): ?><h2><?= e(L('ما تفحصه اليوم','What to check today')) ?></h2><?php endif; ?>
<?php foreach (!$summary ? [end($tips)] : ($small ? [$tips[0]] : ($full ? $tips : array_unique([$tips[0],end($tips)]))) as $tip): ?>
<p><?= icon('garden') ?><span><?= e($tip) ?></span></p>
<?php endforeach; ?>
</div>
<?php endif; ?>
<div class="wx-foot">
<?php if ($summary && !empty($f['issued_at'])): ?><small><?= e(L('توقعات','Forecast').' · '.L('صدر في','Issued')) ?> <bdi dir="ltr"><?= e(date('Y-m-d H:i',(int)$f['issued_at'])) ?> GST</bdi></small><?php endif; ?>
<a class="link" href="<?= e($omanMap) ?>" rel="noreferrer"><?= e(L('خريطة توقعات الأرصاد العُمانية','Oman Meteorology forecast map')) ?></a>
<?php if (!$full): ?><a class="link" href="<?= $href ?>"><?= e(L('الطقس والموقع','Weather & location')) ?> <?= icon('forward') ?></a>
<?php else: ?><small><?= e(L('توقعات تقريبية للموقع. قد تختلف الظروف في الحديقة.','Local conditions can vary within the forecast area.')) ?></small><?php endif; ?>
</div>
</section>
