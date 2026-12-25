<?php
declare(strict_types=1);

/* Unified search with Omani dialect and variety synonyms (#45). */

function synonym_groups(): array
{
    return [
        ['نخل', 'نخيل', 'نخلة', 'تمر', 'تمور', 'date', 'dates', 'palm', 'palms'],
        ['خلاص', 'khalas', 'khalass'], ['خنيزي', 'khunaizi', 'khanizi'], ['نغال', 'naghal', 'nighal'], ['مبسلي', 'mabsali', 'mebsali'], ['فرض', 'fardh', 'fard'],
        ['سوسة النخيل', 'سوسة', 'weevil', 'red palm weevil'], ['دوباس', 'dubas', 'دوباس النخيل'], ['عنكبوت', 'غبار', 'mite', 'date mite'],
        ['ليمون', 'ليم', 'حمض', 'lime', 'lemon', 'citrus'], ['مانجو', 'انبا', 'عمبا', 'مانجا', 'mango'], ['عنب', 'grape', 'grapes'], ['سدر', 'نبق', 'sidr', 'jujube'], ['موز', 'banana'], ['رمان', 'pomegranate'],
        ['عسل', 'نحل', 'honey', 'bee', 'bees'], ['ري', 'سقي', 'water', 'watering', 'irrigation'], ['تقليم', 'تشذيب', 'prune', 'pruning'], ['ملوحة', 'ملح', 'salinity', 'salt', 'saline'], ['سماد', 'تسميد', 'fertiliser', 'fertilizer', 'fert'],
    ];
}

/** Map local crop names and common search terms back to the existing source indexes. */
function garden_search_aliases(string $query): array
{
    if (!preg_match('/[\p{Bengali}\p{Devanagari}\p{Arabic}]/u', $query)) return [];
    $groups = [
        ['date','palm','খেজুর','खजूर','ख़जूर','کھجور'],
        ['lemon','lime','লেবু','नींबू','لیموں'],
        ['olive','জলপাই','जैतून','زیتون'],
        ['irrigation','watering','সেচ','सिंचाई','آبپاشی','آب پاشی'],
        ['water','পানি','জল','पानी','پانی'],
        ['pruning','ছাঁটাই','छंटाई','छँटाई','کٹائی'],
        ['pest','পোকা','কীট','कीट','कीड़े','کیڑے'],
        ['disease','রোগ','रोग','बीमारी','بیماری'],
        ['fertiliser','fertilizer','সার','खाद','उर्वरक','کھاد'],
        ['soil','মাটি','मिट्टी','مٹی'], ['leaf','পাতা','पत्ती','पत्ते','پتے','پتہ'],
        ['yellow','হলুদ','पीला','पीले','پیلا','پیلے'],
        ['rot','পচন','सड़न','سڑن'], ['salinity','লবণাক্ততা','लवणता','نمکیات'],
        ['flower','ফুল','फूल','پھول'], ['fruit','ফল','फल','پھل'],
    ];
    foreach (page_crops() as [$ar,$en]) {
        $groups[] = [$en,$ar,tr_text($en,'bn'),tr_text($en,'hi'),tr_text($en,'ur')];
    }
    return $groups;
}

function expand_terms(string $s): array
{
    $s = mb_strtolower(trim($s)); $out = [$s];
    foreach (synonym_groups() as $g) {
        foreach ($g as $w) if ($w !== '' && preg_match('~(?<![a-z])'.preg_quote(mb_strtolower($w),'~').'(?![a-z])~u',$s)) { foreach ($g as $x) $out[] = mb_strtolower($x); break; }
    }
    foreach (garden_search_aliases($s) as $group) {
        foreach ($group as $word) {
            if ($word === '' || !preg_match('~(?<![\p{L}\p{M}])'.preg_quote(mb_strtolower($word),'~').'(?![\p{L}\p{M}])~u',$s)) continue;
            foreach ($group as $alias) $out[] = mb_strtolower($alias);
            break;
        }
    }
    return array_slice(array_values(array_unique(array_filter($out, fn($x) => $x !== ''))), 0, 12);
}

/** Also match a problem by its displayed name when the database has only English and Arabic. */
function library_terms(string $query, array $terms): array
{
    if (in_array(lang(), ['ar','en'], true) || mb_strlen($query)<2) return $terms;
    $localized = [];
    foreach (all('SELECT name_en FROM library WHERE published=1') as $row) {
        $name = (string)$row['name_en'];
        if ($name !== '' && mb_stripos(tr_text($name), $query) !== false) $localized[] = mb_strtolower($name);
        if (count($localized) === 12) break;
    }
    return array_unique([...$terms,...$localized]);
}

function like_any(array $cols, array $terms, array &$args): string
{
    $parts = [];
    foreach ($terms as $t) {
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_substr($t, 0, 60)) . '%';
        foreach ($cols as $c) { $parts[] = "$c LIKE ? ESCAPE '!'"; $args[] = $like; }
    }
    return '(' . implode(' OR ', $parts) . ')';
}

/** Lower case, no Arabic vowel marks, one form of alef, ya and ta marbuta. */
function plain(string $s): string
{
    $s = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', mb_strtolower($s)) ?? $s;
    return strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);
}
/** True when a term starts a word. Arabic one-letter prefixes and the article are allowed: "الليمون" matches "ليمون", "تقليم" does not match "ليم". */
function has_word(string $text, array $terms): bool
{
    $text = plain($text);
    foreach ($terms as $t) {
        $t = plain(trim($t));
        if ($t !== '' && preg_match('~(?<![\p{L}\p{N}])(?:[وف]?[بكل]?(?:ال|لل)?)' . preg_quote($t, '~') . '~u', $text)) return true;
    }
    return false;
}
/** Database matches, then only those where a term really starts a word; title matches first. */
function find_rows(string $sql, string $order, array $cols, array $titles, array $terms, int $limit): array
{
    $a = []; $w = like_any($cols, $terms, $a);
    $rows = array_values(array_filter(all($sql . ' AND ' . $w . ' ' . $order . ' LIMIT 120', $a), fn($r) => has_word(implode(' ', array_map(fn($c) => (string)$r[$c], $cols)), $terms)));
    $top = array_filter($rows, fn($r) => has_word(implode(' ', array_map(fn($c) => (string)$r[$c], $titles)), $terms));
    return array_slice(array_merge($top, array_udiff($rows, $top, fn($x, $y) => ($x['id'] ?? 0) <=> ($y['id'] ?? 0))), 0, $limit);
}

function h_search(): void
{
    $s = mb_substr(trim(qs('s')), 0, 80); $res = [];
    if (mb_strlen($s) >= 2) {
        $terms = expand_terms($s);
        $studyTerms=research_terms($s);
        $res['studies']=array_slice(array_filter(research_notes(),static fn($r)=>$r['entry_type']!=='protocol' && research_note_matches($r,$studyTerms)),0,3,true);
        $res['protocols']=array_slice(array_filter(knowledge_entries('protocol'),
            static fn($r)=>knowledge_visible($r) && research_note_matches($r,$studyTerms)),0,3,true);
        $res['papers']=array_slice(array_filter(array_diff_key(paper_index(),paper_hidden()),
            static fn($r)=>paper_matches($r,$studyTerms)),0,2,true);
        foreach (page_crops() as $k => $n) if (has_word($n[0] . ' ' . $n[1] . ' ' . tr_text($n[1]), $terms)) $res['c'][] = $k;
        $res['b'] = find_rows('SELECT * FROM library WHERE published = 1', 'ORDER BY id', ['name_ar', 'name_en', 'symptoms_ar', 'symptoms_en'], ['name_ar', 'name_en'], library_terms($s, $terms), 6);
        $res['q'] = find_rows("SELECT * FROM questions WHERE status = 'visible' AND group_id = 0", 'ORDER BY last_activity DESC', ['title', 'body'], ['title'], $terms, 6);
        $res['g'] = find_rows('SELECT * FROM guides WHERE published = 1', 'ORDER BY id DESC', ['title_ar', 'title_en', 'body_ar', 'body_en'], ['title_ar', 'title_en'], $terms, 6);
        $res['l'] = find_rows("SELECT * FROM listings WHERE status = 'active' AND category <> 'chem'", 'ORDER BY id DESC', ['title', 'description'], ['title'], $terms, 6);
        $res['x'] = find_rows("SELECT id,name,expert_level,expert_title,expert_specialties FROM users WHERE expert_level <> '' AND banned = 0", 'ORDER BY id', ['name', 'expert_title', 'expert_specialties'], ['name'], $terms, 4);
    }
    page(t('search'), view('search', ['s' => $s, 'res' => $res, 'total' => array_sum(array_map('count', $res))]), ['noindex' => true]);
}
