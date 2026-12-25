<section class="stack solo">
<p class="eyebrow"><a href="<?= e(url('/crops')) ?>"><?= e(L('دليلك','Daleeluk')) ?></a></p>
<h1><?= e(L('بروتوكولات الحديقة','Garden protocols')) ?></h1>
<p><?= e(L('إرشادات عملية من بيدار مع روابط المصادر للمراجعة.','Practical guidance from Bidar with links to the original sources.')) ?></p>
<form class="filters" method="get">
<input name="s" type="search" value="<?= e($s) ?>" aria-label="<?= e(t('search')) ?>" placeholder="<?= e(L('مثلاً الري أو التقليم','Try irrigation or pruning')) ?>">
<select name="scope" aria-label="<?= e(L('المصدر','Source')) ?>"><?= opts2([''=>L('كل المصادر','All sources')]+research_collections(),$scope) ?></select>
<select name="crop" aria-label="<?= e(t('f_crop')) ?>"><option value=""><?= e(t('all_crops')) ?></option><?= opts(page_crops(),$crop) ?></select>
<button class="btn small"><?= e(t('search')) ?></button>
</form>
<p class="muted small"><?= e(sprintf(L('%d بروتوكول','%d protocols'),count($items))) ?> · <a class="link" href="<?= e(url('/research')) ?>"><?= e(L('مكتبة الأبحاث','Research library')) ?></a></p>
<?php foreach ($items as $r): ?>
<details class="card" <?= count($items)===1?'open':'' ?> id="<?= e($r['ref']) ?>">
<summary><?= e(($r['crop']?crop_name($r['crop']).' · ':'').pick($r,'title')) ?></summary>
<div class="prose"><?= guidance_html($r,'body') ?></div>
<?= knowledge_source($r) ?>
</details>
<?php endforeach; ?>
<?php if (!$items): ?><p><?= e(t('none_yet')) ?></p><?php endif; ?>
</section>
