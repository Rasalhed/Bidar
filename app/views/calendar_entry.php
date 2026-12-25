<?php
[$palette,$main,$accent]=calendar_art($x['art']);
$start=(int)$x['starts_at'];
$end=(int)$x['ends_at'];
$id=(int)$x['id'];
$website=$x['website'];
$waterWeek=$x['edition']==='oman-water-27';
// Keep the two editorial translations intact. Other readers use the same
// on-demand translation system as community events.
$display=static fn(string $field,string $value): string=>in_array(lang(),['ar','en'],true)
    ? e($value) : post_text('event.'.$field,$id,$value);
$label=$archive ? L('مصدر الفعالية','Event source') : L('معلومات الفعالية','Event information');
?>
<article id="event-<?= $id ?>" class="event-entry calendar-entry" aria-labelledby="edition-<?= $id ?>">
    <header class="calendar-banner banner-<?= $waterWeek?'water-week':e($palette) ?>">
        <div class="calendar-caption">
            <div class="calendar-kicker">
                <span><?= e(calendar_country($x['country'])) ?></span>
                <time datetime="<?= e(date('Y-m-d',$start)) ?>"><?= e(calendar_span($start,$end)) ?></time>
            </div>
            <h3 dir="auto" id="edition-<?= $id ?>"><?= $display('title',pick($x,'title')) ?></h3>
        </div>
        <div class="calendar-illustration" aria-hidden="true">
            <?php if (!$waterWeek): ?>
            <?php if ($accent!=='') echo botanical($accent); ?>
            <?php if ($main==='fish'): ?>
            <svg class="calendar-fish" viewBox="0 0 180 145" fill="none">
                <path d="M5 119q14-11 28 0t28 0t28 0t28 0t28 0t28 0M31 132q14-10 28 0t28 0t28 0t28 0" stroke="#329894" stroke-width="3"/>
                <g transform="rotate(-12 90 65)">
                    <path d="M68 44Q106 0 114 14l-4 36M78 97l20 16 9-27" fill="#1F6668"/>
                    <path d="M11 66Q53 6 134 59l33-24-6 34 4 32-32-23Q47 123 11 66" fill="#236C72"/>
                    <path d="M13 67Q48 51 132 68L154 92l-21-14Q47 123 13 67" fill="#8DC3B0"/>
                    <path d="M15 69q49 18 118 5Q55 116 15 69" fill="#FCF5D9"/>
                    <circle cx="34" cy="58" r="6" fill="#FCECB4"/><circle cx="33" cy="58" r="3" fill="#143F40"/>
                    <path d="M51 43q17 17-1 37M73 46l7 11m6-11 7 11m7-8 6 10m7-6 6 8" stroke="#AAD0BF" stroke-width="3"/>
                </g>
            </svg>
            <?php elseif ($main==='drop'): ?>
            <svg class="calendar-drop" viewBox="0 0 150 150" fill="none">
                <path d="M74 7C59 38 28 60 28 91a46 46 0 1 0 92 0C120 61 90 39 74 7" fill="#16798A"/>
                <path d="M29 87Q45 67 72 81T120 78C132 153 19 157 29 87" fill="#67B6B6"/>
                <path d="M38 106Q60 82 83 97T119 94Q103 161 38 106" fill="#9FD8CD"/>
                <path d="M50 61q-13 20-9 33" stroke="#EEFFF9" stroke-width="6" stroke-linecap="round"/>
            </svg>
            <?php else: echo botanical($main); endif; endif; ?>
        </div>
    </header>
    <div class="calendar-info">
        <div class="event-meta">
            <span><?= icon('pin') ?><bdi><?= $display('place',$x['place']) ?></bdi></span>
            <?php if ($x['has_time']): ?><span><?= icon('clock') ?><bdi dir="ltr"><?= e(date('H:i',$start)) ?> GST</bdi></span><?php endif; ?>
        </div>
        <div class="event-description" dir="auto"><?= $display('body',pick($x,'body')) ?></div>
        <div class="event-actions">
            <?php if (!$archive && $x['registration_url']): ?>
            <a class="btn small" href="<?= e($x['registration_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(L('سجّل للحضور','Register')) ?><?= icon('world') ?></a>
            <?php endif; ?>
            <?php if ($website): ?>
            <a class="link" href="<?= e($website) ?>" target="_blank" rel="noopener noreferrer"><?= icon('world') ?>
                <?= e($label) ?><bdi dir="ltr"><?= e(preg_replace('/^www\./i','',parse_url($website,PHP_URL_HOST))) ?></bdi>
            </a>
            <?php endif; ?>
        </div>
    </div>
</article>
