<?php
$edition=calendar_editions()[$x['edition']]??[];
$image=$edition['image']??'';
[$actionUrl,$actionLabel]=calendar_action($x,$archive);
$start=(int)$x['starts_at'];
$end=(int)$x['ends_at'];
$id=(int)$x['id'];
$website=$x['website']===$actionUrl ? '' : $x['website'];
$waterWeek=$x['edition']==='oman-water-27';
$banner=$waterWeek ? 'water-week' : calendar_palette($x['art']);
$brand=match (true) {
    !empty($edition['image_banner'])=>' brand-wide',
    !empty($edition['image_poster'])=>' brand-poster',
    !empty($edition['image_dark'])=>' brand-dark',
    default=>'',
};
// Keep the two editorial translations intact. Other readers use the same
// on-demand translation system as community events.
$display=static fn(string $field,string $value): string=>in_array(lang(),['ar','en'],true)
    ? e($value) : post_text('event.'.$field,$id,$value);
$label=$archive ? L('مصدر الفعالية','Event source') : L('معلومات الفعالية','Event information');
?>
<article id="event-<?= $id ?>" class="event-entry calendar-entry" aria-labelledby="edition-<?= $id ?>">
    <a class="calendar-banner banner-<?= e($banner) ?>" href="<?= e($actionUrl ?: $website) ?>"
       target="_blank" rel="noopener noreferrer" aria-labelledby="edition-<?= $id ?> <?= $actionUrl?'action':'info' ?>-<?= $id ?>">
        <div class="calendar-caption">
            <div class="calendar-kicker">
                <span><?= e(calendar_country($x['country'])) ?></span>
                <time datetime="<?= e(date('Y-m-d',$start)) ?>"><?= e(calendar_span($start,$end)) ?></time>
            </div>
            <h3 dir="auto" id="edition-<?= $id ?>"><?= $display('title',pick($x,'title')) ?></h3>
        </div>
        <?php if ($waterWeek): ?>
        <div class="water-week-logo" aria-hidden="true"></div>
        <?php elseif ($image!==''): ?>
        <div class="calendar-brand<?= $brand ?>">
            <img src="<?= e(asset('img/events/'.$image)) ?>" alt="" loading="lazy" decoding="async">
        </div>
        <?php endif; ?>
    </a>
    <div class="calendar-info">
        <div class="event-meta">
            <span><?= icon('pin') ?><bdi><?= $display('place',$x['place']) ?></bdi></span>
            <?php if ($x['has_time']): ?><span><?= icon('clock') ?><bdi dir="ltr"><?= e(date('H:i',$start)) ?> GST</bdi></span><?php endif; ?>
        </div>
        <div class="event-description" dir="auto"><?= $display('body',pick($x,'body')) ?></div>
        <div class="event-actions">
            <?php if ($actionUrl): ?>
            <a id="action-<?= $id ?>" class="btn small" href="<?= e($actionUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e($actionLabel) ?><?= icon('world') ?></a>
            <?php endif; ?>
            <?php if ($website): ?>
            <a id="info-<?= $id ?>" class="link" href="<?= e($website) ?>" target="_blank" rel="noopener noreferrer"><?= icon('world') ?>
                <?= e($label) ?><bdi dir="ltr"><?= e(preg_replace('/^www\./i','',parse_url($website,PHP_URL_HOST))) ?></bdi>
            </a>
            <?php endif; ?>
        </div>
    </div>
</article>
