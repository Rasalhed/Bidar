<?php
declare(strict_types=1);

require_once __DIR__.'/post_provider.php';

/**
 * Only published fields belong here. A browser gets a session-bound reference
 * to a revision, never permission to submit its own prompt or choose a column.
 */
const POST_PUBLIC_FIELDS = [
    'q'=>['title','body','plant_note','ai_text'],
    'a'=>['body'],
    'listing'=>['title','description'],
    'guide'=>['title','body'],
    'group'=>['name','about'],
    'event'=>['title','body','place'],
    'alert'=>['title','body'],
    'expert'=>['expert_title','expert_bio','expert_specialties','tag0','tag1','tag2','tag3','tag4','tag5','tag6','tag7'],
];

function post_translation_notice(): string
{
    return '<p class="hint">'.e(L(
        'قد نرسل النص المنشور إلى شركائنا في معالجة البيانات بالذكاء الاصطناعي للترجمة الآلية. يمكن للقرّاء عرض النص الأصلي في أي وقت.',
        'We may send published text to our AI processing partners for automatic translation. Readers can always view the original.'
    )).'</p>';
}

// Attachments are separate from the prose, even on older questions where the
// upload path was appended to the body. Never pass that path to the provider.
function post_source_parts(string $field, string $text): array
{
    $text=str_replace(["\r\n","\r"],"\n",$text);
    if ($field==='q.body' && preg_match('~\n\n\[PDF: /[^\n\]]*uploads/[^\n\]]+\.pdf\]\z~u',$text,$m)) {
        return [substr($text,0,-strlen($m[0])),trim($m[0])];
    }
    return [$text,''];
}

function post_reference(string $field, int $id, string $source): array
{
    $key = hash('sha256',garden_json(['v1',lang(),$field,$id,$source]));
    $_SESSION['post_secret'] ??= bin2hex(random_bytes(24));
    $token = $field.':'.$id.':'.substr(hash_hmac('sha256',$key,$_SESSION['post_secret']),0,32);
    return [$key,$token];
}

function post_markup(string $token, string $source, bool $multiline, int $limit, ?string $translation=null): string
{
    $original = $limit>0 ? clip($source,$limit) : $source;
    $text = $translation===null ? $original : ($limit>0 ? clip($translation,$limit) : $translation);
    if ($original===$text && $translation!==null) return $multiline ? nl2p($original) : e($original);
    $attrs = ' data-post-text="'.e($token).'" data-post-size="'.mb_strlen($source).'" dir="auto"';
    if ($limit>0) $attrs .= ' data-post-limit="'.$limit.'"';
    if ($translation!==null) $attrs .= ' lang="'.e(lang()).'" data-post-original="'.e($original).'"';
    return '<span'.$attrs.'>'.($multiline ? nl2br(e($text),false) : e($text)).'</span>';
}

// Contributor guides may be longer than a forum post. Split only on stable
// boundaries so the server can reconstruct each piece from the published text.
function post_segments(string $text): array
{
    $chunks=[];
    while (mb_strlen($text)>5000) {
        $chunk=mb_substr($text,0,4600);
        foreach (["\n\n","\n",". "," "] as $separator) {
            $at=mb_strrpos($chunk,$separator);
            if ($at>=2500) {
                $chunk=mb_substr($chunk,0,$at+mb_strlen($separator));
                break;
            }
        }
        $chunks[]=$chunk;
        $text=mb_substr($text,mb_strlen($chunk));
    }
    $chunks[]=$text;
    return $chunks;
}

function post_slot_allowed(string $kind,string $slot): bool
{
    return in_array($slot,POST_PUBLIC_FIELDS[$kind]??[],true)
        || ($kind==='guide' && preg_match('/^body_\d{1,2}$/D',$slot)===1);
}

/** Register each fragment while rendering, then look up the entire page at once. */
function post_text(string $field, int $id, string $text, bool $multiline=false, int $clip=0): string
{
    [$kind,$slot] = array_pad(explode('.',$field,2),2,'');
    [$source,$pdf]=post_source_parts($field,$text);
    if ($field==='guide.body' && mb_strlen($source)>5000) {
        $out='';
        foreach (post_segments($source) as $i=>$chunk) $out.=post_text('guide.body_'.$i,$id,$chunk,true);
        return $out;
    }
    if ($id<=0 || !post_slot_allowed($kind,$slot)
        || mb_strlen($source)>5000 || !preg_match('/\p{L}/u',$source)) {
        return $multiline ? nl2p($text) : e($clip>0 ? clip($text,$clip) : $text);
    }
    [$key,$token]=post_reference($field,$id,$source);
    $markup=post_markup($token,$source,$multiline,$clip);
    $GLOBALS['post_fragments'][$key][$markup]=[$token,$source,$multiline,$clip];
    return $markup.($pdf!=='' ? '<p dir="ltr">'.e($pdf).'</p>' : '');
}

function post_cache_rows(array $keys): array
{
    $out=[];
    foreach (array_chunk($keys,400) as $chunk) {
        $marks=implode(',',array_fill(0,count($chunk),'?'));
        foreach (all("SELECT digest,translated,lease_until FROM post_translations WHERE digest IN ($marks)",$chunk) as $row) {
            $out[$row['digest']]=$row;
        }
    }
    return $out;
}

function post_cached_html(string $html): string
{
    $fragments=$GLOBALS['post_fragments']??[];
    unset($GLOBALS['post_fragments']);
    if (!$fragments) return $html;
    $changes=[];
    foreach (post_cache_rows(array_keys($fragments)) as $key=>$row) {
        if ($row['translated']===null) continue;
        foreach ($fragments[$key] as $old=>[$token,$source,$multi,$limit]) {
            $changes[$old]=post_markup($token,$source,$multi,$limit,$row['translated']);
        }
    }
    return $changes ? strtr($html,$changes) : $html;
}

/** Re-read the published revision on cache hits too, including the parent of a reply. */
function post_public_source(string $kind, int $id, string $slot): ?string
{
    if ($id<=0 || !post_slot_allowed($kind,$slot)) return null;
    $visible="q.status='visible' AND (q.group_id=0 OR EXISTS
        (SELECT 1 FROM groups_ g WHERE g.id=q.group_id AND g.status='active'))";
    switch ($kind) {
        case 'q':
            $row=one("SELECT q.title,q.body,q.plant_note,q.ai_text,q.ai_status FROM questions q WHERE q.id=? AND $visible",[$id]);
            if (!$row || ($slot==='ai_text' && $row['ai_status']==='')) return null;
            $value=$row[$slot];
            break;
        case 'a':
            $value=val("SELECT a.body FROM answers a JOIN questions q ON q.id=a.question_id
                WHERE a.id=? AND a.status='visible' AND $visible",[$id]);
            break;
        case 'listing':
            $row=one("SELECT title,description FROM listings WHERE id=? AND status IN ('active','sold')",[$id]);
            $value=$row[$slot]??null;
            break;
        case 'group':
            $row=one("SELECT name_ar,name_en,about_ar,about_en FROM groups_ WHERE id=? AND status='active'",[$id]);
            $value=$row ? pick($row,$slot) : null;
            break;
        case 'guide':
            $row=one('SELECT title_ar,title_en,body_ar,body_en FROM guides WHERE id=? AND published=1 AND author_id>0',[$id]);
            if (!$row) return null;
            if (str_starts_with($slot,'body_')) {
                [$full]=post_source_parts('guide.body',guide_body($row));
                $value=post_segments($full)[(int)substr($slot,5)]??null;
            } else $value=pick($row,$slot);
            break;
        case 'alert':
            $row=one("SELECT title_ar,title_en,body_ar,body_en FROM alerts
                WHERE id=? AND starts_at<=? AND (ends_at=0 OR ends_at>=?)",[$id,now(),now()]);
            $value=$row ? pick($row,$slot) : null;
            break;
        case 'event':
            $row=one("SELECT title_ar,title_en,body_ar,body_en,place FROM events WHERE id=?",[$id]);
            $value=$row ? ($slot==='place' ? $row['place'] : pick($row,$slot)) : null;
            break;
        case 'expert':
            $row=one('SELECT expert_title,expert_bio,expert_specialties FROM users u WHERE u.id=? AND '.approved_expert_sql(),[$id]);
            if (!$row) return null;
            $value=str_starts_with($slot,'tag') ? (expert_booking_tags($row['expert_specialties'])[(int)substr($slot,3)]??null) : $row[$slot];
            break;
        default: return null;
    }
    return is_string($value) ? post_source_parts($kind.'.'.$slot,$value)[0] : null;
}

function post_resolve(string $token): ?array
{
    if (!preg_match('/^([a-z]+)\.([a-z_0-9]+):([1-9]\d{0,9}):[a-f0-9]{32}$/D',$token,$m)) return null;
    [, $kind,$slot,$raw]=$m;
    $id=(int)$raw;
    $source=post_public_source($kind,$id,$slot);
    if ($source===null || trim($source)==='') return null;
    [$key,$expected]=post_reference($kind.'.'.$slot,$id,$source);
    return hash_equals($expected,$token) ? compact('key','kind','id','source') : null;
}

/** Short leases prevent concurrent readers from each paying for the same text.
 * Never hold a database or PHP session lock while waiting for the model. */
function post_translation_claim(array $ref,string $lease): bool
{
    $now=now();
    try {
        q('INSERT INTO post_translations (digest,kind,record_id,lease,lease_until,updated_at) VALUES (?,?,?,?,?,?)',
            [$ref['key'],$ref['kind'],$ref['id'],$lease,$now+60,$now]);
        return true;
    } catch (PDOException $e) {
        if ((string)$e->getCode()!=='23000') throw $e;
        return q('UPDATE post_translations SET lease=?,lease_until=?,updated_at=?
            WHERE digest=? AND translated IS NULL AND lease_until<=?',[$lease,$now+60,$now,$ref['key'],$now])->rowCount()===1;
    }
}

function post_translation_results(array $tokens): array
{
    $refs=$translations=$retry=[];
    $size=0;
    foreach (array_unique($tokens) as $token) {
        $ref=post_resolve($token);
        if (!$ref) continue;
        $size+=mb_strlen($ref['source']);
        if ($size>5000) return [[],[]];
        $refs[$token]=$ref;
    }
    $rows=post_cache_rows(array_column($refs,'key'));
    $work=[];
    foreach ($refs as $token=>$ref) {
        $row=$rows[$ref['key']]??null;
        if (isset($row['translated'])) $translations[$token]=$row['translated'];
        elseif (($row['lease_until']??0)>now()) $retry[]=$token;
        else $work[$token]=$ref;
    }
    if (!$work) return [$translations,$retry];

    // Only uncached provider requests count. This is infrastructure shared by
    // all readers, separate from the five garden tools and twenty chat replies.
    $rate='post-read:'.client_ip();
    $hourly=max(0,(int)cfg('post_translation_hourly',1200));
    if (throttle_count($rate,60)>=40 || throttle_count('post-read:all',3600)>=$hourly) return [$translations,$retry];
    $lease=bin2hex(random_bytes(12));
    $pending=[];
    foreach ($work as $token=>$ref) {
        if (post_translation_claim($ref,$lease)) $pending[$token]=$ref['source'];
        else $retry[]=$token;
    }
    if (!$pending) return [$translations,$retry];
    throttle_hit($rate);
    throttle_hit('post-read:all');
    $results=post_translate_batch($pending,lang());
    foreach ($pending as $token=>$source) {
        $key=$work[$token]['key'];
        $value=$results[$token]??null;
        if (!is_string($value) || strlen($value)>60000 || !post_resolve($token)) {
            q("DELETE FROM post_translations WHERE digest=? AND lease=?",[$key,$lease]);
            continue;
        }
        // A concurrent deletion or newer lease must win over a slow response.
        if (q("UPDATE post_translations SET translated=?,lease='',lease_until=0,updated_at=?
               WHERE digest=? AND lease=?",[$value,now(),$key,$lease])->rowCount()===1) {
            $translations[$token]=$value;
        }
    }
    return [$translations,$retry];
}

function h_post_translation(): void
{
    header('Cache-Control: private, no-store');
    header('Content-Type: application/json; charset=utf-8');
    header('X-Robots-Tag: noindex');
    $translations=$retry=[];
    $items=$_POST['items']??null;
    if (!is_post()) http_response_code(405);
    elseif (!isset($_SESSION['csrf'],$_SESSION['post_secret']) || !hash_equals($_SESSION['csrf'],post('csrf'))) http_response_code(403);
    elseif (post('lang')!==lang() || !is_array($items) || !array_is_list($items) || !$items || count($items)>8
            || array_filter($items,static fn($item)=>!is_string($item) || strlen($item)>96)) http_response_code(400);
    else {
        session_write_close();
        try { [$translations,$retry]=post_translation_results($items); }
        catch (Throwable) { http_response_code(503); }
    }
    echo json_encode(['translations'=>(object)$translations,'retry'=>$retry],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
}
