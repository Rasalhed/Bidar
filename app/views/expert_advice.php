<div class="ea-hub">
<header class="ea-head"><h1><?= e($title) ?></h1>
<?php if ($member): ?><a class="link" href="<?= e(url('/quotes')) ?>"><?= icon('calendar') ?> <?= e(L('حجوزاتي','My bookings')) ?></a><?php endif; ?></header>
<div class="ea-options">
<section class="ea-hero" aria-labelledby="ea-book-title">
<div>
<h2 id="ea-book-title"><?= e(L('احجز مع خبير','Book an Expert')) ?></h2>
<p><?= e(L('اختر خبيراً حسب التخصص والولاية والتقييم، ثم اتفق معه على الموعد والسعر.', 'Choose by specialty, wilayat and rating. Agree on a time and price with your expert.')) ?></p>
<nav aria-label="<?= e(L('الاستشارات','Consultations')) ?>">
<a class="btn" href="<?= e(url('/experts')) ?>"><?= icon('calendar') ?> <?= e(L('اختر خبيراً','Choose an expert')) ?></a>
<a href="<?= e(expert_apply_url()) ?>"><?= e(is_expert($member) ? L('ملفي المهني','My expert profile') : L('سجّل كخبير','Join as an expert')) ?></a>
</nav>
</div>
<img src="<?= e(asset('img/orchard-960.webp')) ?>" alt="" fetchpriority="high">
</section>
<section id="ai-advice" class="ea-ai" aria-labelledby="ea-ai-title">
<header>
<h2 id="ea-ai-title"><?= icon('spark') ?> <?= e(L('نصائح الذكاء الاصطناعي','AI Advice')) ?></h2>
<a class="link" href="<?= e(url('/garden/chat')) ?>"><?= e(L('افتح المحادثة','Open chat')) ?> <?= icon('forward') ?></a>
</header>
<p><?= e(L('اسأل بيدار عن نباتاتك وتابع أسئلتك في المحادثة نفسها.', 'Ask Bidar about your plants and follow up in the same chat.')) ?></p>
<form method="post" action="<?= e(url('/garden/chat')) ?>">
<?= csrf_field() ?><input type="hidden" name="act" value="prepare">
<div class="ea-starters" role="group" aria-label="<?= e(L('أسئلة مقترحة','Suggested questions')) ?>" hidden>
<?php foreach ([
    [L('الري','Watering'), L('كيف أعرف إن كانت نباتاتي تحتاج إلى الري اليوم؟','How can I tell if my plants need water today?')],
    [L('اصفرار الأوراق','Yellow leaves'), L('بدأت أوراق نبتتي تصفر. ما أول شيء أفحصه؟','My plant’s leaves are turning yellow. What should I check first?')],
    [L('التقليم','Pruning'), L('كيف أعرف أن الوقت مناسب لتقليم أشجار الفاكهة؟','How can I tell when to prune my fruit trees?')],
] as [$label,$prompt]): ?>
<button type="button" data-prompt="<?= e($prompt) ?>" aria-controls="ea-question"><?= e($label) ?></button>
<?php endforeach; ?>
</div>
<div class="ea-compose">
<label class="sr" for="ea-question"><?= e(L('سؤالك لمساعد بيدار','Your question for Bidar Assistant')) ?></label>
<textarea id="ea-question" name="question" rows="2" maxlength="1800" required dir="auto" placeholder="<?= e(L('ما سؤالك عن حديقتك؟','What’s happening in your garden?')) ?>"></textarea>
<div><small><?= e($member ? L('راجع سؤالك قبل الإرسال.','Review before sending.') : L('سجّل الدخول لمراجعة سؤالك.','Sign in to review your draft.')) ?></small>
<button type="submit" class="btn small"><?= e(L('متابعة','Continue')) ?> <?= icon('forward') ?></button></div>
</div>
</form>
</section>
</div>
<section id="guides" class="ea-read" data-reading>
<div class="ea-head"><h2><?= e(L('الأدلة والمراجع','Guides & Resources')) ?></h2>
<form class="sbox" role="search" action="<?= e(url('/search')) ?>"><?= icon('search') ?>
<input type="search" name="s" autocomplete="off" maxlength="80" aria-label="<?= e(L('ابحث في الأدلة والمراجع','Search guides and resources')) ?>" placeholder="<?= e(L('ابحث عن محصول أو آفة أو موضوع','Find a crop, pest or topic')) ?>"></form></div>
<nav class="ea-shortcuts" aria-label="<?= e(L('المكتبات','Browse collections')) ?>">
<?php foreach (['/guides'=>L('كل المقالات','All articles'),'/crops'=>L('المحاصيل','Crops'),'/library'=>L('مكتبة الآفات','Pest library'),'/research'=>L('الأبحاث','Research'),'/protocols'=>L('الإرشادات','Protocols'),'/questions'=>L('أسئلة المجتمع','Community Q&A')] as $path=>$name): ?>
<a href="<?= e(url($path)) ?>"><?= e($name) ?></a>
<?php endforeach; ?>
</nav>
<div class="ea-shelves">
<?php foreach ($groups as $key=>$group): ?>
<details data-shelf>
<summary><?= icon($key==='crops'?'leaf':($key==='care-tools'?'calendar':'book')) ?><span><?= e($group['title']) ?></span><small><?= count($group['items']) ?></small></summary>
<ul>
<?php foreach ($group['items'] as [$href,$label,$keywords,$guideId]): ?>
<li data-keywords="<?= e($keywords) ?>"><a href="<?= e(url($href)) ?>"><bdi><?= $guideId ? post_text('guide.title',$guideId,$label) : e($label) ?></bdi><?= icon('chev') ?></a></li>
<?php endforeach; ?>
</ul>
</details>
<?php endforeach; ?>
</div>
<p class="ea-none" role="status" hidden><?= e(L('لم نجد عنواناً مطابقاً.','No matching titles.')) ?> <a class="link" href="<?= e(url('/search')) ?>"><?= e(L('ابحث في كل بيدار','Search all of Bidar')) ?></a></p>
</section>
</div>
