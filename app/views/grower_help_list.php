<div class="stack solo">
<div class="head"><h1><?= e($title) ?></h1><a class="link" href="<?= e(url('/growers')) ?>"><?= e(grower_title()) ?></a></div>
<?php if (!$rows): ?><p class="card center"><?= e(L('لا توجد طلبات مساعدة فردية بعد.', 'No one-to-one help requests yet.')) ?></p><?php endif; ?>
<div class="list">
<?php foreach ($rows as $r):
    $received = $uid===(int)$r['to_id'];
    $status = $r['reply_id']===null ? L('بانتظار الرد','Awaiting reply') : ($r['reply']==='' ? L('مرفوض','Declined') : L('تم الرد','Answered')); ?>
<a class="qcard" href="<?= e(url('/growers/help/'.$r['id'])) ?>"><div class="grow">
<div class="head"><strong dir="auto"><?= e($received ? $r['asker'] : $r['grower']) ?></strong><span class="badge"><?= e($status) ?></span></div>
<div dir="auto"><?= e(clip($r['body'],100)) ?></div>
<span class="muted small"><?= e($received ? L('وارد','Received') : L('مرسل','Sent')) ?> · <?= e(ago((int)($r['replied_at'] ?? $r['created_at']))) ?></span>
</div><?= icon('chev') ?></a>
<?php endforeach; ?>
</div>
<?= pager($total,$page,20,url('/growers/help')) ?>
</div>
