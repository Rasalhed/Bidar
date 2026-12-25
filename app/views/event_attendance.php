<div class="stack solo">
<h1><?= e($title) ?></h1>
<section class="card stack">
<h2 dir="auto"><?= post_text('event.title',(int)$event['id'],pick($event,'title')) ?></h2>
<p><?= icon('calendar') ?> <bdi><?= e(fmt_date((int)$event['starts_at'])) ?></bdi>
<?php if ($event['has_time']): ?> · <bdi dir="ltr"><?= e(date('H:i',(int)$event['starts_at'])) ?> GST</bdi><?php endif; ?>
<?php if ($event['place']!==''): ?> · <bdi><?= post_text('event.place',(int)$event['id'],$event['place']) ?></bdi><?php endif; ?></p>
<?php if (isset($attendees)): ?>
<?php if (!$attendees): ?><p><?= e(L('لم يسجّل أحد بعد.', 'Nobody has registered yet.')) ?></p>
<?php else: ?>
<p><?= e(members_text(count($attendees))) ?></p>
<ul class="rows"><?php foreach ($attendees as $a): ?>
<li><div><bdi><?= e($a['name']) ?></bdi><span class="sub" dir="ltr"><?= e($a['email']) ?></span></div></li>
<?php endforeach; ?></ul>
<?php endif; ?>
<?php else: ?>
<?php if ($registered): ?>
<p class="notice"><?= icon('check') ?> <?= e(L('تم تأكيد تسجيلك.', 'Your registration is confirmed.')) ?></p>
<?php else: ?>
<p><?= e(L('عند التأكيد، سيظهر اسمك وبريدك الإلكتروني لمنظّم الفعالية وإدارة بيدار فقط.', 'By confirming, you share your name and email only with the event organiser and Bidar admins.')) ?></p>
<p><bdi><?= e($u['name']) ?></bdi> · <bdi dir="ltr"><?= e($u['email']) ?></bdi></p>
<?php endif; ?>
<form method="post" class="cta"><?= csrf_field() ?>
<button class="btn<?= $registered?' ghost':'' ?>" name="act" value="<?= $registered?'cancel':'register' ?>"><?= e($registered ? L('إلغاء تسجيلي', 'Cancel registration') : L('تأكيد التسجيل', 'Confirm registration')) ?></button>
</form>
<?php endif; ?>
</section>
</div>
