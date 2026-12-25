<?php /** Public opening page. Wording approved by Dr. Ali, 24 Dec 2026, in Arabic and English. */ ?>
<div class="stack">
<section class="welcome-hero" aria-labelledby="welcome-title">
<img class="welcome-scene" src="<?= e(asset('img/orchard-960.webp')) ?>" srcset="<?= e(asset('img/orchard-960.webp')) ?> 960w, <?= e(asset('img/orchard-1600.webp')) ?> 1600w" sizes="(min-width:1180px) 1180px, 100vw" alt="" width="1600" height="533" fetchpriority="high">
<div class="welcome-copy">
<p class="welcome-kicker"><?= e(L('أهلاً بك في بيدار', 'Welcome to Bidar')) ?></p>
<h1 id="welcome-title"><?= e(L('ازرع بثقة.', 'Grow with confidence.')) ?></h1>
<p class="welcome-tag"><?= e(tr_text(setting('tagline_' . lang(), '') ?: (lang() !== 'ar' ? setting('tagline_en', '') : '')) ?: L('منصة المزارعين ومحبي الزراعة في عُمان.', 'The platform for Oman’s farmers and gardening lovers.')) ?></p>
<div class="welcome-actions"><a class="btn" href="<?= e(url('/signup')) ?>"><?= e(L('انضم مجاناً', 'Join for free')) ?></a><a class="btn ghost" href="#free"><?= e(L('تصفّح أولاً', 'Look around first')) ?></a></div>
<p class="welcome-note"><?= e(L('الانضمام مجاني · أنت من يقرر مشاركة معلوماتك.', 'Free to join · Nothing about you is shared unless you choose to share it.')) ?></p>
</div></section>
<nav class="welcome-paths" aria-label="<?= e(L('استكشف بيدار', 'Explore Bidar')) ?>"><?php foreach ($points as [$art, $title, $text, $href]): ?>
<a href="<?= e(url($href)) ?>"><?= botanical($art) ?><span class="welcome-link"><?= e($title) ?></span><span class="welcome-description"><?= e($text) ?></span></a><?php endforeach; ?></nav>
<div class="duo">
<?php if ($example): ?><section class="example"><p class="eyebrow"><?= e(L('سؤال حقيقي من بيدار', 'A real question from Bidar')) ?></p><h2 dir="auto"><?= post_text('q.title',(int)$example['id'],$example['title']) ?></h2>
<div class="who"><span class="av g"><?= e(initial($example['uname'])) ?></span><div><b><?= e($example['uname']) ?></b><?= user_badge($example) ?></div></div><p dir="auto"><?= post_text('a.body',(int)$example['answer_id'],$example['answer'],false,220) ?></p>
<a class="link" href="<?= e(url('/questions/' . $example['id'])) ?>"><?= e(L('اقرأ السؤال كاملاً', 'Read the full question')) ?></a></section>
<?php elseif ($problem): ?><section class="example"><p class="eyebrow"><?= e(L('مثال من مكتبة الآفات والأمراض', 'An example from the pest and disease library')) ?></p><h2><?= e(L($problem['name_ar'], $problem['name_en'])) ?></h2><p><strong><?= e(L('ما تراه:', 'What you see:')) ?></strong> <?= e(pick($problem, 'symptoms')) ?></p>
<?= trust((int)$problem['reviewed_by'] > 0 ? 'editorial' : 'draft') ?><a class="link" href="<?= e(url('/library/' . $problem['slug'])) ?>"><?= e(L('ما العمل؟', 'What to do about it')) ?></a></section><?php endif; ?>
<section class="welcome-reading" id="free" aria-labelledby="reading-title"><h2 id="reading-title"><?= e(L('اقرأ مجاناً دون تسجيل', 'Free to read, no sign-in needed')) ?></h2>
<div class="reading-list">
<details><summary><?= icon('palm') ?><?= e(L('هذا الموسم', 'This season')) ?></summary><div><p><?= e(L('ما تفعله الآن لنخيلك وحمضياتك وحديقة منزلك.', 'What to do now for date palms, citrus and your home garden.')) ?></p><?php foreach ($season as [$c, $tx]): ?><a href="<?= e(url('/crops/' . $c)) ?>"><strong><?= e(crop_name($c)) ?></strong> · <?= e($tx) ?></a><?php endforeach; ?></div></details>
<details<?= $alerts ? ' open' : '' ?>><summary><?= icon('megaphone') ?><?= e(L('الأخبار', 'News')) ?></summary><div><p><?= e(L('أهم الأخبار الزراعية، وتنبيهات الطقس، والتنبيهات الرسمية عن الآفات.', 'Important farming news, weather warnings and official pest alerts.')) ?></p><?php if ($tip !== ''): ?><p><?= e($tip) ?></p><?php endif; ?><?php foreach (array_slice($alerts, 0, 2) as $a): ?><a href="<?= e(url('/alerts')) ?>"><strong><?= e($a['kind'] === 'weather' ? L('تنبيه طقس', 'Weather alert') : L('تنبيه رسمي', 'Official alert')) ?></strong> · <?= post_text('alert.title',(int)$a['id'],pick($a,'title')) ?></a><?php endforeach; ?><?php if (!$alerts): ?><a href="<?= e(url('/alerts')) ?>"><?= e(L('لا تنبيهات جديدة الآن', 'No new alerts right now')) ?></a><?php endif; ?></div></details>
<details><summary><?= icon('leaf') ?><?= e(L('حلول سريعة', 'Quick fixes')) ?></summary><div><p><?= e(L('أدلة مبسّطة للمشكلات الشائعة، مثل اصفرار الأوراق، أو تساقطها، أو الحشرات البيضاء تحت الأوراق.', 'Simple guides for common problems, such as yellow leaves, leaf drop or white insects under the leaves.')) ?></p><?php foreach ($fixes as $f): ?><a href="<?= e(url('/library/' . $f['slug'])) ?>"><?= e(L($f['name_ar'], $f['name_en'])) ?></a><?php endforeach; ?></div></details>
</div><a class="link" href="<?= e(url($guides ? '/guides' : '/library')) ?>"><?= e(L('اطّلع على كل الأدلة', 'See all guides')) ?></a></section>
</div>
<p class="center"><?= e(L('لديك حساب؟', 'Already a member?')) ?> <a href="<?= e(url('/login')) ?>"><?= e(L('سجّل الدخول', 'Log in')) ?></a></p>
</div>
