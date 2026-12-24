<?php
declare(strict_types=1);

// These cohorts organise a review. They never set a valve, duration or water requirement.
// Keep the stored value independent of the language used for the import.
const FARM_SUGGESTED = 'Suggested · ';

function farm_name_key(string $raw): string
{
    $s = mb_strtolower(trim($raw));
    $s = strtr($s, ['أ'=>'ا','إ'=>'ا','آ'=>'ا','ى'=>'ي']);
    $s = preg_replace('/[ـ\x{064B}-\x{065F}\x{0670}]/u','',$s);
    $s = preg_replace('/[\s_-]+/u',' ',$s);
    return preg_replace(['/^(?:شجرة |اشجار |نبتة )/u','/^ال(?=\p{Arabic})| (?:tree|trees|seedling|sapling)$/u'],'',$s);
}

/** Exact common and botanical names. Never infer a crop from a substring such as grape in grapefruit. */
function farm_catalogue(): array
{
    static $names = [];
    if ($names) return $names;
    foreach ([
        // Planning cohort, translation, optional Bidar crop slug, aliases.
        ['Date palms','نخيل التمر','date','date palm|date palms|phoenix dactylifera|نخيل التمر|نخل التمر|نخلة تمر|نخيل|نخلة'],
        ['Citrus','الحمضيات','lemon','lemon|lime|lemon and lime|acid lime|key lime|citrus limon|ليمون|ليمون حامض|لومي'],
        ['Citrus','الحمضيات','bitterorange','bitter orange|sour orange|seville orange|citrus aurantium|نارنج|برتقال مر'],
        ['Citrus','الحمضيات','','citrus|orange|mandarin|tangerine|grapefruit|pomelo|kumquat|حمضيات|برتقال|يوسفي|جريب فروت'],
        ['Mangoes','المانجو','mango','mango|mangoes|mangifera indica|مانجو|مانجا|امبا'],
        ['Grapevines','الكروم','grape','grape|grapes|grapevine|grape vine|vitis vinifera|عنب|كرمة|كرمة عنب'],
        ['Sidr','السدر','sidr','sidr|sider|ziziphus spina-christi|سدر|نبق'],
        ['Bananas','الموز','banana','banana|bananas|موز'],
        ['Papayas','البابايا','papaya','papaya|carica papaya|بابايا|باباي|فرفاي'],
        ['Pomegranates','الرمان','pomegranate','pomegranate|pomegranates|punica granatum|رمان'],
        ['Guavas','الجوافة','guava','guava|psidium guajava|جوافة'],
        ['Figs','التين','fig','fig|figs|common fig|ficus carica|تين'],
        ['Olives','الزيتون','olive','olive|olives|olea europaea|زيتون'],
        ['Stone fruit','الفاكهة ذات النواة','plum','plum|plums|prunus domestica|برقوق'],
        ['Stone fruit','الفاكهة ذات النواة','peach','peach|peaches|prunus persica|خوخ|دراق'],
        ['Stone fruit','الفاكهة ذات النواة','apricot','apricot|apricots|prunus armeniaca|مشمش'],
        ['Stone fruit','الفاكهة ذات النواة','','cherry|nectarine|كرز|نكتارين'],
        ['Pome fruit','الفاكهة التفاحية','apple','apple|apples|malus domestica|تفاح'],
        ['Pome fruit','الفاكهة التفاحية','pear','pear|pears|nashi pear|asian pear|pyrus pyrifolia|pyrus communis|كمثرى|اجاص'],
        ['Pome fruit','الفاكهة التفاحية','','quince|سفرجل'],
        ['Loquats','الأسكدنيا','','loquat|eriobotrya japonica|اسكدنيا|بشملة'],
        ['Mulberries','التوت','','mulberry|mulberries|توت'],
        ['Kiwifruit','الكيوي','','kiwi|kiwifruit|kiwi fruit|كيوي'],
        ['Nut trees','أشجار المكسرات','almond','almond|almonds|prunus dulcis|لوز'],
        ['Nut trees','أشجار المكسرات','walnut','walnut|walnuts|juglans regia|جوز|عين الجمل'],
        ['Nut trees','أشجار المكسرات','','pistachio|hazelnut|pecan|cashew|macadamia|فستق|بندق|بيكان|كاجو'],
        ['Coconut palms','نخيل جوز الهند','coconut','coconut|coconut palm|cocos nucifera|narjeel|جوز الهند|نارجيل'],
        ['Tamarinds','التمر الهندي','tamarind','tamarind|tamarindus indica|تمر هندي|تمر الهندي'],
        ['Herbs','الأعشاب','thyme','thyme|omani thyme|زعتر|زعتر عماني|زعتر العماني'],
        ['Herbs','الأعشاب','','oregano|zaatar|basil|rosemary|mint|sage|ريحان|اكليل الجبل|نعناع|مريمية'],
        ['Spices','التوابل','turmeric','turmeric|curcuma longa|كركم'],
        ['Spices','التوابل','','cinnamon|cardamom|clove|black pepper|piper nigrum|هيل|هال|قرفة|قرنفل|فلفل اسود'],
        ['Roses','الورد','rose','rose|roses|damask rose|damascene rose|rosa damascena|ورد|ورد دمشقي|ورد الدمشقي|وردة'],
        ['Ornamentals','نباتات الزينة','bougainvillea','bougainvillea|جهنمية'],
        ['Alliums','البصليات','onion','onion|onions|allium cepa|بصل'],
        ['Alliums','البصليات','garlic','garlic|allium sativum|ثوم'],
        ['Alliums','البصليات','veg','leek|كراث'],
        ['Vegetables','الخضروات','tomato','tomato|tomatoes|solanum lycopersicum|طماطم|بندورة'],
        ['Vegetables','الخضروات','cucumber','cucumber|cucumbers|cucumis sativus|خيار'],
        ['Vegetables','الخضروات','pepper','pepper|peppers|chilli|chili|hot pepper|bell pepper|capsicum annuum|فلفل|فلفل حار|فلفل رومي'],
        ['Vegetables','الخضروات','eggplant','eggplant|aubergine|brinjal|solanum melongena|باذنجان'],
        ['Vegetables','الخضروات','potato','potato|potatoes|solanum tuberosum|بطاطس|بطاطا'],
        ['Vegetables','الخضروات','radish','radish|radishes|raphanus sativus|فجل'],
        ['Vegetables','الخضروات','veg','okra|squash|بامية|قرع'],
        ['Oilseeds','المحاصيل الزيتية','sesame','sesame|sesamum indicum|سمسم'],
        ['Forage','الأعلاف','alfalfa','alfalfa|lucerne|medicago sativa|برسيم|قت'],
        ['Pulses','البقوليات','chickpea','chickpea|chickpeas|garbanzo|cicer arietinum|حمص'],
    ] as [$en,$ar,$crop,$aliases]) {
        foreach (explode('|',$aliases) as $alias) $names[farm_name_key($alias)] = [$en,$ar,$crop];
    }
    return $names;
}

function farm_match_plant(array $p): ?array
{
    $names = farm_catalogue();
    foreach (['scientific','species_name','plant_type','type','name_en','name_ar','name'] as $field) {
        if (empty($p[$field])) continue;
        $key = farm_name_key($p[$field]);
        if (isset($names[$key])) return $names[$key];
        // Accept common cultivar, origin and colour qualifiers, retaining the actual variety on the plant.
        $base = preg_replace('/^(?:omani|jabal|american|asian|japanese|persian|dwarf|red|yellow|green|white|black|donut|flat) | (?:عماني|عمانية|جبلي|جبلية|امريكي|قزمي|احمر|اصفر|اخضر|ابيض|اسود|مسطح|ناشي)$/u','',$key);
        if (isset($names[$base])) return $names[$base];
    }
    $slug = $p['crop'] ?? '';
    return isset(page_crops()[$slug]) ? ($names[farm_name_key(page_crops()[$slug][1])] ?? null) : null;
}

function farm_crop_slug(array $plant): string
{
    if (($plant['crop'] ?? '') !== '') return $plant['crop'];
    return farm_match_plant($plant)[2] ?? '';
}

/** Give old inventories the same suggestions at read time, without changing the owner's records. */
function farm_group_info(array $plant): array
{
    $value = trim($plant['irrigation_group'] ?? '');
    if ($value !== '' && !str_starts_with($value,FARM_SUGGESTED)) return ['group'=>$value,'source'=>'recorded'];
    $match = farm_match_plant($plant);
    if ($match) $label = L($match[1],$match[0]);
    else $label = trim(substr($value, strlen(FARM_SUGGESTED)));
    return ['group'=>$label,'source'=>$label === '' ? 'unknown' : 'suggested'];
}

function farm_group_label(array $plant): string
{
    $info = farm_group_info($plant);
    return ($info['source'] === 'suggested' ? L('مقترح · ',FARM_SUGGESTED) : '').$info['group'];
}

function farm_first_name(array $record, array $keys): string
{
    foreach ($keys as $key) if (trim($record[$key] ?? '') !== '') return trim($record[$key]);
    return '';
}

/** Join a species and group catalogue by ID without coalescing individual plant records. */
function farm_enrich(array $records): array
{
    $species = $groups = [];
    $names = ['name_en','name_ar','name_bn'];
    $types = ['species_name','plant_type','type','scientific'];
    foreach ($records as $r) {
        if ($r['kind'] === 'species') $species[$r['ref']] = $r;
        if ($r['kind'] === 'group') $groups[$r['ref']] = farm_first_name($r,['name',...$names]);
    }
    foreach ($records as $i=>$r) {
        if ($r['kind'] !== 'plant') continue;
        $s = $species[$r['species'] ?? ''] ?? [];
        $type = farm_first_name($r,$types) ?: farm_first_name($s,['name',...$names,...$types]);
        $alias = farm_first_name($r,['name']);
        if (!$alias && !farm_first_name($r,$names)) $alias = $type;
        if ($alias !== '') {
            $key = preg_match('/\p{Arabic}/u',$alias) ? 'name_ar' : (preg_match('/\p{Bengali}/u',$alias) ? 'name_bn' : 'name_en');
            if (trim($r[$key] ?? '') === '') $r[$key] = $alias;
        }
        foreach ($names as $key) {
            if (trim($r[$key] ?? '') === '' && trim($s[$key] ?? '') !== '') $r[$key] = $s[$key];
        }
        if (($r['crop'] ?? '') === '') {
            $crop = ($s['crop'] ?? '') ?: (farm_crop_slug($s) ?: farm_crop_slug($r));
            if ($crop !== '') $r['crop'] = $crop;
        }
        $groupFields = ['irrigation_group','needs_group','water_group','group_ref','group'];
        $group = farm_first_name($r,$groupFields);
        if ($group === '' || str_starts_with($group,FARM_SUGGESTED)) $group = farm_first_name($s,$groupFields);
        if ($group !== '' && !str_starts_with($group,FARM_SUGGESTED)) {
            $r['irrigation_group'] = $groups[$group] ?? $group;
        } else {
            $match = farm_match_plant($s) ?? farm_match_plant($r);
            $cohort = $match[0] ?? $type;
            // An unfamiliar but explicit species can form its own cohort. Never guess from a plant ID.
            if ($cohort !== '' && mb_strlen(FARM_SUGGESTED.$cohort) <= 120
                && preg_match('/\p{L}/u',$cohort) && !in_array(farm_name_key($cohort),['unknown','other','plant','tree','غير معروف','اخري','شجرة','نبات'],true)) {
                $r['irrigation_group'] = FARM_SUGGESTED.$cohort;
            }
        }
        $records[$i] = $r;
    }
    return $records;
}
