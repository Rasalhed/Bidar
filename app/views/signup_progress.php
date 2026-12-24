<ol class="stepline" data-signup-progress aria-label="<?= e(L('خطوات التسجيل', 'Signup steps')) ?>"<?= $verify ? '' : ' hidden' ?>>
<?php foreach ([L('الحساب', 'Account'), L('عنك', 'About you'), L('رمز التحقق', 'Email code')] as $i => $label): ?>
<li<?= $verify ? ($i === 2 ? ' class="on" aria-current="step"' : ' class="was"') : '' ?>><?= $i+1 ?>. <?= e($label) ?></li>
<?php endforeach; ?>
</ol>
