<div class="stack solo">
<div class="head"><h1><?= e($title) ?></h1><a class="link" href="<?= e(url('/growers/help')) ?>"><?= e(L('طلباتي','My requests')) ?></a></div>
<div class="card">
<div class="who"><span class="av g" aria-hidden="true"><?= e(initial($name)) ?></span><div><strong dir="auto"><?= e($name) ?></strong>
<p class="muted small"><?= e(grower_label()) ?></p></div></div>
<?= errs($errors) ?>
<form class="form" method="post"><?= csrf_field() ?>
<label><?= e(L('ما الذي تحتاج مساعدة فيه؟','What would you like help with?')) ?>
<textarea name="body" dir="auto" rows="5" required maxlength="1000" placeholder="<?= e(L('اذكر المحصول والمشكلة وما جربته.','Describe the crop, the problem and what you’ve tried.')) ?>"><?= e(clip(post('body'),1000)) ?></textarea>
<span class="hint"><?= e(L('سيقرأ المزارع سؤالك هنا ويردّ عليه دون الحاجة إلى مشاركة رقم هاتفك أو بريدك الإلكتروني.', 'The grower can read and answer here. Leave your phone number and email out of the message.')) ?></span></label>
<div class="notice" id="peer-risk"><?= e(grower_help_notice()) ?></div>
<label class="check"><input type="checkbox" name="risk" value="1" aria-describedby="peer-risk" required <?= post('risk')==='1'?'checked':'' ?>><span><?= e(L('أفهم وأوافق','I understand and agree')) ?></span></label>
<button type="submit" class="btn"><?= icon('send') ?><?= e($title) ?></button>
</form></div></div>
