<?php /** Daleeluk: the knowledge section. */ ?>
<div class="stack">

<div class="pagehead"><h1><?= e(L('دليلك', 'Daleeluk')) ?></h1><p><?= e(L('اختر محصولك لترى ما عليك فعله هذا الشهر وما تنتبه له.', 'Choose your crop to see what to do this month and what to watch for.')) ?></p></div>
<nav class="pills"><a href="<?= e(url('/expert-advice')) ?>"><?= icon('chat').e(L('استشارة الخبراء','Expert Advice')) ?></a>
<a href="<?= e(url('/research')) ?>"><?= icon('book').e(L('مكتبة الأبحاث','Research library')) ?></a>
<a href="<?= e(url('/research?crop=date')) ?>"><?= e(L('النخيل والتمور','Date palms')) ?></a>
<a href="<?= e(url('/research?view=papers&scope=squ')) ?>"><?= e(L('جامعة السلطان قابوس','SQU papers')) ?></a>
<a href="<?= e(url('/research?scope=uae')) ?>"><?= e(L('دراسات الإمارات','UAE studies')) ?></a>
<a href="<?= e(url('/protocols?scope=fao')) ?>"><?= e(L('أدلة الفاو','FAO guides')) ?></a>
<a href="<?= e(url('/protocols')) ?>"><?= e(L('بروتوكولات الحديقة','Garden protocols')) ?></a>
<a href="<?= e(url('/library')) ?>"><?= e(L('الأمراض والآفات','Diseases & pests')) ?></a></nav>
<div class="croppick"><?php foreach (array_keys(page_crops()) as $k): ?><a class="tilelink" href="<?= e(url('/crops/' . $k)) ?>"><span class="tile"><?= botanical($k) ?><?= e(crop_name($k)) ?></span></a><?php endforeach; ?><?= crop_more() ?></div>
<div class="lc"><?php foreach ([['/library', 'leaf', L('مكتبة الأمراض والآفات', 'Disease & pest library'), L('تعرّف على المشكلة من علاماتها', 'Recognise a problem by its signs')], ['/care', 'calendar', L('تقويم العناية', 'Care calendar'), L('ما يحتاجه كل محصول شهراً بشهر', 'What each crop needs, month by month')], ['/soil', 'flask', L('اشرح لي تحليل التربة', 'Explain my soil test'), L('ملوحة وحموضة بكلمات بسيطة', 'Salinity and pH in plain words')], ['/guides', 'book', L('مقالات إرشادية', 'Guide articles'), L('نصائح عملية للزراعة والعناية بالنباتات', 'Practical advice on growing and caring for plants')], ['/alerts', 'megaphone', L('التنبيهات', 'Alerts'), L('الطقس والتنبيهات الرسمية', 'Weather and official alerts')]] as [$href, $ic, $a, $b]): ?>
<a href="<?= e(url($href)) ?>"><span class="ico"><?= icon($ic) ?></span><span class="grow"><b><?= e($a) ?></b><span class="sub"><?= e($b) ?></span></span><span class="end"><?= icon('chev') ?></span></a><?php endforeach; ?></div>
</div>
