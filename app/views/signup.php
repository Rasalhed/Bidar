<?php /** Joining, in two short steps. One page without JavaScript. */ ?>
<div class="solo stack"><div class="pagehead"><h1><?= e(L('انضم إلى بيدار', 'Join Bidar')) ?></h1><p><?= e(L('مجاني. خطوتان قصيرتان ثم رمز يصلك بالبريد.', 'Free. Two short steps, then a code by email.')) ?></p></div>
<?= errs($err) ?>
<form method="post" class="form" data-wizard><?= csrf_field() ?>
<section class="form" data-step aria-label="<?= e(L('حسابك', 'Your account')) ?>">
<label><?= e(t('f_name')) ?><input name="name"<?= fattr('name', $err) ?> value="<?= e($v['name']) ?>" required minlength="2" maxlength="80" autocomplete="name"><?= ferr('name', $err) ?></label>
<label><?= e(t('f_email')) ?><input type="email" name="email"<?= fattr('email', $err) ?> value="<?= e($v['email']) ?>" required autocomplete="email" dir="ltr"><?= ferr('email', $err) ?></label>
<label><?= e(L('كلمة المرور', 'Password')) ?><input type="password" name="password"<?= fattr('password', $err) ?> required minlength="8" autocomplete="new-password"><span class="strength" data-minlength="8" data-for="f-password"><?= e(L('8 أحرف على الأقل', 'At least 8 characters')) ?></span><?= ferr('password', $err) ?></label>
<button class="btn block" type="button" data-next hidden><?= e(L('التالي', 'Next')) ?></button></section>
<section class="form" data-step aria-label="<?= e(L('عنك', 'About you')) ?>">
<label><?= e(t('f_phone')) ?><input type="tel" name="phone"<?= fattr('phone', $err) ?> value="<?= e($v['phone']) ?>" required dir="ltr" placeholder="9XXXXXXX" autocomplete="tel"><span class="hint"><?= e(L('لا يظهر رقمك إلا للأعضاء الذين يطلبون التواصل بخصوص إعلان تنشره.', 'Your number is shown only to members who ask to contact you about a listing you publish.')) ?></span><?= ferr('phone', $err) ?></label>
<label><?= e(t('f_wilayat')) ?><select name="wilayat"<?= fattr('wilayat', $err) ?>><?= opts(wilayats(), $v['wilayat']) ?></select><span class="hint"><?= e(L('لتصلك تنبيهات الطقس والآفات في منطقتك.', 'So you get weather and pest alerts for your area.')) ?></span></label>
<fieldset class="chips"><legend><?= e(t('f_kind')) ?></legend><?php foreach (kinds() as $k => $n): ?><label class="chipopt"><input type="radio" name="kind" value="<?= e($k) ?>" <?= $v['kind'] === $k ? 'checked' : '' ?>><span><?= e(L($n[0], $n[1])) ?></span></label><?php endforeach; ?></fieldset>
<label class="check"><input type="checkbox" name="terms" value="1" required<?= fattr('terms', $err) ?>><span><?= e(t('agree_terms')) ?> <a href="<?= e(url('/terms')) ?>" target="_blank"><?= e(t('terms')) ?></a><?= ferr('terms', $err) ?></span></label>
<button class="btn block" type="submit"><?= e(L('أرسل لي الرمز', 'Send my code')) ?></button><button class="link" type="button" data-prev hidden><?= e(L('رجوع', 'Back')) ?></button></section>
</form><p><?= e(t('have_account')) ?> <a href="<?= e(url('/login')) ?>"><?= e(t('login')) ?></a></p></div>
