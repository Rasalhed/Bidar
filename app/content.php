<?php
declare(strict_types=1);

/**
 * Starting crop knowledge. DRAFT: general guidance written for the test version, never doses. Every page shows a
 * "draft - awaiting expert review" notice until a verified expert marks it reviewed in the admin area.
 * [crop => [section => [ar, en]]]
 */
function crop_seed_data(): array
{
    return [
    'date' => [
        'planting' => ['تُزرع الفسائل (وليس البذور) من صنف معروف في أواخر الشتاء أو أوائل الربيع في تربة عميقة جيدة الصرف. احمِ الفسائل الصغيرة من الشمس والرياح في صيفها الأول.', 'Plant offshoots (not seeds) of a known variety in late winter or early spring, in deep, well-drained soil. Protect young palms from strong sun and wind in their first summer.'],
        'watering' => ['تتحمل النخلة بعض الملوحة لكنها تحتاج ريّاً عميقاً منتظماً وأكثر في الصيف. بالغمر أو بالتنقيط، وتجنب ملامسة الماء لقلب النخلة.', 'Palms tolerate some salinity but need regular deep watering, more in summer. Flood or drip, and keep water off the heart (crown) of the palm.'],
        'pruning' => ['أزل السعف اليابس والأشواك بعد الجني، وأزل الفسائل غير المرغوبة في الربيع. لا تقلّم بإفراط واترك سعفاً أخضر يكفي لتغذية العذوق.', 'Remove dry fronds and thorns after harvest, and unwanted offshoots in spring. Do not over-prune: leave enough green fronds to feed the fruit bunches.'],
        'feeding' => ['سماد عضوي أو كمبوست كل شتاء، وسماد متوازن على دفعات في موسم النمو. اطلب من خبير موثق تحديد الكميات حسب تحليل التربة.', 'Organic manure or compost each winter, and a balanced fertiliser in split applications in the growing season. Ask a verified expert for amounts based on a soil test.'],
    ],
    'lemon' => [
        'planting' => ['اختر شتلات مطعّمة وازرعها في الربيع أو الخريف في تربة جيدة الصرف مع تظليل في الصيف الأول.', 'Choose grafted seedlings and plant in spring or autumn in well-drained soil, with shade in the first summer.'],
        'watering' => ['ريّ منتظم وأكثر تكراراً في الحر، مع تجنب تشبّع التربة بالماء لأن الجذور تتعفن بسرعة.', 'Regular watering, more often in heat, but avoid waterlogging because roots rot quickly.'],
        'pruning' => ['تقليم خفيف بعد الجني لإزالة الأغصان الميتة والمتشابكة. أزل الأفرع المصابة بالمكنسة فوراً.', 'Light pruning after harvest to remove dead and crossing branches. Remove branches affected by witches\' broom straight away.'],
        'feeding' => ['تحتاج الحمضيات إلى مادة عضوية وعناصر صغرى كالحديد والزنك في التربة القلوية. اطلب تقدير الكميات من خبير موثق.', 'Citrus likes organic matter and micro-nutrients such as iron and zinc in alkaline soils. Ask a verified expert for amounts.'],
    ],
    'mango' => [
        'planting' => ['اختر أشجاراً مطعّمة وازرعها في الخريف أو الربيع بمسافات كافية وبعيداً عن الرياح القوية.', 'Choose grafted trees and plant in autumn or spring with enough spacing, sheltered from strong wind.'],
        'watering' => ['الأشجار الصغيرة تُروى بانتظام. قلّل الري قليلاً قبل الإزهار وزِده بعد العقد، واسأل خبيراً عن الجدول المناسب لصنفك.', 'Young trees need regular water. Reduce watering slightly before flowering and increase after fruit set; ask an expert for the right schedule for your variety.'],
        'pruning' => ['قلّم بعد الجني لتفتح قلب الشجرة وتخفف الأغصان الكثيفة، وأزل الأغصان المصابة.', 'Prune after harvest to open the canopy and thin dense branches, and remove diseased shoots.'],
        'feeding' => ['مادة عضوية وسماد متوازن على دفعات. انتبه لنقص الزنك والبورون واطلب رأي خبير موثق.', 'Organic matter and a balanced fertiliser in split applications. Watch for zinc and boron shortage and ask a verified expert.'],
    ],
    'grape' => [
        'planting' => ['تُزرع العقل أو الشتلات المطعّمة في الشتاء مع عريشة أو سلك للتسنيد.', 'Plant cuttings or grafted vines in winter with a trellis or pergola for support.'],
        'watering' => ['ريّ معتدل ومنتظم، ويفضل التنقيط. قلّله عند نضج العناقيد.', 'Moderate, regular watering, ideally by drip. Reduce when the bunches ripen.'],
        'pruning' => ['التقليم الشتوي أهم عملية: يُترك عدد محدود من الأفرع القصيرة، ثم تُخفّف الأفرع الجديدة في الموسم.', 'Winter pruning is the key job: leave a limited number of short spurs, then thin new shoots during the season.'],
        'feeding' => ['كمبوست وسماد متوازن، مع اهتمام بالبوتاسيوم أثناء تكوّن العناقيد. اطلب الكميات من خبير موثق.', 'Compost and a balanced fertiliser, with attention to potassium while bunches form. Ask a verified expert for amounts.'],
    ],
    'sidr' => [
        'planting' => ['السدر يتحمل الحرارة وبعض الملوحة. تُطعّم الأشجار البرية بأصناف محسنة في الربيع أو الخريف.', 'Sidr copes with heat and some salinity. Wild trees are grafted with improved varieties in spring or autumn.'],
        'watering' => ['الأشجار الصغيرة تحتاج ريّاً منتظماً، أما الكبيرة فتحتاج القليل. لا تغرق الجذور.', 'Young trees need regular water, mature trees need little. Do not flood the roots.'],
        'pruning' => ['قلّم بعد الإثمار لتشكيل الشجرة وأزل الفروع الشائكة السفلية والخلفات.', 'Prune after fruiting to shape the tree and remove thorny low branches and suckers.'],
        'feeding' => ['يكفيها غالباً كمبوست خفيف سنوياً. اسأل خبيراً إن ظهرت أعراض نقص.', 'Usually a light compost each year is enough. Ask an expert if deficiency signs appear.'],
    ],
    'banana' => [
        'planting' => ['تُزرع الفسائل السليمة أو نباتات الزراعة النسيجية في الربيع أو الخريف في مكان محمي من الرياح.', 'Plant healthy suckers or tissue-culture plants in spring or autumn, in a spot sheltered from wind.'],
        'watering' => ['الموز يحتاج ماءً منتظماً وكثيراً نسبياً، مع تغطية التربة لتقليل التبخر.', 'Bananas need regular and relatively plentiful water; mulch the soil to reduce evaporation.'],
        'pruning' => ['أزل الأوراق الميتة، واترك فسيلة أو اثنتين في كل مجموعة وأزل الباقي.', 'Remove dead leaves and keep one or two suckers per clump; remove the rest.'],
        'feeding' => ['يحب البوتاسيوم والمادة العضوية. اطلب الكميات من خبير موثق.', 'Likes potassium and organic matter. Ask a verified expert for amounts.'],
    ],
    'papaya' => [
        'planting' => ['تُزرع الشتلات في الأشهر المعتدلة في تربة خفيفة جيدة الصرف، وتُنقل بعناية.', 'Plant seedlings in the milder months in light, well-drained soil and handle roots gently.'],
        'watering' => ['ماء منتظم دون تشبّع، فالجذور شديدة الحساسية للعفن.', 'Regular water without waterlogging; roots are very sensitive to rot.'],
        'pruning' => ['أزل الأوراق الهرمة والمصابة، وخفّف الأشجار الذكرية حسب نصيحة الخبير.', 'Remove old and diseased leaves; thin male plants as an expert advises.'],
        'feeding' => ['تغذية منتظمة بكميات صغيرة ومادة عضوية. اسأل خبيراً عن الكميات.', 'Regular small feedings plus organic matter. Ask an expert for amounts.'],
    ],
    'pomegranate' => [
        'planting' => ['تُزرع العقل أو الشتلات في الشتاء أو أوائل الربيع في تربة جيدة الصرف.', 'Plant cuttings or seedlings in winter or early spring in well-drained soil.'],
        'watering' => ['ريّ معتدل ومنتظم؛ عدم انتظام الري يسبب تشقق الثمار.', 'Moderate, regular watering; irregular watering makes fruit split.'],
        'pruning' => ['قلّم في الشتاء وأزل الخلفات واترك 3-5 سيقان رئيسية.', 'Prune in winter, remove suckers and keep 3-5 main stems.'],
        'feeding' => ['كمبوست وسماد متوازن بكميات معتدلة. اطلب تحديد الكميات من خبير.', 'Compost and a balanced fertiliser in moderate amounts. Ask an expert to set amounts.'],
    ],
    'guava' => [
        'planting' => ['اختر شتلات مطعّمة أو مرقّدة وازرعها في الربيع أو الخريف.', 'Choose grafted or air-layered plants and plant in spring or autumn.'],
        'watering' => ['ريّ منتظم، وأكثر في الصيف مع تغطية التربة.', 'Regular watering, more in summer, with mulch on the soil.'],
        'pruning' => ['قلّم بعد الجني للتشكيل وإزالة الأغصان الضعيفة.', 'Prune after harvest to shape and remove weak branches.'],
        'feeding' => ['مادة عضوية وسماد متوازن. اسأل خبيراً عن الكميات.', 'Organic matter and a balanced fertiliser. Ask an expert for amounts.'],
    ],
    'fig' => [
        'planting' => ['تُزرع العقل في الشتاء في مكان مشمس جيد الصرف.', 'Plant cuttings in winter in a sunny, well-drained place.'],
        'watering' => ['ريّ معتدل؛ تتحمل التينة الجفاف نسبياً لكنها تثمر أفضل مع الانتظام.', 'Moderate watering; figs tolerate some dryness but fruit better with regular water.'],
        'pruning' => ['قلّم في الشتاء لإزالة الأغصان الضعيفة وتشكيل الشجرة.', 'Prune in winter to remove weak branches and shape the tree.'],
        'feeding' => ['يكفيها عادة سماد عضوي خفيف سنوياً.', 'A light organic feed each year is usually enough.'],
    ],
    'bee' => [
        'planting' => ['ضع الخلايا في الظل أو تحت مظلة، بعيداً عن الرياح، وبالقرب من مصدر ماء ومراعٍ زهرية.', 'Place hives in shade or under cover, away from wind, near water and flowering forage.'],
        'watering' => ['وفّر ماءً نظيفاً قريباً من الخلايا طوال العام، وخصوصاً في الصيف الحار.', 'Provide clean water close to the hives all year, especially in the hot summer.'],
        'pruning' => ['افحص الخلايا بانتظام وفي الأوقات المعتدلة، وراقب الطوائف الضعيفة وعلامات التطريد.', 'Inspect hives regularly at mild times of day, and watch for weak colonies and signs of swarming.'],
        'feeding' => ['عند شحّ الأزهار تحتاج الطوائف إلى تغذية داعمة؛ اسأل مربياً متمرساً عن الوقت المناسب.', 'When flowers are scarce, colonies may need supplementary feeding; ask an experienced beekeeper when.'],
    ],
    ];
}

function seed_crops(): void
{
    foreach (crop_seed_data() as $crop => $secs) foreach ($secs as $sec => [$ar, $en]) {
        if (!val('SELECT COUNT(*) FROM crop_sections WHERE crop = ? AND section = ?', [$crop, $sec]))
            ins('INSERT INTO crop_sections (crop, section, body_ar, body_en, reviewed_by, updated_at) VALUES (?,?,?,?,0,?)', [$crop, $sec, $ar, $en, now()]);
    }
}

/** [slug => [crop, kind, name_ar, name_en, symptoms[ar,en], causes[ar,en], prevention[ar,en], treatment[ar,en]]] */
function library_seed_data(): array
{
    return [
    'red-palm-weevil' => ['date', 'pest', 'سوسة النخيل الحمراء', 'Red palm weevil',
        ['ثقوب في الجذع أو قواعد السعف، سائل بني لزج ذو رائحة، ذبول وانحناء السعف الوسطي، ومضغ يُسمع داخل الجذع.', 'Holes in the trunk or frond bases, sticky brown smelly liquid, wilting and bending of central fronds, sometimes a chewing sound inside the trunk.'],
        ['خنفساء تضع بيضها داخل النخلة وتتغذى يرقاتها داخل الجذع وتدمره.', 'A beetle lays eggs inside the palm; the grubs feed inside the trunk and destroy it.'],
        ['تجنب الجروح عند التقليم، افحص النخيل دورياً، لا تنقل فسائل أو نخيلاً من مناطق مصابة، وتابع حملات الوزارة.', 'Avoid wounding palms when pruning, inspect palms regularly, never move offshoots or palms from infected areas, and follow Ministry campaigns.'],
        ['أبلغ الجهة الزراعية المختصة فوراً: مكافحتها تتطلب فرقاً مرخصة. لا تعالجها بمفردك.', 'Report it at once to the agriculture authority: control needs licensed teams. Do not treat it on your own.']],
    'dubas-bug' => ['date', 'pest', 'حشرة الدوباس', 'Dubas bug',
        ['لزوجة على السعف والثمار، عفن أسود (سناج) على الأوراق، اصفرار وضعف العذوق وتساقط الثمار.', 'Sticky honeydew on fronds and fruit, black sooty mould on leaves, yellowing, weak bunches and fruit drop.'],
        ['حشرة ماصة للعصارة تنشط في أوقات محددة من الموسم.', 'A sap-sucking insect that is active at certain times of the season.'],
        ['نظافة المزرعة وتقليم السعف اليابس، وتجنب التسميد النيتروجيني المفرط، ومتابعة حملات الرش التي تعلنها الوزارة.', 'Keep the farm clean, remove dry fronds, avoid heavy nitrogen feeding, and follow spraying campaigns announced by the Ministry.'],
        ['ابدأ بالإجراءات الطبيعية والحيوية والنظافة. إن لزمت مبيدات فاسأل خبيراً موثقاً أو محلاً مرخصاً واتبع الملصق.', 'Start with natural, biological and hygiene measures. If chemicals are needed, ask a verified expert or licensed shop and follow the label.']],
    'date-mite' => ['date', 'pest', 'حلم الغبار (عنكبوت النخيل)', 'Date mite (dust mite)',
        ['نسيج ناعم أو غبار على العذوق، بقع بنية على الثمار الصغيرة وتشقق قشرتها.', 'Fine webbing or dust on bunches, brown patches on young fruit and cracked skin.'],
        ['حلم صغير جداً ينشط في الجو الحار الجاف.', 'A very small mite that thrives in hot, dry weather.'],
        ['إزالة السعف اليابس، وتهوية العذوق، ومراقبة العذوق مبكراً.', 'Remove dry fronds, keep bunches ventilated, and inspect bunches early.'],
        ['اطلب رأي خبير موثق قبل أي علاج وتقيد بملصق المنتج.', 'Ask a verified expert before any treatment and follow the product label.']],
    'lime-witches-broom' => ['lemon', 'disease', 'مكنسة ساحرة الليمون', "Witches' broom of lime",
        ['نموات كثيفة تشبه المكنسة، أوراق صغيرة ضعيفة، وتراجع الإثمار.', 'Dense broom-like growth, small weak leaves and poor fruiting.'],
        ['مرض تنقله الحشرات ويمكن أن ينتقل بالتطعيم من مصدر مصاب.', 'A disease spread by insects and by grafting from infected material.'],
        ['استخدم شتلات سليمة موثوقة، وأزل الأفرع المصابة فوراً، وراقب الأشجار المجاورة.', 'Use healthy, trusted seedlings, remove infected branches straight away, and watch neighbouring trees.'],
        ['إزالة الأجزاء المصابة وإتلافها، وإبلاغ الجهة الزراعية في حال الانتشار. اسأل خبيراً موثقاً.', 'Cut out and destroy infected parts, and tell the agriculture authority if it spreads. Ask a verified expert.']],
    'mango-malformation' => ['mango', 'disease', 'تشوه نورات المانجو', 'Mango malformation',
        ['نورات متضخمة ومتشابكة بلا ثمار، وبراعم مشوهة.', 'Swollen, tangled flower panicles that do not set fruit, and distorted shoots.'],
        ['مرض فطري ينتقل بالمواد النباتية وبالأدوات.', 'A fungal disease carried on plant material and tools.'],
        ['شتلات سليمة، وتنظيف أدوات التقليم، وإزالة النورات المصابة وإتلافها.', 'Healthy seedlings, clean pruning tools, and remove and destroy affected panicles.'],
        ['قص الأجزاء المصابة وإتلافها خارج المزرعة، واسأل خبيراً موثقاً عن المعالجة المناسبة.', 'Cut off affected parts and destroy them away from the farm; ask a verified expert about suitable treatment.']],
    'powdery-mildew' => ['grape', 'disease', 'البياض الدقيقي', 'Powdery mildew',
        ['مسحوق أبيض رمادي على الأوراق والعناقيد والأفرع الغضة.', 'White-grey powder on leaves, bunches and young shoots.'],
        ['مرض فطري ينتشر في الرطوبة المتوسطة والتظليل الشديد.', 'A fungal disease that spreads in moderate humidity and heavy shade.'],
        ['تهوية جيدة بالتقليم، وتجنب الإفراط في التسميد النيتروجيني، ومراقبة مبكرة.', 'Good airflow through pruning, avoid too much nitrogen, and inspect early.'],
        ['أزل الأجزاء المصابة بشدة. اسأل خبيراً موثقاً أو محلاً مرخصاً قبل أي مبيد واتبع الملصق.', 'Remove heavily affected parts. Ask a verified expert or licensed shop before any fungicide and follow the label.']],
    'citrus-leafminer' => ['lemon', 'pest', 'صانعة أنفاق أوراق الحمضيات', 'Citrus leafminer',
        ['خطوط فضية متعرجة داخل الأوراق الغضة والتفاف الأوراق.', 'Silvery winding trails inside young leaves and curled leaves.'],
        ['يرقات صغيرة تتغذى داخل الورقة.', 'Tiny larvae feeding inside the leaf.'],
        ['تجنب الإفراط في دفع نموات غضة بالتسميد، وراقب النموات الجديدة.', 'Avoid pushing too much soft new growth with fertiliser, and watch new flushes.'],
        ['الأشجار الكبيرة تتحمل عادة. اسأل خبيراً قبل أي علاج للأشجار الصغيرة.', 'Mature trees usually tolerate it. Ask an expert before treating young trees.']],
    'fruit-fly' => ['mango', 'pest', 'ذبابة الفاكهة', 'Fruit fly',
        ['نقاط وخز صغيرة على الثمار، تعفن وديدان داخل الثمرة، وتساقط ثمار مبكر.', 'Small sting marks on fruit, rot and maggots inside, and early fruit drop.'],
        ['ذباب يضع البيض داخل الثمار الناضجة.', 'Flies lay eggs inside ripening fruit.'],
        ['اجمع الثمار المتساقطة وأتلفها، واستعمل المصائد، واجنِ في الوقت المناسب.', 'Collect and destroy fallen fruit, use traps, and harvest on time.'],
        ['المصائد والنظافة أولاً. اسأل خبيراً أو محلاً مرخصاً عن خيارات أخرى.', 'Traps and hygiene first. Ask an expert or licensed shop about other options.']],
    'whitefly' => ['', 'pest', 'الذبابة البيضاء', 'Whitefly',
        ['حشرات صغيرة بيضاء تطير عند هز النبات، أوراق مصفرة ولزجة.', 'Tiny white insects that fly up when the plant is shaken, yellow sticky leaves.'],
        ['حشرة ماصة تتكاثر بسرعة في الجو الدافئ.', 'A sap-sucking insect that multiplies quickly in warm weather.'],
        ['مصائد لاصقة صفراء، وفحص الشتلات الجديدة، ونظافة الأعشاب.', 'Yellow sticky traps, check new seedlings, and keep weeds down.'],
        ['ابدأ بالمصائد الصفراء والإجراءات الحيوية، ثم اسأل خبيراً موثقاً.', 'Start with yellow traps and biological measures, then ask a verified expert.']],
    'salinity-stress' => ['', 'disorder', 'إجهاد الملوحة', 'Salinity stress',
        ['حروق على أطراف الأوراق، تقزم النمو، وقشرة ملح بيضاء على التربة.', 'Burnt leaf tips, stunted growth and a white salt crust on the soil.'],
        ['ملوحة الماء أو التربة العالية، وقلة الغسيل.', 'High salt in water or soil and not enough leaching.'],
        ['افحص ماء الري والتربة، واستعمل غسلاً دورياً بالماء الجيد، وأضف مادة عضوية.', 'Test irrigation water and soil, leach periodically with good water, and add organic matter.'],
        ['استعمل أداة «اشرح تحليل التربة» ثم استشر خبيراً موثقاً.', 'Use the "Explain my soil test" tool, then ask a verified expert.']],
    'iron-chlorosis' => ['lemon', 'disorder', 'اصفرار نقص الحديد', 'Iron chlorosis',
        ['اصفرار بين العروق في الأوراق الحديثة مع بقاء العروق خضراء.', 'Yellowing between veins on young leaves while the veins stay green.'],
        ['التربة القلوية المرتفعة الكلس تمنع امتصاص الحديد.', 'Alkaline, limy soil locks up iron.'],
        ['مادة عضوية، وتجنب الإفراط في الري، ومعرفة درجة حموضة التربة.', 'Organic matter, avoid over-watering, and know your soil pH.'],
        ['اسأل خبيراً موثقاً عن المعالجة المناسبة بعد تحليل التربة.', 'Ask a verified expert for the right treatment after a soil test.']],
    'root-rot' => ['', 'disease', 'عفن الجذور', 'Root rot',
        ['ذبول رغم رطوبة التربة، اصفرار عام، وجذور بنية رخوة.', 'Wilting even when the soil is wet, general yellowing and soft brown roots.'],
        ['زيادة الري وضعف الصرف مع فطريات التربة.', 'Too much water and poor drainage together with soil fungi.'],
        ['حسّن الصرف، ولا تروِ والتربة رطبة، وتجنب زراعة الشتلات عميقاً.', 'Improve drainage, do not water when the soil is wet, and avoid planting too deep.'],
        ['قلّل الري وحسّن الصرف أولاً، ثم استشر خبيراً موثقاً.', 'Cut back watering and improve drainage first, then ask a verified expert.']],
    ];
}

function seed_library(): void
{
    foreach (library_seed_data() as $slug => [$crop, $kind, $nar, $nen, $sy, $ca, $pr, $tr]) {
        if (val('SELECT COUNT(*) FROM library WHERE slug = ?', [$slug])) continue;
        ins('INSERT INTO library (slug,crop,kind,name_ar,name_en,symptoms_ar,symptoms_en,causes_ar,causes_en,prevention_ar,prevention_en,treatment_ar,treatment_en,reviewed_by,published,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,0,1,?)',
            [$slug, $crop, $kind, $nar, $nen, $sy[0], $sy[1], $ca[0], $ca[1], $pr[0], $pr[1], $tr[0], $tr[1], now()]);
    }
}

/**
 * Care Programme, Level 1 (spec #45): general monthly tasks by crop. Months are 1-12. Never pesticide doses, and fertiliser
 * only as a pattern (no amounts) until crop rules are validated by agronomists.
 * [crop => [[type, [months], ar, en], ...]]
 */
function care_rules(): array
{
    $hot = [6, 7, 8, 9]; $cool = [12, 1, 2];
    $common = [
        ['water', $hot, 'موجة الحر: اسقِ مبكراً في الصباح أو مساءً، وغطِّ التربة بالمهاد، وظلّل الأشجار الصغيرة.', 'Hot months: water early morning or evening, mulch the soil, and shade young trees.'],
        ['water', $cool, 'الشتاء: قلّل تكرار الري تدريجياً مع متابعة رطوبة التربة.', 'Winter: reduce how often you water, checking soil moisture first.'],
        ['protect', [5, 6], 'افحص الأشجار بحثاً عن الآفات قبل ذروة الحر.', 'Check trees for pests before the peak heat.'],
    ];
    return [
        'date' => array_merge($common, [
            ['prune', [2, 3], 'التلقيح (فبراير - مارس) وتخفيف العذوق، وإزالة الفسائل غير المرغوبة.', 'Pollination (Feb-Mar), thin bunches, and remove unwanted offshoots.'],
            ['prune', [10, 11], 'بعد الجني: إزالة السعف اليابس والأشواك.', 'After harvest: remove dry fronds and thorns.'],
            ['feed', [12, 1], 'أضف مادة عضوية (سماد بلدي أو كمبوست) حول النخلة.', 'Add organic matter (manure or compost) around the palm.'],
            ['feed', [3, 4, 5], 'تغذية متوازنة على دفعات - الكمية حسب تحليل التربة (اسأل خبيراً).', 'Balanced feeding in split applications - amount from your soil test (ask an expert).'],
            ['protect', [4, 5, 6], 'راقب حشرة الدوباس وتابع حملات الوزارة؛ وافحص الجذع بحثاً عن علامات السوسة.', 'Watch for Dubas bug, follow Ministry campaigns, and check the trunk for weevil signs.'],
        ]),
        'lemon' => array_merge($common, [
            ['prune', [3, 4, 10], 'تقليم خفيف بعد الجني، وإزالة الأفرع الميتة والمصابة.', 'Light pruning after harvest, remove dead and diseased branches.'],
            ['feed', [2, 3, 9, 10], 'تغذية متوازنة مع عناصر صغرى - الكمية حسب تحليل التربة.', 'Balanced feeding with micro-nutrients - amount from your soil test.'],
            ['protect', [3, 4, 5], 'راقب النموات الغضة وأوراق الحمضيات وأعراض مكنسة الساحرة.', 'Watch new flushes, leaves and signs of witches\' broom.'],
        ]),
        'mango' => array_merge($common, [
            ['prune', [8, 9], 'بعد الجني: تقليم لفتح قلب الشجرة وإزالة الأغصان المصابة.', 'After harvest: prune to open the canopy and remove diseased branches.'],
            ['water', [11, 12], 'قلّل الري قليلاً قبل الإزهار ثم زِده بعد العقد (اسأل خبيراً عن صنفك).', 'Ease watering slightly before flowering, increase after fruit set (ask an expert about your variety).'],
            ['protect', [2, 3, 4], 'راقب النورات (تشوه النورات والبياض الدقيقي) وذبابة الفاكهة عند النضج.', 'Watch flower panicles (malformation, powdery mildew) and fruit fly as fruit ripens.'],
        ]),
        'grape' => array_merge($common, [
            ['prune', [12, 1], 'التقليم الشتوي الرئيسي للعرائش.', 'Main winter pruning of the vines.'],
            ['prune', [3, 4], 'تخفيف الأفرع الجديدة والعناقيد الزائدة.', 'Thin new shoots and extra bunches.'],
            ['feed', [2, 3], 'سماد متوازن مع كمبوست - الكمية حسب تحليل التربة.', 'Balanced fertiliser with compost - amount from your soil test.'],
            ['protect', [3, 4, 5], 'تفقد البياض الدقيقي وحافظ على تهوية العريشة.', 'Check for powdery mildew and keep the canopy airy.'],
        ]),
        'sidr' => array_merge($common, [
            ['prune', [3, 4], 'قلّم بعد الإثمار وأزل الخلفات والأفرع الشائكة السفلية.', 'Prune after fruiting and remove suckers and low thorny branches.'],
            ['other', [3, 4, 10], 'موسم مناسب للتطعيم - بالتشاور مع مزارع متمرس.', 'Good season for grafting - with an experienced grower.'],
            ['feed', [1, 2], 'كمبوست خفيف حول الأشجار.', 'Light compost around the trees.'],
        ]),
        'banana' => array_merge($common, [
            ['prune', [1, 4, 7, 10], 'أزل الأوراق الميتة والخلفات الزائدة.', 'Remove dead leaves and extra suckers.'],
            ['feed', [3, 4, 5, 9, 10], 'تغذية غنية بالبوتاسيوم والمادة العضوية - اسأل خبيراً عن الكمية.', 'Potassium-rich and organic feeding - ask an expert for amounts.'],
        ]),
        'papaya' => array_merge($common, [
            ['prune', [1, 4, 7, 10], 'أزل الأوراق الهرمة والمصابة.', 'Remove old and diseased leaves.'],
            ['feed', [3, 4, 5, 9, 10], 'تغذية منتظمة بكميات صغيرة - الكمية حسب الخبير.', 'Regular small feedings - amount as advised by an expert.'],
        ]),
        'pomegranate' => array_merge($common, [
            ['prune', [12, 1, 2], 'تقليم شتوي وإزالة الخلفات.', 'Winter pruning and remove suckers.'],
            ['water', [4, 5], 'حافظ على ري منتظم لتقليل تشقق الثمار.', 'Keep watering steady to reduce fruit splitting.'],
        ]),
        'guava' => array_merge($common, [['prune', [3, 4, 10], 'قلّم بعد الجني.', 'Prune after harvest.'], ['feed', [2, 3, 9], 'مادة عضوية وسماد متوازن حسب الخبير.', 'Organic matter and balanced fertiliser as the expert advises.']]),
        'fig' => array_merge($common, [['prune', [12, 1, 2], 'تقليم شتوي.', 'Winter pruning.'], ['feed', [2, 3], 'سماد عضوي خفيف.', 'Light organic feed.']]),
        'bee' => [
            ['water', [4, 5, 6, 7, 8, 9], 'تأكد من وجود ماء نظيف وقريب للنحل وظلّل الخلايا.', 'Make sure clean water is close and shade the hives.'],
            ['prune', [1, 2, 3, 10, 11], 'فحص دوري للخلايا في الأوقات المعتدلة.', 'Regular hive checks at mild times of day.'],
            ['feed', [6, 7, 8], 'في شحّ الأزهار راقب مخزون العسل وتشاور مع مربٍّ متمرس عن التغذية الداعمة.', 'When flowers are scarce check honey stores and ask an experienced beekeeper about supplementary feeding.'],
        ],
    ];
}

/** Watering rhythm by method and season: general Level-1 guidance; amounts depend on soil, tree age and water quality. */
function water_rhythm(string $irrigation, int $month): array
{
    $hot = in_array($month, [6, 7, 8, 9], true); $cool = in_array($month, [12, 1, 2], true);
    $map = [
        'drip' => [$hot ? ['كل يوم أو يوماً بعد يوم', 'Daily or every other day'] : ($cool ? ['مرتان إلى ثلاث مرات أسبوعياً', '2-3 times a week'] : ['ثلاث إلى أربع مرات أسبوعياً', '3-4 times a week'])],
        'flood' => [$hot ? ['كل 7 إلى 10 أيام', 'Every 7-10 days'] : ($cool ? ['كل 12 إلى 15 يوماً', 'Every 12-15 days'] : ['كل 8 إلى 12 يوماً', 'Every 8-12 days'])],
        'hand' => [$hot ? ['كل يوم أو يومين', 'Every 1-2 days'] : ($cool ? ['كل 3 إلى 4 أيام', 'Every 3-4 days'] : ['كل يومين إلى 3 أيام', 'Every 2-3 days'])],
        'aflaj' => [$hot ? ['حسب دور الفلج، مع تعويض بالري المسائي', 'By your falaj turn, topped up in the evening'] : ['حسب دور الفلج', 'By your falaj turn']],
    ];
    return ($map[$irrigation] ?? $map['drip'])[0];
}
