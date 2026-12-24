<?php
declare(strict_types=1);

// Key by the exact URL, including a page fragment for multi-country manuals.
// Publishers can host trials from several countries.
function palm_material(): array
{
    static $material;
    if (!isset($material)) {
        require_once __DIR__.'/knowledge_dates_oman.php';
        require_once __DIR__.'/knowledge_dates_saudi.php';
        require_once __DIR__.'/knowledge_dates_gulf.php';
        require_once __DIR__.'/knowledge_dates_iraq.php';
        $research=local_date_research()+saudi_date_research()+gulf_date_research()+iraq_date_research();
        $protocols=local_date_protocols()+saudi_date_protocols()+gulf_date_protocols()+iraq_date_protocols();
        $citations=local_date_citations()+saudi_date_citations()+gulf_date_citations()+iraq_date_citations();
        $sources=[];
        foreach ($research+$protocols as $ref=>$row) {
            $country=strtoupper(explode('-',$ref)[1]);
            $sources[$row[4]]=PALM_COLLECTIONS[$country];
        }
        $material=compact('research','protocols','citations','sources');
    }
    return $material;
}

const PALM_COLLECTIONS = [
    'OM'=>'oman','AE'=>'uae','SA'=>'saudi','QA'=>'qatar','BH'=>'bahrain','KW'=>'kuwait','IQ'=>'iraq',
];

function date_paper(array $paper): bool
{
    // Include existing irrigation and harvest papers regardless of their first topic.
    return $paper[1]==='palm' || preg_match('/\b(?:date[ -]?(?:palm|fruit)s?|phoenix\s+dactylifera)\b|نخيل التمر/iu',$paper[2]);
}

function date_varieties(): array
{
    return [
        ['برحي','برحى','barhi','barhee','barhy','berhi'], ['خلاص','khalas','khalass','khlas'],
        ['خنيزي','khunaizi','khinaizi','khneizi','khnaizi','khanizi'], ['نغال','naghal','nighal','neghal'],
        ['خصاب','khasab','khassab'], ['مبسلي','mabsali','mebsali','mabselli'], ['فرض','fardh','fard','farth'],
        ['سكري','sukkari','sukkary','sukari','sukkery','sukkariy'], ['صقعي','saqei','sagai','sagaiy','saqai'],
        ['شيشي','shishi','sheeshee','sheshi'], ['لولو','lulu','loulou'], ['عجوة','ajwa','ajwah'],
        ['حلاوي','halawi','hillawi','halawy','hillawy'], ['ساير','sayer','sayir','sair'],
        ['خضراوي','khadrawi','khadhrawi','khadrawy'], ['زهدي','zahidi','zahdi','zahidy'],
        ['بريم','bream','brem','braim'], ['شويثي','shwaithi','shuwaithi'], ['ديري','deiri','dayri','deiry'],
        ['غر','ghar','ghur'], ['سيوي','siwi','sewi'], ['نبت سيف','nabusaif','nabutsaif'],
        ['تبرزل','taberzal','tabarzal'], ['عنبرة','anbara','anbarah'], ['صفاوي','safawi','safawy'],
        ['هلالي','hilali','helali'], ['بوشيبل','bushibal','busheibal'], ['مجهول','مجدول','medjool','mejhoul'],
    ];
}

// Name variants help retrieval. Some are also ordinary words, so do not
// infer a crop from those words in isolation.
function date_variety_terms(array $words, bool $palmContext): array
{
    static $aliases;
    if (!isset($aliases)) {
        $aliases=[];
        foreach (date_varieties() as $group) {
            $keys=knowledge_words(implode(' ',array_filter($group,fn($word)=>!str_contains($word,' '))));
            foreach ($keys as $key=>$_) $aliases[$key]=$keys;
        }
    }
    $found=[];
    foreach ($words as $word=>$_) {
        if (!$palmContext && in_array($word,['مجهول','سكري','فرض','خلاص','لولو','خصاب','بريم','سيوي','بوشيبل','ساير','bream','lulu'],true)) continue;
        if (isset($aliases[$word])) $found+=$aliases[$word];
    }
    return $found;
}

function in_research_scope(string $collection, string $scope): bool
{
    return $scope==='' || $collection===$scope || ($scope==='oman' && $collection==='squ');
}

function palm_country_terms(): array
{
    return [
        'saudi'=>['saudi','ksa','السعودية','السعودي','سعودية','الاحساء','القصيم','الرياض','qassim','riyadh','al-ahsa'],
        'iraq'=>['iraq','iraqi','basrah','basra','baghdad','عراق','العراقية','العراقي','البصرة','بغداد'],
        'kuwait'=>['kuwait','kuwaiti','الكويت','الكويتي','الكويتية'],
        'qatar'=>['qatar','qatari','قطر','القطرية','القطري'],
        'bahrain'=>['bahrain','bahraini','البحرين','البحرينية','البحريني'],
    ];
}
