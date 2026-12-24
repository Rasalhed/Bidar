<?php
declare(strict_types=1);

// Stage-based checks keep the calendar usable at different elevations in Oman.
function orchard_protocols(): array
{
    return [
        'care-winter-chill' => [
            'تقييم برودة الشتاء حسب ارتفاع المدرّج', 'Checking winter chill by terrace',
            'قبل اختيار صنف متساقط الأوراق سجّل ارتفاع المدرّج وبيانات الحرارة بالساعة إن توفرت. استخدمت دراسة لأربع واحات جبلية في عُمان ساعات الحرارة بين صفر و٧٫٢ مئوية. تحقّق من طريقة حساب احتياج الصنف لدى المشتل، فالساعات وحصص البرودة مقياسان مختلفان. قارن الإزهار والعقد في عدة مواسم قبل استبدال الأشجار.',
            'Before choosing a deciduous cultivar, record terrace elevation and hourly temperatures if available. A study of four Omani mountain oases counted hours between 0 and 7.2°C. Check which model the nursery uses. Chill hours and chill portions are different measures. Compare bloom and fruit set over several seasons before replacing trees.',
            'https://link.springer.com/article/10.1007/s10584-009-9581-7', ''
        ],
        'care-spring-frost' => [
            'تقدير خطر الصقيع عند تفتح البراعم', 'Assessing spring frost risk at budbreak',
            'عند توقع ليلة باردة حدّد لكل صنف ما إذا كانت البراعم مغلقة أو متفتحة أو بدأت الثمار بالعقد. سجّل أدنى حرارة قرب الأشجار في مواضع مختلفة من البستان. تختلف حساسية الأزهار حسب الصنف والمرحلة. اطلب حداً محلياً مناسباً للمرحلة قبل اتخاذ قرار الحماية.',
            'When a cold night is forecast, mark each cultivar’s stage from closed buds to open flowers or newly set fruit. Record minimum temperatures near the trees at several points across the orchard. Frost sensitivity changes with cultivar and stage. Ask a local adviser for a suitable threshold before selecting protection.',
            'https://extension.umn.edu/agriculture/specialty-crops/commercial-fruit-production/managing-spring-frost-for-fruit-crops', ''
        ],
        'care-drip-terraces' => [
            'فحص انتظام الري بالتنقيط بين المدرّجات', 'Comparing drip irrigation across terraces',
            'افحص كل منطقة ري على حدة أثناء التشغيل المعتاد. اختر نقاطات متساوية التصريف الاسمي في أول الخط ووسطه ونهايته وعلى مستويين مختلفين. اجمع ماء كل منها في وعاء مدرّج لمدة ٣٠ ثانية وسجّل الحجم والموقع. عند تفاوت القياسات افحص الانسداد والضغط وفرق الارتفاع قبل إطالة مدة الري للجميع.',
            'Test each irrigation zone separately during normal operation. Choose emitters of the same rated flow at the start, middle and end of lines and at different elevations. Collect each output in a measuring cup for 30 seconds and log volume and location. If readings vary, check for blockages, pressure differences and changes in elevation before extending the whole run.',
            'https://ucanr.edu/county/ucce-sonoma-county/how-sample-emitters', ''
        ],
        'care-vine-pruning' => [
            'اختيار التقليم القصبي أو الدابري للعنب', 'Choosing cane or spur pruning for grapes',
            'قبل التقليم الشتوي راجع صور الموسم الماضي لتعرف أين ظهرت العناقيد على نموات القصبة. إذا تركز الإثمار بعيداً عن القاعدة فقد يزيل التقليم القصير معظم البراعم المثمرة. حدّد الصنف وطريقة التربية واحتفظ بخشب للتجديد قرب الأذرع. إذا جهلت الصنف فاطلب تقييماً قبل تقصير جميع القصبات.',
            'Before dormant pruning, check last season’s photos to see which bud positions gave fruitful shoots. Short spurs can remove much of the crop on varieties with fruitful buds farther along the cane. Identify the cultivar and training system, and reserve renewal wood near the arms. If the variety is unknown, get advice before shortening every cane.',
            'https://homegarden.cahnr.uconn.edu/factsheets/grapes-pruning-techniques/', 'grape'
        ],
        'care-peach-pruning' => [
            'تحديد الخشب المثمر عند تقليم الخوخ', 'Identifying fruiting wood when pruning peaches',
            'يحمل الخوخ ثماره على خشب نما في الموسم السابق. قبل القص حدّد الأفرع السنوية القوية الموزعة حول الشجرة. خفّف ازدحام الوسط ليسمح بدخول الضوء مع إبقاء أفرع مثمرة للموسم الحالي ومساحة للنمو الجديد. استشر مختصاً قبل تجديد شجرة ضعيفة بتقليم شديد.',
            'Peaches bear on wood that grew last season. Before cutting, identify strong one-year shoots around the canopy. Thin crowded growth in the centre to admit light while retaining fruiting shoots and room for new growth. Get advice before attempting a major renovation of a weak tree.',
            'https://ipm.ucanr.edu/home-and-landscape/pruning-peach-and-nectarine-trees/', 'peach'
        ],
        'care-apricot-pruning' => [
            'اختيار فترة جافة لتقليم المشمش', 'Choosing a dry window for apricot pruning',
            'اختر فترة يُستبعد فيها المطر لعدة أسابيع بعد التقليم لتقليل خطر دخول أمراض الخشب عبر الجروح. حدّد مواضع حمل الثمار في العام السابق قبل القص. حافظ على الدوابر المنتجة وجزء من نمو العام الماضي مع ترك مجال للتجديد. اضبط الموعد حسب أمطار منطقتك.',
            'Look for a pruning window with several dry weeks ahead to reduce the risk of wood disease entering cuts. Check where last season’s fruit formed before shortening branches. Keep productive spurs and some one-year wood while allowing renewal. Use local rainfall patterns to choose the date.',
            'https://www.ucanr.edu/site/uc-marin-master-gardeners/document/pruning-apricot', 'apricot'
        ],
        'care-damask-pruning' => [
            'تقليم الورد الدمشقي بعد الإزهار', 'Pruning once-flowering Damask roses',
            'تحقّق من عدد مرات الإزهار. يحمل الورد الدمشقي الذي يزهر مرة واحدة أزهاره على الخشب القديم، فأجّل تقليم الشكل إلى ما بعد آخر قطفة. خفّف الأفرع القديمة المتزاحمة عند الحاجة. إذا كان الصنف يكرر الإزهار فراجِع طريقة تقليمه قبل اتباع هذا الموعد.',
            'Check how often the bush flowers. Once-flowering Damask roses carry flowers on older wood, so wait until the last picking before shaping them. Thin crowded old stems only as needed. Confirm the pruning schedule separately for repeat-flowering cultivars.',
            'https://extension.illinois.edu/roses/pruning', 'rose'
        ],
        'care-apple-pollination' => [
            'اختيار صنف ملقّح للتفاح', 'Choosing an apple polliniser',
            'سجّل أول زهرة وذروة الإزهار وآخر زهرة لكل صنف من التفاح. قارن المواعيد الفعلية على المدرّج نفسه. غالباً يتحسن العقد عند تزامن إزهار صنفين متوافقين. راجع اسمي الصنفين مع المشتل للتأكد من التوافق قبل غرس شجرة جديدة.',
            'Log first bloom, peak bloom and last flowers for each apple cultivar. Compare actual dates on the same terrace. Fruit set usually benefits when two compatible cultivars flower together. Ask the nursery to check the named pair for compatibility before planting another tree.',
            'https://yardandgarden.extension.iastate.edu/how-to/pollination-requirements-tree-and-small-fruits', 'apple'
        ],
        'care-almond-pollination' => [
            'فحص تلقيح اللوز عند ضعف العقد', 'Checking almond pollination after poor fruit set',
            'تحقّق هل يحتاج صنف اللوز إلى لقاح صنف آخر. إن كان يحتاجه، قارن فترات الإزهار بين الشجرة وأقرب صنف متوافق. سجّل زيارات النحل والبرد والمطر والرياح أثناء التفتح. عند ضعف العقد رغم تزامن الأزهار راجع هذه الملاحظات مع المرشد قبل تغيير الصنف.',
            'Check whether the almond cultivar needs pollen from another variety. If so, compare its bloom with that of the nearest compatible tree. Record bee visits, cold, rain and wind during flowering. If set is poor despite good overlap, review these observations with an adviser before changing cultivars.',
            'https://ipm.ucanr.edu/home-and-landscape/poor-or-incomplete-pollination/', 'almond'
        ],
        'care-walnut-flowering' => [
            'مقارنة موعد نثر لقاح الجوز بتفتّح الأزهار الأنثوية', 'Matching walnut pollen shed to female bloom',
            'في كل شجرة جوز دوّن فترة نثر اللقاح من النورات الذكرية المتدلية وفترة استقبال الأزهار الأنثوية للقاح في سجلين منفصلين. قد يحدث التزامن في بعض الأصناف ويتغيّر مع عمر الشجرة. إذا تكرر ضعف التداخل فاطلب صنفاً ملقّحاً يغطي الفترة الناقصة محلياً.',
            'Record when hanging male catkins shed pollen and when female walnut flowers are receptive as two separate periods. Overlap can vary with cultivar and tree age. If the gap recurs, ask a nursery for a polliniser whose pollen shed fills that gap under local conditions.',
            'https://extension.oregonstate.edu/catalog/em-8907-growing-walnuts-oregon', 'walnut'
        ],
        'care-peach-thinning' => [
            'خفّ ثمار الخوخ بعد العقد', 'Hand thinning peaches after fruit set',
            'إذا كان الحمل كثيفاً فراقب تباطؤ نمو الثمار عندما يقارب قطرها ٢٫٥ سم. في هذه المرحلة خفّ التزاحم يدوياً. يقترح دليل جامعة كاليفورنيا نحو ١٥ إلى ٢٠ سم بين الثمار. عدّل التباعد وفق قوة الفرع وحمل الشجرة وتجنّب الخفّ الواسع إذا كان العقد ضعيفاً.',
            'For a heavy crop, watch for the pause in fruit growth at roughly 2.5 cm diameter. Thin crowded peaches by hand then. The University of California guide suggests about 15 to 20 cm between fruit. Adjust for branch strength and crop load, and avoid heavy thinning where set is sparse.',
            'https://ipm.ucanr.edu/home-and-landscape/thinning-peaches-and-nectarines/', 'peach'
        ],
        'care-plum-thinning' => [
            'تخفيف الحمل عن أفرع البرقوق', 'Relieving heavy crop loads on plum branches',
            'حدّد مجموعة الصنف. كثيراً ما يحمل البرقوق الياباني ثماراً تفوق قدرة الأفرع، بينما قد يحتاج الأوروبي إلى خفّ محدود فقط عند غزارة الحمل. عند وضوح العقد ابدأ بالثمار التالفة ثم فرّق العناقيد المتزاحمة وخفّف أطراف الأفرع الضعيفة.',
            'Identify the plum group. Japanese plums often set more fruit than branches can carry, while European plums may need little thinning unless heavily loaded. Once developing fruit are visible, start with damaged fruit, break up dense clusters and relieve weak branch tips.',
            'https://ipm.ucanr.edu/home-and-landscape/thinning-plums/', 'plum'
        ],
        'care-apple-thinning' => [
            'خفّ عناقيد التفاح بعد التساقط الطبيعي', 'Thinning apple clusters after natural fruit drop',
            'بعد موجة التساقط الطبيعي افحص كل عنقود. عند غزارة العقد احتفظ بثمرة سليمة كبيرة أو ثمرتين مع حماية الدابرة الحاملة. خفّف الحمل أكثر قرب الأطراف الضعيفة. قد يزيد الخفّ المفرط من النقرة المرّة وقد يحدّ التأخير من حجم الثمار وإزهار الموسم التالي.',
            'After the natural wave of fruit drop, inspect each cluster. Where set is heavy, keep one or two large sound apples and protect the fruiting spur. Leave more space near weaker branch tips. Excessive thinning can favour bitter pit, while late thinning can reduce fruit size and next season’s bloom.',
            'https://ipm.ucanr.edu/home-and-landscape/thinning-apples/', 'apple'
        ],
        'care-pomegranate-terraces' => [
            'مقارنة نمو الرمان بين المدرّجات', 'Comparing pomegranate growth across terraces',
            'درست جامعة السلطان قابوس صنفي الحلو والملاسي في ثلاث قرى جبلية على ارتفاعات مختلفة منها سيق. للمقارنة داخل بستانك اختر أشجاراً من الصنف نفسه وقريبة في العمر. سجّل ارتفاع كل مدرّج وتاريخ الإزهار والعقد والقطف والري. راجع الفروق قبل تعميم موعد واحد على البستان.',
            'Sultan Qaboos University research compared Hilu and Malasi pomegranates at different elevations in three mountain villages including Saiq. In your orchard, compare trees of the same cultivar and similar age. Log terrace elevation, bloom, fruit set, picking dates and irrigation. Review differences before scheduling all terraces together.',
            'https://www.squ.edu.om/research/Research-Outputs/Latest-Research-Highlights/ArticleID/3452/OmaniPomegranates', 'pomegranate'
        ],
        'care-pomegranate-harvest' => [
            'تقييم جودة الرمان حسب الصنف عند القطف', 'Assessing pomegranate quality by cultivar at harvest',
            'وجدت دراسة لجامعة السلطان قابوس فروقاً بين أصناف الرمان العمانية في لون القشرة والحبوب وحموضة العصير وكميته. افصل الأصناف عند التقييم. قارن عدة ثمار من كل مدرّج وسجّل لون الحبوب والطعم ونسبة العصير مع تاريخ القطف. استخدم سجل الصنف عند تقدير جاهزية الدفعة التالية.',
            'Sultan Qaboos University researchers found differences in rind and aril colour, acidity and juice yield among Omani pomegranate cultivars. Assess each cultivar separately. Compare several fruits per terrace and record aril colour, taste and juice yield against picking date. Use that cultivar’s record when judging the next batch.',
            'https://squ.elsevierpure.com/en/publications/physico-chemical-and-textural-quality-attributes-of-pomegranate-c/', 'pomegranate'
        ],
        'care-fig-harvest' => [
            'معرفة نضج التين على الشجرة', 'Recognising ripe figs on the tree',
            'افحص ليونة الثمرة وميلها إلى الأسفل وسهولة انفصالها برفعها برفق نحو الفرع. يشير خروج سائل لبني من موضع العنق إلى عدم اكتمال النضج. ميّز في سجل القطف بين ثمار الاستهلاك الطازج وثمار التجفيف، واجمع الثمار الساقطة سريعاً لتقليل مشكلات الحشرات والتلف.',
            'Check for softness, a drooping neck and easy release when the fig is lifted gently towards the branch. Milky sap at the stem indicates incomplete ripening. Record fresh and drying fruit separately and clear fallen fruit promptly to reduce pest and decay problems.',
            'https://ipm.ucanr.edu/home-and-landscape/harvesting-and-storing-figs/', 'fig'
        ],
        'care-pear-harvest' => [
            'موعد قطف الكمثرى الأوروبية والناشي', 'Picking European and Asian pears',
            'حدّد نوع الكمثرى أولاً. تُقطف الأوروبية عادة عند اكتمال حجمها وهي ما زالت متماسكة إذا انفصل العنق بسهولة عند رفع الثمرة. تجنّب شد الدابرة الثمرية. اترك الكمثرى الآسيوية مثل الناشي لتنضج على الشجرة، وقيّم الحلاوة والعصارة حسب الصنف.',
            'Identify the pear type first. European pears are usually picked full-sized and firm, when lifting the fruit releases the stalk easily. Avoid pulling off the fruiting spur. Let Asian pears such as Nashi ripen on the tree and judge sweetness and juiciness for that cultivar.',
            'https://ipm.ucanr.edu/home-and-landscape/harvesting-and-storing-pears/', 'pear'
        ],
        'care-grape-harvest' => [
            'فحص حلاوة عنب المائدة قبل القطاف', 'Checking table grapes before picking',
            'بعد اكتمال اللون قارن طعم حبات سليمة من عناقيد مختلفة. لا تتحسّن حلاوة العنب بعد القطف. إذا تفاوت النضج فاقطف العناقيد الجاهزة على دفعات، وراقب نقر الطيور وتلف الحبات في العناقيد الباقية.',
            'Once berries colour up, compare the flavour of sound berries from several bunches. Sugar levels do not improve after picking. Where ripening is uneven, harvest ready bunches in passes and watch the remaining clusters for bird damage and split berries.',
            'https://extension.umd.edu/resource/growing-grapes-home-garden', 'grape'
        ],
        'care-olive-oil-harvest' => [
            'اختيار مرحلة قطف زيتون المعصرة', 'Choosing when to pick olives for oil',
            'حدّد مع المعصرة هدفك من النكهة وكمية الزيت. تعطي الثمار الخضراء عادة زيتاً أشد حدّة وكمية أقل، ويصبح الطعم ألطف مع النضج. سجّل بدء تغيّر اللون من الأخضر إلى البنفسجي في عدة أشجار من الصنف نفسه. راجع النتائج مع المعصرة لتحديد موعد القطف المحلي.',
            'Agree with the mill on the desired flavour and oil yield. Greener olives generally give less oil with more pungency, while riper fruit can give a milder flavour. Record the change from green towards purple on several trees of the same cultivar. Review the observations with the mill to choose a local picking date.',
            'https://mytexas.ag.tamu.edu/publications/olives-texas-fruit-and-nut-production/', 'olive'
        ],
        'care-thyme-harvest' => [
            'توقيت حصاد الزعتر الورقي', 'Timing a leafy thyme harvest',
            'تحقّق من الاسم النباتي للزعتر العماني قبل تطبيق إرشادات جنس Thymus. للحصول على نكهة قوية في هذه الأنواع اقطف الأفرع الورقية قبل التزهير بقليل أو عند بدء تفتّح الأزهار. دوّن مرحلة التزهير عند كل حشة وقارن الرائحة وقوة النمو اللاحق.',
            'Confirm the botanical identity of your Omani thyme before using guidance for Thymus species. For a strong flavour in these species, pick leafy stems shortly before flowering or as the first flowers open. Record the flowering stage at each cut and compare aroma and subsequent growth.',
            'https://yardandgarden.extension.iastate.edu/how-to/all-about-thyme', 'thyme'
        ],
    ];
}
