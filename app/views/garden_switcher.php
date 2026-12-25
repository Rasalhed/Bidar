<section class="garden-choice" aria-label="<?= e(L('حدائقي','My gardens')) ?>">
<details class="garden-list">
<summary>
<span class="garden-mark"><?= icon('garden') ?></span>
<span class="grow"><bdi><?= e($name) ?></bdi>
<small><?= e($place?:L('حدّد موقع الحديقة','Set garden location')) ?></small></span>
<span class="garden-count"><?= e(L('حدائقي','My gardens')) ?> · <?= count($keys) ?> <?= icon('chev') ?></span>
</summary>
<form method="post" action="<?= e(url('/garden/switch')) ?>">
<?= csrf_field() ?>
<input type="hidden" name="back" value="<?= e($destination) ?>">
<?php foreach ($keys as $id): $p=$profiles[$id]??null; ?>
<button name="garden_id" value="<?= $id>0?0:-$id ?>" <?= $id===$key?'disabled aria-current="true"':'' ?>>
<span><bdi><?= e($p['name']??L('حديقتي','My garden')) ?></bdi><small><?= e($labels[$id]) ?></small></span>
<?= icon($id===$key?'check':'forward') ?></button>
<?php endforeach; ?>
</form>
</details>
<div class="garden-choice-actions">
<?php if ($profile): ?><a class="link" href="<?= e(url('/garden/profile')) ?>"><?= e($place?L('تعديل','Edit'):L('حدّد الموقع','Set location')) ?></a><?php endif; ?>
<a class="btn ghost small" href="<?= e(url('/garden/new')) ?>"><?= icon('plus').e($key>0 && !$profile?L('إعداد الحديقة','Set up garden'):L('إضافة حديقة','Add garden')) ?></a>
</div>
</section>
