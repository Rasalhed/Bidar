<?php
declare(strict_types=1);

// Increase for each new batch. The schema lock and transaction cover publication
// and the marker together, including upgrades of already installed sites.
const EVENT_CALENDAR_VERSION = 2;

function calendar_editions(): array
{
    static $editions;
    if (isset($editions)) return $editions;
    $editions=[];
    foreach (['oman','harvest','expos','gulf'] as $set) {
        $rows=require __DIR__.'/calendar_'.$set.'.php';
        if (array_intersect_key($editions,$rows)) throw new LogicException('Duplicate calendar edition');
        $editions+=$rows;
    }
    return $editions;
}

function seed_calendar(): void
{
    $known=array_column(all('SELECT edition,event_id FROM event_editions'),'event_id','edition');
    foreach (calendar_editions() as $key=>$entry) {
        if (array_key_exists($key,$known)) {
            // Refresh editorial destinations in place. Keep featured flags,
            // member submissions and the null IDs of removed editions intact.
            $id=(int)$known[$key];
            if ($id) {
                $registration=$entry['registration']??'';
                q('UPDATE event_details SET website=?,registration_url=? WHERE event_id=?',[$entry['url'],$registration,$id]);
                q('UPDATE events SET link=? WHERE id=?',[strlen($registration)<=255 ? $registration : '',$id]);
            }
            continue;
        }
        [$day,$last]=$entry['dates'];
        $times=event_times(['date'=>$day,'end_date'=>$last,'time'=>$entry['time']??'']);
        [$ar,$en]=$entry['title'];
        // Preserve existing community posts, their registration settings and
        // attendee lists if an organiser already published the same edition.
        if (val('SELECT 1 FROM events e LEFT JOIN event_details d ON d.event_id=e.id
            WHERE e.starts_at BETWEEN ? AND ? AND (e.title_ar=? OR e.title_en=? OR d.website=? OR e.link=?)',
            [strtotime($day),strtotime($day.' 23:59:59'),$ar,$en,$entry['url'],$entry['url']])) continue;
        $id=event_publish($times+[
            'title_ar'=>$ar,'title_en'=>$en,'body_ar'=>$entry['body'][0],'body_en'=>$entry['body'][1],
            'organiser'=>'','place'=>$entry['place'][1],'website'=>$entry['url'],
            'registration_url'=>$entry['registration']??'',
        ],false);
        q('INSERT INTO event_editions (edition,event_id,country,art,place_ar) VALUES (?,?,?,?,?)',
            [$key,$id,$entry['country'],$entry['art'],$entry['place'][0]]);
    }
    set_setting('event_calendar_v',(string)EVENT_CALENDAR_VERSION);
}

function calendar_country(string $code): string
{
    return match ($code) {
        'OM'=>L('عُمان','Oman'),
        'AE'=>L('الإمارات','UAE'),
        'QA'=>L('قطر','Qatar'),
        'SA'=>L('السعودية','Saudi Arabia'),
        default=>$code,
    };
}

function calendar_palette(string $art): string
{
    return match ($art) {
        'bee','date','feed','mango','turmeric'=>'gold',
        'food','market','pomegranate'=>'rust',
        'tech','fish','water'=>'blue',
        'grape','rose'=>'plum',
        default=>'green',
    };
}

// Only attendee registration is a booking. A mailing list or expression of
// interest must stay distinct, and neither action is offered after the event.
function calendar_action(array $event,bool $archive): array
{
    if (!$archive) {
        if ($event['registration_url']!=='') return [$event['registration_url'],L('سجّل للحضور','Register')];
        $interest=event_url(calendar_editions()[$event['edition']]['interest']??'');
        if ($interest!=='') return [$interest,L('سجّل اهتمامك','Register interest')];
    }
    return ['',''];
}

function calendar_span(int $start,int $end): string
{
    if (date('Ymd',$start)===date('Ymd',$end)) return fmt_date($start);
    if (date('Ym',$start)===date('Ym',$end)) return date('j',$start).'–'.fmt_date($end);
    $first=date('Y',$start)===date('Y',$end) ? date('j',$start).' '.month_name((int)date('n',$start)) : fmt_date($start);
    return $first.' – '.fmt_date($end);
}
