<article class="stack solo">
<h1><?= e($title) ?></h1>
<nav class="cta" aria-label="<?= e($title) ?>">
<a class="link" href="#ai"><?= e($sections['ai'][0]) ?></a>
<?php $related = $which === 'terms' ? 'privacy' : 'terms'; ?>
<a class="link" href="<?= e(url('/'.$related)) ?>"><?= e(t($related)) ?></a>
<a class="link" href="#about-contact"><?= e(t('contact')) ?></a>
</nav>
<?php foreach ($sections as $key => [$heading, $body]): ?>
<section id="<?= e($key) ?>" class="prose<?= $key === 'ai' ? ' card' : '' ?>">
<h2><?= e($heading) ?></h2>
<p><?= e($body) ?></p>
</section>
<?php endforeach; ?>
<?php if ($which === 'privacy'): ?>
<section class="prose"><h2><?= e(L('إجابات سريعة','Quick answers')) ?></h2>
<p><?= e(L('قد تظهر الردود العامة ضمن الإجابات السريعة. تبقى الاستشارات خاصة، ولا يُشارك سوى سؤال وجواب عامّين منفصلين بعد موافقة الخبير والعميل معاً.',
    'Quick answers can reuse public replies. A private consultation stays private unless the expert and client both agree to share a separate, general question and answer.')) ?></p></section>
<?php endif; ?>
<?= view('contact') ?>
</article>
