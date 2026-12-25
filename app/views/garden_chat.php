<?php
$title=L('مساعد بيدار','Bidar Assistant');
$tools=chat_tools();
$map=qs('map')==='1';
$chatUrl=url('/garden/chat'.($thread?'?thread='.$thread:''));
?>
<div class="stack solo assistant" data-chat>
<header class="chat-heading">
<div class="chat-symbol"><?= icon('spark') ?></div><h1><?= e($title) ?></h1>
<?php if($rows): ?><a class="btn ghost small" href="<?= e(url('/garden/chat')) ?>"><?= icon('plus') ?><?= e(L('جديد','New chat')) ?></a><?php endif; ?>
</header>
<?= garden_switcher($uid) ?>
<?php if($threads): ?>
<details class="chat-history"><summary><?= icon('chat') ?><?= e(L('المحادثات السابقة','Chat history')) ?></summary>
<nav><?php foreach($threads as $past): ?><a <?= $past['thread']===$thread?'aria-current="page"':'' ?> href="<?= e(url('/garden/chat?thread='.$past['thread'].'#reply')) ?>">
<bdi><?= e(mb_strimwidth($past['question'],0,62,'…')) ?></bdi><small><?= e(fmt_date((int)$past['created_at'])) ?></small></a><?php endforeach; ?></nav>
<?php if($rows): ?><form method="post" action="<?= e($chatUrl) ?>" data-confirm="<?= e(L('حذف هذه المحادثة؟ ستبقى المواقع المحفوظة في الخريطة.','Delete this chat? Saved map positions will stay in your garden.')) ?>">
<?php garden_hidden('delete'); ?><button class="btn ghost danger small"><?= icon('trash') ?><?= e(L('حذف المحادثة الحالية','Delete this chat')) ?></button></form><?php endif; ?>
</details>
<?php endif; ?>
<?php if($error!==''): ?><p class="flash err" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if ($map): ?><?= view('farm_upload') ?><?php elseif (!$rows): ?><?= view('farm_link') ?><?php endif; ?>
<?php if(!$rows): ?>
<section class="chat-intro">
<h2><?= e($map?L('لنرسم خريطة حديقتك','Let’s map your garden'):L('بماذا نبدأ اليوم؟','What’s growing in your garden?')) ?></h2>
<p><?= e($map?L('أرفق رسماً يدوياً أو مخططاً واضحاً. راجع كل موقع قبل إضافته إلى الخريطة.','Attach a clear drawing or a farm plan. Review each position before adding it to your map.'):L('اذكر النبات وما لاحظته. عندما يستند المساعد إلى مرجع من مكتبة بيدار، سيظهر رابطه أسفل الإجابة.','Name the plant and describe what you see. When Bidar uses a library reference, you’ll find a link below the answer.')) ?></p>
<a class="link" href="<?= e(url('/research')) ?>"><?= e(L('تصفّح الأبحاث وملخّصاتها','Explore research and study notes')) ?></a>
<div class="chat-prompts" hidden>
<button type="button" data-prompt="<?= e(L('ما الذي أحتاج إلى فحصه في حديقتي هذا الأسبوع؟','What should I check in my garden this week?')) ?>"><?= icon('calendar') ?><?= e(L('خطّط لأسبوعي','Plan my week')) ?></button>
<button type="button" data-prompt="<?= e(L('أوراق نباتي تصفرّ. ما الذي أفحصه أولاً؟','My plant’s leaves are turning yellow. What should I check first?')) ?>"><?= icon('leaf') ?><?= e(L('اصفرار الأوراق','Yellow leaves')) ?></button>
<button type="button" data-attach><?= icon('image') ?><?= e(L('إرفاق رسم','Attach a sketch')) ?></button>
</div></section>
<?php else: ?>
<section class="chat-log" aria-label="<?= e(L('الرسائل','Messages')) ?>">
<?php foreach($rows as $i=>$row): ?>
<div class="chat-pair" <?= $i===count($rows)-1?'id="reply"':'' ?>>
<p class="chat-question" dir="auto"><?= e($row['question']) ?></p>
<article class="chat-answer"><?= trust('ai') ?>
<p dir="auto"><?= e($row['answer']) ?></p>
<?php if (!empty($row['sources'])):
    $referenceIndex ??= knowledge_reference_index(knowledge_records());
    echo knowledge_links($row['sources'],$referenceIndex,L('مراجع الإجابة','Sources for this answer'));
endif; ?>
<?php if (!$map && $i===count($rows)-1) echo paper_suggestions($row['question']); ?>
<?php if($row['applied']): ?><a class="link" href="<?= e(url('/garden/layout')) ?>"><?= icon('check') ?><?= e(L('عُرضت على خريطتك','View on your map')) ?></a>
<?php elseif($row['draft']!=='' && $row['id']===($pending['id']??null)): ?><a class="link" href="#map-review"><?= e(L('راجع المخطط','Review the draft map')) ?></a>
<?php elseif(isset($tools[$row['tool']])): [$path,$label]=$tools[$row['tool']]; ?><a class="link" href="<?= e(url($path)) ?>"><?= e($label) ?><?= icon('forward') ?></a><?php endif; ?>
</article></div>
<?php endforeach; ?></section>
<?php endif; ?>
<?php if(count($rows)<24 && $remaining>0): ?>
<form method="post" class="chat-compose" id="chat-compose" enctype="multipart/form-data" action="<?= e($chatUrl) ?>" data-chat-post>
<?php garden_hidden('send',['seq'=>count($rows)]); ?>
<label class="sr" for="chat-message"><?= e(L('رسالتك','Your message')) ?></label>
<textarea name="message" id="chat-message" rows="3" maxlength="1800" dir="auto" placeholder="<?= e(L('اسأل بيدار…','Ask Bidar…')) ?>"><?= e($error?post('message'):'') ?></textarea>
<div class="chat-actions">
<details class="chat-attach" <?= $map?'open':'' ?>><summary><?= icon('image') ?><?= e(L('مخطط','Plan')) ?></summary></details>
<button type="button" class="chat-mic" hidden><?= icon('mic') ?><span><?= e(L('تحدّث','Speak')) ?></span></button>
<button type="submit" class="btn small"><?= icon('send') ?><?= e(L('أرسل','Send')) ?></button>
</div>
<div class="plan-input">
<a class="link" href="<?= e(url('/garden/import')) ?>"><?= e(L('استيراد ملف JSON أو ZIP أو عدة ملفات PDF','Import JSON, ZIP or several PDFs')) ?></a>
<label for="chat-plan"><?= e(L('رسم أو مخطط مزرعة','Drawing or farm plan')) ?></label>
<input id="chat-plan" type="file" name="plan" accept="image/jpeg,image/png,image/webp,application/pdf">
<p class="muted small"><?= e(L('PDF، JPG، PNG أو WebP حتى 5 ميغابايت. أخفِ الأسماء والعناوين أولاً.','PDF, JPG, PNG or WebP up to 5 MB. Remove names and addresses first.')) ?></p>
<img hidden alt="<?= e(L('معاينة المخطط','Plan preview')) ?>"><button type="button" class="link" data-clear-file hidden><?= e(L('إزالة الملف','Remove file')) ?></button>
</div>
<div class="voice-actions" hidden>
<button type="button" class="btn small ghost" data-cancel hidden><?= e(L('إلغاء التسجيل','Cancel recording')) ?></button>
<label class="link" for="voice-file"><?= e(L('استخدم ملفاً صوتياً','Use an audio file')) ?></label>
<input id="voice-file" class="sr" type="file" accept="audio/webm,audio/ogg,audio/mp4,audio/mpeg,audio/wav,.m4a">
</div>
<p role="status" class="chat-status" aria-live="polite" hidden></p>
<?php if($pending): ?><label class="check"><input type="checkbox" name="revise" value="1"><span><?= e(L('عدّل مقترح الخريطة الأخير بناءً على رسالتي.','Revise the latest proposed map using my message.')) ?></span></label><?php endif; ?>
<label class="check"><input type="checkbox" name="context" value="1"><span><?= e(L('استخدم محاصيل هذه الحديقة ومواقعها في المخطط وملاحظات الري ومواعيد المهام، وللنصائح أضف نوع المنطقة وتوقعات الطقس المتاحة.','Include this garden’s crops, map positions, watering observations and task dates. For advice, include its area type and any available forecast.')) ?></span></label>
<label class="check"><input type="checkbox" name="consent" value="1" required><span><?= e(L('أوافق على مشاركة رسالتي والمحادثة الأخيرة وما أختاره من بيانات وملفات وتسجيلات مع OpenAI.','Share my message, recent chat and selected garden data, files or recordings with OpenAI.')) ?></span></label>
<p class="muted chat-fine"><?= e(L('تُحفظ المحادثة والمخططات المستخرجة في حسابك حتى تحذفها. لا يحتفظ بيدار بالملف أو الصوت. راجع النص قبل الإرسال.','Chats and draft maps stay in your account until you delete them. Bidar discards the original file and audio. Review dictated text before sending.')) ?></p>
</form>
<?php elseif(!$remaining): ?><p class="flash err"><?= e(ai_error_text('limit')) ?></p>
<?php else: ?><a href="<?= e(url('/garden/chat')) ?>"><?= e(L('ابدأ محادثة جديدة للمتابعة','Start a new chat to continue')) ?></a><?php endif; ?>
<?php if($pending): ?><?= view('chat_map',compact('uid','pending','chatUrl')) ?><?php endif; ?>
<p class="small muted"><?= e(L('راجع اقتراحات المساعد مع خبير قبل اتخاذ قرار علاجي.','Check suggestions with a qualified expert before starting any treatment.')) ?></p>
</div>
