<div class="stack solo events">
<?= community_top('events') ?>
<?php
$sections = [
    'featured' => [L('فعاليات مميزة','Featured events'), $featured],
    'ongoing' => [L('فعاليات جارية في عُمان','Under way in Oman'), $ongoing],
    'upcoming' => [L('الفعاليات القادمة','Upcoming events'), $upcoming],
    'gulf' => [L('فعاليات خليجية','Around the Gulf'), $gulf],
    'past' => [L('الفعاليات السابقة','Past events'), $past],
];
$active=$ongoing || $upcoming || $gulf || $featured;
if ($active && ($total || $gulf || $ongoing)): ?>
<nav class="calendar-nav" aria-label="<?= e(L('الفعاليات','Events')) ?>">
    <?php foreach ($sections as $key=>[$title,$items]):
        $size=$key==='past' ? $total : count($items);
        if (!$size) continue; ?>
    <a href="#<?= $key ?>-events"><?= e($title) ?><span><?= $size ?></span></a>
    <?php endforeach; ?>
</nav>
<?php endif;
foreach ($sections as $section => [$heading,$rows]):
    if (!$rows && $section!=='past' && ($section!=='upcoming' || $active)) continue;
    $archive = $section==='past';
    if ($archive): ?>
<div class="event-invite">
    <div><h2><?= e(L('هل تنظم فعالية؟','Hosting an event?')) ?></h2>
    <p><?= e(L('أرسل تفاصيلها لتنشرها إدارة بيدار بعد الموافقة.', 'Send us the details. Your event will appear here after admin approval.')) ?></p></div>
    <a class="btn" href="<?= e(url('/events/new')) ?>"><?= icon('plus') ?><?= e(L('سجّل فعالية','Register an Event')) ?></a>
</div>
<?php if ($mine):
    $states = [
        'pending'=>L('قيد المراجعة','Under review'),
        'approved'=>L('تمت الموافقة','Approved'),
        'rejected'=>L('لم تتم الموافقة','Not approved'),
        'removed'=>L('تمت الإزالة','Removed'),
    ]; ?>
<details id="my-events" class="card"<?= count($mine)<=3 || in_array('pending',array_column($mine,'status'),true) ? ' open' : '' ?>>
    <summary><?= e(L('طلبات نشر فعالياتي','My event submissions')) ?></summary>
    <ul class="rows">
    <?php foreach ($mine as $request): ?>
        <li><div><bdi><?= e($request['title']) ?></bdi><small class="sub"><?= e(fmt_date((int)$request['starts_at'])) ?></small></div>
        <span class="badge<?= $request['status']==='approved' ? ' ok' : '' ?>"><?= e($states[$request['status']] ?? '') ?></span></li>
    <?php endforeach; ?>
    </ul>
</details>
<?php endif; endif; ?>
<section id="<?= $section ?>-events" class="event-list">
    <h2><?= e($heading) ?></h2>
    <?php if (!$rows): ?>
    <p class="event-empty"><?= icon('calendar') ?><?= e($archive ? L('لا توجد فعاليات سابقة حتى الآن.', 'No past events yet.') : L('لا فعاليات قادمة حالياً.', 'No upcoming events right now.')) ?></p>
    <?php endif; ?>
    <?php foreach ($rows as $x):
        if (!empty($x['edition'])) {
            echo view('calendar_entry',compact('x','archive'));
            continue;
        }
        $id = (int)$x['id'];
        $start = (int)$x['starts_at'];
        $end = (int)$x['ends_at'];
        $registration = $x['registration_url'];
        $website = $x['website']!==$registration ? $x['website'] : '';
        $showAttendees = $x['is_organiser'] && $registration==='';
        $multiDay = $end>$start && date('Y-m-d',$end)!==date('Y-m-d',$start);
        $body = pick($x,'body');
    ?>
    <article id="event-<?= $id ?>" class="event-entry">
        <time class="event-date" datetime="<?= e(date($x['has_time'] ? 'c' : 'Y-m-d',$start)) ?>" aria-label="<?= e(fmt_date($start)) ?>">
            <strong><?= e(date('j',$start)) ?></strong>
            <span><?= e(month_name((int)date('n',$start))) ?></span>
            <small><?= e(date('Y',$start)) ?></small>
        </time>
        <div class="event-main">
            <h3 dir="auto"><?= post_text('event.title',$id,pick($x,'title')) ?></h3>
            <?php if ($x['organiser']!==''): ?><p class="event-host"><bdi><?= e($x['organiser']) ?></bdi></p><?php endif; ?>
            <?php if ($x['place']!=='' || $x['has_time'] || $multiDay): ?>
            <div class="event-meta">
                <?php if ($x['place']!==''): ?><span><?= icon('pin') ?><bdi><?= post_text('event.place',$id,$x['place']) ?></bdi></span><?php endif; ?>
                <?php if ($x['has_time']): ?><span><?= icon('clock') ?><bdi dir="ltr"><?= e(date('H:i',$start)) ?> GST</bdi></span><?php endif; ?>
                <?php if ($multiDay): ?><span><?= icon('calendar') ?><?= e(sprintf(L('حتى %s','Until %s'),fmt_date($end))) ?></span><?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if ($body!==''): ?>
            <?php if ($archive): ?><details class="more"><summary><?= e(L('تفاصيل الفعالية','Event details')) ?></summary><?php endif; ?>
            <div class="event-description" dir="auto"><?= post_text('event.body',$id,$body,true) ?></div>
            <?php if ($archive): ?></details><?php endif; ?>
            <?php endif; ?>
            <?php if (!$archive || $website!=='' || $showAttendees): ?>
            <div class="event-actions">
                <?php if (!$archive): ?>
                    <?php if ($registration!==''): ?>
                    <a class="btn small" href="<?= e($registration) ?>" target="_blank" rel="noopener noreferrer nofollow ugc"><?= e(L('سجّل للحضور','Register')) ?><?= icon('world') ?><bdi class="sr"><?= e(parse_url($registration,PHP_URL_HOST)) ?></bdi></a>
                    <?php else: ?>
                    <a class="btn small<?= $x['registered']?' ghost':'' ?>" href="<?= e(url('/events/register?id='.$id)) ?>">
                        <?php if ($x['registered']): ?><?= icon('check') ?><?= e(L('إدارة تسجيلي','Manage registration')) ?>
                        <?php else: ?><?= e(L('سجّل للحضور','Register')) ?><?php endif; ?>
                    </a>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($website!==''): ?>
                <a class="link" dir="ltr" href="<?= e($website) ?>" target="_blank" rel="noopener noreferrer nofollow ugc"><?= icon('world') ?><?= e(parse_url($website,PHP_URL_HOST)) ?></a>
                <?php endif; ?>
                <?php if ($showAttendees): ?>
                <a class="link" href="<?= e(url('/events/attendees?id='.$id)) ?>"><?= icon('community') ?><?= e(L('عرض المسجلين','View attendees')) ?></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </article>
    <?php endforeach; ?>
    <?php if ($archive) echo $pastPager; ?>
</section>
<?php endforeach; ?>
</div>
