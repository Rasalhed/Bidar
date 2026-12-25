<?php
$tools=chat_tools();
$map=qs('map')==='1' && !$thread;
$chatUrl=url('/garden/chat'.($thread?'?thread='.$thread:''));
$full=count($rows)>=CHAT_MAX_TURNS;
$canSend=!$full;
?>
<div class="assistant" data-chat>
<header class="chat-heading">
<div class="chat-symbol"><?= icon('spark') ?></div>
<div class="grow"><a class="chat-parent" href="<?= e(url('/expert-advice')) ?>"><?= e(L('استشارة الخبراء','Expert Advice')) ?></a>
<h1><?= e(L('نصائح الذكاء الاصطناعي','AI Advice')) ?></h1></div>
<?php if ($thread || $draftMessage!=='' || $map): ?><a class="btn ghost small" href="<?= e(url('/garden/chat')) ?>"><?= icon('plus') ?><?= e(L('محادثة جديدة','New chat')) ?></a><?php endif; ?>
</header>
<div class="chat-layout">
<aside class="chat-side">
<?= garden_switcher($uid) ?>
<?php if ($threads): ?>
<details class="chat-history">
<summary><?= icon('chat') ?><?= e(L('المحادثات السابقة','Chat history')) ?><small><?= count($threads) ?></small></summary>
<label hidden class="chat-find"><?= icon('search') ?><input type="search" maxlength="90" autocomplete="off" placeholder="<?= e(L('ابحث في العناوين','Search chat titles')) ?>" aria-label="<?= e(L('ابحث في عناوين المحادثات','Search chat titles')) ?>"></label>
<nav aria-label="<?= e(L('المحادثات السابقة','Chat history')) ?>">
<?php foreach ($threads as $past): ?>
<a <?= $past['thread']===$thread?'aria-current="page"':'' ?> href="<?= e(url('/garden/chat?thread='.$past['thread'].'#reply')) ?>">
<bdi><?= e(mb_strimwidth($past['question'],0,95,'…')) ?></bdi><small><?= e(fmt_date((int)$past['created_at'])) ?></small></a>
<?php endforeach; ?>
</nav>
<p hidden data-empty-history role="status" class="muted small"><?= e(L('لا توجد محادثات مطابقة.','No matching chats.')) ?></p>
<?php if ($rows): ?><form method="post" action="<?= e($chatUrl) ?>" data-confirm="<?= e(L('حذف هذه المحادثة؟ ستبقى المواقع المحفوظة في الخريطة.','Delete this chat? Saved map positions will stay in your garden.')) ?>">
<?php garden_hidden('delete'); ?><button class="link danger small" type="submit"><?= icon('trash') ?><?= e(L('حذف المحادثة الحالية','Delete this chat')) ?></button></form><?php endif; ?>
</details>
<?php endif; ?>
</aside>
<div class="chat-main">
<?php if ($error!==''): ?><p class="flash err" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if ($map): ?><?= view('farm_upload') ?><?php endif; ?>
<?php if (!$rows && ($usage['remaining'] || $map)): ?>
<section class="chat-intro">
<h2><?= e($map ? L('لنرسم خريطة حديقتك','Let’s map your garden') : ($draftMessage!=='' ? L('راجع سؤالك قبل الإرسال','Review your question') : L('كيف أساعدك في حديقتك؟','What can I help you grow?'))) ?></h2>
<p><?= e($map ? L('أرفق رسماً واضحاً وراجع المواقع قبل إضافتها للخريطة.','Attach a clear drawing and review each position before saving it.')
    : (!empty($draftFresh) ? L('يُحتسب الرد الجديد ضمن حصتك اليومية للذكاء الاصطناعي.','A new AI reply counts toward your daily allowance.') : quick_answer_hint())) ?></p>
</section>
<?php elseif ($rows): ?>
<section class="chat-log" aria-label="<?= e(L('الرسائل','Messages')) ?>">
<?php foreach ($rows as $i=>$row): ?>
<div class="chat-pair" <?= $i===count($rows)-1?'id="reply" tabindex="-1"':'' ?>>
<p class="chat-question" dir="auto"><?= e($row['question']) ?></p>
<?php if ($row['tool']==='quick'): ?>
<?php if (!empty($row['quick'])): ?>
<?= view('quick_answer',['quick'=>$row['quick'],'chat'=>true,'canRetry'=>$i===count($rows)-1 && $usage['remaining'] && !$full]) ?>
<?php else: ?><p class="muted"><?= e($row['answer']) ?></p><?php endif; ?>
<?php else: ?>
<article class="chat-answer">
<div class="chat-author"><strong><?= icon('spark') ?><?= e(L('مساعد بيدار','Bidar AI')) ?></strong>
<button type="button" class="link small" data-copy hidden><?= e(L('نسخ الرد','Copy reply')) ?></button></div>
<p dir="auto" data-answer><?= e($row['answer']) ?></p>
<?php if (!empty($row['sources'])):
    $referenceIndex ??= knowledge_reference_index(knowledge_records());
    echo knowledge_links($row['sources'],$referenceIndex,L('مراجع الإجابة','Sources for this answer'));
endif; ?>
<?php if (!$map && $i===count($rows)-1) echo paper_suggestions($row['question']); ?>
<?php if($row['applied']): ?><a class="link" href="<?= e(url('/garden/layout')) ?>"><?= icon('check') ?><?= e(L('عُرضت على خريطتك','View on your map')) ?></a>
<?php elseif($row['draft']!=='' && $row['id']===($pending['id']??null)): ?><a class="link" href="#map-review"><?= e(L('راجع المخطط','Review the draft map')) ?></a>
<?php elseif(isset($tools[$row['tool']])): [$path,$label]=$tools[$row['tool']]; ?><a class="link" href="<?= e(url($path)) ?>"><?= e($label) ?><?= icon('forward') ?></a><?php endif; ?>
</article><?php endif; ?></div>
<?php endforeach; ?></section>
<?php endif; ?>
<?php if ($full): ?>
<a class="btn" href="<?= e(url('/garden/chat')) ?>"><?= e(L('ابدأ محادثة جديدة للمتابعة','Start a new chat to continue')) ?></a>
<?php elseif (!$usage['remaining']): ?>
<section class="chat-limit" role="status">
<h2><?= e(L('نصائح الذكاء الاصطناعي','AI Advice')) ?></h2><p><?= e($usage['message']) ?></p>
<div class="cta"><a class="link" href="<?= e(url('/expert-advice#guides')) ?>"><?= icon('book') ?><?= e(L('تصفّح الأدلة','Browse guides')) ?></a>
<a class="link" href="<?= e(url('/experts')) ?>"><?= icon('calendar') ?><?= e(L('احجز مع خبير','Book an expert')) ?></a></div>
</section>
<?php endif; ?>
<?php if ($canSend): ?>
<?php if ($usage['remaining'] && !$map && $draftMessage===''): ?>
<div class="chat-prompts" hidden>
<?php $prompts=$rows && $rows[count($rows)-1]['tool']!=='quick' ? [
    [L('الخطوة التالية','Next step'),L('ما أول خطوة أبدأ بها؟ وماذا أراقب بعدها؟','What should I do first, and what should I watch for afterwards?')],
    [L('قائمة فحص','Make a checklist'),L('حوّل هذه النصيحة إلى قائمة فحص قصيرة.','Turn that advice into a short checklist.')],
    [L('أسباب أخرى','Other causes'),L('ما الأسباب الأخرى المحتملة وكيف أميّز بينها؟','What else could explain this, and how can I tell the difference?')],
] : [
    [L('خطّة الأسبوع','Plan my week'),L('ما الذي أحتاج إلى فحصه في حديقتي هذا الأسبوع؟','What should I check in my garden this week?')],
    [L('الري','Watering'),L('كيف أعرف أن تربتي تحتاج إلى الري اليوم؟','How can I tell if my soil needs water today?')],
    [L('اصفرار الأوراق','Yellow leaves'),L('أوراق نباتي تصفرّ. ما الذي أفحصه أولاً؟','My plant’s leaves are turning yellow. What should I check first?')],
    [L('ماذا أزرع؟','What to plant'),L('ما الذي يمكنني زراعته هذا الشهر في منطقتي؟','What can I plant in my area this month?')],
]; foreach ($prompts as [$label,$prompt]): ?>
<button type="button" data-prompt="<?= e($prompt) ?>"><?= e($label) ?></button>
<?php endforeach; ?>
</div>
<?php endif; ?>
<form method="post" class="chat-compose" id="chat-compose" data-sharing="<?= (int)$permission>0?1:0 ?>" enctype="multipart/form-data" action="<?= e($chatUrl) ?>" data-chat-post
    data-text-block="<?= e($usage['message']) ?>" data-map-block="<?= e($usage['map_message']) ?>">
<?php garden_hidden('send',['seq'=>count($rows)]); ?>
<?php if (!$usage['remaining']): ?><p class="small"><?= e(L('ما زالت الإجابات السريعة متاحة مجاناً.','Quick answers are still available for free.')) ?></p><?php endif; ?>
<label class="sr" for="chat-message"><?= e(L('رسالتك','Your message')) ?></label>
<textarea name="message" id="chat-message" rows="3" maxlength="1800" dir="auto" placeholder="<?= e(($rows?L('اطرح سؤالاً آخر…','Ask a follow-up…'):L('اسأل بيدار…','Ask Bidar…'))) ?>"><?= e($draftMessage) ?></textarea>
<div class="chat-actions">
<details class="chat-attach" <?= $map?'open':'' ?>><summary><?= icon('image') ?><?= e(L('مخطط','Plan')) ?></summary></details>
<button type="button" class="chat-mic" hidden><?= icon('mic') ?><span><?= e(L('تحدّث','Speak')) ?></span></button>
<button type="submit" class="btn small"><?= icon('send') ?><?= e(L('أرسل','Send')) ?></button>
</div>
<div class="plan-input">
<a class="link" href="<?= e(url('/garden/import')) ?>"><?= e(L('استيراد مخطط أو قائمة نباتات','Import a farm plan or plant list')) ?></a>
<?php if (!$usage['map_remaining']): ?><p class="small"><?= e($usage['map_message']) ?></p><?php endif; ?>
<label for="chat-plan"><?= e(L('رسم أو مخطط مزرعة','Drawing or farm plan')) ?></label>
<input id="chat-plan" type="file" name="plan" accept="image/jpeg,image/png,image/webp,application/pdf">
<p class="muted small"><?= e(L('PDF، JPG، PNG أو WebP حتى 5 ميغابايت. أخفِ الأسماء والعناوين أولاً.','PDF, JPG, PNG or WebP up to 5 MB. Remove names and addresses first.')) ?></p>
<img hidden alt="<?= e(L('معاينة المخطط','Plan preview')) ?>"><button type="button" class="link" data-clear-file hidden><?= e(L('إزالة الملف','Remove file')) ?></button>
</div>
<p role="status" class="chat-status" aria-live="polite" hidden></p>
<?php if ($pending): ?><label class="check"><input type="checkbox" name="revise" value="1"><span><?= e(L('عدّل مقترح الخريطة الأخير بناءً على رسالتي.','Revise the latest proposed map using my message.')) ?></span></label><?php endif; ?>
<label class="check"><input type="checkbox" name="context" value="1"><span><?= e(L('استخدم بيانات حديقتي','Use my garden details')) ?>
<small><?= e(L('المحاصيل ومواقعها والري والمهام. تشمل النصائح طبيعة المنطقة والارتفاع والطقس المتاح.',
    'Crops, map positions, watering checks and tasks. Advice also uses terrain, elevation and available weather.')) ?> <?= e(L('يشمل الصنف المختار إن كان معروفاً.','Includes the selected variety, if known.')) ?></small></span></label>
<?php if ($usage['remaining'] && (!empty($draftFresh) || ($rows && $rows[count($rows)-1]['tool']==='quick'))): ?>
<label class="check"><input type="checkbox" name="fresh" value="1" <?= !empty($draftFresh)?'checked':'' ?>><span><?= e(L('اطلب رداً جديداً من الذكاء الاصطناعي بدلاً من الإجابة السريعة','Use a new AI reply instead of a quick answer')) ?>
<small><?= e(L('يُحتسب الرد الجديد ضمن حصتك اليومية للذكاء الاصطناعي.','A new AI reply counts toward your daily allowance.')) ?></small></span></label>
<?php endif; ?>
<?php if ($permission===''): ?>
<?= view('chat_permission') ?>
<?php elseif ((int)$permission<0): ?>
<a class="link small" href="<?= e(url('/account#ai-chat')) ?>"><?= e(L('تفعيل مشاركة المحادثة من حسابي','Enable AI chat sharing in My Account')) ?></a>
<?php endif; ?>
<div class="chat-meter">
<?php if (!$usage['privileged'] && $usage['remaining']): ?>
<span><?= e(sprintf(L('الردود المتبقية اليوم %d من %d','%d of %d replies left today'),$usage['remaining'],$usage['limit'])) ?></span>
<?php endif; ?>
<details class="chat-privacy"><summary><?= e(L('الخصوصية والحدود','Privacy & limits')) ?></summary>
<p><?= e(L('تُحفظ المحادثات ومسودات الخرائط في حسابك حتى تحذفها. يتخلّص بيدار من الملف الأصلي والتسجيل. راجع النص قبل إرساله.',
    'Chats and draft maps stay in your account until you delete them. Bidar discards the original files and audio. Review dictated text before sending.')) ?></p>
<?php if (!$usage['privileged']): ?>
<p><?= e(sprintf(L('تبقّى لك اليوم %d من أصل %d استخدامات لأدوات الذكاء الاصطناعي الأخرى، بما فيها مسودات الخرائط. تتجدد الحصتان عند منتصف الليل بتوقيت عُمان.',
    '%d of %d uses left today for other AI tools, including map drafts. Both allowances reset at midnight in Oman.'),$usage['map_remaining'],$usage['tool_limit'])) ?></p>
<?php endif; ?>
</details>
</div>
<div class="voice-actions" hidden>
<button type="button" class="btn small ghost" data-cancel hidden><?= e(L('إلغاء التسجيل','Cancel recording')) ?></button>
<label class="link" for="voice-file"><?= e(L('استخدم ملفاً صوتياً','Use an audio file')) ?></label>
<input id="voice-file" class="sr" type="file" accept="audio/webm,audio/ogg,audio/mp4,audio/wav,.m4a">
</div>
</form>
<?php endif; ?>
<?php if ($pending): ?><?= view('chat_map',compact('uid','pending','chatUrl')) ?><?php endif; ?>
<p class="small muted"><?= e(L('راجع اقتراحات المساعد مع خبير قبل اتخاذ قرار علاجي.','Check suggestions with a qualified expert before starting any treatment.')) ?></p>
<?php if (!$map && $usage['remaining']): ?>
<nav class="chat-links"><a href="<?= e(url('/expert-advice#guides')) ?>"><?= icon('book') ?><?= e(L('الأدلة والمراجع','Guides & Resources')) ?></a>
<a href="<?= e(url('/experts')) ?>"><?= icon('calendar') ?><?= e(L('احجز مع خبير','Book an expert')) ?></a></nav>
<?php endif; ?>
</div>
</div>
</div>
