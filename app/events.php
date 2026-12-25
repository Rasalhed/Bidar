<?php
declare(strict_types=1);

require_once __DIR__.'/event_calendar.php';

// Pending applications are private. Only the admin publishing step writes to
// events, so the same boundary protects group pages and public translations.
// Legacy rows have only a date at Oman midnight and last through that day.
const EVENT_END_SQL = 'CAST(COALESCE(d.ends_at,e.starts_at+86399) AS SIGNED)';
const EVENT_SELECT = 'SELECT e.*,b.edition,b.art,b.country,b.place_ar,d.organiser,d.website,COALESCE(d.registration_url,e.link) AS registration_url,
    '.EVENT_END_SQL.' AS ends_at,COALESCE(d.has_time,0) AS has_time,COALESCE(d.featured,0) AS featured';
const EVENT_JOIN = ' FROM events e LEFT JOIN event_details d ON d.event_id=e.id
    LEFT JOIN event_editions b ON b.event_id=e.id ';

function event_url(string $url): string
{
    if ($url==='' || strlen($url)>1000 || str_contains($url,'\\') || !filter_var($url,FILTER_VALIDATE_URL)) return '';
    $p=parse_url($url);
    if (!$p || empty($p['host']) || isset($p['user']) || isset($p['pass'])
        || !in_array(strtolower($p['scheme']??''),['http','https'],true)) return '';
    return $url;
}

function event_row(array $r): array
{
    $r['organiser']=(string)$r['organiser'];
    if (lang()==='ar' && !empty($r['place_ar'])) $r['place']=$r['place_ar'];
    foreach (['website','registration_url'] as $field) $r[$field]=event_url((string)$r[$field]);
    return $r;
}

function event_pending(): array
{
    return array_map('event_row',all("SELECT s.*,u.name AS applicant FROM event_submissions s
        JOIN users u ON u.id=s.user_id WHERE s.status='pending' ORDER BY s.created_at,s.id"));
}

function event_admin_rows(): array
{
    return array_map('event_row',all(EVENT_SELECT.',(SELECT COUNT(*) FROM event_registrations r WHERE r.event_id=e.id) AS attendee_count'
        .EVENT_JOIN.' ORDER BY e.starts_at,e.id'));
}

function event_fields(bool $admin=false): array
{
    $keys=['place','organiser','date','time','end_date','website','registration_url'];
    $v=[];
    foreach (array_merge($keys,$admin ? ['title_ar','title_en','body_ar','body_en'] : ['title','body']) as $k) {
        $v[$k]=post($admin && $k==='registration_url' ? 'link' : $k);
    }
    return $v;
}

function event_validate(array $v, bool $admin=false): array
{
    $err=[];
    $limits=['organiser'=>[$admin?0:2,120], 'place'=>[$admin?0:2,160]];
    if ($admin) {
        $limits+=['title_ar'=>[0,200],'title_en'=>[0,200],'body_ar'=>[0,1500],'body_en'=>[0,1500]];
        if ($v['title_ar']==='' && $v['title_en']==='') $err['title_en']=t('err_title_len');
    } else $limits+=['title'=>[3,200],'body'=>[10,1500]];
    foreach ($limits as $k=>[$min,$max]) {
        $s=$v[$k];
        if (!mb_check_encoding($s,'UTF-8') || mb_strlen($s)<$min || mb_strlen($s)>$max
            || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$s)) {
            $err[$k]=sprintf(L('اكتب من %d إلى %d حرفاً.', 'Enter %d to %d characters.'),$min,$max);
        }
    }
    if (!garden_date_ok($v['date']) || (!$admin && $v['date']<date('Y-m-d'))
        || (db_driver()==='mysql' && $v['date']>'2038-01-18')) {
        $err['date']=L('اختر تاريخ بدء صالحاً.', 'Choose a valid start date.');
    }
    if ($v['end_date']!=='' && (!garden_date_ok($v['end_date']) || $v['end_date']<$v['date'])) {
        $err['end_date']=L('اختر تاريخ انتهاء يوافق تاريخ البدء أو يليه.', 'Choose an end date on or after the start date.');
    }
    if ($v['time']!=='' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$v['time'])) {
        $err['time']=L('أدخل وقت بدء صالحاً.', 'Enter a valid start time.');
    }
    foreach (['website','registration_url'] as $field) {
        if ($v[$field]!=='' && event_url($v[$field])==='') {
            $err[$field]=L('أدخل رابطاً كاملاً يبدأ بـ https:// أو http://.', 'Enter a full https:// or http:// link.');
        }
    }
    return $err;
}

function event_times(array $v): array
{
    // Asia/Muscat is the application time zone. End dates are inclusive.
    return ['starts_at'=>strtotime($v['date'].' '.($v['time'] ?: '00:00')),
        'ends_at'=>strtotime(($v['end_date'] ?: $v['date']).' 23:59:59'),'has_time'=>(int)($v['time']!=='')];
}

function event_submit(int $uid,array $v): void
{
    $v=event_times($v)+$v;
    garden_tx(function() use ($uid,$v) {
        garden_require(!val("SELECT 1 FROM event_submissions WHERE user_id=? AND title=? AND starts_at=?
            AND status IN ('pending','approved')",[$uid,$v['title'],$v['starts_at']]),
            L('سبق أن أرسلت هذه الفعالية.', 'You already submitted this event.'));
        $key='event:'.$uid;
        garden_require(throttle_count($key,3600)<10,t('err_toomany'));
        throttle_hit($key);
        q('INSERT INTO event_submissions (user_id,title,body,organiser,place,website,registration_url,starts_at,ends_at,has_time,created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)',[$uid,$v['title'],$v['body'],$v['organiser'],$v['place'],$v['website'],
                $v['registration_url'],$v['starts_at'],$v['ends_at'],$v['has_time'],now()]);
        foreach (all('SELECT id FROM users WHERE is_admin=1 AND banned=0') as $admin) {
            notify((int)$admin['id'],'events',['فعالية بانتظار المراجعة','Event awaiting review'],$v['title'],'/admin?tab=events');
        }
    });
}

function h_event_apply(): void
{
    $user=require_login();
    $v=event_fields();
    $err=[];
    if (is_post()) {
        csrf_check();
        $err=event_validate($v);
        if (!$err) {
            try {
                event_submit((int)$user['id'],$v);
                flash('ok',L('أُرسلت فعاليتك إلى الإدارة للمراجعة.', 'Your event was sent to the admin for review.'));
                redirect('/events#my-events');
            } catch (DomainException $e) { $err[]=$e->getMessage(); }
        }
    }
    page(L('سجّل فعالية','Register an Event'),view('event_apply',compact('v','err')),['noindex'=>true,'back'=>'/events']);
}

// Called only inside the administrator's transaction. Keep old event links
// readable, and store the complete registration URL separately for new rows.
function event_publish(array $v,bool $featured): int
{
    $ar=$v['title_ar']??$v['title']??'';
    $en=$v['title_en']??$v['title']??'';
    $id=ins('INSERT INTO events (title_ar,title_en,body_ar,body_en,starts_at,place,link,created_at) VALUES (?,?,?,?,?,?,?,?)',
        [$ar!==''?$ar:$en,$en!==''?$en:$ar,$v['body_ar']??$v['body'],$v['body_en']??$v['body'],$v['starts_at'],
        $v['place'],strlen($v['registration_url'])<=255 ? $v['registration_url'] : '',now()]);
    q('INSERT INTO event_details (event_id,organiser,website,registration_url,ends_at,has_time,featured) VALUES (?,?,?,?,?,?,?)',
        [$id,$v['organiser'],$v['website'],$v['registration_url'],$v['ends_at'],$v['has_time'],(int)($featured && $v['ends_at']>=now())]);
    return $id;
}

function event_admin_action(array $admin,string $act,int $id): void
{
    garden_require(!empty($admin['is_admin']) && empty($admin['banned']),t('err_403'));
    $featured=post('featured')==='1';
    $stale=L('تغيّرت حالة الفعالية. حدّث الصفحة.', 'The event status changed. Refresh the page.');
    garden_tx(function() use ($admin,$act,$id,$featured,$stale) {
        if ($act==='event_new') {
            $v=event_fields(true);
            $errors=event_validate($v,true);
            if ($errors) throw new DomainException(reset($errors));
            event_publish(event_times($v)+$v,$featured);
            return;
        }
        if ($act==='event_approve' || $act==='event_reject') {
            $approve=$act==='event_approve';
            // Claim once before publishing, including simultaneous reviews.
            garden_require(q("UPDATE event_submissions SET status=?,decided_by=?,decided_at=? WHERE id=? AND status='pending'",
                [$approve?'approved':'rejected',$admin['id'],now(),$id])->rowCount()===1,$stale);
            $r=one('SELECT s.*,u.banned FROM event_submissions s JOIN users u ON u.id=s.user_id WHERE s.id=?',[$id]);
            garden_require((bool)$r,$stale);
            if ($approve) {
                garden_require(!$r['banned'] && $r['ends_at']>=now(),$stale);
                $eventId=event_publish($r,$featured);
                q('UPDATE event_submissions SET event_id=? WHERE id=?',[$eventId,$id]);
            }
            notify((int)$r['user_id'],'events',$approve ? ['تم قبول فعاليتك','Your event was approved']
                : ['لم تتم الموافقة على فعاليتك','Your event was not approved'],$r['title'],
                $approve ? '/events#event-'.$eventId : '/events#my-events');
            return;
        }
        garden_require(in_array($act,['event_del','event_feature'],true),t('err_403'));
        $row=one(EVENT_SELECT.EVENT_JOIN.' WHERE e.id=?'.(db_driver()==='mysql'?' FOR UPDATE':''),[$id]);
        garden_require((bool)$row,$stale);
        if ($act==='event_feature') {
            garden_require(!$featured || $row['ends_at']>=now(),$stale);
            if (val('SELECT 1 FROM event_details WHERE event_id=?',[$id])) {
                q('UPDATE event_details SET featured=? WHERE event_id=?',[(int)$featured,$id]);
            } else {
                q('INSERT INTO event_details (event_id,ends_at,featured) VALUES (?,?,?)',[$id,$row['ends_at'],(int)$featured]);
            }
            return;
        }
        q("UPDATE event_submissions SET status='removed' WHERE event_id=?",[$id]);
        q('DELETE FROM event_registrations WHERE event_id=?',[$id]);
        q('UPDATE event_editions SET event_id=NULL WHERE event_id=?',[$id]);
        q('DELETE FROM event_details WHERE event_id=?',[$id]);
        q("DELETE FROM post_translations WHERE kind='event' AND record_id=?",[$id]);
        q('DELETE FROM events WHERE id=?',[$id]);
    });
}

function h_events(): void
{
    $user=current_user();
    $uid=(int)($user['id']??0);
    if ($user) header('Cache-Control: private, no-store');
    $now=now();
    $select=EVENT_SELECT.',r.user_id AS registered,s.user_id AS is_organiser'.EVENT_JOIN."
        LEFT JOIN event_registrations r ON r.event_id=e.id AND r.user_id=?
        LEFT JOIN event_submissions s ON s.event_id=e.id AND s.user_id=? AND s.status='approved'
        WHERE ".EVENT_END_SQL;
    $featured=$ongoing=$upcoming=$gulf=[];
    foreach (all($select.' >= ? ORDER BY e.starts_at,e.id',[$uid,$uid,$now]) as $row) {
        $event=event_row($row);
        if ($row['featured']) $featured[]=$event;
        elseif ($row['edition'] && $row['country']!=='OM') $gulf[]=$event;
        elseif ($row['edition'] && $row['starts_at']<=$now) $ongoing[]=$event;
        else $upcoming[]=$event;
    }
    usort($ongoing,static fn($a,$b)=>$a['ends_at']<=>$b['ends_at']);
    $per=12;
    $total=(int)val('SELECT COUNT(*)'.EVENT_JOIN.' WHERE '.EVENT_END_SQL.' < ?',[$now]);
    $pg=min(page_no(),max(1,(int)ceil($total/$per)));
    $past=array_map('event_row',all($select.' < ? ORDER BY ends_at DESC,e.starts_at DESC,e.id DESC LIMIT '.$per.' OFFSET '.(($pg-1)*$per),[$uid,$uid,$now]));
    $pastPager=pager($total,$pg,$per,url('/events'));
    $pastPager=preg_replace('/(\?p=\d+)"/','$1#past-events"',$pastPager);
    $mine=$uid ? all('SELECT id,title,status,event_id,starts_at FROM event_submissions WHERE user_id=? ORDER BY id DESC',[$uid]) : [];
    page(L('الفعاليات','Events'), view('events',compact('user','featured','ongoing','upcoming','gulf','past','pastPager','mine','total')));
}

function event_for_attendance(int $id,bool $lock=false): ?array
{
    $r=one(EVENT_SELECT.",s.user_id AS owner_id".EVENT_JOIN."
        LEFT JOIN event_submissions s ON s.event_id=e.id AND s.status='approved' WHERE e.id=?"
        .($lock && db_driver()==='mysql'?' FOR UPDATE':''),[$id]);
    if (!$r || $r['edition'] || event_url((string)$r['registration_url'])!=='') return null;
    return event_row($r);
}

function h_event_register(): void
{
    header('Cache-Control: private, no-store');
    $u=require_login();
    $uid=(int)$u['id'];
    $id=(int)qs('id');
    if (is_post()) {
        csrf_check();
        $act=post('act');
        try {
            garden_tx(function() use ($uid,$id,$act) {
                $event=event_for_attendance($id,true);
                garden_require($event && $event['ends_at']>=now(),L('انتهى التسجيل لهذه الفعالية.', 'Registration for this event is closed.'));
                if ($act==='cancel') {
                    q('DELETE FROM event_registrations WHERE event_id=? AND user_id=?',[$id,$uid]);
                } else {
                    garden_require($act==='register',t('err_403'));
                    $sql='INSERT INTO event_registrations (event_id,user_id,created_at) VALUES (?,?,?)';
                    $sql.=db_driver()==='mysql' ? ' ON DUPLICATE KEY UPDATE event_id=VALUES(event_id)' : ' ON CONFLICT(event_id,user_id) DO NOTHING';
                    q($sql,[$id,$uid,now()]);
                }
            });
            flash('ok',$act==='cancel' ? L('أُلغِي تسجيلك.', 'Your registration was cancelled.') : L('تم تأكيد تسجيلك.', 'Your registration is confirmed.'));
        } catch (DomainException $e) { flash('err',$e->getMessage()); }
        redirect('/events#event-'.$id);
    }
    $event=event_for_attendance($id);
    if (!$event || $event['ends_at']<now()) { not_found(); return; }
    $registered=(bool)val('SELECT 1 FROM event_registrations WHERE event_id=? AND user_id=?',[$id,$uid]);
    $title=L('تسجيل الحضور','Event registration');
    page($title,view('event_attendance',compact('event','registered','title','u')),['noindex'=>true,'back'=>'/events#event-'.$id]);
}

function h_event_attendees(): void
{
    header('Cache-Control: private, no-store');
    $u=require_login();
    $id=(int)qs('id');
    $event=event_for_attendance($id);
    if (!$event || (!$u['is_admin'] && (int)$event['owner_id']!==(int)$u['id'])) { not_found(); return; }
    $attendees=all('SELECT u.name,u.email FROM event_registrations a JOIN users u ON u.id=a.user_id
        WHERE a.event_id=? AND u.banned=0 ORDER BY a.created_at,u.id',[$id]);
    $title=L('المسجّلون للحضور','Event attendees');
    page($title,view('event_attendance',compact('event','attendees','title','u')),
        ['noindex'=>true,'back'=>bidar_admin_host()?'/admin?tab=events':'/events#event-'.$id]);
}
