<?php $change = $change ?? false; ?>
<section class="solo stack admin-access">
<div class="pagehead">
<p class="eyebrow"><?= icon('shield') ?> <?= e(L('بيدار · الإدارة','Bidar · Administration')) ?></p>
<h1><?= e($change ? L('تغيير كلمة المرور','Change password') : L('دخول المشرفين','Administrator sign in')) ?></h1>
<?php if ($change): ?><p><bdi><?= e($email) ?></bdi></p><?php endif; ?>
</div>
<?php if ($error): ?><p class="flash err" role="alert"><?= e($error) ?></p><?php endif; ?>
<form class="card form" method="post" action="<?= e(url($change?'/admin?tab=security':'/login')) ?>">
<?= csrf_field() ?>
<?php if (!$change): ?>
<label><?= e(L('البريد الإلكتروني','Email address')) ?><input type="email" name="id" dir="ltr" maxlength="190" required autocomplete="username" value="<?= e($email) ?>"></label>
<?php endif; ?>
<label><?= e($change ? L('كلمة المرور الحالية','Current password') : L('كلمة المرور','Password')) ?><input type="password" name="<?= $change?'current_password':'password' ?>" required autocomplete="current-password" dir="ltr"></label>
<?php if ($change): ?>
<label><?= e(L('كلمة المرور الجديدة','New password')) ?><input type="password" name="new_password" dir="ltr" required minlength="8" maxlength="72" autocomplete="new-password"></label>
<label><?= e(L('تأكيد كلمة المرور','Confirm new password')) ?><input type="password" name="confirm_password" dir="ltr" required minlength="8" maxlength="72" autocomplete="new-password"></label>
<small><?= e(L('ستُغلق الجلسات الأخرى عند تغيير كلمة المرور.','Changing the password signs out all other sessions.')) ?></small>
<?php endif; ?>
<button class="btn" type="submit"><?= e($change ? t('save') : t('login')) ?></button>
</form>
<?php if (!$change): ?><a class="link" href="https://thebidar.com/forgot"><?= e(L('نسيت كلمة المرور؟','Forgot your password?')) ?></a><?php endif; ?>
</section>
