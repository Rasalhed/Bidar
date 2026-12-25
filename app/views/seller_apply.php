<?php $canList = seller_can_list($u); ?>
<div class="solo stack">
<h1><?= e($title) ?></h1>
<?php if (!$u['is_admin'] && !$canList): ?>
<p><?= e(L('تحتاج إلى موافقة الإدارة على طلبك كبائع مرة واحدة لنشر إعلانات جديدة. تظل إعلاناتك المنشورة ظاهرة.', 'You need one-time seller approval from an admin to post new listings. Your existing listings stay visible.')) ?></p>
<?php endif; ?>
<?php if ($u['is_admin']): ?>
<p class="notice"><?= e(L('للتقديم، استخدم حساب عضو عادي.', 'Use a member account to apply.')) ?></p>
<?php elseif ($approved): ?>
<section class="card stack">
<h2><?= icon('check') ?> <?= e(L('تم قبول طلب البائع.', 'Your seller application was approved.')) ?></h2>
<?php if ($u['shop_name']!==''): ?><strong dir="auto"><?= e($u['shop_name']) ?></strong><?php endif; ?>
<?= seller_public_identity($u) ?>
</section>
<?php elseif ($pending && !$incomplete): ?>
<section class="card stack" role="status">
<h2><?= icon('clock') ?> <?= e(L('قيد المراجعة','Under review')) ?></h2>
<?= errs($err) ?>
<strong dir="auto"><?= e($fields['shop_name']) ?></strong>
<p><?= e(L('تاريخ التقديم','Submitted').' · '.fmt_date((int)$pending['created_at'])) ?></p>
</section>
<?php else: ?>
<?php if ($declined): ?><p class="notice"><?= e(L('لم يُقبل طلب البائع. يمكنك تعديله وإعادة التقديم.', 'Your seller application was declined. You can revise and resubmit.')) ?></p><?php endif; ?>
<?php if ($incomplete): ?><p class="notice"><?= e(seller_missing_message()) ?></p><?php endif; ?>
<form class="card form" method="post" enctype="multipart/form-data" action="<?= e(url('/seller/apply')) ?>">
<?= csrf_field() ?><?= errs($err) ?>
<label><?= e(t('adm_shop_name')) ?>
<input name="shop_name" value="<?= e($fields['shop_name']) ?>" dir="auto" autocomplete="organization" required minlength="2" maxlength="120">
<span class="hint"><?= e(L('سيظهر اسم المحل على إعلاناتك بعد موافقة الإدارة.', 'Your shop name will appear on your listings after admin approval.')) ?></span></label>
<?= view('seller_registration',compact('number')) ?>
<label><?= e(L('ماذا تبيع؟', 'What do you sell?')) ?>
<textarea name="note" rows="4" dir="auto" minlength="10" maxlength="800" required><?= e($fields['note']) ?></textarea>
<span class="hint"><?= e(L('ملاحظة خاصة للإدارة','Private note for the review team')) ?></span></label>
<button type="submit" class="btn"><?= e(L('أرسل الطلب للمراجعة','Submit for review')) ?></button>
</form>
<?php endif; ?>
<div class="card stack">
<?php if ($canList): ?>
<a class="link" href="<?= e(url('/sell')) ?>"><?= icon('plus') ?> <?= e(t('add_listing')) ?></a>
<?php endif; ?>
<?php if (!$u['seller_verified']): ?>
<a class="link" href="<?= e(url('/verify')) ?>"><?= icon('shield') ?> <?= e(L('اطلب توثيقاً منفصلاً لبيع المبيدات والأسمدة', 'Request separate verification to sell pesticides and fertilisers')) ?></a>
<?php endif; ?>
</div>
</div>
