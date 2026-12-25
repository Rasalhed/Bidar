<section id="applications" aria-labelledby="applications-title">
<h2 id="applications-title"><?= e(L('طلبات الانضمام','Applications')) ?></h2>
<div class="application-list">
<?php foreach (account_applications($u) as $card): ?>
<?php if ($card['path']): ?><a class="application-card" href="<?= e(url($card['path'])) ?>">
<?php else: ?><div class="application-card"><?php endif; ?>
<h3><?= icon($card['icon']) ?><?= e($card['name']) ?></h3>
<?php if ($card['badge']): ?><span class="badge ok"><?= e($card['badge']) ?></span><?php endif; ?>
<span class="muted"><?= e($card['description']) ?></span>
<?php if ($card['path']): ?>
<strong><?= e($card['action']) ?><?= icon('forward') ?></strong>
</a>
<?php else: ?></div><?php endif; ?>
<?php endforeach; ?>
</div>
</section>
