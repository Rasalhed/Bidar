<?php
declare(strict_types=1);

// Use the same live eligibility check for submission, consent and public retrieval.
// Aliases q, e and c denote the booking, expert and client respectively.
function expert_lesson_eligible_sql(): string
{
    return "q.status='done' AND q.expert_done=1 AND q.client_done=1 AND q.expert_id<>q.user_id
        AND c.banned=0 AND e.expert_level='certified' AND ".approved_expert_sql('e');
}

function expert_lesson_valid(string $crop,string $question,string $answer): bool
{
    return isset(crops()[$crop]) && mb_strlen($crop)<=30
        && mb_strlen($question)>=8 && mb_strlen($question)<=200 && mb_strlen($answer)>=20 && mb_strlen($answer)<=900
        && quick_safe_text($question) && quick_usable_answer($answer)
        && quick_profile($question,$crop,'')!==null;
}

// The expert writes a new, general Q&A. Never take any field from the booking.
// Compare against private text only to reject names or copied requests and reviews.
function expert_lesson_original(int $id,int $expert,string $question,string $answer): bool
{
    $private=one('SELECT q.job,r.body,e.name AS expert,c.name AS client FROM quotes q
        JOIN users e ON e.id=q.expert_id JOIN users c ON c.id=q.user_id LEFT JOIN reviews r ON r.quote_id=q.id
        WHERE q.id=? AND q.expert_id=?',[$id,$expert]);
    if (!$private) return false;
    $words=static fn(string $s): string=>trim(preg_replace('/[^\p{L}\p{M}\p{N}]+/u',' ',plain($s))??'');
    $text=' '.$words($question.' '.$answer).' ';
    foreach ([$private['expert'],$private['client']] as $name) {
        $name=$words($name);
        if ($name!=='' && str_contains($text,' '.$name.' ')) return false;
    }
    foreach (preg_split('/\R/u',$private['job']."\n".$private['body']) as $line) {
        $line=$words($line);
        if (mb_strlen($line)>=8 && str_contains($text,' '.$line.' ')) return false;
    }
    return true;
}

// A lesson is immutable. Replacing it requires withdrawal, a fresh submission
// and fresh consent. The unique booking key also guards concurrent submissions.
function expert_lesson_propose(int $id,int $expert,string $crop,string $question,string $answer): bool
{
    if (!expert_lesson_valid($crop,$question,$answer) || !expert_lesson_original($id,$expert,$question,$answer)) return false;
    try {
        return q("INSERT INTO expert_lessons (quote_id,revision,crop,question,answer,status,updated_at)
            SELECT q.id,?,?,?,?,'pending',? FROM quotes q JOIN users e ON e.id=q.expert_id JOIN users c ON c.id=q.user_id
            WHERE q.id=? AND q.expert_id=? AND ".expert_lesson_eligible_sql(),
            [bin2hex(random_bytes(16)),$crop,$question,$answer,now(),$id,$expert])->rowCount()===1;
    } catch (PDOException $e) {
        if ((string)$e->getCode()==='23000' && val('SELECT 1 FROM expert_lessons WHERE quote_id=?',[$id])) return false;
        throw $e;
    }
}

function expert_lesson_approve(int $id,int $client,string $revision): bool
{
    if (!preg_match('/^[a-f0-9]{32}$/D',$revision)) return false;
    $lesson=one("SELECT l.crop,l.question,l.answer FROM expert_lessons l JOIN quotes q ON q.id=l.quote_id
        WHERE q.id=? AND q.user_id=? AND l.revision=? AND l.status='pending'",[$id,$client,$revision]);
    if (!$lesson || !expert_lesson_valid($lesson['crop'],$lesson['question'],$lesson['answer'])) return false;
    return q("UPDATE expert_lessons SET status='shared',updated_at=? WHERE quote_id=? AND revision=? AND status='pending'
        AND EXISTS (SELECT 1 FROM quotes q JOIN users e ON e.id=q.expert_id JOIN users c ON c.id=q.user_id
        WHERE q.id=expert_lessons.quote_id AND q.user_id=? AND ".expert_lesson_eligible_sql().')',
        [now(),$id,$revision,$client])->rowCount()===1;
}

// Withdrawal stays available even if an expert loses certification or either party is suspended.
function expert_lesson_remove(int $id,int $uid,string $revision): bool
{
    return preg_match('/^[a-f0-9]{32}$/D',$revision) && q('DELETE FROM expert_lessons WHERE quote_id=? AND revision=?
        AND EXISTS (SELECT 1 FROM quotes q WHERE q.id=expert_lessons.quote_id AND (q.expert_id=? OR q.user_id=?))',
        [$id,$revision,$uid,$uid])->rowCount()===1;
}

function expert_lesson_label(string $status,bool $isx): string
{
    if ($status==='shared') return L('إدارة مشاركة الإجابة','Manage answer sharing');
    if ($status==='pending') return $isx ? L('بانتظار موافقة العميل','Awaiting client approval')
        : L('راجع طلب مشاركة الإجابة','Review sharing request');
    return L('شارك إجابة عامة','Share a general answer');
}
