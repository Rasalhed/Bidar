<div class="stack solo">
<div class="head"><h1><?= e($title) ?></h1><a class="link" href="<?= e(url('/growers/help')) ?>"><?= e(L('طلباتي','My requests')) ?></a></div>
<p class="notice"><?= e(grower_help_notice()) ?></p>
<article class="card"><div class="head"><strong dir="auto"><?= e($row['asker']) ?></strong><span class="muted small"><?= e(ago((int)$row['created_at'])) ?></span></div>
<p dir="auto"><?= nl2br(e($row['body'])) ?></p></article>
<article class="card"><div class="head"><strong dir="auto"><?= e($row['grower']) ?></strong>
<?php if ($row['replied_at']): ?><span class="muted small"><?= e(ago((int)$row['replied_at'])) ?></span><?php endif; ?></div>
<?php if ($row['reply_id']!==null): ?>
<?php if ($row['reply']===''): ?><p><?= e(L('اعتذر المزارع عن المساعدة.', 'The grower declined this request.')) ?></p>
<?php else: ?><p dir="auto"><?= nl2br(e($row['reply'])) ?></p><?php endif; ?>
<?php elseif (!$active): ?><p><?= e(L('لم يعد الرد متاحاً لهذا الطلب.', 'This request is no longer open for a reply.')) ?></p>
<?php elseif ($uid===(int)$row['to_id']): ?>
<?= errs($errors) ?>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="reply">
<label><?= e(L('ردّك الخاص','Your private reply')) ?><textarea name="body" dir="auto" rows="5" required maxlength="1000"><?= e(clip(post('body'),1000)) ?></textarea></label>
<button class="btn" type="submit"><?= icon('send') ?><?= e(L('أرسل الرد','Send reply')) ?></button></form>
<form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="decline"><button class="link" type="submit"><?= e(L('اعتذر عن المساعدة','Decline request')) ?></button></form>
<?php else: ?><p class="muted"><?= e(L('بانتظار الرد','Awaiting reply')) ?></p><?php endif; ?>
</article></div>
