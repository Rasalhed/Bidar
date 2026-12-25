<?php
declare(strict_types=1);

// A public profile is a published user record, never the pending application.
// Aggregate once per expert and count only the matching client's completed jobs.
function expert_directory_rows(?int $id = null): array
{
    return all("SELECT u.id,u.name,u.wilayat,u.expert_title,u.expert_level,u.expert_specialties,u.expert_bio,
            u.expert_level AS approved_level,
            COALESCE((SELECT v FROM user_prefs WHERE user_id=u.id AND k='founding_expert'),'') AS founding_expert,
            scores.rating,COALESCE(scores.nrev,0) AS nrev
        FROM users u LEFT JOIN (
            SELECT r.expert_id,AVG(r.rating) AS rating,COUNT(*) AS nrev
            FROM reviews r JOIN quotes q ON q.id=r.quote_id AND q.expert_id=r.expert_id AND q.user_id=r.user_id
            WHERE q.status='done' AND q.client_done=1 AND q.expert_done=1 AND q.user_id<>q.expert_id AND r.rating BETWEEN 1 AND 5
            GROUP BY r.expert_id
        ) scores ON scores.expert_id=u.id
        WHERE ".approved_expert_sql()
        .($id===null ? '' : ' AND u.id=?')
        ." ORDER BY (u.expert_level='certified') DESC,COALESCE(scores.rating,0) DESC,COALESCE(scores.nrev,0) DESC,u.name,u.id",
        $id===null ? [] : [$id]);
}

function expert_booking_tags(string $text): array
{
    $tags=[];
    foreach (preg_split('/[,،\r\n]+/u',$text) ?: [] as $tag) {
        $name=trim($tag);
        if ($name!=='') $tags[plain($name)] ??= $name;
    }
    return array_values($tags);
}

function expert_directory_filter(array $rows,string $query,string $tag,string $wilayat): array
{
    $words=preg_split('/\s+/u',trim($query),-1,PREG_SPLIT_NO_EMPTY) ?: [];
    $groups=array_map('expand_terms',$words);
    return array_values(array_filter($rows,static function($x) use($groups,$tag,$wilayat) {
        if ($wilayat!=='' && $x['wilayat']!==$wilayat) return false;
        if ($tag!=='' && !in_array(plain($tag),array_map('plain',expert_booking_tags($x['expert_specialties'])),true)) return false;
        $area=wilayats()[$x['wilayat']] ?? [];
        $text=implode(' ',[$x['name'],$x['expert_title'],$x['expert_specialties'],$x['expert_bio'],...$area]);
        foreach ($groups as $terms) if (!has_word($text,$terms)) return false;
        return true;
    }));
}

function expert_booking_badge(array $x): string
{
    if (!is_expert($x)) return '';
    $badge = '<span class="badge ok">'.icon('shield').e(expert_level_name($x['expert_level'])).'</span>';
    $id = (int)($x['uid'] ?? $x['user_id'] ?? $x['aid'] ?? $x['id']);
    if (($x['founding_expert'] ?? pref($id,'founding_expert'))==='1') {
        $badge .= ' <span class="founding-badge">'.icon('leaf').e(L('خبير مؤسس','Founding expert')).'</span>';
    }
    return $badge;
}

function expert_booking_rating(array $x): string
{
    $n=(int)$x['nrev'];
    if (!$n) return '<span class="xb-unrated">'.e(L('لا توجد تقييمات بعد','No ratings yet')).'</span>';
    $count=$n===1 ? L('تقييم واحد','1 rating') : sprintf(L('عدد التقييمات %d','%d ratings'),$n);
    return '<span class="xb-score"><bdi dir="ltr">★ '.e(number_format((float)$x['rating'],1)).' / 5</bdi> · '.e($count).'</span>';
}

function expert_booking_chips(array $x): string
{
    $tags=expert_booking_tags($x['expert_specialties']);
    if (!$tags) return '';
    $parts=[];
    foreach ($tags as $index=>$name) {
        $parts[]='<a class="xb-tag" dir="auto" href="'.e(url('/experts?tag='.rawurlencode($name))).'">'.post_text('expert.tag'.$index,(int)$x['id'],$name).'</a>';
    }
    return '<div class="xb-tags">'.implode('',$parts).'</div>';
}

function expert_card(array $x): string
{
    $id=(int)$x['id'];
    $profile=e(url('/expert/'.$id));
    $bio=trim((string)$x['expert_bio']);
    $mine=(int)(current_user()['id'] ?? 0)===$id;
    ob_start(); ?>
<article class="xb-card">
  <div class="xb-who">
    <span class="av g" aria-hidden="true"><?= e(initial($x['name'])) ?></span>
    <a class="xb-name" href="<?= $profile ?>"><div><strong><?= e($x['name']) ?></strong> <?= expert_booking_badge($x) ?></div>
    <?php if ($x['expert_title']!==''): ?><span class="sub" dir="auto"><?= post_text('expert.expert_title',$id,$x['expert_title']) ?></span><?php endif; ?></a>
  </div>
  <p class="small muted"><?= e(expert_evidence($x['expert_level'])) ?></p>
  <div class="xb-meta"><?= expert_booking_rating($x) ?>
    <?php if ($x['wilayat']!==''): ?><span class="inline"><?= icon('pin') ?><?= e(wilayat_name($x['wilayat'])) ?></span><?php endif; ?>
  </div>
  <?php if ($bio!==''): ?><p dir="auto"><?= post_text('expert.expert_bio',$id,$x['expert_bio'],false,200) ?></p><?php endif; ?>
  <?= expert_booking_chips($x) ?>
  <div class="xb-actions">
    <a class="link" href="<?= $profile ?>"><?= e(L('الملف الشخصي','View profile')) ?></a>
    <?php if (!$mine): ?><a class="btn small" href="<?= e(url('/growers/'.$id.'/request')) ?>"><?= icon('calendar') ?><?= e(L('احجز استشارة','Book an expert')) ?></a>
    <?php else: ?><a class="btn small" href="<?= e(url('/quotes')) ?>"><?= e(L('حجوزاتي','My bookings')) ?></a><?php endif; ?>
  </div>
</article>
<?php return ob_get_clean();
}

function expert_booking_eligible(int $eid,int $uid): bool
{
    return $eid!==$uid && (bool)val("SELECT 1 FROM users u WHERE u.id=? AND ".approved_expert_sql(),[$eid]);
}

function expert_booking_request(int $eid,int $uid,string $job,string $wilayat): int
{
    // Recheck the approved account when writing, even after a stale page load.
    $st=q("INSERT INTO quotes (expert_id,user_id,job,wilayat,status,created_at)
        SELECT id,?,?,?,'open',? FROM users u WHERE u.id=? AND u.id<>? AND ".approved_expert_sql(),
        [$uid,$job,$wilayat,now(),$eid,$uid]);
    return $st->rowCount()===1 ? (int)db()->lastInsertId() : 0;
}

// Only the client can rate a consultation, once both parties confirmed it.
// The UNIQUE constraint on quote_id resolves duplicate submissions across tabs.
function expert_booking_review(int $id,int $uid,string $rating,string $comment): bool
{
    if (!preg_match('/^[1-5]$/D',$rating)) return false;
    try {
        return q("INSERT INTO reviews (quote_id,user_id,expert_id,rating,body,created_at)
            SELECT q.id,q.user_id,q.expert_id,?,?,? FROM quotes q JOIN users e ON e.id=q.expert_id
            WHERE q.id=? AND q.user_id=? AND q.expert_id<>q.user_id AND q.status='done'
            AND q.expert_done=1 AND q.client_done=1 AND ".approved_expert_sql('e'),
            [(int)$rating,clip($comment,500),now(),$id,$uid])->rowCount()===1;
    } catch (PDOException $e) {
        if ((string)$e->getCode()==='23000' && val('SELECT 1 FROM reviews WHERE quote_id=?',[$id])) return false;
        throw $e;
    }
}

// Match both the actor and the current state in every write. Repeated
// requests and responses to an expired offer cannot reopen a booking.
function expert_booking_transition(int $id,int $uid,string $action,string $price='',string $date=''): bool
{
    $active=" AND user_id<>expert_id AND expert_id IN (SELECT u.id FROM users u WHERE ".approved_expert_sql().")";
    if ($action==='quote') {
        if (trim($price)==='' || trim($date)==='') return false;
        return q("UPDATE quotes SET price_text=?,date_text=?,status='quoted'
            WHERE id=? AND expert_id=? AND status='open'".$active,[clip($price,80),clip($date,80),$id,$uid])->rowCount()===1;
    }
    if ($action==='accept') {
        return q("UPDATE quotes SET status='agreed' WHERE id=? AND user_id=? AND status='quoted'".$active,[$id,$uid])->rowCount()===1;
    }
    if ($action==='decline') {
        return q("UPDATE quotes SET status='declined' WHERE id=? AND (expert_id=? OR user_id=?) AND status IN ('open','quoted')",
            [$id,$uid,$uid])->rowCount()===1;
    }
    if ($action==='done') {
        foreach (['expert'=>'client','client'=>'expert'] as $side=>$other) {
            $actor=$side==='expert'?'expert_id':'user_id';
            if (q("UPDATE quotes SET status=CASE WHEN {$other}_done=1 THEN 'done' ELSE 'agreed' END,{$side}_done=1
                WHERE id=? AND {$actor}=? AND status='agreed' AND {$side}_done=0".$active,[$id,$uid])->rowCount()===1) return true;
        }
    }
    return false;
}
