<article class="stack solo">
<h1><?= e($title) ?></h1>
<?php foreach ($sections as [$heading, $body]): ?>
<section class="prose"><h2><?= e($heading) ?></h2><p><?= e($body) ?></p></section>
<?php endforeach; ?>
<?= view('contact') ?>
</article>
