<div class="stack">
<div class="pagehead"><h1><?= e(L('السوق', 'Marketplace')) ?></h1><a class="btn" href="<?= e(url('/sell')) ?>"><?= icon('plus') ?><?= e(L('أضف إعلاناً', 'Add a listing')) ?></a></div>
<form class="sbox market-search" method="get"><?= icon('search') ?><input type="search" name="s" value="<?= e($s) ?>" placeholder="<?= e(L('ابحث في السوق', 'Search the marketplace')) ?>" aria-label="<?= e(L('ابحث في السوق', 'Search the marketplace')) ?>"><?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?><?php if ($sort): ?><input type="hidden" name="sort" value="<?= e($sort) ?>"><?php endif; ?><?= view('wilayat_field',['name'=>'w','value'=>$w,'filter'=>true,'compact'=>true,'autosubmit'=>true]) ?><button type="submit"><?= e(t('search')) ?></button></form>
<nav class="pills" aria-label="<?= e(L('الفئات', 'Categories')) ?>"><a class="<?= $cat === '' ? 'on' : '' ?>" href="<?= e(url('/market?' . $keep(['cat' => '']))) ?>"><?= e(t('all')) ?></a><?php foreach (categories() as $k => $n): ?><a class="<?= $cat === $k ? 'on' : '' ?>" href="<?= e(url('/market?' . $keep(['cat' => $k]))) ?>"><?= e(L($n[0], $n[1])) ?></a><?php endforeach; ?></nav>
<?php
$eventName=L('أسبوع عُمان للمياه','Oman Water Week');
$eventDates=L('٢–٦ مايو ٢٠٢٧','2–6 May 2027');
$eventVenue=L('مركز عُمان للمؤتمرات والمعارض، مسقط، عُمان','Oman Convention and Exhibition Centre, Muscat, Oman');
$sponsored=L('إعلان ممول','Sponsored');
?>
<a class="market-sponsor" href="https://omanwaterweek.com/" target="_blank" rel="sponsored noopener noreferrer"
   aria-label="<?= e(implode(' · ',[$sponsored,$eventName,$eventDates,$eventVenue,L('يفتح في علامة تبويب جديدة','Opens in a new tab')])) ?>">
    <img src="<?= e(asset('img/oman-water-week-2027.png')) ?>" width="2780" height="300" alt="<?= e($eventName.' · '.$eventDates.' · '.$eventVenue) ?>">
    <span class="sponsor-label"><?= e($sponsored) ?> <?= icon('forward') ?></span>
    <span class="sponsor-details"><strong><?= e($eventName) ?></strong><b><?= e($eventDates) ?></b><span><?= e($eventVenue) ?></span></span>
</a>
<div class="split lead-aside"><aside><details class="card" data-wide <?= $sort ? 'open' : '' ?>><summary id="market-sort-label"><?= e(L('الترتيب', 'Sort by')) ?></summary><form method="get" class="form"><input type="hidden" name="cat" value="<?= e($cat) ?>"><input type="hidden" name="s" value="<?= e($s) ?>"><input type="hidden" name="w" value="<?= e($w) ?>">
<select name="sort" aria-labelledby="market-sort-label"><option value=""><?= e(L('الأحدث', 'Newest first')) ?></option><option value="low" <?= $sort === 'low' ? 'selected' : '' ?>><?= e(L('السعر من الأقل', 'Lowest price')) ?></option><option value="high" <?= $sort === 'high' ? 'selected' : '' ?>><?= e(L('السعر من الأعلى', 'Highest price')) ?></option></select>
<button class="btn small" type="submit"><?= e(L('طبّق', 'Apply')) ?></button></form></details></aside>
<div class="stack">
<?php if (!$rows): ?><?= ($s || $cat || $w) ? empty_state(L('لا إعلانات تطابق اختيارك.', 'No listings match your choices.'), '/market', L('أظهر كل الإعلانات', 'Show all listings')) : empty_state(L('اعرض منتجاتك للمشترين في جميع أنحاء عُمان.', 'Reach buyers across Oman.'), '/sell', t('add_listing'), 'market-nursery') ?><?php endif; ?>
<div class="pgrid"><?php foreach ($rows as $r) echo product_card($r); ?></div><?= $pager ?>
<p class="muted small"><?= e(t('market_notice')) ?></p></div></div></div>
