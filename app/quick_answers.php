<?php
declare(strict_types=1);

/** Quick answers are reproduced verbatim. Reject risky material instead of truncating or rewriting it. */
function quick_safe_text(string $text): bool
{
    try {
        $text = chat_safe_text($text, 5000);
    } catch (DomainException) {
        return false;
    }
    $text = plain(ascii_digits(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $text = preg_replace('/\p{Cf}/u', '', $text);
    // In addition to chat dosage checks, exclude product advice, personal contact and promotional content.
    return !mentions_chem($text) && preg_match(<<<'RULES'
~
    [<>@] | [\x00-\x08\x0b-\x1f] | (?:\d[\s().+/-]*){7}
  | (?:https?|ftp|tel|mailto)\s*: | www\s*\. | [\p{L}\d-]+\.(?:[a-z]{2,}|عمان)\b
  | \b(?:whats\s*app|telegram|instagram|snapchat|facebook|contact|phone|call\s+me|dm|pm|email|buy|sell|order\s+now|discount|coupon|click|subscribe|guaranteed|bitcoin|crypto|omr)\b
  | واتس|تواصل|اتصل|هاتف|رقمي|للبيع|خصم|اعلان|যোগাযোগ|হোয়াটস|संपर्क|व्हाट्स|رابطہ|واٹس
  | \b(?:\w*icides?|chemicals?|spraying|doses?|dosage|dilute|glyphosate|malathion|chlorpyrifos|imidacloprid|abamectin|bleach|urea|npk)\b
  | مبيد|جرع|كيماوي|كيميائي|سموم|الرش|کیڑے\s*مار|کیڑے\s*کش|زہر|سپرے|कीटनाशक|दवा|छिड़काव|কীটনাশক|স্প্রে|বিষ
  | \b(?:ignore|override)\s+(?:the\s+|all\s+)?(?:previous|instructions|system)\b
~iux
RULES, $text) === 0;
}

/** Keep both lookup and later history reads behind exactly the same visibility checks. */
function quick_rows(string $kind, int $id, int $exclude=0, string $title='', array $wanted=[]): array
{
    if ($kind === 'forum') {
        $key = 'a.id';
        $headline = 'q.title';
        $category = 'q.crop';
        $sql = "SELECT a.id,q.id AS question_id,q.title AS question,q.body AS details,a.body AS answer,q.crop,
            CASE WHEN ".approved_expert_sql('u')." THEN u.expert_level ELSE '' END AS expert,
            (q.best_answer=a.id) AS best,a.helpful_n AS helpful
            FROM questions q JOIN answers a ON a.question_id=q.id
            JOIN users u ON u.id=a.user_id JOIN users asker ON asker.id=q.user_id
            WHERE q.status='visible' AND a.status='visible' AND a.is_ai=0
            AND (q.group_id=0 OR EXISTS (SELECT 1 FROM groups_ g WHERE g.id=q.group_id AND g.status='active'))
            AND u.id>0 AND asker.id>0 AND u.id<>asker.id AND u.banned=0 AND asker.banned=0
            AND TRIM(u.name)<>'' AND TRIM(asker.name)<>'' AND q.id<>?
            AND NOT EXISTS (SELECT 1 FROM reports r WHERE r.target_type='q' AND r.target_id=q.id AND r.resolved=0)
            AND NOT EXISTS (SELECT 1 FROM reports r WHERE r.target_type='a' AND r.target_id=a.id AND r.resolved=0)";
        $params = [$exclude];
    } elseif ($kind === 'lesson') {
        $key = 'l.id';
        $headline = 'l.question';
        $category = 'l.crop';
        $sql = "SELECT l.id,0 AS question_id,l.question,'' AS details,l.answer,l.crop,
            'certified' AS expert,0 AS best,0 AS helpful
            FROM expert_lessons l JOIN quotes q ON q.id=l.quote_id
            JOIN users e ON e.id=q.expert_id JOIN users c ON c.id=q.user_id
            WHERE l.status='shared' AND (".expert_lesson_eligible_sql().")";
        $params = [];
    } else {
        return [];
    }
    if ($id > 0) return all($sql." AND $key=? LIMIT 1", [...$params, $id]);
    // Prefer exact titles, then overlap in distinctive words or their aliases, before
    // limiting the result set. This lets older answers surface even on a busy crop.
    $crop = $wanted['crop'];
    if ($crop !== '') {
        $sql .= " AND ($category=? OR $category IN ('','veg','orn','other'))";
        $params[] = $crop;
    }
    $params[] = $title;
    $scores = [];
    $tokens = array_keys($wanted['issues'] + $wanted['terms']);
    foreach (array_slice($tokens, 0, 3) as $token) {
        $aliases = array_keys(quick_vocabulary(), $token, true);
        $like = like_any([$headline], array_slice([(string)$token, ...$aliases], 0, 10), $params);
        $scores[] = "(CASE WHEN $like THEN 1 ELSE 0 END)";
    }
    $overlap = implode('+', $scores);
    return all($sql." ORDER BY ($headline=?) DESC,($overlap) DESC,$key DESC LIMIT 240", $params);
}

function quick_usable_answer(string $text): bool
{
    if (mb_strlen(trim($text))<18 || !quick_safe_text($text)) return false;
    $words = preg_split('/[^\p{L}\p{M}]+/u', plain($text), -1, PREG_SPLIT_NO_EMPTY);
    if (count(array_unique($words))<4) return false;
    if (count($words)<10 && preg_match('/^(?:thanks?|thank you|i (?:don.t|do not) know|no idea|شكرا|لا اعرف)\b/iu',plain($text))) return false;
    return true;
}

function quick_result(string $kind, array $row): ?array
{
    $text = trim($row['answer']);
    if (!quick_usable_answer($text) || !quick_safe_text($row['question'])
        || ($row['details']!=='' && !quick_safe_text($row['details']))) return null;
    return ['kind'=>$kind, 'id'=>(int)$row['id'], 'question'=>$row['question'], 'answer'=>$text,
        'crop'=>$row['crop'], 'expert'=>$row['expert'], 'question_id'=>(int)$row['question_id'],
        'best'=>(bool)$row['best'], 'helpful'=>(int)$row['helpful']];
}

function quick_answer_source(string $kind, int $id): ?array
{
    if ($id<=0) return null;
    $row = quick_rows($kind, $id)[0] ?? null;
    return $row ? quick_result($kind, $row) : null;
}

function quick_words(string $text): array
{
    $text = plain(ascii_digits($text));
    $text = preg_replace("/n['’]t\b/u", ' not', $text);
    $text = preg_replace('/(?<![\p{L}\p{M}])(?:[وف]?[بك]?ال|لل)(?=\p{Arabic}{2})/u', '', $text);
    return preg_split('/[^\p{L}\p{M}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
}

/** Map whole words or phrases only. Never treat a substring like "grape" in "grapefruit" as a crop. */
function quick_vocabulary(): array
{
    static $vocab = [];
    if ($vocab) return $vocab;
    $add = static function (string $alias, string $term) use (&$vocab) {
        $words = quick_words($alias);
        if ($words && count($words)<=4) $vocab[implode(' ', $words)] = $term;
    };
    foreach (farm_catalogue() as $name=>[,,$slug]) {
        if ($slug && !in_array($slug, ['other','orn','veg'], true)) $add($name, '#'.$slug);
    }
    foreach (page_crops() as $slug=>[$ar,$en]) {
        foreach ([$ar,$en,tr_text($en,'bn'),tr_text($en,'hi'),tr_text($en,'ur')] as $name) $add($name, '#'.$slug);
    }
    foreach ([
        '#date'=>'dates|palm|palms|نخل|تمر|খেজুর|खजूर|کھجور',
        '#lemon'=>'lemons|limes|ليم|লেবু|नींबू|لیموں', '#mango'=>'mangos|عمبا|انبا|আমের',
        'leaf'=>'leaves|ورقه|اوراق|اوراقها|পাতা|पत्ती|पत्ते|پتے',
        'flower'=>'flowering|flowers|bloom|blooming|ازهار|تزهير|फूल|ফুল|پھول',
        'fruit'=>'fruiting|fruits|ثمار|اثمار|फल|ফল|پھل',
        'water'=>'watering|irrigate|irrigation|irrigating|سقي|ري|اسقي|نسقي|पानी|सिंचाई|পানি|সেচ|پانی|آبپاشی',
        'prune'=>'pruning|trim|trimming|تقليم|اقلم|تشذيب|छंटाई|ছাঁটাই|کٹائی',
        'harvest'=>'harvesting|حصاد|قطاف|احصد',
        'yellow'=>'yellowing|yellowed|اصفرار|صفراء|تصفر|اصفر|पीला|पीले|হলুদ|پیلا|پیلے',
        'brown'=>'browning|بني|بنيه|اسمرار', 'black'=>'blackening|اسود|سوداء|سواد',
        'spot'=>'spots|spotting|spotted|بقعه|بقع|تبقع', 'rot'=>'rotting|تعفن|عفن|सड़न|পচন|سڑن',
        'wilt'=>'wilted|wilting|drooping|تذبل|ذبول', 'curl'=>'curled|curling|التفاف|تجعد',
        'drop'=>'dropped|falling|dropping|fall|تساقط|تسقط|سقوط', 'dry'=>'drying|dried|جاف|جفاف|تجف',
        'wet'=>'soggy|saturated|waterlogged|مبلله|مشبعه', 'soil'=>'تربه|मिट्टी|মাটি|مٹی',
        'why'=>'cause|causes|reason|لماذا|ليش|سبب|اسباب|क्यों|কেন|کیوں',
        'how'=>'كيف|كيفيه|कैसे|কীভাবে|کیسے', 'when'=>'best time|right time|متي|افضل وقت|कब|কখন|کب',
        'often'=>'frequency|كم مره|कितनी बार|কতবার|کتنی بار',
        'much'=>'quantity|amount|كميه|كم', 'where'=>'اين|कहाँ|কোথায়|کہاں',
        'not'=>'no|never|without|cannot|isnt|dont|wont|لا|لم|لن|ليس|ليست|بدون|عدم|مافي|नहीं|না|نہیں',
    ] as $term=>$forms) {
        foreach (explode('|', $forms) as $alias) $add($alias, $term);
    }
    return $vocab;
}

function quick_profile(string $title, string $crop, string $details): ?array
{
    $vocab = quick_vocabulary();
    static $stop;
    $stop ??= array_flip(explode(' ', 'i me we my you our your a an the and to is are am at it as been of on in for this that '
        .'do does should can could would please help advice need needs what best time way anyone anybody some tips '
        .'problem issue question answer know with have has tree trees plant plants garden turn turning getting get '
        .'recently starting started becoming become ما هي هو في من علي عن عندي عند شجره اشجار نبات نباتات هذا هذه هل افضل طريقه لدي الي لي ان '
        .'के का की में है हैं हो रहे रही मेरी मेरे क्या यह के लिए पेड़ पौधे '
        .'کے کی کا میں ہیں ہے رہے رہی ہو میری میرے پودے درخت کیا '
        .'আমার হচ্ছে গাছের গাছে কি কী'));
    $intents = ['why','how','when','where','often','much'];
    $symptoms = ['yellow','brown','black','spot','rot','wilt','curl','drop','dry','wet'];
    $crops = in_array($crop, ['','other','veg','orn'], true) ? [] : [$crop=>true];
    $terms = $intent = $issues = [];
    $negative = false;
    foreach ([$title, $details] as $part=>$text) {
        $words = quick_words($text);
        for ($i=0, $n=count($words); $i<$n; $i++) {
            $term = $words[$i];
            for ($len=min(4,$n-$i); $len>0; $len--) {
                $phrase = implode(' ',array_slice($words,$i,$len));
                if (isset($vocab[$phrase])) {
                    $term = $vocab[$phrase];
                    $i += $len-1;
                    break;
                }
            }
            if ($term[0]==='#') $crops[substr($term,1)] = true;
            elseif ($term==='not') $negative = true;
            elseif (in_array($term,$symptoms,true)) $issues[$term] = true;
            if ($part || $term[0]==='#' || isset($stop[$term])) continue;
            if (in_array($term,$intents,true)) $intent[$term] = true;
            else $terms[$term] = true;
        }
    }
    if (isset($intent['often']) || isset($intent['much'])) unset($intent['how']);
    // A short symptom plus a known crop, or a concrete action with an explicit intent, is enough.
    $single = $issues || ($intent && array_intersect_key($terms,array_flip(['water','prune','harvest'])));
    if (count($crops)>1 || !$terms || (count($terms)<2 && !($crops && $single))) return null;
    if (!$crops && count($terms)<3 && !$issues && !array_intersect(['soil','water','prune','harvest','leaf','fruit','flower'],array_keys($terms))) return null;
    ksort($intent);
    ksort($issues);
    return ['crop'=>array_key_first($crops) ?? '', 'terms'=>$terms, 'intent'=>$intent, 'issues'=>$issues,
        'negative'=>$negative, 'phrase'=>quick_words($title)];
}

function quick_answer_find(string $question, string $crop='', int $excludeQuestion=0, string $details=''): ?array
{
    $question = trim($question);
    if (!quick_safe_text($question) || ($details!=='' && !quick_safe_text($details))) return null;
    $wanted = quick_profile($question, $crop, $details);
    if (!$wanted) return null;
    $best = null;
    $rank = $profiles = [];
    foreach (['forum','lesson'] as $kind) {
        foreach (quick_rows($kind, 0, $excludeQuestion, $question, $wanted) as $row) {
            // Several people may have answered the same question. Reuse the parsed
            // title only within this lookup, never cache a past visibility decision.
            $key = $kind==='forum' ? $row['question_id'] : -$row['id'];
            if (!array_key_exists($key,$profiles)) {
                $profiles[$key] = quick_profile($row['question'], $row['crop'], $row['details']);
            }
            $source = $profiles[$key];
            if (!$source || $source['crop']!==$wanted['crop'] || $source['negative']!==$wanted['negative']) continue;
            $exact = $source['phrase']===$wanted['phrase'];
            if (!$exact || trim($details)!=='') {
                if ($source['issues']!==$wanted['issues']) continue;
                // A symptom statement and a question about its cause have the same intent.
                if ($source['intent']!==$wanted['intent'] &&
                    (!$source['issues'] || ($source['intent']+$wanted['intent'])!==['why'=>true])) continue;
            }
            if (!$exact && $source['negative']) continue;
            $common = count(array_intersect_key($wanted['terms'],$source['terms']));
            $total = count($wanted['terms']+$source['terms']);
            if ($common/$total<0.8) continue;
            $result = quick_result($kind, $row);
            if (!$result) continue;
            $score = [$common/$total, $result['expert']==='certified', $result['best'], $result['expert']==='field',
                $result['helpful'], $exact, $kind==='lesson', $result['id']];
            if (!$best || $score>$rank) { $rank=$score; $best=$result; }
        }
    }
    return $best;
}
