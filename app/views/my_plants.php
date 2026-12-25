<?php /** My plants: the list first, tools for larger gardens underneath. */ ?>
<div class="stack garden-page">
<div class="pagehead"><h1><?= e(L('نباتاتي', 'My plants')) ?></h1><a class="btn" href="<?= e(url('/garden/plants?add=1')) ?>"><?= icon('plus') ?><?= e(L('أضف نبتة', 'Add a plant')) ?></a></div>
<?= garden_local_card($uid) ?>
<?= view('chat_link') ?>
<div class="stack duo">
<a class="chat-link" href="<?= e(url('/garden/layout')) ?>"><span class="chat-symbol"><?= icon('pin') ?></span>
<span class="grow"><b><?= e(L('تصميم مخطط المزرعة','Farm Plan Design')) ?></b><span><?= e(L('حدّد مواقع النباتات وارسم شبكة الري.', 'Place plants and draw your irrigation network.')) ?></span></span><?= icon('forward') ?></a>
<?= view('farm_link') ?>
</div>
<div class="head"><span class="badge"><b><?= (int)$total ?></b> <?= e(garden_words('Plants recorded', 'النباتات المسجلة')) ?></span>
<a class="btn ghost small" href="<?= e(url('/garden/harvest')) ?>"><?= icon('palm') ?><?= e(harvest_title()) ?></a></div>
<?php foreach ($merges as $c): $same = array_values(array_filter($plants, fn($p) => $p['crop'] === $c['crop'])); ?>
<form class="card form" method="post"><?= csrf_field() ?><input type="hidden" name="act" value="merge"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
<fieldset><legend><?= e(sprintf(L('هل «%s» في تقويم العناية هي نفسها المسجّلة هنا؟', 'Is “%s” in your Care calendar the same as the one listed here?'), crop_name($c['crop']))) ?></legend>
<p class="muted small"><?= e(implode(' · ', array_filter([plants_text((int)$c['qty']), ages()[$c['age']] ?? '', irrigations()[$c['irrigation']][0] ?? '', waters()[$c['water']] ?? '']))) ?></p>
<?php foreach ($same as $p): ?><label class="check"><input type="radio" name="into" value="<?= (int)$p['id'] ?>" required><span dir="auto"><?= e(sprintf(L('نعم، هي نفسها: %s', 'Yes, the same: %s'), $p['plant_ref'] . ' · ' . plant_name($p) . ' · ' . plants_text((int)$p['qty']))) ?></span></label><?php endforeach; ?>
<label class="check"><input type="radio" name="into" value="new" required><span><?= e(L('لا، هذه زراعة أخرى', 'No, this is a separate planting')) ?></span></label></fieldset>
<button class="btn small" type="submit"><?= e(t('save')) ?></button></form>
<?php endforeach; ?>
<?php if (!$plants): ?><?= empty_state(L('أضف نبتتك الأولى لتظهر مهامها كل شهر ويُحفظ تاريخها.', 'Add your first plant to see its monthly tasks and keep its history.'), '/garden/plants?add=1', L('أضف نبتة', 'Add a plant'), 'garden-rows') ?>
<?php else: ?><div class="plantgrid"><?= plant_cards($plants) ?></div><?php endif; ?>
<div class="duo">
<section class="group"><h2><?= e(L('العناية', 'Care')) ?></h2><div class="lc">
<a href="<?= e(url('/garden/tasks')) ?>"><?= icon('calendar') ?><span class="grow"><b><?= e(L('كل المهام', 'All tasks')) ?></b><span class="sub"><?= e(sprintf(L('%d مفتوحة · %d متأخرة', '%d open · %d overdue'), $open, $overdue)) ?></span></span><span class="end"><?= icon('chev') ?></span></a>
<a href="<?= e(url('/care')) ?>"><?= icon('palm') ?><span class="grow"><b><?= e(L('تقويم العناية', 'Care calendar')) ?></b><span class="sub"><?= e(L('ما يحتاجه كل محصول شهراً بشهر', 'What each crop needs, month by month')) ?></span></span><span class="end"><?= icon('chev') ?></span></a>
<a href="<?= e(url('/soil')) ?>"><?= icon('flask') ?><span class="grow"><b><?= e(L('اشرح لي تحليل التربة', 'Explain my soil test')) ?></b><span class="sub"><?= e(L('ملوحة وحموضة وعناصر بكلمات بسيطة', 'Salinity, pH and nutrients in plain words')) ?></span></span><span class="end"><?= icon('chev') ?></span></a>
</div></section>
<details class="card"<?= $changes ? ' open' : '' ?>><summary><?= icon('garden') ?>&nbsp;<?= e(L('أدوات الحديقة والمزرعة', 'Garden and farm tools')) ?></summary>
<p class="muted small"><?= e(L('للحدائق الأكبر: الطقس والتحاليل والخريطة ومناطق الري.', 'For larger gardens: weather, lab results, map and irrigation zones.')) ?></p>
<ul class="rows"><?php foreach (['profile' => L('بيانات الحديقة', 'Garden profile'), 'plants' => L('سجل النباتات الكامل', 'Full plant inventory'), 'watering' => L('سجل الري والأمطار', 'Watering and rain records'), 'pruning' => L('التقليم', 'Pruning'), 'nutrition' => L('التغذية والوقاية من الآفات', 'Nutrition and pests')] + garden_tools() as $k => $label): ?>
<li><a class="link" href="<?= e(url('/garden/' . $k)) ?>"><?= e($label) ?></a><?php if ($k === 'forecast' && $changes): ?><span class="badge warn"><?= e(sprintf(L('%d تغيير للمراجعة', '%d change to review'), $changes)) ?></span><?php endif; ?></li><?php endforeach; ?></ul></details>
</div>
<p class="muted small"><?= e(garden_words('Private to you. Bidar never opens a valve or approves a treatment by itself.', 'سجلاتك خاصة بك. لا يفتح بيدار أي صمام ولا يعتمد أي علاج من تلقاء نفسه.')) ?></p>
<?php if ($plants || $profile || $open || $merges) echo garden_delete_link(); ?>
</div>
