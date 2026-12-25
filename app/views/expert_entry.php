<section class="ea-entry">
<img src="<?= e(asset('img/orchard-960.webp')) ?>" alt="">
<div>
<h1><?= e($title) ?></h1>
<ol>
<li><?= e(L('أنشئ حساباً وأكّد بريدك الإلكتروني أو سجّل الدخول بحسابك الحالي.','Create an account and verify your email, or sign in with your existing Bidar account.')) ?></li>
<li><?= e(L('اكتب نبذة قصيرة وحدد تخصصاتك ليسهل العثور عليك.','Write a short summary and add expertise tags so growers can find you.')) ?></li>
<li><?= e(L('تراجع الإدارة كل طلب قبل نشر الملف وفتح الحجوزات. تُمنح شارة التوثيق بشكل منفصل.','An admin reviews every application before your profile can receive bookings. The Verified badge is awarded separately.')) ?></li>
</ol>
<div class="cta"><a class="btn" href="<?= e(url('/signup?expert=1')) ?>"><?= e(L('إنشاء حساب خبير','Create expert account')) ?> <?= icon('forward') ?></a>
<a class="btn ghost" href="<?= e(url('/login?next=/expert/apply')) ?>"><?= e(t('login')) ?></a></div>
<?php if (!bidar_expert_host()): ?>
<p class="ea-alt"><?= e(L('بوابة الخبراء','Expert portal')) ?> · <a class="link" href="https://expert.thebidar.com/?lang=<?= e(lang()) ?>"><bdi>expert.thebidar.com</bdi></a></p>
<?php endif; ?>
</div>
</section>
