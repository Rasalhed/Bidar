<section class="card stack solo">
<h1><?= e($label) ?></h1>
<p dir="auto"><strong><?= e($excerpt) ?></strong></p>
<p><?php if ($reply): ?>
<?= e(L('سيُحذف ردك ومرفقاته نهائياً. سيبقى النقاش وبقية الردود.',
    'This permanently deletes your reply and its attachments. The rest of the discussion will stay.')) ?>
<?php elseif ($group): ?>
<?= e(L('سيُحذف منشورك وجميع الردود والمرفقات نهائياً من المجموعة. لا يمكن التراجع عن الحذف.',
    'This permanently deletes your group post, all replies and all attachments. You can’t undo this.')) ?>
<?php else: ?>
<?= e(L('سيُحذف سؤالك وجميع الردود والمرفقات نهائياً. لا يمكن التراجع عن الحذف.',
    'This permanently deletes your question, all replies and all attachments. You can’t undo this.')) ?>
<?php endif; ?></p>
<form class="cta" method="post" action="<?= e(url($action)) ?>">
<?= csrf_field() ?>
<button class="btn danger" type="submit" name="confirm" value="1"><?= icon('trash').e($label) ?></button>
<a class="btn ghost" href="<?= e(url($back)) ?>"><?= e(t('cancel')) ?></a>
</form>
</section>
