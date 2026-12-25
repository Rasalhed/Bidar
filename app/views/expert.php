<?php $id=(int)$x['id']; ?>
<div class="stack solo">
<nav class="cta"><a class="xb-parent" href="<?= e(url('/expert-advice')) ?>"><?= e(L('استشارة الخبراء','Expert Advice')) ?></a>
<?= icon('chev') ?><a class="xb-parent" href="<?= e(url('/experts')) ?>"><?= e(L('كل الخبراء','All experts')) ?></a></nav>
<section class="xb-card xb-profile">
  <div class="xb-who">
    <span class="av g xl" aria-hidden="true"><?= e(initial($x['name'])) ?></span>
    <div>
      <h1 dir="auto"><?= e($x['name']) ?></h1>
      <?php if ($x['expert_title']!==''): ?><p dir="auto"><?= post_text('expert.expert_title',$id,$x['expert_title']) ?></p><?php endif; ?>
      <div class="xb-meta"><?= expert_booking_badge($x) ?><?= expert_booking_rating($x) ?>
        <?php if ($x['wilayat']!==''): ?><span class="inline"><?= icon('pin') ?><?= e(wilayat_name($x['wilayat'])) ?></span><?php endif; ?>
      </div>
    </div>
  </div>
  <p class="small muted"><?= e(expert_evidence($x['expert_level'])) ?></p>
  <?php if (trim((string)$x['expert_bio'])!==''): ?><div class="prose" dir="auto"><?= post_text('expert.expert_bio',$id,$x['expert_bio'],true) ?></div><?php endif; ?>
  <?= expert_booking_chips($x) ?>
  <div class="xb-actions">
    <?php if ($id!==$uid): ?><a class="btn" href="<?= e(url('/growers/'.$id.'/request')) ?>"><?= icon('calendar') ?><?= e(L('احجز استشارة','Book an expert')) ?></a>
    <?php else: ?><a class="btn" href="<?= e(url('/quotes')) ?>"><?= icon('calendar') ?><?= e(L('حجوزاتي','My bookings')) ?></a><?php endif; ?>
    <?php if ($ratingDue): ?><a class="btn ghost" href="<?= e(url('/quotes/'.(int)$ratingDue.'#rate')) ?>"><?= e(L('قيّم الخبير','Rate this expert')) ?></a>
    <?php else: ?><a class="link" href="<?= e(url('/ask')) ?>"><?= e(L('اسأل المجتمع مجاناً','Ask the community for free')) ?></a><?php endif; ?>
  </div>
  <p class="muted small"><?= e(L('يمكنك تقييم الخبير من صفحة الحجز بعد تأكيد الطرفين إتمام الاستشارة.', 'You can rate this expert from your booking after both sides confirm the consultation is complete.')) ?></p>
</section>
<?php if ($ans || $gs): ?>
<div class="stats card">
  <div><b><?= (int)$stats['answers'] ?></b><small><?= e(L('إجابات','Answers')) ?></small></div>
  <div><b><?= (int)$stats['best'] ?></b><small><?= e(L('أفضل إجابة','Best answers')) ?></small></div>
  <div><b><?= (int)$stats['guides'] ?></b><small><?= e(t('nav_guides')) ?></small></div>
</div>
<?php endif; ?>
<?php if ($ans): ?><section><h2><?= e(L('من إجاباته', 'Recent answers')) ?></h2><div><?php foreach ($ans as $a): ?>
<a class="qrow" href="<?= e(url('/questions/'.$a['question_id'].'#a'.$a['id'])) ?>"><div><h3 dir="auto"><?= post_text('q.title',(int)$a['question_id'],$a['title']) ?></h3><p class="muted small" dir="auto"><?= post_text('a.body',(int)$a['id'],(string)$a['body'],false,120) ?></p></div></a>
<?php endforeach; ?></div></section><?php endif; ?>
<?php if ($gs): ?><section><h2><?= e(L('من أدلته', 'Published guides')) ?></h2><div class="lc"><?php foreach ($gs as $g): ?>
<a href="<?= e(url('/guides/'.$g['slug'])) ?>"><span class="grow"><?= guide_title_html($g) ?></span><span class="end"><?= icon('chev') ?></span></a>
<?php endforeach; ?></div></section><?php endif; ?>
</div>
