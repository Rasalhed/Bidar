<div class="ea-hub">
<header class="ea-head"><h1><?= e($title) ?></h1>
<?php if ($member): ?><a class="link" href="<?= e(url('/quotes')) ?>"><?= icon('calendar') ?> <?= e(L('حجوزاتي','My bookings')) ?></a><?php endif; ?></header>
<section class="ea-hero">
<div>
<h2><?= e(L('احجز مع خبير','Book an expert')) ?></h2>
<p><?= e(L('ابحث حسب التخصص أو الولاية، واقرأ التقييمات، ثم اتفق مع الخبير على الموعد والسعر.','Find an expert by specialty or wilayat, read their ratings and agree on a time and price.')) ?></p>
<nav aria-label="<?= e(L('الاستشارات','Consultations')) ?>">
<a class="btn" href="<?= e(url('/experts')) ?>"><?= e(L('اختر خبيراً','Choose an expert')) ?> <?= icon('forward') ?></a>
<a href="<?= e(expert_apply_url()) ?>"><?= e(is_expert($member) ? L('ملفي المهني','My expert profile') : L('سجّل كخبير','Join as an expert')) ?></a>
</nav>
</div>
<img src="<?= e(asset('img/orchard-960.webp')) ?>" alt="" fetchpriority="high">
</section>
<section class="ea-read" data-reading>
<div class="ea-head"><h2><?= e(L('الأدلة والمراجع','Guides & resources')) ?></h2>
<form class="sbox" role="search" action="<?= e(url('/search')) ?>"><?= icon('search') ?>
<input type="search" name="s" autocomplete="off" maxlength="80" aria-label="<?= e(L('ابحث في الأدلة والمراجع','Search guides and resources')) ?>" placeholder="<?= e(L('ابحث عن محصول أو آفة أو موضوع','Find a crop, pest or topic')) ?>"></form></div>
<nav class="ea-shortcuts" aria-label="<?= e(L('المكتبات','Browse collections')) ?>">
<?php foreach (['/guides'=>L('كل المقالات','All articles'),'/crops'=>L('المحاصيل','Crops'),'/library'=>L('مكتبة الآفات','Pest library'),'/research'=>L('الأبحاث','Research'),'/protocols'=>L('الإرشادات','Protocols'),'/questions'=>L('أسئلة المجتمع','Community Q&A')] as $path=>$name): ?>
<a href="<?= e(url($path)) ?>"><?= e($name) ?></a>
<?php endforeach; ?>
</nav>
<div class="ea-shelves">
<?php foreach ($groups as $key=>$group): ?>
<details data-shelf>
<summary><?= icon($key==='crops'?'leaf':($key==='care-tools'?'calendar':'book')) ?><span><?= e($group['title']) ?></span><small><?= count($group['items']) ?></small></summary>
<ul>
<?php foreach ($group['items'] as [$href,$label,$keywords]): ?>
<li data-keywords="<?= e($keywords) ?>"><a href="<?= e(url($href)) ?>"><bdi><?= e($label) ?></bdi><?= icon('chev') ?></a></li>
<?php endforeach; ?>
</ul>
</details>
<?php endforeach; ?>
</div>
<p class="ea-none" role="status" hidden><?= e(L('لم نجد عنواناً مطابقاً.','No matching titles.')) ?> <a class="link" href="<?= e(url('/search')) ?>"><?= e(L('ابحث في كل بيدار','Search all of Bidar')) ?></a></p>
</section>
<?php if ($experts): ?>
<section>
<div class="ea-head"><h2><?= e(L('تعرّف على الخبراء','Meet the experts')) ?></h2><a class="link" href="<?= e(url('/experts')) ?>"><?= e(L('كل الخبراء','All experts')) ?> <?= icon('forward') ?></a></div>
<div class="xb-grid"><?php foreach ($experts as $expert) echo expert_card($expert); ?></div>
</section>
<?php endif; ?>
</div>
