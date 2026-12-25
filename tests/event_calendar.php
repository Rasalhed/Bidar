<?php
declare(strict_types=1);

(static function (): void {
    $entries=calendar_editions();
    $count=static fn(): int=>(int)val('SELECT COUNT(*) FROM events');
    $before=$count();
    $rows=array_column(all(EVENT_SELECT.EVENT_JOIN.' WHERE b.edition IS NOT NULL'),null,'edition');
    verify(count($rows)===count($entries) && $before>=count($rows),'all calendar editions survived schema migration and repair');
    $links=$dates=$text=$rosters=$artwork=$actions=true;
    foreach ($entries as $key=>$entry) {
        $row=$rows[$key];
        [$first,$last]=$entry['dates'];
        $dates=$dates && $first<=$last && date('Y-m-d',(int)$row['starts_at'])===$first
            && date('Y-m-d H:i:s',(int)$row['ends_at'])===$last.' 23:59:59';
        $links=$links && $row['website']!=='' && event_url($row['website'])===$entry['url']
            && event_url($row['registration_url'])===($entry['registration']??'');
        $rosters=$rosters && event_for_attendance((int)$row['id'])===null;
        $text=$text && !in_array('',[$row['title_ar'],$row['title_en'],$row['place_ar'],$row['place'],$row['body_ar'],$row['body_en']],true)
            && calendar_palette($row['art'])!=='';
        $card=view('calendar_entry',['x'=>event_row($row),'archive'=>false]);
        $past=view('calendar_entry',['x'=>event_row($row),'archive'=>true]);
        $image=$entry['image']??'';
        $artwork=$artwork && !str_contains($card,'plant-art') && !str_contains($card,'calendar-illustration');
        if ($image==='') {
            $artwork=$artwork && !str_contains($card,'<img ');
        } else {
            $artwork=$artwork && basename($image)===$image && is_file(ROOT_DIR.'/public/assets/img/events/'.$image)
                && event_url($entry['image_source']??'')!=='' && str_contains($card,'src="'.e(asset('img/events/'.$image)).'"');
        }
        $target=$entry['registration']??$entry['interest']??'';
        $actions=$actions && !isset($entry['registration'],$entry['interest']) && event_url($target)===$target
            && !str_contains($past,'class="btn') && str_contains($past,'href="'.e($entry['url']).'"')
            && str_contains($card,'href="'.e($target ?: $entry['url']).'"')
            && ($target==='' ? !str_contains($card,'class="btn') : str_contains($card,'class="btn small" href="'.e($target).'"'));
        if (isset($entry['interest'])) $actions=$actions && str_contains($card,L('سجّل اهتمامك','Register interest'));
    }
    verify($links && $dates && $text,'calendar preserves bilingual details, inclusive dates, website links and palette');
    verify($artwork,'event banners use sourced local artwork or a text heading without botanical illustrations');
    verify($actions,'only active calendar cards offer registration or clearly labelled interest forms');
    verify($rosters,'third-party events cannot collect registrations on Bidar');
    seed_calendar();
    verify($before===$count(),'calendar import is safe to repeat');

    // Exercise a deployment onto a site that already has a matching event,
    // then simulate a removal and another release, within a disposable transaction.
    db()->beginTransaction();
    try {
        $entry=reset($rows);
        $id=(int)$entry['id'];
        q("UPDATE event_details SET website='https://example.org/outdated',registration_url='',featured=1 WHERE event_id=?",[$id]);
        q("UPDATE events SET link='' WHERE id=?",[$id]);
        seed_calendar();
        $updated=one(EVENT_SELECT.EVENT_JOIN.' WHERE e.id=?',[$id]);
        verify($updated['website']===$entry['website'] && $updated['registration_url']===$entry['registration_url']
            && $updated['link']===$entry['link'] && $updated['featured'],'existing calendar links refresh without losing featured status');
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
