<section class="stack solo">
<p class="eyebrow"><a href="<?= e(url('/crops')) ?>"><?= e(L('دليلك','Daleeluk')) ?></a></p>
<h1><?= e(L('بروتوكولات الحديقة','Garden protocols')) ?></h1>
<p><?= e(L('إرشادات عملية من بيدار مع روابط المصادر للمراجعة.','Practical guidance from Bidar with links to the original sources.')) ?></p>
<?php foreach ($items as $r): ?>
<article class="card" id="<?= e($r['ref']) ?>">
<?php if ($r['crop']): ?><p class="eyebrow"><?= e(crop_name($r['crop'])) ?></p><?php endif; ?>
<h2><?= e(pick($r,'title')) ?></h2>
<div class="prose"><?= nl2p(pick($r,'body')) ?></div>
<?= knowledge_source($r) ?>
</article>
<?php endforeach; ?>
<?php if (!$items): ?><p><?= e(t('none_yet')) ?></p><?php endif; ?>
</section>
