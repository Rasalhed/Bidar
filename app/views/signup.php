<?php /** Account and profile details, followed by the email code. */ ?>
<div class="solo stack signup"><div class="pagehead">
<h1><?= e(L('انضم إلى بيدار', 'Join Bidar')) ?></h1>
<?php if (($_SESSION['next'] ?? '') === '/expert/apply'): ?>
<p><?= e(L('اختر عضويتك أولاً. بعد تأكيد بريدك الإلكتروني يمكنك تقديم طلب خبير.',
    'Choose a membership first. After email verification, you can apply for an expert role.')) ?></p>
<?php else: ?><p><?= e(L('التسجيل مجاني. سنرسل رمزاً من 6 أرقام إلى بريدك الإلكتروني لتأكيد حسابك.', 'Joining is free. We’ll email you a 6-digit code to verify your account.')) ?></p><?php endif; ?></div>
<?= view('signup_progress', ['verify'=>false]) ?>
<?= errs($err) ?>
<form method="post" class="form" data-wizard><?= csrf_field() ?>
<section class="form" data-step aria-label="<?= e(L('حسابك', 'Your account')) ?>">
<?php $descriptions = [
    'member'=>L('تعلّم واطرح أسئلتك واعتنِ بنباتاتك.', 'Learn, ask questions and look after your plants.'),
    'experienced'=>L('شارك خبرتك في الزراعة وساعد الأعضاء الآخرين.', 'Share your growing experience and help other members.'),
]; ?>
<fieldset class="membership-options"<?= fattr('requested_level',$err) ?>>
<legend><?= e(L('انضم بصفة','Join as')) ?></legend>
<div class="membership-grid">
<?php foreach (membership_options() as $value=>$label): ?>
<label class="membership-choice">
  <input type="radio" name="requested_level" value="<?= e($value) ?>" <?= $v['requested_level']===$value ? 'checked' : '' ?> required>
  <span><strong><?= e($label) ?></strong><small><?= e($descriptions[$value]) ?></small></span>
</label>
<?php endforeach; ?>
</div>
<p class="muted small membership-rule"><?= e(L('تبدأ عضويتك بعد تأكيد بريدك الإلكتروني. تظهر شارة المزارع المتمرّس للآخرين بعد أن يقدّر الأعضاء إجاباتك.',
    'Your membership starts when you verify your email. A public grower badge is earned through community feedback.')) ?></p>
<?= ferr('requested_level',$err) ?>
</fieldset>
<label><?= e(t('f_name')) ?><input name="name"<?= fattr('name', $err) ?> value="<?= e($v['name']) ?>" required minlength="2" maxlength="80" autocomplete="name"><?= ferr('name', $err) ?></label>
<label><?= e(t('f_email')) ?><input type="text" name="contact"<?= fattr('contact', $err) ?> value="<?= e($v['contact']) ?>" required maxlength="190" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" dir="ltr" data-sms="<?= e(t('sms_unavailable')) ?>" data-invalid-email="<?= e(t('err_email')) ?>">
<span class="ferr" id="e-contact" aria-live="polite"><?= e($err['contact'] ?? '') ?></span></label>
<label><?= e(L('كلمة المرور', 'Password')) ?><input type="password" name="password"<?= fattr('password', $err) ?> required minlength="8" autocomplete="new-password"><span class="strength" data-minlength="8" data-for="f-password"><?= e(L('8 أحرف على الأقل', 'At least 8 characters')) ?></span><?= ferr('password', $err) ?></label>
<button class="btn block" type="button" data-next hidden><?= e(L('التالي', 'Next')) ?></button></section>
<section class="form" data-step aria-label="<?= e(L('عنك', 'About you')) ?>">
<p class="hint"><?= e(L('سيكون هذا موقع حديقتك الأولى أيضاً. يمكنك تعديله لاحقاً بشكل مستقل عن حسابك.',
    'This will also be your first garden’s location. You can edit it separately from your account later.')) ?></p>
<?= view('location_picker',['signup'=>true,'err'=>$err,'place'=>oman_place($v['wilayat'],$v['town']) ?? ['wilayat'=>$v['wilayat']]]) ?>
<?= ferr('wilayat',$err) ?>
<label class="check"><input type="checkbox" name="terms" value="1" required<?= fattr('terms', $err) ?>><span><?= e(t('agree_terms')) ?> <a href="<?= e(url('/terms')) ?>" target="_blank"><?= e(t('terms')) ?></a><?= ferr('terms', $err) ?></span></label>
<?= view('chat_permission') ?>
<button class="btn block" type="submit"><?= e(L('أرسل رمز التحقق إلى بريدي', 'Email me a code')) ?></button><button class="link" type="button" data-prev hidden><?= e(L('رجوع', 'Back')) ?></button></section>
</form>
<details class="card application-guide">
<summary><?= icon('q') ?><span><?= e(L('كيف أصبح خبيراً ميدانياً أو خبيراً معتمداً أو بائعاً؟','How to become a field master, certified expert or seller')) ?></span></summary>
<p><?= e(L('بعد تأكيد بريدك الإلكتروني، افتح «حسابي» ثم «طلبات الانضمام». يمكنك التقديم بأي من العضويتين.',
    'After confirming your email, open My account and choose Applications. You can apply with either membership.')) ?></p>
<dl><?php foreach (application_roles() as [$icon,$label,$description]): ?>
<div><dt><?= icon($icon) ?><?= e($label) ?></dt><dd><?= e($description) ?></dd></div>
<?php endforeach; ?></dl>
</details>
<p><?= e(t('have_account')) ?> <a href="<?= e(url('/login')) ?>"><?= e(t('login')) ?></a></p></div>
