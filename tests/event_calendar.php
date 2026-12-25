<?php
declare(strict_types=1);

(static function (): void {
    $entries=calendar_editions();
    $count=static fn(): int=>(int)val('SELECT COUNT(*) FROM events');
    $before=$count();
    $rows=array_column(all(EVENT_SELECT.EVENT_JOIN.' WHERE b.edition IS NOT NULL'),null,'edition');
    verify(count($rows)===count($entries) && $before>=count($rows),'all calendar editions survived schema migration and repair');
    $links=$dates=$text=$rosters=true;
    foreach ($entries as $key=>$entry) {
        $row=$rows[$key];
        [$first,$last]=$entry['dates'];
        $dates=$dates && $first<=$last && date('Y-m-d',(int)$row['starts_at'])===$first
            && date('Y-m-d H:i:s',(int)$row['ends_at'])===$last.' 23:59:59';
        $links=$links && $row['website']!=='' && event_url($row['website'])===$entry['url']
            && event_url($row['registration_url'])===($entry['registration']??'');
        $rosters=$rosters && event_for_attendance((int)$row['id'])===null;
        $text=$text && !in_array('',[$row['title_ar'],$row['title_en'],$row['place_ar'],$row['place'],$row['body_ar'],$row['body_en']],true)
            && calendar_art($row['art'])[0]!=='';
    }
    verify($links && $dates && $text,'calendar preserves bilingual details, inclusive dates, website links and illustrations');
    verify($rosters,'third-party events cannot collect registrations on Bidar');
    seed_calendar();
    verify($before===$count(),'calendar import is safe to repeat');

    // Exercise a deployment onto a site that already has a matching event,
    // then simulate a removal and another release, within a disposable transaction.
    db()->beginTransaction();
    try {
        $entry=reset($rows);
        $id=(int)$entry['id'];
        q('DELETE FROM event_editions WHERE event_id=?',[$id]);
        seed_calendar();
        verify($before===$count(),'same-day duplicate keeps the existing event in place');
        $removed=(int)next($rows)['id'];
        q('UPDATE event_editions SET event_id=NULL WHERE event_id=?',[$removed]);
        q('DELETE FROM event_details WHERE event_id=?',[$removed]);
        q('DELETE FROM events WHERE id=?',[$removed]);
        seed_calendar();
        verify($count()===$before-1,'subsequent calendar batches respect admin removals');
    } finally {
        db()->rollBack();
    }
})();
