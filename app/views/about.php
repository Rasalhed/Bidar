<article class="stack solo">
<h1><?= e($title) ?></h1>
<div class="prose"><?= nl2p(t('about_body')) ?></div>
<section class="card" aria-labelledby="about-contact">
<h2 id="about-contact"><?= e(t('contact')) ?></h2>
<ul class="rows">
<li><span class="muted"><?= e(L('البريد الإلكتروني', 'Email')) ?></span>
<a class="link" href="mailto:info@thebidar.com"><bdi dir="ltr">info@thebidar.com</bdi></a></li>
<li><span class="muted"><?= e(L('الهاتف', 'Phone')) ?></span>
<a class="link" href="tel:+96824446756"><bdi dir="ltr">+968 2444 6756</bdi></a></li>
<li><span class="muted"><?= e(L('العنوان البريدي', 'Postal address')) ?></span>
<bdi dir="<?= dir_attr() ?>"><?= e(L('ص.ب. ٩١٧، الرمز البريدي ١٢١، مسقط، سلطنة عُمان', 'PO Box 917, P.C. 121, Muscat, Sultanate of Oman')) ?></bdi></li>
</ul>
</section>
</article>
