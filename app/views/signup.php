<?php /** Account and profile details, followed by the email code. */ ?>
<div class="solo stack signup"><div class="pagehead">
<?php if (($_SESSION['next'] ?? '') === '/expert/apply'): ?>
<h1><?= e(L('سجّل كخبير في بيدار','Join Bidar as an expert')) ?></h1>
<p><?= e(L('أكّد بريدك برمز من ستة أرقام، ثم أضف نبذتك وتخصصاتك. يظهر ملفك بعد موافقة الإدارة.','Verify your email with a six-digit code, then add your summary and expertise tags. Your profile goes live after admin approval.')) ?></p>
<?php else: ?><h1><?= e(L('انضم إلى بيدار', 'Join Bidar')) ?></h1><p><?= e(L('التسجيل مجاني. سنرسل رمزاً من 6 أرقام إلى بريدك الإلكتروني لتأكيد حسابك.', 'Joining is free. We’ll email you a 6-digit code to verify your account.')) ?></p><?php endif; ?></div>
<?= view('signup_progress', ['verify'=>false]) ?>
<?= errs($err) ?>
<form method="post" class="form" data-wizard><?= csrf_field() ?>
<section class="form" data-step aria-label="<?= e(L('حسابك', 'Your account')) ?>">
<label><?= e(t('f_name')) ?><input name="name"<?= fattr('name', $err) ?> value="<?= e($v['name']) ?>" required minlength="2" maxlength="80" autocomplete="name"><?= ferr('name', $err) ?></label>
<label><?= e(t('f_email_or_phone')) ?><input type="text" name="contact"<?= fattr('contact', $err) ?> value="<?= e($v['contact']) ?>" required maxlength="190" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" dir="ltr" data-sms="<?= e(t('sms_unavailable')) ?>" data-invalid-email="<?= e(t('err_email')) ?>">
<span class="ferr" id="e-contact" aria-live="polite"><?= e($err['contact'] ?? '') ?></span></label>
<label><?= e(L('كلمة المرور', 'Password')) ?><input type="password" name="password"<?= fattr('password', $err) ?> required minlength="8" autocomplete="new-password"><span class="strength" data-minlength="8" data-for="f-password"><?= e(L('8 أحرف على الأقل', 'At least 8 characters')) ?></span><?= ferr('password', $err) ?></label>
<button class="btn block" type="button" data-next hidden><?= e(L('التالي', 'Next')) ?></button></section>
<section class="form" data-step aria-label="<?= e(L('عنك', 'About you')) ?>">
<?php $descriptions = [
    'member'=>L('اطرح الأسئلة وأجب عنها وانضم إلى المجموعات وانشر الإعلانات.', 'Ask questions, answer, join groups and post listings.'),
    'experienced'=>L('تنال هذه الصفة بتقدير الأعضاء لإجاباتك. لا يتحقق بيدار منها.', 'Earn this through community recognition of your answers. Bidar does not verify this level.'),
    'field'=>L('قدّم نتائج عملك الميداني لتراجعها اللجنة.', 'Submit your practical results for panel review.'),
    'certified'=>L('قدّم مؤهلاتك المهنية لتراجعها اللجنة.', 'Submit your professional credentials for panel review.'),
]; ?>
<fieldset class="membership-options" aria-describedby="membership-hint">
<legend><?= e(L('اختر مستوى عضويتك','Choose your membership level')) ?></legend>
<p id="membership-hint" class="small muted"><?= e(L('يبدأ الجميع بصفة عضو. تتطلب صفة الخبير مراجعة اللجنة وموافقة الإدارة.', 'Everyone starts as a member. Expert status requires panel review and admin approval.')) ?></p>
<div class="membership-grid">
<?php foreach (membership_options() as $value=>$label): ?>
<label class="membership-choice">
  <input type="radio" name="requested_level" value="<?= e($value) ?>" <?= $v['requested_level']===$value ? 'checked' : '' ?> required>
  <span><strong><?= e($label) ?></strong><small><?= e($descriptions[$value]) ?></small></span>
</label>
<?php endforeach; ?>
</div>
<p class="small membership-rule"><?= e(grower_rule()) ?></p>
<?= ferr('requested_level',$err) ?>
</fieldset>
<fieldset class="chips"><legend><?= e(t('f_kind')) ?></legend><?php foreach (kinds() as $k => $n): ?><label class="chipopt"><input type="radio" name="kind" value="<?= e($k) ?>" <?= $v['kind'] === $k ? 'checked' : '' ?>><span><?= e(L($n[0], $n[1])) ?></span></label><?php endforeach; ?></fieldset>
<p class="hint"><?= e(L('سيكون هذا موقع حديقتك الأولى أيضاً. يمكنك تعديله لاحقاً بشكل مستقل عن حسابك.',
    'This will also be your first garden’s location. You can edit it separately from your account later.')) ?></p>
<?= view('location_picker',['signup'=>true,'err'=>$err,'place'=>oman_place($v['wilayat'],$v['town']) ?? ['wilayat'=>$v['wilayat']]]) ?>
<?= ferr('wilayat',$err) ?>
<label class="check"><input type="checkbox" name="terms" value="1" required<?= fattr('terms', $err) ?>><span><?= e(t('agree_terms')) ?> <a href="<?= e(url('/terms')) ?>" target="_blank"><?= e(t('terms')) ?></a><?= ferr('terms', $err) ?></span></label>
<button class="btn block" type="submit"><?= e(L('أرسل رمز التحقق إلى بريدي', 'Email me a code')) ?></button><button class="link" type="button" data-prev hidden><?= e(L('رجوع', 'Back')) ?></button></section>
</form><p><?= e(t('have_account')) ?> <a href="<?= e(url('/login')) ?>"><?= e(t('login')) ?></a></p></div>
